<?php $libur = array_filter(explode(',', (string) $s['closed_days'])); ?>
<?php partial('kepala', ['judul' => 'Operasional toko', 'kembali' => '/mitra/akun', 'putih' => true]); ?>
<form method="post" action="/mitra/operasional">
  <?= csrf_field() ?>
  <section class="bagian" style="margin-top: 0<?= $s['paused'] ? '; border: 1.5px solid #FCD34D' : '' ?>">
    <label style="display: flex; align-items: center; gap: 12px; cursor: pointer"><span style="flex: 1; display: flex; flex-direction: column; gap: 2px"><b style="font-size: 14px">Tutup toko sementara</b><small class="muted">Semua produkmu disembunyikan dari pembeli. Pesanan yang sudah masuk tetap harus diselesaikan.</small></span><span class="sakelar"><input type="checkbox" name="paused" value="1" <?= $s['paused'] ? 'checked' : '' ?>><span></span></span></label>
    <?php partial('field', ['name' => 'catatan', 'label' => 'Pesan untuk pembeli (opsional)', 'value' => $s['paused_note'] ?? '', 'ph' => 'Contoh: Libur Lebaran, buka lagi 5 April', 'attr' => 'maxlength="160"']); ?>
  </section>
  <section class="bagian">
    <h2>Hari libur rutin</h2>
    <span class="muted kecil">Di hari ini pembeli tidak bisa memilih jam ambil. Produk tetap terlihat.</span>
    <div class="chips pilih" style="flex-wrap: wrap">
      <?php foreach (NAMA_HARI as $n => $h): ?><label><input type="checkbox" name="libur[]" value="<?= $n ?>" <?= in_array((string) $n, $libur, true) ? 'checked' : '' ?>><span><?= $h ?></span></label><?php endforeach; ?>
    </div>
  </section>
  <section class="bagian">
    <h2>Smart Inventory</h2>
    <label style="display: flex; align-items: center; gap: 12px; cursor: pointer"><span style="flex: 1; display: flex; flex-direction: column; gap: 2px"><b style="font-size: 14px">Tayangkan otomatis</b><small class="muted">Stok yang tinggal 3 hari dan belum tayang langsung ditayangkan dengan potongan saran Nova (minimal 10%). Kamu dapat notifikasi setiap kali ini terjadi.</small></span><span class="sakelar"><input type="checkbox" name="auto" value="1" <?= $s['auto_publish'] ? 'checked' : '' ?>><span></span></span></label>
    <div class="field"><span>Ingatkan stok yang kedaluwarsa dalam</span>
      <div class="chips pilih"><?php foreach ([3, 5, 7, 14] as $d): ?><label><input type="radio" name="ingat" value="<?= $d ?>" <?= (int) $s['remind_days'] === $d ? 'checked' : '' ?>><span><?= $d ?> hari</span></label><?php endforeach; ?></div>
      <span class="petunjuk">Dipakai untuk ringkasan pagi Nova di beranda toko.</span></div>
  </section>
  <div class="isi"><button class="btn">Simpan pengaturan operasional</button></div>
</form>
