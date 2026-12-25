<?php
declare(strict_types=1);
// Run: /opt/lampp/bin/php tests/compare_test.php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/compare.php';

$fails = 0;
function check(string $name, bool $ok): void
{
    global $fails;
    echo ($ok ? 'PASS' : 'FAIL') . "  $name\n";
    $fails += $ok ? 0 : 1;
}

check('ids: valid', compare_ids(['a' => '1', 'b' => '2']) === [1, 2]);
foreach ([[], ['a' => ''], ['a' => '0'], ['a' => '-1'], ['a' => '1.5'], ['a' => '1 OR 1=1'], ['a' => ['1']]] as $get) {
    check('ids: junk is null ' . json_encode($get), compare_ids($get)[0] === null);
}

$row = static fn(string $gill, string $stipe, ?string $spore): array => ['scientific_name' => 'X y', 'cap_features' => '',
    'gill_pore_features' => $gill, 'stipe_volva_features' => $stipe, 'spore_print_color' => $spore];
$a = $row('Sık lamel', 'Halkalı sap; dipte volva', 'Beyaz');
$b = $row('Gözenek var', 'Halka yok', 'beyaz');
$r = compare_rows($a, $b);
check('differs: spore surface', $r['Spor yüzeyi'] === ['Lamel', 'Gözenek', true]);
check('differs: ring recorded on both', $r['Halka'] === ['Var', 'Yok', true]);
check('teeth are a surface of their own', compare_traits(['cap_features' => 'Şapkasız gövde'] + $row('Lamel yok; sarkık dişler', 'Sap yok', null))['Spor yüzeyi'] === 'Sarkık dişler');
check('unknown is not a difference', $r['Volva'] === ['Var', null, false]);
check('same spore print, different case', $r['Spor izi'][2] === false);
$empty = compare_traits($row('', '', null));
check('nothing recorded, nothing invented', array_filter($empty) === []);

$la = ['id' => 1, 'lookalikes' => [['id' => 2, 'risk_level' => 'deadly']]];
$lb = ['id' => 2, 'lookalikes' => []];
check('link found in either direction', compare_link($la, $lb)['risk_level'] === 'deadly' && compare_link($lb, $la)['risk_level'] === 'deadly');
check('no link', compare_link($lb, ['id' => 3, 'lookalikes' => []]) === null);

check('db: missing taxon is null', compare_taxon(db(), 999999999) === null);
$first = (int)db()->query('SELECT taxon_id FROM lookalikes ORDER BY id LIMIT 1')->fetchColumn();
$t = compare_taxon(db(), $first);
check('db: taxon comes with its lookalikes', (int)$t['id'] === $first && $t['lookalikes'] !== []);

exit($fails ? 1 : 0);
