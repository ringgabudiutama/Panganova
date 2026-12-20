<?php $mitra = $u['role'] === 'mitra'; $balik = $mitra ? '/mitra/akun' : '/saya'; $s = $mitra ? my_store() : null; ?>
<?php partial('kepala', ['judul' => 'Pengaturan', 'kembali' => $balik, 'putih' => true]); ?>
<a href="/profil" class="bagian" style="margin-top: 0; flex-direction: row; align-items: center; gap: 14px">
  <?= avatar($u, 56) ?>
  <span style="flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 2px"><b style="font-size: 16px"><?= e($u['name']) ?></b><span class="muted kecil"><?= e(tampil_phone($u['phone'])) ?><?= $u['email'] ? ' · ' . e($u['email']) : '' ?></span></span>
  <span class="tautan kecil">Ubah profil</span>
</a>

<p class="judul-grup">AKUN</p>
<div class="menu">
  <a href="/profil"><?= icon('user', 20) ?><span class="teks"><b>Profil & foto</b><small>Nama, foto profil, email<?= $mitra ? '' : ', area ambil' ?></small></span><?= icon('chev', 18) ?></a>
  <?php if ($mitra): ?>
  <a href="/mitra/profil"><?= icon('gear', 20) ?><span class="teks"><b>Profil toko</b><small>Logo, deskripsi, alamat, jam buka</small></span><?= icon('chev', 18) ?></a>
  <a href="/mitra/operasional"><?= icon('jam', 20) ?><span class="teks"><b>Operasional toko</b><small><?= $s && $s['paused'] ? 'Toko sedang tutup sementara' : 'Hari libur, tutup sementara, tayang otomatis' ?></small></span><?= icon('chev', 18) ?></a>
  <a href="/mitra/rekening"><?= icon('bank', 20) ?><span class="teks"><b>Rekening pencairan</b><small><?= $s && $s['bank_account'] ? e($s['bank_name']) . ' •••• ' . e(substr($s['bank_account'], -4)) : 'Belum diisi' ?></small></span><?= icon('chev', 18) ?></a>
  <?php else: ?>
  <a href="/akun/preferensi"><?= icon('tag', 20) ?><span class="teks"><b>Preferensi belanja</b><small>Jarak toko, urutan, kategori favorit</small></span><?= icon('chev', 18) ?></a>
  <a href="/favorit"><?= icon('heart', 20) ?><span class="teks"><b>Toko favorit</b><small>Atur toko yang kamu ikuti</small></span><?= icon('chev', 18) ?></a>
  <?php endif; ?>
</div>

<p class="judul-grup">KEAMANAN</p>
<div class="menu">
  <a href="/akun/sandi"><?= icon('lock', 20) ?><span class="teks"><b>Ganti kata sandi</b><small>Perlu kata sandi saat ini</small></span><?= icon('chev', 18) ?></a>
  <a href="/akun/nomor"><?= icon('wa', 20) ?><span class="teks"><b>Ganti nomor WhatsApp</b><small><?= e(tampil_phone($u['phone'])) ?> · diverifikasi lewat kode</small></span><?= icon('chev', 18) ?></a>
  <a href="/akun/keamanan"><?= icon('warn', 20) ?><span class="teks"><b>Riwayat masuk & perangkat</b><small>Lihat aktivitas, keluarkan semua perangkat</small></span><?= icon('chev', 18) ?></a>
</div>

<p class="judul-grup">NOTIFIKASI</p>
<form method="post" action="/pengaturan">
  <?= csrf_field() ?>
  <div class="menu">
    <?php foreach ([['notif_order', 'Status pesanan', $mitra ? 'Pesanan baru dan pesanan yang harus disiapkan' : 'Pesanan siap diambil, selesai, atau dibatalkan'],
                    ['notif_promo', $mitra ? 'Pengingat kedaluwarsa' : 'Produk hemat dari toko favorit', $mitra ? 'Ringkasan stok yang mendekati tanggal' : 'Kabar saat toko favorit menayangkan produk'],
                    ['notif_nova', 'Saran dari Nova', 'Tips hemat dan saran harga mingguan'],
                    ['notif_wa', 'Kirim juga lewat WhatsApp', 'Selain di aplikasi, kabar penting dikirim ke WhatsApp']] as [$k, $j, $t]): ?>
      <label class="baris-menu" style="cursor: pointer"><span class="teks"><b><?= e($j) ?></b><small><?= e($t) ?></small></span><span class="sakelar"><input type="checkbox" name="<?= $k ?>" value="1" <?= !empty($u[$k]) ? 'checked' : '' ?> onchange="this.form.requestSubmit()"><span></span></span></label>
    <?php endforeach; ?>
  </div>
  <noscript><div class="isi"><button class="btn">Simpan notifikasi</button></div></noscript>
</form>

<p class="judul-grup">PRIVASI & LAINNYA</p>
<div class="menu">
  <a href="/akun/privasi"><?= icon('doc', 20) ?><span class="teks"><b>Privasi & data</b><small>Unduh data saya<?= $mitra ? '' : ', hapus akun' ?></small></span><?= icon('chev', 18) ?></a>
  <a href="/pasang"><?= icon('unduh', 20) ?><span class="teks"><b>Pasang di HP</b><small>Buka PANGANOVA seperti aplikasi</small></span><?= icon('chev', 18) ?></a>
  <a href="/bantuan"><?= icon('info', 20) ?><span class="teks"><b>Bantuan</b></span><?= icon('chev', 18) ?></a>
  <a href="/syarat"><?= icon('doc', 20) ?><span class="teks"><b>Syarat & kebijakan privasi</b></span><?= icon('chev', 18) ?></a>
</div>
<form method="post" action="/keluar" class="isi"><?= csrf_field() ?><button class="btn garis" data-yakin="Keluar dari akun ini?"><?= icon('keluar', 18) ?>Keluar</button></form>
<p class="muted" style="text-align: center; font-size: 11px; padding: 0 16px 16px">PANGANOVA · akun dibuat <?= tgl(substr($u['created_at'], 0, 10)) ?></p>
