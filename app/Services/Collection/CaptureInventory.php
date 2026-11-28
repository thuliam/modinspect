<?php
declare(strict_types=1);

namespace App\Services\Collection;

use App\Models\CollectionPipeline;
use App\Services\Extraction\RuleBasedListingExtractor;
use App\Services\ProductResolver\ProductResolver;
use App\Services\Review\DuplicateFinder;
use PDO;

/**
 * LS-91 T1 and T4: counts what the collector's files hold and picks the rows that may go to the review queue. It reads the files and the
 * database and writes nothing to either: the caller decides where the curated copy goes, and the original files are never changed.
 *
 * Every row gets exactly one category, the first that applies in the order of CATEGORIES. Only READY rows are curated. A READY row may
 * still be a cross-post; that is reported beside it and shown again in the review queue.
 */
final class CaptureInventory
{
    public const CATEGORIES = [
        'INVALID', 'IN_DATABASE', 'REPEAT_IN_FILES', RowSignals::PERSONAL_DATA, RowSignals::SOLD_OR_RESERVED, RowSignals::DEFECTIVE, RowSignals::BUNDLE,
        RowSignals::NEW_ITEM, RowSignals::OLD_POST, RowSignals::DOUBTFUL_PRICE, 'EXTRACTOR_FLAGGED', 'NO_PRICE', 'NO_MODEL', 'SAME_POST_IN_DATABASE', 'SAME_OFFER_IN_FILES', 'READY',
    ];
    public const MIN_CONFIDENCE = 0.95;
    /** a file written this recently may still be in use by the collector and is left for a later run */
    public const QUIET_SECONDS = 1800;
    public const FILE_PATTERN = '/observations(_batch\d+)?\.json$/';

    public function __construct(private PDO $db, private OfflineEvidenceImportService $importer = new OfflineEvidenceImportService())
    {
    }

