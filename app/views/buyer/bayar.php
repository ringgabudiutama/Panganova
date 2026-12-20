<?php $adaBawah = true; ?>
<?php partial('kepala', ['judul' => 'Bayar dengan QRIS', 'kembali' => '/keranjang', 'putih' => true]); ?>
<section class="bagian" style="margin-top: 0; gap: 8px">
  <div style="display: flex; justify-content: space-between; align-items: center"><span class="muted" style="font-size: 13px">Total bayar</span><b class="merah" style="font-size: 22px"><?= rupiah($p['amount']) ?></b></div>
  <div style="display: flex; justify-content: space-between; font-size: 12.5px"><span class="muted">Selesaikan dalam</span><b class="merah" data-mundur="<?= (int) $sisa ?>" data-habis="/bayar/<?= (int) $p['id'] ?>">--:--</b></div>
</section>
<div style="margin: 12px 16px 0; background: #fff; border-radius: 18px; padding: 20px; display: flex; flex-direction: column; align-items: center; gap: 12px">
  <span style="font-size: 13px; font-weight: 800; letter-spacing: .12em; color: var(--merah-tua)">QRIS · PANGANOVA</span>
  <div data-qr="<?= e($payload) ?>" style="width: 200px; height: 200px" role="img" aria-label="Kode QR pembayaran"></div>
  <span class="muted kecil" style="text-align: center">Pindai dengan aplikasi bank atau dompet digital apa pun · Ref <?= e($p['qris_ref']) ?></span>
</div>
<div class="isi" style="font-size: 12.5px; gap: 8px">
  <?php foreach ($orders as $o): ?><div style="display: flex; justify-content: space-between"><span><?= e($o['code']) ?> · <?= e($o['store']) ?></span><b><?= rupiah($o['total']) ?></b></div><?php endforeach; ?>
  <div class="kabar info"><?= icon('info', 18) ?><span>Simulasi pembayaran: tekan "Saya sudah bayar". Di versi rilis, status lunas datang otomatis dari penyedia QRIS.</span></div>
</div>
<div class="bawah-tetap">
  <form method="post" action="/bayar/<?= (int) $p['id'] ?>/batal" style="flex: 1; display: flex"><?= csrf_field() ?><button class="btn abu sedang">Batalkan</button></form>
  <form method="post" action="/bayar/<?= (int) $p['id'] ?>/konfirmasi" style="flex: 1.4; display: flex"><?= csrf_field() ?><button class="btn sedang">Saya sudah bayar</button></form>
</div>
<span hidden data-poll="/bayar/<?= (int) $p['id'] ?>/status"></span>
