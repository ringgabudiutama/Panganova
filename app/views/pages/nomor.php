<?php partial('kepala', ['judul' => 'Ganti nomor WhatsApp', 'kembali' => '/pengaturan', 'putih' => true]); ?>
<form method="post" action="/akun/nomor" class="isi form" style="background: #fff" novalidate>
  <?= csrf_field() ?>
  <div class="kabar info"><?= icon('info', 18) ?><span>Nomor sekarang: <b><?= e(tampil_phone($u['phone'])) ?></b>. Kode verifikasi dikirim ke nomor baru. Setelah berhasil, kamu masuk dengan nomor baru.</span></div>
  <?php partial('field', ['name' => 'hp', 'label' => 'Nomor WhatsApp baru', 'type' => 'tel', 'value' => old('hp'), 'ph' => '0812 3456 7890', 'attr' => 'required inputmode="tel" autocomplete="tel"']); ?>
  <?php partial('field', ['name' => 'sandi', 'label' => 'Kata sandi (untuk konfirmasi)', 'type' => 'password', 'attr' => 'required autocomplete="current-password"']); ?>
  <button class="btn">Kirim kode verifikasi</button>
</form>
