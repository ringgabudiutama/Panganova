<?php $err = errors(); $adaBawah = true; ?>
<?php partial('kepala', ['judul' => 'Tambah stok', 'kembali' => '/mitra/stok', 'putih' => true]); ?>
<form method="post" action="/mitra/stok/tambah" class="form" enctype="multipart/form-data" novalidate>
  <?= csrf_field() ?>
  <input type="hidden" name="barcode" value="<?= e($bc) ?>">
  <?php if ($produk): ?>
    <input type="hidden" name="produk" value="<?= (int) $produk['id'] ?>">
    <section class="bagian" style="margin-top: 0; flex-direction: row; align-items: center; gap: 12px">
      <img src="<?= e(img_produk($produk['image'])) ?>" alt="" width="64" height="64" style="object-fit: contain; border-radius: 8px; background: #FAFAFA">
      <span style="flex: 1; display: flex; flex-direction: column; gap: 2px"><b><?= e($produk['name']) ?></b><span class="muted kecil"><?= $bc ? 'Barcode ' . e($bc) . ' · ' : '' ?>harga normal <?= rupiah($produk['normal_price']) ?></span></span>
      <span class="status hijau">Dikenali</span>
    </section>
  <?php elseif ($baru || !$produkList): ?>
    <input type="hidden" name="produk" value="0">
    <section class="bagian" style="margin-top: 0">
      <?php if ($bc): ?><div class="kabar info"><?= icon('info', 18) ?><span>Barcode <b><?= e($bc) ?></b> belum ada di katalog tokomu. Isi data produknya sekali saja, berikutnya langsung dikenali.</span></div><?php endif; ?>
      <div style="display: flex; align-items: center; gap: 14px">
        <label for="f-foto" style="cursor: pointer" aria-label="Pilih foto produk"><span data-pratinjau-wadah><img src="/assets/img/produk/kosong.svg" alt="" width="84" height="84" style="width:84px;height:84px;border-radius:12px;background:#FAFAFA;border:1.5px dashed #D4D4D8;object-fit:contain"></span></label>
        <input type="file" id="f-foto" name="foto" accept="image/jpeg,image/png,image/webp" class="sr" data-pratinjau data-bentuk="kotak">
        <div style="display: flex; flex-direction: column; gap: 6px"><b style="font-size: 13.5px">Foto produk (opsional)</b><span class="muted kecil" data-pratinjau-info>Foto kemasan dengan latar polos. JPG/PNG/WEBP, maks. 3 MB.</span><label for="f-foto" class="btn kecil garis" style="width: auto; cursor: pointer; align-self: flex-start">Pilih foto</label></div>
      </div>
      <?php if (isset($err['foto'])): ?><span class="pesan-salah"><?= e($err['foto']) ?></span><?php endif; ?>
      <?php partial('field', ['name' => 'nama', 'label' => 'Nama produk', 'value' => old('nama'), 'ph' => 'Contoh: Roti Tawar Gandum 400 g', 'attr' => 'required maxlength="160"']); ?>
      <label class="field<?= isset($err['kategori']) ? ' salah' : '' ?>"><span>Kategori</span><span class="masukan"><select name="kategori" required style="flex: 1; border: 0; background: none; font: inherit; height: 100%"><option value="">Pilih kategori</option><?php foreach ($cats as $c): ?><option value="<?= (int) $c['id'] ?>" <?= (string) old('kategori') === (string) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></span><?php if (isset($err['kategori'])): ?><span class="pesan-salah"><?= e($err['kategori']) ?></span><?php endif; ?></label>
      <?php partial('field', ['name' => 'harga', 'label' => 'Harga normal', 'value' => old('harga'), 'awalan' => 'Rp', 'ph' => '18000', 'attr' => 'inputmode="numeric" required']); ?>
      <div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px">
        <?php partial('field', ['name' => 'satuan', 'label' => 'Satuan', 'value' => old('satuan', 'pcs'), 'attr' => 'maxlength="20"']); ?>
        <?php partial('field', ['name' => 'berat', 'label' => 'Berat (gram)', 'value' => old('berat', '250'), 'attr' => 'inputmode="numeric"', 'hint' => 'Untuk hitung kg terselamatkan']); ?>
      </div>
      <div class="field"><span>Jenis label tanggal di kemasan</span>
        <div class="tabs" style="margin: 0"><label><input type="radio" name="label" value="kedaluwarsa" <?= old('label', 'kedaluwarsa') === 'kedaluwarsa' ? 'checked' : '' ?>><span>Kedaluwarsa</span></label><label><input type="radio" name="label" value="baik_sebelum" <?= old('label') === 'baik_sebelum' ? 'checked' : '' ?>><span>Baik digunakan sebelum</span></label></div>
      </div>
    </section>
  <?php else: ?>
    <section class="bagian" style="margin-top: 0">
      <label class="field<?= isset($err['produk']) ? ' salah' : '' ?>"><span>Pilih produk</span><span class="masukan"><select name="produk" style="flex: 1; border: 0; background: none; font: inherit; height: 100%" data-ganti-produk><option value="">Pilih dari katalog tokomu</option><?php foreach ($produkList as $pp): ?><option value="<?= (int) $pp['id'] ?>"><?= e($pp['name']) ?></option><?php endforeach; ?><option value="0">+ Produk baru</option></select></span>
        <?php if (isset($err['produk'])): ?><span class="pesan-salah"><?= e($err['produk']) ?></span><?php else: ?><span class="petunjuk">Produk baru tanpa barcode? Pilih "+ Produk baru".</span><?php endif; ?></label>
    </section>
  <?php endif; ?>
  <section class="bagian">
    <h2>Batch yang masuk</h2>
    <?php partial('field', ['name' => 'qty', 'label' => 'Jumlah', 'type' => 'number', 'value' => old('qty', '10'), 'attr' => 'min="1" max="9999" required inputmode="numeric"']); ?>
    <?php partial('field', ['name' => 'kedaluwarsa', 'label' => 'Tanggal kedaluwarsa di kemasan', 'type' => 'date', 'value' => old('kedaluwarsa'), 'attr' => 'required min="' . date('Y-m-d') . '"', 'hint' => 'Lihat tulisan EXP / Baik digunakan sebelum.']); ?>
  </section>
  <div class="bawah-tetap"><button class="btn">Simpan ke Smart Inventory</button></div>
</form>
