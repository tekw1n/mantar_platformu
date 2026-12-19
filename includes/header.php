<?php
declare(strict_types=1);
/** Expects $pageTitle (string). Optional $headExtra (trusted HTML for <head>). auth.php must be loaded by the page. */
$u = current_user();
$pageTitle = $pageTitle ?? 'Mantar Platformu';
$script = basename($_SERVER['SCRIPT_NAME'] ?? '');
$nav = static fn(string $file, string $label): string =>
    '<a href="' . e(BASE_URL . '/' . $file) . '"' . ($script === $file ? ' aria-current="page"' : '') . '>' . e($label) . '</a>';
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> · Mantar Platformu</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,800&family=JetBrains+Mono:wght@400;500;600&family=Newsreader:ital,wght@0,400;0,500;0,600;1,400;1,500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/css/style.css?v=<?= (int)@filemtime(__DIR__ . '/../assets/css/style.css') ?>">
    <?= $headExtra ?? '' ?>
</head>
<body>
<a class="skip-link" href="#main">İçeriğe geç</a>
<?php
// Safety line first: it is what stays visible when the strip does not move.
$marquee = '<li>Yenilebilirlik için mutlaka uzmana danış</li><li>Gördüğün mantarı fotoğrafla, haritaya ekle</li>'
    . '<li>Türleri keşfet, tehlikeli benzerlerini tanı</li><li>Her kayıt uzman onayı bekler</li>';
?>
<div class="site-ref" role="note">
    <button class="marquee__btn" type="button" aria-pressed="false" hidden>Durdur</button>
    <div class="marquee">
        <div class="marquee__track">
            <ul class="marquee__list"><?= $marquee ?></ul>
            <ul class="marquee__list" aria-hidden="true" inert><?= $marquee ?></ul>
        </div>
    </div>
</div>
<header class="site-header">
    <div class="container site-header__inner">
        <a class="brand" href="<?= e(BASE_URL) ?>/index.php">Mantar Platformu</a>
        <nav class="nav" aria-label="Ana menü">
            <?= $nav('index.php', 'Ana sayfa') ?>
            <?= $nav('taxa.php', 'Türler') ?>
            <?= $nav('map.php', 'Gözlem Haritası') ?>
            <?= $nav('guides.php', 'Bilgi Arşivi') ?>
            <?php if ($u): ?>
                <?= $nav('observe.php', 'Gözlem ekle') ?>
                <?= $nav('my_observations.php', 'Gözlemlerim') ?>
                <?php if (in_array($u['role'], ['mycologist', 'admin'], true)): ?><?= $nav('admin/verify.php', 'Doğrulama') ?><?= $nav('admin/taxa.php', 'Tür yönetimi') ?><?= $nav('admin/guides.php', 'Rehber yönetimi') ?><?php endif; ?>
                <?php if ($u['role'] === 'admin'): ?><?= $nav('admin/users.php', 'Kullanıcılar') ?><?php endif; ?>
                <span class="nav__user"><?= e($u['username']) ?> <span class="badge badge--role"><?= e($u['role']) ?></span></span>
                <form class="nav__form" method="post" action="<?= e(BASE_URL) ?>/logout.php">
                    <?= csrf_field() ?>
                    <button class="btn btn--ghost btn--sm" type="submit">Çıkış</button>
                </form>
            <?php else: ?>
                <?= $nav('login.php', 'Giriş') ?>
                <?= $nav('register.php', 'Kayıt ol') ?>
            <?php endif; ?>
        </nav>
    </div>
</header>
<main id="main" class="container main">
<?php foreach (flash_take() as [$type, $msg]): ?>
    <div class="alert alert--<?= e($type) ?>" role="status"><?= e($msg) ?></div>
<?php endforeach; ?>
