-- Tables for map records from outside the platform. Safe to run twice. Run before the two data files of the same date.
--   mysql -u root mantar_db < database/migrations/20261223_external_record_tables.sql
SET NAMES utf8mb4;

-- Occurrences mirrored from GBIF by scripts/import_gbif.php. Kept apart from observations: they never enter the verification queue.
CREATE TABLE IF NOT EXISTS gbif_occurrences (
    gbif_key          BIGINT UNSIGNED NOT NULL COMMENT 'gbif.org/occurrence/<key>',
    taxon_id          INT UNSIGNED NOT NULL,
    decimal_latitude  DECIMAL(9,6) NOT NULL,
    decimal_longitude DECIMAL(9,6) NOT NULL,
    uncertainty_m     INT UNSIGNED NULL COMMENT 'NULL: the source does not say',
    event_date        DATE NOT NULL,
    locality_name     VARCHAR(255) NULL,
    recorded_by       VARCHAR(150) NOT NULL,
    license           VARCHAR(20) NOT NULL,
    PRIMARY KEY (gbif_key),
    KEY idx_gbif_taxon (taxon_id),
    CONSTRAINT fk_gbif_taxon FOREIGN KEY (taxon_id) REFERENCES taxa (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- "Known from this province" with a published source. The marker stands on the province centre, not on a find spot.
CREATE TABLE IF NOT EXISTS province_records (
    id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
    taxon_id          INT UNSIGNED NOT NULL COMMENT 'the taxon it is found under in search and filters',
    reported_name     VARCHAR(150) NULL COMMENT 'set when the source does not confirm the species; shown instead of the taxon name',
    province          VARCHAR(50) NOT NULL,
    decimal_latitude  DECIMAL(9,6) NOT NULL,
    decimal_longitude DECIMAL(9,6) NOT NULL,
    seasons           SET('spring', 'summer', 'autumn', 'winter') NOT NULL,
    source_name       VARCHAR(255) NOT NULL,
    source_url        VARCHAR(500) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_province_taxon (taxon_id, province),
    CONSTRAINT fk_province_taxon FOREIGN KEY (taxon_id) REFERENCES taxa (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
