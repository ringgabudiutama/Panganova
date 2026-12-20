<div class="offline-pita" role="status"><?= icon('wifi', 16) ?> Kamu sedang offline. Beberapa fitur mungkin belum bisa dipakai.</div>
<div class="toast-wrap" aria-live="polite">
<?php foreach (take_flash() as $f): ?>
  <div class="toast <?= e($f['type']) ?>" data-toast><?= $f['msg'] ?></div>
<?php endforeach; ?>
</div>
