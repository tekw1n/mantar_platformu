<?php
declare(strict_types=1);

const GUIDE_CATEGORIES = [
    'cultivation'     => 'Yetiştiricilik',
    'endemic_species' => 'Endemik türler',
    'foraging_safety' => 'Toplama güvenliği',
    'taxonomy'        => 'Taksonomi',
];

/** ASCII url slug from a (Turkish) title. */
function guide_slug(string $title): string
{
    $t = strtr($title, ['ç' => 'c', 'Ç' => 'c', 'ğ' => 'g', 'Ğ' => 'g', 'ı' => 'i', 'İ' => 'i', 'ö' => 'o', 'Ö' => 'o', 'ş' => 's', 'Ş' => 's', 'ü' => 'u', 'Ü' => 'u']);
    $t = trim((string)preg_replace('/[^a-z0-9]+/', '-', strtolower($t)), '-');
    return substr($t, 0, 180);
}

/** Validate guide form input. Returns [clean row, field => message errors]. */
function validate_guide(array $in): array
{
    $s   = static fn(string $k): string => trim((string)($in[$k] ?? ''));
    $err = [];
    $row = ['title' => $s('title'), 'category' => $s('category'), 'summary' => $s('summary'), 'content' => $s('content')];

    if ($row['title'] === '' || mb_strlen($row['title']) > 200) {
        $err['title'] = 'Başlık zorunlu, en çok 200 karakter.';
    } elseif (guide_slug($row['title']) === '') {
        $err['title'] = 'Başlık en az bir harf veya rakam içermeli.';
    }
    if (!array_key_exists($row['category'], GUIDE_CATEGORIES)) {
        $err['category'] = 'Geçerli bir kategori seçin.';
    }
    if (mb_strlen($row['summary']) > 500) {
        $err['summary'] = 'Özet en çok 500 karakter olabilir.';
    }
    if ($row['content'] === '') {
        $err['content'] = 'İçerik zorunlu.';
    }
    $row['summary'] = $row['summary'] === '' ? null : $row['summary'];
    return [$row, $err];
}

/** Escaped plain-text body: blank-line separated paragraphs, single newlines kept as <br>. */
function guide_body_html(string $content): string
{
    $out = '';
    foreach (preg_split('/\R{2,}/', trim($content)) ?: [] as $p) {
        $out .= '<p>' . nl2br(e(trim($p)), false) . '</p>';
    }
    return $out;
}
