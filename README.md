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
5. **Permissions (suEXEC):** directories `755`, files `644`. `uploads/` must be writable and keep its `.htaccess` (it only denies script execution; do not add `Options` or `RemoveHandler` lines, they cause HTTP 500 on this server).
6. **Accounts:** register through the site, then promote the first admin in phpMyAdmin: `UPDATE users SET role = 'admin' WHERE username = '<name>';`
7. **Smoke test:** home page, `taxa.php`, `map.php`, register, add an observation with photos.

## Safety rules

Observations start `unverified`; only `mycologist`/`admin` can verify. Edibility is never auto-labelled.
