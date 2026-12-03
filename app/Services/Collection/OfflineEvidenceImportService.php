<?php
declare(strict_types=1);

namespace App\Services\Collection;

use App\Core\Database;
use App\Data\ProductResolution;
use App\Data\SearchCandidate;
use App\Data\SearchRequest;
use App\Models\CollectionPipeline;
use App\Services\Catalog\RamListing;
use App\Services\Extraction\RuleBasedListingExtractor;
use App\Services\ProductResolver\ProductResolver;
use App\Services\Providers\OfflineFileProvider;
use App\Services\Review\ListingTitleNormalizer;
use App\Services\Validation\ObservationValidator;
use PDO;

final class OfflineEvidenceImportService
{
    public const MAX_FILE_BYTES = 5242880;
    private const MAX_ROWS = 1000;
    private const MAX_TITLE_LENGTH = 240;
    private const MAX_TEXT_LENGTH = 2000;
    private const SUPPORTED_CURRENCIES = ['THB', ''];
    /** optional RAM facts a record may carry (docs/CODEX_DRAM_PROMPT_TH.md) */
    private const RAM_FIELDS = ['ram_brand', 'ram_series', 'ram_type', 'ram_form', 'ram_bus_mhz', 'ram_module_count', 'ram_module_gb', 'ram_total_gb', 'ram_kit_text', 'ram_cl', 'ram_rgb', 'ram_ecc', 'ram_mixed', 'ram_part_number', 'ram_facts_basis', 'price_basis'];

    private PDO $db;
    private CollectionPipeline $pipeline;
    private RuleBasedListingExtractor $extractor;
    private ObservationValidator $validator;
    private ListingTitleNormalizer $titleNormalizer;

    public function __construct()
    {
        global $config;
        $this->db = Database::connection($config['db']);
        $this->pipeline = new CollectionPipeline();
        $this->extractor = new RuleBasedListingExtractor();
        $this->validator = new ObservationValidator(false);
        $this->titleNormalizer = new ListingTitleNormalizer();
    }

