<?php $u = user(); $nc = cart_count(); $palet = [['#FFEDEE', '#A3111B'], ['#FFF4E0', '#8A4B00'], ['#EAF3FF', '#1D4E89'], ['#EEF8EE', '#256B2C']]; ?>
<header class="kepala-beranda">
  <div class="baris">
    <span class="brand" style="flex: 1"><img src="/assets/img/logo.png" alt="">PANGANOVA</span>
    <a href="/keranjang" class="btn-ikon" aria-label="Keranjang"><?= icon('cart', 24) ?><?php if ($nc): ?><span class="lencana"><?= $nc ?></span><?php endif; ?></a>
    <?php if ($u): ?><a href="/saya" aria-label="Akun saya" class="avatar-kepala" style="border: 2px solid #fff; border-radius: 50%; margin-left: 4px; order: 9"><?= avatar($u, 32, '#fff') ?></a><?php endif; ?>
    <a href="<?= $u ? '/notifikasi' : '/masuk' ?>" class="btn-ikon" aria-label="Notifikasi"><?= icon('bell', 24) ?><?php if ($u && ($n = unread_count())): ?><span class="lencana"><?= $n ?></span><?php endif; ?></a>
  </div>
  <form action="/cari" class="kotak-cari" role="search">
    <?= icon('search', 18, ' style="color:#8A8A8A"') ?>
    <input name="q" type="search" placeholder="Cari roti, susu, mi instan…" aria-label="Cari produk">
    <a href="/nova" class="chip-ai"><?= nova_head(16) ?> Tanya AI</a>
  </form>
  <div class="lokasi"><?= icon('pin', 15) ?> Ambil di sekitar <b><?= e($u['pickup_address'] ?? 'Jl. Soekarno Hatta, Lowokwaru') ?></b></div>
</header>

<section style="padding: 12px 12px 0">
  <div style="position: relative; overflow: hidden; border-radius: 12px; background: linear-gradient(135deg, #A3111B, #D21F2C); color: #fff; padding: 18px 16px; display: flex; flex-direction: column; gap: 10px">
    <img src="/assets/img/logo-samar.png" alt="" aria-hidden="true" style="position: absolute; right: -36px; top: -20px; width: 190px; height: 190px">
    <span style="font-size: 11px; font-weight: 800; letter-spacing: .12em; opacity: .9">SELAMATKAN PANGAN</span>
    <b style="font-size: 19px; line-height: 1.25; max-width: 220px; position: relative">Masih layak, harga lebih ramah</b>
    <a href="/nova" class="btn kecil" style="background: #fff; color: var(--merah-tua); align-self: flex-start; position: relative">Minta Nova pilihkan</a>
  </div>
</section>

<section class="bagian" style="padding: 12px 8px">
  <div class="kategori">
    <?php foreach ($cats as $i => $c): [$bg, $fg] = $palet[$i % 4]; ?>
      <a href="/cari?kategori=<?= e($c['slug']) ?>"><span class="kotak-ikon" style="background: <?= $bg ?>; color: <?= $fg ?>"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="<?= e($c['icon']) ?>"/></svg></span><?= e($c['name']) ?></a>
    <?php endforeach; ?>
    <a href="/nova?tanya=<?= urlencode('Aku punya Rp25.000 buat 2 hari') ?>"><span class="kotak-ikon" style="background: #FFEDEE; color: #A3111B"><?= icon('tag') ?></span>Paket Hemat</a>
    <a href="/kategori"><span class="kotak-ikon" style="background: #FFF4E0; color: #8A4B00"><?= icon('grid') ?></span>Semua</a>
  </div>
</section>

