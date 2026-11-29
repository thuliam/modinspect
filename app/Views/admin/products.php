<?php ob_start(); ?><?= htmlspecialchars(t('v.products')) ?><?php $dxT = ob_get_clean(); ob_start(); ?><?= htmlspecialchars(t('v.canonical_product_master_records_use')) ?><?php $dxD = ob_get_clean(); ob_start(); ?><button class="btn btn-primary js-product-new" type="button">
        <i class="fas fa-plus mr-2"></i><?= htmlspecialchars(t('v.add_product')) ?>
    </button><?php $dxA = ob_get_clean(); ?>
<?php $canManage = $canManage ?? true; ?>
<?= mi_page_header($base, array (  0 => 'Catalog',), $dxT, $dxD, $canManage ? $dxA : '') ?>

<?php if ($canManage): ?>
<?= mi_modal_open('product-modal', '<span id="product-form-title">' . htmlspecialchars(t('v.add_product')) . '</span>', 'id="product-form" action="' . $base . '/admin/products/save" enctype="multipart/form-data" data-preview-url="' . $base . '/admin/products/preview"') ?>
    <input type="hidden" name="_token" value="<?= htmlspecialchars(\App\Core\Csrf::token()) ?>">
    <input type="hidden" name="product_id" value="">
    <p id="product-form-subtitle" class="text-muted small"><?= htmlspecialchars(t('v.create_a_canonical_product_master_re')) ?></p>
    <div id="product-alerts" aria-live="polite"></div><div id="product-preview-alerts" aria-live="polite"></div>
    <ul class="nav nav-tabs mb-3" role="tablist">
        <?php foreach (['main' => 'pf.tab.main', 'spec' => 'pf.tab.spec', 'picture' => 'pf.tab.picture'] as $tab => $text): ?>
        <li class="nav-item"><a class="nav-link<?= $tab === 'main' ? ' active' : '' ?>" id="product-tab-<?= $tab ?>-link" data-toggle="tab" href="#product-tab-<?= $tab ?>" role="tab" aria-controls="product-tab-<?= $tab ?>"><?= htmlspecialchars(t($text)) ?></a></li>
        <?php endforeach; ?>
    </ul>
    <div class="tab-content">
    <div class="tab-pane active" id="product-tab-main" role="tabpanel">
        <div class="form-row">
            <div class="form-group col-md-6">
                <label for="product-category"><?= htmlspecialchars(t('v.category')) ?><?= mi_req() ?></label>
                <select id="product-category" class="form-control" name="category_id" required>
                    <option value=""><?= htmlspecialchars(t('v.select')) ?></option>
                    <?php foreach($categories as $category): ?><option value="<?= (int)$category['id'] ?>" data-slug="<?= htmlspecialchars((string)$category['slug']) ?>"><?= htmlspecialchars((string)$category['name']) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="form-group col-md-6">
                <label for="product-brand"><?= htmlspecialchars(t('v.brand')) ?><?= mi_req() ?></label>
                <select id="product-brand" class="form-control" name="brand_id" required>
                    <option value=""><?= htmlspecialchars(t('v.select')) ?></option>
                    <?php foreach($brands as $brand): ?><option value="<?= (int)$brand['id'] ?>"<?= strcasecmp((string)$brand['name'], 'Generic') === 0 ? ' data-generic="1"' : '' ?>><?= htmlspecialchars((string)$brand['name']) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="form-group col-md-8">
                <label for="product-model"><?= htmlspecialchars(t('pf.model')) ?><span class="js-model-mark"><?= mi_req() ?></span></label>
                <input<?= mi_eg('Ryzen 5 5600') ?> id="product-model" class="form-control" name="model_name" maxlength="160" required>
                <small class="form-text text-muted d-none js-ram-help"><?= htmlspecialchars(t('pf.model_ram')) ?></small>
            </div>
            <div class="form-group col-md-4">
                <label for="product-year"><?= htmlspecialchars(t('pf.release_year')) ?></label>
                <input<?= mi_eg((string)date('Y')) ?> id="product-year" class="form-control" type="number" name="release_year" min="1990" max="<?= (int)date('Y') + 1 ?>">
            </div>
            <div class="form-group col-md-8">
                <label for="product-generation"><?= htmlspecialchars(t('v.generation')) ?></label>
                <input<?= mi_eg('Zen 3') ?> id="product-generation" class="form-control" name="generation" maxlength="100">
            </div>
            <div class="form-group col-md-4">
                <span class="mi-field-label"><?= htmlspecialchars(t('v.status')) ?></span>
                <div class="custom-control custom-checkbox mi-product-active-switch">
                    <input id="product-active" class="custom-control-input" type="checkbox" name="is_active" value="1" checked>
                    <label class="custom-control-label" for="product-active"><?= htmlspecialchars(t('v.active')) ?></label>
                </div>
            </div>
            <div class="form-group col-12">
                <label for="product-full-name"><?= htmlspecialchars(t('v.full_name')) ?></label>
                <input<?= mi_eg(t('pf.auto')) ?> id="product-full-name" class="form-control" name="full_name" maxlength="255">
            </div>
            <div class="form-group col-12 mb-0">
                <label for="product-slug"><?= htmlspecialchars(t('v.slug')) ?></label>
                <input<?= mi_eg(t('pf.auto')) ?> id="product-slug" class="form-control" name="slug" maxlength="190">
                <small class="form-text text-muted"><?= htmlspecialchars(t('pf.auto_help')) ?></small>
            </div>
        </div>
    </div>
    <div class="tab-pane" id="product-tab-spec" role="tabpanel">
        <div class="alert alert-warning d-none" id="product-linked" data-text="<?= htmlspecialchars(t('pf.linked')) ?>"></div>
        <?php require ROOT_PATH . '/app/Views/admin/_product-spec.php'; ?>
        <div class="form-group mb-0">
            <label for="product-spec-summary"><?= htmlspecialchars(t('v.key_specification')) ?></label>
            <textarea<?= mi_eg(t('pf.auto')) ?> id="product-spec-summary" class="form-control" name="spec_summary" rows="2"></textarea>
        </div>
    </div>
    <div class="tab-pane" id="product-tab-picture" role="tabpanel">
        <div class="d-none" id="product-current-picture-row"><div class="d-flex align-items-center mb-3">
            <span class="mr-3" id="product-current-picture"></span><small class="text-muted"><?= htmlspecialchars(t('md.picture_current')) ?></small>
        </div></div>
        <div class="form-row">
            <div class="form-group col-md-6">
                <label for="product-picture"><?= htmlspecialchars(t('md.picture_new')) ?></label>
                <input id="product-picture" class="dropify" type="file" name="picture" accept="image/jpeg,image/png,image/webp" data-height="170" data-max-file-size="3M" data-allowed-file-extensions="jpg jpeg png webp" data-needs="#product-picture-meta">
                <small class="form-text text-muted"><?= htmlspecialchars(t('md.picture_rules')) ?></small>
            </div>
            <div class="col-md-6" id="product-picture-meta">
                <div class="form-group"><label for="product-picture-source"><?= htmlspecialchars(t('md.source_name')) ?><?= mi_req() ?></label>
                    <input<?= mi_eg(t('ph.picture_source')) ?> id="product-picture-source" class="form-control" name="source_name" maxlength="120" data-needed data-autofill="<?= htmlspecialchars(t('pf.auto_source')) ?>"></div>
                <div class="form-group"><label for="product-picture-license"><?= htmlspecialchars(t('md.license')) ?><?= mi_req() ?></label>
                    <input<?= mi_eg(t('ph.license')) ?> id="product-picture-license" class="form-control" name="license_note" maxlength="120" data-needed data-autofill="<?= htmlspecialchars(t('pf.auto_license')) ?>">
                    <small class="form-text text-muted"><?= htmlspecialchars(t('pf.auto_credit_note')) ?></small></div>
                <div class="form-group mb-0"><label for="product-picture-url"><?= htmlspecialchars(t('md.source_url')) ?></label>
                    <input<?= mi_eg('https://maker.example.com/photo') ?> id="product-picture-url" class="form-control" type="url" name="source_url" maxlength="500"></div>
            </div>
        </div>
        <div class="form-group mb-0">
            <label for="product-image-path"><?= htmlspecialchars(t('v.image_path')) ?></label>
            <input<?= mi_eg('assets/products/slug_1.jpg') ?> id="product-image-path" class="form-control" name="image_path" maxlength="255">
        </div>
        <p class="d-none mt-3 mb-0" id="product-pictures-more"><?php // slots 2 to 5 and removal; a new tab, so what is typed here stays ?>
            <a id="product-pictures-link" href="#" target="_blank" rel="noopener" data-base="<?= $base ?>/admin/products/"><i class="fas fa-images mr-2"></i><?= htmlspecialchars(t('md.pictures_more', ['n' => \App\Services\Catalog\ImageImport::MAX_SLOTS])) ?></a>
        </p>
    </div>
    </div>
