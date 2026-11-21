<?php
declare(strict_types=1);
// Run: /opt/lampp/bin/php tests/taxa_test.php  (no DB or network needed)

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

exit($fails ? 1 : 0);