    /** $actorId is the signed-in admin when the import runs from the web; the command line passes none */
    public function import(string $file, string $dataset = 'test', bool $dryRun = false, int $limit = 100, ?int $actorId = null): array
    {
        $started = microtime(true);
        $startedAt = date('Y-m-d H:i:s');
        $runId = 'offline-import-' . date('YmdHis') . '-' . bin2hex(random_bytes(4));
        $dataset = strtolower(trim($dataset));
        // 'owner_text' = owner-collected text without a listing URL (DL-013, provenance grade OWNER_TEXT_NO_URL): lower grade, never 'real'.
        $dataset = in_array($dataset, ['real', 'owner_text'], true) ? $dataset : 'test';
        $limit = max(1, min($limit, self::MAX_ROWS));

        $summary = [
            'run_id' => $runId,
            'provider' => 'offline_file_import',
            'dry_run' => $dryRun,
            'dataset' => strtoupper($dataset),
            'file' => basename($file),
            'format' => null,
            'records_scanned' => 0,
            'valid_rows' => 0,
            'invalid_rows' => 0,
            'duplicate_rows' => 0,
            'source_policy_blocked' => 0,
            'estimated_candidate_count' => 0,
            'candidates_created' => 0,
            'evidence_created' => 0,
            'extractions_created' => 0,
            'reviews_created' => 0,
            'green' => 0,
            'amber' => 0,
            'red' => 0,
            'source_distribution' => [],
            'product_hints' => [],
            'row_errors' => [],
            'duration_ms' => 0,
        ];

        $path = $this->safePath($file);
        if ($path === null || !is_file($path) || !is_readable($path)) {
            $summary['row_errors'][] = ['row' => null, 'errors' => ['FILE_NOT_READABLE']];
            $summary['invalid_rows']++;
            return $this->finishSummary($summary, $started);
        }
        if (filesize($path) > self::MAX_FILE_BYTES) {
            $summary['row_errors'][] = ['row' => null, 'errors' => ['FILE_TOO_LARGE']];
            $summary['invalid_rows']++;
            return $this->finishSummary($summary, $started);
        }

        try {
            [$format, $records] = $this->parseFile($path);
            $summary['format'] = $format;
        } catch (\Throwable $e) {
            $summary['row_errors'][] = ['row' => null, 'errors' => [$this->safeError($e->getMessage())]];
            $summary['invalid_rows']++;
            return $this->finishSummary($summary, $started);
        }

        $records = array_slice($records, 0, $limit);
        $summary['records_scanned'] = count($records);
        $planned = [];

        foreach ($records as $record) {
            $rowNumber = (int)$record['_row'];
            $record = CaptureMethod::apply($record);   // P1: an owner transcription is frozen here (canonical JSON + SHA-256)
            $validation = $this->validateRecord($record, $dataset);
            if ($validation !== []) {
                $summary['invalid_rows']++;
                $summary['row_errors'][] = ['row' => $rowNumber, 'errors' => $validation];
                continue;
            }

            $sourceKey = $this->sourceKey($record, $dataset);
            $sourceName = $this->sourceName($record, $dataset);
            $summary['source_distribution'][$sourceKey] = ($summary['source_distribution'][$sourceKey] ?? 0) + 1;
            if (!empty($record['product_hint'])) {
                $summary['product_hints'][] = (string)$record['product_hint'];
            }

            $candidate = $this->candidateFromRecord($record, $dataset, $runId, $sourceName);
            if ($this->isDuplicateAny($sourceKey, $this->candidateHashes($candidate, $record, $sourceName))) {
                $summary['duplicate_rows']++;
                continue;
            }

            if (!$dryRun) {
                $source = $this->ensureSource($record, $dataset, $sourceKey, $sourceName);
                if (!$this->sourceCanImport($source)) {
                    $summary['source_policy_blocked']++;
                    $summary['row_errors'][] = ['row' => $rowNumber, 'errors' => ['SOURCE_PAUSED_OR_DISABLED']];
                    continue;
                }
                $planned[] = ['record' => $record, 'candidate' => $candidate, 'source_id' => (int)$source['id']];
            } else {
                $planned[] = ['record' => $record, 'candidate' => $candidate, 'source_id' => null];
            }
            $summary['valid_rows']++;
        }

        $summary['product_hints'] = array_values(array_unique($summary['product_hints']));
        $summary['estimated_candidate_count'] = count($planned);
        ksort($summary['source_distribution']);

        if ($dryRun) {
            return $this->finishSummary($summary, $started);
        }

        $provider = new OfflineFileProvider(array_column($planned, 'candidate'));
        $resultSet = $provider->search(new SearchRequest('offline_file_import', null, count($planned)));
        $resolver = new ProductResolver($this->pipeline->catalog());

        foreach ($planned as $index => $item) {
            /** @var SearchCandidate $candidate */
            $candidate = $resultSet->candidates[$index];
            $sourceId = (int)$item['source_id'];
            $jobId = $this->startImportJob($sourceId, $runId, $candidate);
            $extraction = $this->extractor->extract($candidate);
            $resolution = $this->resolutionFor($candidate, $resolver);
            $validation = $this->validator->validate($extraction, $resolution);
            $created = $this->pipeline->persistCandidate($sourceId, $jobId, $candidate, $extraction, $resolution, $validation);
            $summary[$validation->lane]++;
            if ($created) {
                $summary['candidates_created']++;
                $summary['evidence_created']++;
                $summary['extractions_created']++;
                $summary['reviews_created']++;
            } else {
                $summary['duplicate_rows']++;
            }
            $this->completeImportJob($jobId, $created, $validation->lane, $candidate);
        }

        $summary = $this->finishSummary($summary, $started);
        $runSourceId = $this->ensureImportRunSource($dataset);
        (new CollectionRunRepository())->persist($this->collectionRunSummary($summary), $runSourceId, 'offline_file_import', 'offline_file_import', 'normal', $startedAt, date('Y-m-d H:i:s'));
        $this->audit('offline_import_completed', 'collection_run', null, null, $summary, $actorId);
        return $summary;
    }

    /**
     * The product of one candidate. A RAM record may carry its facts as fields (ram_*), which win over its words. A row that names a spec
     * class keeps it, unless its own words say which model or stick count of that same spec it is.
     */
    private function resolutionFor(SearchCandidate $candidate, ProductResolver $resolver): ProductResolution
    {
        $ram = (array)($candidate->rawMetadata['ram_facts'] ?? []);
        $class = $this->specClassResolution($candidate);
        if ($class === null) {
            $all = $resolver->resolve($candidate->title, $ram);
            $title = (string)($candidate->rawMetadata['listing_title'] ?? '');
            // the text may mention a second model ("will trade for an RTX 2060"): the title then says which item is for sale
            if ($all->method === 'two_models' && $title !== '') {
                return $resolver->resolve($title, $ram);
            }
            if ($title === '' || !RamListing::isRamListing($title)) {
                return $all;
            }
            // the title names the item; the listing text may add the stick count, or confuse it with other items: take the surer match
            $own = $resolver->resolve($title, $ram);
            return $own->productId !== null && ($all->productId === null || $own->confidence >= $all->confidence) ? $own : $all;
        }
        if ($class->productId !== null && str_starts_with((string)($candidate->rawMetadata['catalog_slug'] ?? ''), 'ram-')) {
            $finer = $resolver->resolve((string)($candidate->rawMetadata['listing_title'] ?? $candidate->title), $ram);
            if (in_array($finer->method, ['ram_model', 'ram_kit'], true)) {
                return $finer;
            }
        }
        return $class;
    }

