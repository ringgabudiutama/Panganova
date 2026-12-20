<?php
$err = errors();
$sk = array_column($pred['skenario'], null, 'd');
$cur = $sk[$pilih] ?? $pred['skenario'][0];
$maks = max(array_merge([$pred['stok']], array_column($pred['skenario'], 'perkiraan')));
$adaBawah = true;
?>
<?php partial('kepala', ['judul' => 'Prediksi & saran harga', 'kembali' => '/mitra/stok', 'putih' => true]); ?>
<section class="bagian" style="margin-top: 0; flex-direction: row; gap: 12px; align-items: center">
  <img src="<?= e(img_produk($b['image'])) ?>" alt="" width="60" height="60" style="object-fit: contain; border-radius: 8px; background: #FAFAFA">
  <span style="flex: 1; display: flex; flex-direction: column; gap: 3px"><b style="font-size: 14px"><?= e($b['name']) ?></b><span class="muted kecil">Stok <?= $pred['stok'] ?> <?= e($b['unit']) ?> · normal <?= rupiah($b['normal_price']) ?></span><span class="tag-ed" style="align-self: flex-start"><?= tgl($b['expiry_date'], false) ?> · <?= e(label_sisa($b['expiry_date'])) ?></span></span>
</section>
<?php if ($lain): ?>
  <div class="chips" style="padding: 10px 16px; background: #fff; border-top: 1px solid #F1F1F1"><span class="muted kecil" style="align-self: center">Batch lain:</span><?php foreach ($lain as $x): ?><a href="/mitra/prediksi/<?= (int) $x['id'] ?>"><?= e(mb_strimwidth($x['name'], 0, 22, '…')) ?></a><?php endforeach; ?></div>
<?php endif; ?>
<section class="bagian">
  <h2>Perkiraan laku sampai tanggalnya</h2>
  <span class="muted" style="font-size: 12px; line-height: 1.5">Rata-rata laku <b><?= angka($pred['laku'], 1) ?>/hari</b> (14 hari terakhir), sisa <b><?= $pred['hari'] ?> hari</b> termasuk hari ini. Garis hitam = jumlah stok.</span>
  <div style="display: flex; flex-direction: column; gap: 6px">
    <?php foreach ($pred['skenario'] as $x): $w = min(100, $x['perkiraan'] / $maks * 100); $garis = $pred['stok'] / $maks * 100; ?>
      <a href="?d=<?= $x['d'] ?>" class="skenario<?= $x['d'] === $pilih ? ' on' : '' ?>" aria-label="Potongan <?= $x['d'] ?> persen">
        <span class="lb"><?= $x['d'] ? '−' . $x['d'] . '%' : 'Tanpa' ?></span>
        <span class="rel"><span class="<?= $x['habis'] ? 'habis' : '' ?>" style="width: <?= round($w, 1) ?>%"></span><i style="left: <?= round($garis, 1) ?>%"></i></span>
        <span class="ket"><?= $x['habis'] ? '<b class="hijau">Habis</b>' : 'Sisa ' . $x['sisa'] ?></span>
      </a>
    <?php endforeach; ?>
  </div>
</section>
<section style="margin: 8px 12px 0" class="kartu-nova">
  <span class="kepala-nova"><?= nova_head(26) ?> Saran Nova: <?= $pred['saran'] ? 'potongan ' . $pred['saran'] . '%' : 'belum perlu potongan' ?></span>
  <span style="font-size: 12.5px; line-height: 1.55"><?= $sk[$pred['saran']]['habis'] ? 'Potongan terkecil yang diperkirakan menghabiskan stok sebelum tanggalnya.' : 'Bahkan dengan potongan 50%, stok diperkirakan masih tersisa. Pertimbangkan bundling atau tarik sebagian ke produk olahan.' ?></span>
  <span class="muted" style="font-size: 11px">Perkiraan berdasarkan riwayat penjualan, bukan jaminan.</span>
</section>
<section class="bagian">
  <h2>Kalau dipasang <?= $pilih ? 'potongan ' . $pilih . '%' : 'tanpa potongan' ?></h2>
  <div class="ubin">
    <div><b><?= rupiah($cur['harga']) ?></b><span>harga di etalase</span></div>
    <div><b><?= rupiah($cur['terima']) ?></b><span>kamu terima per <?= e($b['unit']) ?> (setelah komisi <?= (int) config('commission_pct', 12) ?>%)</span></div>
    <div><b><?= angka($cur['perkiraan'], 1) ?></b><span>perkiraan laku</span></div>
    <div><b><?= $cur['habis'] ? 'Habis' : $cur['sisa'] . ' ' . e($b['unit']) ?></b><span>perkiraan sisa saat tanggalnya</span></div>
  </div>
  <?php if ($manual || isset($err['harga_manual'])): ?>
    <form method="post" action="/mitra/prediksi/<?= (int) $b['id'] ?>" class="form" id="form-manual" novalidate>
      <?= csrf_field() ?>
      <?php partial('field', ['name' => 'harga_manual', 'label' => 'Atur harga sendiri', 'value' => old('harga_manual'), 'awalan' => 'Rp', 'ph' => (string) $cur['harga'], 'attr' => 'inputmode="numeric" required', 'hint' => 'Harus lebih rendah dari ' . rupiah($b['normal_price']) . '.']); ?>
    </form>
  <?php else: ?>
    <a href="?d=<?= $pilih ?>&manual=1" class="tautan kecil" style="align-self: flex-start">Atur harga sendiri</a>
  <?php endif; ?>
</section>
<div class="bawah-tetap">
  <?php if ($manual || isset($err['harga_manual'])): ?>
    <a href="?d=<?= $pilih ?>" class="btn abu sedang" style="flex: 1">Batal</a>
    <button class="btn sedang" style="flex: 1.4" form="form-manual">Tayangkan harga ini</button>
  <?php else: ?>
    <form method="post" action="/mitra/prediksi/<?= (int) $b['id'] ?>" style="flex: 1; display: flex"><?= csrf_field() ?><input type="hidden" name="d" value="<?= $pilih ?>">
      <button class="btn sedang"><?= $b['tayang'] ? 'Perbarui harga' : 'Tayangkan' ?> <?= rupiah($cur['harga']) ?></button></form>
  <?php endif; ?>
</div>
