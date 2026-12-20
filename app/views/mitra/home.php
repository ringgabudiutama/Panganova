<?php $jamNow = (int) date('G'); $sapa = $jamNow < 11 ? 'pagi' : ($jamNow < 15 ? 'siang' : ($jamNow < 18 ? 'sore' : 'malam')); $rugi = array_sum(array_column($risiko, 'rugi')); ?>
<header class="kepala-mitra">
  <div style="display: flex; align-items: center; gap: 10px">
    <a href="/mitra/profil" style="background: #fff; border-radius: 16px; padding: 2px" aria-label="Profil toko"><?= logo_toko($s, 46) ?></a>
    <span style="flex: 1; display: flex; flex-direction: column; gap: 2px"><span style="font-size: 12.5px; color: #FFE4E6">Selamat <?= $sapa ?>,</span><b style="font-size: 18px"><?= e($s['name']) ?></b></span>
    <a href="/mitra/chat" class="btn-ikon" style="color: #fff" aria-label="Chat pembeli"><?= icon('chat', 22) ?></a>
    <a href="/mitra/notifikasi" class="btn-ikon" style="color: #fff" aria-label="Notifikasi"><?= icon('bell', 22) ?><?php if ($n = unread_count()): ?><span class="lencana"><?= $n ?></span><?php endif; ?></a>
  </div>
  <div class="ubin tiga">
    <div><b><?= rupiah_singkat((int) $hari['uang']) ?></b><span>penjualan hari ini</span></div>
    <div><b><?= $masuk ?></b><span>pesanan perlu disiapkan</span></div>
    <div><b><?= angka($kg, 1) ?> kg</b><span>pangan terselamatkan</span></div>
  </div>
</header>
<?php if ($s['paused']): ?>
  <div style="padding: 12px 12px 0"><a href="/mitra/operasional" class="kabar amber"><?= icon('jam', 18) ?><span><b>Toko sedang tutup sementara.</b> Produkmu tidak terlihat pembeli. Ketuk untuk membuka lagi.</span></a></div>
<?php endif; ?>
<?php if ($lewat): ?>
  <div style="padding: 12px 12px 0"><a href="/mitra/stok?f=lewat" class="kabar err"><?= icon('warn', 18) ?><span><b><?= $lewat ?> batch sudah lewat tanggal</b> dan turun otomatis dari etalase. Tarik dari rak lalu catat sebagai ditarik.</span></a></div>
<?php endif; ?>
<section style="margin: 12px 12px 0" class="kartu-nova">
  <span class="kepala-nova"><?= nova_head(28) ?> Ringkasan pagi dari Nova</span>
  <?php if (!$risiko): ?>
    <span style="font-size: 13px; line-height: 1.55">Semua stok yang kedaluwarsa dalam 7 hari diperkirakan habis dengan harga sekarang. Mantap!</span>
  <?php else: ?>
    <span style="font-size: 13px; line-height: 1.55"><b><?= count($risiko) ?> produk</b> diperkirakan tidak habis sebelum tanggalnya bila tanpa potongan. Potensi rugi sekitar <b><?= rupiah($rugi) ?></b>.</span>
    <?php foreach (array_slice($risiko, 0, 3) as $r): ?>
      <a href="/mitra/prediksi/<?= (int) $r['id'] ?>" style="display: flex; align-items: center; gap: 10px; background: #fff; border-radius: 10px; padding: 8px 10px">
        <img src="<?= e(img_produk($r['image'])) ?>" alt="" width="40" height="40" style="object-fit: contain">
        <span style="flex: 1; min-width: 0; display: flex; flex-direction: column"><b style="font-size: 12.5px"><?= e($r['name']) ?></b><span class="muted" style="font-size: 11px"><?= (int) $r['qty'] ?> stok · <?= e(label_sisa($r['expiry_date'])) ?></span></span>
        <span class="status <?= $r['tayang'] ? 'hijau' : '' ?>"><?= $r['tayang'] ? 'Tayang −' . (int) $r['discount_pct'] . '%' : 'Saran −' . (int) $r['pred']['saran'] . '%' ?></span>
      </a>
    <?php endforeach; ?>
  <?php endif; ?>
</section>
<section class="bagian">
  <div class="aksi-cepat">
    <a href="/mitra/stok/scan"><span><?= icon('scan') ?></span>Scan stok</a>
    <a href="/mitra/verifikasi"><span><?= icon('check') ?></span>Verifikasi ambil</a>
    <a href="/mitra/kalender"><span><?= icon('kal') ?></span>Kalender</a>
    <a href="/mitra/dana"><span><?= icon('bank') ?></span>Cairkan dana</a>
  </div>
</section>
<section class="bagian">
  <div class="judul-bagian"><h2>Pesanan berjalan</h2><a href="/mitra/pesanan">Semua</a></div>
  <?php if (!$pesanan): ?>
    <p class="muted kecil">Belum ada pesanan yang perlu disiapkan. Tayangkan produk hemat supaya pembeli di sekitar tokomu bisa memesan.</p>
  <?php endif; ?>
  <?php foreach ($pesanan as $o): ?>
    <div style="display: flex; gap: 10px; align-items: center; border-bottom: 1px solid #F1F1F1; padding-bottom: 10px">
      <?= avatar(['name' => $o['pembeli'], 'avatar' => $o['pembeli_foto']], 36) ?>
      <span style="flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 2px"><b style="font-size: 13px"><?= e($o['code']) ?> · <?= e(explode(' ', $o['pembeli'])[0]) ?></b><span class="muted" style="font-size: 11.5px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap"><?= e($o['isi']) ?></span><span style="font-size: 11.5px">Ambil <?= jam($o['pickup_start']) ?>–<?= jam($o['pickup_end']) ?></span></span>
      <?php if ($o['status'] === 'disiapkan'): ?>
        <form method="post" action="/mitra/pesanan/<?= (int) $o['id'] ?>/siap"><?= csrf_field() ?><button class="btn kecil" style="width: auto">Siap diambil</button></form>
      <?php else: ?><span class="status">Siap diambil</span><?php endif; ?>
    </div>
  <?php endforeach; ?>
</section>
