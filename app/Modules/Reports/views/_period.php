<?php

declare(strict_types=1);

/**
 * Filter periode laporan (tanggal berangkat). Variabel: $from, $to, $presets, $action, $extra (HTML tombol tambahan)
 */
?>
<section class="card mb-4">
    <form method="get" action="<?= e($action) ?>" class="card__body stack-sm">
        <div class="row-wrap" style="gap:var(--space-3);align-items:flex-end">
            <div class="field grow" style="min-width:140px">
                <label class="label" for="dari">Berangkat dari</label>
                <input class="input" type="date" id="dari" name="dari" value="<?= e($from) ?>" required>
            </div>
            <div class="field grow" style="min-width:140px">
                <label class="label" for="sampai">Sampai</label>
                <input class="input" type="date" id="sampai" name="sampai" value="<?= e($to) ?>" min="<?= e($from) ?>" required>
            </div>
            <button type="submit" class="btn btn--primary"><?= icon('filter', 18) ?> Terapkan</button>
            <?= $extra ?? '' ?>
        </div>
        <div class="row-wrap" style="gap:var(--space-2)">
            <?php foreach ($presets as $label => [$presetFrom, $presetTo]): ?>
                <?php $active = $presetFrom === $from && $presetTo === $to; ?>
                <a href="<?= e($action) ?>?dari=<?= e($presetFrom) ?>&amp;sampai=<?= e($presetTo) ?>" class="badge<?= $active ? ' badge--accent' : ' badge--plain' ?>"<?= $active ? ' aria-current="true"' : '' ?>><?= e($label) ?></a>
            <?php endforeach; ?>
        </div>
    </form>
</section>
