<?php partial('kepala', ['judul' => 'Chat pembeli', 'kembali' => '/mitra', 'putih' => true]); ?>
<?php if (!$rows): ?>
  <?php partial('kosong', ['ikon' => 'chat', 'judul' => 'Belum ada chat', 'teks' => 'Pertanyaan pembeli soal stok atau jam ambil akan muncul di sini.']); ?>
<?php else: ?>
<div class="menu">
  <?php foreach ($rows as $r): ?>
    <a href="/mitra/chat/<?= (int) $r['buyer_id'] ?>"><?= avatar($r, 42) ?>
      <span class="teks"><b><?= e($r['name']) ?></b><small style="overflow: hidden; text-overflow: ellipsis; white-space: nowrap"><?= $r['sender'] === 'toko' ? 'Kamu: ' : '' ?><?= e($r['body']) ?></small></span>
      <small class="muted"><?= e(waktu_lalu($r['created_at'])) ?></small></a>
  <?php endforeach; ?>
</div>
<?php endif; ?>