    /**
     * @return array{files:list<string>,skipped_recent:list<string>,unreadable:list<string>,rows:list<array>,counts:array<string,int>}
     */
    public function run(string $dir, ?int $now = null): array
    {
        $now ??= time();
        $files = array_values(array_filter(glob(rtrim($dir, '/\\') . '/observations*.json') ?: [], static fn(string $f): bool => preg_match(self::FILE_PATTERN, $f) === 1));
        natsort($files);
        $resolver = new ProductResolver((new CollectionPipeline())->catalog());
        $extractor = new RuleBasedListingExtractor();
        $stored = $this->storedOffers();
        $used = $skipped = $unreadable = $rows = [];
        $seen = $offers = [];
        foreach ($files as $file) {
            if ($now - (int)filemtime($file) < self::QUIET_SECONDS) {
                $skipped[] = basename($file);
                continue;
            }
            try {
                $preview = $this->importer->preview($file, 'real');
            } catch (\Throwable $e) {
                $unreadable[] = basename($file);
                continue;
            }
            $used[] = basename($file);
            foreach ($preview as $p) {
                $record = $p['record'];
                $title = trim((string)($record['listing_title'] ?? $record['title'] ?? ''));
                $price = (float)preg_replace('/[^\d.]/', '', (string)($record['asking_price'] ?? $record['displayed_price'] ?? ''));
                $post = EvidenceFields::postKey((string)($record['source_listing_url'] ?? $record['source_url'] ?? ''));
                $row = ['file' => basename($file), 'row' => $p['row'], 'title' => $title, 'price' => $price, 'post' => $post, 'product_id' => null, 'product' => '',
                    'category' => '', 'flags' => [], 'probable_duplicate' => false, 'record' => $record];
                if ($p['errors'] !== []) {
                    $row['category'] = 'INVALID';
                    $row['flags'] = $p['errors'];
                } elseif ($p['duplicate']) {
                    $row['category'] = 'IN_DATABASE';
                } else {
                    $key = $post . '|' . mb_strtolower($title) . '|' . $price;
                    if (isset($seen[$key])) {
                        $row['category'] = 'REPEAT_IN_FILES';
                    } else {
                        $seen[$key] = true;
                        $candidate = $p['candidate'];
                        $row['flags'] = RowSignals::detect($title, (string)($record['listing_text'] ?? ''), trim((string)($record['ingestion_note'] ?? '') . "\n" . (string)($record['notes'] ?? '')), (string)($record['observed_at'] ?? ''), ListingFields::clean($record));
                        $extraction = $extractor->extract($candidate);
                        $resolution = $resolver->resolve($candidate->title);
                        if ($resolution->productId !== null && $resolution->confidence >= self::MIN_CONFIDENCE) {
                            $row['product_id'] = (int)$resolution->productId;
                            $row['product'] = (string)$resolution->matchedName;
                        }
                        $row['category'] = array_values(array_intersect($row['flags'], RowSignals::EXCLUDING))[0] ?? '';
                        if ($row['category'] === '') {
                            if ($extraction->listingType !== 'single_item' || $extraction->isDeposit || $extraction->isDefective || $extraction->isWantedPost) {
                                $row['category'] = 'EXTRACTOR_FLAGGED';
                                $row['flags'] = array_merge($row['flags'], array_values(array_map('strval', $extraction->raw['quality_flags'] ?? [])));
                            } elseif ($price <= 0) {
                                $row['category'] = 'NO_PRICE';
                            } elseif ($row['product_id'] === null) {
                                $row['category'] = 'NO_MODEL';
                            } else {
                                $offer = $post . '|' . $row['product_id'] . '|' . number_format($price, 2, '.', '');
                                if (isset($stored['offers'][$offer])) {
                                    $row['category'] = 'SAME_POST_IN_DATABASE';
                                } elseif (isset($offers[$offer])) {
                                    $row['category'] = 'SAME_OFFER_IN_FILES';
                                } else {
                                    $offers[$offer] = true;
                                    $row['category'] = 'READY';
                                }
                            }
                        }
                    }
                }
                $rows[] = $row;
            }
        }
        $compare = $stored['rows'];
        foreach ($rows as $i => $row) {
            if ($row['category'] === 'READY') {
                $compare[] = ['id' => 'file' . $i, 'product_id' => $row['product_id'], 'price' => $row['price'], 'post' => $row['post']];
            }
        }
        $duplicates = DuplicateFinder::find($compare);
        $counts = array_fill_keys(self::CATEGORIES, 0);
        foreach ($rows as $i => $row) {
            $rows[$i]['probable_duplicate'] = in_array(RowSignals::POSSIBLE_REPEAT, $row['flags'], true) || in_array(DuplicateFinder::SAME_PRICE_OTHER_POST, $duplicates['file' . $i] ?? [], true);
            $counts[$row['category']]++;
        }
        return ['files' => $used, 'skipped_recent' => $skipped, 'unreadable' => $unreadable, 'rows' => $rows, 'counts' => $counts];
    }

    /** asking rows already stored: the offers (post, model, price) and the shape DuplicateFinder compares */
    private function storedOffers(): array
    {
        $stmt = $this->db->query("SELECT o.id,o.product_id,COALESCE(o.price_value,o.asking_price) price,e.excerpt FROM price_observations o
            LEFT JOIN market_evidence e ON e.raw_observation_id=o.raw_observation_id WHERE o.price_type='asking'");
        $offers = $rows = [];
        while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $post = EvidenceFields::postKey(EvidenceFields::value((string)$r['excerpt'], 'SOURCE_LISTING_URL'));
            if ($post !== '') {
                $offers[$post . '|' . $r['product_id'] . '|' . number_format((float)$r['price'], 2, '.', '')] = true;
            }
            $rows[(int)$r['id']] = ['id' => (int)$r['id'], 'product_id' => (int)$r['product_id'], 'price' => (float)$r['price'], 'post' => $post];
        }
        return ['offers' => $offers, 'rows' => array_values($rows)];
    }

