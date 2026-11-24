-- Adds taxa.image_path and taxa.image_credit. Safe to run twice (MariaDB 10.4+ / MySQL 5.7+ / 8.0).
--   mysql -u root mantar_db < database/migrations/20261125_add_taxa_image_fields.sql
SET NAMES utf8mb4;

SET @sql = (SELECT IF(COUNT(*) = 0,
    'ALTER TABLE taxa ADD COLUMN image_path VARCHAR(255) NULL AFTER description',
    'DO 0')
  FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'taxa' AND COLUMN_NAME = 'image_path');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(COUNT(*) = 0,
    'ALTER TABLE taxa ADD COLUMN image_credit VARCHAR(255) NULL AFTER image_path',
    'DO 0')
  FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'taxa' AND COLUMN_NAME = 'image_credit');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
