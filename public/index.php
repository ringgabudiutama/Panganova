<?php
declare(strict_types=1);

// Saat memakai server bawaan PHP (php -S), biarkan file statis dilayani langsung.
if (PHP_SAPI === 'cli-server') {
    $f = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if ($f !== __DIR__ . '/' && is_file($f)) {
        return false;
    }
}

require dirname(__DIR__) . '/app/bootstrap.php';

set_exception_handler(function (Throwable $e) {
    error_log((string) $e);
    if (!headers_sent()) http_response_code(500);
    if (config('debug')) {
        echo '<pre style="padding:16px;white-space:pre-wrap">' . e($e->getMessage() . "\n" . $e->getTraceAsString()) . '</pre>';
        return;
    }
    view('errors/500', ['title' => 'Terjadi kesalahan'], layout_fokus());
});

try {
    Migrasi::jalankan();
    Housekeeping::run();
} catch (PDOException $e) {
    http_response_code(503);
    view('errors/db', ['title' => 'Database belum siap', 'pesan' => $e->getMessage()], 'polos');
    exit;
}

$r = new Router();
require APP . '/routes.php';
$r->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $_SERVER['REQUEST_URI'] ?? '/');
