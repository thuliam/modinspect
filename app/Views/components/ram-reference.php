<?php
/** RAM priced per model: what a page without its own price says. @var array $ramReference from RamReference::forProduct() */
$rr = $ramReference;
?>
<div class="alert alert-info d-block" role="note" id="ram-reference"><?php // d-block: the theme lays .alert out as one row ?>
    <?php if ($rr['kit_not_stated']): ?>
        <p class="mb-0">หน้านี้รวมประกาศที่ไม่บอกจำนวนแท่ง จึงไม่นำมาคิดราคา ดูราคาได้ที่รุ่นซึ่งระบุชุดแท่ง เช่น (1x16GB) หรือ (2x8GB)</p>
    <?php else: ?>
        <p class="mb-2">
            <?php if ($rr['all_models_page']): ?>หน้านี้รวมทุกยี่ห้อและรุ่นของชุดนี้
            <?php else: ?>ข้อมูลรุ่นนี้ <?= (int) $rr['own_rows'] ?> ประกาศ ยังไม่พอคิดราคาของรุ่นเอง (ต้องมีอย่างน้อย <?= \App\Services\Pricing\PublicSnapshot::MIN_SAMPLE ?>)
            <?php endif; ?>
        </p>
        <?php if ($rr['median'] !== null): ?>
            <p class="h4 mb-1">ราคาอ้างอิง ฿<?= number_format($rr['median']) ?></p>
            <p class="mb-1">ช่วงกลาง ฿<?= number_format($rr['q1']) ?>–<?= number_format($rr['q3']) ?></p>
            <p class="small mb-0">รวมทุกรุ่นของ <?= htmlspecialchars($rr['spec']) ?> จาก <?= (int) $rr['rows'] ?> ประกาศ <?= (int) $rr['models'] ?> กลุ่มสินค้า · ประกาศล่าสุด <?= htmlspecialchars((string) $rr['newest']) ?> · เป็นราคาประกาศขาย <?= $rr['all_models_page'] ? '' : 'ไม่ใช่ราคาของรุ่นนี้ ' ?>ใช้ประกอบการตัดสินใจเท่านั้น</p>
        <?php else: ?>
            <p class="mb-0">ข้อมูลของ <?= htmlspecialchars($rr['spec']) ?> ยังไม่พอ จึงไม่แสดงตัวเลข</p>
        <?php endif; ?>
    <?php endif; ?>
</div>
