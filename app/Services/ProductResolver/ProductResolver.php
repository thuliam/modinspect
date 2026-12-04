<?php
declare(strict_types=1);

namespace App\Services\ProductResolver;

use App\Data\ProductResolution;
use App\Services\Catalog\RamListing;
use App\Services\Catalog\RamMatcher;
use App\Services\Validation\ModelMarker;

final class ProductResolver
{
    /**
     * @param array<int,array{id:int,full_name:string,aliases:array<int,string>}> $catalog
     */
    public function __construct(private array $catalog)
    {
    }

    /** @param array<string,mixed> $ramGiven the collector's ram_* fields, when the record carries them */
    public function resolve(string $title, array $ramGiven = []): ProductResolution
    {
        // memory is matched by its stated specs only: a bus speed such as 3200 is not a model number
        if (RamListing::isRamListing($title)) {
            return $this->resolveRam($title, $ramGiven);
        }
        // LS-95: amounts written as money are blanked first, so a price is never read as a model number
        $title = PriceText::strip($title);
        // LS-98: a model named only to compare the item against ("แรงเทียบ RTX 3070", "ใกล้เคียง RTX 3060") is not the model for sale
        $title = ComparisonReference::strip($title);
        // LS-99: a model named in a trade ("รับเทิร์น RTX 3050", "trade for RTX 2060") is the trade-in, not the model for sale
        $title = TradeReference::strip($title);
        $normalizedTitle = $this->normalize($title);
        $titleMarkers = ModelMarker::all($title);
        $best = [null, null, 0.0, 'none', 0];

        foreach ($this->catalog as $product) {
            // LS-82: a title that names only another hardware category (a DDR5 kit, a motherboard) never resolves to this product
            if (!empty($product['category']) && \App\Services\Catalog\SpecConsistency::categoryConflict($title, (string)$product['category']) !== null) { continue; }
            // LS-95: a 5500GT is not a 5500
            if ($this->namesAnotherVariant($title, (string)$product['full_name'])) { continue; }
            $productMarkers = ModelMarker::all((string)$product['full_name']);
            $names = array_merge([(string)$product['full_name']], $product['aliases'] ?? []);
            foreach ($names as $name) {
                $normalizedName = $this->normalize($name);
                if ($normalizedName === '') {
                    continue;
                }

                $nameMarkers = ModelMarker::all($name);
                $effectiveNameMarkers = $nameMarkers ?: $productMarkers;
                $sharedMarkers = array_values(array_intersect($titleMarkers, $effectiveNameMarkers));
                if ($titleMarkers !== [] && $effectiveNameMarkers !== [] && $sharedMarkers === []) {
                    continue;
                }

                if (str_contains($normalizedTitle, $normalizedName)) {
                    // LS-95: an alias that is only a number must still agree with the family and suffix the title states
                    if (ctype_digit($normalizedName) && !$this->sameSuffixAndFamily($title, (string)$product['full_name'])) { continue; }
                    $score = $normalizedName === $normalizedTitle ? 1.0 : min(0.99, 0.82 + strlen($normalizedName) / max(strlen($normalizedTitle), 1));
                    if ($sharedMarkers !== []) {
                        $score = max($score, 0.98);
                    }
                    if ($score > $best[2] || ($score === $best[2] && strlen($normalizedName) > $best[4])) {
                        $best = [(int)$product['id'], (string)$product['full_name'], $score, $sharedMarkers !== [] ? 'model_marker_alias' : 'alias_contains', strlen($normalizedName)];
                    }
                    continue;
                }

                if ($sharedMarkers !== []) {
                    // a number alone is weak evidence: the model suffix (Ti/Super/XT...) and the product family (Ryzen/RTX/...) must also agree
                    if (!$this->sameSuffixAndFamily($title, (string)$product['full_name'])) {
                        continue;
                    }
                    $score = 0.96;
                    if (($titleMarkers[0] ?? null) !== null && in_array($titleMarkers[0], $sharedMarkers, true)) {
                        $score = 0.985;
                    }
                    if ($score > $best[2] || ($score === $best[2] && strlen($normalizedName) > $best[4])) {
                        $best = [(int)$product['id'], (string)$product['full_name'], $score, 'model_marker', strlen($normalizedName)];
                    }
                    continue;
                }

                similar_text($normalizedTitle, $normalizedName, $percent);
                $score = $percent / 100;
                if ($score > $best[2] && $score >= 0.84) {
                    $best = [(int)$product['id'], (string)$product['full_name'], $score, 'similarity', strlen($normalizedName)];
                }
            }
        }

        // a title that names two processor or graphics card models is not given to one of them
        if ($best[0] !== null && $this->isProcessorOrCard($best[0], (string)$best[1]) && count(ModelMentions::distinct($title)) > 1) {
            return new ProductResolution(null, null, 0.0, 'two_models');
        }

        return new ProductResolution($best[0], $best[1], round($best[2], 4), $best[3]);
    }

