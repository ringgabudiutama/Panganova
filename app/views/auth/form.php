<?php
$daftar = $mode === 'daftar';
$peran = old('peran', $peran);
$mitra = $peran === 'mitra';
$err = errors();
$q = fn ($m, $p) => ($m === 'daftar' ? '/daftar' : '/masuk') . ($p === 'mitra' ? '?peran=mitra' : '');
?>
<div style="padding: 14px 16px 0; display: flex; align-items: center; justify-content: space-between">
  <a href="/" class="btn-ikon" aria-label="Kembali"><?= icon('back') ?></a>
  <span class="brand" style="color: var(--merah); font-size: 16px"><img src="/assets/img/logo.png" alt="" style="width: 26px; height: 26px">PANGANOVA</span>
  <span style="width: 42px"></span>
</div>
<div style="padding: 10px 20px 0; display: flex; gap: 14px; align-items: center">
  <span style="flex: none; width: 64px; height: 64px; border-radius: 20px; background: var(--merah-pucat); display: flex; align-items: center; justify-content: center"><?= nova_head(46) ?></span>
  <div style="display: flex; flex-direction: column; gap: 4px">
    <h1 style="font-size: 21px; font-weight: 800"><?= $daftar ? 'Buat akun dulu, yuk' : 'Senang ketemu lagi!' ?></h1>
    <p style="font-size: 12.5px; line-height: 1.5; color: #4A4A4A"><?= $daftar ? ($mitra ? 'Daftarkan tokomu untuk mencatat stok, dapat saran harga dari Nova, dan menjual produk surplus.' : 'Dengan akun, kamu bisa memesan, menyimpan toko favorit, dan melihat dampak belanjamu.') : 'Masuk untuk melanjutkan pesanan dan melihat riwayat belanjamu.' ?></p>
  </div>
</div>
<form method="post" action="<?= $daftar ? '/daftar' : '/masuk' ?>" class="form" style="padding: 18px 20px 24px" novalidate>
  <?= csrf_field() ?>
  <div class="tabs" role="tablist">
    <a href="<?= $q('daftar', $peran) ?>" class="<?= $daftar ? 'on' : '' ?>" role="tab" aria-selected="<?= $daftar ? 'true' : 'false' ?>">Daftar</a>
    <a href="<?= $q('masuk', $peran) ?>" class="<?= !$daftar ? 'on' : '' ?>" role="tab" aria-selected="<?= !$daftar ? 'true' : 'false' ?>">Masuk</a>
  </div>
  <?php if (!empty($err['_form'])): ?><div class="kabar err" role="alert"><?= icon('warn', 18) ?><span><?= e($err['_form']) ?></span></div><?php endif; ?>
  <div class="field">
    <span class="label"><?= $daftar ? 'Daftar sebagai' : 'Masuk sebagai' ?></span>
    <div class="peran" data-peran>
      <label><input type="radio" name="peran" value="pembeli" <?= !$mitra ? 'checked' : '' ?> data-ganti="<?= $q($mode, 'pembeli') ?>"><span><b>Pembeli</b><small>Belanja hemat</small></span></label>
      <label><input type="radio" name="peran" value="mitra" <?= $mitra ? 'checked' : '' ?> data-ganti="<?= $q($mode, 'mitra') ?>"><span><b>Mitra toko</b><small>Jual stok surplus</small></span></label>
    </div>
  </div>
  <?php if ($daftar): ?>
    <?php partial('field', ['name' => 'nama', 'label' => $mitra ? 'Nama toko' : 'Nama lengkap', 'value' => old('nama'), 'ph' => $mitra ? 'Contoh: Toko Berkah' : 'Nama kamu', 'attr' => 'autocomplete="' . ($mitra ? 'organization' : 'name') . '" required']); ?>
    <?php partial('field', ['name' => 'hp', 'label' => 'Nomor WhatsApp', 'type' => 'tel', 'value' => old('hp'), 'ph' => '0812 3456 7890', 'hint' => 'Kode verifikasi dikirim lewat WhatsApp.', 'attr' => 'inputmode="tel" autocomplete="tel" required']); ?>
    <?php if ($mitra) partial('field', ['name' => 'alamat', 'label' => 'Alamat toko', 'value' => old('alamat'), 'ph' => 'Jalan, kelurahan, kecamatan', 'hint' => 'Dipakai pembeli untuk mencari dan mengambil pesanan.', 'attr' => 'autocomplete="street-address" required']); ?>
    <?php partial('field', ['name' => 'sandi', 'label' => 'Kata sandi', 'type' => 'password', 'ph' => 'Minimal 8 karakter, huruf dan angka', 'attr' => 'autocomplete="new-password" required minlength="8"']); ?>
    <label class="cek<?= isset($err['setuju']) ? ' merah' : '' ?>"><input type="checkbox" name="setuju" value="1" <?= old('setuju') ? 'checked' : '' ?>><span>Saya setuju dengan <a href="/syarat" class="merah tebal">Syarat Layanan</a> dan <a href="/syarat#privasi" class="merah tebal">Kebijakan Privasi</a> PANGANOVA.<?php if (isset($err['setuju'])): ?><br><b class="pesan-salah"><?= e($err['setuju']) ?></b><?php endif; ?></span></label>
    <button class="btn">Daftar</button>
  <?php else: ?>
    <?php partial('field', ['name' => 'identitas', 'label' => 'Nomor WhatsApp atau email', 'value' => old('identitas'), 'ph' => '0812 3456 7890 / nama@email.com', 'attr' => 'autocomplete="username" required']); ?>
    <?php partial('field', ['name' => 'sandi', 'label' => 'Kata sandi', 'type' => 'password', 'ph' => 'Kata sandimu', 'attr' => 'autocomplete="current-password" required']); ?>
    <a href="/lupa-sandi" class="tautan" style="align-self: flex-end">Lupa kata sandi?</a>
    <button class="btn">Masuk</button>
  <?php endif; ?>
  <a href="/beranda" class="tautan" style="align-self: center">Lihat-lihat dulu tanpa akun</a>
  <p class="petunjuk" style="text-align: center">Akun baru dibutuhkan saat kamu memesan.</p>
  <?php if (config('debug') && !$daftar): ?>
    <div class="kabar info"><?= icon('info', 18) ?><span>Akun contoh: pembeli <b>0812 3456 7890</b> / <b>nova12345</b>, mitra <b>0812 0000 0001</b> / <b>mitra12345</b>.</span></div>
  <?php endif; ?>
</form>
