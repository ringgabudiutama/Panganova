<?php partial('kepala', ['judul' => 'Pencairan dana', 'kembali' => '/mitra/akun', 'putih' => true]); ?>
<section class="kepala-mitra" style="gap: 6px">
  <span style="font-size: 12.5px; color: #FFE4E6">Saldo bisa dicairkan</span>
  <b style="font-size: 26px"><?= rupiah($saldo) ?></b>
  <span style="font-size: 11.5px; color: #FFE4E6">Penjualan QRIS setelah komisi <?= (int) config('commission_pct', 12) ?>%, dikurangi komisi penjualan tunai dan pencairan sebelumnya.</span>
</section>
<section class="bagian" style="margin-top: 0">
  <?php if ($s['bank_account']): ?>
    <a href="/mitra/rekening" style="display: flex; align-items: center; gap: 12px"><?= icon('bank', 22) ?><span style="flex: 1; display: flex; flex-direction: column"><b style="font-size: 13.5px"><?= e($s['bank_name']) ?> •••• <?= e(substr($s['bank_account'], -4)) ?></b><span class="muted kecil">a.n. <?= e($s['bank_holder']) ?></span></span><span class="tautan kecil">Ubah</span></a>
    <form method="post" action="/mitra/dana"><?= csrf_field() ?><button class="btn" <?= $saldo < 10000 ? 'disabled' : '' ?> data-yakin="Cairkan <?= e(rupiah($saldo)) ?> ke <?= e($s['bank_name']) ?>?">Cairkan <?= rupiah($saldo) ?></button></form>
    <?php if ($saldo < 10000): ?><span class="muted kecil">Minimal pencairan Rp10.000.</span><?php endif; ?>
  <?php else: ?>
    <div class="kabar amber"><?= icon('warn', 18) ?><span>Isi rekening pencairan dulu supaya dana bisa dikirim.</span></div>
    <a href="/mitra/rekening" class="btn">Isi rekening</a>
  <?php endif; ?>
</section>
<section class="bagian">
  <h2>Riwayat pencairan</h2>
  <?php if (!$riwayat): ?><p class="muted kecil">Belum ada pencairan.</p><?php endif; ?>
  <?php foreach ($riwayat as $r): ?>
    <div style="display: flex; justify-content: space-between; align-items: center; font-size: 13px"><span style="display: flex; flex-direction: column"><b><?= rupiah($r['amount']) ?></b><span class="muted" style="font-size: 11.5px"><?= tgl(substr($r['created_at'], 0, 10)) ?></span></span><span class="status <?= $r['status'] === 'cair' ? 'hijau' : 'amber' ?>"><?= $r['status'] === 'cair' ? 'Sudah masuk' : 'Diproses' ?></span></div>
  <?php endforeach; ?>
</section>
