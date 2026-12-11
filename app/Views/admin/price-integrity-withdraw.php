<?php
/** LS-103 3: confirm withdrawing the chosen flagged rows. Shows the combined price impact per model BEFORE anything is
 * written. Each row is withdrawn through the existing ReviewDecisionService::withdraw (audited); a person confirms here. */
$products = $products ?? [];
$eligibleIds = $eligible_ids ?? [];
$ineligibleIds = $ineligible_ids ?? [];
$truncated = (int)($truncated ?? 0);
$cap = (int)($cap ?? 50);
$minSample = (int)($min_sample ?? 3);
$money = static fn($v): string => $v === null ? '—' : '฿' . number_format((float)$v);
$flagLabel = static fn(string $f): string => t('price.integrity.flag.' . $f);
$flagClass = static fn(string $f): string => $f === 'spec_class' ? 'badge-warning' : 'badge-danger';
?>
<?= mi_page_header($base, ['Market Data', 'Price integrity'], htmlspecialchars(t('price.integrity.withdraw.title')), htmlspecialchars(t('price.integrity.withdraw.help')), '<a class="btn btn-outline-secondary" href="' . $base . '/admin/price-integrity">' . htmlspecialchars(t('price.integrity.withdraw.back')) . '</a>') ?>

<?php if ($truncated > 0): ?>
<div class="alert alert-warning"><i class="fas fa-exclamation-triangle mr-2"></i><?= htmlspecialchars(t('price.integrity.withdraw.truncated', ['max' => $cap, 'n' => $truncated])) ?></div>
<?php endif; ?>
<?php if ($ineligibleIds !== []): ?>
<div class="alert alert-warning"><i class="fas fa-exclamation-triangle mr-2"></i><?= htmlspecialchars(t('price.integrity.withdraw.ineligible', ['n' => count($ineligibleIds)])) ?></div>
<?php endif; ?>

<form method="post" action="<?= $base ?>/admin/price-integrity/withdraw-apply">
    <input type="hidden" name="_token" value="<?= htmlspecialchars(\App\Core\Csrf::token()) ?>">
    <?php foreach ($eligibleIds as $id): ?><input type="hidden" name="ids[]" value="<?= (int)$id ?>"><?php endforeach; ?>

    <div class="card mi-table-card mb-3">
        <div class="card-header"><h2 class="h6 mb-0"><i class="fas fa-balance-scale mr-2"></i><?= htmlspecialchars(t('price.integrity.withdraw.impact_heading')) ?></h2></div>
        <div class="table-responsive">
            <table class="table table-sm mi-admin-table mb-0">
                <thead><tr>
                    <th><?= htmlspecialchars(t('price.col.model')) ?></th>
                    <th class="text-right"><?= htmlspecialchars(t('price.integrity.median_now')) ?></th>
                    <th class="text-right"><?= htmlspecialchars(t('price.integrity.after_all')) ?></th>
                    <th><?= htmlspecialchars(t('price.integrity.withdraw.rows_heading')) ?></th>
                </tr></thead>
                <tbody>
                <?php foreach ($products as $p): ?>
                    <tr<?= !empty($p['loses_public_price']) ? ' class="table-danger"' : '' ?>>
                        <td><?= htmlspecialchars((string)$p['model']) ?>
                            <?php if (!empty($p['loses_public_price'])): ?><span class="badge badge-danger ml-1"><?= htmlspecialchars(t('price.integrity.loses_price')) ?></span><?php endif; ?>
                        </td>
                        <td class="text-right"><?= htmlspecialchars($money($p['current_median'])) ?> <span class="small text-muted">(<?= (int)$p['current_sample'] ?>)</span></td>
                        <td class="text-right font-weight-bold"><?= htmlspecialchars($money($p['after_median'])) ?> <span class="small text-muted">(<?= (int)$p['after_sample'] ?>)</span></td>
                        <td>
                            <?php foreach ($p['rows'] as $r): $obs = (int)$r['observation_id']; ?>
                                <a href="<?= $base ?>/admin/review/<?= $obs ?>" target="_blank" rel="noopener" class="mr-2 text-nowrap">#<?= $obs ?></a>
                                <?php foreach ($r['flags'] as $flag): ?><span class="badge <?= $flagClass((string)$flag) ?> mr-1"><?= htmlspecialchars($flagLabel((string)$flag)) ?></span><?php endforeach; ?>
                                <br>
                            <?php endforeach; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="card-body border-top">
            <div class="form-group">
                <label for="pi-to"><?= htmlspecialchars(t('review.withdraw.to')) ?></label>
                <select id="pi-to" name="to" class="form-control">
                    <option value="pending"><?= htmlspecialchars(t('review.withdraw.to.pending')) ?></option>
                    <option value="rejected"><?= htmlspecialchars(t('review.withdraw.to.rejected')) ?></option>
                    <option value="excluded"><?= htmlspecialchars(t('review.withdraw.to.excluded')) ?></option>
                </select>
            </div>
            <div class="form-group">
                <label for="pi-reason"><?= htmlspecialchars(t('review.withdraw.reason')) ?></label>
                <input<?= mi_eg(t('ph.price_integrity_reason')) ?> id="pi-reason" class="form-control" name="reason" maxlength="200" required>
            </div>
            <div class="form-check mb-3">
                <input class="form-check-input" type="checkbox" id="pi-confirm" name="confirm" value="1" required>
                <label class="form-check-label" for="pi-confirm"><?= htmlspecialchars(t('price.integrity.withdraw.confirm')) ?></label>
            </div>
            <button class="btn btn-danger" type="submit"><i class="fas fa-eraser mr-2"></i><?= htmlspecialchars(t('price.integrity.withdraw.title')) ?></button>
            <a class="btn btn-outline-secondary ml-2" href="<?= $base ?>/admin/price-integrity"><?= htmlspecialchars(t('price.integrity.withdraw.back')) ?></a>
        </div>
    </div>
</form>
