<header class="kepala-mitra">
  <div style="display: flex; align-items: center; gap: 12px">
    <span style="background: #fff; border-radius: 18px; padding: 2px"><?= logo_toko($s, 56) ?></span>
    <span style="flex: 1; display: flex; flex-direction: column; gap: 2px"><b style="font-size: 17px"><?= e($s['name']) ?></b><span style="font-size: 12px; color: #FFE4E6"><?= e($s['address']) ?></span><span style="font-size: 12px; color: #FFE4E6">Buka <?= jam($s['open_time']) ?>–<?= jam($s['close_time']) ?><?= $s['paused'] ? ' · <b style="color:#FDE68A">Tutup sementara</b>' : '' ?></span></span>
  </div>
</header>
<div class="menu">
  <a href="/mitra/profil"><?= icon('user', 20) ?><span class="teks"><b>Profil toko</b><small>Logo, deskripsi, alamat, jam buka</small></span><?= icon('chev', 18) ?></a>
  <a href="/mitra/operasional"><?= icon('jam', 20) ?><span class="teks"><b>Operasional toko</b><small><?= $s['paused'] ? 'Sedang tutup sementara' : 'Hari libur, tutup sementara, tayang otomatis' ?></small></span><?= icon('chev', 18) ?></a>
  <a href="/mitra/dana"><?= icon('bank', 20) ?><span class="teks"><b>Pencairan dana</b><small>Saldo <?= rupiah(max(0, store_balance((int) $s['id']))) ?></small></span><?= icon('chev', 18) ?></a>
  <a href="/mitra/rekening"><?= icon('doc', 20) ?><span class="teks"><b>Rekening pencairan</b><small><?= $s['bank_account'] ? e($s['bank_name']) . ' •••• ' . e(substr($s['bank_account'], -4)) : 'Belum diisi' ?></small></span><?= icon('chev', 18) ?></a>
  <a href="/mitra/pesanan"><?= icon('struk', 20) ?><span class="teks"><b>Semua pesanan</b></span><?= icon('chev', 18) ?></a>
  <a href="/mitra/chat"><?= icon('chat', 20) ?><span class="teks"><b>Chat pembeli</b></span><?= icon('chev', 18) ?></a>
  <a href="/mitra/notifikasi"><?= icon('bell', 20) ?><span class="teks"><b>Notifikasi</b></span><?= icon('chev', 18) ?></a>
  <a href="/pengaturan"><?= icon('gear', 20) ?><span class="teks"><b>Pengaturan akun</b><small>Foto profil, kata sandi, nomor, keamanan, notifikasi</small></span><?= icon('chev', 18) ?></a>
  <a href="/pasang"><?= icon('unduh', 20) ?><span class="teks"><b>Pasang di HP</b></span><?= icon('chev', 18) ?></a>
  <a href="/tentang"><img src="/assets/img/logo.png" alt="" width="20" height="20"><span class="teks"><b>Tentang PANGANOVA</b></span><?= icon('chev', 18) ?></a>
  <a href="/bantuan"><?= icon('info', 20) ?><span class="teks"><b>Bantuan</b></span><?= icon('chev', 18) ?></a>
</div>
<form method="post" action="/keluar" class="isi"><?= csrf_field() ?><button class="btn garis" data-yakin="Keluar dari akun toko?"><?= icon('keluar', 18) ?>Keluar</button></form>
