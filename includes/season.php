<?php
declare(strict_types=1);
require_once __DIR__ . '/taxa.php';

const MONTHS = [1 => 'Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'];

/** Meteorological season of an instant, read in Turkish local time: March–May is spring, and so on. */
function season_of(DateTimeInterface $now): string
{
    return season_of_month((int)DateTimeImmutable::createFromInterface($now)->setTimezone(new DateTimeZone('Europe/Istanbul'))->format('n'));
}

function season_of_month(int $month): string
{
    return match (true) {
        $month >= 3 && $month <= 5  => 'spring',
        $month >= 6 && $month <= 8  => 'summer',
        $month >= 9 && $month <= 11 => 'autumn',
        default                     => 'winter',
    };
}

/** GET value -> a season key; anything else means 'all'. */
function season_selected(mixed $v): string
{
    return is_string($v) && isset(SEASONS[$v]) ? $v : 'all';
}

/** "summer,autumn,summer,winter" (SET values of several habitats, joined) -> each season once, in SEASONS order. */
function season_set(?string $joined): array
{
    return array_values(array_intersect(array_keys(SEASONS), explode(',', (string)$joined)));
}

/** Every taxon with the seasons of all its habitat records; an empty list means the record says nothing. */
function season_calendar(PDO $pdo): array
{
    $rows = $pdo->query(
        "SELECT t.id, t.scientific_name, t.common_name_tr, t.edibility, GROUP_CONCAT(sh.seasons) AS seasons,
                EXISTS (SELECT 1 FROM lookalikes l WHERE l.taxon_id = t.id AND l.risk_level = 'deadly') AS has_deadly
         FROM taxa t LEFT JOIN species_habitats sh ON sh.taxon_id = t.id
         GROUP BY t.id, t.scientific_name, t.common_name_tr, t.edibility ORDER BY t.scientific_name"
    )->fetchAll();
    foreach ($rows as &$r) {
        $r['seasons'] = season_set($r['seasons']);
    }
    return $rows;
}

/** Ring of the year, clockwise from the top. Each quarter is a link; $counts is season => number of taxa. */
function season_ring(array $counts, string $selected, string $current, string $url): string
{
    // season => [quarter path, label x, label y]
    $quarters = [
        'spring' => ['M120 10A110 110 0 0 1 230 120L176 120A56 56 0 0 0 120 64Z', 174, 59],
        'summer' => ['M230 120A110 110 0 0 1 120 230L120 176A56 56 0 0 0 176 120Z', 174, 181],
        'autumn' => ['M120 230A110 110 0 0 1 10 120L64 120A56 56 0 0 0 120 176Z', 66, 181],
        'winter' => ['M10 120A110 110 0 0 1 120 10L120 64A56 56 0 0 0 64 120Z', 66, 59],
    ];
    $svg = '<svg class="ring" viewBox="0 0 240 240" role="group" aria-label="Mevsim halkası">';
    foreach ($quarters as $season => [$d, $x, $y]) {
        $n    = (int)($counts[$season] ?? 0);
        $name = SEASONS[$season];
        $svg .= '<a href="' . htmlspecialchars("$url?season=$season", ENT_QUOTES, 'UTF-8') . '" data-season="' . $season . '"'
            . ($season === $selected ? ' aria-current="true"' : '') . ' aria-label="' . $name . ': ' . $n . ' tür">'
            . '<path d="' . $d . '"/><text x="' . $x . '" y="' . ($y - 3) . '">' . $name . '</text>'
            . '<text class="ring__count" x="' . $x . '" y="' . ($y + 13) . '">' . $n . ' tür</text></a>';
    }
    return $svg . '<text class="ring__now" x="120" y="114">Şimdi</text><text class="ring__season" x="120" y="138">' . SEASONS[$current] . '</text></svg>';
}
