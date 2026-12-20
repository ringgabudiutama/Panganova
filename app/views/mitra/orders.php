<?php partial('kepala', ['judul' => 'Pesanan', 'kembali' => '/mitra', 'putih' => true, 'kanan' => '<a href="/mitra/verifikasi" class="btn kecil" style="width:auto">' . icon('check', 16) . 'Verifikasi</a>']); ?>
<nav class="tab-garis" style="grid-template-columns: repeat(3, 1fr)">
  <?php foreach (['aktif' => 'Berjalan', 'selesai' => 'Selesai', 'batal' => 'Dibatalkan'] as $k => $v): ?><a href="?tab=<?= $k ?>" class="<?= $tab === $k ? 'on' : '' ?>"><?= $v ?></a><?php endforeach; ?>
</nav>
<?php if (!$rows): ?>
  <?php partial('kosong', ['ikon' => 'struk', 'judul' => ['aktif' => 'Belum ada pesanan berjalan', 'selesai' => 'Belum ada pesanan selesai', 'batal' => 'Tidak ada pesanan dibatalkan'][$tab], 'teks' => $tab === 'aktif' ? 'Pesanan baru dari pembeli akan muncul di sini dan kamu dapat notifikasi.' : 'Riwayat pesanan akan muncul di sini.']); ?>
<?php else: ?>
<div class="isi">
  <?php foreach ($rows as $o): $st = ['menunggu_bayar' => ['Menunggu bayar', 'amber'], 'disiapkan' => ['Perlu disiapkan', 'amber'], 'siap_diambil' => ['Siap diambil', ''], 'selesai' => ['Selesai', 'hijau'], 'dibatalkan' => ['Dibatalkan', 'abu']][$o['status']]; ?>
    <div style="background: #fff; border-radius: 14px; padding: 12px; display: flex; flex-direction: column; gap: 8px">
      <div style="display: flex; justify-content: space-between; align-items: center; gap: 10px"><span style="display: flex; align-items: center; gap: 10px"><?= avatar(['name' => $o['pembeli'], 'avatar' => $o['pembeli_foto']], 32) ?><b style="font-size: 13.5px"><?= e($o['code']) ?> · <?= e(explode(' ', $o['pembeli'])[0]) ?></b></span><span class="status <?= $st[1] ?>"><?= $st[0] ?></span></div>
      <span style="font-size: 12.5px; color: #3A3A3A"><?= e($o['isi']) ?></span>
      <span class="muted" style="font-size: 11.5px"><?= $o['pickup_date'] === date('Y-m-d') ? 'Hari ini' : tgl($o['pickup_date'], false) ?> <?= jam($o['pickup_start']) ?>–<?= jam($o['pickup_end']) ?> · <?= rupiah($o['total']) ?> · <?= $o['method'] === 'toko' ? 'bayar di toko' : 'QRIS' ?></span>
      <?php if ($o['status'] === 'dibatalkan' && $o['cancel_reason']): ?><span class="muted" style="font-size: 11.5px"><?= e($o['cancel_reason']) ?></span><?php endif; ?>
      <?php if ($o['status'] === 'disiapkan'): ?>
        <form method="post" action="/mitra/pesanan/<?= (int) $o['id'] ?>/siap"><?= csrf_field() ?><button class="btn kecil">Tandai siap diambil</button></form>
      <?php elseif ($o['status'] === 'siap_diambil'): ?>
        <a href="/mitra/verifikasi" class="btn kecil garis">Verifikasi saat pembeli datang</a>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>
