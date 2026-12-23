-- Provinces where desert truffles are recorded, each with its source. Safe to run twice; needs the province_records table.
-- The review names the ten provinces for Terfezia boudieri and gives April-May. The Eskişehir source is a news report that
-- does not name the species, so that row is shown as "Terfezia sp." and never as a confirmed T. boudieri record.
SET NAMES utf8mb4;

INSERT INTO province_records (taxon_id, reported_name, province, decimal_latitude, decimal_longitude, seasons, source_name, source_url)
SELECT t.id, v.reported_name, v.province, v.lat, v.lon, v.seasons, v.source_name, v.source_url FROM taxa t JOIN (
SELECT NULL AS reported_name, 'Konya' AS province, 37.8746 AS lat, 32.4932 AS lon, 'spring' AS seasons, 'Atila ve Kazankaya (2022), Mantar Dergisi 13 (Özel Sayı)' AS source_name, 'https://dergipark.org.tr/en/pub/mantar/article/1185592' AS source_url
UNION ALL SELECT NULL AS reported_name, 'Karaman' AS province, 37.1811 AS lat, 33.2222 AS lon, 'spring' AS seasons, 'Atila ve Kazankaya (2022), Mantar Dergisi 13 (Özel Sayı)' AS source_name, 'https://dergipark.org.tr/en/pub/mantar/article/1185592' AS source_url
UNION ALL SELECT NULL AS reported_name, 'Niğde' AS province, 37.9698 AS lat, 34.6766 AS lon, 'spring' AS seasons, 'Atila ve Kazankaya (2022), Mantar Dergisi 13 (Özel Sayı)' AS source_name, 'https://dergipark.org.tr/en/pub/mantar/article/1185592' AS source_url
UNION ALL SELECT NULL AS reported_name, 'Gaziantep' AS province, 37.0662 AS lat, 37.3833 AS lon, 'spring' AS seasons, 'Atila ve Kazankaya (2022), Mantar Dergisi 13 (Özel Sayı)' AS source_name, 'https://dergipark.org.tr/en/pub/mantar/article/1185592' AS source_url
UNION ALL SELECT NULL AS reported_name, 'Şanlıurfa' AS province, 37.1674 AS lat, 38.7955 AS lon, 'spring' AS seasons, 'Atila ve Kazankaya (2022), Mantar Dergisi 13 (Özel Sayı)' AS source_name, 'https://dergipark.org.tr/en/pub/mantar/article/1185592' AS source_url
UNION ALL SELECT NULL AS reported_name, 'Malatya' AS province, 38.3552 AS lat, 38.3095 AS lon, 'spring' AS seasons, 'Atila ve Kazankaya (2022), Mantar Dergisi 13 (Özel Sayı)' AS source_name, 'https://dergipark.org.tr/en/pub/mantar/article/1185592' AS source_url
UNION ALL SELECT NULL AS reported_name, 'Elazığ' AS province, 38.6748 AS lat, 39.2225 AS lon, 'spring' AS seasons, 'Atila ve Kazankaya (2022), Mantar Dergisi 13 (Özel Sayı)' AS source_name, 'https://dergipark.org.tr/en/pub/mantar/article/1185592' AS source_url
UNION ALL SELECT NULL AS reported_name, 'Batman' AS province, 37.8874 AS lat, 41.1322 AS lon, 'spring' AS seasons, 'Atila ve Kazankaya (2022), Mantar Dergisi 13 (Özel Sayı)' AS source_name, 'https://dergipark.org.tr/en/pub/mantar/article/1185592' AS source_url
UNION ALL SELECT NULL AS reported_name, 'Uşak' AS province, 38.6742 AS lat, 29.4059 AS lon, 'spring' AS seasons, 'Atila ve Kazankaya (2022), Mantar Dergisi 13 (Özel Sayı)' AS source_name, 'https://dergipark.org.tr/en/pub/mantar/article/1185592' AS source_url
UNION ALL SELECT NULL AS reported_name, 'Denizli' AS province, 37.7830 AS lat, 29.0963 AS lon, 'spring' AS seasons, 'Atila ve Kazankaya (2022), Mantar Dergisi 13 (Özel Sayı)' AS source_name, 'https://dergipark.org.tr/en/pub/mantar/article/1185592' AS source_url
UNION ALL SELECT 'Terfezia sp.' AS reported_name, 'Eskişehir' AS province, 39.7667 AS lat, 30.5256 AS lon, 'spring' AS seasons, 'Haber7, 3 Mayıs 2026: Odunpazarı kırsalında toplanan “dolaman” mantarı' AS source_name, 'https://www.haber7.com/eskisehir/3624870-vatandasin-altin-bulsam-bu-kadar-sevinmem-dedigi-urunun-kilogrami-2-bin-liraya-dayandi' AS source_url
) v WHERE t.scientific_name = 'Terfezia boudieri'
ON DUPLICATE KEY UPDATE reported_name = VALUES(reported_name), decimal_latitude = VALUES(decimal_latitude), decimal_longitude = VALUES(decimal_longitude),
    seasons = VALUES(seasons), source_name = VALUES(source_name), source_url = VALUES(source_url);
