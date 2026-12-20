<?php $err = errors(); $mitra = $u['role'] === 'mitra'; ?>
<?php partial('kepala', ['judul' => 'Privasi & data', 'kembali' => '/pengaturan', 'putih' => true]); ?>
<section class="bagian" style="margin-top: 0">
  <h2>Data yang kami simpan</h2>
  <ul class="daftar-titik"><li>Nama, nomor WhatsApp, email, foto profil<?= $mitra ? ', data toko dan rekening' : ', area ambil' ?>.</li><li>Riwayat pesanan, ulasan, toko favorit, dan chat dengan toko.</li><li>Riwayat masuk (waktu, jenis perangkat, alamat IP) untuk keamanan akun.</li></ul>
  <a href="/syarat#privasi" class="tautan kecil">Baca kebijakan privasi lengkap</a>
</section>
<section class="bagian">
  <h2>Unduh data saya</h2>
  <span class="muted kecil">Salinan data akunmu dalam satu file (format JSON).</span>
  <a href="/akun/privasi/unduh" class="btn garis"><?= icon('unduh', 18) ?>Unduh data saya</a>
</section>
<section class="bagian" style="border: 1.5px solid #F7B4B9">
  <h2 class="merah">Hapus akun</h2>
  <?php if ($mitra): ?>
    <p class="muted kecil" style="line-height: 1.6">Akun mitra dihapus lewat tim PANGANOVA supaya saldo, pencairan, dan laporan toko diselesaikan dulu. Kalau hanya ingin berhenti sementara, pakai <a href="/mitra/operasional" class="tebal merah">Tutup sementara</a>.</p>
    <a href="/bantuan" class="btn abu">Hubungi bantuan</a>
  <?php else: ?>
    <p class="muted kecil" style="line-height: 1.6">Nama, nomor, email, foto, keranjang, favorit, dan notifikasimu dihapus permanen. Riwayat transaksi disimpan tanpa identitas untuk laporan toko. Tindakan ini tidak bisa dibatalkan.</p>
    <?php if ($aktif): ?><div class="kabar amber"><?= icon('warn', 18) ?><span>Masih ada <?= $aktif ?> pesanan berjalan. Selesaikan dulu sebelum menghapus akun.</span></div><?php endif; ?>
    <form method="post" action="/akun/hapus" class="form" novalidate>
      <?= csrf_field() ?>
      <?php partial('field', ['name' => 'sandi', 'label' => 'Kata sandi', 'type' => 'password', 'attr' => 'required autocomplete="current-password"']); ?>
      <?php partial('field', ['name' => 'konfirmasi', 'label' => 'Ketik HAPUS untuk konfirmasi', 'ph' => 'HAPUS', 'attr' => 'required autocomplete="off"']); ?>
      <button class="btn" <?= $aktif ? 'disabled' : '' ?> data-yakin="Yakin hapus akun? Ini tidak bisa dibatalkan.">Hapus akun saya</button>
    </form>
  <?php endif; ?>
</section>
