<?php require APP . '/views/partials/head.php';
$tplNow = $tpl ?? '';
$layarAuth = in_array($tplNow, ['auth/form', 'auth/otp', 'auth/forgot', 'auth/reset', 'auth/hasil'], true);
$layarSplash = $tplNow === 'auth/splash';
?>
<body class="<?= $layarAuth ? 'layar-auth' : ($layarSplash ? 'layar-splash' : '') ?>">
<?php partial('flash'); ?>
<?php if ($layarAuth): ?>
<div class="auth-wrap">
  <aside class="auth-hero" aria-hidden="true">
    <a href="/" class="brand" style="color: #fff"><img src="/assets/img/logo.png" alt="" style="background: #fff; border-radius: 10px; padding: 3px">PANGANOVA</a>
    <div class="auth-hero-isi">
      <div class="gelembung-sapa" data-sapa>Halo!</div>
      <div class="nova-badan" data-colek><?php require APP . '/views/partials/nova_badan.php'; ?></div>
      <h2>Selamatkan pangan, hemat bersama.</h2>
      <p>Pangan yang masih layak dari toko di sekitarmu, dengan harga lebih ramah. Toko tetap untung, makanan tidak terbuang.</p>
    </div>
    <div class="auth-hero-sdg"><img src="/assets/img/sdg12.png" alt="" width="40" height="40"><img src="/assets/img/sdg8.png" alt="" width="40" height="40"><span>Mendukung SDGs 12 dan 8</span></div>
  </aside>
<?php endif; ?>
<div class="hp tanpa-nav <?= e($kelas ?? 'putih') ?><?= !empty($adaBawah) ? ' ada-bawah' : '' ?>">
<?= $content ?>
</div>
<?php if ($layarAuth): ?></div><?php endif; ?>
</body>
</html>
