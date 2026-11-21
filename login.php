<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';

if (current_user()) {
    redirect('index.php');
}

// Valid bcrypt hash of a random string: equalises timing for unknown users.
const DUMMY_HASH = '$2y$10$CvirBq.bOh8Uvld2P8O2JOVbRGc462KBCrlX5392uP91A6r91QyZa';

$error = null;
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $email = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    $keys = [client_key(), 'email:' . strtolower($email)];
    // Failed attempts only: 15 min window, 20 per IP and 5 per target account.
    if (throttle_count('login', $keys[0], 900) >= 20 || throttle_count('login', $keys[1], 900) >= 5) {
        http_response_code(429);
        $error = 'Çok fazla başarısız deneme. 15 dakika sonra tekrar dene.';
    } else {
        $st = db()->prepare('SELECT id, password_hash FROM users WHERE email = ?');
        $st->execute([$email]);
        $row = $st->fetch();

        $ok = password_verify($password, $row['password_hash'] ?? DUMMY_HASH);
        if ($row && $ok) {
            login_user((int)$row['id']);
            redirect('index.php');
        }
        array_map(static fn(string $k) => throttle_hit('login', $k), $keys);
        $error = 'E-posta veya parola hatalı.';
    }
}

$pageTitle = 'Giriş';
require __DIR__ . '/includes/header.php';
?>
<section class="card card--narrow">
    <h1>Giriş</h1>
    <?php if ($error): ?><div class="alert alert--error" role="alert"><?= e($error) ?></div><?php endif; ?>
    <form method="post" novalidate>
        <?= csrf_field() ?>
        <div class="field">
            <label for="email">E-posta</label>
            <input id="email" name="email" type="email" autocomplete="email" required value="<?= e($email) ?>">
        </div>
        <div class="field">
            <label for="password">Parola</label>
            <input id="password" name="password" type="password" autocomplete="current-password" required>
        </div>
        <button class="btn btn--primary btn--block" type="submit">Giriş yap</button>
    </form>
    <p class="form-foot">Hesabın yok mu? <a href="<?= e(BASE_URL) ?>/register.php">Kayıt ol</a></p>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
