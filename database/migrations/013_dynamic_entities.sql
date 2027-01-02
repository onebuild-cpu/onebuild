CREATE TABLE IF NOT EXISTS `entity_schemas` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug` VARCHAR(64) NOT NULL,
  `table_name` VARCHAR(64) NOT NULL,
  `display_name` VARCHAR(120) NOT NULL,
  `fields_json` LONGTEXT NOT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_entity_slug` (`slug`),
  UNIQUE KEY `uniq_entity_table` (`table_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- entity_relations TIDAK dibuat di sini.
-- Tabel ini didefinisikan di 014_entity_relations.sql dengan skema
-- (parent_table/child_table/parent_column/child_column) yang dipakai oleh
-- EntitySchemaRegistry.php, QueryCompiler.php, dan EntityWriter.php.
-- Migrasi ini sebelumnya membuat tabel entity_relations dengan skema lain
-- (source_entity_id/target_entity_id) yang tidak dipakai kode manapun, dan
-- karena CREATE TABLE IF NOT EXISTS, itu membuat 014 menjadi no-op dan
-- seluruh query relasi dinamis gagal dengan "Unknown column".

CREATE TABLE IF NOT EXISTS `api_tokens` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `token_hash` CHAR(64) NOT NULL,
  `scopes_json` JSON NOT NULL,
  `allowed_entities_json` JSON NOT NULL,
  `rate_limit_per_min` INT UNSIGNED NOT NULL DEFAULT 60,
  `expires_at` DATETIME NULL DEFAULT NULL,
  `revoked_at` DATETIME NULL DEFAULT NULL,
  `last_used_at` DATETIME NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_token_hash` (`token_hash`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;