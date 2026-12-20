<div class="splash" style="position: relative; overflow: hidden">
  <div class="gelombang" aria-hidden="true"></div>
  <div class="splash-atas" style="position: relative; display: flex; align-items: center; justify-content: space-between; padding: 18px 20px 0">
    <span class="brand" style="color: var(--merah)"><img src="/assets/img/logo.png" alt="">PANGANOVA</span>
    <a href="/beranda" class="muted" style="font-size: 13px; font-weight: 600; padding: 8px">Lewati</a>
  </div>
  <div class="splash-isi">
    <div class="splash-maskot">
      <div class="gelembung-sapa pop" id="sapa" aria-live="polite" data-sapa>Halo!</div>
      <button type="button" class="nova-badan" data-colek aria-label="Colek Nova untuk sapaan lain"><?php require APP . '/views/partials/nova_badan.php'; ?></button>
    </div>
    <div class="splash-teks">
      <h1>Aku Nova, teman belanja hematmu</h1>
      <p>Aku bantu cari pangan yang masih layak dengan harga lebih ramah di toko dekatmu.</p>
      <div class="splash-tombol">
        <a href="/daftar" class="btn">Mulai belanja hemat</a>
        <a href="/daftar?peran=mitra" class="btn garis">Daftar sebagai mitra toko</a>
        <p style="text-align: center; font-size: 13px; color: var(--abu)">Sudah punya akun? <a href="/masuk" class="merah tebal">Masuk</a></p>
      </div>
      <div class="splash-sdg"><img src="/assets/img/sdg12.png" alt="SDG 12" width="44" height="44"><img src="/assets/img/sdg8.png" alt="SDG 8" width="44" height="44"><span>Mendukung SDGs 12 dan 8: kurangi sampah pangan, bantu toko kelontong tumbuh.</span></div>
    </div>
  </div>
</div>
