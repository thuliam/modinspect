<?php
declare(strict_types=1);

namespace App\Services\Catalog;

use PDO;

/**
 * LS-101: non-interactive catalog import for a collection round's candidate files
 * (cpu_gpu_<n>_products.csv + cpu_gpu_<n>_aliases.csv + ram_candidates.csv + storage_candidates.csv).
 *
 * This is thin orchestration only — every validation and write is delegated to the existing
 * import services (ProductImport / RamImport / StorageImport / AliasImport), the same ones the
 * admin Import Centre uses, so the CLI can never diverge from the web path. The CSV reader is the
 * shared GameFpsImport::readFile (header row, BOM-tolerant). What is genuinely new here:
 *   - reading a whole candidate directory and running the four kinds in dependency order
 *     (products first, then aliases, which resolve against the just-created products);
 *   - a provenance gate for the spec-class kinds (RAM/SSD): a row must trace to real posts
 *     (unmatched_rows_served >= a threshold) or it is dropped, never guessed;
 *   - a conflict-free guard: dry-run is the default and apply refuses to write unless the plan
 *     is clean (no refused rows, no alias conflicts, and — unless explicitly allowed — no updates
 *     to products that already exist). The whole apply runs in one transaction.
 */
final class CandidateImport
{
    /** provenance column carried by the RAM/SSD candidate files */
    public const PROVENANCE_COLUMN = 'unmatched_rows_served';
    /** a spec class must serve at least this many real unmatched posts to be imported */
    public const DEFAULT_MIN_ROWS_SERVED = 2;

    /** candidate file name for each kind, relative to the round directory */
    public const FILES = [
        'products' => 'cpu_gpu_17_products.csv',
        'aliases'  => 'cpu_gpu_17_aliases.csv',
        'ram'      => 'ram_candidates.csv',
        'storage'  => 'storage_candidates.csv',
    ];

    public const KINDS = ['products', 'aliases', 'ram', 'storage'];

    /** read a candidate CSV through the shared reader; [] when the file is missing or empty */
    public static function readCsv(string $path): array
    {
        if (!is_file($path)) { return []; }
        return GameFpsImport::readFile($path);
    }

    /**
     * Provenance gate for the spec-class kinds. A row is kept only when it carries a numeric
     * provenance count >= $min; otherwise it is dropped and never imported (no guessing).
     *
     * @return array{kept: list<array<string,mixed>>, dropped: list<array{label:string,served:?int,reason:string}>}
     */
    public static function filterProvenance(array $rows, int $min): array
    {
        $kept = []; $dropped = [];
        foreach ($rows as $row) {
            $raw = trim((string) ($row[self::PROVENANCE_COLUMN] ?? ''));
            $label = trim((string) ($row['brand'] ?? '') . ' ' . (string) ($row['series'] ?? '') . ' '
                . (string) ($row['memory_type'] ?? $row['media_type'] ?? '') . ' '
                . (string) ($row['capacity_gb'] ?? '') . 'GB');
            if ($raw === '' || !ctype_digit($raw)) {
                $dropped[] = ['label' => $label, 'served' => null, 'reason' => 'no ' . self::PROVENANCE_COLUMN . ' (not traceable to a real post)'];
                continue;
            }
            $served = (int) $raw;
            if ($served < $min) {
                $dropped[] = ['label' => $label, 'served' => $served, 'reason' => "served $served real posts (below the $min minimum)"];
                continue;
            }
            $kept[] = $row;
        }
        return ['kept' => $kept, 'dropped' => $dropped];
    }

