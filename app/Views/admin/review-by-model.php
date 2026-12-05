<?php
/** LS-96 B: read-only per-model summary of the review queue with an "if approved" price preview. Writes nothing. */
$rows = $rows ?? [];
$dataset = (string)($dataset ?? 'REAL');
$minSample = (int)($min_sample ?? 3);
$queue = static fn(int $productId, string $signal) => $base . '/admin/review-queue?dataset=' . rawurlencode($dataset) . '&status=pending&product_id=' . $productId . ($signal !== '' ? '&signal=' . $signal : '');
$money = static fn($v): string => $v === null ? '—' : '฿' . number_format((float)$v);
?>
<?php ob_start(); ?><?= htmlspecialchars(t('review.bymodel.title')) ?><?php $dxT = ob_get_clean(); ob_start(); ?><?= htmlspecialchars(t('review.bymodel.subtitle')) ?><?php $dxD = ob_get_clean(); ob_start(); ?><a class="btn btn-primary" href="<?= $base ?>/admin/review-queue"><i class="fas fa-clipboard-check mr-2"></i><?= htmlspecialchars(t('v.review_queue')) ?></a><?php $dxA = ob_get_clean(); ?>
<?= mi_page_header($base, array (  0 => 'Market Data',), $dxT, $dxD, $dxA) ?>

<div class="d-flex flex-wrap align-items-center mb-2">
    <span class="mr-2 text-muted"><?= htmlspecialchars(t('review.bymodel.dataset')) ?></span>
    <?php foreach (['REAL' => t('v.real'), 'MOCK_TEST' => t('v.mock_test'), 'UNKNOWN' => t('v.unknown')] as $set => $label): ?>
        <a class="btn btn-sm <?= $dataset === $set ? 'btn-primary' : 'btn-outline-secondary' ?> mr-2 mb-1" href="<?= $base ?>/admin/review-by-model?dataset=<?= $set ?>"><?= htmlspecialchars($label) ?></a>
    <?php endforeach; ?>
</div>

<div class="notice mb-3"><?= htmlspecialchars(t('review.bymodel.note', ['min' => $minSample])) ?></div>

<div class="card mi-table-card">
    <div class="table-responsive">
        <table class="table table-hover mi-admin-table mb-0 js-client-data-table" data-page-length="25" data-empty-text="<?= htmlspecialchars(t('review.bymodel.empty')) ?>">
            <thead>
                <tr>
                    <th><?= htmlspecialchars(t('v.product')) ?></th>
                    <th><?= htmlspecialchars(t('v.category')) ?></th>
                    <th><?= htmlspecialchars(t('v.pending')) ?></th>
                    <th><?= htmlspecialchars(t('review.bymodel.needs_decision')) ?></th>
                    <th><?= htmlspecialchars(t('review.bymodel.eligible')) ?></th>
                    <th><?= htmlspecialchars(t('review.bymodel.current_median')) ?></th>
                    <th><?= htmlspecialchars(t('review.bymodel.predicted_median')) ?></th>
                    <th><?= htmlspecialchars(t('review.bymodel.samples')) ?></th>
                    <th data-orderable="false"><?= htmlspecialchars(t('v.action')) ?></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><a href="<?= htmlspecialchars($queue((int)$r['product_id'], '')) ?>"><?= htmlspecialchars((string)$r['product']) ?></a></td>
                    <td><?= htmlspecialchars(\App\Core\Lang::status((string)$r['category'])) ?></td>
                    <td><span class="badge badge-warning"><?= (int)$r['pending'] ?></span></td>
                    <td>
                        <?php if ((int)$r['multi_model'] > 0): ?><a class="badge badge-danger mi-badge-wrap mr-1" href="<?= htmlspecialchars($queue((int)$r['product_id'], 'multi_model')) ?>"><?= htmlspecialchars(t('review.bymodel.multi')) ?> <?= (int)$r['multi_model'] ?></a><?php endif; ?>
                        <?php if ((int)$r['mismatch'] > 0): ?><a class="badge badge-danger mi-badge-wrap mr-1" href="<?= htmlspecialchars($queue((int)$r['product_id'], 'mismatch')) ?>"><?= htmlspecialchars(t('review.bymodel.mismatches')) ?> <?= (int)$r['mismatch'] ?></a><?php endif; ?>
                        <?php if ((int)$r['attr_mismatch'] > 0): ?><a class="badge badge-warning mi-badge-wrap mr-1" href="<?= htmlspecialchars($queue((int)$r['product_id'], 'attr')) ?>"><?= htmlspecialchars(t('review.bymodel.attr')) ?> <?= (int)$r['attr_mismatch'] ?></a><?php endif; ?>
                        <?php if ((int)$r['needs_decision'] === 0 && (int)$r['attr_mismatch'] === 0): ?><span class="text-muted">—</span><?php endif; ?>
                    </td>
                    <td><?= (int)$r['eligible'] ?></td>
                    <td><?= htmlspecialchars($money($r['current_median'])) ?></td>
                    <td>
                        <?= htmlspecialchars($money($r['predicted_median'])) ?>
                        <?php if (!empty($r['first_price'])): ?><span class="badge badge-info ml-1"><?= htmlspecialchars(t('review.bymodel.first_price')) ?></span><?php endif; ?>
                    </td>
                    <td data-order="<?= (int)$r['predicted_sample'] ?>">
                        <?= (int)$r['predicted_sample'] ?>
                        <?php if (!empty($r['enough_samples'])): ?>
                            <span class="badge badge-success ml-1"><?= htmlspecialchars(t('review.bymodel.enough', ['min' => $minSample])) ?></span>
                        <?php else: ?>
                            <span class="badge badge-secondary ml-1"><?= htmlspecialchars(t('review.bymodel.not_enough', ['n' => max(0, $minSample - (int)$r['predicted_sample'])])) ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="text-nowrap">
                        <a class="btn btn-sm btn-outline-primary" href="<?= htmlspecialchars($queue((int)$r['product_id'], 'clean')) ?>"><?= htmlspecialchars(t('review.bymodel.open_queue')) ?></a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
