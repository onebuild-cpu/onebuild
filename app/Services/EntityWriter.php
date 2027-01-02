<?php
declare(strict_types=1);

namespace App\Services;

use DomainException;
use InvalidArgumentException;
use PDO;
use RuntimeException;
use Throwable;

final class EntityWriter
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly EntitySchemaRegistry $registry
    ) {
    }

    /**
     * @param array<int, array<string, mixed>> $fields
     */
    public function createDynamicTable(string $slug, string $displayName, array $fields): string
    {
        $cleanSlug = $this->registry->normalizeSlug($slug);
        $table = $this->registry->toTableName($cleanSlug);
        $validatedFields = $this->registry->validateFields($fields);
        $displayName = trim($displayName) !== '' ? trim($displayName) : $cleanSlug;
        if (mb_strlen($displayName, 'UTF-8') > 120) {
            throw new InvalidArgumentException('Display name is too long (max 120).');
        }

        // Skema yang sudah ada tidak boleh ditimpa: fields_json akan berbeda dari kolom fisiknya.
        $existing = $this->pdo->prepare(
            'SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table
             UNION SELECT 1 FROM entity_schemas WHERE slug = :slug'
        );
        $existing->execute([':table' => $table, ':slug' => $cleanSlug]);
        if ($existing->fetchColumn() !== false) {
            throw new DomainException('Entity already exists: ' . $cleanSlug);
        }

        $columnDefs = [
            '`id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT',
        ];
        foreach ($validatedFields as $field) {
            $nullSql = $field['nullable'] ? 'NULL' : 'NOT NULL';
            $columnDefs[] = sprintf('`%s` %s %s', $field['name'], $field['sql_type'], $nullSql);
        }
        $columnDefs[] = '`created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP';
        $columnDefs[] = '`updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP';
        $columnDefs[] = 'PRIMARY KEY (`id`)';

        $ddl = sprintf(
            'CREATE TABLE `%s` (%s) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',
            $table,
            implode(', ', $columnDefs)
        );

        // DDL MySQL melakukan implicit commit, jadi tabel dihapus manual bila metadata gagal disimpan.
        $this->pdo->exec($ddl);

        $fieldsJson = json_encode($validatedFields, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $stmt = $this->pdo->prepare(
            'INSERT INTO entity_schemas (slug, table_name, display_name, fields_json, is_active)
             VALUES (:slug, :table_name, :display_name, :fields_json, 1)'
        );
        try {
            $stmt->execute([
                ':slug'         => $cleanSlug,
                ':table_name'   => $table,
                ':display_name' => $displayName,
                ':fields_json'  => $fieldsJson,
            ]);
        } catch (Throwable $e) {
            $this->pdo->exec(sprintf('DROP TABLE `%s`', $table));
            throw $e;
        }

        return $table;
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function insert(string $slug, array $payload): int
    {
        [$table, $allowedColumns] = $this->resolveSchemaAndColumns($slug);
        $filtered = $this->filterPayload($payload, $allowedColumns);
        if ($filtered === []) {
            throw new InvalidArgumentException('No valid fields provided for insert.');
        }

        $columns = array_keys($filtered);
        $quotedCols = array_map(static fn(string $c): string => '`' . $c . '`', $columns);
        $placeholders = array_map(static fn(string $c): string => ':' . $c, $columns);

        $sql = sprintf(
            'INSERT INTO `%s` (%s) VALUES (%s)',
            $table,
            implode(', ', $quotedCols),
            implode(', ', $placeholders)
        );

        $stmt = $this->pdo->prepare($sql);
        $params = [];
        foreach ($filtered as $col => $val) {
            $params[':' . $col] = $this->normalizeValue($val);
        }
        $stmt->execute($params);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function update(string $slug, int $id, array $payload): int
    {
        if ($id <= 0) {
            throw new InvalidArgumentException('Invalid record id.');
        }

        [$table, $allowedColumns] = $this->resolveSchemaAndColumns($slug);
        $filtered = $this->filterPayload($payload, $allowedColumns);
        if ($filtered === []) {
            throw new InvalidArgumentException('No valid fields provided for update.');
        }

        $assignments = [];
        $params = [':id' => $id];
        foreach ($filtered as $col => $val) {
            $assignments[] = sprintf('`%s` = :%s', $col, $col);
            $params[':' . $col] = $this->normalizeValue($val);
        }

        $sql = sprintf(
            'UPDATE `%s` SET %s WHERE `id` = :id',
            $table,
            implode(', ', $assignments)
        );

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->rowCount();
    }

    public function exists(string $slug, int $id): bool
    {
        [$table] = $this->resolveSchemaAndColumns($slug);
        $stmt = $this->pdo->prepare(sprintf('SELECT 1 FROM `%s` WHERE `id` = :id', $table));
        $stmt->execute([':id' => $id]);

        return $stmt->fetchColumn() !== false;
    }

    public function delete(string $slug, int $id): int
    {
        if ($id <= 0) {
            throw new InvalidArgumentException('Invalid record id.');
        }

        [$table] = $this->resolveSchemaAndColumns($slug);
        $sql = sprintf('DELETE FROM `%s` WHERE `id` = :id', $table);
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $id]);

        return $stmt->rowCount();
    }

    /**
     * @return array{0:string,1:array<string,bool>}
     */
    private function resolveSchemaAndColumns(string $slug): array
    {
        $schema = $this->registry->findActiveSchemaBySlug($slug);
        if ($schema === null) {
            throw new RuntimeException('Entity schema not found or inactive.');
        }

        $table = $this->registry->toTableName((string) $schema['slug']);
        $fields = json_decode((string) $schema['fields_json'], true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($fields)) {
            throw new RuntimeException('Corrupted fields_json in entity schema.');
        }

        $allowed = [];
        foreach ($fields as $field) {
            if (is_array($field) && isset($field['name'])) {
                $col = $this->registry->assertColumnName((string) $field['name']);
                $allowed[$col] = true;
            }
        }

        return [$table, $allowed];
    }

    /**
     * @param array<string, mixed> $payload
     * @param array<string, bool> $allowedColumns
     * @return array<string, mixed>
     */
    private function filterPayload(array $payload, array $allowedColumns): array
    {
        $out = [];
        foreach ($payload as $key => $value) {
            if (!is_string($key)) {
                continue;
            }
            $col = strtolower(trim($key));
            if (isset($allowedColumns[$col])) {
                $out[$col] = $value;
            }
        }

        return $out;
    }

    private function normalizeValue(mixed $value): mixed
    {
        if (is_array($value)) {
            return json_encode($value, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        }
        if (is_bool($value)) {
            return $value ? 1 : 0;
        }

        return $value;
    }
    // =========================================================================
    // FITUR BARU: TRANSACTION & CASCADE (Untuk Visual Builder Join)
    // =========================================================================

    /**
     * Mulai transaksi database.
     */
    public function beginTransaction(): void
    {
        if (!$this->pdo->inTransaction()) {
            $this->pdo->beginTransaction();
        }
    }

    /**
     * Commit transaksi.
     */
    public function commit(): void
    {
        if ($this->pdo->inTransaction()) {
            $this->pdo->commit();
        }
    }

    /**
     * Rollback transaksi jika ada error.
     */
    public function rollBack(): void
    {
        if ($this->pdo->inTransaction()) {
            $this->pdo->rollBack();
        }
    }

    /**
     * Insert banyak baris sekaligus dalam satu transaksi.
     * @param array<int, array<string, mixed>> $rows
     * @return array<int, int> Array of inserted IDs.
     */
    public function insertBatch(string $slug, array $rows): array
    {
        if (empty($rows)) {
            throw new InvalidArgumentException('No rows provided for batch insert.');
        }
        $this->beginTransaction();
        $ids = [];
        try {
            foreach ($rows as $row) {
                $ids[] = $this->insert($slug, $row);
            }
            $this->commit();
            return $ids;
        } catch (Throwable $e) {
            $this->rollBack();
            throw $e;
        }
    }

    /**
     * Hapus record utama dan cascade ke tabel anak (jika ada di entity_relations).
     */
    public function deleteCascade(string $slug, int $id): int
    {
        if ($id <= 0) {
            throw new InvalidArgumentException('Invalid record id.');
        }
        [$table] = $this->resolveSchemaAndColumns($slug);

        $this->beginTransaction();
        try {
            // 1. Cek apakah tabel entity_relations ada (aman jika belum dibuat)
            $checkRel = $this->pdo->query("SHOW TABLES LIKE 'entity_relations'");
            $hasRelations = ($checkRel->rowCount() > 0);

            if ($hasRelations) {
                // 2. Cari relasi CASCADE di mana tabel ini adalah parent
                $stmtRel = $this->pdo->prepare(
                    'SELECT child_table, child_column, parent_column FROM entity_relations 
                     WHERE parent_table = :table AND on_delete_rule = :rule'
                );
                $stmtRel->execute([':table' => $table, ':rule' => 'CASCADE']);
                $relations = $stmtRel->fetchAll(PDO::FETCH_ASSOC);

                // 3. Hapus record anak terlebih dahulu
                foreach ($relations as $rel) {
                    $childTable = (string) $rel['child_table'];
                    $childCol = (string) $rel['child_column'];
                    
                    // Validasi ketat untuk cegah SQL injection pada nama tabel/kolom dinamis
                    if (!str_starts_with($childTable, 'ud_') || !preg_match('/^ud_[a-z0-9_]+$/', $childTable)) {
                        continue;
                    }
                    if (!preg_match('/^[a-z][a-z0-9_]{0,62}$/', $childCol)) {
                        continue;
                    }

                    $stmtDel = $this->pdo->prepare(sprintf('DELETE FROM `%s` WHERE `%s` = :val', $childTable, $childCol));
                    $stmtDel->execute([':val' => $id]);
                }
            }

            // 4. Hapus record utama
            $stmtMain = $this->pdo->prepare(sprintf('DELETE FROM `%s` WHERE `id` = :id', $table));
            $stmtMain->execute([':id' => $id]);
            $affected = $stmtMain->rowCount();

            $this->commit();
            return $affected;
        } catch (Throwable $e) {
            $this->rollBack();
            throw $e;
        }
    }
}
