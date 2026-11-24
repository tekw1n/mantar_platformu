<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/observations.php';
require_once __DIR__ . '/includes/map.php';

$user   = require_login();
$form   = array_fill_keys(['decimal_latitude', 'decimal_longitude', 'event_date', 'locality_name', 'substrate_notes', 'scientific_name'], '');
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    [$row, $errors] = validate_observation($_POST);
    [$exts, $photoErrors] = validate_photos($_FILES);
    $errors += $photoErrors;
    $form = array_map(static fn($v) => (string)($v ?? ''), $row);

    $saved = []; // absolute paths, removed again if anything fails
    $names = [];
    $mimes = array_flip(PHOTO_MIME_EXT);
    if (!$errors) {
        // Re-encode first: EXIF/GPS never reaches disk, and a refused photo needs no DB rollback.
        foreach ($exts as $angle => $ext) {
            $tmp  = $_FILES[$angle]['tmp_name'];
            $name = photo_filename($ext);
            $path = __DIR__ . '/uploads/' . $name;
            $msg  = is_uploaded_file($tmp) ? sanitize_image($tmp, $mimes[$ext], $path) : 'Yükleme başarısız oldu.';
            if ($msg !== null) {
                $errors[$angle] = $msg;
                continue;
            }
            $saved[] = $path;
            $names[$angle] = $name;
        }
        if ($errors) {
            array_map('unlink', $saved);
        }
    }

    if (!$errors) {
        $pdo   = db();
        try {
            $pdo->beginTransaction();
            // Status is never taken from input: new records are always unverified.
            $pdo->prepare(
                'INSERT INTO observations (occurrence_id, user_id, scientific_name, decimal_latitude, decimal_longitude,
                    locality_name, event_date, recorded_by, substrate_notes, verification_status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, \'unverified\')'
            )->execute([uuid_v4(), $user['id'], $row['scientific_name'], $row['decimal_latitude'], $row['decimal_longitude'],
                $row['locality_name'], $row['event_date'], $user['username'], $row['substrate_notes']]);
            $obsId = (int)$pdo->lastInsertId();

            $ins = $pdo->prepare('INSERT INTO observation_photos (observation_id, angle, file_name, mime_type) VALUES (?, ?, ?, ?)');
            foreach ($names as $angle => $name) {
                $ins->execute([$obsId, $angle, $name, $mimes[$exts[$angle]]]);
            }
            $pdo->commit();
            flash('Gözlem kaydedildi. Mikolog onayına kadar "doğrulanmamış" olarak görünür.', 'success');
            redirect('observe.php');
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            array_map('unlink', $saved);
            if ($ex instanceof RuntimeException || $ex instanceof PDOException) {
                error_log($ex->getMessage());
                $errors['_form'] = 'Kayıt sırasında bir hata oluştu. Tekrar deneyin.';
            } else {
                throw $ex;
            }
        }
    }
}

$input = static function (string $name, string $label, string $type = 'text', string $help = '') use (&$form, &$errors): string {
    $err = isset($errors[$name]) ? '<p class="field__error" id="' . $name . '-err">' . e($errors[$name]) . '</p>' : '';
    $inv = $err ? ' aria-invalid="true" aria-describedby="' . $name . '-err"' : '';
    $h   = $help === '' ? '' : '<p class="field__help">' . e($help) . '</p>';
    return '<div class="field"><label for="' . $name . '">' . e($label) . '</label><input id="' . $name . '" name="' . $name
        . '" type="' . $type . '" value="' . e($form[$name]) . '"' . $inv . '>' . $h . $err . '</div>';
};

[$headExtra, $footExtra] = leaflet_assets(false);
$footExtra .= '<script src="' . e(BASE_URL) . '/assets/js/picker.js"></script>';
$pageTitle = 'Gözlem ekle';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <span class="kicker">Saha kayıt formu</span>
    <h1>Saha gözlemi ekle</h1>
    <p class="lead">Gözlemin mikolog tarafından doğrulanana kadar "doğrulanmamış" kalır. Bu kayıt yenilebilirlik kararı için kullanılamaz.</p>
</div>
<?php if (isset($errors['_form'])): ?><div class="alert alert--error" role="alert"><?= e($errors['_form']) ?></div><?php endif; ?>
<form class="card record-form" method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="MAX_FILE_SIZE" value="<?= PHOTO_MAX_BYTES ?>">
    <h2>Konum ve tarih</h2>
    <div class="field">
        <p class="field__help" id="picker-help">Haritaya tıklayarak konumu seç; enlem ve boylam otomatik dolar.</p>
        <div id="picker" class="map map--picker" role="application" aria-describedby="picker-help"></div>
    </div>
    <?= $input('decimal_latitude', 'Enlem *', 'text', 'Ondalık derece, örn. 39.766193') ?>
    <?= $input('decimal_longitude', 'Boylam *', 'text', 'Ondalık derece, örn. 30.526714') ?>
    <?= $input('locality_name', 'Lokalite') ?>
    <?= $input('event_date', 'Gözlem tarihi *', 'date') ?>
    <div class="field">
        <label for="substrate_notes">Substrat / habitat notları</label>
        <textarea id="substrate_notes" name="substrate_notes" rows="3"><?= e($form['substrate_notes']) ?></textarea>
        <p class="field__help">Konak ağaç, toprak, çürümüş odun vb.</p>
        <?php if (isset($errors['substrate_notes'])): ?><p class="field__error"><?= e($errors['substrate_notes']) ?></p><?php endif; ?>
    </div>
    <?= $input('scientific_name', 'Tahmin ettiğin tür (opsiyonel)', 'text', 'Yalnızca önerindir; uzman onayı olmadan geçerli sayılmaz.') ?>

    <h2>Fotoğraflar</h2>
    <p class="field__help">JPEG, PNG veya WebP; her biri en çok 5 MB. İlk dört açı zorunludur.</p>
    <div class="specimen-grid">
    <?php foreach (ANGLES as $angle => $label): $req = in_array($angle, REQUIRED_ANGLES, true); ?>
        <div class="field specimen-slot">
            <span class="specimen-slot__corner" aria-hidden="true"></span>
            <label for="<?= e($angle) ?>"><?= e($label) ?><?= $req ? ' *' : '' ?></label>
            <input id="<?= e($angle) ?>" name="<?= e($angle) ?>" type="file" accept="image/jpeg,image/png,image/webp"<?= isset($errors[$angle]) ? ' aria-invalid="true"' : '' ?>>
            <?php if (isset($errors[$angle])): ?><p class="field__error"><?= e($errors[$angle]) ?></p><?php endif; ?>
        </div>
    <?php endforeach; ?>
    </div>
    <div class="btn-row"><button class="btn btn--primary" type="submit">Gözlemi kaydet</button></div>
</form>
<?php require __DIR__ . '/includes/footer.php'; ?>
