<?php partial('kepala', ['judul' => 'Rekening pencairan', 'kembali' => '/mitra/dana', 'putih' => true]); ?>
<form method="post" action="/mitra/rekening" class="isi form" style="background: #fff" novalidate>
  <?= csrf_field() ?>
  <?php partial('field', ['name' => 'bank', 'label' => 'Nama bank / e-wallet', 'value' => old('bank', $s['bank_name'] ?? ''), 'ph' => 'Contoh: BRI', 'attr' => 'required maxlength="40" list="daftar-bank"']); ?>
  <datalist id="daftar-bank"><?php foreach (['BRI', 'BNI', 'BCA', 'Mandiri', 'BSI', 'BTN', 'CIMB Niaga', 'Bank Jatim', 'DANA', 'GoPay', 'OVO'] as $bk): ?><option value="<?= $bk ?>"><?php endforeach; ?></datalist>
  <?php partial('field', ['name' => 'rekening', 'label' => 'Nomor rekening', 'value' => old('rekening', $s['bank_account'] ?? ''), 'attr' => 'required inputmode="numeric" maxlength="30"']); ?>
  <?php partial('field', ['name' => 'pemilik', 'label' => 'Nama pemilik rekening', 'value' => old('pemilik', $s['bank_holder'] ?? ''), 'hint' => 'Harus sama dengan nama di buku tabungan.', 'attr' => 'required maxlength="120"']); ?>
  <button class="btn">Simpan rekening</button>
</form>
