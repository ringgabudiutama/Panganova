<?php partial('kepala', ['judul' => 'Riwayat masuk & perangkat', 'kembali' => '/pengaturan', 'putih' => true]); $ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? ''); ?>
<section class="bagian" style="margin-top: 0">
  <h2>Perangkat ini</h2>
  <div style="display: flex; align-items: center; gap: 12px"><span style="width: 42px; height: 42px; border-radius: 12px; background: var(--hijau-muda); color: var(--hijau); display: flex; align-items: center; justify-content: center"><?= icon('check', 20) ?></span><span style="display: flex; flex-direction: column"><b style="font-size: 13.5px"><?= e(nama_perangkat($ua)) ?></b><span class="muted kecil">Sedang dipakai sekarang</span></span></div>
  <form method="post" action="/akun/keamanan/keluar-semua"><?= csrf_field() ?><button class="btn garis" data-yakin="Keluarkan akun ini dari semua perangkat lain? Perangkat ini tetap masuk.">Keluarkan semua perangkat lain</button></form>
  <span class="muted kecil">Pakai ini kalau kamu pernah masuk di HP atau komputer orang lain.</span>
</section>
<section class="bagian">
  <h2>Riwayat masuk terakhir</h2>
  <?php if (!$rows): ?><p class="muted kecil">Belum ada riwayat. Riwayat mulai dicatat sejak fitur ini aktif.</p><?php endif; ?>
  <?php foreach ($rows as $r): ?>
    <div style="display: flex; align-items: center; gap: 12px; padding: 6px 0; border-bottom: 1px solid #F1F1F1">
      <span style="width: 34px; height: 34px; border-radius: 10px; background: <?= $r['success'] ? 'var(--latar)' : 'var(--merah-muda)' ?>; color: <?= $r['success'] ? '#3A3A3A' : 'var(--merah-tua)' ?>; display: flex; align-items: center; justify-content: center; flex: none"><?= icon($r['success'] ? 'user' : 'warn', 16) ?></span>
      <span style="flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 1px"><b style="font-size: 13px"><?= $r['success'] ? 'Berhasil masuk' : 'Gagal: kata sandi salah' ?></b><span class="muted" style="font-size: 11.5px"><?= e(nama_perangkat($r['agent'])) ?> · IP <?= e($r['ip'] ?: '–') ?></span></span>
      <span class="muted" style="font-size: 11px; text-align: right"><?= e(waktu_lalu($r['created_at'])) ?></span>
    </div>
  <?php endforeach; ?>
</section>
<div class="isi"><div class="kabar amber"><?= icon('warn', 18) ?><span>Ada aktivitas yang bukan kamu? <a href="/akun/sandi" class="tebal" style="text-decoration: underline">Ganti kata sandi</a> sekarang dan keluarkan semua perangkat.</span></div></div>