    /**
     * T4: rows whose model could not be named, grouped by the model-like words in the title. A group whose words appear in a catalog name
     * suggests an alias; otherwise it suggests a new product. A person ticks the file; nothing is added from here.
     * @param list<array> $rows rows of run()
     * @return list<array{token:string,rows:int,posts:int,suggestion:string,matches:string,examples:string}>
     */
    public function unknownModels(array $rows): array
    {
        $catalog = [];
        foreach ($this->db->query('SELECT full_name FROM products WHERE is_active=1')->fetchAll(PDO::FETCH_COLUMN) as $name) {
            $catalog[(string)$name] = ' ' . self::squash((string)$name) . ' ';
        }
        $groups = [];
        foreach ($rows as $row) {
            if ($row['category'] !== 'NO_MODEL') {
                continue;
            }
            $token = self::modelToken($row['title']);
            $groups[$token]['rows'] = ($groups[$token]['rows'] ?? 0) + 1;
            $groups[$token]['posts'][$row['post']] = true;
            if (count($groups[$token]['examples'] ?? []) < 3) {
                $groups[$token]['examples'][] = $row['title'];
            }
        }
        $out = [];
        foreach ($groups as $token => $g) {
            $words = $token === 'OTHER' ? '' : self::squash((string)substr((string)strstr($token, ' '), 1));
            $matches = $words === '' ? [] : array_slice(array_keys(array_filter($catalog, static fn(string $n): bool => str_contains($n, $words))), 0, 5);
            $out[] = ['token' => (string)$token, 'rows' => $g['rows'], 'posts' => count($g['posts']),
                'suggestion' => $token === 'OTHER' ? 'READ' : ($matches === [] ? 'NEW_PRODUCT' : 'ALIAS'), 'matches' => implode(' | ', $matches), 'examples' => implode(' | ', $g['examples'])];
        }
        usort($out, static fn(array $a, array $b): int => [$b['posts'], $b['rows'], $a['token']] <=> [$a['posts'], $a['rows'], $b['token']]);
        return $out;
    }

    /** the part of a title that names a model, as "<kind> <words>", or OTHER */
    public static function modelToken(string $title): string
    {
        foreach ([
            'GPU' => '/\b(?:RTX|GTX|GT|RX|ARC)\s*-?\s*[AB]?\d{3,4}(?:\s*(?:Ti\s*SUPER|Ti|SUPER|XTX|XT|GRE))?\b/iu',
            'CPU' => '/\b(?:i[3579][\s-]*\d{4,5}[A-Z]{0,2}|Core\s+Ultra\s+[3579]\s*\d{3}[A-Z]{0,2}|Ryzen\s*[3579]\s*(?:PRO\s*)?\d{4}[A-Z0-9]{0,3}|Xeon\s+[A-Z0-9]+[\s-]*\d{3,4}[A-Z]?|Athlon\s+\w+|Pentium\s+G?\d{4}|G\d{4})\b/iu',
            'MB' => '/\b(?:A|B|H|Z|X)\d{2,3}[A-Z]?(?:[\s-]+[A-Z0-9]+){0,2}\b/u',
            'RAM' => '/\bDDR[345]\b.{0,40}?\b\d{1,3}\s*GB\b|\b\d{1,3}\s*GB\b.{0,40}?\bDDR[345]\b/iu',
            'STORAGE' => '/\b(?:SSD|NVMe|M\.2|HDD)\b.{0,30}?\b\d+\s*(?:GB|TB)\b|\b\d+\s*(?:GB|TB)\b.{0,30}?\b(?:SSD|NVMe|M\.2|HDD)\b/iu',
            'PSU' => '/\b\d{3,4}\s*W\b/iu',
        ] as $kind => $pattern) {
            if (preg_match($pattern, $title, $m) === 1) {
                return $kind . ' ' . strtoupper((string)preg_replace('/\s+/', ' ', trim($m[0])));
            }
        }
        return 'OTHER';
    }

    private static function squash(string $s): string
    {
        return (string)preg_replace('/[^a-z0-9]+/', '', strtolower($s));
    }

    /** CSV for a spreadsheet on this machine; a cell that a spreadsheet would run as a formula is quoted off */
    public static function writeCsv(string $file, array $header, array $lines): void
    {
        $h = fopen($file, 'wb');
        if ($h === false) {
            throw new \RuntimeException('CSV_NOT_WRITABLE');
        }
        fwrite($h, "\xEF\xBB\xBF");
        foreach (array_merge([$header], $lines) as $line) {
            fputcsv($h, array_map(static fn($v): string => preg_match('/^[=+\-@\t\r]/', (string)$v) === 1 ? "'" . $v : (string)$v, $line), ',', '"', '\\');
        }
        fclose($h);
    }
}
