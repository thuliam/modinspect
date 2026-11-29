<?php
/**
 * The spec tab of the product window: one block per category, built from App\Services\Catalog\ProductFields. admin.js shows the block of the chosen
 * category and switches the others off, so only its fields are sent. data-required marks what a new model must state; the script turns it into `required`.
 */
use App\Services\Catalog\ProductDraft;
use App\Services\Catalog\ProductFields;

$examples = ['cpu_cores' => '6', 'cpu_threads' => '12', 'base_ghz' => '3.5', 'boost_ghz' => '4.4', 'tdp_watt' => '65', 'recommended_psu_watt' => '550', 'ram_slots' => '4', 'max_memory_gb' => '128', 'm2_slots' => '2',
    'cas_latency' => '16', 'memory_voltage' => '1.35', 'read_mbps' => '5000', 'write_mbps' => '4200', 'power_watt' => '750', 'max_gpu_length_mm' => '360', 'max_cooler_height_mm' => '165', 'cooler_height_mm' => '155', 'radiator_mm' => '240'];
$h = static fn(mixed $v): string => htmlspecialchars((string) $v);
?>
<p class="text-muted" id="product-spec-none"><?= $h(t('pf.choose_category')) ?></p>
<?php foreach (ProductFields::all() as $category => $fields): ?>
<fieldset class="js-spec d-none" data-category="<?= $h($category) ?>" disabled>
    <div class="form-row">
    <?php foreach ($fields as $column => $def): $fid = "spec-$category-$column"; $label = $h(ProductDraft::label($category, $column)) . ($def['required'] ? mi_req() : ''); $req = $def['required'] ? ' data-required="1"' : ''; $name = 'spec[' . $column . ']'; ?>
        <?php if ($def['type'] === 'multi'): ?>
        <div class="form-group col-12" data-multi="<?= $h($column) ?>">
            <span class="d-block mb-1"><?= $label ?></span>
            <?php foreach ($def['options'] as $value => $text): $cid = $fid . '-' . preg_replace('/[^a-z0-9]/i', '', (string) $value); ?>
            <div class="custom-control custom-checkbox custom-control-inline">
                <input class="custom-control-input" type="checkbox" id="<?= $h($cid) ?>" name="<?= $h($name) ?>[]" value="<?= $h($value) ?>">
                <label class="custom-control-label" for="<?= $h($cid) ?>"><?= $h($text) ?></label>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="form-group col-md-4">
            <label for="<?= $h($fid) ?>"><?= $label ?></label>
            <?php if ($def['type'] === 'bool'): ?>
            <select id="<?= $h($fid) ?>" class="form-control" name="<?= $h($name) ?>"><option value=""><?= $h(t('pf.unstated')) ?></option><option value="1"><?= $h(t('pf.yes')) ?></option><option value="0"><?= $h(t('pf.no')) ?></option></select>
            <?php elseif ($def['type'] === 'select' || $def['type'] === 'combo'): ?>
            <select id="<?= $h($fid) ?>" class="form-control" name="<?= $h($name) ?>"<?= $def['type'] === 'combo' ? ' data-combo' : '' ?><?= $req ?>>
                <option value=""><?= $h($def['required'] ? t($def['type'] === 'combo' ? 'pf.pick_or_type' : 'v.select') : t('pf.unstated')) ?></option>
                <?php foreach ($def['options'] as $value => $text): ?><option value="<?= $h($value) ?>"><?= $h($text) ?></option><?php endforeach; ?>
            </select>
            <?php else: ?>
            <input<?= mi_eg($examples[$column] ?? '') ?> id="<?= $h($fid) ?>" class="form-control" type="number" name="<?= $h($name) ?>" min="<?= $h($def['min']) ?>" max="<?= $h($def['max']) ?>" step="<?= $def['type'] === 'decimal' ? '0.01' : '1' ?>"<?= $req ?>>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    <?php endforeach; ?>
    </div>
</fieldset>
<?php endforeach; ?>
