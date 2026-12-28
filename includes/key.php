<?php
declare(strict_types=1);
require_once __DIR__ . '/compare.php';
require_once __DIR__ . '/season.php';

const KEY_SKIP = 'bilmiyorum';

/**
 * The questions, in the order they are asked: id => [question, how to look, options (value => label)].
 * SAFETY: wording from general mycology, to be reviewed by a mycologist. The habitat options come from the database.
 */
const KEY_QUESTIONS = [
    'yuzey'  => ['Şapkanın altında ne var?', 'Lameller tek tek ayrılabilen yapraklardır. Yalancı lamel, etten ayrılmayan damar gibi kıvrımdır.',
        ['lamel' => 'Lamel', 'gozenek' => 'Gözenek', 'yalanci' => 'Yalancı lamel', 'petek' => 'Petek gibi yüzey', 'beyin' => 'Beyin gibi kıvrımlı yüzey', 'dis' => 'Aşağı sarkan dişler', 'gleba' => 'Kapalı, iç doku (toprak altı)']],
    'halka'  => ['Sapta halka var mı?', 'Halka düşmüş ya da yenmiş olabilir. Emin değilsen "Bilmiyorum" de.', ['var' => 'Var', 'yok' => 'Yok']],
    'volva'  => ['Sapın dibinde kese (volva) var mı?', 'Kese toprağa gömülü olabilir. "Yok" demeden önce sapı dibinden kazarak çıkarmış olmalısın; emin değilsen "Bilmiyorum" de.', ['var' => 'Var', 'yok' => 'Yok']],
    'spor'   => ['Spor izi ne renk?', 'Şapkayı kâğıda koyup üstünü kapla ve birkaç saat beklet. İz almadıysan "Bilmiyorum" de.',
        ['acik' => 'Beyaz ya da krem', 'sari' => 'Sarımsı ya da okra', 'kahve' => 'Kahverengi ya da siyah', 'leylak' => 'Leylak, gri ya da pembemsi']],
    'ortam'  => ['Nerede buldun?', 'En yakın ortamı seç.', []],
    'mevsim' => ['Hangi mevsimde?', 'Çıkış zamanı yükseltiye ve havaya göre kayabilir.', SEASONS],
];

/** Short names for the step bar, in the order of KEY_QUESTIONS. */
const KEY_STEPS = ['yuzey' => 'Şapka altı', 'halka' => 'Halka', 'volva' => 'Volva', 'spor' => 'Spor izi', 'ortam' => 'Ortam', 'mevsim' => 'Mevsim'];

/**
 * One sentence under each answer; habitats bring their own text from the database.
 * SAFETY: wording from general mycology, to be reviewed by a mycologist.
 */
const KEY_HINTS = [
    'yuzey'  => [
        'lamel'   => 'Saptan kenara dizilen, birbirinden ayrı ince yapraklar.',
        'gozenek' => 'Sünger gibi, yan yana küçük delikler.',
        'yalanci' => 'Şapka etinden ayrılmayan, çatallanan kalın damarlar.',
        'petek'   => 'Şapka çukur çukurdur, arı peteğine benzer.',
        'beyin'   => 'Şapkada derin ve dolambaçlı kıvrımlar vardır.',
        'dis'     => 'Yaprak yerine aşağı sarkan yumuşak, sivri uzantılar.',
        'gleba'   => 'Toprak altında yumru gibi. Kesince içinde şapka ya da sap taslağı görünmez.',
    ],
    'halka'  => ['var' => 'Sapın çevresinde zar gibi bir bilezik ya da etek.', 'yok' => 'Sap baştan sona çıplak, halka izi de yok.'],
    'volva'  => ['var' => 'Sapın dibini saran, torba gibi bir zar.', 'yok' => 'Sap dibinden çıkarıldı; çevresinde zar ya da kese kalıntısı yok.'],
    'spor'   => ['acik' => 'Koyu kâğıtta daha iyi görünür.', 'sari' => 'Soluk sarıdan okraya.', 'kahve' => 'Pas ya da çikolata kahvesinden siyaha.', 'leylak' => 'Soluk leylak, gri ya da pembe ton.'],
    'mevsim' => ['spring' => 'Mart, nisan, mayıs', 'summer' => 'Haziran, temmuz, ağustos', 'autumn' => 'Eylül, ekim, kasım', 'winter' => 'Aralık, ocak, şubat'],
];

/** answer value => the trait value compare_traits() reads from the record */
const KEY_SURFACE = ['lamel' => 'Lamel', 'gozenek' => 'Gözenek', 'yalanci' => 'Yalancı lamel', 'petek' => 'Petek gibi yüzey', 'beyin' => 'Beyin gibi kıvrımlı yüzey', 'dis' => 'Sarkık dişler', 'gleba' => 'İç doku (gleba)'];

/** Colour families named by a spore print text; "Beyaz-leylak grisi" is in two. Empty = cannot tell. */
function key_spore_families(?string $text): array
{
    $lc = morph_lc((string)$text);
    return array_keys(array_filter(['acik' => 'beyaz|krem', 'sari' => 'sarı|ochre|okra', 'kahve' => 'kahve|siyah', 'leylak' => 'leylak|gri|pembe'],
        static fn(string $re): bool => (bool)preg_match("/($re)/u", $lc)));
}

