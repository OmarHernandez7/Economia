<?php

declare(strict_types=1);

/**
 * Router para el servidor embebido de PHP.
 * Uso: php -S 127.0.0.1:8000 -t public public/router.php
 */
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

if ($path !== '/' && $path !== '') {
    $fullPath = __DIR__ . str_replace('/', DIRECTORY_SEPARATOR, $path);
    if (is_file($fullPath)) {
        return false;
    }
}

require __DIR__ . '/index.php';
