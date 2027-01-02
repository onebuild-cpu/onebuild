<?php
namespace App\Core;

use PDO;
use InvalidArgumentException;

/**
 * Compiles a safe JSON query definition (including multi-table JOINs)
 * into a parameterized PDO SQL query.
 */
class QueryCompiler
{
    public const MAX_JOINS = 15;

    /** @var array<string, array{columns:array<int,string>,order:array<int,string>}> */
    private static array $dynamicTables = [];

    private const ALLOWED_TABLES = [
        'articles' => [
            'columns' => ['id', 'category_id', 'title', 'slug', 'excerpt', 'content', 'thumbnail', 'status', 'created_at', 'updated_at'],
            'order'   => ['id', 'title', 'created_at', 'updated_at'],
        ],
        'pages' => [
            'columns' => ['id', 'title', 'slug', 'is_site_page', 'html_content', 'status', 'created_at', 'updated_at'],
            'order'   => ['id', 'title', 'created_at', 'updated_at'],
        ],
        'categories' => [
            'columns' => ['id', 'name', 'slug', 'description', 'is_active', 'created_at', 'updated_at'],
            'order'   => ['id', 'name', 'created_at', 'updated_at'],
        ],
        'media_assets' => [
            'columns' => ['id', 'title', 'file_path', 'alt_text', 'file_size', 'width', 'height', 'created_at'],
            'order'   => ['id', 'title', 'created_at'],
        ],
    ];

    private const BASE_RELATION_HINTS = [
        ['from_table' => 'articles', 'from_col' => 'category_id', 'to_table' => 'categories', 'to_col' => 'id'],
    ];

    private static array $relationHints = self::BASE_RELATION_HINTS;

    private const ALLOWED_OPERATORS = ['=', '!=', '<', '<=', '>', '>=', 'LIKE'];
    private const ALLOWED_JOIN_TYPES = ['INNER', 'LEFT'];

