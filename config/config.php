<?php
// Dibuat otomatis untuk komputer lokal. Pengaturan database diambil dari db-lokal.txt
// (diisi oleh SETUP-DATABASE.bat). Jangan bagikan db-lokal.txt karena berisi password.
$c = require __DIR__ . '/config.example.php';
$f = __DIR__ . '/db-lokal.txt';
if (is_file($f)) {
    $baris = array_map(fn ($l) => rtrim($l, "\r\n"), file($f));
    [$port, $user, $pass] = array_pad($baris, 3, '');
    if ($port !== '') $c['db']['port'] = (int) $port;
    if ($user !== '') $c['db']['user'] = $user;
    $c['db']['password'] = $pass;
}
// Nova AI: config/ai-lokal.txt berisi baris: 1 penyedia (gemini | claude | openai), 2 API key, 3 nama model (opsional), 4 base URL (opsional)
$fa = __DIR__ . '/ai-lokal.txt';
if (is_file($fa)) {
    $b = array_map(fn ($l) => trim($l), file($fa));
    [$prov, $key, $model, $base] = array_pad($b, 4, '');
    if ($prov !== '' && $key !== '') $c['ai'] = ['provider' => strtolower($prov), 'key' => $key, 'model' => $model, 'base_url' => $base];
}
return $c;
