<?php
namespace App\Controllers;

use PDO;
use App\Core\Controller;
use App\Core\CsrfProtection;

class ChatKbController extends Controller
{
    private string $kbDir;

    public function __construct(PDO $pdo)
    {
        parent::__construct($pdo);
        $this->kbDir = dirname(__DIR__, 2) . '/storage/chat_kb';
    }

    public function index(): void
    {
        $this->requireDashboardAuth();

        $files = [];
        $baseReal = realpath($this->kbDir);
        if ($baseReal !== false && is_dir($baseReal)) {
            $items = glob($baseReal . DIRECTORY_SEPARATOR . '*.md') ?: [];
            sort($items, SORT_NATURAL | SORT_FLAG_CASE);
            foreach ($items as $path) {
                if (!is_file($path)) {
                    continue;
                }
                $name = basename($path);
                $files[] = [
                    'name' => $name,
                    'size' => (int) filesize($path),
                    'updated_at' => date('Y-m-d H:i', (int) filemtime($path)),
                ];
            }
        }

        $this->view('dashboard/chat_kb/index', [
            'pageTitle' => 'Knowledge Base AI Chat',
            'metaDescription' => 'Kelola file Markdown knowledge base untuk asisten AI OneBuild.',
            'files' => $files,
        ]);
    }

    public function edit(): void
    {
        $this->requireDashboardAuth();

        $filename = $this->sanitizeFilename((string) ($_GET['file'] ?? ''));
        $fullPath = $this->resolveSafePath($filename);

        if ($filename === '' || $fullPath === null || !is_file($fullPath)) {
            $_SESSION['error'] = 'File Markdown tidak ditemukan.';
            $this->redirect('/dashboard/chat-kb');
            return;
        }

        $content = (string) file_get_contents($fullPath);

        $this->view('dashboard/chat_kb/edit', [
            'pageTitle' => 'Edit ' . $filename . ' - Knowledge Base',
            'metaDescription' => 'Edit konten knowledge base ' . $filename,
            'filename' => $filename,
            'content' => $content,
            'updatedAt' => date('Y-m-d H:i:s', (int) filemtime($fullPath)),
        ]);
    }

    public function save(): void
    {
        $this->requireDashboardAuth();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/dashboard/chat-kb');
            return;
        }

        $postedToken = (string) ($_POST['csrf_token'] ?? ($_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')));
        $sessionToken = (string) CsrfProtection::getToken();
        if ($postedToken === '' || $sessionToken === '' || !hash_equals($sessionToken, $postedToken)) {
            $_SESSION['error'] = 'Sesi keamanan tidak valid. Silakan muat ulang halaman dan coba lagi.';
            $this->redirect('/dashboard/chat-kb/edit?file=' . rawurlencode((string) ($_POST['filename'] ?? '')));
            return;
        }

        $filename = $this->sanitizeFilename((string) ($_POST['filename'] ?? ''));
        $content = (string) ($_POST['content'] ?? '');
        $fullPath = $this->resolveSafePath($filename);

        if ($filename === '' || $fullPath === null) {
            $_SESSION['error'] = 'Nama file tidak valid. Gunakan huruf, angka, strip, atau underscore dan akhiran .md.';
            $this->redirect('/dashboard/chat-kb');
            return;
        }

        if (!is_dir($this->kbDir)) {
            mkdir($this->kbDir, 0755, true);
        }

        $normalized = str_replace("\r\n", "\n", $content);
        if (file_put_contents($fullPath, $normalized, LOCK_EX) === false) {
            $_SESSION['error'] = 'Gagal menyimpan file ' . $filename . '. Cek permission folder storage/chat_kb.';
            $this->redirect('/dashboard/chat-kb/edit?file=' . rawurlencode($filename));
            return;
        }

        $_SESSION['success'] = 'File ' . $filename . ' berhasil disimpan dan langsung aktif untuk AI Chat.';
        $this->redirect('/dashboard/chat-kb/edit?file=' . rawurlencode($filename));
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

    private function sanitizeFilename(string $raw): string
    {
        $name = basename(trim($raw));
        if ($name === '' || preg_match('/^[a-z0-9][a-z0-9\-_]*\.md$/i', $name) !== 1) {
            return '';
        }
        return $name;
    }

    private function resolveSafePath(string $filename): ?string
    {
        if ($filename === '') {
            return null;
        }
        $baseReal = realpath($this->kbDir);
        if ($baseReal === false) {
            return null;
        }
        $target = $baseReal . DIRECTORY_SEPARATOR . $filename;
        $targetReal = realpath($target);
        if ($targetReal !== false) {
            if (strpos($targetReal, $baseReal . DIRECTORY_SEPARATOR) !== 0) {
                return null;
            }
            return $targetReal;
        }
        return $target;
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
