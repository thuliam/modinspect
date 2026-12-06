<?php
$authz = new App\Services\Auth\AuthorizationService();
$canCorrect = $authz->can($auth_user ?? null, 'review.correct');
$canDecide = $authz->can($auth_user ?? null, 'review.decide');
$o = $observation;
$final = $o['final_values'] ?? [];
$productNames = array_column($products, 'full_name', 'id');
$finalProductName = $productNames[(int)($final['product_id'] ?? $o['product_id'])] ?? $o['full_name'];
$lane = strtolower((string)($o['lane'] ?? 'unknown'));
$isPending = (string)$o['verified_status'] === 'pending';
$sourceUrl = (string)($o['source_url_encrypted'] ?? '');
$hasSourceLink = preg_match('#^https?://#i', $sourceUrl) === 1;
$priceLabel = (string)($o['price_type'] ?? 'asking') === 'sold' ? t('v.sold_final_price') : t('v.listing_asking_price');
$backPath = $back_path ?? '/admin/review-queue';
$currentPath = '/admin/review/' . (int)$o['id'] . '?return_to=' . rawurlencode($backPath);
$cursor = $cursor ?? null;
$rowUrl = static fn(int $id): string => $base . '/admin/review/' . $id . '?return_to=' . rawurlencode($backPath);
$showDecide = $isPending && $canDecide;
$renderValue = function (mixed $value): string {
    if ($value === null || $value === '') return \App\Core\Lang::status('unknown');
    return \App\Core\Lang::status((string)$value);
};
$evidenceMetadata = function (string $excerpt): array {
    $fields = [];
    foreach (preg_split('/\R/', $excerpt) ?: [] as $line) {
        if (!str_contains($line, '=')) continue;
        [$key, $value] = array_map('trim', explode('=', $line, 2));
        if ($key !== '') $fields[strtoupper($key)] = $value;
    }
    return $fields;
};
$categoryIcon = function (string $category): string {
    return match (strtolower($category)) {
        'cpu' => 'fa-microchip',
        'gpu' => 'fa-tv',
        'motherboard' => 'fa-server',
        'ram' => 'fa-memory',
        'storage' => 'fa-hdd',
        'psu' => 'fa-plug',
        'cooling' => 'fa-snowflake',
        default => 'fa-cube',
    };
};
$productImagePath = trim((string)($o['product_image_path'] ?? ''));
$productImageUrl = $productImagePath !== '' && is_file(ROOT_PATH . '/public/' . ltrim($productImagePath, '/')) ? $base . '/' . ltrim($productImagePath, '/') : null;
$productIcon = $categoryIcon((string)($o['category_slug'] ?? ''));
$resolutionDiagnostic = $o['resolution_diagnostic'] ?? null;
$resolutionConfidenceLabel = is_array($resolutionDiagnostic) && isset($resolutionDiagnostic['confidence'])
    ? number_format((float)$resolutionDiagnostic['confidence'] * 100, 1) . '%'
    : 'unknown';
$displayTitle = (string)($o['display_title'] ?? $o['raw_title'] ?? '-');
$extractedDisplayTitle = (string)($o['extracted_display_title'] ?? $o['extracted_data_map']['product_name'] ?? $o['extracted_data_map']['product'] ?? $displayTitle);
// LS-97: on a flagged row (names the wrong model or two or more models), show the full listing text as stored, with the importer's doubling collapsed
$warningCodes = array_column($o['warning_items'] ?? [], 'code');
$isFlaggedRow = array_intersect($warningCodes, [\App\Services\Review\RowWarnings::WHOLE_PC, \App\Services\Review\RowWarnings::MULTI_MODEL, \App\Services\Review\RowWarnings::MODEL_MISMATCH]) !== [];
$fullListingText = \App\Services\Research\OwnerIntakeDeduper::undouble((string)($o['raw_title'] ?? ''));
// LS-100: deterministic inspection signals read from the full listing text (warranty / box / condition / receipt / hand)
$signals = \App\Services\Review\ListingSignals::detect($fullListingText, $o);
$provenanceQuality = is_array($o['provenance_quality'] ?? null) ? $o['provenance_quality'] : [
    'label' => 'GENERIC SOURCE',
    'quality' => 'GENERIC_SOURCE',
    'reason' => 'Source is known, but no exact listing/result item reference is available.',
    'fields' => [],
];
$provenanceFields = is_array($provenanceQuality['fields'] ?? null) ? $provenanceQuality['fields'] : [];
$evidenceFields = $evidenceMetadata((string)($o['excerpt'] ?? ''));
?>
<?php ob_start(); ?><a class="btn btn-outline-secondary" href="<?= $base . htmlspecialchars($backPath) ?>"><i class="fas fa-arrow-left mr-2"></i><?= htmlspecialchars(t('v.back_to_queue')) ?></a><?php $dxA = ob_get_clean(); ?>
<?= mi_page_header($base, ['Human Review Detail'], htmlspecialchars((string)$finalProductName), '', $dxA) ?>

