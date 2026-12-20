<?php partial('kepala', ['judul' => 'Lupa kata sandi', 'kembali' => '/masuk', 'putih' => true]); ?>
<form method="post" action="/lupa-sandi" class="form" style="padding: 22px 20px">
  <?= csrf_field() ?>
  <p style="font-size: 13.5px; line-height: 1.6; color: #3A3A3A">Masukkan nomor WhatsApp yang terdaftar. Kami kirim kode untuk membuat kata sandi baru.</p>
  <?php partial('field', ['name' => 'hp', 'label' => 'Nomor WhatsApp', 'type' => 'tel', 'value' => old('hp'), 'ph' => '0812 3456 7890', 'attr' => 'inputmode="tel" required']); ?>
  <button class="btn">Kirim kode</button>
</form>
