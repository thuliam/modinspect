<?php
/** LS-103 1/2: read-only sweep of rows feeding a public price whose title does not name the matched model (C8/C10).
 * Grouped by model, each row carries its withdraw impact (from WithdrawImpact). Nothing is written here; the owner
 * withdraws a row through the existing review action. */
$products = $products ?? [];
$summary = $summary ?? ['rows' => 0, 'products' => 0, 'by_flag' => [], 'products_losing_public_price' => 0];
$minSample = (int)($min_sample ?? 3);
$money = static fn($v): string => $v === null ? '—' : '฿' . number_format((float)$v);
$flagLabel = static fn(string $f): string => t('price.integrity.flag.' . $f);
$flagClass = static fn(string $f): string => $f === 'spec_class' ? 'badge-warning' : 'badge-danger';
$signalOf = ['model_mismatch' => 'mismatch', 'multi_model' => 'multi_model', 'whole_pc' => 'whole_pc'];
$queue = static fn(int $pid, string $signal = ''): string => $base . '/admin/review-queue?status=approved&product_id=' . $pid . ($signal !== '' ? '&signal=' . $signal : '');
$detail = static fn(int $obsId): string => $base . '/admin/review/' . $obsId;
$canDecide = (bool)($can_decide ?? false);
?>
<?php ob_start(); ?><?= htmlspecialchars(t('price.integrity.title')) ?><?php $dxT = ob_get_clean(); ob_start(); ?><?= htmlspecialchars(t('price.integrity.subtitle')) ?><?php $dxD = ob_get_clean(); ob_start(); ?><a class="btn btn-outline-primary" href="<?= $base ?>/admin/review-by-model"><i class="fas fa-layer-group mr-2"></i><?= htmlspecialchars(t('review.bymodel.title')) ?></a><a class="btn btn-primary ml-2" href="<?= $base ?>/admin/review-queue"><i class="fas fa-clipboard-check mr-2"></i><?= htmlspecialchars(t('v.review_queue')) ?></a><?php $dxA = ob_get_clean(); ?>
<?= mi_page_header($base, ['Market Data'], $dxT, $dxD, $dxA) ?>

<div class="alert <?= (int)$summary['products_losing_public_price'] > 0 ? 'alert-danger' : 'alert-warning' ?>">
    <i class="fas fa-shield-alt mr-2"></i><?= htmlspecialchars(t('price.integrity.headline', [
        'rows' => (int)$summary['rows'],
        'products' => (int)$summary['products'],
        'lose' => (int)$summary['products_losing_public_price'],
    ])) ?>
    <div class="small mt-2">
        <span class="mr-2"><?= htmlspecialchars(t('price.integrity.by_reason')) ?>:</span>
        <?php foreach (($summary['by_flag'] ?? []) as $flag => $n): ?>
            <span class="badge <?= $flagClass((string)$flag) ?> mr-1"><?= htmlspecialchars($flagLabel((string)$flag)) ?> <?= (int)$n ?></span>
        <?php endforeach; ?>
    </div>
</div>

<div class="notice mb-3"><?= htmlspecialchars(t('price.integrity.note')) ?></div>

<?php if ($products === []): ?>
    <div class="card mi-table-card"><div class="card-body text-muted"><i class="fas fa-check-circle mr-2"></i><?= htmlspecialchars(t('price.integrity.empty')) ?></div></div>
