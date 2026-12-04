<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/taxa.php';

// Edibility data is safety-critical: only domain experts may write it.
require_role('mycologist', 'admin');

const TAXON_FIELDS = ['scientific_name', 'common_name_tr', 'family', 'edibility', 'gbif_usage_key',
    'cap_features', 'gill_pore_features', 'stipe_volva_features', 'spore_print_color', 'description'];

$form   = null; // non-null => render the form instead of the list
$errors = [];
$editId = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $action = (string)($_POST['action'] ?? '');
    $pid    = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
    $editId = ($pid !== false && $pid > 0) ? $pid : null;

    if ($action === 'delete') {
        if ($editId === null || ($_POST['confirm'] ?? '') !== '1') {
            flash('Silmek için onay kutusunu işaretle.', 'error');
        } else {
            try {
                db()->prepare('DELETE FROM taxa WHERE id = ?')->execute([$editId]);
                flash('Tür silindi.', 'success');
            } catch (PDOException $ex) {
                if ($ex->getCode() !== '23000') {
                    throw $ex;
                }
                flash('Bu tür başka türlerin "tehlikeli benzeri" olarak kayıtlı; önce o benzer kayıtlarını kaldırın.', 'error');
            }
        }
        redirect('admin/taxa.php');
    }

    if ($action === 'gbif') {
        $form = array_intersect_key($_POST, array_flip(TAXON_FIELDS));
        $res  = gbif_match(trim((string)($form['scientific_name'] ?? '')));
        if ($res['ok']) {
            // Only taxonomy comes from GBIF. Edibility is never auto-filled.
            foreach (['gbif_usage_key', 'scientific_name', 'family'] as $k) {
                if ($res['data'][$k] !== null) {
                    $form[$k] = (string)$res['data'][$k];
                }
            }
            flash('GBIF eşleşmesi uygulandı (' . $res['data']['match_type'] . ', ' . $res['data']['status'] . '). Kaydetmeden önce kontrol et.', 'success');
        } else {
            flash($res['error'], 'warning');
        }
    } elseif ($action === 'save') {
        [$row, $errors] = validate_taxon($_POST);
        $form = array_map(static fn($v) => (string)($v ?? ''), $row);
        if (!$errors) {
            try {
                if ($editId === null) {
                    $cols = implode(', ', TAXON_FIELDS);
                    $ph   = implode(', ', array_fill(0, count(TAXON_FIELDS), '?'));
                    db()->prepare("INSERT INTO taxa ($cols) VALUES ($ph)")->execute(array_values(array_map(fn($k) => $row[$k], TAXON_FIELDS)));
                } else {
                    $set = implode(', ', array_map(fn($k) => "$k = ?", TAXON_FIELDS));
                    db()->prepare("UPDATE taxa SET $set WHERE id = ?")->execute([...array_map(fn($k) => $row[$k], TAXON_FIELDS), $editId]);
                }
                flash('Tür kaydedildi.', 'success');
                redirect('admin/taxa.php');
            } catch (PDOException $ex) {
                if ($ex->getCode() !== '23000') {
                    throw $ex;
                }
                $errors['scientific_name'] = 'Bu bilimsel ad zaten kayıtlı.';
            }
        }
    } else {
        redirect('admin/taxa.php');
    }
} elseif (isset($_GET['new'])) {
    $form = array_fill_keys(TAXON_FIELDS, '');
    $form['edibility'] = 'unknown';
} elseif (isset($_GET['edit'])) {
    $eid = filter_var($_GET['edit'], FILTER_VALIDATE_INT);
    $st  = db()->prepare('SELECT * FROM taxa WHERE id = ?');
    $st->execute([$eid === false ? 0 : $eid]);
    $row = $st->fetch();
    if (!$row) {
        flash('Tür bulunamadı.', 'error');
        redirect('admin/taxa.php');
    }
    $editId = (int)$row['id'];
    $form   = array_map(static fn($v) => (string)($v ?? ''), array_intersect_key($row, array_flip(TAXON_FIELDS)));
}

$list = $form === null
    ? db()->query('SELECT id, scientific_name, common_name_tr, family, edibility, gbif_usage_key FROM taxa ORDER BY scientific_name')->fetchAll()
    : [];

