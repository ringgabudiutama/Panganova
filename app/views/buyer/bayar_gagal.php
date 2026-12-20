<?php partial('kepala', ['judul' => 'Bayar dengan QRIS', 'kembali' => '/keranjang', 'putih' => true]); ?>
<?php if ($p['status'] === 'kedaluwarsa'): ?>
  <?php partial('kosong', ['nada' => 'merah', 'ikon' => 'jam', 'judul' => 'Waktu pembayaran habis', 'teks' => 'Kode QRIS berlaku ' . (int) config('qris_minutes', 15) . ' menit. Pesanan belum dibuat dan saldomu tidak terpotong. Produknya bisa kamu pesan lagi dari keranjang.',
    'aksi' => '<a href="/keranjang" class="btn">Kembali ke keranjang</a><p class="petunjuk" style="text-align:center">Kalau saldo terlanjur terpotong, dana kembali otomatis paling lambat 1×24 jam.</p>']); ?>
<?php else: ?>
  <?php partial('kosong', ['nada' => 'abu', 'ikon' => 'x', 'judul' => 'Pembayaran dibatalkan', 'teks' => 'Pembayaran ini sudah dibatalkan. Barangnya sudah dikembalikan ke keranjang.', 'aksi' => '<a href="/keranjang" class="btn">Buka keranjang</a>']); ?>
<?php endif; ?>