    /**
     * LS-91 T1: what the importer would think of every row of a file, without writing anything: its validation errors, whether it is
     * already stored, and the combined title the resolver would read.
     * @return list<array{row:int,record:array,errors:list<string>,duplicate:bool,candidate:?SearchCandidate}>
     */
    public function preview(string $file, string $dataset = 'real'): array
    {
        $path = $this->safePath($file);
        if ($path === null || !is_file($path) || filesize($path) > self::MAX_FILE_BYTES) {
            throw new \RuntimeException('FILE_NOT_READABLE');
        }
        [, $records] = $this->parseFile($path);
        $out = [];
        foreach ($records as $original) {
            $row = (int)$original['_row'];
            $record = CaptureMethod::apply($original);
            unset($original['_row']);
            $errors = $this->validateRecord($record, $dataset);
            $candidate = null;
            $duplicate = false;
            if ($errors === []) {
                $sourceName = $this->sourceName($record, $dataset);
                $candidate = $this->candidateFromRecord($record, $dataset, 'preview', $sourceName);
                $duplicate = $this->isDuplicateAny($this->sourceKey($record, $dataset), $this->candidateHashes($candidate, $record, $sourceName));
            }
            $out[] = ['row' => $row, 'record' => $original, 'errors' => $errors, 'duplicate' => $duplicate, 'candidate' => $candidate];
        }
        return $out;
    }

    /**
     * RAM, storage and PSU posts name a spec (DDR4-3200 16GB, NVMe 1TB, 750W Gold), not one model, so the owner-intake file may carry
     * `catalog_slug` of a spec-class product. Only owner_text rows, only an existing active product, and the method is recorded.
     */
    private function specClassResolution(SearchCandidate $candidate): ?ProductResolution
    {
        $slug = (string)($candidate->rawMetadata['catalog_slug'] ?? '');
        if ($slug === '' || ($candidate->rawMetadata['dataset'] ?? '') !== 'OWNER_TEXT') {
            return null;
        }
        $stmt = $this->db->prepare('SELECT id, full_name FROM products WHERE slug = :slug AND is_active = 1 LIMIT 1');
        $stmt->execute(['slug' => $slug]);
        $row = $stmt->fetch();
        // a row that names a spec class never falls back to title matching: a wrong attachment is worse than an unmatched row
        return $row ? new ProductResolution((int)$row['id'], (string)$row['full_name'], 0.97, 'owner_spec_class') : new ProductResolution(null, null, 0.0, 'owner_spec_class_missing');
    }

    private function safePath(string $file): ?string
    {
        $file = trim($file);
        if ($file === '' || str_contains($file, "\0")) {
            return null;
        }
        if (preg_match('/^[A-Za-z]:[\/\\\\]/', $file)) {
            return $file;
        }
        // Absolute POSIX (or already-resolved) paths are accepted only when they live inside the project root;
        // otherwise the path is treated as relative to ROOT_PATH. Without this, Linux hosts cannot read files the app itself stored.
        $normalizedFile = str_replace('\\', '/', $file);
        $normalizedRoot = rtrim(str_replace('\\', '/', ROOT_PATH), '/') . '/';
        if (str_starts_with($normalizedFile, $normalizedRoot) && !str_contains($normalizedFile, '/../')) {
            return $file;
        }
        return ROOT_PATH . DIRECTORY_SEPARATOR . ltrim($file, '/\\');
    }

    private function parseFile(string $path): array
    {
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if ($extension === 'json') {
            $rows = json_decode(ltrim((string)file_get_contents($path), "\xEF\xBB\xBF"), true, 512, JSON_THROW_ON_ERROR);
            if (isset($rows['records']) && is_array($rows['records'])) {
                $rows = $rows['records'];
            }
            if (!is_array($rows)) {
                throw new \RuntimeException('MALFORMED_JSON');
            }
            $records = [];
            foreach (array_values($rows) as $i => $row) {
                if (is_array($row)) {
                    $row['_row'] = $i + 1;
                    $records[] = $row;
                }
            }
            return ['json', $records];
        }
        if ($extension === 'csv') {
            $handle = fopen($path, 'rb');
            if (!$handle) {
                throw new \RuntimeException('CSV_NOT_READABLE');
            }
            $header = fgetcsv($handle, 0, ',', '"', '\\');
            if (!is_array($header)) {
                fclose($handle);
                throw new \RuntimeException('CSV_EMPTY');
            }
            $header = array_map(static fn(string $value): string => trim($value), $header);
            $header[0] = ltrim($header[0], "\xEF\xBB\xBF");   // Excel's "CSV UTF-8" starts with a byte-order mark; left in, the first column (capture_method) would not match
            $required = ['observed_at'];
            foreach ($required as $field) {
                if (!in_array($field, $header, true)) {
                    fclose($handle);
                    throw new \RuntimeException('CSV_MISSING_HEADER_' . strtoupper($field));
                }
            }
            $records = [];
            $rowNumber = 1;
            while (($row = fgetcsv($handle, 0, ',', '"', '\\')) !== false && count($records) < self::MAX_ROWS) {
                $rowNumber++;
                $item = [];
                foreach ($header as $i => $field) {
                    $item[$field] = $row[$i] ?? null;
                }
                $item['_row'] = $rowNumber;
                $records[] = $item;
            }
            fclose($handle);
            return ['csv', $records];
        }
        throw new \RuntimeException('UNSUPPORTED_FORMAT');
    }

