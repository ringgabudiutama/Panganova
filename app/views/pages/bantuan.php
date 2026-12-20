<?php partial('kepala', ['judul' => 'Bantuan', 'kembali' => user() ? (user()['role'] === 'mitra' ? '/mitra/akun' : '/saya') : '/', 'putih' => true]); ?>
<div class="isi" style="gap: 8px">
  <?php foreach ([
    ['Apakah produknya aman dikonsumsi?', 'Semua produk dijual sebelum tanggal kedaluwarsa atau "baik digunakan sebelum". Produk yang lewat tanggal otomatis turun dari etalase dan tidak bisa dipesan.'],
    ['Bagaimana cara mengambil pesanan?', 'Datang ke toko pada jam ambil yang kamu pilih, lalu tunjukkan kode QR atau sebutkan PIN 4 angka di halaman pesanan ke kasir.'],
    ['Saya terlambat mengambil pesanan.', 'Toko menunggu sampai 15 menit setelah jam ambil berakhir. Setelah itu pesanan dibatalkan otomatis dan dana dikembalikan paling lambat 1×24 jam.'],
    ['Pembayaran QRIS saya gagal.', 'Kalau waktu habis, pesanan tidak dibuat dan saldomu tidak terpotong. Bila saldo terlanjur terpotong, dana kembali otomatis paling lambat 1×24 jam.'],
    ['Bagaimana toko mendaftar jadi mitra?', 'Pilih "Daftar", lalu pilih peran Mitra toko. Setelah verifikasi WhatsApp, kamu bisa langsung mencatat stok di Smart Inventory.'],
    ['Kapan dana toko bisa dicairkan?', 'Saldo dari penjualan QRIS (sudah dipotong komisi) bisa dicairkan kapan saja mulai Rp10.000 ke rekening yang terdaftar. Biasanya masuk dalam 1 hari kerja.'],
  ] as [$t, $j]): ?>
    <details style="background: #fff; border-radius: 12px; padding: 14px 16px"><summary style="font-weight: 700; font-size: 13.5px; cursor: pointer"><?= e($t) ?></summary><p style="font-size: 13px; line-height: 1.6; color: #3A3A3A; margin-top: 8px"><?= e($j) ?></p></details>
  <?php endforeach; ?>
  <a href="/nova" class="kartu-nova" style="flex-direction: row; align-items: center; margin-top: 8px"><?= nova_head(30) ?><span style="flex: 1; font-size: 12.5px">Masih bingung? Tanya Nova AI.</span><span class="btn kecil">Tanya</span></a>
  <a href="mailto:halo@panganova.id" class="btn abu"><?= icon('chat', 18) ?>Hubungi tim PANGANOVA</a>
</div>
