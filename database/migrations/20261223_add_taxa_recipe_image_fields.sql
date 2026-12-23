-- Adds taxa.recipe_image_path and taxa.recipe_image_credit. Safe to run twice (MariaDB 10.4+ / MySQL 5.7+ / 8.0).
--   mysql -u root mantar_db < database/migrations/20261223_add_taxa_recipe_image_fields.sql
SET NAMES utf8mb4;

SET @sql = (SELECT IF(COUNT(*) = 0,
    'ALTER TABLE taxa ADD COLUMN recipe_image_path VARCHAR(255) NULL AFTER recipe_notes',
    'DO 0')
  FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'taxa' AND COLUMN_NAME = 'recipe_image_path');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(COUNT(*) = 0,
    'ALTER TABLE taxa ADD COLUMN recipe_image_credit VARCHAR(255) NULL AFTER recipe_image_path',
    'DO 0')
  FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'taxa' AND COLUMN_NAME = 'recipe_image_credit');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Dish photos from Wikimedia Commons (scripts/download_taxa_images.php --recipes); idempotent.
UPDATE taxa SET recipe_image_path = 'assets/img/recipes/amanita-caesarea.jpg', recipe_image_credit = 'LoopZilla — CC BY-SA 3.0 — Wikimedia Commons' WHERE scientific_name = 'Amanita caesarea' AND edibility = 'edible';
UPDATE taxa SET recipe_image_path = 'assets/img/recipes/boletus-edulis.jpg', recipe_image_credit = 'McPig — CC BY 2.0 — Wikimedia Commons' WHERE scientific_name = 'Boletus edulis' AND edibility = 'edible';
UPDATE taxa SET recipe_image_path = 'assets/img/recipes/cantharellus-cibarius.jpg', recipe_image_credit = 'Arnaud 25 — CC BY-SA 3.0 — Wikimedia Commons' WHERE scientific_name = 'Cantharellus cibarius' AND edibility = 'edible';
UPDATE taxa SET recipe_image_path = 'assets/img/recipes/agaricus-campestris.jpg', recipe_image_credit = 'Tamorlan — CC BY 3.0 — Wikimedia Commons' WHERE scientific_name = 'Agaricus campestris' AND edibility = 'edible';
UPDATE taxa SET recipe_image_path = 'assets/img/recipes/lactarius-deliciosus.jpg', recipe_image_credit = 'Saintfevrier — CC BY-SA 3.0 — Wikimedia Commons' WHERE scientific_name = 'Lactarius deliciosus' AND edibility = 'edible';
UPDATE taxa SET recipe_image_path = 'assets/img/recipes/pleurotus-ostreatus.jpg', recipe_image_credit = 'Hyeon-Jeong Suk — CC BY 2.0 — Wikimedia Commons' WHERE scientific_name = 'Pleurotus ostreatus' AND edibility = 'edible';
UPDATE taxa SET recipe_image_path = 'assets/img/recipes/morchella-esculenta.jpg', recipe_image_credit = 'Benoît Prieur — CC0 — Wikimedia Commons' WHERE scientific_name = 'Morchella esculenta' AND edibility = 'edible';
UPDATE taxa SET recipe_image_path = 'assets/img/recipes/armillaria-mellea.jpg', recipe_image_credit = 'Prof.lumacorno — CC BY-SA 4.0 — Wikimedia Commons' WHERE scientific_name = 'Armillaria mellea' AND edibility = 'edible';
