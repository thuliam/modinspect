<?php
$filters=$filters ?? [];
$summary=$summary ?? ['by_dataset'=>[],'status_totals'=>[]];
$batchOptions=$batch_options ?? [];
$selected=function(string $name,string $value) use ($filters): string { return (string)($filters[$name] ?? '') === $value ? 'selected' : ''; };
$realPending=(int)($summary['by_dataset']['REAL']['pending'] ?? 0);
$mockPending=(int)($summary['by_dataset']['MOCK_TEST']['pending'] ?? 0);
$approved=(int)($summary['status_totals']['approved'] ?? 0);
$rejected=(int)($summary['status_totals']['rejected'] ?? 0);
$excluded=(int)($summary['status_totals']['excluded'] ?? 0);
$moreOpen = ($filters['import_run'] ?? '') !== '' || ($filters['dataset'] ?? 'REAL') !== 'REAL' || ($filters['status'] ?? 'pending') !== 'pending' || ($filters['lane'] ?? '') !== '' || ($filters['provenance'] ?? '') !== '' || ($filters['run_id'] ?? '') !== '' || !empty($filters['source_id']);
$activeBatch=null;
foreach($batchOptions as $batchOption){ if((string)($filters['run_id'] ?? '') === (string)($batchOption['value'] ?? '')) $activeBatch=$batchOption; }
?>
<?php ob_start(); ?><?= htmlspecialchars(t('v.review_queue')) ?><?php $dxT = ob_get_clean(); ob_start(); ?><?= htmlspecialchars(t('v.human_review_console_defaults_to_rea')) ?><?php $dxD = ob_get_clean(); ob_start(); ?><a class="btn btn-outline-primary" href="<?= $base ?>/admin/review-by-model"><i class="fas fa-layer-group mr-2"></i><?= htmlspecialchars(t('review.bymodel.title')) ?></a><a class="btn btn-outline-primary ml-2" href="<?= $base ?>/admin/review-analytics"><i class="fas fa-chart-bar mr-2"></i><?= htmlspecialchars(t('v.review_analytics')) ?></a><a class="btn btn-outline-secondary ml-2" href="<?= $base ?>/admin/review-queue/export"><i class="fas fa-file-csv mr-2"></i><?= htmlspecialchars(t('review.export')) ?></a><?php $dxA = ob_get_clean(); ?>
<?= mi_page_header($base, array (  0 => 'Market Data',), $dxT, $dxD, $dxA) ?>

<?php // LS-93 B1: the counts as one line of small buttons, so the list starts on the first screen
$otherPending = (int) ($summary['by_dataset']['UNKNOWN']['pending'] ?? 0); // LS-21: candidates from sources that are neither REAL nor MOCK/TEST are hidden by the default REAL filter
$chips = [['REAL', t('review.pending_real'), $realPending, 'warning'], ['MOCK_TEST', t('review.pending_test'), $mockPending, 'secondary']];
if ($otherPending > 0) { $chips[] = ['UNKNOWN', t('review.pending_other'), $otherPending, 'info']; } ?>
<div class="d-flex flex-wrap align-items-center mb-2">
    <?php foreach ($chips as [$set, $label, $count, $tone]): ?><a class="btn btn-sm btn-outline-secondary mr-2 mb-1" href="<?= $base ?>/admin/review-queue?dataset=<?= $set ?>&status=pending"><?= htmlspecialchars($label) ?> <span class="badge badge-<?= $tone ?> ml-1"><?= $count ?></span></a><?php endforeach; ?>
    <small class="text-muted mb-1 ml-auto"><?= htmlspecialchars(t('v.approved')) ?> <?= $approved ?> · <?= htmlspecialchars(t('v.rejected_2')) ?> <?= $rejected ?> · <?= htmlspecialchars(t('v.excluded_2')) ?> <?= $excluded ?></small>
