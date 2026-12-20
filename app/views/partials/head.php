<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#D21F2C">
<meta name="csrf" content="<?= e(csrf_token()) ?>">
<title><?= e(($title ?? '') ? $title . ' · PANGANOVA' : 'PANGANOVA') ?></title>
<link rel="manifest" href="/manifest.webmanifest">
<link rel="icon" href="/assets/img/icon-192.png">
<link rel="apple-touch-icon" href="/assets/img/icon-192.png">
<link rel="preload" href="/assets/fonts/plus-jakarta-sans.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= asset('css/app.css') ?>">
<script src="<?= asset('js/qrcode.js') ?>" defer></script>
<script src="<?= asset('js/app.js') ?>" defer></script>
</head>
