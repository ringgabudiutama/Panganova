<?php $adaBawah = true; $aktif = in_array($o['status'], ['disiapkan', 'siap_diambil'], true); ?>
<?php partial('kepala', ['judul' => 'Serahkan pesanan', 'kembali' => '/mitra/verifikasi', 'putih' => true]); ?>
<?php if ($aktif): ?><div style="padding: 12px 16px 0"><div class="kabar ok"><?= icon('check', 18) ?><span style="display: flex; align-items: center; gap: 10px"><?= avatar(['name' => $o['pembeli'], 'avatar' => $o['pembeli_foto']], 36) ?><span>Kode cocok. Pesanan <b><?= e($o['code']) ?></b> atas nama <b><?= e($o['pembeli']) ?></b>.</span></span></div></div><?php endif; ?>
<section class="bagian">
  <h2>Isi pesanan</h2>
  <?php foreach ($items as $it): ?>
    <label class="cek" style="font-size: 13.5px; padding: 6px 0"><input type="checkbox" data-wajib-cek><span style="flex: 1"><b><?= (int) $it['qty'] ?>×</b> <?= e($it['product_name']) ?></span><span><?= rupiah($it['qty'] * $it['price']) ?></span></label>
  <?php endforeach; ?>
  <div style="display: flex; justify-content: space-between; border-top: 1px dashed var(--garis); padding-top: 10px"><b>Total</b><b><?= rupiah($o['total']) ?></b></div>
</section>
<section class="bagian">
  <?php if ($o['method'] === 'toko'): ?>
    <div class="kabar amber"><?= icon('bank', 18) ?><span>Pembeli <b>bayar tunai <?= rupiah($o['total']) ?></b> sekarang. Terima uangnya sebelum menyerahkan barang.</span></div>
  <?php else: ?>
    <div class="kabar ok"><?= icon('check', 18) ?><span>Sudah dibayar lewat QRIS. Dana masuk saldo toko setelah diserahkan.</span></div>
  <?php endif; ?>
</section>
<div class="bawah-tetap">
  <?php if ($aktif): ?>
    <form method="post" action="/mitra/serah/<?= (int) $o['id'] ?>" style="flex: 1; display: flex"><?= csrf_field() ?><button class="btn sedang" data-butuh-semua-cek><?= $o['method'] === 'toko' ? 'Uang diterima, serahkan' : 'Serahkan pesanan' ?></button></form>
  <?php else: ?>
    <a href="/mitra/pesanan" class="btn abu sedang">Pesanan ini sudah <?= $o['status'] === 'selesai' ? 'selesai' : 'dibatalkan' ?></a>
  <?php endif; ?>
</div>
