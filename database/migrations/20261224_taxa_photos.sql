-- New photos of two species (same file names, new authors): upload the two JPEGs in assets/img/taxa/ together with this.
-- Safe to run twice.
--   mysql -u root mantar_db < database/migrations/20261224_taxa_photos.sql
SET NAMES utf8mb4;

UPDATE taxa SET image_path = 'assets/img/taxa/amanita-muscaria.jpg', image_credit = 'Holger Krisp — CC BY 3.0 — Wikimedia Commons' WHERE scientific_name = 'Amanita muscaria';
UPDATE taxa SET image_path = 'assets/img/taxa/cantharellus-cibarius.jpg', image_credit = 'Andreas Kunze — CC BY-SA 4.0 — Wikimedia Commons' WHERE scientific_name = 'Cantharellus cibarius';
