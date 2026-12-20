<?php partial('kepala', ['judul' => 'Toko favorit', 'kembali' => '/saya', 'sub' => 'Kabari aku saat ada produk surplus baru']); ?>
<?php if (!$rows): ?>
  <?php partial('kosong', ['ikon' => 'heart', 'judul' => 'Belum ada toko favorit', 'teks' => 'Buka halaman toko lalu ketuk Simpan. Nova akan mengabarimu saat toko itu menayangkan produk hemat.', 'aksi' => '<a href="/beranda" class="btn">Cari toko di sekitarmu</a>']); ?>
<?php else: ?>
<div class="menu">
  <?php foreach ($rows as $s): ?>
    <a href="/toko/<?= (int) $s['id'] ?>"><?= logo_toko($s, 44) ?>
      <span class="teks"><b><?= e($s['name']) ?></b><small><?= (int) $s['distance_m'] ?> m · <?= (int) $s['n'] ?> produk surplus hari ini</small></span><?= icon('chev', 18) ?></a>
  <?php endforeach; ?>
</div>
<?php endif; ?>
