<?php $err = errors(); $balik = '/pengaturan'; ?>
<?php partial('kepala', ['judul' => 'Profil & foto', 'kembali' => $balik, 'putih' => true]); ?>
<form method="post" action="/profil" enctype="multipart/form-data" class="isi form" style="background: #fff" novalidate id="form-profil">
  <?= csrf_field() ?>
  <div style="display: flex; flex-direction: column; align-items: center; gap: 10px; padding: 8px 0 4px">
    <label for="f-foto" style="position: relative; cursor: pointer" aria-label="Ganti foto profil">
      <span data-pratinjau-wadah><?= avatar($u, 104) ?></span>
      <span style="position: absolute; right: 0; bottom: 2px; width: 34px; height: 34px; border-radius: 50%; background: var(--merah); color: #fff; border: 3px solid #fff; display: flex; align-items: center; justify-content: center"><?= icon('kamera', 16) ?></span>
    </label>
    <input type="file" id="f-foto" name="foto" accept="image/jpeg,image/png,image/webp" class="sr" data-pratinjau>
    <span class="muted kecil" data-pratinjau-info>JPG, PNG, atau WEBP, maksimal 3 MB. Foto dipotong persegi otomatis.</span>
    <?php if (isset($err['foto'])): ?><span class="pesan-salah"><?= e($err['foto']) ?></span><?php endif; ?>
    <div style="display: flex; gap: 8px">
      <label for="f-foto" class="btn kecil garis" style="width: auto; cursor: pointer">Pilih foto</label>
      <?php if ($u['avatar']): ?><button type="submit" form="form-hapus-foto" class="btn kecil abu" style="width: auto" data-yakin="Hapus foto profil?">Hapus foto</button><?php endif; ?>
    </div>
  </div>
  <?php partial('field', ['name' => 'nama', 'label' => $u['role'] === 'mitra' ? 'Nama pemilik akun' : 'Nama lengkap', 'value' => old('nama', $u['name']), 'attr' => 'required maxlength="80" autocomplete="name"']); ?>
  <label class="field"><span>Nomor WhatsApp</span><span class="masukan" style="background: var(--latar)"><span class="awalan">+62</span><input value="<?= e($u['phone']) ?>" disabled aria-label="Nomor WhatsApp"><a href="/akun/nomor" class="tautan kecil" style="padding: 0 10px; white-space: nowrap">Ganti</a></span></label>
  <?php partial('field', ['name' => 'email', 'label' => 'Email (opsional)', 'type' => 'email', 'value' => old('email', $u['email'] ?? ''), 'ph' => 'nama@email.com', 'hint' => 'Bisa dipakai untuk masuk selain nomor WhatsApp.', 'attr' => 'autocomplete="email" maxlength="120"']); ?>
  <?php if ($u['role'] === 'pembeli'): ?>
    <?php partial('field', ['name' => 'alamat', 'label' => 'Area ambil pesanan', 'value' => old('alamat', $u['pickup_address'] ?? ''), 'ph' => 'Contoh: Jl. Soekarno Hatta, Lowokwaru', 'hint' => 'Dipakai untuk mengurutkan toko terdekat.', 'attr' => 'maxlength="160"']); ?>
  <?php endif; ?>
  <button class="btn">Simpan profil</button>
</form>
<form method="post" action="/profil/foto/hapus" id="form-hapus-foto" hidden><?= csrf_field() ?></form>
