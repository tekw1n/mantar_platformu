<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/guides.php';

$user = require_role('mycologist', 'admin');

$form   = null; // non-null => render the form instead of the list
$errors = [];
$editId = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $pid    = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
    $editId = ($pid !== false && $pid > 0) ? $pid : null;
    [$row, $errors] = validate_guide($_POST);
    $form = array_map(static fn($v) => (string)($v ?? ''), $row);
    if (!$errors && $editId !== null) {
        // UPDATE affects 0 rows for a deleted guide yet looks successful, so check first.
        $ex = db()->prepare('SELECT 1 FROM guides WHERE id = ?');
        $ex->execute([$editId]);
        if (!$ex->fetchColumn()) {
            flash('Rehber bulunamadı (silinmiş olabilir); değişiklikler kaydedilmedi.', 'error');
            redirect('admin/guides.php');
        }
    }
    if (!$errors) {
        $base = guide_slug($row['title']);
        // Retry with a numeric suffix when the slug is taken by another guide.
        for ($i = 1; $i <= 20; $i++) {
            $slug = $i === 1 ? $base : "$base-$i";
            try {
                if ($editId === null) {
                    db()->prepare('INSERT INTO guides (author_id, title, slug, category, summary, content) VALUES (?, ?, ?, ?, ?, ?)')
                        ->execute([$user['id'], $row['title'], $slug, $row['category'], $row['summary'], $row['content']]);
                } else {
                    db()->prepare('UPDATE guides SET title = ?, slug = ?, category = ?, summary = ?, content = ? WHERE id = ?')
                        ->execute([$row['title'], $slug, $row['category'], $row['summary'], $row['content'], $editId]);
                }
                flash('Rehber kaydedildi.', 'success');
                redirect('admin/guides.php');
            } catch (PDOException $ex) {
                if ($ex->getCode() !== '23000') {
                    throw $ex;
                }
            }
        }
        $errors['title'] = 'Benzersiz bağlantı üretilemedi; başlığı değiştirin.';
    }
} elseif (isset($_GET['new'])) {
    $form = ['title' => '', 'category' => 'cultivation', 'summary' => '', 'content' => ''];
} elseif (isset($_GET['edit'])) {
    $eid = filter_var($_GET['edit'], FILTER_VALIDATE_INT);
    $st  = db()->prepare('SELECT id, title, category, summary, content FROM guides WHERE id = ?');
    $st->execute([$eid === false ? 0 : $eid]);
    $row = $st->fetch();
    if (!$row) {
        flash('Rehber bulunamadı.', 'error');
        redirect('admin/guides.php');
    }
    $editId = (int)$row['id'];
    unset($row['id']);
    $form = array_map(static fn($v) => (string)($v ?? ''), $row);
}

$list = $form === null
    ? db()->query('SELECT id, title, category, updated_at FROM guides ORDER BY updated_at DESC')->fetchAll()
    : [];

$err = static fn(string $n): string => isset($errors[$n])
    ? '<p class="field__error" id="' . $n . '-err">' . e($errors[$n]) . '</p>' : '';
$inv = static fn(string $n): string => isset($errors[$n]) ? ' aria-invalid="true" aria-describedby="' . $n . '-err"' : '';

$pageTitle = 'Rehber yönetimi';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><span class="kicker">Editör masası</span><h1>Rehber yönetimi</h1></div>
<?php if ($form === null): ?>
    <p><a class="btn btn--primary" href="<?= e(BASE_URL) ?>/admin/guides.php?new=1">Yeni rehber</a></p>
    <div class="table-wrap">
    <table class="table">
        <thead><tr><th>Başlık</th><th>Kategori</th><th>Güncelleme</th><th><span class="sr-only">İşlem</span></th></tr></thead>
        <tbody>
        <?php foreach ($list as $g): ?>
            <tr>
                <td><?= e($g['title']) ?></td>
                <td><?= e(GUIDE_CATEGORIES[$g['category']]) ?></td>
                <td><?= e(substr((string)$g['updated_at'], 0, 10)) ?></td>
                <td><a href="<?= e(BASE_URL) ?>/admin/guides.php?edit=<?= (int)$g['id'] ?>">Düzenle</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
<?php else: ?>
    <p><a href="<?= e(BASE_URL) ?>/admin/guides.php">&larr; Listeye dön</a></p>
    <form class="card" method="post">
        <?= csrf_field() ?>
        <?php if ($editId !== null): ?><input type="hidden" name="id" value="<?= $editId ?>"><?php endif; ?>
        <div class="field">
            <label for="title">Başlık *</label>
            <input id="title" name="title" type="text" value="<?= e($form['title']) ?>"<?= $inv('title') ?>>
            <?= $err('title') ?>
        </div>
        <div class="field">
            <label for="category">Kategori *</label>
            <select id="category" name="category"<?= $inv('category') ?>>
                <?php foreach (GUIDE_CATEGORIES as $k => $label): ?>
                    <option value="<?= e($k) ?>"<?= $form['category'] === $k ? ' selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
            <?= $err('category') ?>
        </div>
        <div class="field">
            <label for="summary">Özet</label>
            <textarea id="summary" name="summary" rows="2"<?= $inv('summary') ?>><?= e($form['summary']) ?></textarea>
            <?= $err('summary') ?>
        </div>
        <div class="field">
            <label for="content">İçerik *</label>
            <textarea id="content" name="content" rows="14"<?= $inv('content') ?>><?= e($form['content']) ?></textarea>
            <p class="field__help">Düz metin. Paragrafları boş satırla ayırın.</p>
            <?= $err('content') ?>
        </div>
        <button class="btn btn--primary" type="submit">Kaydet</button>
    </form>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
