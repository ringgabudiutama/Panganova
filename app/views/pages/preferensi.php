<?php partial('kepala', ['judul' => 'Preferensi belanja', 'kembali' => '/pengaturan', 'putih' => true]); $fav = array_filter(explode(',', (string) $u['pref_kategori'])); ?>
<form method="post" action="/akun/preferensi">
  <?= csrf_field() ?>
  <section class="bagian" style="margin-top: 0">
    <h2>Jarak toko maksimal</h2>
    <span class="muted kecil">Hanya tampilkan produk dari toko dalam jarak ini di beranda dan pencarian.</span>
    <div class="chips pilih" style="flex-wrap: wrap">
      <?php foreach ([0 => 'Semua jarak', 500 => '≤ 500 m', 1000 => '≤ 1 km', 2000 => '≤ 2 km', 5000 => '≤ 5 km'] as $v => $l): ?>
        <label><input type="radio" name="radius" value="<?= $v ?>" <?= (int) $u['pref_radius'] === $v ? 'checked' : '' ?>><span><?= $l ?></span></label>
      <?php endforeach; ?>
    </div>
  </section>
  <section class="bagian">
    <h2>Urutan hasil pencarian</h2>
    <div class="chips pilih" style="flex-wrap: wrap">
      <?php foreach (['dekat' => 'Terdekat', 'diskon' => 'Diskon terbesar', 'tanggal' => 'Kedaluwarsa terdekat', 'murah' => 'Termurah'] as $v => $l): ?>
        <label><input type="radio" name="urut" value="<?= $v ?>" <?= $u['pref_urut'] === $v ? 'checked' : '' ?>><span><?= $l ?></span></label>
      <?php endforeach; ?>
    </div>
  </section>
  <section class="bagian">
    <h2>Kategori favorit</h2>
    <span class="muted kecil">Produk dari kategori ini muncul paling atas di "Untuk Kamu".</span>
    <div class="chips pilih" style="flex-wrap: wrap">
      <?php foreach ($cats as $c): ?>
        <label><input type="checkbox" name="kategori[]" value="<?= e($c['slug']) ?>" <?= in_array($c['slug'], $fav, true) ? 'checked' : '' ?>><span><?= e($c['name']) ?></span></label>
      <?php endforeach; ?>
    </div>
  </section>
  <section class="bagian">
    <label class="baris-menu" style="display: flex; align-items: center; gap: 12px; cursor: pointer"><span class="teks" style="flex: 1; display: flex; flex-direction: column; gap: 2px"><b style="font-size: 14px">Penjelasan label tanggal</b><small class="muted">Tampilkan ringkasan Nova tentang label kedaluwarsa di halaman produk</small></span><span class="sakelar"><input type="checkbox" name="label" value="1" <?= $u['pref_label'] ? 'checked' : '' ?>><span></span></span></label>
  </section>
  <div class="isi"><button class="btn">Simpan preferensi</button></div>
</form>