<section class="review-detail-summary">
    <div class="review-summary-image-block">
        <div class="review-thumb review-thumb-lg" aria-hidden="true">
            <?php if ($productImageUrl): ?>
                <img src="<?= htmlspecialchars($productImageUrl) ?>" alt="">
            <?php else: ?>
                <i class="fas <?= htmlspecialchars($productIcon) ?>"></i>
            <?php endif; ?>
        </div>
        <small><?= htmlspecialchars(t('v.product_master_image')) ?></small>
    </div>
    <div>
        <span class="dataset-badge dataset-<?= strtolower((string)$o['dataset_label']) ?>"><?= htmlspecialchars(\App\Core\Lang::status((string)$o['dataset_label'])) ?></span>
        <span class="lane-badge lane-<?= htmlspecialchars($lane) ?> mt-2"><?= htmlspecialchars(\App\Core\Lang::status($lane)) ?></span>
        <span class="mi-status-badge mi-status-<?= htmlspecialchars((string)$o['verified_status']) ?> mt-2"><?= htmlspecialchars(\App\Core\Lang::status((string)$o['verified_status'])) ?></span>
        <?php if (!empty($o['review_purpose'])): ?><small><?= htmlspecialchars(\App\Core\Lang::status((string)$o['review_purpose'])) ?></small><?php endif; ?>
        <?php if (!empty($o['review_run_id'])): ?><small><?= htmlspecialchars((string)$o['review_run_id']) ?></small><?php endif; ?>
    </div>
    <div>
        <h2><?= htmlspecialchars((string)$finalProductName) ?></h2>
        <p><?= htmlspecialchars(t('v.matched_to_product_master')) ?><?= (int)($final['product_id'] ?? $o['product_id']) ?></p>
    </div>
    <div class="review-detail-price">
        <b>&#3647;<?= number_format((float)($final['price'] ?? $o['display_price'])) ?></b>
        <span><?= htmlspecialchars($priceLabel) ?></span>
    </div>
    <dl>
        <div><dt><?= htmlspecialchars(t('v.source')) ?></dt><dd><?= htmlspecialchars((string)($o['source_name'] ?? t('v.unknown_source'))) ?></dd></div>
        <div><dt><?= htmlspecialchars(t('v.observed')) ?></dt><dd><?= htmlspecialchars((string)($final['observed_at'] ?? $o['observed_at'] ?? '-')) ?></dd></div>
        <div><dt><?= htmlspecialchars(t('v.observation')) ?></dt><dd>#<?= (int)$o['id'] ?></dd></div>
    </dl>
</section>

