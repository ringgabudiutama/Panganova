<?php partial('kosong', ['nada' => $nada ?? 'hijau', 'ikon' => $ikon ?? 'check', 'judul' => $judul, 'teks' => $teks]); ?>
<div class="aksi-kosong" style="padding-top: 20px">
  <a href="<?= e($tombol[1]) ?>" class="btn"><?= e($tombol[0]) ?></a>
  <?php if (!empty($tombol2)): ?><a href="<?= e($tombol2[1]) ?>" class="btn abu"><?= e($tombol2[0]) ?></a><?php endif; ?>
</div>
<style>.kosong { padding-top: 22vh; }</style>
