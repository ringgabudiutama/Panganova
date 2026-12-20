<?php $toko = $pay['method'] === 'toko'; ?>
<?php partial('kosong', ['nada' => 'hijau', 'ikon' => 'check', 'judul' => $toko ? 'Pesanan dibuat' : 'Pembayaran berhasil', 'teks' => $toko ? 'Bayar tunai saat mengambil pesanan. Tunjukkan kode ambil ke kasir.' : 'Pesananmu sedang disiapkan toko. Kode ambil sudah ada di menu Pesanan.']); ?>
<div class="isi">
  <div style="background: #fff; border-radius: 16px; padding: 14px; display: flex; flex-direction: column; gap: 8px; font-size: 13px">
    <?php foreach ($orders as $o): ?>
      <div style="display: flex; justify-content: space-between"><span class="muted">Pesanan</span><b><?= e($o['code']) ?> · <?= e($o['store']) ?></b></div>
      <div style="display: flex; justify-content: space-between"><span class="muted">Jam ambil</span><b>Hari ini <?= jam($o['pickup_start']) ?>–<?= jam($o['pickup_end']) ?></b></div>
    <?php endforeach; ?>
    <div style="display: flex; justify-content: space-between; border-top: 1px dashed var(--garis); padding-top: 8px"><span class="muted"><?= $toko ? 'Bayar di toko' : 'Dibayar' ?></span><b><?= rupiah($pay['amount']) ?> · <?= $toko ? 'tunai' : 'QRIS' ?></b></div>
  </div>
  <a href="/pesanan/<?= e($orders[0]['code']) ?>" class="btn">Lihat kode ambil</a>
  <a href="/beranda" class="btn abu">Kembali ke beranda</a>
</div>
