<?php
declare(strict_types=1);
// The season calendar moved to the map page; old links keep their season.
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/season.php';

$season = season_selected($_GET['mevsim'] ?? null);
header('Location: ' . BASE_URL . '/map.php' . ($season === 'all' ? '' : '?season=' . $season), true, 301);
