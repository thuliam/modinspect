<?php
if (!function_exists('mi_public_confidence_label')) {
    function mi_public_confidence_label(?string $label): string
    {
        return match (strtolower((string) $label)) {
            'high' => 'น่าเชื่อถือสูง',
            'medium' => 'น่าเชื่อถือปานกลาง · ใช้ประกอบการตัดสินใจ',
            'low' => 'น่าเชื่อถือต่ำ · ข้อมูลยังจำกัด',
            default => 'ข้อมูลยังไม่พอ',
        };
    }
}

$hasMarketSnapshot = !empty($product['median'])
    && (int) ($product['valid_sample_size'] ?? 0) > 0
    && (int) ($product['accepted_observation_count'] ?? 0) > 0;
$manifest = json_decode((string) ($product['calculation_manifest'] ?? ''), true) ?: [];
$confidence = $manifest['confidence'] ?? [];
$confidence['reasons'] = \App\Services\Pricing\PublicFreshness::reasonsToday($confidence['reasons'] ?? [], $product['current_freshness_code'] ?? null); // LS-88: wording for today
$confidenceClass = strtolower((string) ($product['confidence_label'] ?? 'insufficient'));
?>
<section class="container product-page mi-product-detail">
    <nav class="breadcrumbs" aria-label="Breadcrumb">
        <a href="<?= $base ?>/price">เช็กราคา</a>
        <span>›</span>
        <span><?= htmlspecialchars($product['category_name']) ?></span>
        <span>›</span>
        <span><?= htmlspecialchars($product['brand_name']) ?></span>
    </nav>

    <?php // LS-19 B1 / LS-33: section jump bar at the top of the page, built by site.js from the data-nav sections below (Bootstrap scrollspy marks where the reader is) ?>
    <nav id="product-nav" class="nav nav-pills mi-section-nav" aria-label="ไปยังส่วนของหน้านี้" hidden></nav>

    <?php
    require_once ROOT_PATH . '/app/Views/components/hw-art.php';
    $artType = match (strtolower(trim((string) ($product['category_name'] ?? '')))) { 'cpu' => 'cpu', 'gpu' => 'gpu', 'ram' => 'ram', default => 'ssd' };
    ?>
    <header class="mi-product-hero row align-items-stretch" id="sec-price" data-nav="ราคา" data-icon="fa-tag">
        <div class="col-lg-6 mb-3">
            <div class="mi-gallery">
                <span class="mi-gallery-badge"><i class="fas fa-<?= $hasMarketSnapshot ? 'chart-line' : 'info-circle' ?>" aria-hidden="true"></i> <?= $hasMarketSnapshot ? 'มีข้อมูลราคาตลาด' : 'ยังไม่มีราคาตลาด' ?></span>
                <?php $images = $images ?? []; $galleryHtml = $images ? (function () use ($images, $product, $base) { ob_start(); require ROOT_PATH . '/app/Views/components/product-gallery.php'; return (string) ob_get_clean(); })() : ''; // LS-69 ?>
                <?php if ($galleryHtml !== ''): ?><div class="mi-gallery-art has-photo mi-gallery-carousel"><?= $galleryHtml ?></div><?php $photo = true; else: ?>
                <div class="mi-gallery-art<?= ($photo = mi_product_photo($product, $base, 'mi-photo', true)) ? ' has-photo' : '' ?>"><?= $photo ?? mi_art_img($artType, $base) ?></div>
                <?php endif; ?>
                <div class="mi-gallery-meta">
                    <span><?= htmlspecialchars($product['category_name']) ?></span>
                    <?php if (!empty($product['brand_name'])): ?><?= mi_brand_logo($product['brand_name'], $base, 20) ?><?php endif; ?>
                    <?php if (!empty($product['generation'])): ?><span><?= htmlspecialchars($product['generation']) ?></span><?php endif; ?>
                </div>
                <small><?= !empty($photo) ? 'ภาพถ่ายตัวอย่างของรุ่นนี้ (ไม่ใช่ชิ้นที่ประกาศขาย) · ดูเครดิตในหน้าวิธีคำนวณ' : 'ภาพประกอบเป็นภาพวาดประเภทสินค้า ไม่ใช่ภาพถ่ายสินค้าจริง' ?></small>
            </div>
        </div>
        <div class="col-lg-6 mb-3">
            <div class="mi-product-sum">
                <span class="eyebrow"><?= htmlspecialchars($product['category_name']) ?></span>
                <h1><?= htmlspecialchars($product['full_name']) ?></h1>
                <?php if (!empty($product['spec_summary'])): ?><p class="mi-product-spec"><?= htmlspecialchars($product['spec_summary']) ?></p><?php endif; ?>
                <?php if (empty($ramReference) && strtolower((string) ($product['brand_name'] ?? '')) === 'generic'): ?><p class="mi-trend-note">ราคานี้เป็นราคากลางของสเปกนี้ ไม่แยกยี่ห้อและรุ่นย่อย</p><?php endif; ?>
                <?php if ($hasMarketSnapshot): ?>
                    <?php $rangeProduct = $product; $rangeSize = 'lg'; require ROOT_PATH . '/app/Views/components/range-answer.php'; ?>
                    <?php $eg = $evidence_grades ?? ['total' => 0, 'owner_text' => 0]; ?>
                    <?php if (($eg['owner_text'] ?? 0) > 0): ?>
                        <p class="mi-grade-note" role="note"><i class="fas fa-info-circle" aria-hidden="true"></i> <?= (int) $eg['owner_text'] ?> จาก <?= (int) $eg['total'] ?> ตัวอย่างมาจากข้อความที่เจ้าของรวบรวมเอง ไม่มีลิงก์ประกาศต้นทางให้ตรวจ จึงเป็นหลักฐานเกรดต่ำกว่า ใช้ประกอบการตัดสินใจเท่านั้น</p>
                    <?php endif; ?>
                    <?php if (($eg['transcribed'] ?? 0) > 0): ?>
                        <p class="mi-grade-note" role="note"><i class="fas fa-info-circle" aria-hidden="true"></i> <?= (int) $eg['transcribed'] ?> จาก <?= (int) $eg['total'] ?> ตัวอย่างทีมงานบันทึกจากประกาศที่มีลิงก์เอง ระบบยังไม่ได้เก็บหน้าประกาศไว้ และประกาศอาจถูกลบไปแล้ว จึงใช้ประกอบการตัดสินใจเท่านั้น</p>
                    <?php endif; ?>
                    <div class="mi-sum-meta">
                        <span class="confidence-badge confidence-<?= htmlspecialchars($confidenceClass) ?>"><?= htmlspecialchars(mi_public_confidence_label($product['confidence_label'] ?? null)) ?></span>
                        <span><i class="fas fa-database" aria-hidden="true"></i> <?= (int) $product['valid_sample_size'] ?> ตัวอย่าง</span>
                    </div>
                <?php else: ?>
                    <?php if (!empty($ramReference)): require ROOT_PATH . '/app/Views/components/ram-reference.php'; else: ?>
                    <p class="mi-sum-empty"><i class="fas fa-info-circle" aria-hidden="true"></i> ข้อมูลที่ผ่านการตรวจสอบยังไม่พอ จึงไม่แสดงช่วงราคา ระบบไม่สร้างราคาตลาดปลอม</p>
                    <?php endif; ?>
                <?php endif; ?>
                <?php // LS-93 A4: the actions as named buttons (one primary, the rest quiet) instead of coloured icon tiles; the watch form sits apart and its button points at it with form=""
                $wl = \App\Services\Catalog\WatchList::parse(is_string($_COOKIE[\App\Services\Catalog\WatchList::COOKIE] ?? null) ? $_COOKIE[\App\Services\Catalog\WatchList::COOKIE] : null); $watching = \App\Services\Catalog\WatchList::has($wl, (string) $product['slug']); $wFlash = $_SESSION['watch_flash'] ?? null; unset($_SESSION['watch_flash']); ?>
                <div class="mi-act">
                    <form id="watch-form" method="post" action="<?= $base ?>/watch" hidden><input type="hidden" name="_token" value="<?= htmlspecialchars(\App\Core\Csrf::token()) ?>"><input type="hidden" name="slug" value="<?= htmlspecialchars((string) $product['slug']) ?>"></form>
                    <a class="btn btn-lime mi-act-main" href="<?= $base ?>/deal-checker?product=<?= (int) $product['id'] ?>"><i class="fas fa-balance-scale mr-2" aria-hidden="true"></i>เช็กราคาดีลที่เจอ</a>
                    <div class="mi-act-more" role="group" aria-label="เครื่องมือของรุ่นนี้">
                        <a class="btn btn-ghost" href="<?= $base ?>/compare/<?= rawurlencode((string) $product['slug']) ?>"><i class="fas fa-columns mr-2" aria-hidden="true"></i>เทียบกับรุ่นอื่น</a>
                        <?php if (\App\Services\Catalog\UpgradeFinder::supports((string) ($product['category_slug'] ?? ''))): ?><a class="btn btn-ghost" href="<?= $base ?>/upgrade/<?= rawurlencode((string) $product['slug']) ?>"><i class="fas fa-level-up-alt mr-2" aria-hidden="true"></i>ดูรุ่นอัปเกรด</a><?php endif; ?>
                        <button class="btn btn-ghost" type="submit" form="watch-form"><i class="<?= $watching ? 'fas' : 'far' ?> fa-star mr-2" aria-hidden="true"></i><?= $watching ? 'เลิกติดตามรุ่นนี้' : 'ติดตามรุ่นนี้' ?></button>
                        <?php if (!empty($shareText)): ?><button class="btn btn-ghost" type="button" data-copy-text="<?= htmlspecialchars($shareText) ?>"><i class="fas fa-share-alt mr-2" aria-hidden="true"></i><span>คัดลอกข้อความแชร์</span></button><?php endif; ?>
                        <?php if (!empty($cardUrl)): ?><a class="btn btn-ghost" href="<?= htmlspecialchars($cardUrl) ?>" download="modinpect-price.png"><i class="fas fa-image mr-2" aria-hidden="true"></i>บันทึกรูปการ์ดราคา</a><?php endif; ?>
                    </div>
                    <small class="mi-act-links"><a href="<?= $base ?>/price"><i class="fas fa-search mr-1" aria-hidden="true"></i>ค้นหารุ่นอื่น</a><a href="<?= $base ?>/methodology"><i class="fas fa-book mr-1" aria-hidden="true"></i>วิธีคำนวณ</a><?php if ($wl || $wFlash): ?><span><?= $wFlash ? htmlspecialchars((string) $wFlash) . ' · ' : '' ?><a href="<?= $base ?>/watching">รุ่นที่ติดตาม (<?= count($wl) ?>)</a></span><?php endif; ?></small>
                </div>
            </div>
        </div>
    </header>

    <?php // LS-33: specs and benchmark scores sit side by side (Bootstrap grid); the benchmark column only exists when scores exist, otherwise the specs take the full width ?>
    <?php $facts = $facts ?? []; $hasBench = !empty($benchmarks); ?>
    <?php $hasSide = $hasBench || $hasMarketSnapshot; ?>
    <div class="row">
        <div class="col-12<?= $hasSide ? ' col-lg-6' : '' ?> mb-4"><?php require ROOT_PATH . '/app/Views/components/product-facts.php'; ?></div>
        <?php if ($hasSide): ?><div class="col-12 col-lg-6 mb-4">
            <?php if ($hasBench): ?><div class="mb-4"><?php require ROOT_PATH . '/app/Views/components/benchmark-scores.php'; ?></div><?php endif; ?>
            <?php if ($hasMarketSnapshot): ?>
            <form class="card mi-deal-cta mt-0" action="<?= $base ?>/deal-checker" method="get">
                <h2>เจอราคาประกาศของรุ่นนี้?</h2>
                <p>ใส่ราคาที่คุณเจอเพื่อดูว่าอยู่ต่ำกว่า อยู่ในช่วง หรือสูงกว่าช่วงราคาที่พบ</p>
                <input type="hidden" name="product" value="<?= (int) $product['id'] ?>">
                <label for="detail-user-price">ราคาที่พบ (บาท)</label>
                <div class="mi-inline-form">
                    <input id="detail-user-price" name="user_price" inputmode="numeric" placeholder="เช่น 7900">
                    <button type="submit">เปิด Deal Checker</button>
                </div>
            </form>
            <?php endif; ?>
        </div><?php endif; ?>
    </div>
    <?php $gameFps = $gameFps ?? null; require ROOT_PATH . '/app/Views/components/game-fps.php'; // LS-59 ?>

    <?php if (!empty($communityOn)): // LS-21 (R-11): only when the owner has switched community reports on ?>
        <p class="mi-trend-note"><i class="fas fa-flag mr-1" aria-hidden="true"></i><a href="<?= $base ?>/report/<?= rawurlencode((string) $product['slug']) ?>">พบข้อมูลไม่ถูกต้อง หรืออยากแจ้งราคาที่ขายได้? แจ้งเรา</a></p>
    <?php endif; ?>

    <?php if (!$hasMarketSnapshot): ?>
        <div class="row" id="sec-market" data-nav="ข้อมูลตลาด" data-icon="fa-chart-bar">
            <div class="col-12 col-lg-6 mb-4"><article class="card mi-product-summary-card h-100">
                <h2>ข้อมูลสินค้า</h2>
                <dl class="mi-context-list">
                    <div><dt>หมวดหมู่</dt><dd><?= htmlspecialchars($product['category_name'] ?? '-') ?></dd></div>
                    <div><dt>แบรนด์</dt><dd><?= htmlspecialchars($product['brand_name'] ?? '-') ?></dd></div>
                    <div><dt>รุ่น</dt><dd><?= htmlspecialchars($product['model_name'] ?? $product['full_name']) ?></dd></div>
                    <div><dt>เจเนอเรชัน/บริบท</dt><dd><?= htmlspecialchars($product['generation'] ?? '-') ?></dd></div>
                    <div><dt>สเปกย่อ</dt><dd><?= htmlspecialchars($product['spec_summary'] ?? '-') ?></dd></div>
                </dl>
            </article></div>

            <div class="col-12 col-lg-6 mb-4"><aside class="mi-empty-state product-empty h-100">
                <span class="price-status-badge">ยังไม่มีราคาตลาด</span>
                <h2>ข้อมูลตลาดยังไม่เพียงพอ</h2>
                <p>ModInspect ยังไม่มีข้อมูลที่ผ่านการตรวจสอบมากพอสำหรับรุ่นนี้ จึงไม่สร้างช่วงราคาหรือราคากลางให้ดูเหมือนเป็นราคาตลาดจริง</p>
                <p>คุณยังสามารถใช้ Deal Checker เพื่อบันทึกราคาที่เจอได้ แต่ผลลัพธ์จะแจ้งอย่างตรงไปตรงมาว่ายังเทียบตลาดไม่ได้</p>
                <div class="mi-actions">
                    <a class="button" href="<?= $base ?>/deal-checker?product=<?= (int) $product['id'] ?>">ใช้ Deal Checker</a>
                    <a class="button ghost" href="<?= $base ?>/compare/<?= rawurlencode((string) $product['slug']) ?>">เทียบกับรุ่นอื่น</a>
                    <a class="button ghost" href="<?= $base ?>/price">ค้นหารุ่นอื่น</a>
                    <a class="button ghost" href="<?= $base ?>/methodology">อ่านวิธีคำนวณ</a>
                </div>
            </aside></div>
        </div>
    <?php else: ?>
        <div class="row" id="sec-market" data-nav="ข้อมูลตลาด" data-icon="fa-chart-bar">
            <div class="col-12 col-lg-6 mb-4"><aside class="card mi-confidence-card h-100">
                <span class="confidence-badge confidence-<?= htmlspecialchars($confidenceClass) ?>">
                    <?= htmlspecialchars(mi_public_confidence_label($product['confidence_label'] ?? null)) ?>
                </span>
                <p><?= htmlspecialchars(\App\Services\Pricing\PublicReasons::confidence($confidence['reasons'] ?? [])) ?></p>
                <p class="mi-trend-note">ราคานี้มาจากราคาประกาศมือสองที่ผ่านการตรวจสอบ ไม่ใช่ราคาปิดดีลจริง และอาจต่างตามสภาพ ประกัน อุปกรณ์ และบริการของผู้ขาย</p>
                <dl class="mi-context-list">
                    <div><dt>จำนวนตัวอย่าง</dt><dd><?= (int) $product['valid_sample_size'] ?> รายการ</dd></div>
                    <div><dt>ประกาศล่าสุดที่ใช้</dt><dd><?= htmlspecialchars(\App\Services\Deal\ShareText::thaiDate($product['newest_observed_at'] ?? null) ?? '-') ?></dd></div>
                    <div><dt>คำนวณเมื่อ</dt><dd><?= htmlspecialchars(\App\Services\Deal\ShareText::thaiDate($product['last_calculated_at'] ?? null) ?? '-') ?></dd></div>
                    <div><dt>ประกาศอายุไม่เกิน 30 วัน (ณ วันนี้)</dt><dd><?= number_format((float) ($product['current_fresh_ratio'] ?? 0), 1) ?>%</dd></div>
                    <div><dt>ประเภทข้อมูล</dt><dd>ราคาประกาศ</dd></div>
                </dl>
                <p class="mi-trend-note">ความน่าเชื่อถือบอกคุณภาพของข้อมูล ไม่ใช่คำตัดสินว่าดีลนั้นดีหรือไม่ดี</p>
                <div class="mi-before-you-decide">
                    <?php if (\App\Services\Catalog\ConditionGuide::for($product['category_slug'] ?? null) !== null): // LS-61: guide + method links live in the confidence card ?>
                        <a class="mi-guide-card" href="<?= $base ?>/condition-guide/<?= htmlspecialchars(strtolower((string) $product['category_slug'])) ?>"><span class="mi-guide-ico"><i class="fas fa-clipboard-check" aria-hidden="true"></i></span><span class="mi-guide-txt"><strong>คู่มือเช็กสภาพก่อนซื้อ<?= ' ' . htmlspecialchars((string) $product['category_name']) ?></strong><small>ดูอะไร ทดสอบอะไร ถามผู้ขายอะไร ก่อนโอนเงิน</small></span><span class="mi-guide-go"><i class="fas fa-arrow-right" aria-hidden="true"></i></span></a>
                    <?php endif; ?>
                    <a class="mi-guide-card" href="<?= $base ?>/methodology"><span class="mi-guide-ico"><i class="fas fa-calculator" aria-hidden="true"></i></span><span class="mi-guide-txt"><strong>วิธีคำนวณและข้อจำกัด</strong><small>ราคานี้คำนวณอย่างไร และอะไรที่ยังบอกไม่ได้</small></span><span class="mi-guide-go"><i class="fas fa-arrow-right" aria-hidden="true"></i></span></a>
                </div>
            </aside></div>

            <div class="col-12 col-lg-6 mb-4"><?php require ROOT_PATH . '/app/Views/components/evidence-explorer.php'; ?></div>
        </div>
        <div class="row mt-4">
        <?php $hasSim = !empty($similar) || !empty($similarPerf); ?>
        <div class="col-12<?= $hasSim ? ' col-lg-6' : '' ?> mb-4">
        <section class="card mi-history-card mt-0 h-100" id="sec-trend" data-icon="fa-chart-line" data-nav="<?= $hasSim ? 'แนวโน้มและรุ่นใกล้เคียง' : 'แนวโน้ม' ?>">
            <div class="mi-section-head compact">
                <div>
                    <span class="eyebrow">ประวัติราคา</span>
                    <h2>แนวโน้มราคากลางรายเดือน</h2>
                </div>
                <span class="muted">จากวันที่ของประกาศที่ผ่านการตรวจ</span>
            </div>
            <?php if ($trend): ?>
                <?php require ROOT_PATH . '/app/Views/components/trend-chart.php'; ?>
            <?php else: ?>
                <div class="mini-empty">
                    <strong>ยังไม่มีข้อมูลย้อนหลังเพียงพอ</strong>
                    <span>แนวโน้มรายเดือนจะแสดงเมื่อมีเดือนที่มีตัวอย่างที่ผ่านการตรวจอย่างน้อย 3 รายการ</span>
                </div>
            <?php endif; ?>
        </section>
        </div>
        <?php if ($hasSim): ?>
        <div class="col-12 col-lg-6 mb-4">
        <section class="card mi-history-card mt-0 h-100" id="sec-similar">
            <?php $ref = (float)($product['median'] ?? 0); $twoSim = !empty($similar) && !empty($similarPerf); $myInno = null; foreach ($benchmarks ?? [] as $bm) { if ($bm['metric_key'] === 'inno_score') { $myInno = (float) $bm['score_value']; } } ?>
            <div class="mi-section-head compact"><div><span class="eyebrow">เทียบรุ่นใกล้เคียง</span><h2>รุ่นอื่นที่ใกล้เคียง</h2></div>
                <?php if ($twoSim): ?><ul class="nav mi-sim-tabs" role="tablist">
                    <li class="nav-item"><a class="nav-link active" id="sim-price-tab" data-toggle="pill" href="#sim-price" role="tab" aria-controls="sim-price" aria-selected="true">ราคาใกล้กัน</a></li>
                    <li class="nav-item"><a class="nav-link" id="sim-perf-tab" data-toggle="pill" href="#sim-perf" role="tab" aria-controls="sim-perf" aria-selected="false">ประสิทธิภาพใกล้กัน</a></li>
                </ul><?php endif; ?>
            </div>
            <div class="tab-content">
                <?php if (!empty($similar)): ?><div class="tab-pane fade show active" id="sim-price" role="tabpanel" aria-labelledby="sim-price-tab"><?php if (!$twoSim): ?><p class="mi-trend-note">เรียงตามราคากลางที่ใกล้กับรุ่นนี้</p><?php endif; require ROOT_PATH . '/app/Views/components/similar-products.php'; ?></div><?php endif; ?>
                <?php if (!empty($similarPerf)): ?><div class="tab-pane fade<?= $twoSim ? '' : ' show active' ?>" id="sim-perf" role="tabpanel" aria-labelledby="sim-perf-tab"><?php if (!$twoSim): ?><p class="mi-trend-note">เรียงตามคะแนนรวมที่ใกล้กับรุ่นนี้</p><?php endif; require ROOT_PATH . '/app/Views/components/similar-perf.php'; ?></div><?php endif; ?>
            </div>
        </section>
        </div>
        <?php endif; ?>
        </div>
    <?php endif; ?>
    <section class="mi-trust" aria-label="อ่านราคานี้อย่างไร">
        <button class="btn btn-ghost align-self-start" type="button" data-toggle="collapse" data-target="#howToRead" aria-expanded="false" aria-controls="howToRead"><i class="fas fa-book mr-2" aria-hidden="true"></i>อ่านราคานี้อย่างไร</button>
        <div class="collapse mt-3" id="howToRead"><div class="row">
            <?php foreach ([['fa-tag', 'ราคาประกาศ', 'เป็นราคาที่ผู้ขายตั้งไว้ ไม่ใช่ราคาปิดดีล'], ['fa-microchip', 'แยกรุ่นชัดเจน', 'ไม่เฉลี่ยข้ามรุ่นหรือข้ามเจเนอเรชัน'], ['fa-file-alt', 'บอกที่มา', 'ดูจำนวนตัวอย่างและความสดของข้อมูลได้'], ['fa-search', 'ตรวจสภาพเอง', 'ต้องดูสภาพ ประกัน และอุปกรณ์ประกอบก่อนซื้อเสมอ']] as [$ic, $tt, $tx]): ?>
                <div class="col-md-6 col-xl-3 mb-3"><div class="mi-why"><span class="mi-why-ico"><i class="fas <?= $ic ?>" aria-hidden="true"></i></span><div><h3><?= $tt ?></h3><p><?= $tx ?></p></div></div></div>
            <?php endforeach; ?>
        </div></div>
    </section>
    <?php if (!empty($uvn)) { require ROOT_PATH . '/app/Views/components/used-vs-new.php'; } // LS-24 A5, only when both prices exist ?>
    <?php if (!empty($cm_on)) { require ROOT_PATH . '/app/Views/components/community-product.php'; } // LS-24 M9, only while the forum is on ?>
</section>