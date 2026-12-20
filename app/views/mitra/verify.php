<?php $err = errors(); $kelas = 'putih'; ?>
<?php partial('kepala', ['judul' => 'Verifikasi pengambilan', 'kembali' => '/mitra/pesanan', 'putih' => true]); ?>
<nav class="tabs" style="margin: 14px 16px 0">
  <a href="?mode=pin" class="<?= $mode === 'pin' ? 'on' : '' ?>" style="flex: 1; text-align: center">PIN 4 angka</a>
  <a href="?mode=qr" class="<?= $mode === 'qr' ? 'on' : '' ?>" style="flex: 1; text-align: center">Pindai QR</a>
</nav>
<?php if ($mode === 'pin'): ?>
  <form method="post" action="/mitra/verifikasi" class="isi" data-keypad-form style="align-items: center">
    <?= csrf_field() ?>
    <p class="muted" style="font-size: 13px; text-align: center">Minta pembeli menyebutkan PIN di halaman pesanannya.</p>
    <div class="otp" data-pin-tampil style="justify-content: center">
      <?php for ($i = 0; $i < 4; $i++): ?><span class="kotak-pin" style="width: 52px; height: 60px; border-radius: 12px; border: 2px solid <?= isset($err['pin']) ? 'var(--merah)' : '#E4E4E7' ?>; display: flex; align-items: center; justify-content: center; font-size: 26px; font-weight: 800"></span><?php endfor; ?>
    </div>
    <input type="hidden" name="pin" value="">
    <?php if (isset($err['pin'])): ?><p class="pesan-salah" role="alert" style="text-align: center"><?= e($err['pin']) ?></p><?php endif; ?>
    <div class="keypad" style="width: 100%; max-width: 320px">
      <?php foreach ([1, 2, 3, 4, 5, 6, 7, 8, 9] as $k): ?><button type="button" data-key="<?= $k ?>"><?= $k ?></button><?php endforeach; ?>
      <button type="button" data-key="hapus" aria-label="Hapus" style="font-size: 14px">Hapus</button><button type="button" data-key="0">0</button><button type="submit" style="background: var(--merah); color: #fff; font-size: 14px">Cek</button>
    </div>
  </form>
<?php else: ?>
  <div class="isi" style="align-items: center">
    <div class="kamera" data-scanner="qr" style="margin-top: 0"><video playsinline muted></video><span class="garis-scan"></span></div>
    <p data-scan-status class="muted" style="font-size: 12.5px; text-align: center">Menyalakan kamera…</p>
    <?php if (isset($err['pin'])): ?><p class="pesan-salah" role="alert" style="text-align: center"><?= e($err['pin']) ?></p><?php endif; ?>
    <form method="post" action="/mitra/verifikasi" data-scan-form style="width: 100%; display: flex; flex-direction: column; gap: 10px"><?= csrf_field() ?>
      <label class="field"><span>Kamera tidak bisa dipakai? Tempel kode QR</span><span class="masukan"><input name="qr" placeholder="Isi kode QR pesanan" required aria-label="Kode QR"></span></label>
      <button class="btn">Cek kode</button>
    </form>
  </div>
<?php endif; ?>
