<?php
declare(strict_types=1);

namespace App\Services\Review;

use App\Services\Catalog\RamListing;
use App\Services\Catalog\RamMatcher;
use PDO;

/** For the review page: what the system reads from a RAM listing, and which of those facts contradict the product it hangs on. Read-only. */
final class RamReviewFacts
{
    private const COMPARED = ['memory_type', 'memory_speed_mhz', 'capacity_gb', 'kit_modules', 'brand', 'series', 'form_factor'];

    public function __construct(private PDO $db) {}

    /** @return array{facts:array<string,mixed>,conflicts:list<string>}|null null when the observation is not on a RAM product */
    public function forObservation(int $observationId): ?array
    {
        $stmt = $this->db->prepare("SELECT r.raw_title, e.excerpt, p.full_name, p.model_name, p.memory_type, p.memory_speed_mhz, p.capacity_gb, p.kit_modules, p.form_factor, b.name brand
            FROM price_observations o JOIN products p ON p.id = o.product_id JOIN product_categories c ON c.id = p.category_id AND c.slug = 'ram'
            LEFT JOIN brands b ON b.id = p.brand_id LEFT JOIN raw_price_observations r ON r.id = o.raw_observation_id LEFT JOIN market_evidence e ON e.raw_observation_id = r.id
            WHERE o.id = ? LIMIT 1");
        $stmt->execute([$observationId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) { return null; }
        $facts = RamListing::fromStored((string) $row['raw_title'], (string) $row['excerpt']);
        $product = RamMatcher::productFacts($row);
        $plain = static fn(mixed $v): string => preg_replace('/[^a-z0-9]/', '', strtolower((string) $v)) ?? '';
        $conflicts = [];
        foreach (self::COMPARED as $k) {
            // only what both sides state can contradict; a listing that says nothing about the form factor is not a conflict
            if (($facts[$k] ?? null) !== null && ($product[$k] ?? null) !== null && $plain($facts[$k]) !== $plain($product[$k])) { $conflicts[] = $k; }
        }
        return ['facts' => $facts, 'conflicts' => $conflicts];
    }
}