    private function validateRecord(array $record, string $dataset): array
    {
        $errors = [];
        $title = $this->firstValue($record, ['listing_title', 'title']);
        $text = trim((string)($record['listing_text'] ?? ''));
        $actualTitle = $this->titleNormalizer->normalize($title);
        $actualText = $this->titleNormalizer->normalize($text);
        $sourceListingUrl = $this->firstValue($record, ['source_listing_url']);
        $sourceSearchUrl = $this->firstValue($record, ['source_search_url']);
        $url = $this->firstValue($record, ['source_url', 'source_listing_url', 'source_search_url']);
        $reference = $this->firstValue($record, ['source_item_id', 'external_ref', 'source_reference', 'external_listing_id']);
        $currency = strtoupper(trim((string)($record['currency'] ?? 'THB')));
        $price = $this->firstValue($record, ['asking_price', 'displayed_price']);
        $observedAt = trim((string)($record['observed_at'] ?? ''));

        if ($title === '' && $text === '') $errors[] = 'MISSING_TITLE_OR_TEXT';
        if ($actualTitle === '' && $actualText === '') $errors[] = 'MISSING_ACTUAL_LISTING_TITLE_OR_TEXT';
        if (mb_strlen($title, 'UTF-8') > self::MAX_TITLE_LENGTH) $errors[] = 'TITLE_TOO_LONG';
        if (mb_strlen($text, 'UTF-8') > self::MAX_TEXT_LENGTH) $errors[] = 'LISTING_TEXT_TOO_LONG';
        foreach (['url' => $url, 'source_listing_url' => $sourceListingUrl, 'source_search_url' => $sourceSearchUrl] as $field => $value) {
            if ($value !== '' && !filter_var($value, FILTER_VALIDATE_URL)) $errors[] = 'INVALID_' . strtoupper($field);
        }
        if ($dataset === 'real' && !$this->hasListingLevelReference($sourceListingUrl, $url, $reference)) $errors[] = 'REAL_DATASET_REQUIRES_LISTING_LEVEL_REFERENCE';
        if ($dataset === 'owner_text') {
            if (strtoupper(trim((string)($record['provenance_grade'] ?? ''))) !== 'OWNER_TEXT_NO_URL') $errors[] = 'OWNER_TEXT_REQUIRES_PROVENANCE_GRADE_OWNER_TEXT_NO_URL';
            if ($reference === '') $errors[] = 'OWNER_TEXT_REQUIRES_ROW_REFERENCE';
            if ($url !== '' && !str_starts_with($url, 'offline-ref://')) $errors[] = 'OWNER_TEXT_MUST_NOT_CARRY_A_LISTING_URL';
            if ($this->looksMockOrTest($record)) $errors[] = 'OWNER_TEXT_CANNOT_USE_MOCK_TEST_SOURCE';
        }
        if ($dataset === 'real' && $this->looksMockOrTest($record)) $errors[] = 'REAL_DATASET_CANNOT_USE_MOCK_TEST_SOURCE';
        if (!in_array($currency, self::SUPPORTED_CURRENCIES, true)) $errors[] = 'UNSUPPORTED_CURRENCY';
        if ($price !== '') {
            $normalized = str_replace([',', 'Ã Â¸Â¿', 'Ã Â¸Å¡Ã Â¸Â²Ã Â¸â€”', 'THB', 'thb'], '', $price);
            if (!is_numeric(trim($normalized)) || (float)$normalized <= 0 || (float)$normalized > 10000000) {
                $errors[] = 'INVALID_PRICE_HINT';
            }
        }
        if ($observedAt === '' || strtotime($observedAt) === false) {
            $errors[] = 'INVALID_OBSERVED_DATE';
        } elseif (strtotime($observedAt) > time() + 86400) {
            $errors[] = 'FUTURE_OBSERVED_DATE';
        }
        foreach (CaptureMethod::problems($record, $dataset) as $problem) $errors[] = $problem;
        // LS-14 OD-5: the optional listing facts shared with seller listings (condition %, warranty, province, shipping, defects, ...)
        foreach (array_keys(\App\Services\Listing\ListingAttributes::parse($record)['errors']) as $field) $errors[] = 'INVALID_LISTING_' . strtoupper($field);
        return array_values(array_unique($errors));
    }

