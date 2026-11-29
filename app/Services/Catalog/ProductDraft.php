<?php
declare(strict_types=1);

namespace App\Services\Catalog;

use App\Core\Lang;
use PDO;

/**
 * What the Admin product window sends, turned into the row to store: the common fields, the spec fields of the category (ProductFields), and names for
 * whatever the editor left empty. The same reading serves the live preview. Writes nothing.
 */
final class ProductDraft
{
    private const MIN_YEAR = 1990;

    public static function label(string $category, string $column): string
    {
        $own = Lang::t("pf.f.$category.$column");
        return $own !== "pf.f.$category.$column" ? $own : Lang::t("pf.f.$column");
    }

    /**
     * @param array<string,mixed> $in the request fields
     * @return array{values:array<string,mixed>,spec:array<string,mixed>,errors:list<string>,category:string,brand:string,codes:list<array{field:string,code:string}>}
     */
    public static function build(PDO $db, array $in, ?int $id): array
    {
        $text = static fn(string $k): string => is_scalar($in[$k] ?? '') ? trim((string) ($in[$k] ?? '')) : '';
        $errors = [];
        $existing = null;
        if ($id !== null) {
            $st = $db->prepare('SELECT * FROM products WHERE id = ?'); $st->execute([$id]);
            $existing = $st->fetch(PDO::FETCH_ASSOC) ?: null;
            if ($existing === null) { $errors[] = Lang::t('md.err.NOT_FOUND'); }
        }
        $st = $db->prepare('SELECT slug FROM product_categories WHERE id = ?'); $st->execute([(int) $text('category_id')]);
        $category = (string) ($st->fetchColumn() ?: '');
        $st = $db->prepare('SELECT name FROM brands WHERE id = ?'); $st->execute([(int) $text('brand_id')]);
        $brand = (string) ($st->fetchColumn() ?: '');
        if ($category === '' || $brand === '') { $errors[] = Lang::t('pf.err.CATEGORY_BRAND'); }

        // a model moved to another category is read like a new one: its old category's facts do not count
        $sameCategory = $existing !== null && (int) $existing['category_id'] === (int) $text('category_id');
        $spec = ProductFields::read($category, is_array($in['spec'] ?? null) ? $in['spec'] : [], $sameCategory ? $existing : null, $brand);
        foreach ($spec['errors'] as $e) { $errors[] = Lang::t('pf.err.' . $e['code'], ['field' => self::label($category, $e['field'])]); }

        $year = $text('release_year');
        if ($year !== '' && (preg_match('/^\d{4}$/', $year) !== 1 || (int) $year < self::MIN_YEAR || (int) $year > (int) date('Y') + 1)) { $errors[] = Lang::t('pf.err.YEAR'); }

        $typed = $text('model_name');
        $names = ProductFields::names($category, $brand, $typed, $spec['values']);
        // RAM: the model box takes the series, the stored model name states the whole spec (an already complete name is kept)
        $model = $category === 'ram' && $names['model'] !== '' && preg_match('/\bDDR[345]\b/i', $typed) !== 1 ? $names['model'] : ($typed !== '' ? $typed : $names['model']);
        $full = $text('full_name') !== '' ? $text('full_name') : $names['full'];
        $slug = ProductImport::slug($text('slug') !== '' ? $text('slug') : ($text('full_name') !== '' ? $full : $names['slug']));
        $summary = $text('spec_summary') !== '' ? $text('spec_summary') : $names['summary'];
        if ($model === '' || $full === '' || $slug === '') { $errors[] = Lang::t('pf.err.NAME'); }
        foreach ([[$model, 160], [$full, 255], [$slug, 190]] as [$value, $max]) { if (mb_strlen($value) > $max) { $errors[] = Lang::t('pf.err.NAME_LONG'); break; } }

        $values = [
            'category_id' => (int) $text('category_id'), 'brand_id' => (int) $text('brand_id'), 'model_name' => $model, 'slug' => $slug, 'full_name' => $full,
            'generation' => $text('generation') ?: null, 'release_year' => $year === '' ? null : (int) $year, 'spec_summary' => $summary ?: null,
            'image_path' => $text('image_path') ?: null, 'is_active' => isset($in['is_active']) ? 1 : 0,
        ] + $spec['values'];
        return ['values' => $values, 'spec' => $spec['values'], 'errors' => array_values(array_unique($errors)), 'category' => $category, 'brand' => $brand, 'codes' => $spec['errors']];
    }

    /** @return array{names:array<string,string>,problems:list<string>,duplicates:list<string>,similar:list<string>} */
    public static function preview(PDO $db, array $in, ?int $id): array
    {
        $draft = self::build($db, $in, $id);
        $v = $draft['values']; $category = $draft['category'];
        // while typing, an empty required box is not a problem yet; a combination that cannot exist is
        $problems = [];
        foreach ($draft['codes'] as $e) { if ($e['code'] !== 'REQUIRED') { $problems[] = Lang::t('pf.err.' . $e['code'], ['field' => self::label($category, $e['field'])]); } }
        $duplicates = []; $similar = [];
        if ($v['slug'] !== '') {
            $st = $db->prepare('SELECT full_name FROM products WHERE id <> ? AND (slug = ? OR LOWER(full_name) = LOWER(?)) ORDER BY id LIMIT 3');
            $st->execute([(int) $id, $v['slug'], $v['full_name']]);
            $duplicates = $st->fetchAll(PDO::FETCH_COLUMN);
        }
        // for these the required specs are what the model is, so the same set under the same brand is worth a look
        if (in_array($category, ['ram', 'storage', 'psu'], true)) {
            $where = ['id <> ?', 'brand_id = ?', 'category_id = ?', 'is_active = 1']; $args = [(int) $id, $v['brand_id'], $v['category_id']]; $complete = true;
            foreach (ProductFields::of($category) as $column => $def) {
                if (!$def['required']) { continue; }
                if (($draft['spec'][$column] ?? null) === null) { $complete = false; break; }
                $where[] = "$column = ?"; $args[] = $draft['spec'][$column];
            }
            if ($complete) {
                $st = $db->prepare('SELECT full_name FROM products WHERE ' . implode(' AND ', $where) . ' ORDER BY id LIMIT 5'); $st->execute($args);
                $similar = array_values(array_diff($st->fetchAll(PDO::FETCH_COLUMN), $duplicates));
            }
        }
        return ['names' => ['model' => (string) $v['model_name'], 'full' => (string) $v['full_name'], 'slug' => (string) $v['slug'], 'summary' => (string) $v['spec_summary']],
            'problems' => array_values(array_unique($problems)), 'duplicates' => $duplicates, 'similar' => $similar];
    }

    /** the submitted fields by field name, to put back into the window after a refused save; the token and files are never kept */
    public static function record(array $in): array
    {
        $out = [];
        foreach (['product_id', 'category_id', 'brand_id', 'model_name', 'release_year', 'generation', 'full_name', 'slug', 'spec_summary', 'image_path'] as $k) { $out[$k] = is_scalar($in[$k] ?? '') ? (string) ($in[$k] ?? '') : ''; }
        $out['is_active'] = isset($in['is_active']) ? '1' : '0';
        foreach (ProductFields::columns() as $column) {
            $v = $in['spec'][$column] ?? null;
            if ($v !== null) { $out[$column] = is_array($v) ? implode(';', array_filter($v, 'is_string')) : (is_scalar($v) ? (string) $v : ''); }
        }
        return $out;
    }
}
