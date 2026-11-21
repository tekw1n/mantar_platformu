<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';

if (current_user()) {
    redirect('index.php');
}

$errors = [];
$v = ['username' => '', 'email' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $v['username'] = trim((string)($_POST['username'] ?? ''));
    $v['email']    = trim((string)($_POST['email'] ?? ''));
    $password      = (string)($_POST['password'] ?? '');
    $errors = validate_registration($v['username'], $v['email'], $password, (string)($_POST['confirm'] ?? ''));

    if (!$errors) {
        try {
            // Role is never taken from input: new accounts are always 'user'.
            $st = db()->prepare('INSERT INTO users (username, email, password_hash, role) VALUES (?, ?, ?, \'user\')');
            $st->execute([$v['username'], $v['email'], password_hash($password, PASSWORD_BCRYPT)]);
            login_user((int)db()->lastInsertId());
            flash('Hesap oluşturuldu. Hoş geldin!', 'success');
            redirect('index.php');
        } catch (PDOException $ex) {
            if ($ex->getCode() !== '23000') {
                throw $ex;
            }
            $errors['username'] = 'Bu kullanıcı adı veya e-posta zaten kayıtlı.';
        }
    }
}

$field = static fn(string $k): string => isset($errors[$k])
    ? '<p class="field__error" id="' . $k . '-err">' . e($errors[$k]) . '</p>' : '';
$aria = static fn(string $k): string => isset($errors[$k]) ? ' aria-invalid="true" aria-describedby="' . $k . '-err"' : '';

$pageTitle = 'Kayıt ol';
require __DIR__ . '/includes/header.php';
?>
<section class="card card--narrow">
    <h1>Kayıt ol</h1>
    <form method="post" novalidate>
        <?= csrf_field() ?>
        <div class="field">
            <label for="username">Kullanıcı adı</label>
            <input id="username" name="username" autocomplete="username" required value="<?= e($v['username']) ?>"<?= $aria('username') ?>>
            <?= $field('username') ?>
        </div>
        <div class="field">
            <label for="email">E-posta</label>
            <input id="email" name="email" type="email" autocomplete="email" required value="<?= e($v['email']) ?>"<?= $aria('email') ?>>
            <?= $field('email') ?>
        </div>
        <div class="field">
            <label for="password">Parola</label>
            <input id="password" name="password" type="password" autocomplete="new-password" required<?= $aria('password') ?>>
            <p class="field__help">En az 8 karakter.</p>
            <?= $field('password') ?>
        </div>
        <div class="field">
            <label for="confirm">Parola (tekrar)</label>
            <input id="confirm" name="confirm" type="password" autocomplete="new-password" required<?= $aria('confirm') ?>>
            <?= $field('confirm') ?>
        </div>
        <button class="btn btn--primary btn--block" type="submit">Hesap oluştur</button>
    </form>
    <p class="form-foot">Zaten hesabın var mı? <a href="<?= e(BASE_URL) ?>/login.php">Giriş yap</a></p>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