    public static function compile(array $config): array
    {
        $baseTable = strtolower(trim((string) ($config['table'] ?? '')));
        if (!self::hasTable($baseTable)) {
            throw new InvalidArgumentException('Tabel tidak diizinkan: ' . $baseTable);
        }

        $baseAlias = 't0';
        $aliasMap = [$baseAlias => $baseTable];

        $sqlJoins = [];
        $joins = is_array($config['joins'] ?? null) ? $config['joins'] : [];
        if (count($joins) > self::MAX_JOINS) {
            throw new InvalidArgumentException('Jumlah JOIN melebihi batas maksimum (' . self::MAX_JOINS . ').');
        }

        foreach ($joins as $idx => $join) {
            if (!is_array($join)) {
                continue;
            }
            $joinType = strtoupper(trim((string) ($join['type'] ?? 'LEFT')));
            if (!in_array($joinType, self::ALLOWED_JOIN_TYPES, true)) {
                throw new InvalidArgumentException('Tipe JOIN tidak valid.');
            }
            $joinTable = strtolower(trim((string) ($join['table'] ?? '')));
            if (!self::hasTable($joinTable)) {
                throw new InvalidArgumentException('Tabel JOIN tidak diizinkan: ' . $joinTable);
            }
            $rawAlias = strtolower(trim((string) ($join['alias'] ?? ('j' . ($idx + 1)))));
            if (!preg_match('/^j[a-z0-9_]{0,15}$/', $rawAlias) || isset($aliasMap[$rawAlias])) {
                throw new InvalidArgumentException('Alias JOIN tidak valid atau duplikat: ' . $rawAlias);
            }
            $leftAlias = strtolower(trim((string) ($join['left_alias'] ?? $baseAlias)));
            if (!isset($aliasMap[$leftAlias])) {
                throw new InvalidArgumentException('Alias sumber JOIN belum terdaftar: ' . $leftAlias);
            }

            $leftCols = self::tableColumns($aliasMap[$leftAlias]);
            $rightCols = self::tableColumns($joinTable);
            $leftCol = trim((string) ($join['left_col'] ?? ''));
            $rightCol = trim((string) ($join['right_col'] ?? ''));
            if (!in_array($leftCol, $leftCols, true) || !in_array($rightCol, $rightCols, true)) {
                throw new InvalidArgumentException('Kolom relasi JOIN tidak valid.');
            }

            $op = trim((string) ($join['op'] ?? '='));
            if (!in_array($op, ['=', '!=', '<', '<=', '>', '>='], true)) {
                $op = '=';
            }

            $aliasMap[$rawAlias] = $joinTable;
            $sqlJoins[] = "{$joinType} JOIN `{$joinTable}` AS `{$rawAlias}` ON `{$leftAlias}`.`{$leftCol}` {$op} `{$rawAlias}`.`{$rightCol}`";
        }

        $hasJoins = !empty($sqlJoins);
        $distinct = !empty($config['distinct']) ? 'DISTINCT ' : '';
        $selectCols = $config['select'] ?? ['*'];
        $selectParts = [];

        if (!is_array($selectCols) || empty($selectCols) || in_array('*', $selectCols, true)) {
            foreach ($aliasMap as $alias => $tbl) {
                foreach (self::tableColumns($tbl) as $col) {
                    $selectParts[] = $hasJoins ? "`{$alias}`.`{$col}` AS `{$alias}__{$col}`" : "`{$alias}`.`{$col}`";
                }
            }
        } else {
            foreach ($selectCols as $rawCol) {
                $parsed = self::resolveQualifiedColumn((string) $rawCol, $aliasMap, $baseAlias);
                if ($parsed === null) {
                    continue;
                }
                [$alias, $col] = $parsed;
                $selectParts[] = $hasJoins ? "`{$alias}`.`{$col}` AS `{$alias}__{$col}`" : "`{$alias}`.`{$col}`";
            }
        }

        if (empty($selectParts)) {
            throw new InvalidArgumentException('Tidak ada kolom SELECT yang valid.');
        }

        $sql = 'SELECT ' . $distinct . implode(', ', $selectParts) . " FROM `{$baseTable}` AS `{$baseAlias}`";
        if ($hasJoins) {
            $sql .= ' ' . implode(' ', $sqlJoins);
        }

        $params = [];
        $whereParts = [];
        $filters = $config['filters'] ?? [];
        if (is_array($filters)) {
            foreach ($filters as $idx => $filter) {
                if (!is_array($filter)) {
                    continue;
                }
                $parsed = self::resolveQualifiedColumn((string) ($filter['column'] ?? ''), $aliasMap, $baseAlias);
                $op = strtoupper(trim((string) ($filter['operator'] ?? '=')));
                $val = $filter['value'] ?? '';
                if ($parsed === null || !in_array($op, self::ALLOWED_OPERATORS, true)) {
                    continue;
                }
                [$alias, $col] = $parsed;
                $paramName = ':p_' . $idx;
                if ($op === 'LIKE') {
                    $val = '%' . (string) $val . '%';
                }
                $whereParts[] = "`{$alias}`.`{$col}` {$op} {$paramName}";
                $params[$paramName] = $val;
            }
        }
        if (!empty($whereParts)) {
            $sql .= ' WHERE ' . implode(' AND ', $whereParts);
        }

        $orderParsed = self::resolveQualifiedColumn((string) ($config['order_by'] ?? 'id'), $aliasMap, $baseAlias, true) ?? [$baseAlias, 'id'];
        [$orderAlias, $orderCol] = $orderParsed;
        $orderDir = strtoupper(trim((string) ($config['order_dir'] ?? 'DESC')));
        if ($orderDir !== 'ASC' && $orderDir !== 'DESC') {
            $orderDir = 'DESC';
        }
        $sql .= " ORDER BY `{$orderAlias}`.`{$orderCol}` {$orderDir}";

        $limit = max(1, min(50, (int) ($config['limit'] ?? 6)));
        $sql .= " LIMIT {$limit}";

        return ['sql' => $sql, 'params' => $params];
    }

    private static function resolveQualifiedColumn(string $expr, array $aliasMap, string $defaultAlias, bool $orderMode = false): ?array
    {
        $expr = trim($expr);
        if ($expr === '') {
            return null;
        }
        $alias = $defaultAlias;
        $col = $expr;
        if (strpos($expr, '__') !== false) {
            [$a, $c] = explode('__', $expr, 2);
            $alias = strtolower(trim($a));
            $col = trim($c);
        } elseif (strpos($expr, '.') !== false) {
            [$a, $c] = explode('.', $expr, 2);
            $alias = strtolower(trim($a));
            $col = trim($c);
        }
        if (!isset($aliasMap[$alias])) {
            return null;
        }
        $pool = $orderMode ? self::tableOrderColumns($aliasMap[$alias]) : self::tableColumns($aliasMap[$alias]);
        return in_array($col, $pool, true) ? [$alias, $col] : null;
    }

