<?php /** Admin review page. @var array $ram_facts from RamReviewFacts::forObservation() */ ?>
<div class="card mb-3" id="ram-facts">
    <div class="card-body">
        <h3 class="h6"><?= htmlspecialchars(t('review.ram.title')) ?></h3>
        <dl class="review-definition-list">
            <?php foreach (['brand', 'series', 'memory_type', 'memory_speed_mhz', 'capacity_gb', 'kit_modules', 'form_factor'] as $ramKey): ?>
                <div><dt><?= htmlspecialchars(t('review.ram.' . $ramKey)) ?></dt><dd><?= htmlspecialchars((string) ($ram_facts['facts'][$ramKey] ?? t('review.ram.unread'))) ?></dd></div>
            <?php endforeach; ?>
        </dl>
        <?php if ($ram_facts['facts']['mixed']): ?><span class="badge badge-warning"><?= htmlspecialchars(t('review.ram.mixed')) ?></span><?php endif; ?>
        <?php if ($ram_facts['conflicts']): ?>
            <span class="badge badge-danger"><?= htmlspecialchars(t('review.ram.conflict', ['fields' => implode(', ', array_map(static fn(string $k): string => t('review.ram.' . $k), $ram_facts['conflicts']))])) ?></span>
        <?php else: ?>
            <span class="badge badge-light"><?= htmlspecialchars(t('review.ram.match')) ?></span>
        <?php endif; ?>
    </div>
</div>
