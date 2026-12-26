# PANGANOVA — Smart Inventory & Surplus Marketplace

Aplikasi web (bisa dipasang di HP seperti aplikasi) untuk mengurangi food waste di toko ritel pangan.
Dibuat dengan **PHP native (tanpa framework), HTML, CSS, JavaScript, dan PostgreSQL**.

## Yang dibutuhkan
- PHP 8.1 atau lebih baru, dengan ekstensi `pdo_pgsql` dan `mbstring` (opsional `curl` untuk Nova AI pakai Claude)
- PostgreSQL 13 atau lebih baru

> Di Windows: pakai Laragon/XAMPP, lalu aktifkan `extension=pdo_pgsql` dan `extension=pgsql` di `php.ini`.

## Cara menjalankan
1. **Buat database**
   ```bash
   createdb -U postgres panganova
   psql -U postgres -d panganova -f database/schema.sql
   psql -U postgres -d panganova -f database/seed.sql
   ```
   (Atau lewat pgAdmin: buat database `panganova`, buka Query Tool, jalankan isi `schema.sql` lalu `seed.sql`.)
2. **Atur koneksi**: salin `config/config.example.php` menjadi `config/config.php`, lalu isi `host`, `port`, `user`, `password` PostgreSQL kamu.
3. **Jalankan server**
   ```bash
   php -S localhost:8000 -t public public/index.php
   ```
   Buka http://localhost:8000. Kalau pakai Laragon/XAMPP/Apache, arahkan document root ke folder `public/` (file `.htaccess` sudah disiapkan).

## Akun dummy (data fiktif untuk mencoba alur)
| Peran | Nomor HP | Kata sandi | Catatan |
|---|---|---|---|
| Pembeli | 081234567890 | nova12345 | Ringga: pesanan di semua status (PIN 4821 siap diambil), keranjang terisi |
| Pembeli | 081234500001–0004 | nova12345 | Sinta, Bayu, Dewi, Andi |
| Mitra | 081200000001 | mitra12345 | Toko Berkah: pesanan Sinta (PIN 3307, tunai) & Bayu (PIN 5512) |
| Mitra | 081200000002 | mitra12345 | Kios Bu Sri: pesanan Ringga (PIN 7310) & Dewi (PIN 9024) |

Isi data: 2 toko, 7 produk berfoto, stok dengan berbagai tanggal kedaluwarsa (termasuk yang sudah lewat), ±240 pesanan 60 hari terakhir, ±100 ulasan, chat, notifikasi, pencairan dana, dan riwayat masuk. Tanggal dan jam ambil dihitung dari saat database diisi.

## Fitur
**Pembeli:** sambutan Nova, daftar + verifikasi OTP, masuk (terkunci 15 menit setelah 5x salah), lupa sandi, beranda, kategori, pencarian + urutan, detail produk, toko, favorit, keranjang per toko + jam ambil, bayar QRIS (15 menit) atau bayar di toko, kode ambil QR + PIN, riwayat pesanan, ulasan, beli lagi, chat toko, Nova AI (paket hemat sesuai anggaran, arti label tanggal, ide resep), notifikasi, pengaturan, profil.

**Mitra toko:** dasbor + ringkasan risiko dari Nova, Smart Inventory (scan barcode pakai kamera / ketik manual, batch + tanggal kedaluwarsa, filter), prediksi laku + saran potongan harga, tayang/turunkan dari etalase, kalender kedaluwarsa, catat produk ditarik, pesanan masuk, verifikasi PIN/QR (terkunci 5 menit setelah 3x salah), serah pesanan, laporan + **unduh PDF**, pencairan dana, rekening, profil toko, chat pembeli.

**Pengaturan akun (semua peran):** foto profil (upload, dipotong persegi otomatis, bisa dihapus), ubah nama/email/area ambil, ganti kata sandi (cek sandi lama + indikator kekuatan + opsi keluarkan semua perangkat), ganti nomor WhatsApp (verifikasi kode ke nomor baru), riwayat masuk & perangkat (berhasil/gagal, perangkat, IP) + "keluarkan semua perangkat lain", notifikasi masuk dari perangkat baru, 4 pengaturan notifikasi, unduh data saya (JSON), hapus akun pembeli (data pribadi dihapus, riwayat transaksi toko tetap utuh tanpa identitas).

**Preferensi belanja (pembeli):** batas jarak toko, urutan pencarian bawaan, kategori favorit (muncul paling atas di beranda), tampil/sembunyikan penjelasan label tanggal.

**Foto produk (mitra):** unggah foto saat menambah produk baru, atau ganti foto di halaman produk (foto ditampilkan utuh dengan latar putih).

**Pengaturan toko (mitra):** logo toko, deskripsi, nomor telepon toko, jam buka, hari libur rutin, tutup sementara (produk disembunyikan + pesan untuk pembeli), tayang otomatis H-3 sesuai saran Nova, pengingat kedaluwarsa 3/5/7/14 hari.

> Database lama otomatis diperbarui (kolom/tabel baru ditambahkan) saat aplikasi pertama kali dibuka, tanpa menghapus data.

**Otomatis (berjalan saat ada yang membuka aplikasi, maks. 1x per menit):** produk lewat tanggal turun dari etalase, QRIS yang lewat 15 menit dibatalkan dan stok kembali, pesanan tidak diambil 15 menit setelah jam ambil dibatalkan.

## Yang masih simulasi
- **Pembayaran QRIS**: kode QR dan batas waktu asli, tapi status lunas lewat tombol "Saya sudah bayar". Untuk sungguhan, sambungkan ke payment gateway (Midtrans/Xendit) dan ubah `order_pay_confirm` jadi webhook.
- **OTP WhatsApp**: saat `debug = true`, kode ditampilkan di layar. Untuk sungguhan, kirim lewat WhatsApp Business API di fungsi `otp_send` (`app/controllers/auth.php`).
- **Nova AI**: tanpa kunci AI, Nova memakai aturan bawaan (khusus soal belanja). Buat `config/ai-lokal.txt` (baris 1: `gemini`/`claude`/`openai`, baris 2: API key, baris 3 opsional: model, baris 4 opsional: base URL) supaya Nova bisa ditanya apa saja, ingat percakapan, dan menampilkan kartu produk dari jawabannya. Jangan taruh API key di dalam zip atau repositori publik.
- **Jarak toko**: angka contoh di tabel `stores.distance_m`, belum dari GPS.

Sebelum dipakai sungguhan, ubah `debug` menjadi `false`.

## Struktur folder
```
app/            controllers, lib (Prediksi, Nova, Pdf, Housekeeping), views
config/         config.example.php
database/       schema.sql, seed.sql
public/         index.php (pintu masuk), assets, manifest, service worker
```
