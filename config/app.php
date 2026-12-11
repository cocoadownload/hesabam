<?php

declare(strict_types=1);

use Hesabam\Autoloader;
use Hesabam\Support\Env;

$rootPath = dirname(__DIR__);

require_once $rootPath . '/src/Autoloader.php';
Autoloader::register($rootPath . '/src');

Env::load($rootPath);

$timezone = (string) Env::get('APP_TIMEZONE', 'Asia/Tehran');
if ($timezone !== '') {
    date_default_timezone_set($timezone);
}
