<?php partial('kepala', ['judul' => 'Ganti kata sandi', 'kembali' => '/pengaturan', 'putih' => true]); ?>
<form method="post" action="/akun/sandi" class="isi form" style="background: #fff" novalidate>
  <?= csrf_field() ?>
  <?php partial('field', ['name' => 'lama', 'label' => 'Kata sandi saat ini', 'type' => 'password', 'attr' => 'required autocomplete="current-password"']); ?>
  <?php partial('field', ['name' => 'baru', 'label' => 'Kata sandi baru', 'type' => 'password', 'hint' => 'Minimal 8 karakter, campuran huruf dan angka.', 'attr' => 'required autocomplete="new-password" data-kekuatan']); ?>
  <div class="kekuatan" data-kekuatan-bar aria-live="polite"><span></span><small></small></div>
  <?php partial('field', ['name' => 'ulang', 'label' => 'Ulangi kata sandi baru', 'type' => 'password', 'attr' => 'required autocomplete="new-password"']); ?>
  <label class="cek"><input type="checkbox" name="keluar_semua" value="1" checked><span>Keluarkan akun ini dari semua perangkat lain</span></label>
  <button class="btn">Simpan kata sandi baru</button>
  <a href="/lupa-sandi" class="tautan kecil" style="align-self: center">Lupa kata sandi saat ini?</a>
</form>
