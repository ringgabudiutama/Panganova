<?php
$n = 0; $total = 0; $normal = 0; $berat = 0;
foreach ($groups as $g) foreach ($g['items'] as $it) { $n += $it['qty']; $total += $it['qty'] * $it['price']; $normal += $it['qty'] * $it['normal_price']; $berat += $it['qty'] * $it['weight_grams']; }
$stokBerubah = !empty($_SESSION['stok_berubah']); unset($_SESSION['stok_berubah']);
$adaBawah = (bool) $groups;
$ubah = input('ubah') === '1';
?>
<?php partial('kepala', ['judul' => 'Keranjang' . ($n ? " ($n)" : ''), 'kembali' => '/beranda', 'putih' => true,
  'kanan' => $groups ? '<a href="' . ($ubah ? '/keranjang' : '/keranjang?ubah=1') . '" class="tautan" style="padding: 10px; color: ' . ($ubah ? 'var(--merah)' : '#3A3A3A') . '">' . ($ubah ? 'Selesai' : 'Ubah') . '</a>' : '']); ?>
<?php if ($changes || $stokBerubah): ?>
  <div style="padding: 12px 16px 0"><div class="kabar amber" role="alert"><?= icon('warn', 18) ?><span><b>Stok berubah saat kamu checkout.</b> <?= $changes ? implode(' ', $changes) : 'Silakan cek ulang keranjangmu.' ?> Total sudah diperbarui.</span></div></div>
<?php endif; ?>
<?php if (!$groups): ?>
  <?php partial('kosong', ['ikon' => 'cart', 'judul' => 'Keranjangmu masih kosong', 'teks' => 'Yuk cari pangan yang masih layak dengan harga lebih ramah di toko dekatmu.',
    'aksi' => '<a href="/cari?urut=tanggal&hampir=1" class="btn">Cari pangan hemat</a><a href="/nova" class="btn abu">Minta Nova pilihkan</a>']); ?>
<?php elseif ($ubah): ?>
  <form method="post" action="/keranjang/hapus" id="form-hapus">
    <?= csrf_field() ?>
    <p class="muted kecil" style="padding: 12px 16px 6px">Tandai barang lalu hapus.</p>
    <div class="menu">
    <?php foreach ($groups as $g) foreach ($g['items'] as $it): ?>
      <label class="baris-menu" style="cursor: pointer"><input type="checkbox" name="listing[]" value="<?= (int) $it['id'] ?>" style="width: 20px; height: 20px; accent-color: var(--merah)">
        <img src="<?= e(img_produk($it['image'])) ?>" alt="" width="52" height="52" style="object-fit: contain; border-radius: 8px; background: #FAFAFA">
        <span class="teks"><b><?= e($it['name']) ?></b><small><?= e($it['store']) ?> · <?= rupiah($it['price']) ?> × <?= (int) $it['qty'] ?></small></span></label>
    <?php endforeach; ?>
    </div>
    <div class="bawah-tetap"><span style="flex: 1" class="kecil tebal" data-terpilih>Pilih barang</span><button class="btn sedang" style="width: auto" data-butuh-cek>Hapus</button></div>
  </form>
