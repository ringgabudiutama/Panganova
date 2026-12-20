<?php require APP . '/views/partials/head.php'; $nav = $nav ?? null; $nc = user() ? cart_count() : 0; ?>
<body class="ada-sisi">
<?php partial('flash'); ?>
<div class="hp<?= $nav ? '' : ' tanpa-nav' ?><?= !empty($adaBawah) ? ' ada-bawah' : '' ?><?= !empty($kelas) ? ' ' . e($kelas) : '' ?>">
<?= $content ?>
</div>
<?php $items = [['beranda', '/beranda', 'home', 'Beranda'], ['kategori', '/kategori', 'grid', 'Kategori'], ['nova', '/nova', null, 'Nova AI'], ['pesanan', '/pesanan', 'struk', 'Pesanan'], ['saya', '/saya', 'user', 'Saya']]; ?>
<nav class="nav<?= $nav ? '' : ' hanya-desktop' ?>" aria-label="Menu utama">
  <a href="/beranda" class="nav-merek"><img src="/assets/img/logo.png" alt="" width="34" height="34">PANGANOVA</a>
<?php foreach ($items as [$k, $href, $ic, $lab]): ?>
<?php if ($ic === null): ?>
  <a href="<?= $href ?>" class="tengah<?= $nav === $k ? ' on' : '' ?>"><span class="bulat"><?= nova_head(32) ?></span><?= $lab ?></a>
<?php else: ?>
  <a href="<?= $href ?>" class="<?= $nav === $k ? 'on' : '' ?>"<?= $nav === $k ? ' aria-current="page"' : '' ?>><?= icon($ic) ?><?= $lab ?></a>
<?php endif; ?>
<?php endforeach; ?>
  <a href="/keranjang" class="hanya-desktop"><?= icon('cart') ?>Keranjang<?php if ($nc): ?><span class="lencana-sisi"><?= $nc ?></span><?php endif; ?></a>
  <a href="/notifikasi" class="hanya-desktop"><?= icon('bell') ?>Notifikasi</a>
<?php if ($uu = user()): ?>
  <a href="/pengaturan" class="nav-profil hanya-desktop"><?= avatar($uu, 36) ?><span><b><?= e(explode(' ', $uu['name'])[0]) ?></b><small>Pengaturan akun</small></span></a>
<?php else: ?>
  <a href="/masuk" class="nav-profil hanya-desktop"><?= icon('user') ?><span><b>Masuk</b><small>atau daftar akun</small></span></a>
<?php endif; ?>
</nav>
</body>
</html>
