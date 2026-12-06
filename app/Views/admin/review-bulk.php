<?php /** LS-90 T8: confirm one decision for several pending listings. Inputs: $rows (BulkReview::preview), $decision, $base. */ ?>
<?php $label = t('review.bulk.' . $decision); ?>
<?= mi_page_header($base, ['Market data', 'Review queue'], htmlspecialchars($label), htmlspecialchars(t('review.bulk.help')), '<a class="btn btn-outline-secondary" href="' . $base . htmlspecialchars($back_path ?? '/admin/review-queue') . '">' . htmlspecialchars(t('review.bulk.back')) . '</a>') ?>
<form method="post" action="<?= $base ?>/admin/review-queue/bulk-apply">
    <input type="hidden" name="_token" value="<?= htmlspecialchars(\App\Core\Csrf::token()) ?>">
    <input type="hidden" name="decision" value="<?= htmlspecialchars($decision) ?>">
    <input type="hidden" name="return_to" value="<?= htmlspecialchars($back_path ?? '/admin/review-queue') ?>">
    <div class="card mi-admin-card mi-table-card">
        <div class="table-responsive">
            <table class="table table-hover mi-admin-table mb-0">
                <thead><tr><th></th><th>#</th><th><?= htmlspecialchars(t('price.col.model')) ?></th><th class="text-right"><?= htmlspecialchars(t('review.bulk.price')) ?></th><th><?= htmlspecialchars(t('review.bulk.text')) ?></th></tr></thead>
                <tbody>
                <?php foreach ($rows as $row): $flagged = $decision === 'approved' && $row['warnings'] !== []; ?>
                    <tr<?= $row['warnings'] !== [] ? ' class="table-warning"' : '' ?>>
                        <td><input type="checkbox" name="ids[]" value="<?= (int)$row['id'] ?>" aria-label="#<?= (int)$row['id'] ?>"<?= $flagged ? '' : ' checked' ?>></td>
                        <td><a href="<?= $base ?>/admin/review/<?= (int)$row['id'] ?>" target="_blank" rel="noopener">#<?= (int)$row['id'] ?></a></td>
                        <td><?= htmlspecialchars($row['model']) ?></td>
                        <td class="text-right">&#3647;<?= number_format($row['price']) ?></td>
                        <td><?php foreach ($row['warnings'] as $code): ?><span class="badge badge-warning mr-1"><?= htmlspecialchars(t('review.warn.' . $code)) ?></span><?php endforeach; ?><small class="d-block text-muted"><?= htmlspecialchars(mb_substr($row['title'], 0, 220)) ?></small></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php $impact = $impact ?? []; $minSample = (int)($min_sample ?? 3); $money = static fn($v): string => $v === null ? '—' : '฿' . number_format((float)$v); ?>
        <?php if ($impact !== []): ?>
        <div class="card-body border-top">
            <h2 class="h6"><i class="fas fa-balance-scale mr-2"></i><?= htmlspecialchars(t('review.bulk.impact.title')) ?></h2>
            <p class="text-muted small mb-2"><?= htmlspecialchars(t('review.bulk.impact.help')) ?></p>
            <div class="table-responsive">
                <table class="table table-sm mi-admin-table mb-0">
                    <thead><tr>
                        <th><?= htmlspecialchars(t('price.col.model')) ?></th>
                        <th class="text-right"><?= htmlspecialchars(t('review.bulk.impact.counted')) ?></th>
                        <th class="text-right"><?= htmlspecialchars(t('review.bulk.impact.current')) ?></th>
                        <th class="text-right"><?= htmlspecialchars(t('review.bulk.impact.predicted')) ?></th>
                        <th class="text-right"><?= htmlspecialchars(t('review.bulk.impact.samples')) ?></th>
                    </tr></thead>
                    <tbody>
                    <?php foreach ($impact as $m): ?>
                        <tr>
                            <td><?= htmlspecialchars((string)$m['model']) ?><?php if (!empty($m['first_price'])): ?> <span class="badge badge-info"><?= htmlspecialchars(t('review.bymodel.first_price')) ?></span><?php endif; ?></td>
                            <td class="text-right"><span class="badge badge-primary"><?= (int)$m['counted'] ?></span></td>
                            <td class="text-right"><?= htmlspecialchars($money($m['current_median'])) ?></td>
                            <td class="text-right font-weight-bold"><?= htmlspecialchars($money($m['predicted_median'])) ?></td>
                            <td class="text-right">
                                <?= (int)$m['current_sample'] ?> &rarr; <?= (int)$m['predicted_sample'] ?>
                                <?php if (empty($m['reaches_min'])): ?><span class="badge badge-secondary ml-1"><?= htmlspecialchars(t('review.bulk.impact.belowmin', ['min' => $minSample])) ?></span><?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
        <div class="card-body">
            <div class="form-group"><label for="bulk-note"><?= htmlspecialchars(t('review.bulk.note')) ?></label><input<?= mi_eg(t('ph.review_note')) ?> id="bulk-note" class="form-control" name="note" maxlength="200"></div>
            <div class="form-check mb-3"><input class="form-check-input" type="checkbox" id="bulk-confirm" name="confirm" value="1" required><label class="form-check-label" for="bulk-confirm"><?= htmlspecialchars(t('review.bulk.confirm')) ?></label></div>
            <button class="btn <?= $decision === 'approved' ? 'btn-success' : 'btn-danger' ?>" type="submit"><?= htmlspecialchars($label) ?></button>
        </div>
    </div>
</form>
