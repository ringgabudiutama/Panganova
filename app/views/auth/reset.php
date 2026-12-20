<?php $err = errors(); $dev = $_SESSION['otp_dev'] ?? null; ?>
<?php partial('kepala', ['judul' => 'Buat kata sandi baru', 'kembali' => '/lupa-sandi', 'putih' => true]); ?>
<form method="post" action="/reset-sandi" class="form" style="padding: 22px 20px" data-otp-form>
  <?= csrf_field() ?>
  <p style="font-size: 13.5px; color: #3A3A3A">Kode dikirim ke WhatsApp <b><?= e(tampil_phone($u['phone'])) ?></b>.</p>
  <div class="otp<?= isset($err['kode']) ? ' salah' : '' ?>" data-otp>
    <?php for ($i = 0; $i < 6; $i++): ?><input inputmode="numeric" maxlength="1" aria-label="Angka ke-<?= $i + 1 ?>"><?php endfor; ?>
    <input type="hidden" name="kode" value="">
  </div>
  <?php if (isset($err['kode'])): ?><div class="kabar err"><?= icon('warn', 18) ?><span><?= e($err['kode']) ?></span></div><?php endif; ?>
  <?php if ($dev): ?><div class="kabar info"><?= icon('info', 18) ?><span>Mode pengembangan: kodenya <b><?= e($dev) ?></b>.</span></div><?php endif; ?>
  <?php partial('field', ['name' => 'sandi', 'label' => 'Kata sandi baru', 'type' => 'password', 'hint' => 'Minimal 8 karakter, campur huruf dan angka.', 'attr' => 'autocomplete="new-password" required']); ?>
  <?php partial('field', ['name' => 'sandi2', 'label' => 'Ulangi kata sandi baru', 'type' => 'password', 'attr' => 'autocomplete="new-password" required']); ?>
  <button class="btn">Simpan kata sandi</button>
</form>
