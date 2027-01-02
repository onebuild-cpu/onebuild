-- Migration 006: Internal category for core site landing pages (Home, About, Contact, etc.)
INSERT INTO `categories` (`name`, `slug`, `description`, `is_active`)
SELECT 'System / Site Pages', 'site-pages', 'Core site pages (slugs: home, about, how-it-works, contact, privacy, terms, disclosure, artikel).', 0
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `categories` WHERE `slug` = 'site-pages');
