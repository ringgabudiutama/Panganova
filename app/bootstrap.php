<?php
declare(strict_types=1);

define('ROOT', dirname(__DIR__));
define('APP', ROOT . '/app');

$cfgFile = ROOT . '/config/config.php';
if (!is_file($cfgFile)) {
    $cfgFile = ROOT . '/config/config.example.php';
}
$GLOBALS['config'] = require $cfgFile;

date_default_timezone_set(config('timezone', 'Asia/Jakarta'));
ini_set('display_errors', config('debug') ? '1' : '0');
error_reporting(E_ALL);

session_name('panganova');
session_set_cookie_params(['lifetime' => 60 * 60 * 24 * 30, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
session_start();

require APP . '/helpers.php';
require APP . '/Router.php';
require APP . '/lib/Pdf.php';
require APP . '/lib/Nova.php';
require APP . '/lib/Prediksi.php';
require APP . '/lib/Housekeeping.php';
require APP . '/lib/Migrasi.php';
foreach (glob(APP . '/controllers/*.php') as $f) {
    require $f;
}

function config(string $key, $default = null)
{
    $v = $GLOBALS['config'];
    foreach (explode('.', $key) as $k) {
        if (!is_array($v) || !array_key_exists($k, $v)) {
            return $default;
        }
        $v = $v[$k];
    }
    return $v;
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $c = config('db');
        $dsn = sprintf('pgsql:host=%s;port=%d;dbname=%s', $c['host'], $c['port'], $c['name']);
        $pdo = new PDO($dsn, $c['user'], $c['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        $pdo->exec("SET TIME ZONE '" . config('timezone', 'Asia/Jakarta') . "'");
    }
    return $pdo;
}
