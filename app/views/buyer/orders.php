<header class="kepala putih" style="flex-direction: column; align-items: stretch; padding: 16px 16px 0; gap: 10px; border: 0">
  <h1 style="font-size: 20px; font-weight: 800">Pesanan saya</h1>
</header>
<nav class="tab-garis" style="position: sticky; top: 0; z-index: 5">
  <?php foreach (['dibayar' => 'Diproses', 'siap' => 'Siap diambil', 'selesai' => 'Selesai', 'batal' => 'Dibatalkan'] as $k => $v): ?>
    <a href="/pesanan?tab=<?= $k ?>" class="<?= $tab === $k ? 'on' : '' ?>"><?= $v ?></a>
  <?php endforeach; ?>
</nav>
<?php if (!$rows): ?>
  <?php $t = ['dibayar' => ['Tidak ada pesanan yang diproses', 'Pesanan yang sudah dibayar dan sedang disiapkan toko akan muncul di sini.'], 'siap' => ['Belum ada yang siap diambil', 'Toko akan menandai pesananmu siap. Kamu juga dapat notifikasi.'], 'selesai' => ['Belum ada pesanan selesai', 'Yuk mulai menyelamatkan pangan hari ini.'], 'batal' => ['Tidak ada pesanan dibatalkan', 'Bagus! Semua pesananmu berjalan lancar.']][$tab]; ?>
  <?php partial('kosong', ['ikon' => 'doc', 'judul' => $t[0], 'teks' => $t[1], 'aksi' => '<a href="/cari?urut=tanggal&hampir=1" class="btn">Cari pangan hemat</a>']); ?>
<?php else: ?>
<div class="isi">
  <?php if ($tab === 'selesai'): ?><span class="muted kecil"><?= (int) $hemat['n'] ?> pesanan selesai · pangan terselamatkan <?= angka((float) $hemat['kg'], 1) ?> kg</span><?php endif; ?>
  <?php foreach ($rows as $o): $st = ['menunggu_bayar' => ['Menunggu bayar', 'amber'], 'disiapkan' => ['Disiapkan', 'amber'], 'siap_diambil' => ['Siap diambil', ''], 'selesai' => ['Selesai', 'hijau'], 'dibatalkan' => ['Dibatalkan', 'abu']][$o['status']]; ?>
    <div style="background: #fff; border-radius: 14px; padding: 12px; display: flex; flex-direction: column; gap: 10px">
      <a href="/pesanan/<?= e($o['code']) ?>" style="display: flex; gap: 12px; align-items: center">
        <img src="<?= e(img_produk($o['img'])) ?>" alt="" width="52" height="52" style="object-fit: contain; border-radius: 8px; background: #FAFAFA">
        <span style="flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 2px"><b style="font-size: 13.5px"><?= e($o['store']) ?></b><span class="muted kecil" style="overflow: hidden; text-overflow: ellipsis; white-space: nowrap"><?= e($o['isi']) ?></span><span style="font-size: 11px; color: var(--abu-2)"><?= e($o['code']) ?> · <?= tgl($o['pickup_date'], false) ?> · <?= rupiah($o['total']) ?></span></span>
        <span class="status <?= $st[1] ?>"><?= $st[0] ?></span>
      </a>
      <?php if ($o['status'] === 'menunggu_bayar'): ?>
        <a href="/bayar/<?= (int) $o['payment_id'] ?>" class="btn kecil" style="width: 100%">Lanjutkan pembayaran</a>
      <?php elseif ($o['status'] === 'selesai'): ?>
        <div class="baris-btn">
          <?php if ($o['rating']): ?><span class="btn kecil abu"><?= str_repeat('★', (int) $o['rating']) ?></span><?php else: ?><a href="/pesanan/<?= e($o['code']) ?>/ulasan" class="btn kecil garis">Beri ulasan</a><?php endif; ?>
          <form method="post" action="/pesanan/<?= e($o['code']) ?>/beli-lagi" style="display: flex"><?= csrf_field() ?><button class="btn kecil lembut" style="width: 100%">Beli lagi</button></form>
        </div>
      <?php elseif (in_array($o['status'], ['disiapkan', 'siap_diambil'], true)): ?>
        <a href="/pesanan/<?= e($o['code']) ?>" class="btn kecil garis" style="width: 100%">Lihat kode ambil · <?= jam($o['pickup_start']) ?>–<?= jam($o['pickup_end']) ?></a>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>
