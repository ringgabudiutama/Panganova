<?php $kelas = 'gelap'; ?>
  <header class="kepala" style="background: transparent; color: #fff; border: 0">
    <a href="/mitra/stok" class="btn-ikon" style="color: #fff" aria-label="Kembali"><?= icon('back', 22) ?></a>
    <div class="judul"><b style="color: #fff">Scan barcode</b><span style="color: #D4D4D8">Arahkan kamera ke barcode kemasan</span></div>
  </header>
  <div class="kamera" data-scanner="barcode">
    <video playsinline muted></video>
    <span class="garis-scan"></span>
  </div>
  <p data-scan-status style="text-align: center; font-size: 12.5px; color: #D4D4D8; padding: 14px 24px">Menyalakan kamera…</p>
  <form action="/mitra/stok/tambah" method="get" class="isi" style="gap: 10px" data-scan-form>
    <label class="field"><span style="color: #fff">Atau ketik nomor barcode</span>
      <span class="masukan"><input name="barcode" inputmode="numeric" pattern="[0-9]{6,14}" placeholder="Contoh: 8996001600146" required aria-label="Nomor barcode"></span></label>
    <button class="btn">Lanjut</button>
    <a href="/mitra/stok/tambah" class="btn" style="background: rgba(255,255,255,.12); color: #fff">Produk tanpa barcode</a>
  </form>
