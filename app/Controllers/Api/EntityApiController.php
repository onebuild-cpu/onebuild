<?php
declare(strict_types=1);

namespace App\Controllers\Api;

use PDO;

final class EntityApiController
{
    private readonly EntityCrudController $crud;

    public function __construct(PDO $pdo)
    {
        $this->crud = new EntityCrudController($pdo);
    }

    public function collection(string $slug): void
    {
        $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        if ($method === 'GET') {
            $this->crud->index($slug);
            return;
        }
        if ($method === 'POST') {
            $this->crud->store($slug);
            return;
        }
        $this->methodNotAllowed();
    }

    public function item(string $slug, string $id): void
    {
        $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        $recordId = ctype_digit($id) ? (int) $id : 0;

        if ($method === 'GET') {
            $this->crud->show($slug, $recordId);
            return;
        }
        if ($method === 'PUT' || $method === 'PATCH') {
            $this->crud->update($slug, $recordId);
            return;
        }
        if ($method === 'DELETE') {
            $this->crud->destroy($slug, $recordId);
            return;
        }
        $this->methodNotAllowed();
    }

    private function methodNotAllowed(): void
    {
        http_response_code(405);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => 'Method not allowed'], JSON_UNESCAPED_SLASHES);
    }
}