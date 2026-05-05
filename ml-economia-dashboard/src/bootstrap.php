<?php

declare(strict_types=1);

use Dotenv\Dotenv;

require_once __DIR__ . '/../vendor/autoload.php';

$envPath = dirname(__DIR__);
if (file_exists($envPath . '/.env')) {
    $dotenv = Dotenv::createImmutable($envPath);
    $dotenv->safeLoad();
}

ini_set('display_errors', '0');
error_reporting(E_ALL & ~E_WARNING);

$timezone = $_ENV['TIMEZONE'] ?? 'UTC';
if (!in_array($timezone, timezone_identifiers_list())) {
    $timezone = 'UTC';
}
date_default_timezone_set($timezone);
