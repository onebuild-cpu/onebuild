<?php
namespace App\Controllers;

use PDO;
use App\Core\Controller;
use App\Core\CsrfProtection;

class ChatLeadsController extends Controller
{
    public function index(): void
    {
        $this->requireDashboardAuth();

        $statusFilter = strtolower(trim((string) ($_GET['status'] ?? 'all')));
        $allowedStatuses = ['new', 'followed_up', 'closed'];

        $sql = "
            SELECT
                s.id,
                s.session_token,
                s.customer_name,
                s.customer_phone,
                s.status,
                s.created_at,
                s.updated_at,
                COUNT(m.id) AS message_count,
                (
                    SELECT m2.message
                    FROM chat_messages m2
                    WHERE m2.session_id = s.id
                    ORDER BY m2.id DESC
                    LIMIT 1
                ) AS last_message
            FROM chat_sessions s
            LEFT JOIN chat_messages m ON m.session_id = s.id
        ";

        $params = [];
        if (in_array($statusFilter, $allowedStatuses, true)) {
            $sql .= " WHERE s.status = :status";
            $params[':status'] = $statusFilter;
        }

        $sql .= " GROUP BY s.id ORDER BY s.updated_at DESC, s.id DESC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $leads = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        foreach ($leads as &$lead) {
            $lead['wa_url'] = $this->buildWhatsAppFollowUpUrl(
                (string) ($lead['customer_phone'] ?? ''),
                (string) ($lead['customer_name'] ?? '')
            );
        }
        unset($lead);

        $this->view('dashboard/chat_leads/index', [
            'pageTitle' => 'Lead & Transkrip AI Chat',
            'metaDescription' => 'Pantau lead pelanggan, nomor WhatsApp, dan transkrip percakapan AI Chat OneBuild.',
            'leads' => $leads,
            'statusFilter' => in_array($statusFilter, $allowedStatuses, true) ? $statusFilter : 'all',
        ]);
    }

    public function show(): void
    {
        $this->requireDashboardAuth();

        $id = (int) ($_GET['id'] ?? 0);
        if ($id <= 0) {
            $_SESSION['error'] = 'Sesi chat tidak ditemukan.';
            $this->redirect('/dashboard/chat-leads');
            return;
        }

        $stmt = $this->pdo->prepare('SELECT * FROM chat_sessions WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $sessionRow = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$sessionRow) {
            $_SESSION['error'] = 'Data percakapan tidak ditemukan.';
            $this->redirect('/dashboard/chat-leads');
            return;
        }

        $msgStmt = $this->pdo->prepare(
            'SELECT id, sender, message, created_at FROM chat_messages WHERE session_id = :session_id ORDER BY id ASC'
        );
        $msgStmt->execute([':session_id' => $id]);
        $messages = $msgStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $waUrl = $this->buildWhatsAppFollowUpUrl(
            (string) ($sessionRow['customer_phone'] ?? ''),
            (string) ($sessionRow['customer_name'] ?? '')
        );

        $this->view('dashboard/chat_leads/show', [
            'pageTitle' => 'Transkrip Chat #' . $id,
            'metaDescription' => 'Detail transkrip percakapan pelanggan AI Chat OneBuild.',
            'lead' => $sessionRow,
            'messages' => $messages,
            'waUrl' => $waUrl,
        ]);
    }

    public function updateStatus(): void
    {
        $this->requireDashboardAuth();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/dashboard/chat-leads');
            return;
        }

        $postedToken = (string) ($_POST['csrf_token'] ?? ($_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')));
        $sessionToken = (string) CsrfProtection::getToken();
        if ($postedToken === '' || $sessionToken === '' || !hash_equals($sessionToken, $postedToken)) {
            $_SESSION['error'] = 'Sesi keamanan tidak valid. Silakan coba lagi.';
            $this->redirect('/dashboard/chat-leads');
            return;
        }

        $id = (int) ($_POST['id'] ?? 0);
        $status = strtolower(trim((string) ($_POST['status'] ?? '')));
        $allowedStatuses = ['new', 'followed_up', 'closed'];

        if ($id <= 0 || !in_array($status, $allowedStatuses, true)) {
            $_SESSION['error'] = 'Status lead tidak valid.';
            $this->redirect('/dashboard/chat-leads');
            return;
        }

        $stmt = $this->pdo->prepare('UPDATE chat_sessions SET status = :status WHERE id = :id');
        $stmt->execute([
            ':status' => $status,
            ':id' => $id,
        ]);

        $_SESSION['success'] = 'Status percakapan #' . $id . ' diperbarui.';
        $redirectTo = trim((string) ($_POST['redirect_to'] ?? ''));
        if ($redirectTo === 'show') {
            $this->redirect('/dashboard/chat-leads/view?id=' . $id);
            return;
        }
        $this->redirect('/dashboard/chat-leads');
    }

    private function buildWhatsAppFollowUpUrl(string $rawPhone, string $customerName): string
    {
        $digits = preg_replace('/\D+/', '', $rawPhone);
        if ($digits === '' || strlen($digits) < 8) {
            return '';
        }
        if (strpos($digits, '0') === 0) {
            $digits = '62' . substr($digits, 1);
        }

        $greetingName = $customerName !== '' ? 'Kak ' . $customerName : 'Kak';
        $text = "Halo {$greetingName}, saya Admin dari OneBuild. Terima kasih sudah menghubungi asisten AI kami—ada yang bisa saya bantu lebih lanjut mengenai layanan atau produk OneBuild?";

        return 'https://wa.me/' . $digits . '?text=' . rawurlencode($text);
    }

    private function requireDashboardAuth(): void
    {
        $userId = (int) ($_SESSION['user_id'] ?? 0);
        $role = strtolower((string) ($_SESSION['role'] ?? ''));

        if ($userId <= 0 || !in_array($role, ['admin', 'root'], true) || !$this->hasActiveStaffInDb($userId)) {
            $_SESSION = [];
            $_SESSION['error'] = 'Silakan masuk sebagai admin untuk mengakses halaman ini.';
            $this->redirect('/login');
        }
    }

    protected function redirect(string $path): void
    {
        $base = isset($GLOBALS['base']) ? rtrim(preg_replace('#/public$#i', '', (string) $GLOBALS['base']), '/') : '';
        header('Location: ' . $base . $path);
        exit();
    }

    private function hasActiveStaffInDb(int $userId): bool
    {
        if (!isset($this->pdo) || !($this->pdo instanceof \PDO)) { return true; }
        $stmt = $this->pdo->prepare('SELECT id FROM users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $userId]);
        return (bool) $stmt->fetchColumn();
    }
}
