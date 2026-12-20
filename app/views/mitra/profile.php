<?php $err = errors(); ?>
<?php partial('kepala', ['judul' => 'Profil toko', 'kembali' => '/mitra/akun', 'putih' => true]); ?>
<form method="post" action="/mitra/profil" enctype="multipart/form-data" class="isi form" style="background: #fff" novalidate>
  <?= csrf_field() ?>
  <div style="display: flex; align-items: center; gap: 16px">
    <label for="f-logo" style="position: relative; cursor: pointer" aria-label="Ganti logo toko"><span data-pratinjau-wadah><?= logo_toko($s, 88) ?></span>
      <span style="position: absolute; right: -6px; bottom: -6px; width: 32px; height: 32px; border-radius: 50%; background: var(--merah); color: #fff; border: 3px solid #fff; display: flex; align-items: center; justify-content: center"><?= icon('kamera', 15) ?></span></label>
    <input type="file" id="f-logo" name="logo" accept="image/jpeg,image/png,image/webp" class="sr" data-pratinjau data-bentuk="kotak">
    <div style="display: flex; flex-direction: column; gap: 6px">
      <b style="font-size: 14px">Logo atau foto toko</b>
      <span class="muted kecil" data-pratinjau-info>Tampil di halaman toko dan produk. JPG/PNG/WEBP, maks. 3 MB.</span>
      <div style="display: flex; gap: 8px"><label for="f-logo" class="btn kecil garis" style="width: auto; cursor: pointer">Pilih gambar</label>
      <?php if ($s['logo']): ?><button type="submit" form="form-hapus-logo" class="btn kecil abu" style="width: auto" data-yakin="Hapus logo toko?">Hapus</button><?php endif; ?></div>
    </div>
  </div>
  <?php if (isset($err['logo'])): ?><span class="pesan-salah"><?= e($err['logo']) ?></span><?php endif; ?>
  <?php partial('field', ['name' => 'nama', 'label' => 'Nama toko', 'value' => old('nama', $s['name']), 'attr' => 'required maxlength="120"']); ?>
  <label class="field"><span>Deskripsi singkat</span><textarea class="masukan" name="deskripsi" maxlength="300" rows="3" placeholder="Contoh: Toko kelontong keluarga sejak 2010, sedia roti dan susu segar setiap pagi."><?= e(old('deskripsi', $s['description'] ?? '')) ?></textarea><span class="petunjuk">Maksimal 300 karakter. Tampil di halaman toko.</span></label>
  <?php partial('field', ['name' => 'alamat', 'label' => 'Alamat lengkap', 'value' => old('alamat', $s['address']), 'attr' => 'required maxlength="200"']); ?>
  <?php partial('field', ['name' => 'telepon', 'label' => 'Nomor telepon toko (opsional)', 'type' => 'tel', 'value' => old('telepon', $s['phone_store'] ? '0' . $s['phone_store'] : ''), 'ph' => '0812 3456 7890', 'hint' => 'Bisa beda dengan nomor akun. Pembeli bisa menelepon toko.']); ?>
  <div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px">
    <?php partial('field', ['name' => 'buka', 'label' => 'Jam buka', 'type' => 'time', 'value' => old('buka', substr($s['open_time'], 0, 5))]); ?>
    <?php partial('field', ['name' => 'tutup', 'label' => 'Jam tutup', 'type' => 'time', 'value' => old('tutup', substr($s['close_time'], 0, 5))]); ?>
  </div>
  <?php if (isset($err['jam'])): ?><span class="pesan-salah"><?= e($err['jam']) ?></span><?php endif; ?>
  <a href="/mitra/operasional" class="tautan kecil">Atur hari libur dan tutup sementara →</a>
  <button class="btn">Simpan profil toko</button>
</form>
<form method="post" action="/mitra/profil/logo/hapus" id="form-hapus-logo" hidden><?= csrf_field() ?></form>
