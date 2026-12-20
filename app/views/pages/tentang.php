<?php partial('kepala', ['judul' => 'Tentang PANGANOVA', 'kembali' => user() ? (user()['role'] === 'mitra' ? '/mitra/akun' : '/saya') : '/']); ?>
<section style="background: #fff; padding: 24px 20px; display: flex; flex-direction: column; align-items: center; gap: 10px; text-align: center">
  <img src="/assets/img/logo.png" alt="Logo PANGANOVA" width="96" height="96">
  <b style="font-size: 22px; font-weight: 800; color: var(--merah-tua); letter-spacing: .02em">PANGANOVA</b>
  <span class="muted" style="font-size: 13px">Selamatkan pangan, hemat bersama</span>
</section>
<section class="bagian">
  <h2>Apa itu PANGANOVA?</h2>
  <p style="font-size: 13.5px; line-height: 1.65; color: #3A3A3A">PANGANOVA membantu toko kelontong dan ritel kecil mencatat tanggal kedaluwarsa lewat <b>Smart Inventory</b>, lalu menjual produk yang mendekati tanggal itu dengan harga lebih ramah lewat <b>Surplus Marketplace</b>. Pembeli hemat, toko tetap dapat pemasukan, dan pangan yang masih layak tidak berakhir di tempat sampah.</p>
</section>
<section class="bagian">
  <h2>Mendukung Tujuan Pembangunan Berkelanjutan (SDGs)</h2>
  <div style="display: flex; gap: 12px; align-items: flex-start">
    <img src="/assets/img/sdg12.png" alt="SDG 12: Konsumsi dan Produksi yang Bertanggung Jawab" width="72" height="72" style="border-radius: 6px; flex: none">
    <div style="display: flex; flex-direction: column; gap: 4px"><b style="font-size: 14px">SDG 12 · Konsumsi dan Produksi yang Bertanggung Jawab</b><span class="muted" style="font-size: 12.5px; line-height: 1.55">Target 12.3: mengurangi separuh sampah pangan di tingkat ritel dan konsumen. Smart Inventory dan Surplus Marketplace menekan produk yang terbuang di toko.</span></div>
  </div>
  <div style="display: flex; gap: 12px; align-items: flex-start">
    <img src="/assets/img/sdg8.png" alt="SDG 8: Pekerjaan Layak dan Pertumbuhan Ekonomi" width="72" height="72" style="border-radius: 6px; flex: none">
    <div style="display: flex; flex-direction: column; gap: 4px"><b style="font-size: 14px">SDG 8 · Pekerjaan Layak dan Pertumbuhan Ekonomi</b><span class="muted" style="font-size: 12.5px; line-height: 1.55">Mendorong digitalisasi usaha kecil dan membuka pendapatan tambahan dari penjualan produk surplus.</span></div>
  </div>
  <span class="muted" style="font-size: 11px">Ikon SDGs: Perserikatan Bangsa-Bangsa (un.org/sustainabledevelopment).</span>
</section>
<section class="bagian">
  <h2>Cara kerjanya</h2>
  <ul class="daftar-titik">
    <li>Toko memindai barcode dan mencatat tanggal kedaluwarsa setiap stok.</li>
    <li>Nova menghitung perkiraan laku dan menyarankan potongan harga yang paling pas.</li>
    <li>Pembeli memesan, membayar lewat QRIS atau di toko, lalu mengambil dengan kode QR atau PIN.</li>
    <li>Produk yang lewat tanggal otomatis turun dari etalase dan dicatat di laporan toko.</li>
  </ul>
</section>
<p class="muted" style="font-size: 11.5px; text-align: center; padding: 16px">PANGANOVA versi <?= e((string) config('version', '1.0')) ?> · Dikembangkan oleh tim mahasiswa</p>
