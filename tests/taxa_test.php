<?php
declare(strict_types=1);
// Run: /opt/lampp/bin/php tests/taxa_test.php  (the last block needs the local DB; it rolls its writes back)

$_SERVER['HTTP_HOST'] = 'localhost';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/taxa.php';

$fails = 0;
function check(string $name, bool $ok): void
{
    global $fails;
    echo ($ok ? 'PASS' : 'FAIL') . "  $name\n";
    $fails += $ok ? 0 : 1;
}

$ok = ['scientific_name' => 'Boletus edulis', 'edibility' => 'edible', 'gbif_usage_key' => '2888', 'family' => ' '];
[$row, $err] = validate_taxon($ok);
check('taxon: valid input passes', $err === []);
check('taxon: blank optional -> null', $row['family'] === null);
check('taxon: gbif key cast to int', $row['gbif_usage_key'] === 2888);

foreach (['', 'boletus edulis', 'Boletus', "Boletus edulis'; DROP TABLE taxa;--", '<b>Amanita x</b>'] as $bad) {
    [, $err] = validate_taxon(['scientific_name' => $bad, 'edibility' => 'unknown'] );
    check('taxon: bad name rejected: ' . $bad, isset($err['scientific_name']));
}
[, $err] = validate_taxon(['scientific_name' => 'Boletus edulis', 'edibility' => 'tasty']);
check('taxon: unknown edibility rejected', isset($err['edibility']));
[, $err] = validate_taxon(['scientific_name' => 'Boletus edulis', 'edibility' => 'edible', 'gbif_usage_key' => '12x']);
check('taxon: non-numeric gbif key rejected', isset($err['gbif_usage_key']));

check('gbif: NONE match -> null', gbif_parse(['matchType' => 'NONE']) === null);
check('gbif: garbage -> null', gbif_parse('x') === null);
$g = gbif_parse(['usageKey' => 5240, 'canonicalName' => 'Boletus edulis', 'family' => 'Boletaceae', 'matchType' => 'EXACT', 'status' => 'ACCEPTED', 'edibility' => 'edible']);
check('gbif: parsed fields', $g['gbif_usage_key'] === 5240 && $g['family'] === 'Boletaceae');
check('gbif: never carries edibility', !array_key_exists('edibility', $g));
check('seasons label', seasons_label('summer,autumn') === 'Yaz, Sonbahar');

// --- catalogue filters (pure) ---
[$w, $p, $a] = taxa_filters([]);
check('filters: empty -> no WHERE', $w === '' && $p === [] && $a['habitat_id'] === 0 && $a['season'] === '');
[$w, $p, $a] = taxa_filters(['habitat_id' => '3', 'season' => 'autumn']);
check('filters: habitat + season share one EXISTS', substr_count($w, 'EXISTS') === 1 && str_contains($w, 'sh.habitat_id = ?')
    && str_contains($w, 'FIND_IN_SET(?, sh.seasons) > 0') && $p === [3, 'autumn'] && $a['habitat_id'] === 3 && $a['season'] === 'autumn');
foreach ([['season', 'monsoon'], ['season', "autumn') OR 1=1 --"], ['season', 'AUTUMN'], ['season', ['autumn']], ['habitat_id', 'abc'],
          ['habitat_id', '0'], ['habitat_id', '-2'], ['habitat_id', '1 OR 1'], ['habitat_id', ['1']], ['edibility', 'tasty']] as [$k, $v]) {
    [$w, $p, $a] = taxa_filters([$k => $v]);
    check('filters: ignores bad ' . $k . '=' . json_encode($v), $w === '' && $p === []);
}
[$w, $p] = taxa_filters(['q' => '100%_x', 'edibility' => 'edible', 'family' => 'Boletaceae', 'habitat_id' => '2', 'season' => 'winter']);
check('filters: all five combine, LIKE wildcards escaped', substr_count($w, '?') === count($p) && str_contains($w, 't.edibility = ? AND t.family = ? AND EXISTS') && $p === ['%100\\%\\_x%', '%100\\%\\_x%', 'edible', 'Boletaceae', 2, 'winter']);
check('filters: q array does not warn or filter', taxa_filters(['q' => ['x']])[0] === '');