    /** A board or a cooler title may list the processors it supports, so only a processor or graphics card match is refused for naming two. */
    private function isProcessorOrCard(int $id, string $name): bool
    {
        foreach ($this->catalog as $product) {
            if ((int)$product['id'] === $id && !empty($product['category'])) {
                return in_array(strtolower((string)$product['category']), ['cpu', 'gpu'], true);
            }
        }
        return ModelMarker::category(ModelMarker::primary($name)) !== null;
    }

    private function resolveRam(string $title, array $given): ProductResolution
    {
        $facts = RamListing::facts($title, $given);
        if (!RamMatcher::complete($facts)) {
            return new ProductResolution(null, null, 0.0, 'ram_spec_incomplete');
        }
        $ram = array_values(array_filter($this->catalog, static fn(array $p): bool => empty($p['category']) ? preg_match('/ddr[345]/i', (string)$p['full_name']) === 1 : strtolower((string)$p['category']) === 'ram'));
        $hit = RamMatcher::match($facts, $ram);
        return $hit === null
            ? new ProductResolution(null, null, 0.0, 'ram_spec_no_product')
            : new ProductResolution($hit['id'], $hit['full_name'], RamMatcher::CONFIDENCE[$hit['level']], 'ram_' . $hit['level']);
    }

    /** Suffix words and family words must match between a title and a product name for a marker-only (number) match. */
    private function sameSuffixAndFamily(string $title, string $productName): bool
    {
        $suffix = static function (string $v): array {
            $v = preg_replace('/\b(rtx|gtx)\s*(\d{4})s(?![a-z\d])/i', '$1 $2 super', $v) ?? $v;   // LS-95: "RTX 4070S" is the Super
            preg_match_all('/(?<![a-z])(ti|super|xtx|xt|gre)(?![a-z])/', mb_strtolower($v, 'UTF-8'), $m);
            $set = array_values(array_unique($m[1])); sort($set);
            return $set;
        };
        if ($suffix($title) !== $suffix($productName)) {
            return false;
        }
        // a memory kit (DDR3/4/5 in its name) is only matched by a title that talks about DDR memory
        if (preg_match('/ddr\d/i', $productName) === 1 && preg_match('/ddr/i', $title) !== 1) {
            return false;
        }
        $family = static function (string $v): array {
            preg_match_all('/(?<![a-z])(ryzen|rtx|gtx|rx|radeon|geforce|arc|i[3579])(?![a-z])/', mb_strtolower($v, 'UTF-8'), $m);
            return array_values(array_unique($m[1]));
        };
        $t = $family($title); $p = $family($productName);
        // a title that names a family while the product names none of it (a Ryzen title against a RAM kit) is not a match
        if ($t === []) {
            return true;
        }
        return $p !== [] && array_intersect($t, $p) !== [];
    }

    /** True when every place the title writes the product's model number has variant letters on it that the product's name does not. */
    private function namesAnotherVariant(string $title, string $productName): bool
    {
        $product = $this->normalize($productName);
        if (preg_match_all('/(?<!\d)(\d{3,5})(x3d|xtx|xt|x|gre|gt|ge|g|super|ti|s|kf|ks|k|f|t|e|hx|h|u|m)?(?![a-z\d])/', mb_strtolower($title, 'UTF-8'), $m, PREG_SET_ORDER) === false) { return false; }
        $other = [];
        $same = [];
        foreach ($m as $hit) {
            if (!str_contains($product, $hit[1])) { continue; }
            if (str_contains($product, $hit[0])) { $same[$hit[1]] = true; } else { $other[$hit[1]] = true; }
        }
        return array_diff_key($other, $same) !== [];
    }

    private function normalize(string $value): string
    {
        return preg_replace('/[^a-z0-9ก-๙]+/iu', '', mb_strtolower($value, 'UTF-8')) ?? '';
    }
}
