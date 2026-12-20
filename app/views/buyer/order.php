<?php
$st = $o['status'];
$langkah = [
  ['Pesanan dibuat', tgl($o['created_at'], false) . ' ' . date('H.i', strtotime($o['created_at'])), true],
  [$o['method'] === 'toko' ? 'Bayar di toko saat ambil' : 'Pembayaran QRIS diterima', $o['paid_at'] ? date('H.i', strtotime($o['paid_at'])) : ($o['method'] === 'toko' ? 'Tunai saat ambil' : 'Menunggu'), $o['paid_at'] || $o['method'] === 'toko'],
  ['Pesanan disiapkan toko', $o['ready_at'] ? 'Siap ' . date('H.i', strtotime($o['ready_at'])) : 'Toko sedang menyiapkan', in_array($st, ['siap_diambil', 'selesai'], true)],
  ['Siap diambil', 'Ambil ' . jam($o['pickup_start']) . '–' . jam($o['pickup_end']), $st === 'selesai'],
  ['Selesai', $o['completed_at'] ? date('H.i', strtotime($o['completed_at'])) : 'Setelah kode dipindai kasir', $st === 'selesai'],
];
$aktif = in_array($st, ['disiapkan', 'siap_diambil'], true);
?>
<?php partial('kepala', ['judul' => $o['code'], 'kembali' => '/pesanan', 'putih' => true, 'sub' => $o['store']]); ?>
<?php if ($st === 'dibatalkan'): ?>
  <?php partial('kosong', ['nada' => 'merah', 'ikon' => 'x', 'judul' => 'Pesanan dibatalkan', 'teks' => e($o['cancel_reason'] ?: 'Pesanan ini dibatalkan.') . ($o['paid_at'] ? ' Dana <b>' . rupiah($o['total']) . '</b> dikembalikan ke metode bayarmu paling lambat 1×24 jam.' : '')]); ?>
  <div class="aksi-kosong" style="padding-bottom: 8px"><form method="post" action="/pesanan/<?= e($o['code']) ?>/beli-lagi" style="display: flex"><?= csrf_field() ?><button class="btn">Pesan lagi</button></form><a href="/bantuan" class="btn abu">Hubungi bantuan</a></div>
<?php elseif ($st === 'menunggu_bayar'): ?>
  <div class="isi"><div class="kabar amber"><?= icon('jam', 18) ?><span>Pesanan ini menunggu pembayaran.</span></div><a class="btn" href="/bayar/<?= (int) $o['pay_id'] ?>">Lanjutkan pembayaran</a></div>
<?php elseif ($aktif): ?>
  <section class="bagian" style="margin-top: 0">
    <div style="display: flex; justify-content: space-between; align-items: center"><a href="/toko/<?= (int) $o['store_id'] ?>" style="display: flex; align-items: center; gap: 10px"><?= logo_toko(['logo' => $o['logo'], 'initials' => $o['initials'], 'name' => $o['store']], 36) ?><b><?= e($o['store']) ?></b></a><span class="status"><?= $st === 'siap_diambil' ? 'Siap diambil' : 'Disiapkan' ?></span></div>
    <div class="kode-ambil">
      <span class="muted kecil">Tunjukkan kode ini ke kasir</span>
      <div class="qr" data-qr="<?= e($o['qr_token']) ?>" role="img" aria-label="Kode QR pengambilan" style="width: 200px; height: 200px"></div>
      <span class="muted kecil">atau sebutkan PIN</span>
      <span class="pin-besar"><?= e($o['pin']) ?></span>
      <b style="font-size: 13px">Ambil <?= $o['pickup_date'] === date('Y-m-d') ? 'hari ini' : tgl($o['pickup_date']) ?> <?= jam($o['pickup_start']) ?>–<?= jam($o['pickup_end']) ?></b>
      <?php if ($o['method'] === 'toko'): ?><span class="status amber">Bayar tunai <?= rupiah($o['total']) ?> di kasir</span><?php endif; ?>
    </div>
    <div class="baris-btn">
      <a class="btn kecil garis" href="https://www.google.com/maps/dir/?api=1&destination=<?= e($o['lat'] . ',' . $o['lng']) ?>" target="_blank" rel="noopener"><?= icon('pin', 16) ?>Petunjuk arah</a>
      <a class="btn kecil abu" href="/chat/<?= (int) $o['store_id'] ?>"><?= icon('chat', 16) ?>Chat toko</a>
    </div>
  </section>
<?php endif; ?>
<section class="bagian">
  <h2>Status</h2>
  <div class="linimasa">
    <?php $now = false; foreach ($langkah as $i => [$j, $k, $done]): $isNow = !$done && !$now && $st !== 'dibatalkan'; if ($isNow) $now = true; ?>
      <div class="langkah <?= $done ? 'done' : ($isNow ? 'now' : '') ?>"><span class="titik"><i></i><?php if ($i < count($langkah) - 1): ?><u></u><?php endif; ?></span><span class="teks"><b style="font-weight: <?= $isNow ? 800 : 700 ?>"><?= e($j) ?></b><span class="muted" style="font-size: 11.5px"><?= e($k) ?></span></span></div>
    <?php endforeach; ?>
  </div>
</section>
<section class="bagian">
  <h2>Rincian</h2>
  <?php $nt = 0; $kg = 0; foreach ($items as $it): $nt += $it['qty'] * $it['normal_price']; $kg += $it['qty'] * $it['weight_grams']; ?>
    <div style="display: flex; gap: 12px; align-items: center"><img src="<?= e(img_produk($it['image'])) ?>" alt="" width="48" height="48" style="object-fit: contain; border-radius: 8px; background: #FAFAFA"><span style="flex: 1; font-size: 13px"><?= e($it['product_name']) ?> × <?= (int) $it['qty'] ?></span><b style="font-size: 13px"><?= rupiah($it['qty'] * $it['price']) ?></b></div>
  <?php endforeach; ?>
  <div style="display: grid; grid-template-columns: 1fr auto; gap: 6px; font-size: 12.5px; border-top: 1px dashed var(--garis); padding-top: 10px">
    <span class="muted">Harga normal</span><span><?= rupiah($nt) ?></span>
    <span class="muted">Kamu hemat</span><span class="merah"><?= rupiah($nt - $o['total']) ?></span>
    <span class="muted">Pangan terselamatkan</span><span>±<?= angka($kg / 1000, 1) ?> kg</span>
    <b>Total</b><b><?= rupiah($o['total']) ?></b>
  </div>
</section>
<?php if ($st === 'selesai'): ?>
  <div class="isi">
    <?php if ($review): ?><div class="kabar ok"><?= icon('star', 18) ?><span>Ulasanmu: <?= str_repeat('★', (int) $review['rating']) ?> <?= e($review['tags']) ?></span></div>
    <?php else: ?><a href="/pesanan/<?= e($o['code']) ?>/ulasan" class="btn">Beri ulasan</a><?php endif; ?>
    <form method="post" action="/pesanan/<?= e($o['code']) ?>/beli-lagi" style="display: flex"><?= csrf_field() ?><button class="btn abu">Beli lagi</button></form>
  </div>
<?php endif; ?>
