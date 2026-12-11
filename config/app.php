<?php

declare(strict_types=1);

use Hesabam\Autoloader;
use Hesabam\Support\Env;

$rootPath = dirname(__DIR__);

require_once $rootPath . '/src/Autoloader.php';
Autoloader::register($rootPath . '/src');

Env::load($rootPath);

if (!Env::bool('APP_DEBUG', false)) {
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
}

$timezone = (string) Env::get('APP_TIMEZONE', 'Asia/Tehran');
if ($timezone !== '') {
    date_default_timezone_set($timezone);
}
