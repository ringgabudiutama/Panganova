<?php $h = sisa_hari($l['expiry_date']); $nc = cart_count(); $adaBawah = true; ?>
<div class="galeri">
  <img class="utama" src="<?= e(img_produk($l['image'])) ?>" alt="<?= e($l['name']) ?>">
  <div class="atas">
    <a href="/beranda" class="btn-ikon" aria-label="Kembali" data-kembali><?= icon('back') ?></a>
    <span style="display: flex; gap: 8px">
      <button type="button" class="btn-ikon" aria-label="Bagikan" data-bagikan="<?= e($l['name'] . ' cuma ' . rupiah($l['price']) . ' di PANGANOVA') ?>"><?= icon('share', 20) ?></button>
      <a href="/keranjang" class="btn-ikon" aria-label="Keranjang"><?= icon('cart', 20) ?><?php if ($nc): ?><span class="lencana"><?= $nc ?></span><?php endif; ?></a>
    </span>
  </div>
</div>
<div class="pita-harga">
  <div style="display: flex; flex-direction: column; gap: 2px">
    <span><b><?= rupiah($l['price']) ?></b> <span class="coret"><?= rupiah($l['normal_price']) ?></span></span>
    <span style="font-size: 12px; color: #FFE4E6">Potongan <?= (int) $l['discount_pct'] ?>% karena tanggal kedaluwarsa sudah dekat</span>
  </div>
  <span style="background: var(--kuning); color: var(--kuning-tinta); font-size: 13px; font-weight: 800; padding: 6px 10px; border-radius: 8px">−<?= (int) $l['discount_pct'] ?>%</span>
</div>
<section class="bagian" style="margin-top: 0">
  <h1 style="font-size: 17px; font-weight: 700; line-height: 1.35"><?= e($l['name']) ?></h1>
  <div style="display: flex; flex-wrap: wrap; gap: 8px">
    <span class="tag-ed<?= $h > 7 ? ' hijau' : ($h > 3 ? ' amber' : '') ?>" style="font-size: 12px; padding: 6px 10px; display: inline-flex; gap: 6px; align-items: center"><?= icon('kal', 14) ?><?= $l['label_type'] === 'baik_sebelum' ? 'Baik digunakan sebelum' : 'Kedaluwarsa' ?> <?= tgl($l['expiry_date']) ?> · <?= e(label_sisa($l['expiry_date'])) ?></span>
    <span class="status abu" style="font-size: 12px; padding: 6px 10px; font-weight: 600">Sisa <?= (int) $l['qty'] ?> <?= e($l['unit']) ?></span>
    <span class="status abu" style="font-size: 12px; padding: 6px 10px; font-weight: 600">Terjual <?= (int) $l['terjual'] ?></span>
  </div>
</section>
<?php if (!user() || !empty(user()['pref_label'])): ?><section style="margin: 8px 12px 0" class="kartu-nova">
  <span class="kepala-nova"><?= nova_head(26) ?> Ringkasan dari Nova AI</span>
  <ul class="daftar-titik">
    <?php if ($l['label_type'] === 'baik_sebelum'): ?>
      <li>Label kemasan: <b>Baik digunakan sebelum</b>. Mutu terbaik sampai tanggal itu dan biasanya masih aman bila kemasan utuh.</li>
    <?php else: ?>
      <li>Label kemasan: <b>Kedaluwarsa</b>. Produk ini hanya dijual sebelum tanggal tersebut dan otomatis turun dari etalase setelahnya.</li>
    <?php endif; ?>
    <li><?= $h <= 2 ? 'Paling pas dihabiskan hari ini atau besok.' : ($h <= 7 ? 'Paling pas dihabiskan minggu ini.' : 'Masih cukup lama, aman untuk stok di rumah.') ?></li>
    <li>Kamu hemat <b><?= rupiah($l['normal_price'] - $l['price']) ?></b> dibanding harga normal.</li>
  </ul>
  <div class="chips"><a href="/nova?tanya=<?= urlencode('Ide resep pakai ' . $l['name']) ?>">Ide resep</a><a href="/nova?tanya=<?= urlencode('Beda kedaluwarsa dan baik digunakan sebelum?') ?>">Arti label tanggal</a></div>
</section><?php endif; ?>
<form method="post" action="/keranjang/tambah" id="form-beli">
  <?= csrf_field() ?>
  <input type="hidden" name="listing" value="<?= (int) $l['id'] ?>">
  <section class="bagian">
    <div style="display: flex; align-items: center; gap: 12px">
      <?= logo_toko(['logo' => $l['logo'], 'initials' => $l['initials'], 'name' => $l['store']], 48) ?>
      <span style="flex: 1; display: flex; flex-direction: column; gap: 2px"><b style="font-size: 14px"><?= e($l['store']) ?></b><span class="muted kecil"><?= (int) $l['distance_m'] ?> m · buka <?= jam($l['open_time']) ?>–<?= jam($l['close_time']) ?></span></span>
      <a href="/toko/<?= (int) $l['store_id'] ?>" class="btn kecil garis">Kunjungi</a>
    </div>
    <span class="label">Pilih jam ambil hari ini</span>
    <?php if ($slots): ?>
      <div class="slot">
        <?php foreach (array_slice($slots, 0, 9) as $i => $s): ?>
          <label><input type="radio" name="slot" value="<?= e($s) ?>" <?= $i === 0 ? 'checked' : '' ?>><?= e(str_replace(':', '.', explode('-', $s)[0])) ?></label>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="kabar amber"><?= icon('jam', 18) ?><span><?= toko_libur($l) ? 'Hari ini toko libur.' : 'Toko sudah tutup untuk hari ini.' ?> Kamu tetap bisa menyimpan ke keranjang dan memesan di hari buka berikutnya.</span></div>
    <?php endif; ?>
    <div style="display: flex; align-items: center; justify-content: space-between">
      <span class="label">Jumlah</span>
      <span class="qty" data-qty data-maks="<?= (int) $l['qty'] ?>"><button type="button" data-kurang aria-label="Kurangi"><?= icon('minus', 16) ?></button><span data-nilai>1</span><button type="button" data-tambah aria-label="Tambah"><?= icon('plus', 16) ?></button><input type="hidden" name="qty" value="1"></span>
    </div>
  </section>
  <?php if ($l['description']): ?><section class="bagian"><h2>Detail produk</h2><p style="font-size: 13px; line-height: 1.6; color: #3A3A3A"><?= e($l['description']) ?></p>
    <div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 6px; font-size: 12.5px"><span class="muted">Kategori</span><span><?= e($l['kategori_nama']) ?></span><span class="muted">Ambil di</span><span><?= e($l['address']) ?></span></div></section><?php endif; ?>
  <?php if ($lain): ?>
    <section class="bagian"><h2>Lainnya di <?= e($l['store']) ?></h2><?php foreach ($lain as $x) partial('produk', ['l' => $x]); ?></section>
  <?php endif; ?>
  <div class="bawah-tetap">
    <a href="/chat/<?= (int) $l['store_id'] ?>" class="btn-ikon" aria-label="Chat toko" style="flex-direction: column; font-size: 10.5px; width: 56px; color: #3A3A3A"><?= icon('chat', 20) ?>Chat</a>
    <button class="btn lembut sedang" style="flex: 1">+ Keranjang</button>
    <button class="btn sedang" style="flex: 1.2" name="langsung" value="1">Pesan sekarang</button>
  </div>
</form>
