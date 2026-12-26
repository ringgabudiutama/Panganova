# Panganova

![Panganova](docs/gambar/sampul.jpg)

Aplikasi belanja pangan surplus dengan asisten AI bernama Nova, supaya makanan yang masih layak tidak terbuang.

**[Buka websitenya](https://panganovaa.vercel.app)**

| | |
| --- | --- |
| **Peran** | Product Lead, Full-stack, dan UI/UX |
| **Tim** | Novantara, gabungan Universitas Diponegoro dan Politeknik Negeri Malang |
| **Teknologi** | PHP native, PostgreSQL, JavaScript |
| **Desain** | 153 layar prototipe di Figma |

## Yang bisa dilakukan

- **Pembeli** meminta Nova menyusun paket hemat sesuai anggaran, memesan, lalu mengambil barang dengan kode.
- **Toko** memindai barcode, melihat stok yang hampir kedaluwarsa, dan mengatur potongan harga dari perkiraan laku.
- Laporan penjualan bisa diunduh sebagai PDF.
- Bisa dipasang di HP seperti aplikasi biasa.

<p>
  <img src="docs/gambar/layar-1.jpg" width="24%" alt="Beranda pembeli">
  <img src="docs/gambar/layar-2.jpg" width="24%" alt="Halaman produk">
  <img src="docs/gambar/layar-3.jpg" width="24%" alt="Prediksi dan saran harga">
  <img src="docs/gambar/layar-4.jpg" width="24%" alt="Laporan toko">
</p>

## Menjalankan di laptop

Butuh PHP 8.1 ke atas dan PostgreSQL 13 ke atas.

```bash
createdb -U postgres panganova
psql -U postgres -d panganova -f database/schema.sql
psql -U postgres -d panganova -f database/seed.sql
php -S localhost:8000 -t public public/index.php
```

Atur sandi database dulu di `config/config.php`. Pembayaran QRIS dan kode WhatsApp masih simulasi. Fitur lengkap dan akun contoh ada di [docs/PANDUAN.md](docs/PANDUAN.md).

## Perjalanan produk

[SELAGI](https://github.com/ringgabudiutama/selagi-pangan-surplus) (rencana bisnis), lalu Panganova (tampilan dan sistem baru), lalu [Irit.in](https://github.com/ringgabudiutama/irit-in-pangan-surplus).

## Pembuat

Ringga Budi Utama, mahasiswa D-IV Teknik Informatika Politeknik Negeri Malang.
[Portofolio](https://ringgabudiutama.vercel.app) | [LinkedIn](https://www.linkedin.com/in/ringgabudiutama) | [Email](mailto:ringgabudiutama819@gmail.com)
