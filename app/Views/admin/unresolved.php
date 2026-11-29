<?php
$tabs = ['open' => t('v.open'), 'stale' => t('v.already_matched'), 'decided' => t('v.decided'), 'all' => t('v.all')];
$pages = (int) max(1, ceil($total / $per));
$kind = $kind ?? null;
$bulk = $kind !== null && $actionsAvailable && $canManage;
$here = $base . '/admin/unresolved-listings?status=' . rawurlencode($status) . ($kind !== null ? '&kind=' . rawurlencode($kind) : '');
?>
<?= mi_page_header($base, ['Catalog', 'Unresolved listings'], htmlspecialchars(t('v.unresolved_listings')), htmlspecialchars(t('v.listings_the_resolver_could_not_matc')), '') ?>

<?php if (!$actionsAvailable): ?>
    <div class="alert alert-warning"><?= htmlspecialchars(t('misc.unres_pre')) ?> <code>php cli/migrate.php</code> <?= htmlspecialchars(t('misc.unres_post')) ?></div>
<?php elseif (!$canManage): ?>
    <div class="alert alert-info"><?= htmlspecialchars(t('v.you_can_view_this_queue_adding_alias')) ?></div>
<?php endif; ?>

<ul class="nav nav-pills mb-3">
    <?php foreach ($tabs as $key => $label): ?>
        <li class="nav-item"><a class="nav-link <?= $status === $key ? 'active' : '' ?>" href="<?= $base ?>/admin/unresolved-listings?status=<?= $key ?>"><?= $label ?></a></li>
    <?php endforeach; ?>
</ul>

<?php if ($status === 'open' && array_sum($kinds ?? []) > 0): // LS-94 Q: the rows that can never give a price, by reason ?>
<div class="d-flex flex-wrap align-items-center mb-3">
    <span class="text-muted mr-2 mb-1"><?= htmlspecialchars(t('unres.unusable')) ?></span>
    <?php foreach ($kinds as $key => $count): ?><a class="btn btn-sm <?= $kind === $key ? 'btn-primary' : 'btn-outline-secondary' ?> mr-2 mb-1" href="<?= $base ?>/admin/unresolved-listings?status=open&kind=<?= $key ?>"><?= htmlspecialchars(t('unres.kind.' . $key)) ?> <span class="badge badge-light ml-1"><?= (int) $count ?></span></a><?php endforeach; ?>
    <?php if ($kind !== null): ?><a class="btn btn-sm btn-link mb-1" href="<?= $base ?>/admin/unresolved-listings?status=open"><?= htmlspecialchars(t('v.all')) ?></a><?php endif; ?>
