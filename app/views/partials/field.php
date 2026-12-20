<?php
// $name, $label, $type, $value, $ph, $hint, $awalan, $akhiran, $attr, $sandi(bool)
$err = errors()[$name] ?? null;
$type = $type ?? 'text';
$id = 'f-' . $name;
?>
<label class="field<?= $err ? ' salah' : '' ?>" for="<?= $id ?>">
  <span><?= e($label) ?></span>
  <span class="masukan">
    <?php if (!empty($awalan)): ?><span class="awalan"><?= e($awalan) ?></span><?php endif; ?>
    <input id="<?= $id ?>" name="<?= e($name) ?>" type="<?= e($type) ?>" value="<?= e($value ?? '') ?>" placeholder="<?= e($ph ?? '') ?>" <?= $attr ?? '' ?><?= $err ? ' aria-invalid="true" aria-describedby="' . $id . '-e"' : '' ?>>
    <?php if ($type === 'password'): ?><button type="button" class="lihat-sandi" data-lihat="<?= $id ?>">Lihat</button><?php endif; ?>
    <?php if (!empty($akhiran)): ?><span class="akhiran"><?= $akhiran ?></span><?php endif; ?>
  </span>
  <?php if ($err): ?><span class="pesan-salah" id="<?= $id ?>-e"><?= e($err) ?></span><?php elseif (!empty($hint)): ?><span class="petunjuk"><?= e($hint) ?></span><?php endif; ?>
</label>
