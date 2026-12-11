#!/usr/bin/env php
<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/app.php';

use Hesabam\Database\Connection;
use Hesabam\Database\Migrator;

$pdo = Connection::get();
$applied = Migrator::migrate($pdo);

if ($applied === []) {
    echo "No pending migrations (" . Connection::driver() . ").\n";
} else {
    echo "Applied migrations (" . Connection::driver() . "): " . implode(', ', $applied) . "\n";
}