<?php else: ?>
  <?php foreach ($groups as $sid => $g): ?>
  <section class="bagian">
    <div style="display: flex; justify-content: space-between; align-items: center"><b style="font-size: 14px"><a href="/toko/<?= (int) $sid ?>"><?= e($g['store']) ?></a></b><span class="muted kecil"><?= (int) $g['distance_m'] ?> m</span></div>
    <?php foreach ($g['items'] as $it): ?>
      <div style="display: flex; gap: 12px; align-items: center">
        <a href="/produk/<?= (int) $it['id'] ?>"><img src="<?= e(img_produk($it['image'])) ?>" alt="" width="64" height="64" style="object-fit: contain; border-radius: 8px; background: #FAFAFA"></a>
        <div style="flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 3px">
          <span style="font-size: 13.5px; font-weight: 600"><?= e($it['name']) ?></span>
          <span class="tag-ed">Kedaluwarsa <?= tgl($it['expiry_date'], false) ?></span>
          <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px">
            <span><span class="harga"><?= rupiah($it['price']) ?></span> <span class="coret"><?= rupiah($it['normal_price']) ?></span></span>
            <form method="post" action="/keranjang/ubah" class="qty" data-qty-form>
              <?= csrf_field() ?><input type="hidden" name="listing" value="<?= (int) $it['id'] ?>">
              <button name="qty" value="<?= $it['qty'] - 1 ?>" aria-label="Kurangi"><?= $it['qty'] > 1 ? icon('minus', 16) : icon('trash', 15) ?></button>
              <span><?= (int) $it['qty'] ?></span>
              <button name="qty" value="<?= $it['qty'] + 1 ?>" aria-label="Tambah" <?= $it['qty'] >= $it['stok'] ? 'disabled style="opacity:.35"' : '' ?>><?= icon('plus', 16) ?></button>
            </form>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
    <div style="display: flex; align-items: center; justify-content: space-between; background: var(--latar); border-radius: 10px; padding: 8px 10px; font-size: 12.5px">
      <span style="display: flex; align-items: center; gap: 6px"><?= icon('jam', 16) ?>Ambil hari ini, <b><?= $g['slot'] ? e(str_replace(['-', ':'], ['–', '.'], $g['slot'])) : 'toko tutup' ?></b></span>
      <?php if ($g['slots']): ?><button type="button" class="tautan kecil" data-buka="jam-<?= (int) $sid ?>">Ganti</button><?php endif; ?>
    </div>
    <dialog class="lembar" id="jam-<?= (int) $sid ?>">
      <span class="gagang"></span>
      <form method="post" action="/keranjang/jam" class="form">
        <?= csrf_field() ?><input type="hidden" name="toko" value="<?= (int) $sid ?>">
        <b style="font-size: 16px">Pilih jam ambil</b>
        <span class="muted kecil"><?= e($g['store']) ?> buka sampai jam tutup hari ini.</span>
        <div class="slot"><?php foreach ($g['slots'] as $s): ?><label><input type="radio" name="slot" value="<?= e($s) ?>" <?= $s === $g['slot'] ? 'checked' : '' ?>><?= e(str_replace(['-', ':'], ['–', '.'], $s)) ?></label><?php endforeach; ?></div>
        <button class="btn">Simpan jam ambil</button>
        <button type="button" class="btn abu" data-tutup>Batal</button>
      </form>
    </dialog>
  </section>
  <?php endforeach; ?>
  <form method="post" action="/checkout" id="form-checkout">
    <?= csrf_field() ?>
    <section class="bagian metode">
      <h2>Metode pembayaran</h2>
      <label><input type="radio" name="metode" value="qris" <?= $metode !== 'toko' ? 'checked' : '' ?>><span style="flex: 1; display: flex; flex-direction: column; gap: 2px"><b style="font-size: 13.5px">QRIS</b><span class="muted" style="font-size: 11.5px">Bayar dari aplikasi bank atau dompet digital apa pun</span></span></label>
      <label><input type="radio" name="metode" value="toko" <?= $metode === 'toko' ? 'checked' : '' ?>><span style="flex: 1; display: flex; flex-direction: column; gap: 2px"><b style="font-size: 13.5px">Bayar di toko</b><span class="muted" style="font-size: 11.5px">Tunai saat mengambil pesanan</span></span></label>
    </section>
    <section class="bagian" style="font-size: 13px; gap: 8px">
      <div style="display: flex; justify-content: space-between"><span class="muted">Harga normal</span><span><?= rupiah($normal) ?></span></div>
      <div style="display: flex; justify-content: space-between"><span class="muted">Potongan</span><span class="merah">−<?= rupiah($normal - $total) ?></span></div>
      <div style="display: flex; justify-content: space-between"><span class="muted">Pangan terselamatkan</span><span>±<?= angka($berat / 1000, 1) ?> kg</span></div>
    </section>
    <div class="bawah-tetap">
      <span style="flex: 1; display: flex; flex-direction: column"><span class="muted" style="font-size: 11.5px">Total bayar</span><b class="merah" style="font-size: 18px"><?= rupiah($total) ?></b></span>
      <button class="btn sedang" style="width: auto" data-label-qris="Bayar dengan QRIS" data-label-toko="Buat pesanan"><?= $metode === 'toko' ? 'Buat pesanan' : 'Bayar dengan QRIS' ?></button>
    </div>
  </form>
<?php endif; ?>
