# Mantar Platformu

Mushroom observation and identification platform (pure PHP 8, MariaDB/MySQL, Leaflet).

## Local

1. Copy `config/env.example.php` to `config/env.local.php` and fill in the local DB credentials.
2. `mysql -u root mantar_db < database/schema.sql`, then optionally `database/seed.sql`.
3. Open `http://localhost/mantar_platformu`.
4. Tests: `/opt/lampp/bin/php tests/run_tests.php`

## Deploy to ESOGÜ (`https://fef.ogu.edu.tr/webler/821620241072`)

1. **Database (phpMyAdmin):** select your database, then Import `database/schema.sql`. Import `database/seed.sql` only if you want sample taxa.
2. **Remove demo data** (seed observations are marked `DEMO`), in the phpMyAdmin SQL tab:
   ```sql
   DELETE FROM observations WHERE recorded_by = 'DEMO';
   ```
3. **Config:** create `config/env.local.php` on the server from `config/env.example.php` with the production `DB_*` values. It is git-ignored, so upload it by hand. `config/config.php` picks the profile from `HTTP_HOST` and sets `BASE_URL`.
4. **Upload (FileZilla):** send the whole project folder to the web root of the account (`/webler/821620241072`). Skip `.git/`, `tests/` and `uploads/*` contents.
   The report at the bottom of the home page is `assets/docs/rapor.pdf`. It is git-ignored; without the file the section is not shown.
5. **Permissions (suEXEC):** directories `755`, files `644`. `uploads/` must be writable and keep its `.htaccess` (it only denies script execution; do not add `Options` or `RemoveHandler` lines, they cause HTTP 500 on this server).
6. **Accounts:** register through the site, then promote the first admin in phpMyAdmin: `UPDATE users SET role = 'admin' WHERE username = '<name>';`
7. **Smoke test:** home page, `taxa.php`, `map.php`, `tarifler.php`, register, add an observation with photos.

## Update a running site

Import the SQL files first, then upload the PHP files: the new pages read the new columns and tables. Every file in `database/migrations/` can be imported twice without harm. For the December 2026 update, in this order:

1. `20261223_add_taxa_recipe_image_fields.sql`: dish photo columns and their values.
2. `20261223_external_record_tables.sql`: tables for GBIF and province records.
3. `20261223_gbif_occurrences.sql`: GBIF records in Türkiye. It replaces all rows of its table.
4. `20261223_province_records.sql`: provinces with a published source.
5. `20261224_recipe_photos.sql`: new recipe photos, their ingredient label and three rewritten recipes. If you import file 1 again, import this one again after it.
6. `20261224_taxa_photos.sql`: new photos of two species.
7. `20261225_cultivated_taxa.sql`: five cultivated species, their look-alikes, and the Omphalotus warning for the oyster mushroom. Adds missing rows only. An edible species is skipped while its dangerous double is not in the catalogue.
8. `20261225_gbif_occurrences.sql`: GBIF records again, now with the new species. Import it after file 7; it replaces file 3.
9. `20261225_growing_guide_values.sql`: corrects the values in two oyster growing guides. Replaces the exact old phrases only.

Then upload the changed files, including `assets/img/taxa/`, `assets/img/recipes/` and `assets/data/`. `mevsim.php` stays on the server: it redirects old links to the map.

A new installation needs files 8 and 4 as well; `schema.sql` creates the tables empty.

## GBIF records

Refresh them on a computer with internet access, then import the file in phpMyAdmin:

```
/opt/lampp/bin/php scripts/import_gbif.php database/migrations/<date>_gbif_occurrences.sql
```

The script writes nothing if any species fails. Most records are CC BY-NC 4.0: the map shows the observer and the licence of each one, and commercial use is not allowed.

## Safety rules

Observations start `unverified`; only `mycologist`/`admin` can verify. Edibility is never auto-labelled. GBIF and province records come from outside: they are never shown as expert-verified and carry no edibility.
