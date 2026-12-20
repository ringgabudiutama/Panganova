<?php $err = errors()['kode'] ?? null; $dev = $_SESSION['otp_dev'] ?? null; ?>
<?php partial('kepala', ['judul' => $title ?? 'Verifikasi nomor', 'kembali' => $kembali ?? '/masuk', 'putih' => true]); ?>
<form method="post" action="<?= e($tujuan) ?>" class="form" style="padding: 26px 20px" data-otp-form>
  <?= csrf_field() ?>
  <span style="align-self: center; width: 76px; height: 76px; border-radius: 22px; background: var(--merah-pucat); display: flex; align-items: center; justify-content: center"><?= nova_head(54) ?></span>
  <div style="text-align: center; display: flex; flex-direction: column; gap: 6px">
    <h1 style="font-size: 20px; font-weight: 800">Masukkan kode verifikasi</h1>
    <p style="font-size: 13px; line-height: 1.6; color: #4A4A4A">Kode 6 angka sudah dikirim lewat WhatsApp ke <b><?= e(tampil_phone($u['phone'])) ?></b>.</p>
  </div>
  <div class="otp<?= $err ? ' salah' : '' ?>" data-otp>
    <?php for ($i = 0; $i < 6; $i++): ?><input inputmode="numeric" maxlength="1" pattern="\d" aria-label="Angka ke-<?= $i + 1 ?>" autocomplete="<?= $i ? 'off' : 'one-time-code' ?>"><?php endfor; ?>
    <input type="hidden" name="kode" value="">
  </div>
  <?php if ($err): ?><div class="kabar err" role="alert"><?= icon('warn', 18) ?><span><?= e($err) ?></span></div><?php endif; ?>
  <?php if ($dev): ?><div class="kabar info"><?= icon('info', 18) ?><span>Mode pengembangan: kodenya <b><?= e($dev) ?></b>. Di versi rilis, kode dikirim lewat WhatsApp.</span></div><?php endif; ?>
  <button class="btn">Verifikasi</button>
</form>
<form method="post" action="<?= e($kirim) ?>" style="text-align: center">
  <?= csrf_field() ?>
  <?php $tunggu = max(0, 45 - (time() - ($_SESSION['otp_sent_at'] ?? 0))); ?>
  <button class="tautan" data-hitung-tombol="<?= $tunggu ?>" <?= $tunggu ? 'disabled' : '' ?>>Kirim ulang kode<?= $tunggu ? ' (' . $tunggu . ')' : '' ?></button>
</form>
