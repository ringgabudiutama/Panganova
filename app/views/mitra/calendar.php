<?php
$t0 = strtotime($ym . '-01');
$prev = date('Y-m', strtotime('-1 month', $t0));
$next = date('Y-m', strtotime('+1 month', $t0));
$offset = ((int) date('N', $t0)) - 1;
$days = (int) date('t', $t0);
$pilih = input('tgl');
$pilih = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $pilih) && str_starts_with($pilih, $ym) ? $pilih : null;
$list = $pilih ? ($by[$pilih] ?? []) : $rows;
?>
<?php partial('kepala', ['judul' => 'Kalender kedaluwarsa', 'kembali' => '/mitra/stok', 'putih' => true]); ?>
<section class="bagian" style="margin-top: 0">
  <div style="display: flex; align-items: center; justify-content: space-between">
    <a href="?bulan=<?= $prev ?>" class="btn-ikon" aria-label="Bulan sebelumnya"><?= icon('back', 20) ?></a>
    <b style="font-size: 15px"><?= BULAN_PANJANG[(int) date('n', $t0)] ?> <?= date('Y', $t0) ?></b>
    <a href="?bulan=<?= $next ?>" class="btn-ikon" aria-label="Bulan berikutnya" style="transform: rotate(180deg)"><?= icon('back', 20) ?></a>
  </div>
  <div class="kalender">
    <?php foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $h): ?><span class="hd"><?= $h ?></span><?php endforeach; ?>
    <?php for ($i = 0; $i < $offset; $i++): ?><span></span><?php endfor; ?>
    <?php for ($d = 1; $d <= $days; $d++): $tg = sprintf('%s-%02d', $ym, $d); $ada = isset($by[$tg]); ?>
      <?php if ($ada): ?><a href="?bulan=<?= $ym ?>&tgl=<?= $tg ?>" class="<?= $tg === $pilih ? 'ini' : 'ada' ?>" aria-label="<?= $d ?>, <?= count($by[$tg]) ?> batch"><?= $d ?><i<?= $tg === $pilih ? ' style="background:#fff"' : '' ?>></i></a>
      <?php else: ?><span class="h<?= $tg === date('Y-m-d') ? ' ada' : '' ?>" style="<?= $tg === date('Y-m-d') ? 'background: none; outline: 1.5px solid var(--merah); color: var(--merah)' : 'color: #6B6B6B' ?>"><?= $d ?></span><?php endif; ?>
    <?php endfor; ?>
  </div>
</section>
<section class="bagian">
  <div class="judul-bagian"><h2><?= $pilih ? 'Kedaluwarsa ' . tgl($pilih) : 'Semua bulan ini' ?></h2><?php if ($pilih): ?><a href="?bulan=<?= $ym ?>">Lihat semua</a><?php endif; ?></div>
  <?php if (!$list): ?><p class="muted kecil">Tidak ada stok yang kedaluwarsa <?= $pilih ? 'di tanggal ini' : 'bulan ini' ?>.</p><?php endif; ?>
  <?php foreach ($list as $r): ?>
    <a href="/mitra/prediksi/<?= (int) $r['id'] ?>" style="display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 8px 0; border-bottom: 1px solid #F1F1F1">
      <span style="display: flex; flex-direction: column; gap: 2px"><b style="font-size: 13px"><?= e($r['name']) ?></b><span class="muted" style="font-size: 11.5px"><?= tgl($r['expiry_date'], false) ?> · <?= (int) $r['qty'] ?> stok</span></span>
      <span class="status <?= $r['status'] === 'kedaluwarsa' ? 'abu' : (sisa_hari($r['expiry_date']) <= 3 ? '' : 'amber') ?>"><?= $r['status'] === 'kedaluwarsa' ? 'Lewat' : e(label_sisa($r['expiry_date'])) ?></span>
    </a>
  <?php endforeach; ?>
</section>
