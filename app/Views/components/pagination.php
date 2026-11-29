<?php
/**
 * Page links of a long public list (Bootstrap .pagination, no script).
 * Expects: $miPage (int), $miPages (int), $miPageUrl (callable int => string, not yet escaped). Shows nothing for a single page.
 */
if ($miPages <= 1) { return; }
$miShown = array_values(array_unique(array_filter([1, $miPage - 1, $miPage, $miPage + 1, $miPages], static fn(int $n): bool => $n >= 1 && $n <= $miPages)));
sort($miShown);
?>
<nav class="mi-pages" aria-label="เลือกหน้า">
    <ul class="pagination justify-content-center flex-wrap">
        <?php if ($miPage > 1): ?><li class="page-item"><a class="page-link" href="<?= htmlspecialchars($miPageUrl($miPage - 1)) ?>" rel="prev" aria-label="หน้าก่อนหน้า"><i class="fas fa-chevron-left" aria-hidden="true"></i></a></li><?php endif; ?>
        <?php $miLast = 0; foreach ($miShown as $n): ?>
            <?php if ($n - $miLast > 1): ?><li class="page-item disabled"><span class="page-link">…</span></li><?php endif; $miLast = $n; ?>
            <?php if ($n === $miPage): ?><li class="page-item active" aria-current="page"><span class="page-link"><?= $n ?></span></li>
            <?php else: ?><li class="page-item"><a class="page-link" href="<?= htmlspecialchars($miPageUrl($n)) ?>" aria-label="หน้า <?= $n ?>"><?= $n ?></a></li><?php endif; ?>
        <?php endforeach; ?>
        <?php if ($miPage < $miPages): ?><li class="page-item"><a class="page-link" href="<?= htmlspecialchars($miPageUrl($miPage + 1)) ?>" rel="next" aria-label="หน้าถัดไป"><i class="fas fa-chevron-right" aria-hidden="true"></i></a></li><?php endif; ?>
    </ul>
</nav>
