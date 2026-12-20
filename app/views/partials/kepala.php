<?php
// $judul, $kembali (url|null), $sub, $putih (bool), $kanan (html)
$putih = $putih ?? false;
?>
<header class="kepala<?= $putih ? ' putih' : '' ?>">
<?php if (!empty($kembali)): ?>
  <a href="<?= e($kembali) ?>" class="btn-ikon" aria-label="Kembali" data-kembali><?= icon('back', 22) ?></a>
<?php endif; ?>
  <div class="judul"><b><?= e($judul) ?></b><?php if (!empty($sub)): ?><span><?= e($sub) ?></span><?php endif; ?></div>
  <?= $kanan ?? '' ?>
</header>
