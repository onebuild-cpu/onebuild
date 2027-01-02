<?php
/**
 * Base Controller Class
 * Provides common functionality for all controllers
 */
namespace App\Core;

use PDO;
use Exception;

/**
 * Abstract base controller providing view rendering, redirection, and auth helpers
 */
abstract class Controller
{
    /** @var PDO Database connection */
    protected PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    protected function view(string $path, array $data = []): void
    {
        // Security: Prevent Directory Traversal
        $path = str_replace(['../', '..\\', '\\'], '', $path);
        if (strpos($path, '..') !== false) {
            throw new Exception("Invalid view path detected.");
        }
        $viewsRoot = realpath(__DIR__ . '/../../views');
        $file = __DIR__ . "/../../views/{$path}.php";
        $realFile = realpath($file);
        if ($viewsRoot === false || $realFile === false || !str_starts_with($realFile, $viewsRoot . DIRECTORY_SEPARATOR) || !is_file($realFile)) {
            throw new Exception("View not found: {$path}");
        }
        $file = $realFile;
        extract($data, EXTR_SKIP);
        require $file;
    }

    protected function redirect(string $url): void
    {
        if (!preg_match('~^https?://~', $url)) {
            $base = $GLOBALS['base'] ?? '';
            $url = $base . '/' . ltrim($url, '/');
        }
        header("Location: {$url}");
        exit();
    }

