-- Migration 008: Move categories from pages to articles
-- Pages now use a unique flat slug directly (/{slug}) and is_site_page flag for system overrides.

-- 1. Add category_id to articles
ALTER TABLE `articles`
  ADD COLUMN `category_id` INT UNSIGNED NULL AFTER `id`,
  ADD INDEX `idx_articles_category_id` (`category_id`),
  ADD CONSTRAINT `fk_articles_category`
    FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`)
    ON DELETE SET NULL;

-- 2. Preserve site-pages override marker before removing category_id from pages
ALTER TABLE `pages`
  ADD COLUMN `is_site_page` TINYINT(1) NOT NULL DEFAULT 0 AFTER `slug`;

UPDATE `pages` p
INNER JOIN `categories` c ON c.id = p.category_id
SET p.is_site_page = 1
WHERE c.slug = 'site-pages';

-- 3. Remove FK & category_id from pages, enforce global unique slug
ALTER TABLE `pages`
  DROP FOREIGN KEY `fk_pages_category`,
  DROP INDEX `uniq_pages_category_slug`,
  DROP COLUMN `category_id`,
  ADD UNIQUE KEY `uniq_pages_slug` (`slug`);

-- 4. Remove internal site-pages category (no longer needed)
DELETE FROM `categories` WHERE `slug` = 'site-pages';