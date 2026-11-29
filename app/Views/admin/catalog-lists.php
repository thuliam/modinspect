<?php
/** LS-89 BE-5: @var list<array> $brands  @var list<array> $categories  @var bool $canManage */
$token = htmlspecialchars(\App\Core\Csrf::token());
$builtIn = \App\Services\Catalog\MasterData::BUILT_IN_CATEGORIES;
$hidden = static fn(string $action, int $id = 0): string => '<input type="hidden" name="_token" value="' . $token . '"><input type="hidden" name="action" value="' . $action . '">' . ($id > 0 ? '<input type="hidden" name="id" value="' . $id . '">' : '');
?>
<?= mi_page_header($base, ['Catalog', 'Brands and categories'], htmlspecialchars(t('md.lists_title')), htmlspecialchars(t('md.lists_intro'))) ?>

<div class="row">
<div class="col-xl-6">
<div class="card mi-admin-card mi-table-card mb-3">
    <div class="card-header d-flex align-items-center justify-content-between"><h2><?= htmlspecialchars(t('md.categories', ['n' => count($categories)])) ?></h2>
        <?php if ($canManage): ?><?= mi_modal_button('category-add-modal', htmlspecialchars(t('md.add_category'))) ?><?php endif; ?>
    </div>
<div class="table-responsive">
        <table class="table table-hover mi-admin-table mb-0">
            <thead><tr><th><?= htmlspecialchars(t('md.name')) ?></th><th class="text-right"><?= htmlspecialchars(t('md.sort')) ?></th><th class="text-right"><?= htmlspecialchars(t('md.products')) ?></th><th></th></tr></thead>
            <tbody>
            <?php $windows = ''; foreach ($categories as $c): ?>
                <tr>
                    <td class="align-middle"><div class="d-flex align-items-center"><span class="js-thumb mr-3 flex-shrink-0"><?= \App\Services\Admin\ProductThumb::html($base, null, '', (string)$c['slug'], (string)$c['name']) ?></span><span><span class="mi-row-title"><?= htmlspecialchars((string)$c['name']) ?></span><span class="mi-row-subtitle"><?= htmlspecialchars((string)$c['slug']) ?></span></span></div></td>
                    <td class="text-right align-middle"><?= (int)$c['sort_order'] ?></td>
                    <td class="text-right align-middle"><?= (int)$c['products'] ?></td>
                    <td class="text-right align-middle">
                        <?php if ($canManage): $win = 'category-edit-' . (int)$c['id']; ?>
                        <?= mi_modal_button($win, htmlspecialchars(t('tbl.edit')), 'btn btn-sm btn-outline-primary mr-2', '') ?>
                        <?php ob_start(); ?>
                        <?= mi_modal_open($win, htmlspecialchars(t('tbl.edit') . ' · ' . $c['name']), 'action="' . $base . '/admin/catalog-lists/action"') ?>
                            <?= $hidden('category_save', (int)$c['id']) ?>
                            <div class="form-row">
                                <div class="form-group col-md-9"><label><?= htmlspecialchars(t('md.name')) ?><?= mi_req() ?><input<?= mi_eg(t('ph.category_name')) ?> class="form-control" name="name" value="<?= htmlspecialchars((string)$c['name']) ?>" maxlength="100" required></label></div>
                                <div class="form-group col-md-3"><label><?= htmlspecialchars(t('md.sort')) ?><?= mi_req() ?><input<?= mi_eg('100') ?> class="form-control" type="number" name="sort_order" value="<?= (int)$c['sort_order'] ?>" min="0" max="9999" required></label></div>
                            </div>
                        <?= mi_modal_close('<button class="btn btn-primary" type="submit">' . htmlspecialchars(t('md.save')) . '</button>') ?>
                        <?php $windows .= ob_get_clean(); endif; ?>
                        <?php if ($canManage && (int)$c['products'] === 0 && !in_array((string)$c['slug'], $builtIn, true)): ?>
                        <form method="post" action="<?= $base ?>/admin/catalog-lists/action" class="form-inline d-inline-flex justify-content-end">
                            <?= $hidden('category_delete', (int)$c['id']) ?>
                            <label class="mr-2 mb-0"><input type="checkbox" name="confirm" value="1" required class="mr-1"><?= htmlspecialchars(t('md.confirm')) ?></label>
                            <button class="btn btn-sm btn-outline-danger" type="submit"><?= htmlspecialchars(t('md.delete')) ?></button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