    private function candidateFromRecord(array $record, string $dataset, string $runId, string $sourceName): SearchCandidate
    {
        // LS-97: remove any seller phone number before the text is stored (new imports only; obfuscated numbers too)
        $title = PhoneScrub::scrub($this->titleNormalizer->normalize($this->firstValue($record, ['listing_title', 'title'])));
        $text = PhoneScrub::scrub($this->titleNormalizer->normalize((string)($record['listing_text'] ?? '')));
        $combined = trim($title . ' ' . $text);
        if (mb_strlen($combined, 'UTF-8') > 490) {
            $combined = mb_substr($combined, 0, 490, 'UTF-8');
        }
        $url = $this->firstValue($record, ['source_listing_url', 'source_url', 'source_search_url']);
        $reference = $this->firstValue($record, ['source_item_id', 'external_ref', 'source_reference', 'external_listing_id']);
        if ($url === '' && $reference !== '') {
            $url = 'offline-ref://' . rawurlencode($reference);
        }
        return new SearchCandidate(
            $sourceName,
            $combined,
            $this->firstValue($record, ['asking_price', 'displayed_price']) ?: null,
            $url ?: null,
            date('Y-m-d H:i:s', strtotime((string)$record['observed_at'])),
            ($dataset === 'real' && strtolower(trim((string)($record['capture_method'] ?? ''))) !== CaptureMethod::OWNER_TRANSCRIPTION) ? 'B' : 'C',  // owner_text and owner transcriptions stay C: lower provenance than a machine capture
            $this->snippet($record, $dataset, $runId),
            'offline_file_import',
            null,
            'offline_import',
            date('Y-m-d H:i:s'),
            [
                'import_run_id' => $runId,
                'dataset' => strtoupper($dataset),
                'provenance_grade' => $dataset === 'owner_text' ? 'OWNER_TEXT_NO_URL' : null,
                'catalog_slug' => $dataset === 'owner_text' ? (trim((string)($record['catalog_slug'] ?? '')) ?: null) : null,
                'row' => (int)$record['_row'],
                'listing_title' => $title,
                'ram_facts' => $this->ramFields($record),
                'source_reference' => $reference ?: null,
                'source' => $this->firstValue($record, ['source']) ?: null,
                'source_search_url' => $this->firstValue($record, ['source_search_url']) ?: null,
                'source_listing_url' => $this->firstValue($record, ['source_listing_url']) ?: null,
                'source_item_id' => $this->firstValue($record, ['source_item_id']) ?: null,
                'external_ref' => $this->firstValue($record, ['external_ref']) ?: null,
                'probe_run_id' => $this->firstValue($record, ['probe_run_id']) ?: null,
                'source_domain' => $record['source_domain'] ?? null,
                'merchant' => trim((string)($record['merchant'] ?? '')) ?: null,
                'merchant_target_url' => $this->firstValue($record, ['merchant_target_url']) ?: null,
                'evidence_snapshot_json' => $this->firstValue($record, ['evidence_snapshot_json']) ?: null,
                'evidence_hash' => $this->firstValue($record, ['evidence_hash']) ?: null,
                'ingestion_note' => trim((string)($record['ingestion_note'] ?? '')) ?: null,
                'capture_method' => strtolower(trim((string)($record['capture_method'] ?? ''))) ?: null,
                'listing_attributes' => array_filter(\App\Services\Listing\ListingAttributes::parse($record)['values'], static fn($v) => $v !== null),
                // LS-23 B3: box and receipt stated by the collector (1 or 0 only); they replace what the title text suggested, and an empty cell leaves it alone
                'box_receipt' => array_filter(['has_box' => $this->flag01($record['has_box'] ?? null), 'has_receipt' => $this->flag01($record['has_receipt'] ?? null)], static fn($v) => $v !== null),
            ]
        );
    }

    /** @return array<string,string> the collector's non-empty RAM fields */
    private function ramFields(array $record): array
    {
        $out = [];
        foreach (self::RAM_FIELDS as $field) {
            $value = trim(str_replace(["\r", "\n"], ' ', (string)($record[$field] ?? '')));
            if ($value !== '') $out[$field] = mb_substr($value, 0, 80, 'UTF-8');
        }
        return $out;
    }

    private function flag01(mixed $v): ?int
    {
        $s = trim((string)$v);
        return $s === '1' ? 1 : ($s === '0' ? 0 : null);
    }