    public static function execute(PDO $pdo, array $config): array
    {
        $compiled = self::withDynamicSchemas($pdo, static fn(): array => self::compile($config));
        $stmt = $pdo->prepare($compiled['sql']);
        $stmt->execute($compiled['params']);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Run a callback while active ud_* tables are allowed, then clear them again.
     */
    public static function withDynamicSchemas(PDO $pdo, callable $callback): array
    {
        self::loadDynamicSchemas($pdo);
        try {
            return $callback();
        } finally {
            self::$dynamicTables = [];
        }
    }

    public static function getSchema(): array { return array_merge(self::ALLOWED_TABLES, self::$dynamicTables); }
    public static function getRelationHints(): array { return self::$relationHints; }

    public static function setDynamicTables(array $tables): void
    {
        $normalized = [];
        foreach ($tables as $name => $spec) {
            $table = strtolower(trim((string) $name));
            if ($table === '' || !str_starts_with($table, 'ud_') || !preg_match('/^ud_[a-z0-9_]{1,60}$/', $table)) {
                continue;
            }
            if (!is_array($spec)) {
                continue;
            }
            $cols = array_values(array_unique(array_filter(
                array_map(static fn($c): string => strtolower(trim((string) $c)), (array) ($spec['columns'] ?? [])),
                static fn(string $c): bool => (bool) preg_match('/^[a-z][a-z0-9_]{0,62}$/', $c)
            )));
            if (!in_array('id', $cols, true)) {
                array_unshift($cols, 'id');
            }
            $order = array_values(array_intersect(
                array_map(static fn($c): string => strtolower(trim((string) $c)), (array) ($spec['order'] ?? ['id', 'created_at', 'updated_at'])),
                $cols
            ));
            $normalized[$table] = [
                'columns' => $cols,
                'order'   => $order !== [] ? $order : ['id'],
            ];
        }
        self::$dynamicTables = $normalized;
    }

    public static function loadDynamicSchemas(PDO $pdo): void
    {
        try {
            $stmt = $pdo->query('SELECT table_name, fields_json FROM entity_schemas WHERE is_active = 1');
            $rows = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
        } catch (\Throwable) {
            self::$dynamicTables = [];
            return;
        }

        $tables = [];
        foreach ($rows as $row) {
            $table = strtolower(trim((string) ($row['table_name'] ?? '')));
            if ($table === '' || !str_starts_with($table, 'ud_') || !preg_match('/^ud_[a-z0-9_]{1,60}$/', $table)) {
                continue;
            }
            $cols = ['id', 'created_at', 'updated_at'];
            $fields = json_decode((string) ($row['fields_json'] ?? '[]'), true);
            if (is_array($fields)) {
                foreach ($fields as $field) {
                    if (is_array($field) && isset($field['name'])) {
                        $col = strtolower(trim((string) $field['name']));
                        if (preg_match('/^[a-z][a-z0-9_]{0,62}$/', $col)) {
                            $cols[] = $col;
                        }
                    }
                }
            }
            $tables[$table] = [
                'columns' => array_values(array_unique($cols)),
                'order'   => ['id', 'created_at', 'updated_at'],
            ];
        }
        self::$dynamicTables = $tables;
    }

    public static function hasTable(string $table): bool
    {
        $clean = strtolower(trim($table));
        return isset(self::ALLOWED_TABLES[$clean]) || isset(self::$dynamicTables[$clean]);
    }

    /** @return array<int, string> */
    private static function tableColumns(string $table): array
    {
        $clean = strtolower(trim($table));
        if (isset(self::ALLOWED_TABLES[$clean])) {
            return self::ALLOWED_TABLES[$clean]['columns'];
        }
        return self::$dynamicTables[$clean]['columns'] ?? [];
    }

    /** @return array<int, string> */
    private static function tableOrderColumns(string $table): array
    {
        $clean = strtolower(trim($table));
        if (isset(self::ALLOWED_TABLES[$clean])) {
            return self::ALLOWED_TABLES[$clean]['order'];
        }
        return self::$dynamicTables[$clean]['order'] ?? ['id'];
    }

    /**
     * Load relasi dinamis dari tabel entity_relations ke dalam $relationHints.
     * Dipanggil otomatis saat compile query.
     */
    public static function loadDynamicRelations(PDO $pdo): void
    {
        try {
            $stmt = $pdo->query('SELECT parent_table, parent_column, child_table, child_column FROM entity_relations');
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            $hints = self::BASE_RELATION_HINTS;
            $seen = [];
            foreach ($hints as $h) {
                $seen[$h['from_table'] . '.' . $h['from_col'] . '>' . $h['to_table'] . '.' . $h['to_col']] = true;
            }
            foreach ($rows as $row) {
                $hint = [
                    'from_table' => strtolower(trim((string) $row['parent_table'])),
                    'from_col'   => strtolower(trim((string) $row['parent_column'])),
                    'to_table'   => strtolower(trim((string) $row['child_table'])),
                    'to_col'     => strtolower(trim((string) $row['child_column'])),
                ];
                $sig = $hint['from_table'] . '.' . $hint['from_col'] . '>' . $hint['to_table'] . '.' . $hint['to_col'];
                if (!isset($seen[$sig])) {
                    $seen[$sig] = true;
                    $hints[] = $hint;
                }
            }
            self::$relationHints = $hints;
        } catch (\Throwable $e) {
            // Abaikan jika tabel belum ada
        }
    }
}