<?php else: ?>
    <?php if ($canDecide): ?>
    <form method="post" action="<?= $base ?>/admin/price-integrity/withdraw">
        <input type="hidden" name="_token" value="<?= htmlspecialchars(\App\Core\Csrf::token()) ?>">
        <div class="mb-3 d-flex flex-wrap align-items-center">
            <button class="btn btn-danger" type="submit"><i class="fas fa-eraser mr-2"></i><?= htmlspecialchars(t('price.integrity.withdraw.preview_btn')) ?></button>
            <span class="text-muted small ml-3"><?= htmlspecialchars(t('price.integrity.withdraw.preview_hint')) ?></span>
        </div>
    <?php endif; ?>
    <?php foreach ($products as $p): $pid = (int)$p['product_id']; ?>
    <div class="card mi-table-card mb-3">
        <div class="card-header d-flex flex-wrap align-items-center">
            <h2 class="h6 mb-0 mr-3"><a href="<?= htmlspecialchars($queue($pid)) ?>"><?= htmlspecialchars((string)$p['model']) ?></a></h2>
            <span class="text-muted mr-3">
                <?= htmlspecialchars(t('price.integrity.median_now')) ?>
                <strong><?= htmlspecialchars($money($p['current_median'])) ?></strong>
                <span class="small">(<?= (int)$p['current_sample'] ?> <?= htmlspecialchars(t('price.integrity.counting')) ?>)</span>
                <i class="fas fa-arrow-right mx-1"></i>
                <?= htmlspecialchars(t('price.integrity.after_all')) ?>
                <strong><?= htmlspecialchars($money($p['after_all_median'])) ?></strong>
                <span class="small">(<?= (int)$p['after_all_sample'] ?>)</span>
            </span>
            <?php if (!empty($p['loses_public_price_if_all_withdrawn'])): ?>
                <span class="badge badge-danger"><i class="fas fa-exclamation-triangle mr-1"></i><?= htmlspecialchars(t('price.integrity.loses_price')) ?></span>
            <?php endif; ?>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mi-admin-table mb-0">
                <thead>
                    <tr>
                        <?php if ($canDecide): ?><th data-orderable="false"></th><?php endif; ?>
                        <th><?= htmlspecialchars(t('price.integrity.listing')) ?></th>
                        <th><?= htmlspecialchars(t('price.integrity.title_col')) ?></th>
                        <th><?= htmlspecialchars(t('price.integrity.median_after')) ?></th>
                        <th data-orderable="false"><?= htmlspecialchars(t('v.action')) ?></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($p['rows'] as $r): $obs = (int)$r['observation_id']; $imp = $r['impact']; ?>
                    <tr>
                        <?php if ($canDecide): ?><td><input type="checkbox" name="ids[]" value="<?= $obs ?>" aria-label="#<?= $obs ?>"></td><?php endif; ?>
                        <td class="text-nowrap">
                            <span class="text-muted">#<?= $obs ?></span><br>
                            <?php foreach ($r['flags'] as $flag): ?>
                                <?php $sig = $signalOf[$flag] ?? ''; ?>
                                <?php if ($sig !== ''): ?>
                                    <a class="badge <?= $flagClass((string)$flag) ?> mi-badge-wrap mr-1" href="<?= htmlspecialchars($queue($pid, $sig)) ?>"><?= htmlspecialchars($flagLabel((string)$flag)) ?></a>
                                <?php else: ?>
                                    <span class="badge <?= $flagClass((string)$flag) ?> mi-badge-wrap mr-1"><?= htmlspecialchars($flagLabel((string)$flag)) ?></span>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </td>
                        <td><span class="small text-muted"><?= htmlspecialchars(mb_strimwidth(trim(preg_replace('/\s+/', ' ', (string)$r['title'])), 0, 90, '…', 'UTF-8')) ?></span></td>
                        <td class="text-nowrap">
                            <?= htmlspecialchars($money($imp['after_median'])) ?>
                            <?php if (!empty($imp['loses_public_price'])): ?>
                                <span class="badge badge-danger ml-1"><?= htmlspecialchars(t('price.integrity.loses_price')) ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="text-nowrap"><a class="btn btn-sm btn-outline-danger" href="<?= htmlspecialchars($detail($obs)) ?>"><i class="fas fa-search mr-1"></i><?= htmlspecialchars(t('price.integrity.open_review')) ?></a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endforeach; ?>
    <?php if ($canDecide): ?></form><?php endif; ?>
<?php endif; ?>
