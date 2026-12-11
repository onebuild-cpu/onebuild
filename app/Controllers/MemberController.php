<?php
namespace App\Controllers;

use PDO;
use App\Core\Controller;
use App\Core\CsrfProtection;
use App\Core\Validator;
use App\Models\MemberModel;
use Exception;

/**
 * Manages member accounts for root users.
 */
class MemberController extends Controller
{
    private MemberModel $memberModel;

    /**
     * Inject the database connection and build the member model.
     */
    public function __construct(PDO $pdo)
    {
        parent::__construct($pdo);
        $this->memberModel = new MemberModel($pdo);
    }

    /**
     * List all members with their status.
     */
    public function index(): void
    {
        $this->requireRoot();

        $members = $this->memberModel->findAllMembersForList();

        $this->view('dashboard/members/index', [
            'pageTitle' => 'Members',
            'metaDescription' => 'Manage public member accounts',
            'currentPage' => 'members',
            'members' => $members,
        ]);
    }

    /**
     * Activate a member (POST only).
     */
    public function activate(string $id): void
    {
        $this->requireRoot();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/dashboard/members');
            return;
        }

        CsrfProtection::requireValidToken();

        $id = (int) $id;

        try {
            $this->memberModel->updateStatus($id, 'active');
            $_SESSION['success'] = 'Member activated successfully.';
        } catch (Exception $e) {
            $_SESSION['error'] = $e->getMessage();
        }
        $this->redirect('/dashboard/members');
    }

    /**
     * Ban a member (POST only).
     */
    public function ban(string $id): void
    {
        $this->requireRoot();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/dashboard/members');
            return;
        }

        CsrfProtection::requireValidToken();

        $id = (int) $id;

        try {
            $this->memberModel->updateStatus($id, 'banned');
            $_SESSION['success'] = 'Member banned successfully.';
        } catch (Exception $e) {
            $_SESSION['error'] = $e->getMessage();
        }
        $this->redirect('/dashboard/members');
    }

    /**
     * Download a hashed remarketing audience CSV for Google Ads or Meta Ads (POST only).
     */
    public function exportAudience(): void
    {
        $this->requireRoot();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/dashboard/members');
            return;
        }

        CsrfProtection::requireValidToken();

        $platform = '';
        if (isset($_POST['platform'])) {
            $platform = Validator::sanitize((string) $_POST['platform'], 10);
        }
        if (!Validator::inArray($platform, ['google', 'meta'])) {
            $_SESSION['error'] = 'Please choose a platform format.';
            $this->redirect('/dashboard/members');
            return;
        }

        $timeframe = '';
        if (isset($_POST['timeframe'])) {
            $timeframe = Validator::sanitize((string) $_POST['timeframe'], 10);
        }
        if (!Validator::inArray($timeframe, ['30', '90', 'all'])) {
            $_SESSION['error'] = 'Please choose a timeframe.';
            $this->redirect('/dashboard/members');
            return;
        }
        $days = 0;
        if ($timeframe !== 'all') {
            $days = (int) $timeframe;
        }

        $members = $this->memberModel->findRemarketingAudience(0, $days);

        $isGoogle = false;
        if ($platform === 'google') {
            $isGoogle = true;
        }

        $rows = [];
        foreach ($members as $member) {
            $email = $this->normalizeEmail((string) $member['email'], $isGoogle);
            $digits = $this->normalizePhoneDigits((string) $member['whatsapp']);

            $emailHash = '';
            if ($email !== '') {
                $emailHash = hash('sha256', $email);
            }

            $phoneHash = '';
            if ($digits !== '') {
                if ($isGoogle) {
                    $phoneHash = hash('sha256', '+' . $digits);
                } else {
                    $phoneHash = hash('sha256', $digits);
                }
            }

            if ($emailHash === '' && $phoneHash === '') {
                continue;
            }

            if ($isGoogle) {
                $rows[] = [$emailHash, $phoneHash, 'ID'];
            } else {
                $rows[] = [$emailHash, $phoneHash, 'id'];
            }
        }

        if (empty($rows)) {
            $_SESSION['error'] = 'No active members with marketing consent match this segment and timeframe.';
            $this->redirect('/dashboard/members');
            return;
        }

        $header = ['email', 'phone', 'country'];
        if ($isGoogle) {
            $header = ['Email', 'Phone', 'Country'];
        }

        $segmentLabel = 'all';
        $filename = 'aristajogja-' . $platform . '-audience-' . $segmentLabel . '-' . $timeframe . '-' . date('Ymd') . '.csv';

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: no-store');
        header('X-Robots-Tag: noindex, nofollow');

        $out = fopen('php://output', 'w');
        fputcsv($out, $header, ',', '"', '');
        foreach ($rows as $row) {
            fputcsv($out, $row, ',', '"', '');
        }
        fclose($out);
        exit;
    }

    /**
     * Trim and lowercase an email. Google format also drops dots before @ for Gmail addresses.
     * Returns an empty string when the email is not valid.
     */
    private function normalizeEmail(string $email, bool $stripGmailDots): string
    {
        $email = strtolower(trim($email));
        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return '';
        }

        if ($stripGmailDots) {
            $parts = explode('@', $email);
            if (count($parts) === 2 && in_array($parts[1], ['gmail.com', 'googlemail.com'], true)) {
                $email = str_replace('.', '', $parts[0]) . '@' . $parts[1];
            }
        }

        return $email;
    }

    /**
     * Convert a phone number to digits with the country code and no plus sign or leading zero.
     * Numbers starting with 0 are treated as Indonesian. Returns an empty string when invalid.
     */
    private function normalizePhoneDigits(string $phone): string
    {
        $phone = trim($phone);
        if ($phone === '') {
            return '';
        }

        $hasPlus = false;
        if (substr($phone, 0, 1) === '+') {
            $hasPlus = true;
        }

        $digits = preg_replace('/\D+/', '', $phone);
        if ($digits === null || $digits === '') {
            return '';
        }

        if (!$hasPlus && substr($digits, 0, 2) === '00') {
            $digits = substr($digits, 2);
            $hasPlus = true;
        }

        if (!$hasPlus && substr($digits, 0, 1) === '0') {
            $digits = '62' . substr($digits, 1);
        } elseif (!$hasPlus && substr($digits, 0, 2) !== '62') {
            return '';
        }

        if (substr($digits, 0, 3) === '620') {
            $digits = '62' . substr($digits, 3);
        }

        $length = strlen($digits);
        if ($length < 8 || $length > 15) {
            return '';
        }

        return $digits;
    }
}