</div>
<form id="review-filters" class="review-filter-panel js-datatable-filters" data-target="#review-table" method="get" action="<?= $base ?>/admin/review-queue">
    <label><?= htmlspecialchars(t('review.impact')) ?>
        <select name="impact">
            <option value="" <?= $selected('impact','') ?>><?= htmlspecialchars(t('review.impact.all')) ?></option>
            <option value="price" <?= $selected('impact','price') ?>><?= htmlspecialchars(t('review.impact.price')) ?></option>
            <option value="first_price" <?= $selected('impact','first_price') ?>><?= htmlspecialchars(t('review.impact.first_price')) ?></option>
        </select>
    </label>
    <label><?= htmlspecialchars(t('review.signal')) ?>
        <select name="signal">
            <option value="" <?= $selected('signal','') ?>><?= htmlspecialchars(t('review.signal.all')) ?></option>
            <?php foreach(['clean','mismatch','multi_model','whole_pc','attr','old','duplicate'] as $value): ?><option value="<?= $value ?>" <?= $selected('signal',$value) ?>><?= htmlspecialchars(t('review.signal.'.$value)) ?></option><?php endforeach; ?>
        </select>
    </label>
    <label><?= htmlspecialchars(t('v.product')) ?>
        <select name="product_id"><option value=""><?= htmlspecialchars(t('v.all_products')) ?></option><?php foreach($products as $product): ?><option value="<?= (int)$product['id'] ?>" <?= (int)($filters['product_id'] ?? 0)===(int)$product['id'] ? 'selected' : '' ?>><?= htmlspecialchars((string)$product['full_name']) ?></option><?php endforeach; ?></select>
    </label>
    <div class="review-filter-actions">
        <button class="btn btn-primary" type="submit"><?= htmlspecialchars(t('v.apply')) ?></button>
        <a class="btn btn-outline-secondary" href="<?= $base ?>/admin/review-queue"><?= htmlspecialchars(t('v.reset')) ?></a>
        <button class="btn btn-link text-nowrap" type="button" data-toggle="collapse" data-target="#review-more" aria-expanded="<?= $moreOpen ? 'true' : 'false' ?>" aria-controls="review-more"><?= htmlspecialchars(t('review.more_filters')) ?></button>
    </div>
    <div class="collapse review-filter-more<?= $moreOpen ? ' show' : '' ?>" id="review-more">
    <div class="review-filter-grid">
    <label><?= htmlspecialchars(t('review.import_run')) ?>
        <select name="import_run">
            <option value=""><?= htmlspecialchars(t('review.import_run.all')) ?></option>
            <?php foreach(($import_runs ?? []) as $run): ?><option value="<?= htmlspecialchars($run['run_id']) ?>" <?= $selected('import_run',$run['run_id']) ?>><?= htmlspecialchars($run['run_id'].' ('.(int)$run['count'].')') ?></option><?php endforeach; ?>
        </select>
    </label>
    <label><?= htmlspecialchars(t('v.dataset')) ?>
        <select name="dataset">
            <option value="REAL" <?= $selected('dataset','REAL') ?>><?= htmlspecialchars(t('v.real')) ?></option>
            <option value="MOCK_TEST" <?= $selected('dataset','MOCK_TEST') ?>><?= htmlspecialchars(t('v.mock_test')) ?></option>
            <option value="UNKNOWN" <?= $selected('dataset','UNKNOWN') ?>><?= htmlspecialchars(t('v.unknown')) ?></option>
            <option value="ALL" <?= $selected('dataset','ALL') ?>><?= htmlspecialchars(t('v.all_datasets')) ?></option>
        </select>
    </label>
    <label><?= htmlspecialchars(t('v.status')) ?>
        <select name="status">
            <?php foreach(['pending'=>t('v.pending'),'approved'=>t('v.approved'),'rejected'=>t('v.rejected_2'),'excluded'=>t('v.excluded_2'),'all'=>t('v.all_statuses')] as $value=>$label): ?><option value="<?= $value ?>" <?= $selected('status',$value) ?>><?= $label ?></option><?php endforeach; ?>
        </select>
    </label>
    <label><?= htmlspecialchars(t('v.validation')) ?>
        <select name="lane"><option value=""><?= htmlspecialchars(t('v.all_lanes')) ?></option><?php foreach(['amber'=>t('v.amber_2'),'green'=>t('v.green'),'red'=>t('v.red_2')] as $value=>$label): ?><option value="<?= $value ?>" <?= $selected('lane',$value) ?>><?= $label ?></option><?php endforeach; ?></select>
    </label>
    <label><?= htmlspecialchars(t('v.provenance')) ?>
        <select name="provenance"><option value=""><?= htmlspecialchars(t('v.all_provenance')) ?></option><?php foreach(['LISTING_LEVEL'=>t('v.listing_level'),'SEARCH_RESULT_LEVEL'=>t('v.search_result_level'),'GENERIC_SOURCE'=>t('v.generic_source')] as $value=>$label): ?><option value="<?= $value ?>" <?= $selected('provenance',$value) ?>><?= $label ?></option><?php endforeach; ?></select>
    </label>
    <label><?= htmlspecialchars(t('v.batch_run')) ?>
        <select name="run_id">
            <option value=""><?= htmlspecialchars(t('v.all_batches_runs')) ?></option>
            <?php foreach($batchOptions as $batchOption): ?>
                <?php $batchValue=(string)($batchOption['value'] ?? ''); $batchRun=(string)($batchOption['run_id'] ?? ''); $batchText=(string)($batchOption['label'] ?? t('v.review_batch')).' - '.(int)($batchOption['count'] ?? 0).($batchRun!=='' ? ' / '.$batchRun : ''); ?>
                <option value="<?= htmlspecialchars($batchValue) ?>" <?= $selected('run_id',$batchValue) ?>><?= htmlspecialchars($batchText) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label><?= htmlspecialchars(t('v.source')) ?>
        <select name="source_id"><option value=""><?= htmlspecialchars(t('v.all_sources')) ?></option><?php foreach($sources as $source): ?><option value="<?= (int)$source['id'] ?>" <?= (int)($filters['source_id'] ?? 0)===(int)$source['id'] ? 'selected' : '' ?>><?= htmlspecialchars((string)$source['name']) ?></option><?php endforeach; ?></select>
    </label>
    </div>
    </div>
