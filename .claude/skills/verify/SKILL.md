---
name: verify
description: Check that the Mantar Platformu site works after a change - PHP lint, PHP and JS tests, HTTP status of every public page, and screenshots you look at. Use before every commit or PR, and when the user asks "çalışıyor mu", "test et", "kontrol et".
---

# Verify the site

Needs XAMPP running (`http://localhost/mantar_platformu/`). `php` is not on PATH: use `/opt/lampp/bin/php`.
Run from the repo root. Report real output; name every step you could not run and why.

## 1. Lint and tests (always)

```sh
git ls-files -z --cached --others --exclude-standard '*.php' | xargs -0 -n1 /opt/lampp/bin/php -l | grep -v '^No syntax errors' || true
/opt/lampp/bin/php tests/run_tests.php
for t in tests/*.mjs; do node "$t" || echo "FAILED $t"; done
```

The lint line prints nothing when all files are fine.
The database tests read the local `mantar_db`. If only they fail, check that every file in `database/migrations/` was imported.

## 2. Pages answer (always)

```sh
for p in index.php map.php taxa.php 'taxon_detail.php?id=2' compare.php teshis.php yetistirme.php 'yetistirme.php?tur=istiridye' tarifler.php guides.php sozluk.php \
         login.php register.php mevsim.php observe.php my_observations.php admin/verify.php; do
  curl -s -o /dev/null -w "%{http_code} $p %{redirect_url}\n" "http://localhost/mantar_platformu/$p"
done
```

Expected when logged out: `mevsim.php` gives 301 to `map.php`; `observe.php`, `my_observations.php` and `admin/verify.php`
give 302 to `login.php`; all others give 200. A 200 on one of the login pages is a security bug, stop and report it.

## 3. Look at the pages you changed (any HTML, CSS or JS change)

Snap Firefox can only write under `~/snap/firefox/common`. Take a desktop and a phone width, then open the PNG files with Read.

```sh
d=$(mktemp -d ~/snap/firefox/common/verify.XXXXXX); mkdir "$d/p"
for w in 1280 500; do
  timeout 60 firefox --headless --no-remote --profile "$d/p" --window-size=$w,900 \
    --screenshot "$d/$w.png" "http://localhost/mantar_platformu/index.php"
done
echo "$d"
```

Check for broken layout, missing images, cut-off Turkish text and overlap. On an edible taxon page the poisonous lookalikes
must be visible without scrolling. Delete the folder when done.

## 4. 3D models (only if `assets/js/mushroom3d/` or morph data changed)

`tools/page_check.sh 1,2,3` checks the model on those taxon pages; without ids it checks all 22 and takes longer.

Pages behind a login cannot be checked this way. Say so, and ask the user to try them.