</div>
<div class="col-xl-6">
<div class="card mi-admin-card mi-table-card mb-3">
    <div class="card-header d-flex align-items-center justify-content-between"><h2><?= htmlspecialchars(t('md.brands', ['n' => count($brands)])) ?></h2>
        <?php if ($canManage): ?><?= mi_modal_button('brand-add-modal', htmlspecialchars(t('md.add_brand'))) ?><?php endif; ?>
    </div>
<div class="table-responsive">
        <table class="table table-hover mi-admin-table mb-0">
            <thead><tr><th><?= htmlspecialchars(t('md.name')) ?></th><th class="text-right"><?= htmlspecialchars(t('md.products')) ?></th><th></th></tr></thead>
            <tbody>
            <?php foreach ($brands as $b): ?>
                <tr>
                    <td class="align-middle"><div class="d-flex align-items-center"><span class="js-thumb mr-3 flex-shrink-0"><?= \App\Services\Admin\ProductThumb::brand($base, (string)$b['name']) ?></span><span><span class="mi-row-title"><?= htmlspecialchars((string)$b['name']) ?></span><span class="mi-row-subtitle"><?= htmlspecialchars((string)$b['slug']) ?></span></span></div></td>
                    <td class="text-right align-middle"><?= (int)$b['products'] ?></td>
                    <td class="text-right align-middle">
                        <?php if ($canManage): $win = 'brand-edit-' . (int)$b['id']; ?>
                        <?= mi_modal_button($win, htmlspecialchars(t('tbl.edit')), 'btn btn-sm btn-outline-primary mr-2', '') ?>
                        <?php ob_start(); ?>
                        <?= mi_modal_open($win, htmlspecialchars(t('tbl.edit') . ' · ' . $b['name']), 'action="' . $base . '/admin/catalog-lists/action"') ?>
                            <?= $hidden('brand_save', (int)$b['id']) ?>
                            <label><?= htmlspecialchars(t('md.name')) ?><?= mi_req() ?><input<?= mi_eg('Kingston') ?> class="form-control" name="name" value="<?= htmlspecialchars((string)$b['name']) ?>" maxlength="100" required></label>
                        <?= mi_modal_close('<button class="btn btn-primary" type="submit">' . htmlspecialchars(t('md.save')) . '</button>') ?>
                        <?php $windows .= ob_get_clean(); endif; ?>
                        <?php if ($canManage && (int)$b['products'] === 0): ?>
                        <form method="post" action="<?= $base ?>/admin/catalog-lists/action" class="form-inline d-inline-flex justify-content-end">
                            <?= $hidden('brand_delete', (int)$b['id']) ?>
                            <label class="mr-2 mb-0"><input type="checkbox" name="confirm" value="1" required class="mr-1"><?= htmlspecialchars(t('md.confirm')) ?></label>
                            <button class="btn btn-sm btn-outline-danger" type="submit"><?= htmlspecialchars(t('md.delete')) ?></button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
</div>
</div>

<?php if ($canManage): ?>
<?= mi_modal_open('category-add-modal', htmlspecialchars(t('md.add_category')), 'action="' . $base . '/admin/catalog-lists/action" autocomplete="off"') ?>
    <?= $hidden('category_save') ?>
    <div class="form-row">
        <div class="form-group col-md-5"><label><?= htmlspecialchars(t('md.name')) ?><?= mi_req() ?><input<?= mi_eg(t('ph.category_name')) ?> class="form-control" name="name" maxlength="100" required></label></div>
        <div class="form-group col-md-4"><label><?= htmlspecialchars(t('md.slug')) ?><?= mi_req() ?><input<?= mi_eg('monitor') ?> class="form-control" name="slug" maxlength="60" pattern="[a-z0-9][a-z0-9-]{1,59}" required></label></div>
        <div class="form-group col-md-3"><label><?= htmlspecialchars(t('md.sort')) ?><?= mi_req() ?><input<?= mi_eg('100') ?> class="form-control" type="number" name="sort_order" min="0" max="9999" value="100" required></label></div>
    </div>
<?= mi_modal_close('<button class="btn btn-primary" type="submit">' . htmlspecialchars(t('md.add_category')) . '</button>') ?>
<?= mi_modal_open('brand-add-modal', htmlspecialchars(t('md.add_brand')), 'action="' . $base . '/admin/catalog-lists/action" autocomplete="off"') ?>
    <?= $hidden('brand_save') ?>
    <label><?= htmlspecialchars(t('md.name')) ?><?= mi_req() ?><input<?= mi_eg('Kingston') ?> class="form-control" name="name" maxlength="100" required></label>
<?= mi_modal_close('<button class="btn btn-primary" type="submit">' . htmlspecialchars(t('md.add_brand')) . '</button>') ?>
<?= $windows ?? '' ?>
<?php endif; ?>