    protected function json(array $data, int $statusCode = 200): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        exit();
    }

    protected function requireLogin(): void
    {
        if (empty($_SESSION['user_id'])) {
            $_SESSION['error'] = 'Please login first.';
            $this->redirect('/login');
        }
    }

    private function resolveVerifiedStaffRole(string $requiredMode): string
    {
        $this->requireLogin();

        // Cegah sesi member/visitor memakai ID yang sama untuk menembus tabel users
        if (!empty($_SESSION['member_id']) || (($_SESSION['role'] ?? '') === 'visitor')) {
            $_SESSION['error'] = 'Access denied. Admin privileges required.';
            $this->redirect('/member');
        }

        $authSource = (string) ($_SESSION['auth_source'] ?? $_SESSION['auth_type'] ?? 'users');
        if ($authSource !== '' && $authSource !== 'users' && $authSource !== 'staff' && $authSource !== 'admin') {
            $_SESSION['error'] = 'Access denied. Admin privileges required.';
            $this->redirect('/member');
        }

        $userId = (int) ($_SESSION['user_id'] ?? 0);
        if ($userId <= 0) {
            $this->redirect('/login');
        }

        $stmt = $this->pdo->prepare('SELECT role FROM users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $userId]);
        $dbUser = $stmt->fetch(\PDO::FETCH_ASSOC);

        if (!$dbUser) {
            session_unset();
            session_destroy();
            $this->redirect('/login');
        }

        $role = (string) ($dbUser['role'] ?? '');
        $_SESSION['role'] = $role;

        if ($requiredMode === 'root') {
            if ($role !== 'root') {
                $_SESSION['error'] = 'Access denied. Root privileges required.';
                $this->redirect('/dashboard');
            }
        } elseif (!in_array($role, ['admin', 'root'], true)) {
            $_SESSION['error'] = 'Access denied. Admin privileges required.';
            $this->redirect('/');
        }

        return $role;
    }

    protected function requireAdmin(): void
    {
        $this->resolveVerifiedStaffRole('admin');
    }

    protected function requireRoot(): void
    {
        $this->resolveVerifiedStaffRole('root');
    }

    protected function processAndSaveImage(array $file, string $uploadDir, string $prefix): string
    {
        if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
            throw new Exception('Upload failed or file was incomplete.');
        }

        $allowedMimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $maxSize = 2 * 1024 * 1024;

        if ($file['size'] > $maxSize) {
            throw new Exception('File size must be less than 2MB');
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE); if ($finfo === false) { throw new Exception('Failed to inspect uploaded file.'); }
        $mime = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        if (!in_array($mime, $allowedMimes, true)) {
            throw new Exception('Invalid file type. Allowed: JPG, PNG, GIF, WebP');
        }

        // Cek dimensi SEBELUM decode penuh oleh GD. File kecil terkompresi
        // (mis. PNG 27 KB beresolusi 15000x15000 px) bisa meledakkan memori
        // saat GD menyimpannya sebagai bitmap mentah (lebar x tinggi x ~4 byte
        // plus overhead internal GD), jauh melebihi memory_limit PHP.
        //
        // Batas piksel dihitung dari memory_limit aktual di runtime (bukan
        // angka statis), karena tiap hosting shared punya nilai berbeda.
        // 75% dari memory_limit disisakan untuk proses decode gambar, dan
        // dibagi ~4.5 byte/piksel (estimasi realistis GD truecolor+alpha).
        $dimensions = @getimagesize($file['tmp_name']);
        if ($dimensions === false) {
            throw new Exception('Failed to read image dimensions');
        }
        [$imgWidth, $imgHeight] = $dimensions;

        $memoryLimitStr = (string) ini_get('memory_limit');
        $memoryLimitBytes = self::parseMemoryLimit($memoryLimitStr);
        if ($memoryLimitBytes <= 0) {
            // -1 (unlimited) atau gagal parse: pakai asumsi aman 128 MB
            $memoryLimitBytes = 128 * 1024 * 1024;
        }
        $bytesPerPixelEstimate = 4.5;
        $maxPixelsByMemory = (int) floor(($memoryLimitBytes * 0.75) / $bytesPerPixelEstimate);
        // Batas atas tambahan 50 MP agar tidak longgar berlebihan walau
        // memory_limit dikonfigurasi sangat besar.
        $maxPixels = min($maxPixelsByMemory, 50_000_000);

        if ($imgWidth * $imgHeight > $maxPixels) {
            throw new Exception('Image resolution is too large to process.');
        }

        $source = null;
        if ($mime === 'image/jpeg') {
            $source = imagecreatefromjpeg($file['tmp_name']);
        } elseif ($mime === 'image/png') {
            $source = imagecreatefrompng($file['tmp_name']);
        } elseif ($mime === 'image/gif') {
            $source = imagecreatefromgif($file['tmp_name']);
        } elseif ($mime === 'image/webp') {
            $source = imagecreatefromwebp($file['tmp_name']);
        }

        if (!$source) {
            throw new Exception('Failed to read image');
        }

        if (!imagepalettetotruecolor($source)) {
            imagedestroy($source);
            throw new Exception('Failed to process image');
        }

        imagealphablending($source, true);
        imagesavealpha($source, true);

        $filename = $prefix . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.webp';

        $relativeDir = trim($uploadDir, '/\\');
        $absoluteDir = __DIR__ . '/../../public/' . $relativeDir . '/';
        if (!is_dir($absoluteDir)) {
            mkdir($absoluteDir, 0755, true);
        }

        $destination = $absoluteDir . $filename;
        $saved = imagewebp($source, $destination, 85);
        if ($saved && !is_file($destination)) {
            $saved = false;
        }
        if ($saved && filesize($destination) === 0) {
            $saved = false;
            @unlink($destination);
        }
        imagedestroy($source);

        if (!$saved) {
            throw new Exception('Failed to save image');
        }

        return '/' . $relativeDir . '/' . $filename;
    }

    /**
     * Ubah nilai memory_limit php.ini (mis. "128M", "1G", "512K", "-1") menjadi byte.
     * Mengembalikan -1 jika tidak terbatas, atau 0 jika gagal di-parse.
     */
    private static function parseMemoryLimit(string $value): int
    {
        $value = trim($value);
        if ($value === '' || $value === '-1') {
            return -1;
        }
        if (!preg_match('/^(\d+)([KMG]?)$/i', $value, $m)) {
            return 0;
        }
        $number = (int) $m[1];
        $unit = strtoupper($m[2]);
        return match ($unit) {
            'G' => $number * 1024 * 1024 * 1024,
            'M' => $number * 1024 * 1024,
            'K' => $number * 1024,
            default => $number,
        };
    }
}

