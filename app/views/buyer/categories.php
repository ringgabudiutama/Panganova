<?php partial('kepala', ['judul' => 'Kategori', 'kembali' => '/beranda']); ?>
<form action="/cari" class="isi" role="search" style="padding-bottom: 0">
  <label class="masukan"><?= icon('search', 18, ' style="color:#8A8A8A"') ?><input name="q" type="search" placeholder="Cari roti, susu, mi instan…" aria-label="Cari produk"></label>
</form>
<div class="grid-kategori" style="padding: 14px 16px; display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px">
  <?php foreach ($cats as $c): ?>
    <a href="/cari?kategori=<?= e($c['slug']) ?>" style="background: #fff; border-radius: 16px; padding: 16px 10px; display: flex; flex-direction: column; align-items: center; gap: 8px; text-align: center">
      <span style="width: 52px; height: 52px; border-radius: 16px; background: var(--merah-muda); color: var(--merah-tua); display: flex; align-items: center; justify-content: center"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="<?= e($c['icon']) ?>"/></svg></span>
      <b style="font-size: 13.5px"><?= e($c['name']) ?></b>
      <span class="muted" style="font-size: 11.5px"><?= $c['n'] ? $c['n'] . ' produk' : 'Belum ada' ?></span>
    </a>
  <?php endforeach; ?>
  <a href="/nova?tanya=<?= urlencode('Aku punya Rp25.000 buat 2 hari') ?>" style="background: #fff; border-radius: 16px; padding: 16px 10px; display: flex; flex-direction: column; align-items: center; gap: 8px; text-align: center">
    <span style="width: 52px; height: 52px; border-radius: 16px; background: var(--merah-muda); color: var(--merah-tua); display: flex; align-items: center; justify-content: center"><?= icon('tag', 24) ?></span>
    <b style="font-size: 13.5px">Paket Hemat</b><span class="muted" style="font-size: 11.5px">Disusun Nova</span>
  </a>
  <a href="/cari" style="background: #fff; border-radius: 16px; padding: 16px 10px; display: flex; flex-direction: column; align-items: center; gap: 8px; text-align: center">
    <span style="width: 52px; height: 52px; border-radius: 16px; background: var(--merah-muda); color: var(--merah-tua); display: flex; align-items: center; justify-content: center"><?= icon('grid', 24) ?></span>
    <b style="font-size: 13.5px">Semua</b><span class="muted" style="font-size: 11.5px">Semua produk</span>
  </a>
</div>