    /**
     * Count a product/ram/storage plan and pull out the rows that are not clean "create"s:
     * refused rows (validation failures) and updates (the slug already exists — a collision with
     * the live catalog that an additive import should surface, not silently overwrite).
     *
     * @return array{create:int,update:int,refused:int,refusals:list<array{line:int,name:string,error:string}>,updates:list<array{line:int,slug:string,name:string}>}
     */
    public static function summarizePlan(array $plan): array
    {
        $create = 0; $update = 0; $refused = 0; $refusals = []; $updates = [];
        foreach ($plan as $p) {
            $action = (string) ($p['action'] ?? '');
            switch ($action) {
                case 'create': $create++; break;
                case 'update':
                    $update++;
                    $updates[] = ['line' => (int) $p['line'], 'slug' => (string) $p['slug'], 'name' => (string) $p['name']];
                    break;
                case 'refused':
                    $refused++;
                    $refusals[] = ['line' => (int) $p['line'], 'name' => (string) $p['name'], 'error' => (string) ($p['error'] ?? 'refused')];
                    break;
                default:
                    // an action the import service was not expected to emit: fail closed (treat as a refusal so apply is
                    // blocked), but name it so the cause is visible rather than hidden behind a generic "refused" count
                    $refused++;
                    $refusals[] = ['line' => (int) ($p['line'] ?? 0), 'name' => (string) ($p['name'] ?? ''), 'error' => 'unexpected plan action "' . $action . '"'];
            }
        }
        return ['create' => $create, 'update' => $update, 'refused' => $refused, 'refusals' => $refusals, 'updates' => $updates];
    }

    /** slug => product id for alias planning; $plannedCreateSlugs get a placeholder id so a dry-run can preview "new" instead of "unknown_product" */
    public static function aliasSlugIds(PDO $db, array $plannedCreateSlugs = []): array
    {
        $ids = [];
        foreach ($db->query('SELECT id, slug FROM products')->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $ids[strtolower((string) $r['slug'])] = (int) $r['id'];
        }
        foreach ($plannedCreateSlugs as $slug) {
            $s = strtolower((string) $slug);
            if (!isset($ids[$s])) { $ids[$s] = -1; } // placeholder; a real apply re-plans against the written rows
        }
        return $ids;
    }

    /** normalized_alias => product id, the aliases that already exist */
    public static function existingAliases(PDO $db): array
    {
        $ex = [];
        foreach ($db->query('SELECT normalized_alias, product_id FROM product_aliases')->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $ex[(string) $r['normalized_alias']] = (int) $r['product_id'];
        }
        return $ex;
    }

    /**
     * Insert only the alias plan rows judged "new", using the same statement the admin controller
     * uses. $slugToId must hold real product ids. Returns the number inserted.
     */
    public static function insertNewAliases(PDO $db, array $aliasPlanRows, array $slugToId): int
    {
        $stmt = $db->prepare('INSERT INTO product_aliases (product_id, alias_text, normalized_alias, source_note, confidence, created_at, updated_at) VALUES (:p, :a, :n, :s, 100, NOW(), NOW())');
        $added = 0;
        foreach ($aliasPlanRows as $r) {
            if ($r['status'] !== 'new') { continue; }
            $id = $slugToId[strtolower((string) $r['slug'])] ?? null;
            if ($id === null || $id < 0) { continue; } // never insert against a placeholder
            $stmt->execute(['p' => $id, 'a' => $r['alias'], 'n' => AliasImport::normalize((string) $r['alias']), 's' => $r['source'] ?? 'Bulk import']);
            $added++;
        }
        return $added;
    }

