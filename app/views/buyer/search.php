<header class="kepala">
  <a href="/kategori" class="btn-ikon" aria-label="Kembali" data-kembali><?= icon('back', 22) ?></a>
  <form action="/cari" class="kotak-cari" role="search" style="margin: 0; flex: 1">
    <?= icon('search', 18, ' style="color:#8A8A8A"') ?>
    <input name="q" type="search" value="<?= e($q) ?>" placeholder="Cari roti, susu, mi instan…" aria-label="Cari produk">
    <?php if ($kat): ?><input type="hidden" name="kategori" value="<?= e($kat) ?>"><?php endif; ?>
  </form>
</header>
<div class="chips" style="padding: 12px 16px 0">
  <?php foreach (['dekat' => 'Terdekat', 'diskon' => 'Diskon terbesar', 'tanggal' => 'Kedaluwarsa terdekat', 'murah' => 'Termurah'] as $k => $v): ?>
    <a href="<?= e(url('/cari', array_filter(['q' => $q, 'kategori' => $kat, 'urut' => $k]))) ?>" class="<?= $urut === $k ? 'on' : '' ?>"><?= $v ?></a>
  <?php endforeach; ?>
</div>
<?php if ($rows): ?>
  <div class="isi">
    <span class="muted kecil"><?= e($judul) ?> · <?= count($rows) ?> produk di sekitarmu</span>
    <?php foreach ($rows as $l) partial('produk', ['l' => $l]); ?>
    <a href="/nova" class="kartu-nova" style="flex-direction: row; align-items: center"><?= nova_head(30) ?><span style="flex: 1; font-size: 12.5px">Mau Nova susun paket hemat dari hasil ini?</span><span class="btn kecil">Tanya Nova</span></a>
  </div>
<?php elseif ($q !== ''): ?>
  <?php partial('kosong', ['ikon' => 'search', 'judul' => 'Belum ada "' . $q . '" di sekitarmu', 'teks' => 'Coba kata lain atau lihat kategori. Nova juga bisa mengabarimu kalau ada toko yang menayangkannya.',
    'aksi' => '<a href="/kategori" class="btn">Lihat kategori</a><a href="/nova?tanya=' . urlencode('Ada ' . $q . '?') . '" class="btn abu">Tanya Nova</a>']); ?>
<?php else: ?>
  <?php partial('kosong', ['ikon' => 'box', 'judul' => 'Belum ada produk ' . mb_strtolower($judul) . ' di sekitarmu', 'teks' => 'Toko di dekatmu belum menayangkan produk ini hari ini. Simpan toko favorit supaya dikabari saat ada produk baru.',
    'aksi' => '<a href="/kategori" class="btn">Lihat kategori lain</a><a href="/favorit" class="btn abu">Atur toko favorit</a>']); ?>
<?php endif; ?>
