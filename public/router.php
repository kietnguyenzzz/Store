<?php
declare(strict_types=1);

// Router script for PHP's built-in development server:
// php -S 127.0.0.1:8000 -t public public/router.php
$uri = urldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
$publicFile = __DIR__ . $uri;

if ($uri !== '/' && is_file($publicFile)) {
    return false;
}

require_once __DIR__ . '/index.php';