/** GET -> only known questions with known values. $habitats is id => label. */
function key_answers(array $get, array $habitats): array
{
    $answers = [];
    foreach (KEY_QUESTIONS as $id => [, , $options]) {
        $options = $id === 'ortam' ? $habitats : $options;
        $v = $get[$id] ?? null;
        if (is_string($v) && ($v === KEY_SKIP || isset($options[$v]))) {
            $answers[$id] = $v;
        }
    }
    return $answers;
}

/**
 * Answers that may be wrong without the finder knowing, so they never remove a poisonous or deadly taxon:
 * habitat and season records are samples, not limits; a ring falls off and a volva stays in the soil.
 * SAFETY: to be reviewed by a mycologist.
 */
const KEY_SOFT = ['ortam', 'mevsim'];
const KEY_LOSABLE = ['halka', 'volva']; // soft only when the answer is "yok": seeing one is solid evidence

/**
 * Taxa that the answers do not rule out. Each taxon carries, per question, what its record says (empty = nothing).
 * A trait missing from the record never excludes: it is listed in 'unrecorded' instead. 'danger' = poisonous or deadly.
 */
function key_candidates(array $taxa, array $answers): array
{
    $out = [];
    foreach ($taxa as $t) {
        $t['unrecorded'] = [];
        $t['kept'] = [];
        $danger = $t['danger'] = in_array($t['edibility'] ?? '', ['poisonous', 'deadly'], true);
        foreach ($answers as $id => $answer) {
            if ($answer === KEY_SKIP) {
                continue;
            }
            $known = $t['traits'][$id] ?? [];
            if ($known === []) {
                $t['unrecorded'][] = $id;
            } elseif (!in_array((string)$answer, $known, true)) {
                $soft = in_array($id, KEY_SOFT, true) || ($answer === 'yok' && in_array($id, KEY_LOSABLE, true));
                if (!$danger || !$soft) {
                    continue 2;
                }
                $t['kept'][] = $id;
            }
        }
        $out[] = $t;
    }
    return $out;
}

/** What one record says, in the answers' vocabulary. $habitats: ids; $seasons: season keys. */
function key_traits(array $taxon, array $habitats, array $seasons): array
{
    $c = compare_traits($taxon);
    $surface = array_search($c['Spor yüzeyi'], KEY_SURFACE, true);
    $veil = ['Var' => ['var'], 'Yok' => ['yok']];
    return [
        'yuzey'  => $surface === false ? [] : [$surface],
        'halka'  => $veil[$c['Halka']] ?? [],
        'volva'  => $veil[$c['Volva']] ?? [],
        'spor'   => key_spore_families($c['Spor izi']),
        'ortam'  => array_map('strval', $habitats),
        'mevsim' => $seasons,
    ];
}

/** All taxa with their traits, and the habitat options. */
function key_load(PDO $pdo): array
{
    $habitats = [];
    foreach ($pdo->query('SELECT id, ecosystem, substrate FROM habitats ORDER BY ecosystem, substrate') as $h) {
        $habitats[(int)$h['id']] = $h['ecosystem'] . ' — ' . $h['substrate'];
    }
    $of = [];
    foreach ($pdo->query('SELECT taxon_id, habitat_id, seasons FROM species_habitats') as $r) {
        $of[$r['taxon_id']]['habitats'][] = $r['habitat_id'];
        $of[$r['taxon_id']]['seasons'][]  = $r['seasons'];
    }
    $taxa = [];
    foreach ($pdo->query('SELECT * FROM taxa ORDER BY scientific_name') as $t) {
        $h = $of[$t['id']] ?? ['habitats' => [], 'seasons' => []];
        $t['traits'] = key_traits($t, $h['habitats'], season_set(implode(',', $h['seasons'])));
        $taxa[] = $t;
    }
    return [$taxa, $habitats];
}

/** Recorded high-risk doubles of any candidate, deadly first. A double is listed even if the answers ruled it out. */
function key_warnings(PDO $pdo, array $candidateIds): array
{
    if (!$candidateIds) {
        return [];
    }
    $st = $pdo->prepare(
        'SELECT a.id AS of_id, a.scientific_name AS of_name, a.common_name_tr AS of_common,
                b.id, b.scientific_name, b.common_name_tr, b.image_path, l.risk_level, l.distinguishing_features
         FROM lookalikes l JOIN taxa a ON a.id = l.taxon_id JOIN taxa b ON b.id = l.lookalike_taxon_id
         WHERE l.risk_level IN (\'deadly\', \'high\') AND l.taxon_id IN (' . implode(',', array_fill(0, count($candidateIds), '?')) . ')
         ORDER BY FIELD(l.risk_level, \'deadly\', \'high\'), a.scientific_name, b.scientific_name'
    );
    $st->execute($candidateIds);
    return $st->fetchAll();
}

/** key_warnings() rows as one entry per dangerous taxon, its rows under 'pairs'. Order and risk come from its first row, which is the worst. */
function key_warning_groups(array $warnings): array
{
    $groups = [];
    foreach ($warnings as $w) {
        $groups[$w['id']] ??= $w + ['pairs' => []];
        $groups[$w['id']]['pairs'][] = $w;
    }
    return array_values($groups);
}
