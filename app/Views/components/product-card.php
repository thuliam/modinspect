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
?>
<?php require_once ROOT_PATH . '/app/Views/components/hw-art.php'; ?>
<article class="card product-card mi-product-card <?= $hasMarketSnapshot ? 'has-price' : 'no-price' ?><?= !empty($cardHorizontal) ? ' mi-card-wide' : '' ?>">
    <?php $photo = mi_product_photo($product, $base); ?>
    <?php $badgeOn = $hasMarketSnapshot && in_array(strtolower((string) ($product['confidence_label'] ?? '')), ['medium', 'high'], true); // lime only when confidence supports it ?>
    <?php if (!empty($artType) || $photo): ?><div class="pc-art<?= $photo ? ' has-photo' : ' pc-art-type' ?>"><?php if ($photo): ?><?= $photo ?><?php else: // LS-93 A5: no picture shows the category icon; the model name is already the title below ?><i class="fas <?= ['cpu' => 'fa-microchip', 'gpu' => 'fa-tv', 'motherboard' => 'fa-project-diagram', 'ram' => 'fa-memory', 'storage' => 'fa-hdd', 'psu' => 'fa-plug', 'case' => 'fa-server', 'cooling' => 'fa-fan'][strtolower((string) ($product['category_name'] ?? ''))] ?? 'fa-microchip' ?> pc-art-icon" aria-hidden="true"></i><?php endif; ?><span class="pc-badge <?= $badgeOn ? 'on' : '' ?>"><?= $hasMarketSnapshot ? 'มีช่วงราคา' : 'ยังไม่มีราคาตลาด' ?></span></div><?php endif; ?>
    <div class="product-card-meta">
        <span><?= htmlspecialchars($product['category_name'] ?? 'Hardware') ?></span>
        <?= mi_brand_logo($product['brand_name'] ?? '', $base, 18) ?>
    </div>
    <h3><a href="<?= $base ?>/price/<?= rawurlencode($product['slug']) ?>"><?= htmlspecialchars($product['full_name']) ?></a></h3>


    <?php if ($hasMarketSnapshot): ?>
        <?php $rangeProduct = $product; $rangeSize = 'sm'; require ROOT_PATH . '/app/Views/components/range-answer.php'; ?>
        <div class="card-meta-row">
            <span><?= (int) $product['valid_sample_size'] ?> ตัวอย่าง</span>
        </div>
        <span class="confidence-badge confidence-<?= htmlspecialchars(strtolower((string) $product['confidence_label'])) ?>">
            <?= htmlspecialchars(mi_public_confidence_label($product['confidence_label'] ?? null)) ?>
        </span>
    <?php else: ?>
        <p class="compact-status">ข้อมูลราคายังไม่เพียงพอ</p>
    <?php endif; ?>
    <a class="product-card-action" href="<?= $base ?>/price/<?= rawurlencode($product['slug']) ?>">ดูรายละเอียด <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
</article>
