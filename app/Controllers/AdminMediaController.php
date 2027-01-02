<?php
namespace App\Controllers;

use PDO;
use App\Core\Controller;
use App\Core\CsrfProtection;
use App\Core\Validator;
use App\Models\MediaModel;
use Exception;

class AdminMediaController extends Controller
{
    private MediaModel $mediaModel;

    public function __construct(PDO $pdo)
    {
        parent::__construct($pdo);
        $this->mediaModel = new MediaModel($pdo);
    }

    public function index(): void
    {
        $this->requireAdmin();
        $search = Validator::sanitize($_GET['q'] ?? '', 100);
        $items = $this->mediaModel->findAllLatest($search);

        $this->view('dashboard/media/index', [
            'pageTitle' => 'Media Library',
            'metaDescription' => 'Upload and manage media images',
            'currentPage' => 'media',
            'items' => $items,
            'search' => $search,
        ]);
    }

    /**
     * Handle standard form upload or AJAX JSON upload (returns JSON when Accept: application/json)
     */
    public function upload(): void
    {
        $this->requireAdmin();
        $isAjax = (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false)
            || (isset($_POST['ajax']) && $_POST['ajax'] === '1');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            if ($isAjax) {
                $this->jsonResponse(['ok' => false, 'error' => 'Invalid method'], 405);
            }
            $this->redirect('/dashboard/media');
            return;
        }

        CsrfProtection::requireValidToken();

        try {
            if (!isset($_FILES['images'])) {
                throw new Exception('Please choose at least one image file.');
            }

            $files = $this->normalizeFilesArray($_FILES['images']);
            $customTitle = Validator::sanitize($_POST['title'] ?? '', 200);
            $altText = Validator::sanitize($_POST['alt_text'] ?? '', 255);
            $uploaded = [];
            $base = $GLOBALS['base'] ?? '';

            foreach ($files as $idx => $file) {
                if ($file['error'] === UPLOAD_ERR_NO_FILE) {
                    continue;
                }
                $relPath = $this->processAndSaveImage($file, 'uploads/media/', 'media');
                $absFile = __DIR__ . '/../../public/' . ltrim($relPath, '/');
                $size = is_file($absFile) ? (int) filesize($absFile) : 0;
                $dims = is_file($absFile) ? @getimagesize($absFile) : false;
                $w = $dims ? (int) $dims[0] : 0;
                $h = $dims ? (int) $dims[1] : 0;

                $baseName = pathinfo((string) $file['name'], PATHINFO_FILENAME);
                $baseName = trim((string) preg_replace('/[-_]+/', ' ', $baseName));
                $title = $customTitle !== ''
                    ? (count($files) > 1 ? $customTitle . ' #' . ($idx + 1) : $customTitle)
                    : ($baseName !== '' ? ucwords($baseName) : 'Media Image');

                $newId = $this->mediaModel->insert([
                    'title' => $title,
                    'file_path' => $relPath,
                    'alt_text' => $altText !== '' ? $altText : $title,
                    'file_size' => $size,
                    'width' => $w,
                    'height' => $h,
                ]);

                $uploaded[] = [
                    'id' => $newId,
                    'title' => $title,
                    'alt_text' => $altText !== '' ? $altText : $title,
                    'file_path' => $relPath,
                    'url' => rtrim($base, '/') . $relPath,
                    'width' => $w,
                    'height' => $h,
                ];
            }

            if (empty($uploaded)) {
                throw new Exception('No valid image uploaded.');
            }

            if ($isAjax) {
                $this->jsonResponse(['ok' => true, 'items' => $uploaded]);
                return;
            }

            $_SESSION['success'] = count($uploaded) . ' image(s) uploaded and converted to WebP.';
            $this->redirect('/dashboard/media');
        } catch (Exception $e) {
            if ($isAjax) {
                $this->jsonResponse(['ok' => false, 'error' => $e->getMessage()], 400);
                return;
            }
            $_SESSION['error'] = $e->getMessage();
            $this->redirect('/dashboard/media');
        }
    }

    /**
     * JSON endpoint for the Page editor modal
     */
    public function listJson(): void
    {
        $this->requireAdmin();
        $base = rtrim((string) ($GLOBALS['base'] ?? ''), '/');
        $items = $this->mediaModel->findAllLatest();
        foreach ($items as &$item) {
            $item['url'] = $base . $item['file_path'];
        }
        unset($item);
        $this->jsonResponse(['ok' => true, 'items' => $items]);
    }

    public function delete(string $id): void
    {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/dashboard/media');
            return;
        }
        CsrfProtection::requireValidToken();

        $id = (int) $id;
        $item = $this->mediaModel->findById($id);
        if ($item) {
            $rel = (string) $item['file_path'];
            if (strpos($rel, '/uploads/media/') === 0) {
                $abs = __DIR__ . '/../../public/uploads/media/' . basename($rel);
                if (is_file($abs)) {
                    @unlink($abs);
                }
            }
            $this->mediaModel->delete($id);
            $_SESSION['success'] = 'Image deleted.';
        }
        $this->redirect('/dashboard/media');
    }

    private function normalizeFilesArray(array $files): array
    {
        if (!is_array($files['name'])) {
            return [$files];
        }
        $normalized = [];
        $count = count($files['name']);
        for ($i = 0; $i < $count; $i++) {
            $normalized[] = [
                'name' => $files['name'][$i],
                'type' => $files['type'][$i],
                'tmp_name' => $files['tmp_name'][$i],
                'error' => $files['error'][$i],
                'size' => $files['size'][$i],
            ];
        }
        return $normalized;
    }

    private function jsonResponse(array $payload, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        exit;
    }
}