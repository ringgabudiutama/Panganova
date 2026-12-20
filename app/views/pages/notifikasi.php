<?php $u = user(); $balik = $u['role'] === 'mitra' ? '/mitra' : '/saya'; $ik = ['pesanan' => 'struk', 'stok' => 'box', 'dana' => 'bank', 'info' => 'bell']; ?>
<?php partial('kepala', ['judul' => 'Notifikasi', 'kembali' => $balik, 'putih' => true]); ?>
<?php if (!$rows): ?>
  <?php partial('kosong', ['ikon' => 'bell', 'judul' => 'Belum ada notifikasi', 'teks' => 'Kabar soal pesanan, stok, dan pencairan dana akan muncul di sini.']); ?>
<?php else: ?>
<div class="menu">
  <?php foreach ($rows as $n): ?>
    <a href="<?= e($n['link'] ?: '#') ?>" style="align-items: flex-start<?= $n['read_at'] ? '' : '; background: var(--merah-pucat)' ?>">
      <span style="width: 38px; height: 38px; border-radius: 12px; background: var(--merah-muda); color: var(--merah-tua); display: flex; align-items: center; justify-content: center; flex: none"><?= icon($ik[$n['kind']] ?? 'bell', 18) ?></span>
      <span class="teks"><b style="font-size: 13.5px"><?= e($n['title']) ?></b><span style="font-size: 12.5px; color: #3A3A3A; line-height: 1.45"><?= e($n['body']) ?></span><small><?= e(waktu_lalu($n['created_at'])) ?></small></span>
    </a>
  <?php endforeach; ?>
</div>
<?php endif; ?>
