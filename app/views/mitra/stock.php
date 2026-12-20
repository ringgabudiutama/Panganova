<?php partial('kepala', ['judul' => 'Smart Inventory', 'sub' => $total . ' batch aktif', 'putih' => true, 'kanan' => '<a href="/mitra/kalender" class="btn-ikon" aria-label="Kalender kedaluwarsa">' . icon('kal', 22) . '</a>']); ?>
<div class="chips" style="padding: 12px 16px 0; background: #fff; padding-bottom: 12px">
  <?php foreach (FILTER_STOK as $k => $v): ?>
    <a href="/mitra/stok?f=<?= $k ?>" class="<?= $f === $k ? 'on' : '' ?>"><?= $v ?> (<?= (int) $count[$k] ?>)</a>
  <?php endforeach; ?>
</div>
<?php if (!$total): ?>
  <?php partial('kosong', ['ikon' => 'box', 'judul' => 'Belum ada stok tercatat', 'teks' => 'Pindai barcode produk lalu isi tanggal kedaluwarsanya. Nova akan mengingatkan sebelum tanggalnya tiba.', 'aksi' => '<a href="/mitra/stok/scan" class="btn">' . icon('scan', 18) . 'Scan barcode</a><a href="/mitra/stok/tambah" class="btn abu">Isi manual</a>']); ?>
<?php elseif (!$rows): ?>
  <?php partial('kosong', ['nada' => 'hijau', 'ikon' => 'check', 'judul' => 'Tidak ada stok di kelompok ini', 'teks' => 'Coba lihat kelompok lain.', 'aksi' => '<a href="/mitra/stok" class="btn abu">Lihat semua stok</a>']); ?>
<?php else: ?>
<div class="isi">
  <?php foreach ($rows as $r): $h = sisa_hari($r['expiry_date']); $warna = ['lewat' => 'abu', 'segera' => '', 'minggu' => 'amber', 'aman' => 'hijau'][$r['grp']]; ?>
    <div class="stok-kartu <?= $warna ?>">
      <a href="/mitra/produk/<?= (int) $r['product_id'] ?>" style="display: flex; gap: 12px; align-items: center">
        <img src="<?= e(img_produk($r['image'])) ?>" alt="" width="56" height="56" style="object-fit: contain; border-radius: 8px; background: #FAFAFA">
        <span style="flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 3px">
          <b style="font-size: 13.5px"><?= e($r['name']) ?></b>
          <span class="muted" style="font-size: 11.5px">Stok <?= (int) $r['qty'] ?> <?= e($r['unit']) ?> · normal <?= rupiah($r['normal_price']) ?></span>
          <span class="tag-ed<?= $warna === 'hijau' ? ' hijau' : ($warna === 'amber' ? ' amber' : '') ?>" style="align-self: flex-start"><?= $r['grp'] === 'lewat' ? 'Lewat tanggal ' . tgl($r['expiry_date'], false) : tgl($r['expiry_date'], false) . ' · ' . label_sisa($r['expiry_date']) ?></span>
        </span>
      </a>
      <div class="bawah">
        <?php if ($r['grp'] === 'lewat'): ?>
          <span class="merah tebal">Turun dari etalase otomatis</span>
          <form method="post" action="/mitra/batch/<?= (int) $r['id'] ?>/tarik"><?= csrf_field() ?><button class="btn kecil" style="width: auto" data-yakin="Catat <?= (int) $r['qty'] ?> <?= e($r['unit']) ?> <?= e($r['name']) ?> sebagai ditarik dari rak?">Catat ditarik</button></form>
        <?php elseif ($r['tayang']): ?>
          <span class="hijau tebal">Tayang <?= rupiah($r['price']) ?> (−<?= (int) $r['discount_pct'] ?>%)</span>
          <a href="/mitra/prediksi/<?= (int) $r['id'] ?>" class="btn kecil garis" style="width: auto">Ubah harga</a>
        <?php else: ?>
          <span class="muted">Belum tayang di etalase</span>
          <a href="/mitra/prediksi/<?= (int) $r['id'] ?>" class="btn kecil" style="width: auto">Lihat saran harga</a>
        <?php endif; ?>
      </div>
    </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>
<a href="/mitra/stok/scan" class="btn fab" style="position: fixed; right: max(16px, calc(50vw - 224px)); bottom: calc(var(--nav) + 16px); width: auto; border-radius: 99px; box-shadow: 0 8px 20px rgba(210,31,44,.35); z-index: 25"><?= icon('scan', 18) ?>Scan stok</a>
