<?php
$q = $per['p'] === 'pilih' ? ['p' => 'pilih', 'dari' => $per['dari'], 'sampai' => $per['sampai']] : ['p' => $per['p']];
$maksH = $d && $d['harian'] ? max(array_map(fn ($h) => (int) $h['t'], $d['harian'])) : 0;
?>
<?php partial('kepala', ['judul' => 'Laporan toko', 'putih' => true, 'sub' => tgl($per['dari']) . ' – ' . tgl($per['sampai'])]); ?>
<div class="chips" style="padding: 12px 16px; background: #fff">
  <a href="?p=minggu" class="<?= $per['p'] === 'minggu' ? 'on' : '' ?>">7 hari terakhir</a>
  <a href="?p=bulan" class="<?= $per['p'] === 'bulan' ? 'on' : '' ?>">Bulan ini</a>
  <a href="?p=pilih" class="<?= $per['p'] === 'pilih' ? 'on' : '' ?>">Pilih tanggal</a>
</div>
<?php if ($per['p'] === 'pilih'): ?>
  <form method="get" class="isi" style="background: #fff; padding-top: 0; flex-direction: row; gap: 8px; align-items: flex-end">
    <input type="hidden" name="p" value="pilih">
    <label class="field" style="flex: 1"><span>Dari</span><span class="masukan"><input type="date" name="dari" value="<?= e($per['dari']) ?>" max="<?= date('Y-m-d') ?>"></span></label>
    <label class="field" style="flex: 1"><span>Sampai</span><span class="masukan"><input type="date" name="sampai" value="<?= e($per['sampai']) ?>" max="<?= date('Y-m-d') ?>"></span></label>
    <button class="btn kecil" style="width: auto; height: 50px">Lihat</button>
  </form>
<?php endif; ?>
<?php if ($per['err']): ?>
  <div class="isi"><div class="kabar err" role="alert"><?= icon('warn', 18) ?><span><?= e($per['err']) ?></span></div></div>
<?php elseif (!$d['pesanan'] && !$d['tarik']): ?>
  <?php partial('kosong', ['ikon' => 'lap', 'judul' => 'Belum ada data di periode ini', 'teks' => 'Belum ada pesanan selesai atau produk ditarik pada rentang tanggal ini. Coba pilih rentang lain.']); ?>
<?php else: ?>
<section class="bagian" style="margin-top: 8px">
  <div class="ubin">
    <div><b><?= rupiah($d['pendapatan']) ?></b><span>pendapatan dari produk surplus</span></div>
    <div><b><?= angka($d['kg'], 1) ?> kg</b><span>pangan terselamatkan (<?= $d['pcs'] ?> pcs)</span></div>
    <div><b><?= $d['pesanan'] ?></b><span>pesanan selesai</span></div>
    <div><b><?= $d['tarik'] ?> pcs</b><span>ditarik karena kedaluwarsa</span></div>
  </div>
  <?php if ($d['persen'] !== null): ?>
    <div style="display: flex; flex-direction: column; gap: 6px">
      <div style="display: flex; justify-content: space-between; font-size: 12.5px"><span>Produk surplus terjual</span><b><?= $d['persen'] ?>%</b></div>
      <span class="bar" style="height: 8px"><span style="width: <?= $d['persen'] ?>%"></span></span>
    </div>
  <?php endif; ?>
</section>
<?php if ($d['harian']): ?>
<section class="bagian">
  <h2>Penjualan harian</h2>
  <div style="display: flex; align-items: flex-end; gap: 3px; height: 110px" role="img" aria-label="Grafik penjualan harian">
    <?php foreach ($d['harian'] as $h): ?><span title="<?= tgl($h['d'], false) ?>: <?= rupiah((int) $h['t']) ?>" style="flex: 1; min-width: 3px; background: var(--merah); border-radius: 3px 3px 0 0; height: <?= max(3, round((int) $h['t'] / $maksH * 100)) ?>%"></span><?php endforeach; ?>
  </div>
  <div style="display: flex; justify-content: space-between" class="muted kecil"><span><?= tgl($d['harian'][0]['d'], false) ?></span><span><?= tgl(end($d['harian'])['d'], false) ?></span></div>
</section>
<?php endif; ?>
<section class="bagian">
  <h2>Produk terlaris</h2>
  <?php foreach (array_slice($d['produk'], 0, 6) as $p): ?>
    <div style="display: flex; justify-content: space-between; font-size: 12.5px; gap: 10px"><span><?= e($p['nama']) ?> · <?= (int) $p['qty'] ?> pcs</span><b><?= rupiah((int) $p['pendapatan']) ?></b></div>
  <?php endforeach; ?>
  <?php if (!$d['produk']): ?><p class="muted kecil">Belum ada penjualan.</p><?php endif; ?>
</section>
<section class="bagian" style="font-size: 12.5px; gap: 6px">
  <h2>Ringkasan uang</h2>
  <div style="display: flex; justify-content: space-between"><span class="muted">Pendapatan kotor</span><span><?= rupiah($d['pendapatan']) ?></span></div>
  <div style="display: flex; justify-content: space-between"><span class="muted">Komisi PANGANOVA <?= $d['komisi_pct'] ?>%</span><span>−<?= rupiah($d['komisi']) ?></span></div>
  <div style="display: flex; justify-content: space-between"><b>Pendapatan bersih</b><b><?= rupiah($d['bersih']) ?></b></div>
  <div style="display: flex; justify-content: space-between"><span class="muted">Sudah dicairkan</span><span><?= rupiah($d['cair']) ?></span></div>
</section>
<div class="isi">
  <a href="/mitra/laporan/pdf?<?= e(http_build_query($q)) ?>" class="btn"><?= icon('unduh', 18) ?>Unduh PDF</a>
  <a href="/mitra/laporan/pdf?<?= e(http_build_query($q + ['lihat' => 1])) ?>" target="_blank" rel="noopener" class="btn abu">Lihat PDF</a>
</div>
<?php endif; ?>
<?php if ($riwayat): ?>
<section class="bagian">
  <h2>Laporan bulan sebelumnya</h2>
  <?php foreach ($riwayat as $r): ?>
    <a href="/mitra/laporan/pdf?<?= e(http_build_query(['p' => 'pilih', 'dari' => $r['dari'], 'sampai' => $r['sampai']])) ?>" style="display: flex; align-items: center; gap: 10px; padding: 8px 0; border-bottom: 1px solid #F1F1F1"><?= icon('doc', 20) ?><span style="flex: 1; font-size: 13px"><?= e($r['label']) ?></span><?= icon('unduh', 18) ?></a>
  <?php endforeach; ?>
</section>
<?php endif; ?>