</div>
<?php endif; ?>
<div class="card mi-admin-card mi-table-card">
    <div class="card-header d-flex flex-wrap align-items-center justify-content-between">
        <span><?= (int) $total ?> <?= htmlspecialchars(t('v.listing_s_page')) ?> <?= (int) $page ?> <?= htmlspecialchars(t('v.x8bf8854b')) ?> <?= $pages ?></span>
        <?php if ($bulk && $rows): ?>
        <form id="unres-bulk" class="mb-0 js-confirm-form" method="post" action="<?= $base ?>/admin/unresolved-listings/action" data-confirm="<?= htmlspecialchars(t('unres.bulk_confirm')) ?>">
            <input type="hidden" name="_token" value="<?= htmlspecialchars(\App\Core\Csrf::token()) ?>">
            <input type="hidden" name="kind" value="<?= htmlspecialchars($kind) ?>">
            <button class="btn btn-sm btn-outline-danger" type="submit" name="action" value="bulk_dismiss"><?= htmlspecialchars(t('unres.bulk_button')) ?></button>
        </form>
        <?php endif; ?>
    </div>
    <div class="table-responsive">
        <table class="table table-hover mi-admin-table mb-0">
            <thead><tr><?php if ($bulk): ?><th><input type="checkbox" class="js-check-all" data-target=".js-unres-pick" aria-label="<?= htmlspecialchars(t('review.pick_page')) ?>"></th><?php endif; ?><th><?= htmlspecialchars(t('v.listing_private')) ?></th><th class="text-right"><?= htmlspecialchars(t('v.price_text')) ?></th><th><?= htmlspecialchars(t('v.evidence_3')) ?></th><th class="mi-th-wider"><?= htmlspecialchars(t('v.decision')) ?></th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <?php if ($bulk): ?><td><input type="checkbox" class="js-unres-pick" form="unres-bulk" name="ids[]" value="<?= (int) $r['raw_id'] ?>" aria-label="#<?= (int) $r['raw_id'] ?>"></td><?php endif; ?>
                    <td><?= htmlspecialchars(mb_strimwidth((string) $r['title'], 0, 140, '…', 'UTF-8')) ?><br><small class="text-muted">#<?= (int) $r['raw_id'] ?> · <?= htmlspecialchars(substr((string) $r['captured_at'], 0, 10)) ?></small></td>
                    <td class="text-right"><?= htmlspecialchars((string) $r['price_text']) ?></td>
                    <td><?= $r['grade'] === 'owner_text' ? t('v.owner_text_2') : t('v.other_source') ?></td>
                    <td>
                        <?php if ($r['decided'] !== null): ?>
                            <span class="badge <?= $r['decided'] === 'alias_added' ? 'badge-success' : 'badge-secondary' ?>"><?= $r['decided'] === 'alias_added' ? t('v.alias_added') : t('v.dismissed') ?></span>
                            <?php if ($r['decided'] === 'dismissed' && $canManage): ?>
                                <form method="post" action="<?= $base ?>/admin/unresolved-listings/action" class="d-inline">
                                    <input type="hidden" name="_token" value="<?= htmlspecialchars(\App\Core\Csrf::token()) ?>">
                                    <input type="hidden" name="raw_id" value="<?= (int) $r['raw_id'] ?>">
                                    <button class="btn btn-sm btn-link" type="submit" name="action" value="restore"><i class="fas fa-undo mr-1" aria-hidden="true"></i><?= htmlspecialchars(t('unres.restore')) ?></button>
                                </form>
                            <?php endif; ?>
                        <?php elseif ($actionsAvailable && $canManage): ?>
                            <form method="post" action="<?= $base ?>/admin/unresolved-listings/action">
                                <input type="hidden" name="_token" value="<?= htmlspecialchars(\App\Core\Csrf::token()) ?>">
                                <input type="hidden" name="raw_id" value="<?= (int) $r['raw_id'] ?>">
                                <div class="form-row">
                                    <div class="col-12 mb-1">
                                        <select class="form-control form-control-sm" name="product_id" aria-label="<?= htmlspecialchars(t('v.product')) ?>">
                                            <option value=""><?= htmlspecialchars(t('v.product_2')) ?></option>
                                            <?php foreach ($r['suggestions'] as $s): ?><option value="<?= (int) $s['product_id'] ?>"><?= htmlspecialchars($s['name']) ?></option><?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-12 mb-1"><input class="form-control form-control-sm" name="alias_text" maxlength="255" value="<?= htmlspecialchars($r['proposed_alias']) ?>" placeholder="<?= htmlspecialchars(t('v.alias_text')) ?>" aria-label="<?= htmlspecialchars(t('v.alias_text')) ?>"></div>
                                    <div class="col-12">
                                        <button class="btn btn-sm btn-primary" type="submit" name="action" value="alias"><?= htmlspecialchars(t('v.add_alias_2')) ?></button>
                                        <button class="btn btn-sm btn-outline-secondary" type="submit" name="action" value="dismiss"><?= htmlspecialchars(t('v.dismiss')) ?></button>
                                    </div>
                                </div>
                            </form>
                        <?php else: ?>
                            <?php foreach ($r['suggestions'] as $s): ?><div class="text-muted"><?= htmlspecialchars($s['name']) ?></div><?php endforeach; ?>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="<?= $bulk ? 5 : 4 ?>" class="text-muted"><?= htmlspecialchars(t('v.nothing_here')) ?></td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if ($pages > 1): ?>
        <div class="card-body">
            <?php if ($page > 1): ?><a class="btn btn-sm btn-outline-secondary" href="<?= htmlspecialchars($here) ?>&page=<?= $page - 1 ?>"><?= htmlspecialchars(t('v.previous_2')) ?></a><?php endif; ?>
            <?php if ($page < $pages): ?><a class="btn btn-sm btn-outline-secondary" href="<?= htmlspecialchars($here) ?>&page=<?= $page + 1 ?>"><?= htmlspecialchars(t('v.next')) ?></a><?php endif; ?>
        </div>
    <?php endif; ?>
</div>
