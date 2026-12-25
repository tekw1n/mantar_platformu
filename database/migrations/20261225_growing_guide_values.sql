-- Two old oyster growing guides: values that contradicted the sourced growing page (yetistirme.php) now match it.
--   mysql -u root mantar_db < database/migrations/20261225_growing_guide_values.sql
-- Safe to run twice: only the exact old phrases are replaced, so any other edit of the texts is kept.
-- Sources: edis.ifas.ufl.edu/publication/SS662 (straw length, spawn rate, spawn run, flushes),
--   www.ncat.org/publication/mushroom-cultivation (spawn rate, fruiting temperature)
SET NAMES utf8mb4;
START TRANSACTION;

UPDATE guides SET content = REPLACE(content,
  '10-14 gün karanlık ve ılık', '2-3 hafta karanlık ve ılık')
WHERE slug = 'istiridye-mantari-yetistiriciligi';

UPDATE guides SET content = REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(content,
  'Samanı 5-10 cm parçalara', 'Samanı 10-13 cm parçalara'),
  'Ağırlıkça yaklaşık %3-5 oranında', 'Ağırlıkça %5-10 oranında'),
  'Torbaları 18-25 °C, karanlık ve sakin bir ortamda 10-21 gün bekletin', 'Torbaları 24-25 °C, karanlık ve sakin bir ortamda 2-3 hafta bekletin'),
  'Torbaları 12-20 °C, yüksek', 'Torbaları 13-20 °C, yüksek'),
  'Bir hasattan sonra 1-2 dalga daha', 'İlk hasattan sonra 2-4 dalga daha')
WHERE slug = 'istiridye-mantari-saman-misel-yetistirme';

COMMIT;
