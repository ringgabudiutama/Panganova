<?php partial('kepala', ['judul' => 'Pasang di HP', 'kembali' => user() ? (user()['role'] === 'mitra' ? '/mitra/akun' : '/saya') : '/', 'putih' => true]); ?>
<div class="isi" style="background: #fff">
  <div style="display: flex; align-items: center; gap: 12px"><img src="/assets/img/icon-192.png" alt="" width="56" height="56" style="border-radius: 14px"><span style="display: flex; flex-direction: column"><b>PANGANOVA</b><span class="muted kecil">Buka langsung dari layar utama, seperti aplikasi.</span></span></div>
  <button type="button" class="btn" data-pasang hidden><?= icon('unduh', 18) ?>Pasang sekarang</button>
  <p class="kecil tebal" data-sudah-pasang hidden style="color: var(--hijau)">PANGANOVA sudah terpasang di perangkat ini.</p>
  <h2 style="font-size: 14px; margin-top: 6px">Android (Chrome)</h2>
  <ol class="daftar-titik"><li>Ketuk menu titik tiga di pojok kanan atas.</li><li>Pilih <b>Instal aplikasi</b> atau <b>Tambahkan ke layar utama</b>.</li></ol>
  <h2 style="font-size: 14px">iPhone (Safari)</h2>
  <ol class="daftar-titik"><li>Ketuk tombol <b>Bagikan</b> di bawah layar.</li><li>Pilih <b>Tambahkan ke Layar Utama</b>, lalu <b>Tambah</b>.</li></ol>
</div>
