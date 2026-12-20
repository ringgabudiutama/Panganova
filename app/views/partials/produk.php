<?php
// $l: baris listing
$h = sisa_hari($l['expiry_date']);
?>
<a href="/produk/<?= (int) $l['id'] ?>" class="baris-produk">
  <span class="foto"><img src="<?= e(img_produk($l['image'])) ?>" alt="<?= e($l['name']) ?>" loading="lazy"><?php if ($l['discount_pct']): ?><span class="diskon">−<?= (int) $l['discount_pct'] ?>%</span><?php endif; ?></span>
  <span class="info">
    <span class="nama"><?= e($l['name']) ?></span>
    <span><span class="harga"><?= rupiah($l['price']) ?></span> <span class="coret"><?= rupiah($l['normal_price']) ?></span></span>
    <span class="tag-ed<?= $h > 7 ? ' hijau' : ($h > 3 ? ' amber' : '') ?>">Kedaluwarsa <?= tgl($l['expiry_date']) ?></span>
    <span class="toko-mini"><?= e($l['store']) ?> · <?= (int) $l['distance_m'] ?> m · sisa <?= (int) $l['qty'] ?></span>
  </span>
</a>