/** One labelled input/textarea with inline error. */
$field = static function (string $name, string $label, bool $area = false) use (&$form, &$errors): string {
    $val = e($form[$name] ?? '');
    $err = isset($errors[$name]) ? '<p class="field__error" id="' . $name . '-err">' . e($errors[$name]) . '</p>' : '';
    $inv = $err ? ' aria-invalid="true" aria-describedby="' . $name . '-err"' : '';
    $ctl = $area
        ? "<textarea id=\"$name\" name=\"$name\" rows=\"3\"$inv>$val</textarea>"
        : "<input id=\"$name\" name=\"$name\" type=\"text\" value=\"$val\"$inv>";
    return '<div class="field"><label for="' . $name . '">' . e($label) . '</label>' . $ctl . $err . '</div>';
};

$pageTitle = 'Tür yönetimi';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><span class="kicker">Taksonomi kayıtları</span><h1>Tür yönetimi</h1></div>
<?php if ($form === null): ?>
    <p><a class="btn btn--primary" href="<?= e(BASE_URL) ?>/admin/taxa.php?new=1">Yeni tür</a></p>
    <div class="table-wrap">
    <table class="table">
        <thead><tr><th>Bilimsel ad</th><th>Türkçe ad</th><th>Familya</th><th>Yenilebilirlik</th><th>GBIF</th><th><span class="sr-only">İşlem</span></th></tr></thead>
        <tbody>
        <?php foreach ($list as $t): ?>
            <tr>
                <td><span class="taxon-scientific-name"><?= e($t['scientific_name']) ?></span></td>
                <td><?= e($t['common_name_tr'] ?? '—') ?></td>
                <td><?= e($t['family'] ?? '—') ?></td>
                <td><span class="badge <?= e(EDIBILITY_BADGE[$t['edibility']]) ?>"><?= e(EDIBILITY[$t['edibility']]) ?></span></td>
                <td><?= $t['gbif_usage_key'] === null ? '—' : e((string)$t['gbif_usage_key']) ?></td>
                <td><a href="<?= e(BASE_URL) ?>/admin/taxa.php?edit=<?= (int)$t['id'] ?>">Düzenle</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
<?php else: ?>
    <p><a href="<?= e(BASE_URL) ?>/admin/taxa.php">&larr; Listeye dön</a></p>
    <form class="card" method="post">
        <?= csrf_field() ?>
        <?php if ($editId !== null): ?><input type="hidden" name="id" value="<?= $editId ?>"><?php endif; ?>
        <?= $field('scientific_name', 'Bilimsel ad *') ?>
        <p class="field__help">GBIF taksonomi bilgisini (anahtar, kanonik ad, familya) doldurur; yenilebilirliğe dokunmaz. Erişilemezse alanları elle gir.</p>
        <p><button class="btn btn--ghost" type="submit" name="action" value="gbif">GBIF'ten sorgula</button></p>
        <?= $field('common_name_tr', 'Türkçe ad') ?>
        <?= $field('family', 'Familya') ?>
        <?= $field('gbif_usage_key', 'GBIF anahtarı') ?>
        <div class="field">
            <label for="edibility">Yenilebilirlik *</label>
            <select id="edibility" name="edibility">
                <?php foreach (EDIBILITY as $k => $label): ?>
                    <option value="<?= e($k) ?>"<?= ($form['edibility'] ?? '') === $k ? ' selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errors['edibility'])): ?><p class="field__error"><?= e($errors['edibility']) ?></p><?php endif; ?>
            <p class="field__help">Emin değilsen "Bilinmiyor" seç. Yenilebilir türlere tehlikeli benzerleri ayrıca eklenmelidir.</p>
        </div>
        <?= $field('cap_features', 'Şapka özellikleri', true) ?>
        <?= $field('gill_pore_features', 'Lamel / gözenek özellikleri', true) ?>
        <?= $field('stipe_volva_features', 'Sap / volva özellikleri', true) ?>
        <?= $field('spore_print_color', 'Spor baskısı rengi') ?>
        <?= $field('description', 'Açıklama', true) ?>
        <button class="btn btn--primary" type="submit" name="action" value="save">Kaydet</button>
    </form>

    <?php if ($editId !== null): ?>
    <form class="card section" method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= $editId ?>">
        <h2>Türü sil</h2>
        <p>Benzer tür ve habitat bağlantıları da silinir; gözlemlerdeki tür alanı boşalır.</p>
        <div class="field"><label class="check"><input type="checkbox" name="confirm" value="1"> Silmeyi onaylıyorum</label></div>
        <button class="btn btn--danger" type="submit" name="action" value="delete">Sil</button>
    </form>
    <?php endif; ?>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
