<?php
/**
 * Authentication Controller
 * Handles user registration, login, logout, and rate limiting
 */
namespace App\Controllers;

use PDO;
use App\Core\Controller;
use App\Models\UserModel;
use App\Models\MemberModel;
use App\Core\CsrfProtection;
use App\Core\RateLimiter;
use App\Core\RateLimitException;
use App\Core\Validator;
use App\Core\SecurityLogger;
use Exception;

class AuthController extends Controller
{
    private UserModel $model;
    private MemberModel $memberModel;
    private RateLimiter $rateLimiter;

    public function __construct(PDO $pdo)
    {
        parent::__construct($pdo);
        $this->model       = new UserModel($pdo);
        $this->memberModel = new MemberModel($pdo);
        $this->rateLimiter = new RateLimiter($pdo);
    }

    public function showLogin(): void
    {
        $this->view('auth/login', ['pageTitle' => 'Masuk']);
    }

    public function showRegister(): void
    {
        $this->view('auth/register', ['pageTitle' => 'Daftar']);
    }

    /**
     * Register a new public member using username and WhatsApp (+62 auto-sanitized).
     */
    public function register(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/register');
            return;
        }

        CsrfProtection::requireValidToken();

        $remoteAddress = isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '';

        try {
            $this->rateLimiter->consume($remoteAddress, 'register');
        } catch (RateLimitException $e) {
            $_SESSION['error'] = 'Terlalu banyak percobaan pendaftaran. Silakan coba lagi nanti.';
            $this->redirect('/register');
            return;
        }

        $rawUsername = isset($_POST['username']) ? $_POST['username'] : '';
        $username = strtolower(Validator::sanitize($rawUsername, 50));

        if (preg_match('/^[a-z0-9_]{3,50}$/', $username) !== 1) {
            $_SESSION['error'] = 'Username harus 3-50 karakter (huruf kecil, angka, atau garis bawah _).';
            $this->redirect('/register');
            return;
        }

        // Prevent collision with staff usernames
        $existingStaff = $this->model->queryOne("SELECT id FROM users WHERE username = ?", [$username]);
        if ($existingStaff) {
            $_SESSION['error'] = 'Username sudah digunakan. Silakan pilih username lain.';
            $this->redirect('/register');
            return;
        }

        $password = isset($_POST['password']) ? $_POST['password'] : '';
        $confirmPassword = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '';

        if ($password !== $confirmPassword) {
            $_SESSION['error'] = 'Konfirmasi kata sandi tidak cocok.';
            $this->redirect('/register');
            return;
        }

        if (strlen($password) < 8) {
            $_SESSION['error'] = 'Kata sandi minimal 8 karakter.';
            $this->redirect('/register');
            return;
        }

        $rawWhatsapp = isset($_POST['whatsapp']) ? $_POST['whatsapp'] : '';
        $whatsapp = Validator::sanitize($rawWhatsapp, 30);

        try {
            $whatsapp = $this->memberModel->normalizePhone($whatsapp);
        } catch (Exception $e) {
            $_SESSION['error'] = $e->getMessage();
            $this->redirect('/register');
            return;
        }

        $marketingConsent = 1;

        try {
            $this->memberModel->register($username, $password, $whatsapp, $marketingConsent);
        } catch (Exception $e) {
            $_SESSION['error'] = $e->getMessage();
            $this->redirect('/register');
            return;
        }

