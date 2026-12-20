<?php require APP . '/views/partials/head.php'; $nav = $nav ?? 'beranda'; ?>
<body class="ada-sisi">
<?php partial('flash'); ?>
<div class="hp<?= !empty($adaBawah) ? ' ada-bawah' : '' ?><?= !empty($tanpaNavHp) ? ' tanpa-nav' : '' ?><?= !empty($kelas) ? ' ' . e($kelas) : '' ?>">
<?= $content ?>
</div>
<?php $items = [['beranda', '/mitra', 'home', 'Beranda'], ['stok', '/mitra/stok', 'box', 'Stok'], ['prediksi', '/mitra/prediksi', 'pred', 'Prediksi'], ['laporan', '/mitra/laporan', 'lap', 'Laporan'], ['akun', '/mitra/akun', 'user', 'Akun']]; ?>
<nav class="nav<?= !empty($adaBawah) || !empty($tanpaNavHp) ? ' hanya-desktop' : '' ?>" aria-label="Menu mitra">
  <a href="/mitra" class="nav-merek"><img src="/assets/img/logo.png" alt="" width="34" height="34">PANGANOVA<small>Mitra toko</small></a>
<?php foreach ($items as [$k, $href, $ic, $lab]): ?>
  <a href="<?= $href ?>" class="<?= $nav === $k ? 'on' : '' ?>"<?= $nav === $k ? ' aria-current="page"' : '' ?>><?= icon($ic) ?><?= $lab ?></a>
<?php endforeach; ?>
  <a href="/mitra/pesanan" class="hanya-desktop"><?= icon('struk') ?>Pesanan</a>
  <a href="/mitra/verifikasi" class="hanya-desktop"><?= icon('check') ?>Verifikasi ambil</a>
  <a href="/mitra/chat" class="hanya-desktop"><?= icon('chat') ?>Chat pembeli</a>
<?php if (($uu = user()) && ($ss = my_store())): ?>
  <a href="/pengaturan" class="nav-profil hanya-desktop"><?= logo_toko($ss, 36) ?><span><b><?= e($ss['name']) ?></b><small>Pengaturan akun</small></span></a>
<?php endif; ?>
</nav>
</body>
</html>