</form>

<?php if($activeBatch): ?>
    <div class="review-range">
        <span><?= htmlspecialchars((string)($activeBatch['label'] ?? t('v.review_batch'))) ?></span>
        <span><?= (int)($activeBatch['count'] ?? 0) ?> <?= htmlspecialchars(t('v.records')) ?><?= !empty($activeBatch['run_id']) ? ' / '.htmlspecialchars((string)$activeBatch['run_id']) : '' ?></span>
    </div>
<?php endif; ?>

<div class="card mi-table-card">
<?php $canBulk = !empty($can_decide); ?>
    <div class="card-header d-flex flex-wrap align-items-center justify-content-between">
        <h2><?= htmlspecialchars(t('v.review_records')) ?></h2>
    <?php if ($canBulk): ?>
        <form class="js-bulk-review d-flex flex-wrap align-items-center" method="post" action="<?= $base ?>/admin/review-queue/bulk" data-table="#review-table" data-empty="<?= htmlspecialchars(t('review.bulk.none')) ?>" title="<?= htmlspecialchars(t('review.bulk.pick', ['n' => \App\Services\Review\BulkReview::MAX_ROWS])) ?>">
            <input type="hidden" name="_token" value="<?= htmlspecialchars(\App\Core\Csrf::token()) ?>">
            <input type="hidden" name="ids" value="">
            <input type="hidden" name="return_to" value="<?= htmlspecialchars('/admin/review-queue' . ($_GET ? '?' . http_build_query($_GET) : '')) ?>">
            <button class="btn btn-sm btn-success mr-1" type="submit" name="decision" value="approved"><?= htmlspecialchars(t('review.bulk.approved')) ?></button>
            <button class="btn btn-sm btn-outline-danger mr-1" type="submit" name="decision" value="rejected"><?= htmlspecialchars(t('review.bulk.rejected')) ?></button>
            <button class="btn btn-sm btn-outline-secondary" type="submit" name="decision" value="excluded"><?= htmlspecialchars(t('review.bulk.excluded')) ?></button>
        </form>
    <?php endif; ?>
    </div>
    <div class="table-responsive">
        <table id="review-table" class="table table-hover mi-admin-table mb-0 js-server-data-table" data-source-url="<?= $base ?>/admin/review-queue/data" data-filters="#review-filters" data-page-length="25"<?= $canBulk ? ' data-bulk-form="1"' : '' ?>>
            <thead><tr><?php if ($canBulk): ?><th data-orderable="false"><input type="checkbox" class="js-select-page" aria-label="<?= htmlspecialchars(t('review.pick_page')) ?>" title="<?= htmlspecialchars(t('review.pick_page')) ?>"></th><?php endif; ?><th><?= htmlspecialchars(t('v.review_item')) ?></th><th data-orderable="false"><?= htmlspecialchars(t('v.product')) ?></th><th><?= htmlspecialchars(t('v.price')) ?></th><th data-orderable="false"><?= htmlspecialchars(t('v.provenance')) ?></th><th><?= htmlspecialchars(t('v.date')) ?></th><th data-orderable="false"><?= htmlspecialchars(t('v.action')) ?></th></tr></thead>
            <tbody></tbody>
        </table>
    </div>
</div>