        $_SESSION['success'] = 'Pendaftaran berhasil. Akun Anda menunggu aktivasi oleh administrator sebelum dapat masuk.';
        $this->redirect('/login');
    }

    public function verifyEmail(string $token): void
    {
        $token = Validator::sanitize($token, 64);
        $member = $this->memberModel->findByToken($token);

        if (!$member) {
            $_SESSION['error'] = 'Token verifikasi tidak valid atau sudah kedaluwarsa.';
            $this->redirect('/login');
            return;
        }

        $this->memberModel->activateUser((int) $member['id']);
        $_SESSION['success'] = 'Akun Anda telah aktif. Silakan masuk.';
        $this->redirect('/login');
    }

    /**
     * Authenticate a staff user or public member using username or phone/WhatsApp (+62 auto-normalized).
     */
    public function login(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/login');
            return;
        }

        $rawIdentifier = isset($_POST['phone']) ? $_POST['phone'] : '';
        $identifier = Validator::sanitize($rawIdentifier, 100);
        $password = isset($_POST['password']) ? $_POST['password'] : '';

        if ($identifier === '') {
            $_SESSION['error'] = 'Username atau nomor WhatsApp wajib diisi.';
            $this->redirect('/login');
            return;
        }

        CsrfProtection::requireValidToken();

        $remoteAddress = isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '';
        $isPhoneInput = (preg_match('/^[\+\d\s\-]+$/', $identifier) === 1);

        $normalizedPhone = null;
        if ($isPhoneInput) {
            try {
                $normalizedPhone = $this->memberModel->normalizePhone($identifier);
            } catch (Exception $e) {
                $_SESSION['error'] = 'Format nomor telepon/WhatsApp tidak valid.';
                $this->redirect('/login');
                return;
            }
            $accountKey = preg_replace('/\D+/', '', $normalizedPhone) . '|' . $remoteAddress;
        } else {
            $accountKey = strtolower($identifier) . '|' . $remoteAddress;
        }

        try {
            $this->rateLimiter->consume('ip:' . $remoteAddress, 'login_ip');
            $this->rateLimiter->consume($accountKey, 'login');
        } catch (RateLimitException $e) {
            $wait = RateLimiter::formatRetryAfter($e->getRetryAfter());
            $_SESSION['error'] = "Terlalu banyak percobaan masuk. Silakan coba lagi dalam {$wait}.";
            $this->redirect('/login');
            return;
        }

        // 1. Check Staff Users (by normalized phone OR staff username)
        $staffPhoneLookup = $normalizedPhone;
        if ($staffPhoneLookup === null) {
            $staffRow = $this->model->queryOne("SELECT phone FROM users WHERE username = ?", [strtolower($identifier)]);
            if ($staffRow && !empty($staffRow['phone'])) {
                $staffPhoneLookup = $staffRow['phone'];
            }
        }

        if ($staffPhoneLookup !== null) {
            $user = $this->model->login($staffPhoneLookup, $password);
            if ($user) {
                $this->rateLimiter->clear($accountKey, 'login');

                if (class_exists(SecurityLogger::class)) {
                    $logger = new SecurityLogger();
                    $logger->logAuth('login', true, ['user_id' => $user['id'], 'phone' => $staffPhoneLookup]);
                }

                unset($_SESSION['member_id']);
                $_SESSION['auth_source'] = 'users';
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['username'] = isset($user['username']) ? $user['username'] : null;
                $_SESSION['avatar'] = isset($user['avatar']) ? $user['avatar'] : null;
                $_SESSION['phone'] = isset($user['phone']) ? $user['phone'] : null;

                session_regenerate_id(true);
                CsrfProtection::invalidateToken();

                $this->redirect('/dashboard');
                return;
            }
        }

        // 2. Check Public Members (by username OR normalized WhatsApp number)
        $memberLookup = $normalizedPhone !== null ? $normalizedPhone : strtolower($identifier);
        try {
            $member = $this->memberModel->login($memberLookup, $password);
        } catch (Exception $e) {
            $_SESSION['error'] = $e->getMessage();
            $this->redirect('/login');
            return;
        }

        if ($member) {
            $this->rateLimiter->clear($accountKey, 'login');

            unset($_SESSION['user_id']);
            $_SESSION['auth_source'] = 'members';
            $_SESSION['member_id'] = $member['id'];
            $_SESSION['role'] = 'visitor';
            $_SESSION['email'] = isset($member['email']) ? $member['email'] : '';
            $_SESSION['username'] = isset($member['username']) ? $member['username'] : '';
            $_SESSION['avatar'] = isset($member['avatar']) ? $member['avatar'] : null;
            $_SESSION['phone'] = isset($member['whatsapp']) ? $member['whatsapp'] : '';

            session_regenerate_id(true);
            CsrfProtection::invalidateToken();

            $this->redirect('/member');
            return;
        }

        if (class_exists(SecurityLogger::class)) {
            $logger = new SecurityLogger();
            $logger->logAuth('login', false, ['identifier' => $identifier, 'reason' => 'invalid_credentials']);
        }

        $_SESSION['error'] = 'Username/nomor WhatsApp atau kata sandi salah.';
        $this->redirect('/login');
    }

    public function logout(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/dashboard');
            return;
        }

        CsrfProtection::requireValidToken();

        $_SESSION = [];

        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            $sameSite = isset($params["samesite"]) ? $params["samesite"] : 'Lax';
            setcookie(session_name(), '', [
                'expires'  => time() - 42000,
                'path'     => $params["path"],
                'domain'   => $params["domain"],
                'secure'   => $params["secure"],
                'httponly' => $params["httponly"],
                'samesite' => $sameSite
            ]);
        }

        session_destroy();

        session_start();
        session_regenerate_id(true);

        CsrfProtection::invalidateToken();
        $_SESSION['success'] = 'Anda telah keluar.';

        $this->redirect('/login');
    }
}
