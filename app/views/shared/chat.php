<header class="kepala putih" style="gap: 10px">
  <a href="<?= e($kembali) ?>" class="btn-ikon" aria-label="Kembali" data-kembali><?= icon('back', 22) ?></a>
  <?= $foto ?? '' ?>
  <span style="flex: 1; display: flex; flex-direction: column"><b style="font-size: 15px"><?= e($judul) ?></b><span class="muted kecil"><?= e($sub) ?></span></span>
</header>
<div class="obrolan" id="obrolan">
  <?php if (!$msgs): ?>
    <p class="muted kecil" style="text-align: center; padding: 30px 20px"><?= $aku === 'pembeli' ? 'Belum ada percakapan. Tanyakan stok, jam ambil, atau kondisi produk ke toko.' : 'Belum ada pesan dari pembeli ini.' ?></p>
  <?php endif; ?>
  <?php $tgl = null; foreach ($msgs as $m): $d = substr($m['created_at'], 0, 10); if ($d !== $tgl): $tgl = $d; ?>
    <span class="muted" style="align-self: center; font-size: 11px; background: #EDEDED; padding: 3px 10px; border-radius: 99px"><?= $d === date('Y-m-d') ? 'Hari ini' : tgl($d) ?></span>
  <?php endif; ?>
    <div class="gelembung<?= $m['sender'] === $aku ? ' aku' : '' ?>"><?= nl2br(e($m['body'])) ?><time><?= date('H.i', strtotime($m['created_at'])) ?></time></div>
  <?php endforeach; ?>
</div>
<form method="post" action="<?= e($aksi) ?>" class="bawah-tetap" autocomplete="off">
  <?= csrf_field() ?>
  <label class="masukan" style="flex: 1; height: 46px; border-radius: 99px"><input name="pesan" maxlength="1000" required placeholder="Tulis pesan…" aria-label="Pesan"></label>
  <button class="btn" style="width: 46px; height: 46px; padding: 0; border-radius: 50%" aria-label="Kirim"><?= icon('kirim', 20) ?></button>
</form>
<script>document.addEventListener('DOMContentLoaded', () => window.scrollTo(0, document.body.scrollHeight));</script>
