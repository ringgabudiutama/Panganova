<?php $u = user(); $sapa = (int) date('G') < 11 ? 'pagi' : ((int) date('G') < 15 ? 'siang' : ((int) date('G') < 18 ? 'sore' : 'malam')); ?>
<header class="kepala putih" style="gap: 10px">
  <a href="/beranda" class="btn-ikon" aria-label="Kembali" data-kembali><?= icon('back', 22) ?></a>
  <?= nova_head(36) ?>
  <span style="flex: 1; display: flex; flex-direction: column"><b style="font-size: 15px">Nova AI</b><span class="kecil tebal" style="color: <?= $pakaiAI ? 'var(--hijau)' : '#B45309' ?>">● <?= $pakaiAI ? 'Online · bisa ditanya apa saja' : 'Mode hemat · khusus soal belanja' ?></span></span>
  <button type="button" class="tautan kecil" data-nova-baru style="padding: 8px">Obrolan baru</button>
</header>
<div class="obrolan" id="nova-log" aria-live="polite" style="padding-bottom: 150px">
  <div class="gelembung">Selamat <?= $sapa ?><?= $u ? ', ' . e(explode(' ', $u['name'])[0]) : '' ?>! Aku <b>Nova</b>. <?= $pakaiAI ? 'Tanya apa saja ke aku, dari menu hemat sesuai anggaran, ide masak, arti label tanggal, sampai pelajaran atau hal lain di luar belanja.' : 'Sebut anggaranmu, nanti aku susun menu hemat dari toko yang masih buka di sekitarmu. Aku juga bisa jelaskan arti label tanggal di kemasan.' ?></div>
</div>
<div class="nova-bawah" style="position: fixed; bottom: calc(var(--nav) + 0px); left: 50%; transform: translateX(-50%); width: 100%; max-width: 480px; background: #fff; border-top: 1px solid var(--garis); padding: 10px 12px; display: flex; flex-direction: column; gap: 8px; z-index: 20">
  <div class="chips" id="nova-chips" style="flex-wrap: nowrap; overflow-x: auto">
    <button type="button" data-tanya="Aku punya Rp25.000 buat 2 hari">Rp25.000 buat 2 hari</button>
    <button type="button" data-tanya="Beda kedaluwarsa dan baik digunakan sebelum?">Arti label tanggal</button>
    <button type="button" data-tanya="Ide masak dari keranjangku">Ide masak dari keranjang</button>
    <button type="button" data-tanya="Toko mana yang masih buka?">Toko yang buka</button>
  </div>
  <form id="nova-form" style="display: flex; gap: 8px" autocomplete="off">
    <label class="masukan" style="flex: 1; height: 46px; border-radius: 99px"><input name="pesan" id="nova-input" maxlength="1000" placeholder="Tanya apa saja ke Nova…" aria-label="Pesan untuk Nova" value="<?= e($tanya ?? '') ?>"></label>
    <button class="btn" style="width: 46px; height: 46px; padding: 0; border-radius: 50%" aria-label="Kirim"><?= icon('kirim', 20) ?></button>
  </form>
</div>
<form method="post" action="/keranjang/paket" id="nova-paket" hidden><?= csrf_field() ?><input type="hidden" name="paket"></form>
<script>window.NOVA_LOGIN = <?= $u ? 'true' : 'false' ?>; window.NOVA_AUTOKIRIM = <?= ($tanya ?? '') !== '' ? 'true' : 'false' ?>;</script>