<?= mi_modal_close('<button id="product-form-submit-label" class="btn btn-primary" type="submit"><i class="fas fa-save mr-2"></i>' . htmlspecialchars(t('v.save_product')) . '</button>') ?>
<?php if (!empty($old)): // a refused save: the window opens again with what was typed ?>
<div id="product-old" class="d-none" data-record="<?= htmlspecialchars((string)json_encode($old['record'], JSON_UNESCAPED_UNICODE)) ?>" data-errors="<?= htmlspecialchars((string)json_encode($old['errors'], JSON_UNESCAPED_UNICODE)) ?>"></div>
<?php endif; ?>
<?php endif; ?>

<form id="products-filters" class="card mi-admin-card mi-filter-card mb-3 js-datatable-filters" data-target="#products-table">
    <div class="card-header">
        <h2><?= htmlspecialchars(t('v.filters')) ?></h2>
    </div>
    <div class="card-body">
        <div class="form-row align-items-end">
            <div class="form-group col-lg-2 col-md-3">
                <label for="products-filter-category"><?= htmlspecialchars(t('v.category')) ?></label>
                <select id="products-filter-category" class="form-control" name="category_id">
                    <option value=""><?= htmlspecialchars(t('v.all')) ?></option>
                    <?php foreach($categories as $category): ?><option value="<?= (int)$category['id'] ?>"><?= htmlspecialchars((string)$category['name']) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="form-group col-lg-2 col-md-3">
                <label for="products-filter-brand"><?= htmlspecialchars(t('v.brand')) ?></label>
                <select id="products-filter-brand" class="form-control" name="brand_id">
                    <option value=""><?= htmlspecialchars(t('v.all')) ?></option>
                    <?php foreach($brands as $brand): ?><option value="<?= (int)$brand['id'] ?>"><?= htmlspecialchars((string)$brand['name']) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="form-group col-lg-2 col-md-3">
                <label for="products-filter-active"><?= htmlspecialchars(t('v.status')) ?></label>
                <select id="products-filter-active" class="form-control" name="active">
                    <option value=""><?= htmlspecialchars(t('v.all')) ?></option>
                    <option value="1"<?= ($_GET['active'] ?? '') === '1' ? ' selected' : '' ?>><?= htmlspecialchars(t('v.active')) ?></option>
                    <option value="0"><?= htmlspecialchars(t('v.inactive')) ?></option>
                </select>
            </div>
            <div class="form-group col-lg-3 col-md-3">
                <label for="products-filter-complete"><?= htmlspecialchars(t('pf.completeness')) ?></label>
                <select id="products-filter-complete" class="form-control" name="complete">
                    <option value=""><?= htmlspecialchars(t('v.all')) ?></option>
                    <option value="no"<?= ($_GET['complete'] ?? '') === 'no' ? ' selected' : '' ?>><?= htmlspecialchars(t('pf.complete.no')) ?></option>
                    <option value="yes"><?= htmlspecialchars(t('pf.complete.yes')) ?></option>
                </select>
            </div>
            <div class="form-group col-lg-3 col-md-12">
                <button class="btn btn-primary btn-block" type="submit">
                    <i class="fas fa-filter mr-2"></i><?= htmlspecialchars(t('v.apply_filters')) ?>
                </button>
            </div>
        </div>
    </div>
</form>

<div class="card mi-table-card">
    <div class="card-header mi-products-table-header">
        <div>
            <h2><?= htmlspecialchars(t('v.product_master')) ?></h2>
            <p><?= htmlspecialchars(t('v.search_filter_edit_and_activate_cano')) ?></p>
        </div>
    </div>
    <div class="table-responsive">
        <table id="products-table" class="table table-hover mi-admin-table mb-0 js-server-data-table" data-source-url="<?= $base ?>/admin/products/data" data-filters="#products-filters" data-page-length="25">
            <thead>
                <tr><th><?= htmlspecialchars(t('v.product')) ?></th><th><?= htmlspecialchars(t('v.brand')) ?></th><th><?= htmlspecialchars(t('v.category')) ?></th><th><?= htmlspecialchars(t('v.key_specification_2')) ?></th><th><?= htmlspecialchars(t('v.market_data')) ?></th><th><?= htmlspecialchars(t('v.status')) ?></th><th data-orderable="false"><?= htmlspecialchars(t('v.action')) ?></th></tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>
</div>