// --- catalogue + comparison against the local DB (fixtures live in a transaction that is rolled back) ---
try {
    $pdo = db();
    $pdo->query('SELECT 1');
} catch (PDOException $ex) {
    $pdo = null;
}
check('db: reachable for taxa tests', $pdo !== null);
if ($pdo !== null) {
    $pdo->beginTransaction();
    $tag = 'Zzfix' . bin2hex(random_bytes(3));
    $mkTaxon = static function (string $suffix, string $edib, ?string $family, array $morph = []) use ($pdo, $tag): int {
        $pdo->prepare('INSERT INTO taxa (scientific_name, edibility, family, cap_features, gill_pore_features, stipe_volva_features, spore_print_color)
                       VALUES (?, ?, ?, ?, ?, ?, ?)')
            ->execute([$tag . ' ' . $suffix, $edib, $family, $morph[0] ?? null, $morph[1] ?? null, $morph[2] ?? null, $morph[3] ?? null]);
        return (int)$pdo->lastInsertId();
    };
    $mkHabitat = static function (string $n) use ($pdo, $tag): int {
        $pdo->prepare('INSERT INTO habitats (ecosystem, substrate) VALUES (?, ?)')->execute([$tag . ' eco ' . $n, $tag . ' sub ' . $n]);
        return (int)$pdo->lastInsertId();
    };
    $link = static fn(int $t, int $h, string $seasons) => $pdo->prepare('INSERT INTO species_habitats (taxon_id, habitat_id, seasons) VALUES (?, ?, ?)')->execute([$t, $h, $seasons]);
    $names = static function (array $get) use ($pdo, $tag): array {
        [$w, $p] = taxa_filters(['q' => $tag] + $get); // q pins the result to our fixtures; the seed data stays out
        $st = $pdo->prepare(taxa_sql($w));
        $st->execute($p);
        return array_map(static fn(array $r): string => substr($r['scientific_name'], strlen($tag) + 1), $st->fetchAll());
    };

    $h1 = $mkHabitat('1');
    $h2 = $mkHabitat('2');
    $A = $mkTaxon('A', 'edible', 'Zzfam', ['Kırmızı şapka', null, 'Beyaz volva', 'Beyaz']);
    $B = $mkTaxon('B', 'inedible', 'Zzfam');
    $C = $mkTaxon('C', 'edible', null);
    $link($A, $h1, 'spring,autumn');
    $link($A, $h2, 'autumn'); // A in two habitats, both in autumn: must still list once
    $link($B, $h1, 'winter');

    check('catalogue: no extra filter lists all fixtures', $names([]) === ['A', 'B', 'C']);
    check('catalogue: habitat filter', $names(['habitat_id' => (string)$h1]) === ['A', 'B'] && $names(['habitat_id' => (string)$h2]) === ['A']);
    check('catalogue: season filter', $names(['season' => 'winter']) === ['B'] && $names(['season' => 'summer']) === []);
    check('catalogue: SET season matches inside a multi-season value', $names(['season' => 'spring']) === ['A']);
    check('catalogue: multi-habitat taxon is listed once', $names(['season' => 'autumn']) === ['A']);
    check('catalogue: habitat + season must hold on the same row', $names(['habitat_id' => (string)$h1, 'season' => 'spring']) === ['A']
        && $names(['habitat_id' => (string)$h2, 'season' => 'spring']) === []);
    check('catalogue: habitat + season + edibility + family', $names(['habitat_id' => (string)$h1, 'season' => 'winter', 'edibility' => 'inedible', 'family' => 'Zzfam']) === ['B']
        && $names(['habitat_id' => (string)$h1, 'edibility' => 'edible', 'family' => 'Zzfam']) === ['A']);
    check('catalogue: invalid season and habitat are ignored, not an error', $names(['season' => 'monsoon', 'habitat_id' => 'abc']) === ['A', 'B', 'C']);
    check('catalogue: unknown habitat id yields nothing', $names(['habitat_id' => '999999999']) === []);

    // comparison data
    $D = $mkTaxon('D deadly', 'deadly', 'Zzfam'); // NULL morphology
    $E = $mkTaxon('E mild', 'poisonous', 'Zzfam', ['Gri şapka', 'Beyaz lamel', null, null]);
    $ins = $pdo->prepare('INSERT INTO lookalikes (taxon_id, lookalike_taxon_id, distinguishing_features, risk_level) VALUES (?, ?, ?, ?)');
    $ins->execute([$A, $E, 'Volva yok', 'moderate']);
    $ins->execute([$A, $D, 'Halka var', 'deadly']);
    $la = lookalikes_of($pdo, $A);
    check('compare: returns both look-alikes', count($la) === 2);
    check('compare: most dangerous first with risk levels', array_column($la, 'risk_level') === ['deadly', 'moderate'] && $la[0]['id'] === $D);
    check('compare: NULL morphology comes back as null', $la[0]['cap_features'] === null && $la[0]['gill_pore_features'] === null
        && $la[0]['stipe_volva_features'] === null && $la[0]['spore_print_color'] === null);
    check('compare: filled morphology is kept', $la[1]['cap_features'] === 'Gri şapka' && $la[1]['gill_pore_features'] === 'Beyaz lamel');
    check('compare: carries distinguishing features and edibility', $la[0]['distinguishing_features'] === 'Halka var' && $la[0]['edibility'] === 'deadly');
    check('compare: taxon without look-alikes -> empty', lookalikes_of($pdo, $B) === [] && lookalikes_of($pdo, $D) === []);

    $pdo->rollBack();
    $left = $pdo->prepare('SELECT COUNT(*) FROM taxa WHERE scientific_name LIKE ?');
    $left->execute([$tag . '%']);
    check('db: taxa fixtures rolled back', (int)$left->fetchColumn() === 0);
}

exit($fails ? 1 : 0);
