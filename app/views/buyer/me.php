<header style="background: var(--merah); color: #fff; padding: 20px 16px 18px; display: flex; flex-direction: column; gap: 16px">
  <div style="display: flex; align-items: center; gap: 12px">
    <a href="/profil" style="border: 3px solid #fff; border-radius: 50%"><?= avatar($u, 56, '#fff') ?></a>
    <span style="flex: 1; display: flex; flex-direction: column; gap: 2px"><b style="font-size: 17px"><?= e($u['name']) ?></b><span style="font-size: 12.5px; color: #FFE4E6"><?= e(tampil_phone($u['phone'])) ?></span></span>
    <a href="/profil" class="btn kecil" style="background: rgba(255,255,255,.16); color: #fff; width: auto">Ubah</a>
  </div>
  <div class="ubin">
    <div style="background: rgba(255,255,255,.14)"><b style="color: #fff"><?= angka((float) $d['kg'], 1) ?> kg</b><span style="color: #FFE4E6">pangan kamu selamatkan bulan ini</span></div>
    <div style="background: rgba(255,255,255,.14)"><b style="color: #fff"><?= rupiah_singkat((int) $d['hemat']) ?></b><span style="color: #FFE4E6">kamu hemat bulan ini</span></div>
  </div>
</header>
<section class="bagian" style="margin-top: 0">
  <div class="judul-bagian"><h2>Pesanan saya</h2><a href="/pesanan?tab=selesai">Riwayat</a></div>
  <div class="aksi-cepat">
    <a href="/pesanan?tab=dibayar"><span><?= icon('jam') ?></span>Diproses<?= !empty($cnt['disiapkan']) ? ' (' . $cnt['disiapkan'] . ')' : '' ?></a>
    <a href="/pesanan?tab=siap"><span><?= icon('box') ?></span>Siap diambil<?= !empty($cnt['siap_diambil']) ? ' (' . $cnt['siap_diambil'] . ')' : '' ?></a>
    <a href="/pesanan?tab=selesai"><span><?= icon('star') ?></span>Beri ulasan<?= $ulasan ? " ($ulasan)" : '' ?></a>
    <a href="/pesanan?tab=batal"><span><?= icon('x') ?></span>Dibatalkan</a>
  </div>
</section>
<div class="menu" style="margin-top: 8px">
  <a href="/favorit"><?= icon('heart', 20) ?><span class="teks"><b>Toko favorit</b><small>Kabari aku saat ada produk hemat baru</small></span><?= icon('chev', 18) ?></a>
  <a href="/notifikasi"><?= icon('bell', 20) ?><span class="teks"><b>Notifikasi</b><small><?= ($n = unread_count()) ? $n . ' belum dibaca' : 'Semua sudah dibaca' ?></small></span><?= icon('chev', 18) ?></a>
  <a href="/akun/preferensi"><?= icon('tag', 20) ?><span class="teks"><b>Preferensi belanja</b><small>Jarak toko, urutan, kategori favorit</small></span><?= icon('chev', 18) ?></a>
  <a href="/pengaturan"><?= icon('gear', 20) ?><span class="teks"><b>Pengaturan akun</b><small>Foto profil, kata sandi, nomor, keamanan, notifikasi</small></span><?= icon('chev', 18) ?></a>
  <a href="/pasang"><?= icon('unduh', 20) ?><span class="teks"><b>Pasang di HP</b><small>Buka PANGANOVA seperti aplikasi</small></span><?= icon('chev', 18) ?></a>
  <a href="/tentang"><img src="/assets/img/logo.png" alt="" width="20" height="20"><span class="teks"><b>Tentang PANGANOVA</b><small>Misi kami dan dukungan untuk SDGs</small></span><?= icon('chev', 18) ?></a>
  <a href="/bantuan"><?= icon('info', 20) ?><span class="teks"><b>Bantuan</b><small>Pertanyaan umum dan kontak</small></span><?= icon('chev', 18) ?></a>
  <a href="/syarat"><?= icon('doc', 20) ?><span class="teks"><b>Syarat & kebijakan privasi</b></span><?= icon('chev', 18) ?></a>
</div>
<form method="post" action="/keluar" class="isi"><?= csrf_field() ?><button class="btn garis" data-yakin="Keluar dari akun ini?"><?= icon('keluar', 18) ?>Keluar</button></form>