    private function snippet(array $record, string $dataset, string $runId): string
    {
        return trim(implode("\n", array_filter([
            'IMPORT_PROVIDER=offline_file_import',
            'IMPORT_RUN_ID=' . $runId,
            'DATASET=' . strtoupper($dataset),
            trim((string)($record['capture_method'] ?? '')) !== '' ? 'CAPTURE_METHOD=' . strtolower(trim((string)$record['capture_method'])) : null,
            $dataset === 'owner_text' ? 'PROVENANCE_GRADE=OWNER_TEXT_NO_URL' : null,
            'ROW=' . (string)$record['_row'],
            $this->firstValue($record, ['source']) !== '' ? 'SOURCE=' . $this->firstValue($record, ['source']) : null,
            $this->firstValue($record, ['source_search_url']) !== '' ? 'SOURCE_SEARCH_URL=' . $this->firstValue($record, ['source_search_url']) : null,
            $this->firstValue($record, ['source_listing_url']) !== '' ? 'SOURCE_LISTING_URL=' . $this->firstValue($record, ['source_listing_url']) : null,
            $this->firstValue($record, ['source_item_id']) !== '' ? 'SOURCE_ITEM_ID=' . $this->firstValue($record, ['source_item_id']) : null,
            $this->firstValue($record, ['external_ref', 'source_reference', 'external_listing_id']) !== '' ? 'EXTERNAL_REF=' . $this->firstValue($record, ['external_ref', 'source_reference', 'external_listing_id']) : null,
            $this->firstValue($record, ['probe_run_id']) !== '' ? 'PROBE_RUN_ID=' . $this->firstValue($record, ['probe_run_id']) : null,
            $this->firstValue($record, ['listing_title', 'title']) !== '' ? 'LISTING_TITLE=' . $this->firstValue($record, ['listing_title', 'title']) : null,
            $this->firstValue($record, ['asking_price', 'displayed_price']) !== '' ? 'ASKING_PRICE=' . $this->firstValue($record, ['asking_price', 'displayed_price']) : null,
            trim((string)($record['observed_at'] ?? '')) !== '' ? 'OBSERVED_AT=' . trim((string)$record['observed_at']) : null,
            isset($record['merchant']) && trim((string)$record['merchant']) !== '' ? 'MERCHANT=' . trim((string)$record['merchant']) : null,
            $this->firstValue($record, ['merchant_target_url']) !== '' ? 'MERCHANT_TARGET_URL=' . $this->firstValue($record, ['merchant_target_url']) : null,
            $this->firstValue($record, ['evidence_hash']) !== '' ? 'EVIDENCE_HASH=' . $this->firstValue($record, ['evidence_hash']) : null,
            $this->firstValue($record, ['evidence_snapshot_json']) !== '' ? 'EVIDENCE_SNAPSHOT_JSON=' . $this->firstValue($record, ['evidence_snapshot_json']) : null,
            isset($record['ingestion_note']) && trim((string)$record['ingestion_note']) !== '' ? 'INGESTION_NOTE=' . trim((string)$record['ingestion_note']) : null,
            ...array_map(static fn(string $k, string $v): string => strtoupper($k) . '=' . $v, array_keys($this->ramFields($record)), array_values($this->ramFields($record))),
            // LS-92: the stated post date, sale state, item state and set flag, only when valid
            ...array_map(static fn(string $k, string $v): string => strtoupper($k) . '=' . $v, array_keys(ListingFields::clean($record)), array_values(ListingFields::clean($record))),
            isset($record['notes']) ? 'NOTES=' . trim((string)$record['notes']) : null,
        ])));
    }

    private function sourceKey(array $record, string $dataset): string
    {
        if ($dataset === 'owner_text') {
            $label = strtolower(preg_replace('/[^a-z0-9]+/i', '_', (string)($record['source_label'] ?? 'owner_text')) ?: 'owner_text');
            return 'offline_owner_text_' . trim($label, '_');
        }
        $domain = strtolower(trim((string)($record['source_domain'] ?? '')));
        $sourceUrl = $this->firstValue($record, ['source_listing_url', 'source_url', 'source_search_url']);
        if ($domain === '' && $sourceUrl !== '' && filter_var($sourceUrl, FILTER_VALIDATE_URL)) {
            $domain = strtolower((string)(parse_url($sourceUrl, PHP_URL_HOST) ?: 'offline'));
        }
        if ($domain === '') {
            $domain = 'offline_reference';
        }
        $normalized = preg_replace('/[^a-z0-9]+/', '_', $domain) ?: 'offline_reference';
        return 'offline_' . $dataset . '_' . trim($normalized, '_');
    }

    private function sourceName(array $record, string $dataset): string
    {
        if ($dataset === 'owner_text') {
            return 'Owner-collected text (no listing URL) - ' . (string)($record['source_label'] ?? 'owner_text');
        }
        $domain = trim((string)($record['source_domain'] ?? ''));
        $sourceUrl = $this->firstValue($record, ['source_listing_url', 'source_url', 'source_search_url']);
        if ($domain === '' && $sourceUrl !== '' && filter_var($sourceUrl, FILTER_VALIDATE_URL)) {
            $domain = (string)(parse_url($sourceUrl, PHP_URL_HOST) ?: 'offline reference');
        }
        return 'Offline ' . strtoupper($dataset) . ' Import - ' . ($domain ?: 'external reference');
    }

