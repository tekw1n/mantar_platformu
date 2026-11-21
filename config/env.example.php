<?php
declare(strict_types=1);

// Copy to config/env.local.php and fill in. env.local.php is git-ignored.
// On production, only 'pass' is required; dbname/user are fixed in config.php.
return [
    'host'   => 'localhost',
    'dbname' => 'your_db_name',
    'user'   => 'your_db_user',
    'pass'   => 'your_db_password',
];
