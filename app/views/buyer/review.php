<?php $err = errors(); ?>
<?php partial('kepala', ['judul' => 'Beri ulasan', 'kembali' => '/pesanan/' . $o['code'], 'putih' => true]); ?>
<form method="post" action="/pesanan/<?= e($o['code']) ?>/ulasan" class="isi" style="background: #fff">
  <?= csrf_field() ?>
  <b style="font-size: 14px"><?= e(implode(', ', array_column($items, 'product_name'))) ?> · <?= e($o['store']) ?></b>
  <div class="bintang" style="display: flex; gap: 6px; flex-direction: row-reverse; justify-content: flex-end" data-bintang>
    <?php for ($i = 5; $i >= 1; $i--): ?>
      <input type="radio" name="rating" value="<?= $i ?>" id="r<?= $i ?>" class="sr"><label for="r<?= $i ?>" aria-label="<?= $i ?> bintang" style="cursor: pointer; color: #E4E4E7"><?= icon('star', 36, ' fill="currentColor" stroke="none"') ?></label>
    <?php endfor; ?>
  </div>
  <?php if (isset($err['rating'])): ?><span class="pesan-salah"><?= e($err['rating']) ?></span><?php endif; ?>
  <div class="chips" style="flex-wrap: wrap">
    <?php foreach (['Masih segar', 'Sesuai foto', 'Toko ramah', 'Ambil cepat'] as $t): ?>
      <label style="cursor: pointer"><input type="checkbox" name="tag[]" value="<?= e($t) ?>" class="sr"><span class="chip-tag" style="height: 34px; padding: 0 12px; border-radius: 99px; border: 1.5px solid #E4E4E7; font-size: 12.5px; font-weight: 700; display: inline-flex; align-items: center"><?= e($t) ?></span></label>
    <?php endforeach; ?>
  </div>
  <textarea class="masukan" name="komentar" maxlength="1000" placeholder="Ceritakan pengalamanmu (opsional)"><?= e(old('komentar')) ?></textarea>
  <button class="btn">Kirim ulasan</button>
</form>
<style>
.bintang input:checked ~ label, .bintang label:hover, .bintang label:hover ~ label { color: #F5A524 !important; }
.chips input:checked + .chip-tag { border-color: var(--merah) !important; background: var(--merah-pucat); color: var(--merah-tua); }
</style>
