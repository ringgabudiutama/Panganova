<?php partial('kepala', ['judul' => $p['name'], 'kembali' => '/mitra/stok', 'putih' => true, 'sub' => $p['kategori']]); ?>
<section class="bagian" style="margin-top: 0; flex-direction: row; gap: 14px; align-items: center">
  <form method="post" action="/mitra/produk/<?= (int) $p['id'] ?>/foto" enctype="multipart/form-data" style="display: flex; flex-direction: column; align-items: center; gap: 6px">
    <?= csrf_field() ?>
    <label for="f-foto" style="position: relative; cursor: pointer" aria-label="Ganti foto produk"><span data-pratinjau-wadah><img src="<?= e(img_produk($p['image'])) ?>" alt="" width="84" height="84" style="width: 84px; height: 84px; object-fit: contain; border-radius: 10px; background: #FAFAFA"></span>
      <span style="position: absolute; right: -6px; bottom: -6px; width: 28px; height: 28px; border-radius: 50%; background: var(--merah); color: #fff; border: 2px solid #fff; display: flex; align-items: center; justify-content: center"><?= icon('kamera', 13) ?></span></label>
    <input type="file" id="f-foto" name="foto" accept="image/jpeg,image/png,image/webp" class="sr" data-pratinjau data-bentuk="kotak" onchange="this.form.requestSubmit()">
    <span class="muted" style="font-size: 10.5px" data-pratinjau-info>Ganti foto</span>
  </form>
  <div style="flex: 1; display: grid; grid-template-columns: auto 1fr; gap: 4px 10px; font-size: 12.5px">
    <span class="muted">Harga normal</span><b><?= rupiah($p['normal_price']) ?></b>
    <span class="muted">Barcode</span><span><?= e($p['barcode'] ?: '–') ?></span>
    <span class="muted">Label</span><span><?= $p['label_type'] === 'baik_sebelum' ? 'Baik digunakan sebelum' : 'Kedaluwarsa' ?></span>
  </div>
</section>
<section class="bagian">
  <div class="ubin">
    <div><b><?= angka($laku, 1) ?>/hari</b><span>rata-rata laku 14 hari terakhir</span></div>
    <div><b><?= $terjual ?> <?= e($p['unit']) ?></b><span>terjual 14 hari terakhir</span></div>
  </div>
</section>
<section class="bagian">
  <div class="judul-bagian"><h2>Batch di rak</h2><a href="/mitra/stok/tambah?produk=<?= (int) $p['id'] ?>">+ Tambah batch</a></div>
  <?php if (!$batches): ?><p class="muted kecil">Tidak ada batch aktif untuk produk ini.</p><?php endif; ?>
  <?php foreach ($batches as $b): $lewat = $b['status'] === 'kedaluwarsa'; ?>
    <div style="border: 1.5px solid var(--garis); border-radius: 12px; padding: 12px; display: flex; flex-direction: column; gap: 8px">
      <div style="display: flex; justify-content: space-between; align-items: center"><b style="font-size: 13.5px"><?= (int) $b['qty'] ?> <?= e($p['unit']) ?> · <?= tgl($b['expiry_date']) ?></b><span class="status <?= $lewat ? 'abu' : ($b['tayang'] ? 'hijau' : 'amber') ?>"><?= $lewat ? 'Lewat tanggal' : ($b['tayang'] ? 'Tayang −' . (int) $b['discount_pct'] . '%' : 'Belum tayang') ?></span></div>
      <span class="muted kecil"><?= $lewat ? 'Otomatis turun dari etalase.' : e(label_sisa($b['expiry_date'])) . ($b['tayang'] ? ' · harga etalase ' . rupiah($b['price']) : '') ?></span>
      <div class="baris-btn">
        <?php if (!$lewat): ?><a href="/mitra/prediksi/<?= (int) $b['id'] ?>" class="btn kecil garis"><?= $b['tayang'] ? 'Ubah harga' : 'Saran harga' ?></a><?php endif; ?>
        <?php if ($b['tayang'] && !$lewat): ?><form method="post" action="/mitra/listing/<?= (int) $b['listing_id'] ?>/nonaktif" style="display: flex"><?= csrf_field() ?><button class="btn kecil abu" style="width: 100%" data-yakin="Turunkan dari etalase? Pembeli tidak bisa memesan lagi.">Turunkan</button></form><?php endif; ?>
        <?php if ($b['qty'] > 0): ?><form method="post" action="/mitra/batch/<?= (int) $b['id'] ?>/tarik" style="display: flex"><?= csrf_field() ?><button class="btn kecil <?= $lewat ? '' : 'abu' ?>" style="width: 100%" data-yakin="Catat <?= (int) $b['qty'] ?> <?= e($p['unit']) ?> sebagai ditarik dari rak? Ini tidak bisa dibatalkan.">Catat ditarik</button></form><?php endif; ?>
      </div>
    </div>
  <?php endforeach; ?>
</section>
