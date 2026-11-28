<?php
declare(strict_types=1);

/**
 * Router ligero para pruebas locales con el servidor integrado de PHP:
 *   php -S 127.0.0.1:8000 -t public public/router.php
 */
$path = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);

if ($path === '/manager' || $path === '/manager/') {
    require __DIR__ . '/admin.php';
    return true;
}

if ($path !== '/' && is_file(__DIR__ . $path)) {
    return false; // Sirve archivos estáticos y scripts PHP reales directamente
}

require __DIR__ . '/index.php';
return true;
