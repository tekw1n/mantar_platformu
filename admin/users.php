<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';

$admin = require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $id   = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT);
    $role = (string)($_POST['role'] ?? '');

    if ($id === false || !in_array($role, ROLES, true)) {
        flash('Geçersiz istek.', 'error');
    } elseif ($id === (int)$admin['id']) {
        // Prevents the last admin from locking everyone out.
        flash('Kendi rolünü değiştiremezsin.', 'error');
    } else {
        $st = db()->prepare('UPDATE users SET role = ? WHERE id = ?');
        $st->execute([$role, $id]);
        flash('Rol güncellendi.', 'success');
    }
    redirect('admin/users.php');
}

$users = db()->query('SELECT id, username, email, role, created_at FROM users ORDER BY id')->fetchAll();

$pageTitle = 'Kullanıcı rolleri';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><span class="kicker">Yetki kayıtları</span><h1>Kullanıcı rolleri</h1></div>
<div class="table-wrap">
<table class="table">
    <thead><tr><th>Kullanıcı</th><th>E-posta</th><th>Rol</th><th><span class="sr-only">İşlem</span></th></tr></thead>
    <tbody>
    <?php foreach ($users as $row): ?>
        <tr>
            <td><?= e($row['username']) ?></td>
            <td><?= e($row['email']) ?></td>
            <?php if ((int)$row['id'] === (int)$admin['id']): ?>
                <td><span class="badge badge--role"><?= e($row['role']) ?></span></td>
                <td>(sen)</td>
            <?php else: ?>
                <td colspan="2">
                    <form class="inline-form" method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="user_id" value="<?= (int)$row['id'] ?>">
                        <label class="sr-only" for="role-<?= (int)$row['id'] ?>"><?= e($row['username']) ?> rolü</label>
                        <select id="role-<?= (int)$row['id'] ?>" name="role">
                            <?php foreach (ROLES as $r): ?>
                                <option value="<?= e($r) ?>"<?= $r === $row['role'] ? ' selected' : '' ?>><?= e($r) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button class="btn btn--primary btn--sm" type="submit">Kaydet</button>
                    </form>
                </td>
            <?php endif; ?>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
