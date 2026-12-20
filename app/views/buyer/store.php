<?php partial('kepala', ['judul' => $s['name'], 'kembali' => '/beranda', 'sub' => 'Mitra PANGANOVA · ' . $s['distance_m'] . ' m']); $libur = toko_libur($s); $buka = !$s['paused'] && !$libur && date('H:i:s') >= $s['open_time'] && date('H:i:s') < $s['close_time']; ?>
<section class="bagian" style="margin-top: 0">
  <div style="display: flex; gap: 12px; align-items: center">
    <?= logo_toko($s, 56) ?>
    <span style="flex: 1; display: flex; flex-direction: column; gap: 3px">
      <b style="font-size: 16px"><?= e($s['name']) ?></b>
      <span class="muted kecil"><?= e($s['address']) ?></span>
      <span class="kecil tebal <?= $buka ? 'hijau' : 'merah' ?>"><?= $s['paused'] ? 'Tutup sementara' : ($libur ? 'Libur hari ini' : ($buka ? 'Buka' : 'Tutup')) ?> · <?= jam($s['open_time']) ?>–<?= jam($s['close_time']) ?><?= $rating['n'] ? ' · ★ ' . str_replace('.', ',', $rating['r']) . ' (' . $rating['n'] . ' ulasan)' : '' ?></span>
    </span>
  </div>
  <?php if ($s['description']): ?><p style="font-size: 13px; line-height: 1.6; color: #3A3A3A"><?= e($s['description']) ?></p><?php endif; ?>
  <?php if ($s['paused']): ?><div class="kabar amber"><?= icon('jam', 18) ?><span>Toko sedang tutup sementara<?= $s['paused_note'] ? ': ' . e($s['paused_note']) : '.' ?></span></div><?php endif; ?>
  <?php if (array_filter(explode(',', (string) $s['closed_days']))): ?><span class="muted kecil">Libur rutin: <?= e(implode(', ', array_map(fn ($n) => NAMA_HARI[(int) $n], array_filter(explode(',', (string) $s['closed_days']))))) ?></span><?php endif; ?>
  <div class="baris-btn">
    <?php if ($s['phone_store']): ?><a class="btn kecil abu" href="tel:+62<?= e($s['phone_store']) ?>">Telepon</a><?php endif; ?>
    <a class="btn kecil garis" href="https://www.google.com/maps/dir/?api=1&destination=<?= e($s['lat'] . ',' . $s['lng']) ?>" target="_blank" rel="noopener"><?= icon('pin', 16) ?>Arah</a>
    <a class="btn kecil abu" href="/chat/<?= (int) $s['id'] ?>"><?= icon('chat', 16) ?>Chat</a>
    <form method="post" action="/favorit/<?= (int) $s['id'] ?>" style="display: flex"><?= csrf_field() ?><button class="btn kecil <?= $fav ? 'lembut' : 'abu' ?>" style="width: 100%"><?= icon('heart', 16, $fav ? ' fill="currentColor"' : '') ?><?= $fav ? 'Favorit' : 'Simpan' ?></button></form>
  </div>
</section>
<?php if ($ulasan): ?>
<section class="bagian">
  <div class="judul-bagian"><h2>Ulasan pembeli</h2><span class="muted kecil">★ <?= str_replace('.', ',', (string) $rating['r']) ?> dari <?= (int) $rating['n'] ?> ulasan</span></div>
  <div class="ulasan-grid">
  <?php foreach ($ulasan as $r): $nm = $r['deleted_at'] ? 'Pengguna dihapus' : $r['name']; ?>
    <div style="display: flex; gap: 10px; align-items: flex-start; border-bottom: 1px solid #F1F1F1; padding-bottom: 10px">
      <?= avatar(['name' => $nm, 'avatar' => $r['deleted_at'] ? null : $r['avatar']], 36) ?>
      <span style="flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 2px">
        <span style="display: flex; justify-content: space-between; gap: 8px"><b style="font-size: 13px"><?= e(explode(' ', $nm)[0] . (str_contains($nm, ' ') ? ' ' . mb_substr(explode(' ', $nm)[1], 0, 1) . '.' : '')) ?></b><span class="muted" style="font-size: 11px"><?= e(waktu_lalu($r['created_at'])) ?></span></span>
        <span style="color: #F5A524; font-size: 12px; letter-spacing: 1px"><?= str_repeat('★', (int) $r['rating']) ?><span style="color: #E4E4E7"><?= str_repeat('★', 5 - (int) $r['rating']) ?></span></span>
        <?php if ($r['tags']): ?><span class="muted" style="font-size: 11.5px"><?= e($r['tags']) ?></span><?php endif; ?>
        <?php if ($r['comment']): ?><span style="font-size: 12.5px; line-height: 1.5"><?= e($r['comment']) ?></span><?php endif; ?>
      </span>
    </div>
  <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>
<div class="isi">
  <h2 style="font-size: 15px; font-weight: 800">Produk surplus hari ini</h2>
  <?php if ($rows): foreach ($rows as $l) partial('produk', ['l' => $l]); else: ?>
    <?php partial('kosong', ['ikon' => 'box', 'judul' => 'Belum ada produk surplus', 'teks' => 'Toko ini belum menayangkan produk hari ini. Simpan sebagai favorit supaya dikabari saat ada produk baru.']); ?>
  <?php endif; ?>
</div>