    private function ensureSource(array $record, string $dataset, string $sourceKey, string $sourceName): array
    {
        $stmt = $this->db->prepare("SELECT * FROM data_sources WHERE source_key=:source_key LIMIT 1");
        $stmt->execute(['source_key' => $sourceKey]);
        $source = $stmt->fetch();
        if ($source) {
            return $source;
        }
        $domain = trim((string)($record['source_domain'] ?? ''));
        $sourceUrl = $this->firstValue($record, ['source_listing_url', 'source_url', 'source_search_url']);
        if ($domain === '' && $sourceUrl !== '' && filter_var($sourceUrl, FILTER_VALIDATE_URL)) {
            $domain = (string)(parse_url($sourceUrl, PHP_URL_HOST) ?: '');
        }
        $insert = $this->db->prepare(
            "INSERT INTO data_sources (source_key,name,domain,source_type,access_method,allowed_collection_method,risk_level,reliability_score,evidence_quality,freshness_expectation_days,terms_note,policy_note,is_active,is_paused,last_success_at)
             VALUES (:source_key,:name,:domain,'marketplace','manual','manual','medium',60,:quality,14,:terms,:policy,1,0,NOW())"
        );
        $insert->execute([
            'source_key' => $sourceKey,
            'name' => $sourceName,
            'domain' => $domain ?: null,
            'quality' => $dataset === 'real' ? 'medium' : 'low',
            'terms' => 'Offline file import source. Import does not perform scraping or network access.',
            'policy' => strtoupper($dataset) . ' dataset classification declared by import CLI.',
        ]);
        $stmt->execute(['source_key' => $sourceKey]);
        return $stmt->fetch();
    }

    private function ensureImportRunSource(string $dataset): int
    {
        $key = 'offline_file_import_' . $dataset;
        $stmt = $this->db->prepare("SELECT id FROM data_sources WHERE source_key=:source_key LIMIT 1");
        $stmt->execute(['source_key' => $key]);
        $id = $stmt->fetchColumn();
        if ($id) return (int)$id;
        $insert = $this->db->prepare(
            "INSERT INTO data_sources (source_key,name,domain,source_type,access_method,allowed_collection_method,risk_level,reliability_score,evidence_quality,freshness_expectation_days,terms_note,policy_note,is_active,is_paused,last_success_at)
             VALUES (:source_key,:name,NULL,'manual','manual','manual','low',50,:quality,14,'Local offline import run summary source.','No network access; stores import-run audit only.',1,0,NOW())"
        );
        $insert->execute([
            'source_key' => $key,
            'name' => 'Offline File Import ' . strtoupper($dataset),
            'quality' => $dataset === 'real' ? 'medium' : 'low',
        ]);
        return (int)$this->db->lastInsertId();
    }

    private function sourceCanImport(array $source): bool
    {
        return (int)$source['is_active'] === 1 && (int)$source['is_paused'] === 0 && (string)$source['allowed_collection_method'] === 'manual';
    }