    /**
     * Plan the whole round and, when $apply is true and the plan is conflict-free, write it in one
     * transaction. The return value is a structured report the CLI prints; it never echoes.
     *
     * @param array{dir:string, apply?:bool, minRows?:int, only?:list<string>, allowUpdates?:bool} $opts
     * @return array<string,mixed>
     */
    public static function run(PDO $db, array $opts): array
    {
        $dir = rtrim((string) $opts['dir'], '/\\');
        $apply = (bool) ($opts['apply'] ?? false);
        $minRows = (int) ($opts['minRows'] ?? self::DEFAULT_MIN_ROWS_SERVED);
        $only = $opts['only'] ?? self::KINDS;
        $allowUpdates = (bool) ($opts['allowUpdates'] ?? false);
        $only = array_values(array_intersect(self::KINDS, $only));

        $report = ['dir' => $dir, 'apply' => $apply, 'minRows' => $minRows, 'only' => $only, 'kinds' => [], 'blockers' => [], 'applied' => null];

        // --- plan the spec kinds and products (aliases depend on the product plan) ---
        $plans = [];       // kind => plan (product/ram/storage)
        $provenance = [];  // kind => dropped rows
        $plannedCreateSlugs = [];

        foreach (['products', 'ram', 'storage'] as $kind) {
            if (!in_array($kind, $only, true)) { continue; }
            $rows = self::readCsv($dir . '/' . self::FILES[$kind]);
            if ($kind === 'ram' || $kind === 'storage') {
                $prov = self::filterProvenance($rows, $minRows);
                $provenance[$kind] = $prov['dropped'];
                $rows = $prov['kept'];
            }
            $plan = match ($kind) {
                'ram' => RamImport::plan($db, $rows),
                'storage' => StorageImport::plan($db, $rows),
                default => ProductImport::plan($db, $rows),
            };
            $plans[$kind] = $plan;
            $summary = self::summarizePlan($plan);
            $report['kinds'][$kind] = ['rows' => count($rows), 'summary' => $summary, 'dropped' => $provenance[$kind] ?? []];
            foreach ($plan as $p) { if ($p['action'] === 'create') { $plannedCreateSlugs[] = $p['slug']; } }
            if ($summary['refused'] > 0) { $report['blockers'][] = "$kind: {$summary['refused']} refused row(s)"; }
            if (!$allowUpdates && $summary['update'] > 0) { $report['blockers'][] = "$kind: {$summary['update']} row(s) would UPDATE an existing slug (not additive — pass allowUpdates to permit)"; }
        }

        // --- aliases (preview against existing + planned-create product slugs) ---
        $aliasPlan = null;
        if (in_array('aliases', $only, true)) {
            $text = @file_get_contents($dir . '/' . self::FILES['aliases']);
            $text = is_string($text) ? $text : '';
            $ids = self::aliasSlugIds($db, $plannedCreateSlugs);
            $aliasPlan = AliasImport::plan($text, $ids, self::existingAliases($db));
            $report['kinds']['aliases'] = ['counts' => $aliasPlan['counts'], 'truncated' => $aliasPlan['truncated']];
            if ($aliasPlan['counts']['conflict'] > 0) { $report['blockers'][] = "aliases: {$aliasPlan['counts']['conflict']} alias(es) conflict with another product"; }
            if ($aliasPlan['counts']['invalid'] > 0) { $report['blockers'][] = "aliases: {$aliasPlan['counts']['invalid']} invalid line(s)"; }
        }

        if (!$apply) {
            $report['note'] = $report['blockers'] === [] ? 'dry-run clean; pass apply=true to write' : 'dry-run has blockers; resolve them before apply';
            return $report;
        }

        if ($report['blockers'] !== []) {
            $report['note'] = 'apply refused: the plan is not conflict-free';
            return $report;
        }

        // --- apply, one transaction for the whole round ---
        $own = !$db->inTransaction();
        if ($own) { $db->beginTransaction(); }
        try {
            $applied = ['products_created' => 0, 'products_updated' => 0, 'ram_created' => 0, 'ram_updated' => 0, 'storage_created' => 0, 'storage_updated' => 0, 'aliases_added' => 0];
            if (isset($plans['products'])) { $r = ProductImport::apply($db, $plans['products']); $applied['products_created'] = $r['created']; $applied['products_updated'] = $r['updated']; }
            if (isset($plans['ram']))      { $r = RamImport::apply($db, $plans['ram']);         $applied['ram_created'] = $r['created'];      $applied['ram_updated'] = $r['updated']; }
            if (isset($plans['storage']))  { $r = StorageImport::apply($db, $plans['storage']);  $applied['storage_created'] = $r['created'];  $applied['storage_updated'] = $r['updated']; }
            if ($aliasPlan !== null) {
                // re-plan against the real, now-written products so slugs resolve to real ids
                $realIds = self::aliasSlugIds($db);
                $realPlan = AliasImport::plan((string) @file_get_contents($dir . '/' . self::FILES['aliases']), $realIds, self::existingAliases($db));
                $applied['aliases_added'] = self::insertNewAliases($db, $realPlan['rows'], $realIds);
            }
            if ($own) { $db->commit(); }
            $report['applied'] = $applied;
            $report['note'] = 'applied';
        } catch (\Throwable $e) {
            if ($own && $db->inTransaction()) { $db->rollBack(); }
            throw $e;
        }
        return $report;
    }
}
