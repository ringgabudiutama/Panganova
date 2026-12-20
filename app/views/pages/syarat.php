<?php partial('kepala', ['judul' => 'Syarat & kebijakan', 'kembali' => user() ? (user()['role'] === 'mitra' ? '/mitra/akun' : '/saya') : '/daftar', 'putih' => true]); ?>
<article class="isi" style="background: #fff; font-size: 13.5px; line-height: 1.65; color: #3A3A3A; gap: 10px">
  <h2 style="font-size: 16px; color: var(--tinta)">Syarat penggunaan</h2>
  <ol style="padding-left: 18px; display: flex; flex-direction: column; gap: 6px">
    <li>PANGANOVA mempertemukan toko mitra yang menjual produk pangan mendekati tanggal kedaluwarsa dengan pembeli di sekitarnya.</li>
    <li>Produk hanya boleh dijual <b>sebelum</b> tanggal kedaluwarsa atau "baik digunakan sebelum" yang tertera di kemasan. Sistem otomatis menurunkan produk yang lewat tanggal.</li>
    <li>Toko mitra bertanggung jawab atas kebenaran tanggal, kondisi kemasan, dan penyimpanan produk.</li>
    <li>Pembeli wajib mengambil pesanan pada jam ambil yang dipilih. Pesanan yang tidak diambil 15 menit setelah jam ambil berakhir dibatalkan otomatis dan dana dikembalikan.</li>
    <li>Pembayaran QRIS yang tidak diselesaikan dalam <?= (int) config('qris_minutes', 15) ?> menit dibatalkan otomatis dan stok dikembalikan.</li>
    <li>PANGANOVA memotong komisi <?= (int) config('commission_pct', 12) ?>% dari setiap penjualan toko mitra.</li>
  </ol>
  <h2 id="privasi" style="font-size: 16px; color: var(--tinta); scroll-margin-top: 70px">Kebijakan privasi</h2>
  <ul style="padding-left: 18px; display: flex; flex-direction: column; gap: 6px">
    <li>Data yang kami simpan: nama, nomor WhatsApp, email (bila diisi), area ambil, riwayat pesanan, dan pesan chat dengan toko.</li>
    <li>Nomor WhatsApp dipakai untuk kode verifikasi dan kabar pesanan. Kata sandi disimpan dalam bentuk terenkripsi (hash) dan tidak bisa dilihat siapa pun.</li>
    <li>Toko hanya melihat nama depan dan isi pesanan pembeli yang memesan di tokonya.</li>
    <li>Pertanyaan ke Nova AI dapat diproses oleh penyedia model AI untuk menyusun jawaban, tanpa menyertakan nomor telepon atau kata sandi.</li>
    <li>Kamu bisa meminta penghapusan akun lewat menu Bantuan.</li>
  </ul>
</article>