    private function isDuplicate(string $sourceKey, string $hash): bool
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM raw_price_observations r JOIN data_sources s ON s.id=r.source_id WHERE s.source_key=:source_key AND r.external_reference_hash=:hash"
        );
        $stmt->execute(['source_key' => $sourceKey, 'hash' => $hash]);
        return (int)$stmt->fetchColumn() > 0;
    }

    /**
     * Future imports use normalized candidate titles, but duplicate checks also
     * recognize the legacy title+listing_text hash used by the first REAL batch.
     */
    private function candidateHashes(SearchCandidate $candidate, array $record, string $sourceName): array
    {
        $hashes = [$this->candidateHash($candidate)];
        $legacyTitle = $this->legacyCombinedTitle($record);
        if ($legacyTitle !== '' && $legacyTitle !== $candidate->title) {
            $hashes[] = $this->candidateHashForValues($sourceName, $candidate->url, $legacyTitle, $candidate->priceText);
        }
        return array_values(array_unique($hashes));
    }

    private function legacyCombinedTitle(array $record): string
    {
        $title = $this->firstValue($record, ['listing_title', 'title']);
        $text = trim((string)($record['listing_text'] ?? ''));
        $combined = trim($title . ' ' . $text);
        if (mb_strlen($combined, 'UTF-8') > 490) {
            $combined = mb_substr($combined, 0, 490, 'UTF-8');
        }
        return $combined;
    }

    private function isDuplicateAny(string $sourceKey, array $hashes): bool
    {
        foreach ($hashes as $hash) {
            if ($this->isDuplicate($sourceKey, $hash)) {
                return true;
            }
        }
        return false;
    }

    private function candidateHash(SearchCandidate $candidate): string
    {
        return $this->candidateHashForValues($candidate->sourceName, $candidate->url, $candidate->title, $candidate->priceText);
    }

    private function candidateHashForValues(string $sourceName, ?string $url, string $title, ?string $priceText): string
    {
        return hash('sha256', $sourceName . '|' . ($url ?? '') . '|' . $title . '|' . (string)$priceText);
    }

    private function looksMockOrTest(array $record): bool
    {
        $text = strtolower(implode(' ', [
            (string)($record['source_type'] ?? ''),
            (string)($record['source_domain'] ?? ''),
            (string)($record['source_reference'] ?? ''),
            (string)($record['external_ref'] ?? ''),
        ]));
        // A listing URL is checked by host (any occurrence) and by whole words in its path and query. A page called "contestshop" or a post slug
        // with "latest" is a real page; "test", "shop-mock" or "?mock=1" are markers (LS-6 M-1, tests/import_real_file_hazards_test.php).
        foreach (['source_url', 'source_listing_url', 'source_search_url'] as $field) {
            $url = trim((string)($record[$field] ?? ''));
            if ($url === '') { continue; }
            $parts = parse_url($url);
            $text .= ' ' . strtolower((string)($parts['host'] ?? ''));
            if (preg_match('/(?<![a-z0-9])(mock|fixture|test)(?![a-z0-9])/i', (string)($parts['path'] ?? '') . '?' . (string)($parts['query'] ?? '')) === 1) { return true; }
        }
        return str_contains($text, 'mock') || str_contains($text, 'fixture') || str_contains($text, 'test');
    }

    private function firstValue(array $record, array $fields): string
    {
        foreach ($fields as $field) {
            $value = trim((string)($record[$field] ?? ''));
            if ($value !== '') {
                return $value;
            }
        }
        return '';
    }

    private function hasListingLevelReference(string $sourceListingUrl, string $sourceUrl, string $reference): bool
    {
        if ($reference !== '') {
            return true;
        }
        if ($sourceListingUrl !== '') {
            return true;
        }
        if ($sourceUrl === '') {
            return false;
        }
        $lower = strtolower($sourceUrl);
        return !str_contains($lower, 'priceza.com/s/')
            && !str_contains($lower, '/search?')
            && !str_contains($lower, 'search')
            && !str_contains($lower, 'q=')
            && !str_contains($lower, 'keyword=');
    }

    private function startImportJob(int $sourceId, string $runId, SearchCandidate $candidate): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO collector_jobs (source_id,job_type,query_text,status,attempt_count,run_id,started_at,created_at,updated_at)
             VALUES (:source_id,'offline_file_import',:query,'running',1,:run_id,NOW(),NOW(),NOW())"
        );
        $stmt->execute(['source_id' => $sourceId, 'query' => mb_substr($candidate->title, 0, 240, 'UTF-8'), 'run_id' => $runId]);
        return (int)$this->db->lastInsertId();
    }

    private function completeImportJob(int $jobId, bool $created, string $lane, SearchCandidate $candidate): void
    {
        $summary = ['provider' => 'offline_file_import', 'lane' => $lane, 'dataset' => $candidate->rawMetadata['dataset'] ?? null, 'row' => $candidate->rawMetadata['row'] ?? null, 'created' => $created];
        $stmt = $this->db->prepare("UPDATE collector_jobs SET status='completed',completed_at=NOW(),raw_count=:raw_count,valid_count=:valid_count,error_message=:summary,updated_at=NOW() WHERE id=:id");
        $stmt->execute(['raw_count' => $created ? 1 : 0, 'valid_count' => $created && $lane !== 'red' ? 1 : 0, 'summary' => json_encode($summary, JSON_UNESCAPED_UNICODE), 'id' => $jobId]);
    }

    private function collectionRunSummary(array $summary): array
    {
        return [
            'run_id' => $summary['run_id'],
            'duration_ms' => $summary['duration_ms'],
            'jobs_scanned' => $summary['records_scanned'],
            'jobs_claimed' => $summary['estimated_candidate_count'],
            'jobs_completed' => $summary['estimated_candidate_count'],
            'jobs_failed' => 0,
            'jobs_skipped' => $summary['invalid_rows'] + $summary['duplicate_rows'] + $summary['source_policy_blocked'],
            'candidates_created' => $summary['candidates_created'],
            'evidence_created' => $summary['evidence_created'],
            'extractions_created' => $summary['extractions_created'],
            'reviews_created' => $summary['reviews_created'],
            'green' => $summary['green'],
            'amber' => $summary['amber'],
            'red' => $summary['red'],
            'jobs' => [],
            'offline_import' => $summary,
        ];
    }

    private function finishSummary(array $summary, float $started): array
    {
        $summary['duration_ms'] = (int)round((microtime(true) - $started) * 1000);
        return $summary;
    }

    private function audit(string $action, string $entityType, ?int $entityId, ?array $before, array $after, ?int $actorId = null): void
    {
        $stmt = $this->db->prepare("INSERT INTO audit_logs (user_id,action,entity_type,entity_id,before_data,after_data) VALUES (:user_id,:action,:entity_type,:entity_id,:before_data,:after_data)");
        $stmt->execute([
            'user_id' => $actorId,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'before_data' => $before === null ? null : json_encode($before, JSON_UNESCAPED_UNICODE),
            'after_data' => json_encode($after, JSON_UNESCAPED_UNICODE),
        ]);
    }

    private function safeError(string $message): string
    {
        return substr(preg_replace('/[\\r\\n]+/', ' ', $message) ?? 'UNKNOWN_ERROR', 0, 200);
    }
}