<div class="review-detail-workspace">
    <div class="review-detail-main">
        <section class="review-panel">
            <span class="eyebrow"><?= htmlspecialchars(t('v.b_original_market_evidence')) ?></span>
            <p class="review-evidence-title"><?= htmlspecialchars($displayTitle) ?></p>
            <?php if (!empty($o['title_was_normalized'])): ?>
                <div class="review-green-note"><?= htmlspecialchars(t('v.display_title_excludes_known_modinsp')) ?></div>
            <?php endif; ?>
            <?php if ($isFlaggedRow && $fullListingText !== '' && $fullListingText !== $displayTitle): ?>
                <div class="review-decision-alert">
                    <strong><?= htmlspecialchars(t('review.full_listing_text')) ?></strong>
                    <p class="mb-0"><?= htmlspecialchars($fullListingText) ?></p>
                </div>
            <?php endif; ?>
            <div class="review-evidence-meta">
                <div>
                    <span><?= htmlspecialchars(t('v.source')) ?></span>
                    <b><?= htmlspecialchars((string)($o['source_name'] ?? t('v.unknown_source'))) ?></b>
                </div>
                <div>
                    <span><?= htmlspecialchars(t('v.observed')) ?></span>
                    <b><?= htmlspecialchars((string)($final['observed_at'] ?? $o['observed_at'] ?? '-')) ?></b>
                </div>
                <div>
                    <span><?= htmlspecialchars(t('v.captured_price')) ?></span>
                    <b>&#3647;<?= number_format((float)$o['display_price']) ?></b>
                    <small><?= htmlspecialchars($priceLabel) ?></small>
                </div>
                <div>
                    <span><?= htmlspecialchars(t('v.price_text')) ?></span>
                    <b><?= htmlspecialchars($renderValue($o['raw_price_text'] ?? null)) ?></b>
                </div>
            </div>
            <?php // LS-100: inspection checklist — signals read from the full listing text, with evidence and one-click fix-to-match (v2) ?>
            <div class="review-inspection-check mt-3">
                <strong><?= htmlspecialchars(t('review.signal.heading')) ?></strong>
                <small class="d-block text-muted mb-2"><?= htmlspecialchars(t('review.signal.subhead')) ?></small>
                <ul class="list-unstyled mb-0">
                    <?php foreach ($signals as $sig):
                        $present = $sig['present'];
                        $icon = $present === true ? 'fa-check-circle text-success' : ($present === false ? 'fa-times-circle text-muted' : 'fa-minus text-muted');
                        $statusText = $present === true ? t('review.signal.found') : ($present === false ? t('review.signal.denied') : t('review.signal.not_mentioned'));
                    ?>
                    <li class="d-flex align-items-start py-2 border-top">
                        <i class="fas <?= $icon ?> mt-1 mr-2" aria-hidden="true"></i>
                        <div class="flex-grow-1">
                            <b><?= htmlspecialchars(t('review.signal.' . $sig['key'])) ?></b>
                            <span class="text-muted">— <?= htmlspecialchars($statusText) ?></span>
                            <?php if (!empty($sig['evidence'])): ?><div><small>&ldquo;<?= htmlspecialchars($sig['evidence']) ?>&rdquo;</small></div><?php endif; ?>
                            <?php if ($sig['mismatch']): ?>
                                <span class="badge badge-warning mi-badge-wrap mt-1"><i class="fas fa-exclamation-triangle mr-1" aria-hidden="true"></i><?= htmlspecialchars(t('review.signal.map_mismatch')) ?> (<?= htmlspecialchars(t('review.signal.recorded')) ?>: <?= ($sig['stored'] !== null && $sig['stored'] !== '') ? htmlspecialchars(\App\Core\Lang::status((string)$sig['stored'])) : htmlspecialchars(t('review.signal.recorded_empty')) ?>)</span>
                            <?php endif; ?>
                        </div>
                        <?php if ($sig['mismatch'] && $isPending && $canCorrect && $sig['field']): ?>
                            <?php if ($sig['applicable']): ?>
                                <form method="post" action="<?= $base ?>/admin/review-queue/correction" class="ml-2 mb-0 flex-shrink-0">
                                    <input type="hidden" name="_token" value="<?= htmlspecialchars(\App\Core\Csrf::token()) ?>">
                                    <input type="hidden" name="observation_id" value="<?= (int)$o['id'] ?>">
                                    <input type="hidden" name="return_to" value="<?= htmlspecialchars($currentPath) ?>">
                                    <input type="hidden" name="field_name" value="<?= htmlspecialchars((string)$sig['field']) ?>">
                                    <input type="hidden" name="corrected_value" value="<?= htmlspecialchars((string)$sig['value']) ?>">
                                    <input type="hidden" name="reason" value="<?= htmlspecialchars(t('review.signal.reason') . ': ' . (string)$sig['evidence']) ?>">
                                    <button type="submit" class="btn btn-sm btn-success"><i class="fas fa-check mr-1" aria-hidden="true"></i><?= htmlspecialchars(t('review.signal.apply')) ?> &middot; <?= $sig['key'] === 'warranty' ? (int)$sig['value'] . ' ' . htmlspecialchars(t('v.warranty_months')) : htmlspecialchars(\App\Core\Lang::status((string)$sig['value'])) ?></button>
                                </form>
                            <?php elseif ($sig['field'] === 'warranty_months'): ?>
                                <form method="post" action="<?= $base ?>/admin/review-queue/correction" class="form-inline ml-2 mb-0 flex-shrink-0">
                                    <input type="hidden" name="_token" value="<?= htmlspecialchars(\App\Core\Csrf::token()) ?>">
                                    <input type="hidden" name="observation_id" value="<?= (int)$o['id'] ?>">
                                    <input type="hidden" name="return_to" value="<?= htmlspecialchars($currentPath) ?>">
                                    <input type="hidden" name="field_name" value="warranty_months">
                                    <input type="hidden" name="reason" value="<?= htmlspecialchars(t('review.signal.reason') . ': ' . (string)$sig['evidence']) ?>">
                                    <input type="number" name="corrected_value" class="form-control form-control-sm mr-1" min="0" max="120" placeholder="<?= htmlspecialchars(t('review.signal.warranty_input')) ?>" aria-label="<?= htmlspecialchars(t('review.signal.warranty_input')) ?>" required>
                                    <button type="submit" class="btn btn-sm btn-outline-primary"><?= htmlspecialchars(t('review.signal.save')) ?></button>
                                </form>
                            <?php endif; ?>
                        <?php endif; ?>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <div class="<?= ($provenanceQuality['quality'] ?? '') === 'LISTING_LEVEL' ? 'review-green-note' : 'review-decision-alert' ?>">
                <strong><?= htmlspecialchars(t('v.provenance_2')) ?> <?= htmlspecialchars(\App\Core\Lang::status((string)($provenanceQuality['quality'] ?? 'GENERIC_SOURCE'))) ?></strong>
                <?php if (($provenanceQuality['quality'] ?? '') === 'SEARCH_RESULT_LEVEL'): ?>
                    <p><?= htmlspecialchars(t('v.x72e0f748')) ?></p>
                <?php else: ?>
                    <p><?= htmlspecialchars(\App\Core\Lang::message((string)($provenanceQuality['reason'] ?? ''))) ?></p>
                <?php endif; ?>
                <?php if (!empty($provenanceFields['source_item_id']) || !empty($provenanceFields['merchant'])): ?>
                    <small><?= htmlspecialchars(trim(implode(' / ', array_filter([
                        !empty($provenanceFields['source_item_id']) ? 'item ' . $provenanceFields['source_item_id'] : null,
                        !empty($provenanceFields['merchant']) ? (string)$provenanceFields['merchant'] : null,
                    ])))) ?></small>
                <?php endif; ?>
                <?php if (!empty($o['review_purpose']) || !empty($o['review_run_id'])): ?>
                    <small><?= htmlspecialchars(trim(implode(' / ', array_filter([
                        !empty($o['review_purpose']) ? \App\Core\Lang::status((string)$o['review_purpose']) : null,
                        !empty($o['review_run_id']) ? 'run ' . (string)$o['review_run_id'] : null,
                    ])))) ?></small>
                <?php endif; ?>
            </div>
            <div class="review-source-row">
                <span><?= htmlspecialchars(t('misc.source_reference')) ?> <code><?= htmlspecialchars(substr((string)($o['external_reference_hash'] ?? ''), 0, 16) ?: '-') ?></code></span>
                <?php if ($hasSourceLink): ?>
                    <a class="btn btn-primary" href="<?= htmlspecialchars($sourceUrl) ?>" target="_blank" rel="noopener noreferrer"><i class="fas fa-external-link-alt mr-2"></i><?= htmlspecialchars(t('v.open_source')) ?></a>
                <?php else: ?>
                    <button class="btn btn-outline-secondary disabled-control" type="button" disabled><?= htmlspecialchars(t('v.source_link_unavailable')) ?></button>
                <?php endif; ?>
            </div>
        </section>

        <section class="review-panel">
            <span class="eyebrow"><?= htmlspecialchars(t('v.c_extraction_and_resolution')) ?></span>
            <dl class="review-definition-list">
                <div><dt><?= htmlspecialchars(t('v.extracted_product_title')) ?></dt><dd><?= htmlspecialchars($extractedDisplayTitle) ?></dd></div>
                <div><dt><?= htmlspecialchars(t('v.resolved_product_master')) ?></dt><dd><?= htmlspecialchars((string)$finalProductName) ?></dd></div>
                <div><dt><?= htmlspecialchars(t('v.extraction_confidence')) ?></dt><dd><?= number_format((float)($o['extraction_confidence'] ?? 0) * 100, 1) ?>%</dd></div>
                <div><dt><?= htmlspecialchars(t('v.stored_observation_confidence')) ?></dt><dd><?= number_format((float)($o['classification_confidence'] ?? 0), 1) ?>%</dd></div>
                <div><dt><?= htmlspecialchars(t('v.product_resolution_diagnostic')) ?></dt><dd><?= htmlspecialchars($resolutionConfidenceLabel) ?><?= is_array($resolutionDiagnostic) && !empty($resolutionDiagnostic['method']) ? ' / ' . htmlspecialchars((string)$resolutionDiagnostic['method']) : '' ?></dd></div>
                <div><dt><?= htmlspecialchars(t('v.validation_lane')) ?></dt><dd><span class="lane-badge lane-<?= htmlspecialchars($lane) ?>"><?= htmlspecialchars(\App\Core\Lang::status($lane)) ?></span></dd></div>
            </dl>
            <?php if (!empty($ram_facts)): require ROOT_PATH . '/app/Views/components/ram-facts.php'; endif; ?>
            <?php if (!empty($o['warning_items'])): ?>
                <div class="review-warning-list">
                    <?php foreach ($o['warning_items'] as $warning): ?>
                        <div>
                            <b><?= htmlspecialchars((string)$warning['label']) ?></b>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="review-green-note"><?= htmlspecialchars(t('v.no_critical_validation_warnings_huma')) ?></div>
            <?php endif; ?>
            <details class="review-tech-details">
                <summary><?= htmlspecialchars(t('v.advanced_technical_details')) ?></summary>
                <pre><?= htmlspecialchars(json_encode([
                    'reason_codes' => $o['reason_codes_list'] ?? [],
                    'rule_result' => $o['rule_result_data'] ?? [],
                    'resolution_diagnostic' => $o['resolution_diagnostic'] ?? null,
                    'provenance' => [
                        'quality' => $provenanceQuality['quality'] ?? null,
                        'source_search_url' => $evidenceFields['SOURCE_SEARCH_URL'] ?? null,
                        'source_listing_url' => $evidenceFields['SOURCE_LISTING_URL'] ?? null,
                        'source_item_id' => $evidenceFields['SOURCE_ITEM_ID'] ?? null,
                        'merchant' => $evidenceFields['MERCHANT'] ?? null,
                        'listing_title' => $evidenceFields['LISTING_TITLE'] ?? null,
                        'asking_price' => $evidenceFields['ASKING_PRICE'] ?? null,
                        'observed_at' => $evidenceFields['OBSERVED_AT'] ?? null,
                        'evidence_hash' => $evidenceFields['EVIDENCE_HASH'] ?? null,
                        'evidence_snapshot_json' => $evidenceFields['EVIDENCE_SNAPSHOT_JSON'] ?? null,
                    ],
                    'raw_title' => $o['raw_title'] ?? null,
                    'extracted_data' => $o['extracted_data_map'] ?? [],
                ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) ?></pre>
            </details>
        </section>
    </div>

    <aside class="review-decision-sidebar">
        <section class="review-panel review-decision-panel review-decision-card">
            <span class="eyebrow"><?= htmlspecialchars(t('v.e_review_decision')) ?></span>
            <?php if (!empty($o['warning_items'])): ?>
                <div class="review-decision-alert">
                    <strong><?= htmlspecialchars(\App\Core\Lang::status($lane)) ?> · <?= htmlspecialchars(t('v.attention')) ?></strong>
                    <?php foreach ($o['warning_items'] as $warning): ?>
                        <p><?= htmlspecialchars((string)$warning['label']) ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <?php if (!$isPending): ?>
                <div class="notice"><?= htmlspecialchars(t('v.decision_already_recorded')) ?> <?= htmlspecialchars(\App\Core\Lang::status((string)$o['verified_status'])) ?></div>
                <?php if ($canDecide && (string)$o['verified_status'] === 'approved'): ?>
                <?php $wi = $withdraw_impact ?? null; $wiMin = (int)($min_sample ?? 3); $wiMoney = static fn($v): string => $v === null ? '—' : '฿' . number_format((float)$v); ?>
                <?php if (is_array($wi)): ?>
                <div class="alert <?= !empty($wi['drops_below_min']) ? 'alert-danger' : 'alert-secondary' ?>">
                    <strong><?= htmlspecialchars(t('review.withdraw.impact.title')) ?></strong>
                    <?php if (empty($wi['was_counting'])): ?>
                        <div class="small mt-1"><?= htmlspecialchars(t('review.withdraw.impact.notcounting')) ?></div>
                    <?php else: ?>
                        <div class="mt-1">
                            <?= htmlspecialchars(t('review.withdraw.impact.current')) ?>: <strong><?= htmlspecialchars($wiMoney($wi['current_median'])) ?></strong>
                            &nbsp;&rarr;&nbsp;
                            <?= htmlspecialchars(t('review.withdraw.impact.after')) ?>: <strong><?= htmlspecialchars($wiMoney($wi['after_median'])) ?></strong>
                            &middot; <?= htmlspecialchars(t('review.withdraw.impact.samples')) ?>: <?= (int)$wi['current_sample'] ?> &rarr; <?= (int)$wi['after_sample'] ?>
                        </div>
                        <?php if (!empty($wi['drops_below_min'])): ?>
                            <div class="small mt-1"><i class="fas fa-exclamation-triangle mr-1"></i><?= htmlspecialchars(t('review.withdraw.impact.dropsbelowmin', ['min' => $wiMin])) ?></div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
                <form method="post" action="<?= $base ?>/admin/review-queue/withdraw" class="review-detail-form">
                    <input type="hidden" name="_token" value="<?= htmlspecialchars(\App\Core\Csrf::token()) ?>">
                    <input type="hidden" name="observation_id" value="<?= (int)$o['id'] ?>">
                    <input type="hidden" name="return_to" value="<?= htmlspecialchars($currentPath) ?>">
                    <h3 class="h5"><?= htmlspecialchars(t('review.withdraw.title')) ?></h3>
                    <label><?= htmlspecialchars(t('review.withdraw.to')) ?>
                        <select class="form-control" name="to">
                            <?php foreach (\App\Services\Review\ReviewDecisionService::WITHDRAW_TO as $to): ?><option value="<?= $to ?>"><?= htmlspecialchars(t('review.withdraw.to.' . $to)) ?></option><?php endforeach; ?>
                        </select>
                    </label>
                    <label><?= htmlspecialchars(t('review.withdraw.reason')) ?>
                        <textarea<?= mi_eg(t('ph.withdraw_reason')) ?> class="form-control" name="reason" required maxlength="500"></textarea>
                    </label>
                    <button class="btn btn-danger" type="submit"><i class="fas fa-undo mr-2"></i><?= htmlspecialchars(t('review.withdraw.button')) ?></button>
                </form>
                <?php endif; ?>
            <?php elseif ($canDecide): ?>
                <p class="mb-0"><?= htmlspecialchars(t('review.nav.decide_below')) ?></p>
            <?php else: ?>
                <button class="btn btn-outline-secondary disabled-control" type="button" disabled><?= htmlspecialchars(t('v.decision_unavailable')) ?></button>
            <?php endif; ?>
        </section>

        <section class="review-correction-compact">
            <span class="eyebrow"><?= htmlspecialchars(t('v.d_correction')) ?></span>
            <?php if (!$isPending): ?>
                <div class="notice"><?= htmlspecialchars(t('v.this_observation_is_no_longer_pendin')) ?></div>
            <?php elseif ($canCorrect): ?>
                <details class="review-correction-panel">
                    <summary><span><?= htmlspecialchars(t('v.edit_correct_data')) ?></span><small><?= htmlspecialchars(t('v.original_evidence_stays_immutable')) ?></small></summary>
                    <form method="post" action="<?= $base ?>/admin/review-queue/correction" class="review-detail-form">
                        <input type="hidden" name="_token" value="<?= htmlspecialchars(\App\Core\Csrf::token()) ?>">
                        <input type="hidden" name="observation_id" value="<?= (int)$o['id'] ?>">
                        <input type="hidden" name="return_to" value="<?= htmlspecialchars($currentPath) ?>">
                        <label><?= htmlspecialchars(t('v.field')) ?>
                            <select name="field_name">
                                <option value="price"><?= htmlspecialchars(t('v.price')) ?></option>
                                <option value="price_type"><?= htmlspecialchars(t('v.price_type_2')) ?></option>
                                <option value="product_id"><?= htmlspecialchars(t('v.product')) ?></option>
                                <option value="listing_type"><?= htmlspecialchars(t('v.listing_type')) ?></option>
                                <option value="condition_level"><?= htmlspecialchars(t('v.condition')) ?></option>
                                <option value="warranty_months"><?= htmlspecialchars(t('v.warranty_months')) ?></option>
                                <option value="observed_at"><?= htmlspecialchars(t('v.observed_at')) ?></option>
                            </select>
                        </label>
                        <label><?= htmlspecialchars(t('v.corrected_value')) ?>
                            <select name="corrected_value" required data-combo data-placeholder="<?= htmlspecialchars(t('v.pick_a_value_or_type_one')) ?>">
                                <option value=""></option>
                                <?php foreach ($products as $product): ?><option value="<?= (int)$product['id'] ?>"><?= htmlspecialchars((string)$product['full_name']) ?> (#<?= (int)$product['id'] ?>)</option><?php endforeach; ?>
                                <?php foreach (['asking', 'sold', 'trade_in', 'new', 'single_item', 'bundle', 'whole_pc', 'wanted', 'unknown', 'like_new', 'good', 'fair', 'poor'] as $v): ?><option value="<?= $v ?>"><?= htmlspecialchars(\App\Core\Lang::status($v)) ?></option><?php endforeach; ?>
                            </select>
                        </label>
                        <label><?= htmlspecialchars(t('v.reason')) ?>
                            <textarea name="reason" required placeholder="<?= htmlspecialchars(t('v.reason_for_audit_trail')) ?>"></textarea>
                        </label>
                        <button class="btn btn-primary" type="submit"><?= htmlspecialchars(t('v.save_correction')) ?></button>
                    </form>
                </details>
            <?php else: ?>
                <button class="btn btn-outline-secondary disabled-control" type="button" disabled><?= htmlspecialchars(t('v.correction_unavailable')) ?></button>
            <?php endif; ?>
            <?php if (!empty($o['corrections'])): ?>
                <div class="review-correction-history mt-3">
                    <h3><?= htmlspecialchars(t('v.saved_corrections')) ?></h3>
                    <?php foreach ($o['corrections'] as $correction): ?>
                        <p><b><?= htmlspecialchars((string)$correction['field_name']) ?></b>: <?= htmlspecialchars((string)$correction['original_value']) ?> <?= htmlspecialchars(t('v.x01b6e203')) ?> <?= htmlspecialchars((string)$correction['corrected_value']) ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </aside>
</div>

<?php if ($showDecide || $cursor): // LS-93 B: the row's place in the queue and the decision stay at the foot of the screen ?>
<div class="card mi-review-bar">
    <div class="card-body d-flex flex-wrap align-items-center py-2">
        <?php if ($cursor): ?>
            <div class="btn-group mr-3" role="group" aria-label="<?= htmlspecialchars(t('review.nav.group')) ?>">
                <?php if ($cursor['prev']): ?><a class="btn btn-outline-secondary" href="<?= htmlspecialchars($rowUrl($cursor['prev'])) ?>" data-review-key="ArrowLeft" title="←"><i class="fas fa-chevron-left mr-1" aria-hidden="true"></i><?= htmlspecialchars(t('review.nav.prev')) ?></a>
                <?php else: ?><span class="btn btn-outline-secondary disabled" aria-disabled="true"><i class="fas fa-chevron-left mr-1" aria-hidden="true"></i><?= htmlspecialchars(t('review.nav.prev')) ?></span><?php endif; ?>
                <?php if ($cursor['next']): ?><a class="btn btn-outline-secondary" href="<?= htmlspecialchars($rowUrl($cursor['next'])) ?>" data-review-key="ArrowRight" title="→"><?= htmlspecialchars(t('review.nav.next')) ?><i class="fas fa-chevron-right ml-1" aria-hidden="true"></i></a>
                <?php else: ?><span class="btn btn-outline-secondary disabled" aria-disabled="true"><?= htmlspecialchars(t('review.nav.next')) ?><i class="fas fa-chevron-right ml-1" aria-hidden="true"></i></span><?php endif; ?>
            </div>
            <span class="mr-3 text-muted"><?= htmlspecialchars($cursor['position'] ? t('review.nav.position', ['n' => $cursor['position'], 'total' => $cursor['total']]) : t('review.nav.left', ['total' => $cursor['total']])) ?></span>
        <?php endif; ?>
        <?php if ($showDecide): ?>
            <form method="post" action="<?= $base ?>/admin/review-queue/decision" class="form-inline ml-auto js-review-decision">
                <input type="hidden" name="_token" value="<?= htmlspecialchars(\App\Core\Csrf::token()) ?>">
                <input type="hidden" name="observation_id" value="<?= (int)$o['id'] ?>">
                <input type="hidden" name="return_to" value="<?= htmlspecialchars($currentPath) ?>">
                <?php if ($cursor): ?><input type="hidden" name="queue_path" value="<?= htmlspecialchars($backPath) ?>"><?php endif; ?>
                <input type="text" class="form-control mr-2" name="notes" maxlength="500" aria-label="<?= htmlspecialchars(t('v.audit_note')) ?>" placeholder="<?= htmlspecialchars(t('review.nav.note')) ?>">
                <button class="btn btn-success mr-1" type="submit" name="decision" value="approved" data-review-key="KeyA"><i class="fas fa-check mr-1" aria-hidden="true"></i><?= htmlspecialchars(t('v.approve')) ?> <kbd>A</kbd></button>
                <button class="btn btn-danger mr-1" type="submit" name="decision" value="rejected" data-review-key="KeyR"><i class="fas fa-times mr-1" aria-hidden="true"></i><?= htmlspecialchars(t('v.reject')) ?> <kbd>R</kbd></button>
                <button class="btn btn-outline-secondary" type="submit" name="decision" value="excluded" data-review-key="KeyE"><i class="fas fa-ban mr-1" aria-hidden="true"></i><?= htmlspecialchars(t('v.exclude')) ?> <kbd>E</kbd></button>
            </form>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>
