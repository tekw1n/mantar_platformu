-- Mantar Platformu schema (MariaDB 10.4+ / MySQL 8).
-- Does not create or select a database: import into an existing one.
--   local: mysql -u root mantar_db < database/schema.sql
-- Non-destructive: CREATE TABLE IF NOT EXISTS, no DROP statements.

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS users (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    username      VARCHAR(50)  NOT NULL,
    email         VARCHAR(190) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role          ENUM('user', 'mycologist', 'admin') NOT NULL DEFAULT 'user',
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_username (username),
    UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS taxa (
    id                   INT UNSIGNED NOT NULL AUTO_INCREMENT,
    gbif_usage_key       BIGINT UNSIGNED NULL,
    scientific_name      VARCHAR(190) NOT NULL,
    common_name_tr       VARCHAR(190) NULL,
    family               VARCHAR(100) NULL,
    edibility            ENUM('edible', 'inedible', 'poisonous', 'deadly', 'unknown') NOT NULL DEFAULT 'unknown',
    cap_features         TEXT NULL,
    gill_pore_features   TEXT NULL,
    stipe_volva_features TEXT NULL,
    spore_print_color    VARCHAR(100) NULL,
    description          TEXT NULL,
    image_path           VARCHAR(255) NULL,
    image_credit         VARCHAR(255) NULL,
    recipe_title         VARCHAR(200) NULL,
    recipe_notes         TEXT NULL,
    recipe_image_path    VARCHAR(255) NULL,
    recipe_image_credit  VARCHAR(255) NULL,
    recipe_image_subject VARCHAR(120) NULL, -- set when the photo shows the ingredient, not the dish
    created_at           TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_taxa_scientific_name (scientific_name),
    KEY idx_taxa_edibility (edibility),
    KEY idx_taxa_family (family)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS habitats (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    ecosystem   VARCHAR(150) NOT NULL,
    substrate   VARCHAR(150) NOT NULL COMMENT 'host tree or substrate',
    description TEXT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_habitats (ecosystem, substrate)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS species_habitats (
    taxon_id   INT UNSIGNED NOT NULL,
    habitat_id INT UNSIGNED NOT NULL,
    seasons    SET('spring', 'summer', 'autumn', 'winter') NOT NULL,
    PRIMARY KEY (taxon_id, habitat_id),
    CONSTRAINT fk_sh_taxon   FOREIGN KEY (taxon_id)   REFERENCES taxa (id)     ON DELETE CASCADE,
    CONSTRAINT fk_sh_habitat FOREIGN KEY (habitat_id) REFERENCES habitats (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Directional: taxon_id (usually edible) -> lookalike_taxon_id (the dangerous imposter).
-- RESTRICT on the lookalike side: deleting a dangerous taxon must not silently drop warnings.
CREATE TABLE IF NOT EXISTS lookalikes (
    id                     INT UNSIGNED NOT NULL AUTO_INCREMENT,
    taxon_id               INT UNSIGNED NOT NULL,
    lookalike_taxon_id     INT UNSIGNED NOT NULL,
    distinguishing_features TEXT NOT NULL,
    risk_level             ENUM('low', 'moderate', 'high', 'deadly') NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_lookalike_pair (taxon_id, lookalike_taxon_id),
    CONSTRAINT fk_la_taxon     FOREIGN KEY (taxon_id)           REFERENCES taxa (id) ON DELETE CASCADE,
    CONSTRAINT fk_la_lookalike FOREIGN KEY (lookalike_taxon_id) REFERENCES taxa (id) ON DELETE RESTRICT,
    CONSTRAINT chk_la_distinct CHECK (taxon_id <> lookalike_taxon_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Darwin Core occurrence record.
CREATE TABLE IF NOT EXISTS observations (
    id                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
    occurrence_id       CHAR(36) NOT NULL COMMENT 'DwC occurrenceID (UUID)',
    user_id             INT UNSIGNED NOT NULL,
    taxon_id            INT UNSIGNED NULL,
    scientific_name     VARCHAR(190) NULL COMMENT 'DwC scientificName as proposed by the observer',
    decimal_latitude    DECIMAL(9,6) NOT NULL,
    decimal_longitude   DECIMAL(9,6) NOT NULL,
    locality_name       VARCHAR(255) NULL,
    event_date          DATE NOT NULL,
    basis_of_record     VARCHAR(50)  NOT NULL DEFAULT 'HumanObservation',
    recorded_by         VARCHAR(150) NOT NULL,
    substrate_notes     TEXT NULL,
    verification_status ENUM('unverified', 'verified', 'disputed') NOT NULL DEFAULT 'unverified',
    verified_by         INT UNSIGNED NULL,
    verified_at         DATETIME NULL,
    created_at          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_obs_occurrence (occurrence_id),
    KEY idx_obs_status (verification_status),
    KEY idx_obs_taxon (taxon_id),
    KEY idx_obs_geo (decimal_latitude, decimal_longitude),
    CONSTRAINT fk_obs_user     FOREIGN KEY (user_id)     REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_obs_taxon    FOREIGN KEY (taxon_id)    REFERENCES taxa (id)  ON DELETE SET NULL,
    CONSTRAINT fk_obs_verifier FOREIGN KEY (verified_by) REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT chk_obs_lat CHECK (decimal_latitude  BETWEEN -90  AND 90),
    CONSTRAINT chk_obs_lon CHECK (decimal_longitude BETWEEN -180 AND 180)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS observation_photos (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    observation_id INT UNSIGNED NOT NULL,
    angle          ENUM('cap_top', 'gills_pores', 'stipe_base', 'bisection', 'habitat') NOT NULL,
    file_name      VARCHAR(100) NOT NULL COMMENT 'random server-generated name under uploads/',
    mime_type      VARCHAR(50)  NOT NULL,
    created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_photo_angle (observation_id, angle),
    UNIQUE KEY uq_photo_file (file_name),
    CONSTRAINT fk_photo_obs FOREIGN KEY (observation_id) REFERENCES observations (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS guides (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    author_id  INT UNSIGNED NULL,
    title      VARCHAR(200) NOT NULL,
    slug       VARCHAR(200) NOT NULL,
    category   ENUM('cultivation', 'endemic_species', 'foraging_safety', 'taxonomy') NOT NULL,
    summary    VARCHAR(500) NULL,
    content    MEDIUMTEXT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_guides_slug (slug),
    KEY idx_guides_category (category),
    CONSTRAINT fk_guides_author FOREIGN KEY (author_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Failed-login / registration attempt log for rate limiting (rows older than a day are purged on write).
CREATE TABLE IF NOT EXISTS throttle (
    id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    kind          ENUM('login', 'register') NOT NULL,
    throttle_key  VARCHAR(190) NOT NULL COMMENT 'ip:<addr> or email:<lowercase>',
    attempted_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_throttle_lookup (kind, throttle_key, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
