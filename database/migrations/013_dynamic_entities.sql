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

CREATE TABLE IF NOT EXISTS `entity_relations` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `source_entity_id` BIGINT UNSIGNED NOT NULL,
  `target_entity_id` BIGINT UNSIGNED NOT NULL,
  `relation_type` ENUM('one_to_many', 'many_to_one', 'many_to_many') NOT NULL DEFAULT 'many_to_one',
  `fk_column` VARCHAR(64) NOT NULL,
  `on_delete_rule` ENUM('RESTRICT', 'CASCADE', 'SET_NULL') NOT NULL DEFAULT 'RESTRICT',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_rel_source` (`source_entity_id`),
  KEY `idx_rel_target` (`target_entity_id`),
  CONSTRAINT `fk_rel_source` FOREIGN KEY (`source_entity_id`) REFERENCES `entity_schemas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rel_target` FOREIGN KEY (`target_entity_id`) REFERENCES `entity_schemas` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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