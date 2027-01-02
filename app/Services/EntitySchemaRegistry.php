<?php
declare(strict_types=1);

namespace App\Services;

use InvalidArgumentException;
use PDO;

final class EntitySchemaRegistry
{
    public const TABLE_PREFIX = 'ud_';

    private const RESERVED_TABLES = [
        'users',
        'members',
        'settings',
        'pages',
        'site_pages',
        'articles',
        'custom_assets',
        'seo_meta',
        'rate_limits',
        'entity_schemas',
        'entity_relations',
        'api_tokens',
        '_migrations',
    ];

    private const COLUMN_TYPES = [
        'string'   => 'VARCHAR(255)',
        'text'     => 'LONGTEXT',
        'int'      => 'INT',
        'bigint'   => 'BIGINT',
        'decimal'  => 'DECIMAL(14,2)',
        'bool'     => 'TINYINT(1)',
        'date'     => 'DATE',
        'datetime' => 'DATETIME',
        'json'     => 'LONGTEXT',
    ];

    private const ALLOWED_RELATIONS = ['one_to_many', 'many_to_one', 'many_to_many'];
    private const ALLOWED_ON_DELETE = ['RESTRICT', 'CASCADE', 'SET_NULL'];

    public function __construct(private readonly PDO $pdo)
    {
    }

    public function normalizeSlug(string $slug): string
    {
        $clean = strtolower(trim($slug));
        $clean = preg_replace('/[^a-z0-9_]+/', '_', $clean) ?? '';
        $clean = trim($clean, '_');

        if ($clean === '' || strlen($clean) > 48 || !preg_match('/^[a-z][a-z0-9_]*$/', $clean)) {
            throw new InvalidArgumentException('Invalid entity slug.');
        }

        return $clean;
    }

    public function toTableName(string $slug): string
    {
        $cleanSlug = $this->normalizeSlug($slug);
        $table = self::TABLE_PREFIX . $cleanSlug;

        if (strlen($table) > 64 || in_array($table, self::RESERVED_TABLES, true)) {
            throw new InvalidArgumentException('Reserved or invalid dynamic table name.');
        }

        return $table;
    }

    public function assertColumnName(string $column): string
    {
        $clean = strtolower(trim($column));
        if (in_array($clean, ['id', 'created_at', 'updated_at'], true) || !preg_match('/^[a-z][a-z0-9_]{0,62}$/', $clean)) {
            throw new InvalidArgumentException('Invalid column name: ' . $column);
        }

        return $clean;
    }

    public function assertRelationColumnName(string $column): string
    {
        $clean = strtolower(trim($column));
        if (!preg_match('/^[a-z][a-z0-9_]{0,62}$/', $clean)) {
            throw new InvalidArgumentException('Invalid relation column name: ' . $column);
        }

        return $clean;
    }

    /**
     * @param array<int, array<string, mixed>> $fields
     * @return array<int, array{name:string,type:string,sql_type:string,nullable:bool}>
     */
    public function validateFields(array $fields): array
    {
        if ($fields === []) {
            throw new InvalidArgumentException('At least one field is required.');
        }

        $normalized = [];
        $seen = [];

        foreach ($fields as $field) {
            if (!is_array($field)) {
                throw new InvalidArgumentException('Malformed field definition.');
            }
            $name = $this->assertColumnName((string) ($field['name'] ?? ''));
            if (isset($seen[$name])) {
                throw new InvalidArgumentException('Duplicate column: ' . $name);
            }
            $seen[$name] = true;

            $type = strtolower(trim((string) ($field['type'] ?? '')));
            if (!isset(self::COLUMN_TYPES[$type])) {
                throw new InvalidArgumentException('Unsupported column type: ' . $type);
            }

            $nullable = (bool) ($field['nullable'] ?? false);
            $normalized[] = [
                'name'     => $name,
                'type'     => $type,
                'sql_type' => self::COLUMN_TYPES[$type],
                'nullable' => $nullable,
            ];
        }

        return $normalized;
    }

    public function validateRelationType(string $type): string
    {
        $clean = strtolower(trim($type));
        if (!in_array($clean, self::ALLOWED_RELATIONS, true)) {
            throw new InvalidArgumentException('Unsupported relation type.');
        }

        return $clean;
    }

    public function validateOnDeleteRule(string $rule): string
    {
        $clean = strtoupper(trim($rule));
        if (!in_array($clean, self::ALLOWED_ON_DELETE, true)) {
            throw new InvalidArgumentException('Unsupported ON DELETE rule.');
        }

        return $clean;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findActiveSchemaBySlug(string $slug): ?array
    {
        $cleanSlug = $this->normalizeSlug($slug);
        $stmt = $this->pdo->prepare(
            'SELECT id, slug, table_name, display_name, fields_json, is_active FROM entity_schemas WHERE slug = :slug AND is_active = 1 LIMIT 1'
        );
        $stmt->execute([':slug' => $cleanSlug]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /**
     * Ambil semua relasi yang melibatkan tabel tertentu (sebagai parent ATAU child).
     * Menerima slug (produk) ATAU nama tabel fisik (ud_produk).
     * @return array<int, array{id:int,parent_table:string,child_table:string,parent_column:string,child_column:string,relation_type:string,on_delete_rule:string}>
     */
    public function getRelationsForTable(string $table): array
    {
        $clean = strtolower(trim($table));
        $tableName = str_starts_with($clean, 'ud_') ? $clean : $this->toTableName($this->normalizeSlug($clean));

        $stmt = $this->pdo->prepare(
            'SELECT id, parent_table, child_table, parent_column, child_column, relation_type, on_delete_rule
             FROM entity_relations
             WHERE parent_table = :table1 OR child_table = :table2
             ORDER BY id ASC'
        );
        $stmt->execute([':table1' => $tableName, ':table2' => $tableName]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Simpan atau update aturan relasi.
     * @param array{parent_slug:string,child_slug:string,parent_column:string,child_column:string,type?:string,on_delete?:string} $data
     */
    public function saveRelation(array $data): int
    {
        $parentTable = $this->toTableName((string) ($data['parent_slug'] ?? ''));
        $childTable  = $this->toTableName((string) ($data['child_slug'] ?? ''));
        $parentCol   = $this->assertRelationColumnName((string) ($data['parent_column'] ?? ''));
        $childCol    = $this->assertRelationColumnName((string) ($data['child_column'] ?? ''));
        $type        = $this->validateRelationType((string) ($data['type'] ?? 'one_to_many'));
        $rule        = $this->validateOnDeleteRule((string) ($data['on_delete'] ?? 'RESTRICT'));

        $stmt = $this->pdo->prepare(
            'INSERT INTO entity_relations
                (parent_table, child_table, parent_column, child_column, relation_type, on_delete_rule)
             VALUES (:pt, :ct, :pc, :cc, :type, :rule)
             ON DUPLICATE KEY UPDATE
                id             = LAST_INSERT_ID(id),
                relation_type  = VALUES(relation_type),
                on_delete_rule = VALUES(on_delete_rule),
                updated_at     = NOW()'
        );
        $stmt->execute([
            ':pt'   => $parentTable,
            ':ct'   => $childTable,
            ':pc'   => $parentCol,
            ':cc'   => $childCol,
            ':type' => $type,
            ':rule' => $rule,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Hapus satu aturan relasi berdasarkan ID.
     */
    public function deleteRelation(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM entity_relations WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->rowCount() > 0;
    }
}