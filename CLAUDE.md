# Mantar Platformu — Project Rules

Mushroom (fungi) observation and identification platform. Leaflet map, taxon pages, user observations.

## Stack
- Pure PHP 8.x. Every file starts with `declare(strict_types=1);`.
- DB access: PDO prepared statements only. Never interpolate input into SQL.
- MySQL 8 / MariaDB (XAMPP ships MariaDB). Charset `utf8mb4`.
- Frontend: Vanilla JS + Leaflet.js, semantic HTML5, one CSS file: `assets/css/style.css`.
- Forbidden: PHP frameworks (Laravel, Symfony, ...), React, Tailwind, any npm build step.
- Escape all output with `htmlspecialchars($v, ENT_QUOTES, 'UTF-8')`.

## UI/UX
- Use the `ui-ux-pro-max` skill for design tokens, typography and component hierarchy.
- Output strictly into `assets/css/style.css` using CSS custom properties (`:root { --token: ... }`).
- No inline styles, no extra CSS files, no CSS frameworks.

## Environment
- Local: Ubuntu 26.04, XAMPP at `/opt/lampp/htdocs/mantar_platformu`, URL `http://localhost/mantar_platformu`.
- Production: ESOGU `https://fef.ogu.edu.tr/webler/821620241072`.
- `config/config.php` selects the profile by `HTTP_HOST` and defines `BASE_URL`, `DB_*`, `db()`.
- Secrets live in `config/env.local.php` (git-ignored). Template: `config/env.example.php`.
- Always build URLs with `BASE_URL`. Never hardcode host or path prefix.
- Apache suEXEC permissions: directories `755`, files `644`, `uploads/` writable.

## Domain Safety (non-negotiable)
- Never generate AI-based automatic "edible" labels.
- Every edible taxon page must show lethal/poisonous lookalikes prominently, above the fold.
- User observations default to status `unverified`.
- Only roles `mycologist` or `admin` may set status `verified`. Enforce server-side on every write.
- Validate uploads (MIME via `finfo`, size limit, random filename). Never trust client extension.

## Verification
- Before every PR, run the `verify` skill (`.claude/skills/verify/`). CI (`.github/workflows/tests.yml`) runs the lint and the tests again.
- Run `php -l <file>` after creating or modifying any PHP file.
- Add small tests for auth, role checks, upload validation and SQL-touching logic.

## Layout
- `config/` env + config. `uploads/` user files (git-ignored, keep `.gitkeep`).
- `assets/css/style.css`, `assets/js/` vanilla scripts.
- `.claudeignore` hides `uploads/`, `vendor/`, `node_modules/`, `*.sql.bak`, `.git/` from context.

## Feature Branch Workflow
All changes must follow this workflow:
Create a `feat/...` branch from the latest `main` -> implement and test -> commit on the feature branch -> push it and open a PR -> wait for green CI -> merge the PR into `main` -> delete the feature branch.
Never commit directly to `main`.
