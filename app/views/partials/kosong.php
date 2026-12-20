<?php
// $nada: merah|hijau|amber|abu, $ikon, $judul, $teks, $aksi (html)
?>
<div class="kosong <?= e($nada ?? 'abu') ?>">
  <div class="lingkar"><img src="/assets/img/nova-kepala.svg" alt=""><span class="tanda"><?= icon($ikon ?? 'info', 20, ' stroke-width="2.4"') ?></span></div>
  <h1><?= e($judul) ?></h1>
  <p><?= $teks ?></p>
</div>
<?php if (!empty($aksi)): ?><div class="aksi-kosong"><?= $aksi ?></div><?php endif; ?>
