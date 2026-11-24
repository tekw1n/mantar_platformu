-- Adds taxa.recipe_title and taxa.recipe_notes. Safe to run twice (MariaDB 10.4+ / MySQL 5.7+ / 8.0).
--   mysql -u root mantar_db < database/migrations/20261125_add_taxa_recipe_fields.sql
SET NAMES utf8mb4;

SET @sql = (SELECT IF(COUNT(*) = 0,
    'ALTER TABLE taxa ADD COLUMN recipe_title VARCHAR(200) NULL AFTER image_credit',
    'DO 0')
  FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'taxa' AND COLUMN_NAME = 'recipe_title');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(COUNT(*) = 0,
    'ALTER TABLE taxa ADD COLUMN recipe_notes TEXT NULL AFTER recipe_title',
    'DO 0')
  FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'taxa' AND COLUMN_NAME = 'recipe_notes');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