<section class="bagian">
  <div class="judul-bagian">
    <h2 style="color: var(--merah); display: flex; align-items: center; gap: 8px">Hampir Kedaluwarsa <span data-hitung-hari style="font-size: 11px; color: #fff; display: inline-flex; gap: 3px"></span></h2>
    <a href="/cari?urut=tanggal&hampir=1">Lihat semua</a>
  </div>
  <?php if (!$flash): ?>
    <p class="muted kecil">Belum ada produk yang mendekati tanggal kedaluwarsa di sekitarmu. Cek lagi nanti sore, ya.</p>
  <?php else: ?>
  <div class="geser">
    <?php foreach ($flash as $l): $bar = min(100, max(15, 100 - (int) $l['qty'] * 8)); ?>
      <a href="/produk/<?= $l['id'] ?>" class="kartu-mini">
        <span class="foto" style="width: 116px; height: 116px"><img src="<?= e(img_produk($l['image'])) ?>" alt="<?= e($l['name']) ?>" loading="lazy"><span class="diskon">−<?= (int) $l['discount_pct'] ?>%</span></span>
        <span class="harga" style="font-size: 14px"><?= rupiah($l['price']) ?></span>
        <span class="bar"><span style="width: <?= $bar ?>%"></span></span>
        <span style="font-size: 11px; font-weight: 700; color: var(--merah-tua)">Sisa <?= (int) $l['qty'] ?> · <?= e(label_sisa($l['expiry_date'])) ?></span>
      </a>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</section>

<section style="margin: 8px 12px 0">
  <a href="/nova" class="kartu-nova" style="display: flex">
    <span class="kepala-nova"><?= nova_head(28) ?> Nova AI: menu hemat untukmu</span>
    <span style="font-size: 12.5px; line-height: 1.5; color: #3A3A3A">Sebut anggaranmu, Nova susun paket dari toko terdekat yang masih buka.</span>
    <span class="merah tebal" style="font-size: 12.5px">Coba sekarang →</span>
  </a>
</section>

<a href="/tentang" class="bagian rapat" style="flex-direction: row; align-items: center; gap: 12px">
  <img src="/assets/img/sdg12.png" alt="SDG 12" width="44" height="44" style="border-radius: 4px"><img src="/assets/img/sdg8.png" alt="SDG 8" width="44" height="44" style="border-radius: 4px; margin-left: -6px">
  <span style="flex: 1; display: flex; flex-direction: column; gap: 2px"><b style="font-size: 13px">Belanjamu mendukung SDGs 12 dan 8</b><span class="muted" style="font-size: 11px">Kurangi sampah pangan dan bantu toko kelontong di sekitarmu.</span></span>
  <?= icon('chev', 18, ' style="color: var(--merah-tua)"') ?>
</a>

<section style="margin-top: 8px; padding: 12px 0 8px">
  <div class="judul-bagian" style="padding: 0 16px 10px"><h2 style="font-size: 15px; font-weight: 800">Untuk Kamu</h2><span class="muted kecil">Diurutkan dari toko terdekat</span></div>
  <?php if (!$all): ?>
    <?php partial('kosong', ['ikon' => 'box', 'judul' => 'Belum ada produk hemat hari ini', 'teks' => 'Toko di sekitarmu belum menayangkan produk surplus. Aktifkan pengingat di toko favoritmu, nanti Nova kabari.']); ?>
  <?php else: ?>
  <div class="grid-produk">
    <?php foreach ($all as $l): ?>
      <a href="/produk/<?= $l['id'] ?>" class="kartu-produk">
        <span class="foto"><img src="<?= e(img_produk($l['image'])) ?>" alt="<?= e($l['name']) ?>" loading="lazy"><span class="diskon">−<?= (int) $l['discount_pct'] ?>%</span></span>
        <span class="info">
          <span class="nama"><?= e($l['name']) ?></span>
          <span><span class="harga" style="font-size: 15px"><?= rupiah($l['price']) ?></span> <span class="coret"><?= rupiah($l['normal_price']) ?></span></span>
          <span class="tag-ed">Kedaluwarsa <?= tgl($l['expiry_date'], false) ?></span>
          <span class="toko-mini" style="display: flex; justify-content: space-between"><span><?= e($l['store']) ?></span><span><?= (int) $l['distance_m'] ?> m</span></span>
        </span>
      </a>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</section>
