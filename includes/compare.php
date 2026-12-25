<?php
declare(strict_types=1);
require_once __DIR__ . '/taxa.php';

/** GET ?a=&b= -> two positive ids; anything else is null. */
function compare_ids(array $get): array
{
    $id = static function (mixed $v): ?int {
        $n = is_string($v) ? filter_var($v, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : false;
        return $n === false ? null : $n;
    };
    return [$id($get['a'] ?? null), $id($get['b'] ?? null)];
}

/** Short traits read from the recorded text, label => value. null means the record does not say; nothing is guessed. */
function compare_traits(array $t): array
{
    $m = taxon_morph_params($t);
    $surface = ['gills' => 'Lamel', 'pores' => 'Gözenek', 'false_gills' => 'Yalancı lamel', 'alveoli' => 'Petek gibi yüzey', 'spines' => 'Sarkık dişler', 'gleba' => 'İç doku (gleba)'];
    $veil = ['present' => 'Var', 'absent' => 'Yok', 'unknown' => null];
    $spore = trim((string)($t['spore_print_color'] ?? ''));
    return [
        'Spor yüzeyi' => $m['fruitingBodyType'] === 'gyromitroid' ? 'Beyin gibi kıvrımlı yüzey' : ($surface[$m['hymenophore']['type']] ?? null),
        'Halka'       => $veil[$m['annulusInfo']['presence']],
        'Volva'       => $veil[$m['volvaInfo']['presence']],
        'Spor izi'    => $spore === '' ? null : $spore,
    ];
}

/** label => [value of a, value of b, differs]. An unrecorded value never counts as a difference. */
function compare_rows(array $a, array $b): array
{
    $tb = compare_traits($b);
    $rows = [];
    foreach (compare_traits($a) as $label => $va) {
        $vb = $tb[$label];
        $rows[$label] = [$va, $vb, $va !== null && $vb !== null && morph_lc($va) !== morph_lc($vb)];
    }
    return $rows;
}

/** The taxon row plus its recorded look-alikes, or null when there is no such taxon. */
function compare_taxon(PDO $pdo, int $id): ?array
{
    $st = $pdo->prepare('SELECT * FROM taxa WHERE id = ?');
    $st->execute([$id]);
    $t = $st->fetch();
    return $t ? $t + ['lookalikes' => lookalikes_of($pdo, $id)] : null;
}

/** The record linking the two, whichever direction it was entered in, or null. Needs compare_taxon() rows. */
function compare_link(array $a, array $b): ?array
{
    foreach ([[$a, $b], [$b, $a]] as [$from, $to]) {
        foreach ($from['lookalikes'] as $l) {
            if ((int)$l['id'] === (int)$to['id']) {
                return $l;
            }
        }
    }
    return null;
}
