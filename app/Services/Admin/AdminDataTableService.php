<?php
declare(strict_types=1);

namespace App\Services\Admin;

use App\Services\Catalog\ProductDraft;
use App\Services\Catalog\ProductFields;

use App\Core\Database;
use App\Models\Dashboard;
use App\Services\Auth\AuthorizationService;
use App\Services\Provenance\ObservationProvenanceService;
use PDO;

final class AdminDataTableService
{
    private PDO $db;
    private ObservationProvenanceService $provenance;

    public function __construct()
    {
        global $config;
        $this->db = Database::connection($config['db']);
        $this->provenance = new ObservationProvenanceService();
    }

    public function products(array $input, string $base): array
    {
        $req = $this->request($input);
        $params = [];
        $where = ['1=1'];
        if (($input['category_id'] ?? '') !== '') {
            $where[] = 'p.category_id=:category_id';
            $params[':category_id'] = (int)$input['category_id'];
        }
        if (($input['brand_id'] ?? '') !== '') {
            $where[] = 'p.brand_id=:brand_id';
            $params[':brand_id'] = (int)$input['brand_id'];
        }
        if (($input['active'] ?? '') !== '') {
            $where[] = 'p.is_active=:active';
            $params[':active'] = (int)$input['active'];
        }
        if (in_array($input['complete'] ?? '', ['yes', 'no'], true)) {
            $where[] = ($input['complete'] === 'yes' ? 'NOT ' : '') . ProductFields::incompleteSql();
        }
        $this->addSearch($where, $params, ['p.full_name', 'p.model_name', 'p.slug', 'b.name', 'c.name', 'p.generation', 'p.spec_summary'], $req['search']);
        $from = "FROM products p
            JOIN brands b ON b.id=p.brand_id
            JOIN product_categories c ON c.id=p.category_id
            LEFT JOIN (
                SELECT product_id,
                    SUM(verified_status='pending') pending_count,
                    SUM(verified_status='approved') approved_count
                FROM price_observations
                GROUP BY product_id
            ) obs ON obs.product_id=p.id";
        $columns = ['p.full_name', 'b.name', 'c.name', 'p.spec_summary', 'obs.pending_count', 'p.is_active', 'p.id'];
        $sql = "SELECT p.id,p.category_id,p.brand_id,p.model_name,p.slug,p.full_name,p.generation,p.spec_summary,p.image_path,p.is_active,p.release_year,p." . implode(',p.', ProductFields::columns()) . ",b.name brand,c.name category,c.slug category_slug,COALESCE(obs.pending_count,0) pending_count,COALESCE(obs.approved_count,0) approved_count $from WHERE " . implode(' AND ', $where) . ' ORDER BY ' . $this->orderSql($req, $columns, 'p.id DESC') . ' LIMIT :limit OFFSET :offset';
        $rows = $this->pagedRows($sql, $params, $req);
        $total = $this->count("SELECT COUNT(*) FROM products p", []);
        $filtered = $this->count("SELECT COUNT(*) $from WHERE " . implode(' AND ', $where), $params);
        return $this->response($req, $total, $filtered, array_map(fn(array $row): array => $this->productRow($row, $base), $rows));
    }

    public function aliases(array $input, string $base): array
    {
        $req = $this->request($input);
        $params = [];
        $where = ['1=1'];
        if (($input['product_id'] ?? '') !== '') {
            $where[] = 'pa.product_id=:product_id';
            $params[':product_id'] = (int)$input['product_id'];
        }
        $this->addSearch($where, $params, ['pa.alias_text', 'pa.normalized_alias', 'pa.source_note', 'p.full_name'], $req['search']);
        $from = "FROM product_aliases pa JOIN products p ON p.id=pa.product_id JOIN product_categories c ON c.id=p.category_id LEFT JOIN product_variants pv ON pv.id=pa.product_variant_id";
        $columns = ['pa.alias_text', 'p.full_name', 'pa.normalized_alias', 'pa.confidence', 'pa.source_note', 'pa.id'];
        $sql = "SELECT pa.id,pa.product_id,pa.product_variant_id,pa.alias_text,pa.normalized_alias,pa.source_note,pa.confidence,p.full_name,p.slug product_slug,p.image_path,c.slug category_slug,pv.variant_name $from WHERE " . implode(' AND ', $where) . ' ORDER BY ' . $this->orderSql($req, $columns, 'pa.id DESC') . ' LIMIT :limit OFFSET :offset';
        $rows = $this->pagedRows($sql, $params, $req);
        $total = $this->count("SELECT COUNT(*) FROM product_aliases pa", []);
        $filtered = $this->count("SELECT COUNT(*) $from WHERE " . implode(' AND ', $where), $params);
        return $this->response($req, $total, $filtered, array_map(fn(array $row): array => $this->aliasRow($row, $base), $rows));
    }

    /** $pick adds the leading checkbox column of a bulk decision (LS-91 UI): the page's table header carries it only for a reviewer */
    public function observations(array $input, string $base, bool $pick = false): array
    {
        $req = $this->request($input);
        [$where, $params] = $this->observationWhere($input, $req['search']);
        $from = $this->observationFrom();
        $columns = ['o.id', 'p.full_name', 'dataset_label', 'o.id', 'o.price_type', 'display_price', 's.name', 'o.verified_status', 'o.observed_at', 'o.id'];
        if ($pick) { array_unshift($columns, 'o.id'); }
        $sql = "SELECT o.id,o.raw_observation_id,o.price_type,o.asking_price,o.price_value,COALESCE(o.price_value,o.asking_price) display_price,o.verified_status,o.observed_at,p.full_name,r.raw_title,r.raw_price_text,r.source_url_encrypted,r.external_reference_hash,s.name source_name,s.source_key,e.excerpt,e.content_hash," . $this->datasetSql() . " dataset_label $from WHERE " . implode(' AND ', $where) . ' ORDER BY ' . $this->orderSql($req, $columns, 'o.id DESC') . ' LIMIT :limit OFFSET :offset';
        $rows = $this->pagedRows($sql, $params, $req);
        $total = $this->count("SELECT COUNT(*) $from WHERE " . implode(' AND ', $this->observationWhere($input, '')[0]), $this->observationWhere($input, '')[1]);
        $filtered = $this->count("SELECT COUNT(*) $from WHERE " . implode(' AND ', $where), $params);
        return $this->response($req, $total, $filtered, array_map(fn(array $row): array => array_merge($pick ? [$this->pickCell($row)] : [], $this->observationRow($row, $base)), $rows));
    }

    /** only a pending row can be decided, so only a pending row gets a checkbox */
    private function pickCell(array $row): string
    {
        return ($row['verified_status'] ?? '') === 'pending' ? '<input type="checkbox" class="js-pick-row" data-observation-id="' . (int)$row['id'] . '" aria-label="#' . (int)$row['id'] . '">' : '';
    }

    public function reviewQueue(array $input, string $base, bool $pick = false): array
    {
        $req = $this->request($input);
        $filters = [
            'dataset' => strtoupper((string)($input['dataset'] ?? 'REAL')),
            'status' => strtolower((string)($input['status'] ?? 'pending')),
            'lane' => strtolower((string)($input['lane'] ?? '')),
            'provenance' => strtoupper((string)($input['provenance'] ?? '')),
            'run_id' => preg_replace('/[^A-Za-z0-9_.:-]/', '', (string)($input['run_id'] ?? '')) ?? '',
            'impact' => in_array($input['impact'] ?? '', ['price', 'first_price'], true) ? (string)$input['impact'] : '',
            'signal' => in_array($input['signal'] ?? '', ['clean', 'old', 'duplicate', 'mismatch', 'attr'], true) ? (string)$input['signal'] : '',
            'import_run' => substr(preg_replace('/[^A-Za-z0-9_.:-]/', '', (string)($input['import_run'] ?? '')) ?? '', 0, 80),
            'sort' => $this->reviewSort($req, $pick ? 1 : 0),
            'product_id' => ($input['product_id'] ?? '') !== '' ? (int)$input['product_id'] : null,
            'source_id' => ($input['source_id'] ?? '') !== '' ? (int)$input['source_id'] : null,
            'q' => $req['search'],
            'page' => intdiv($req['start'], $req['length']) + 1,
            'per_page' => $req['length'],
        ];
        $dashboard = new Dashboard();
        $queue = $dashboard->reviewQueue($filters);
        $baseFilters = $filters;
        $baseFilters['q'] = '';
        $baseQueue = $dashboard->reviewQueue($baseFilters);
        $attrIds = (new \App\Services\Review\ListingAttrMismatch($this->db))->ids();   // LS-100: rows whose text states an attribute the stored row misses
        $data = [];
        foreach ($queue['items'] as $item) {
            $item['attr_mismatch'] = isset($attrIds[(int)$item['id']]);
            $data[] = array_merge($pick ? [$this->pickCell($item)] : [], $this->reviewRow($item, $base, $this->reviewReturnPath($filters)));
        }
        return $this->response($req, (int)$baseQueue['total'], (int)$queue['total'], $data);
    }

    public function priceIndices(array $input, string $base): array
    {
        $req = $this->request($input);
        $params = [];
        $where = ['1=1'];
        if (($input['category'] ?? '') !== '') {
            $where[] = 'c.slug=:category';
            $params[':category'] = (string)$input['category'];
        }
        if (($input['confidence'] ?? '') !== '') {
            $where[] = 'pi.confidence_label=:confidence';
            $params[':confidence'] = (string)$input['confidence'];
        }
        if (($input['provenance_status'] ?? '') !== '') {
            $where[] = 'COALESCE(pi.provenance_status,\'legacy_unavailable\')=:provenance_status';
            $params[':provenance_status'] = (string)$input['provenance_status'];
        }
        $this->addSearch($where, $params, ['p.full_name', 'b.name', 'c.name'], $req['search']);
        // LS-91 UI: "public prices only" joins the snapshot the public sees, so the list matches the counts on the data health page
        // LS-93 C3: "old prices" are public prices without a recent listing
        $old = ($input['old'] ?? '') === '1';
        $publicOnly = $old || ($input['public'] ?? '') === '1';
        if ($old) { $where[] = TodayWork::oldPriceSql(); }
        if ($publicOnly) { $where[] = 'p.is_active=1 AND pi.id IS NOT NULL'; }
        $from = "FROM products p JOIN brands b ON b.id=p.brand_id JOIN product_categories c ON c.id=p.category_id LEFT JOIN price_indices pi ON pi.id=" . ($publicOnly ? \App\Services\Pricing\PublicSnapshot::idSql('p.id') : '(SELECT id FROM price_indices WHERE product_id=p.id ORDER BY last_calculated_at DESC LIMIT 1)');
        $columns = ['p.full_name', 'pi.price_type', 'pi.median', 'pi.valid_sample_size', 'pi.confidence_label', 'pi.fresh_sample_ratio', 'pi.provenance_status', 'pi.last_calculated_at'];
        $sql = "SELECT p.id product_id,p.slug,p.full_name,b.name brand,c.name category,pi.id snapshot_id,pi.price_type,pi.q1,pi.median,pi.q3,pi.valid_sample_size,pi.fresh_sample_ratio,pi.confidence_score,pi.confidence_label,pi.provenance_status,pi.last_calculated_at," . \App\Services\Pricing\PublicSnapshot::idSql('p.id') . " public_id $from WHERE " . implode(' AND ', $where) . ' ORDER BY ' . $this->orderSql($req, $columns, 'p.id DESC') . ' LIMIT :limit OFFSET :offset';
        $rows = $this->pagedRows($sql, $params, $req);
        $total = $this->count("SELECT COUNT(*) FROM products p", []);
        $filtered = $this->count("SELECT COUNT(*) $from WHERE " . implode(' AND ', $where), $params);
        return $this->response($req, $total, $filtered, array_map(fn(array $row): array => $this->priceIndexRow($row, $base), $rows));
    }

    public function sources(array $input, string $base, array $user): array
    {
        $req = $this->request($input);
        $params = [];
        $where = ['1=1'];
        if (($input['enabled'] ?? '') !== '') {
            if ((string)$input['enabled'] === '1') $where[] = '(s.is_active=1 AND s.is_paused=0)';
            if ((string)$input['enabled'] === '0') $where[] = '(s.is_active=0 OR s.is_paused=1)';
        }
        if (($input['provider'] ?? '') !== '') {
            $where[] = 's.source_key LIKE :provider';
            $params[':provider'] = '%' . (string)$input['provider'] . '%';
        }
        if (($input['health'] ?? '') !== '') {
            $where[] = "COALESCE(h.status,'unknown')=:health";
            $params[':health'] = (string)$input['health'];
        }
        $this->addSearch($where, $params, ['s.name', 's.source_key', 's.domain', 's.allowed_collection_method'], $req['search']);
        $from = "FROM data_sources s LEFT JOIN (
                SELECT source_id,
                    SUM(resolved_at IS NULL) unresolved_incidents
                FROM source_incidents GROUP BY source_id
            ) si ON si.source_id=s.id
            LEFT JOIN (
                SELECT source_id,
                    CASE WHEN SUM(status='failed') > 0 THEN 'degraded' WHEN SUM(status='completed') > 0 THEN 'healthy' ELSE 'unknown' END status,
                    MAX(completed_at) last_success,
                    MAX(CASE WHEN status='failed' THEN completed_at END) last_failure
                FROM collector_jobs GROUP BY source_id
            ) h ON h.source_id=s.id";
        $columns = ['s.name', 's.source_key', 's.is_active', 's.allowed_collection_method', 'h.status', 'h.last_success', 'si.unresolved_incidents', 's.id'];
        $sql = "SELECT s.id,s.name,s.source_key,s.domain,s.is_active,s.is_paused,s.allowed_collection_method,s.access_method,s.evidence_quality,s.pause_reason,s.disabled_reason,COALESCE(h.status,'unknown') health_status,h.last_success,h.last_failure,COALESCE(si.unresolved_incidents,0) unresolved_incidents $from WHERE " . implode(' AND ', $where) . ' ORDER BY ' . $this->orderSql($req, $columns, 's.id DESC') . ' LIMIT :limit OFFSET :offset';
        $rows = $this->pagedRows($sql, $params, $req);
        $total = $this->count("SELECT COUNT(*) FROM data_sources s", []);
        $filtered = $this->count("SELECT COUNT(*) $from WHERE " . implode(' AND ', $where), $params);
        $canControl = (new AuthorizationService())->can($user, 'sources.control');
        return $this->response($req, $total, $filtered, array_map(fn(array $row): array => $this->sourceRow($row, $base, $canControl), $rows));
    }

    public function jobs(array $input, string $base, array $user): array
    {
        $req = $this->request($input);
        $params = [];
        $where = ['1=1'];
        if (($input['status'] ?? '') !== '') {
            $where[] = 'j.status=:status';
            $params[':status'] = (string)$input['status'];
        }
        if (($input['dataset'] ?? '') !== '') {
            $where[] = "(CASE WHEN LOWER(COALESCE(s.source_key,'')) LIKE 'offline_real_%' THEN 'REAL' WHEN LOWER(COALESCE(s.source_key,'')) LIKE '%mock%' OR LOWER(COALESCE(s.source_key,'')) LIKE '%test%' THEN 'MOCK_TEST' ELSE 'UNKNOWN' END)=:dataset";
            $params[':dataset'] = (string)$input['dataset'];
        }
        if (($input['run_id'] ?? '') !== '') {
            $where[] = 'j.run_id LIKE :run_id';
            $params[':run_id'] = '%' . preg_replace('/[^A-Za-z0-9_.:-]/', '', (string)$input['run_id']) . '%';
        }
        $this->addSearch($where, $params, ['j.job_type', 'j.query_text', 'j.run_id', 's.name', 'p.full_name'], $req['search']);
        $from = "FROM collector_jobs j JOIN data_sources s ON s.id=j.source_id LEFT JOIN products p ON p.id=j.product_id";
        $columns = ['j.id', 'p.full_name', 's.name', 'j.raw_count', 'j.status', 'j.attempt_count', 'j.created_at', 'j.completed_at', 'j.id'];
        $sql = "SELECT j.id,j.job_type,j.query_text,j.status,j.attempt_count,j.run_id,j.raw_count,j.valid_count,j.created_at,j.completed_at,j.error_message,s.name source_name,s.source_key,p.full_name $from WHERE " . implode(' AND ', $where) . ' ORDER BY ' . $this->orderSql($req, $columns, 'j.id DESC') . ' LIMIT :limit OFFSET :offset';
        $rows = $this->pagedRows($sql, $params, $req);
        $total = $this->count("SELECT COUNT(*) FROM collector_jobs j", []);
        $filtered = $this->count("SELECT COUNT(*) $from WHERE " . implode(' AND ', $where), $params);
        $canRequeue = (new AuthorizationService())->can($user, 'collection.jobs.requeue');
        return $this->response($req, $total, $filtered, array_map(fn(array $row): array => $this->jobRow($row, $base, $canRequeue), $rows));
    }

    public function articles(array $input, string $base): array
    {
        $req = $this->request($input);
        $params = [];
        $where = ['1=1'];
        if (($input['status'] ?? '') !== '') {
            $where[] = 'a.status=:status';
            $params[':status'] = (string)$input['status'];
        }
        $this->addSearch($where, $params, ['a.title', 'a.slug', 'a.excerpt'], $req['search']);
        $from = "FROM articles a LEFT JOIN users u ON u.id=a.author_id";
        $columns = ['a.title', 'a.slug', 'a.status', 'u.name', 'a.published_at', 'a.updated_at', 'a.id'];
        $sql = "SELECT a.id,a.title,a.slug,a.excerpt," . (\App\Services\Blog\ArticleCategory::columnExists($this->db) ? 'a.category,' : '') . "a.body,a.status,a.published_at,a.updated_at,u.name author_name $from WHERE " . implode(' AND ', $where) . ' ORDER BY ' . $this->orderSql($req, $columns, 'a.id DESC') . ' LIMIT :limit OFFSET :offset';
        $rows = $this->pagedRows($sql, $params, $req);
        $total = $this->count("SELECT COUNT(*) FROM articles a", []);
        $filtered = $this->count("SELECT COUNT(*) $from WHERE " . implode(' AND ', $where), $params);
        return $this->response($req, $total, $filtered, array_map(fn(array $row): array => $this->articleRow($row, $base), $rows));
    }

    public function audits(array $input): array
    {
        $req = $this->request($input);
        $params = [];
        $where = ['1=1'];
        if (($input['actor'] ?? '') !== '') {
            $where[] = 'a.user_id=:actor';
            $params[':actor'] = (int)$input['actor'];
        }
        if (($input['action'] ?? '') !== '') {
            $where[] = 'a.action LIKE :action';
            $params[':action'] = '%' . (string)$input['action'] . '%';
        }
        if (($input['entity'] ?? '') !== '') {
            $where[] = 'a.entity_type=:entity';
            $params[':entity'] = (string)$input['entity'];
        }
        if (($input['from'] ?? '') !== '') {
            $where[] = 'a.created_at>=:from_date';
            $params[':from_date'] = (string)$input['from'] . ' 00:00:00';
        }
        if (($input['to'] ?? '') !== '') {
            $where[] = 'a.created_at<=:to_date';
            $params[':to_date'] = (string)$input['to'] . ' 23:59:59';
        }
        $this->addSearch($where, $params, ['a.action', 'a.entity_type', 'a.before_data', 'a.after_data', 'u.email', 'u.name'], $req['search']);
        $from = "FROM audit_logs a LEFT JOIN users u ON u.id=a.user_id";
        $columns = ['a.created_at', 'u.email', 'a.action', 'a.entity_type', 'a.after_data', 'a.id'];
        $sql = "SELECT a.id,a.user_id,a.action,a.entity_type,a.entity_id,a.before_data,a.after_data,a.created_at,u.name actor_name,u.email actor_email $from WHERE " . implode(' AND ', $where) . ' ORDER BY ' . $this->orderSql($req, $columns, 'a.id DESC') . ' LIMIT :limit OFFSET :offset';
        $rows = $this->pagedRows($sql, $params, $req);
        $total = $this->count("SELECT COUNT(*) FROM audit_logs a", []);
        $filtered = $this->count("SELECT COUNT(*) $from WHERE " . implode(' AND ', $where), $params);
        return $this->response($req, $total, $filtered, array_map(fn(array $row): array => $this->auditRow($row), $rows));
    }

    private function observationWhere(array $input, string $search): array
    {
        $params = [];
        $where = ['1=1'];
        if (($input['dataset'] ?? '') !== '') {
            $where[] = $this->datasetSql() . '=:dataset';
            $params[':dataset'] = (string)$input['dataset'];
        }
        if (($input['status'] ?? '') !== '') {
            $where[] = 'o.verified_status=:status';
            $params[':status'] = (string)$input['status'];
        }
        if (($input['price_type'] ?? '') !== '') {
            $where[] = 'o.price_type=:price_type';
            $params[':price_type'] = (string)$input['price_type'];
        }
        if (($input['category'] ?? '') !== '') {
            $where[] = 'p.category_id IN (SELECT id FROM product_categories WHERE slug=:category)';
            $params[':category'] = (string)$input['category'];
        }
        if (($input['product_id'] ?? '') !== '') {
            $where[] = 'o.product_id=:product_id';
            $params[':product_id'] = (int)$input['product_id'];
        }
        if (($input['source_id'] ?? '') !== '') {
            $where[] = 's.id=:source_id';
            $params[':source_id'] = (int)$input['source_id'];
        }
        if (($input['provenance'] ?? '') !== '') {
            $where[] = $this->provenanceSql() . '=:provenance';
            $params[':provenance'] = (string)$input['provenance'];
        }
        if (($input['run_id'] ?? '') !== '') {
            $where[] = 'e.excerpt LIKE :run_id';
            $params[':run_id'] = '%PROBE_RUN_ID=' . preg_replace('/[^A-Za-z0-9_.:-]/', '', (string)$input['run_id']) . '%';
        }
        $this->addSearch($where, $params, ['CAST(o.id AS CHAR)', 'p.full_name', 'r.raw_title', 's.name'], $search);
        return [$where, $params];
    }

    private function addSearch(array &$where, array &$params, array $columns, string $search, string $prefix = 'search'): void
    {
        $search = trim($search);
        if ($search === '') {
            return;
        }
        $clauses = [];
        $index = 0;
        foreach ($columns as $column) {
            $key = ':' . $prefix . '_' . count($params) . '_' . $index;
            $clauses[] = $column . ' LIKE ' . $key;
            $params[$key] = '%' . $search . '%';
            $index++;
        }
        $where[] = '(' . implode(' OR ', $clauses) . ')';
    }

    private function observationFrom(): string
    {
        return "FROM price_observations o
            JOIN products p ON p.id=o.product_id
            LEFT JOIN raw_price_observations r ON r.id=o.raw_observation_id
            LEFT JOIN data_sources s ON s.id=r.source_id
            LEFT JOIN market_evidence e ON e.raw_observation_id=r.id";
    }

    /** a text of the tables in the chosen language (app/Lang, keys tbl.*) */
    private function x(string $key, array $params = []): string { return \App\Core\Lang::t($key, $params); }

    private function productRow(array $row, string $base): array
    {
        $market = ((int)$row['approved_count'] > 0) ? $this->x('tbl.approved_obs') : (((int)$row['pending_count'] > 0) ? $this->x('tbl.pending_review') : $this->x('tbl.no_market'));
        $status = (int)$row['is_active'] === 1 ? '<span class="badge badge-success">' . $this->x('tbl.active') . '</span>' : '<span class="badge badge-secondary">' . $this->x('tbl.inactive') . '</span>';
        $toggle = (int)$row['is_active'] === 1 ? $this->x('tbl.deactivate') : $this->x('tbl.activate');
        $toggleConfirm = (int)$row['is_active'] === 1 ? $this->x('tbl.deactivate_confirm') : $this->x('tbl.activate_confirm');
        return [
            '<div class="d-flex align-items-center"><span class="js-thumb mr-3 flex-shrink-0">' . ProductThumb::html($base, $row['image_path'], (string)$row['slug'], (string)$row['category_slug'], (string)$row['full_name']) . '</span><span>' . $this->rowTitle($row['full_name'], $row['slug']) . '</span></div>',
            $this->h($row['brand']),
            $this->h($row['category']),
            $this->h($this->short($row['spec_summary'] ?: $row['generation'] ?: $row['model_name'] ?: '-', 90)) . $this->missingBadge($row),
            '<span class="mi-row-title">' . $this->h($market) . '</span><span class="mi-row-subtitle">' . $this->h($this->x('tbl.pending_n', ['n' => (int)$row['pending_count'], 'm' => (int)$row['approved_count']])) . '</span>',
            $status,
            '<button class="btn btn-sm btn-outline-primary js-product-edit" type="button" data-product=\'' . $this->h($this->json($row)) . '\'>' . $this->x('tbl.edit') . '</button> <a class="btn btn-sm btn-outline-secondary" href="' . $base . '/admin/products/' . (int)$row['id'] . '/specs">' . $this->x('md.specs_button') . '</a> <form method="post" action="' . $base . '/admin/products/toggle" class="d-inline js-confirm-form" data-confirm="' . $this->h($toggleConfirm) . '"><input type="hidden" name="_token" value="' . $this->csrf() . '"><input type="hidden" name="product_id" value="' . (int)$row['id'] . '"><button class="btn btn-sm btn-outline-secondary">' . $toggle . '</button></form>',
        ];
    }

    /** which required specs a model still lacks */
    private function missingBadge(array $row): string
    {
        $slug = (string)$row['category_slug'];
        $missing = ProductFields::missing($slug, $row, (string)$row['brand']);
        if ($missing === []) { return ''; }
        return '<br><span class="badge badge-warning mi-badge-wrap">' . $this->h($this->x('pf.incomplete', ['fields' => implode(', ', array_map(static fn(string $c): string => ProductDraft::label($slug, $c), $missing))])) . '</span>';
    }

    private function aliasRow(array $row, string $base): array
    {
        return [
            $this->rowTitle($row['alias_text'], $this->x('tbl.alias_n', ['n' => (int)$row['id']])),
            ProductThumb::named($base, $row, $this->h($row['full_name']) . ($row['variant_name'] ? '<small class="d-block">' . $this->h($row['variant_name']) . '</small>' : '')),
            '<code>' . $this->h($row['normalized_alias']) . '</code>',
            number_format((float)$row['confidence'], 0) . '%',
            $this->h($row['source_note'] ?: $this->x('tbl.manual')),
            '<span class="badge badge-success">' . $this->x('tbl.active') . '</span>',
            '<button class="btn btn-sm btn-outline-primary js-alias-edit" type="button" data-alias=\'' . $this->h($this->json($row)) . '\'>' . $this->x('tbl.edit') . '</button> <form method="post" action="' . $base . '/admin/product-aliases/delete" class="d-inline js-confirm-form" data-confirm="' . $this->h($this->x('tbl.delete_alias_confirm')) . '"><input type="hidden" name="_token" value="' . $this->csrf() . '"><input type="hidden" name="alias_id" value="' . (int)$row['id'] . '"><button class="btn btn-sm btn-outline-danger">' . $this->x('tbl.delete') . '</button></form>',
        ];
    }

    private function observationRow(array $row, string $base): array
    {
        $quality = $this->provenance->classify($row);
        return [
            '#' . (int)$row['id'] . '<small>' . $this->h($this->x('tbl.raw_n', ['n' => (int)($row['raw_observation_id'] ?? 0)])) . '</small>',
            $this->rowTitle($row['full_name'], $this->short($row['raw_title'] ?? '-', 90)),
            '<span class="mi-dataset-' . strtolower((string)$row['dataset_label']) . '">' . $this->h(\App\Core\Lang::status((string)$row['dataset_label'])) . '</span>',
            '<span class="badge badge-light">' . $this->h(\App\Core\Lang::status((string)$quality['quality'])) . '</span>',
            $this->h(\App\Core\Lang::status((string)($row['price_type'] ?? 'asking'))),
            '<strong>&#3647;' . number_format((float)$row['display_price']) . '</strong>',
            $this->h($row['source_name'] ?? '-'),
            '<span class="mi-status-badge mi-status-' . $this->h($row['verified_status']) . '">' . $this->h(\App\Core\Lang::status((string)$row['verified_status'])) . '</span>',
            $this->h($row['observed_at'] ?? '-'),
            '<a class="btn btn-sm btn-primary" href="' . $base . '/admin/review/' . (int)$row['id'] . '">' . $this->x('tbl.detail') . '</a>',
        ];
    }

    /** LS-91 UI: one queue row as ordinary table cells: item, product with its warnings, price, lane and provenance, date, open */
    private function reviewRow(array $row, string $base, string $returnPath): array
    {
        $lane = strtolower((string)($row['lane'] ?? 'unknown'));
        $quality = (string)($row['provenance_quality']['quality'] ?? 'GENERIC_SOURCE');
        $priceType = (string)($row['price_type'] ?? 'asking') === 'sold' ? $this->x('v.sold_final_price') : $this->x('v.listing_asking_price');
        $detail = $base . '/admin/review/' . (int)$row['id'] . '?return_to=' . rawurlencode($returnPath);
        return [
            '#' . (int)$row['id'] . '<small class="d-block"><span class="dataset-badge dataset-' . strtolower((string)$row['dataset_label']) . '">' . $this->h(\App\Core\Lang::status((string)$row['dataset_label'])) . '</span></small><small class="d-block text-nowrap">' . $this->h(\App\Core\Lang::status((string)$row['verified_status'])) . '</small>',
            $this->rowTitle($row['full_name'], $this->short($row['display_title'] ?? $row['raw_title'] ?? '-', 110)) . $this->textWarnings($row) . (!empty($row['attr_mismatch']) ? '<span class="badge badge-warning mi-badge-wrap mr-1"><i class="fas fa-exclamation-triangle mr-1" aria-hidden="true"></i>' . $this->h($this->x('review.signal.attr_badge')) . '</span>' : '') . '<small class="d-block text-muted">' . $this->h($this->x('tbl.source_label')) . $this->h($row['source_name'] ?? $this->x('v.unknown_source')) . '</small>',
            '<strong>&#3647;' . number_format((float)$row['display_price']) . '</strong><small class="d-block">' . $this->h($priceType) . '</small>',
            '<span class="lane-badge lane-' . $this->h($lane) . '">' . $this->h(\App\Core\Lang::status($lane)) . '</span><small class="d-block">' . $this->h(\App\Core\Lang::status($quality)) . '</small><small class="d-block text-muted">' . $this->h(\App\Core\Lang::status((string)($row['review_purpose'] ?? ''))) . '</small>',
            $this->h($row['observed_at'] ?? '-'),
            '<a class="btn btn-sm btn-primary" href="' . $this->h($detail) . '"><i class="fas fa-search mr-1"></i>' . $this->x('tbl.review') . '</a>',
        ];
    }

    /** LS-90 T2: what the listing text says that matters before approving (new item, sold or reserved) */
    private function textWarnings(array $row): string
    {
        $out = '';
        foreach ($row['warning_items'] ?? [] as $item) {
            if (in_array($item['code'], ['BRAND_NEW_CLAIM', 'SOLD_OR_RESERVED', 'FIELD_DEFECTIVE', 'FIELD_BUNDLE', 'OLD_POST', 'DOUBTFUL_PRICE', 'PROBABLE_DUPLICATE', 'MODEL_MISMATCH', 'MULTI_MODEL', 'WHOLE_PC', 'rule_approved', 'rule_withdrawn'], true)) {
                $out .= '<span class="badge ' . (in_array($item['code'], ['MODEL_MISMATCH', 'MULTI_MODEL', 'WHOLE_PC'], true) ? 'badge-danger' : 'badge-warning') . ' mi-badge-wrap mr-1">' . $this->h($item['label']) . '</span>';
            }
        }
        return $out;
    }

    private function priceIndexRow(array $row, string $base): array
    {
        $hasSnapshot = !empty($row['snapshot_id']) && (int)($row['valid_sample_size'] ?? 0) > 0;
        return [
            $this->rowTitle($row['full_name'], ($row['category'] ?? '-') . ' / ' . ($row['brand'] ?? '-')),
            $this->h($row['price_type'] ?? '-'),
            $hasSnapshot ? '&#3647;' . number_format((float)$row['q1']) . $this->h($this->x('tbl.to')) . '&#3647;' . number_format((float)$row['q3']) : $this->x('tbl.insufficient'),
            ($hasSnapshot ? '<strong>&#3647;' . number_format((float)$row['median']) . '</strong>' : '-')
                // LS-89 BE-2: the latest stored snapshot is not what the public site shows
                . ($hasSnapshot && (int)($row['public_id'] ?? 0) !== (int)$row['snapshot_id'] ? ' <a class="badge badge-danger" href="' . $base . '/admin/price-status/' . (int)$row['product_id'] . '">' . $this->h($this->x('price.hidden_badge')) . '</a>' : ''),
            (int)($row['valid_sample_size'] ?? 0),
            '<span class="badge badge-light">' . $this->h(mb_strtoupper(\App\Core\Lang::status((string)($row['confidence_label'] ?? 'insufficient')))) . '</span><small>' . $this->h($this->x('tbl.score', ['n' => number_format((float)($row['confidence_score'] ?? 0), 2)])) . '</small>',
            // fresh_sample_ratio is already a percentage (0-100, see SnapshotConfidenceService); do not multiply again.
            number_format((float)($row['fresh_sample_ratio'] ?? 0), 1) . '%',
            '<span class="badge badge-light">' . $this->h(\App\Core\Lang::status((string)($row['provenance_status'] ?? 'legacy_unavailable'))) . '</span>',
            $this->h($row['last_calculated_at'] ?? '-'),
            '<a class="btn btn-sm btn-outline-primary" href="' . $base . '/price/' . $this->h($row['slug'] ?? '') . '" target="_blank" rel="noopener">' . $this->x('tbl.public') . '</a>'
                . ($hasSnapshot && !empty($row['snapshot_id']) ? ' <a class="btn btn-sm btn-outline-secondary" href="' . $base . '/admin/snapshots/' . (int)$row['snapshot_id'] . '">' . $this->x('tbl.evidence') . '</a>' : ''),
        ];
    }

    private function sourceRow(array $row, string $base, bool $canControl): array
    {
        $enabled = (int)$row['is_active'] === 1 && (int)$row['is_paused'] === 0;
        $controls = '<button class="btn btn-sm btn-outline-secondary disabled-control" type="button" disabled>' . $this->x('tbl.controls_unavailable') . '</button>';
        if ($canControl) {
            $primary = (int)$row['is_active'] === 0 ? '<button class="btn btn-sm btn-success" name="action" value="enable">' . $this->x('tbl.enable') . '</button>' : ((int)$row['is_paused'] === 1 ? '<button class="btn btn-sm btn-primary" name="action" value="resume">' . $this->x('tbl.resume') . '</button>' : '<button class="btn btn-sm btn-outline-secondary" name="action" value="pause">' . $this->x('tbl.pause') . '</button>');
            $controls = '<form method="post" action="' . $base . '/admin/sources/action" class="source-actions"><input type="hidden" name="_token" value="' . $this->csrf() . '"><input type="hidden" name="source_id" value="' . (int)$row['id'] . '"><input name="reason" maxlength="255" placeholder="' . $this->h($this->x('tbl.reason_ph')) . '" value="' . $this->h($this->x('tbl.reason_default')) . '">' . $primary . ' <button class="btn btn-sm btn-danger" name="action" value="disable">' . $this->x('tbl.disable') . '</button> <button class="btn btn-sm btn-outline-secondary" name="action" value="incident">' . $this->x('tbl.incident') . '</button></form>';
        }
        return [
            $this->rowTitle($row['name'], $row['domain'] ?: $this->x('tbl.user_supplied')),
            // LS-95: the kind of data in words; the stored source key shows when the pointer rests on it
            '<span title="' . $this->h($row['source_key']) . '">' . $this->h(\App\Core\Lang::status(\App\Services\Review\DatasetLabel::of((string)$row['source_key'], (string)$row['name']))) . '</span>',
            '<span class="badge ' . ($enabled ? 'badge-success' : 'badge-secondary') . '">' . ($enabled ? $this->x('tbl.enabled') : $this->x('tbl.paused_disabled')) . '</span>',
            $this->h(\App\Core\Lang::status((string)($row['allowed_collection_method'] ?? $row['access_method'] ?? '-'))),
            '<span class="badge badge-light">' . $this->h(\App\Core\Lang::status((string)$row['health_status'])) . '</span>',
            '<small>' . $this->h($this->x('tbl.success_at', ['t' => (string)($row['last_success'] ?? $this->x('tbl.never'))])) . '</small><small>' . $this->h($this->x('tbl.failure_at', ['t' => (string)($row['last_failure'] ?? $this->x('tbl.never'))])) . '</small>',
            (int)$row['unresolved_incidents'],
            $controls,
        ];
    }

    private function jobRow(array $row, string $base, bool $canRequeue): array
    {
        $action = '<button class="btn btn-sm btn-outline-secondary disabled-control" type="button" disabled>' . $this->x('tbl.unavailable') . '</button>';
        if (($row['status'] ?? '') === 'failed' && $canRequeue) {
            $action = '<form method="post" action="' . $base . '/admin/collector-jobs/requeue"><input type="hidden" name="_token" value="' . $this->csrf() . '"><input type="hidden" name="job_id" value="' . (int)$row['id'] . '"><button class="btn btn-sm btn-primary">' . $this->x('tbl.requeue') . '</button></form>';
        }
        return [
            // LS-93 C2: the kind of job in words; the stored kind and run number show when the pointer rests on it
            '#' . (int)$row['id'] . '<small title="' . $this->h(trim($row['job_type'] . ' ' . ($row['run_id'] ?? ''))) . '">' . $this->h(\App\Core\Lang::status((string)$row['job_type'])) . '</small>',
            $this->h($row['full_name'] ?? $row['query_text'] ?? '-'),
            $this->h($row['source_name']),
            (int)$row['raw_count'] . '<small>' . $this->h($this->x('tbl.valid_n', ['n' => (int)$row['valid_count']])) . '</small>',
            '<span class="badge badge-light">' . $this->h(\App\Core\Lang::status((string)$row['status'])) . '</span>',
            (int)$row['attempt_count'],
            $this->h($row['created_at'] ?? '-'),
            $this->h($row['completed_at'] ?? '-'),
            $action,
        ];
    }

    private function articleRow(array $row, string $base): array
    {
        return [
            $this->rowTitle($row['title'], $row['excerpt'] ?: $row['slug']),
            '<code>' . $this->h($row['slug']) . '</code>',
            '<span class="badge badge-light">' . $this->h(\App\Core\Lang::status((string)$row['status'])) . '</span>',
            $this->h($row['author_name'] ?? '-'),
            $this->h($row['published_at'] ?? '-'),
            $this->h($row['updated_at'] ?? '-'),
            '<button class="btn btn-sm btn-outline-primary js-article-edit" type="button" data-article=\'' . $this->h($this->json($row)) . '\'>' . $this->x('tbl.edit') . '</button> <form method="post" action="' . $base . '/admin/articles/archive" class="d-inline js-confirm-form" data-confirm="' . $this->h($this->x('tbl.archive_confirm')) . '"><input type="hidden" name="_token" value="' . $this->csrf() . '"><input type="hidden" name="article_id" value="' . (int)$row['id'] . '"><button class="btn btn-sm btn-outline-secondary">' . $this->x('tbl.archive') . '</button></form>',
        ];
    }

    private function auditRow(array $row): array
    {
        // LS-93 C2: how much was recorded; the record itself (stored names) is one click away
        $payload = json_decode((string)($row['after_data'] ?? $row['before_data'] ?? ''), true);
        $summary = is_array($payload) && $payload !== [] ? $this->x('tbl.fields_n', ['n' => count($payload)]) : $this->x('tbl.no_payload');
        return [
            $this->h($row['created_at'] ?? '-'),
            $this->h($row['actor_name'] ?? ($this->x('tbl.user_n', ['n' => (string)($row['user_id'] ?? '-')]))) . '<small>' . $this->h($row['actor_email'] ?? '') . '</small>',
            '<span class="badge badge-light">' . $this->h(AdminWords::action((string)$row['action'])) . '</span>',
            $this->h(AdminWords::entity((string)($row['entity_type'] ?? '-'))) . ' #' . $this->h($row['entity_id'] ?? '-'),
            $this->h($summary),
            '<details class="audit-details"><summary>' . $this->x('tbl.open') . '</summary><pre>' . $this->h($this->json(['action' => $row['action'], 'entity' => $row['entity_type'] ?? null, 'before' => $row['before_data'] ?? null, 'after' => $row['after_data'] ?? null])) . '</pre></details>',
        ];
    }

    private function request(array $input): array
    {
        $length = max(1, min(100, (int)($input['length'] ?? 25)));
        return [
            'draw' => max(1, (int)($input['draw'] ?? 1)),
            'start' => max(0, (int)($input['start'] ?? 0)),
            'length' => $length,
            'search' => trim((string)($input['search']['value'] ?? '')),
            'order_column' => isset($input['order'][0]['column']) ? (int)$input['order'][0]['column'] : null,
            'order_dir' => strtolower((string)($input['order'][0]['dir'] ?? 'asc')) === 'desc' ? 'DESC' : 'ASC',
        ];
    }

    private function response(array $req, int $total, int $filtered, array $data): array
    {
        return [
            'draw' => $req['draw'],
            'recordsTotal' => $total,
            'recordsFiltered' => $filtered,
            'data' => $data,
        ];
    }

    private function pagedRows(string $sql, array $params, array $req): array
    {
        $stmt = $this->db->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', $req['length'], PDO::PARAM_INT);
        $stmt->bindValue(':offset', $req['start'], PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    private function count(string $sql, array $params): int
    {
        $stmt = $this->db->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->execute();
        return (int)$stmt->fetchColumn();
    }

    private function orderSql(array $req, array $columns, string $default): string
    {
        $index = $req['order_column'];
        if ($index === null || !isset($columns[$index])) {
            return $default;
        }
        return $columns[$index] . ' ' . $req['order_dir'];
    }

    /** $offset is 1 when the checkbox column stands before the others */
    private function reviewSort(array $req, int $offset = 0): string
    {
        if ($req['order_column'] === null) { return 'attention'; }
        $up = $req['order_dir'] === 'ASC';
        return match ($req['order_column'] - $offset) {
            0 => $up ? 'oldest' : 'newest',
            2 => $up ? 'price_asc' : 'price_desc',
            4 => $up ? 'oldest' : 'newest',
            default => 'attention',
        };
    }

    private function reviewReturnPath(array $filters): string
    {
        $query = array_filter($filters, static fn(mixed $value): bool => $value !== null && $value !== '');
        unset($query['page'], $query['per_page'], $query['q']);
        return '/admin/review-queue' . ($query ? '?' . http_build_query($query) : '');
    }

    private function datasetSql(): string
    {
        return "CASE WHEN LOWER(COALESCE(s.source_key,'')) LIKE 'offline_real_%' OR LOWER(COALESCE(s.source_key,'')) LIKE 'offline_owner_text_%' OR LOWER(COALESCE(s.name,'')) LIKE '%offline real import%' THEN 'REAL' WHEN LOWER(COALESCE(s.source_key,'')) LIKE '%mock%' OR LOWER(COALESCE(s.source_key,'')) LIKE '%fixture%' OR LOWER(COALESCE(s.source_key,'')) LIKE '%test%' OR LOWER(COALESCE(s.name,'')) LIKE '%mock%' OR LOWER(COALESCE(s.name,'')) LIKE '%fixture%' OR LOWER(COALESCE(s.name,'')) LIKE '%test%' THEN 'MOCK_TEST' ELSE 'UNKNOWN' END";
    }

    private function provenanceSql(): string
    {
        return "CASE WHEN e.excerpt LIKE '%SOURCE=priceza%' AND e.excerpt LIKE '%SOURCE_SEARCH_URL=%' AND e.excerpt LIKE '%SOURCE_LISTING_URL=%' AND e.excerpt LIKE '%SOURCE_ITEM_ID=%' AND e.excerpt LIKE '%MERCHANT=%' AND e.excerpt LIKE '%LISTING_TITLE=%' AND e.excerpt LIKE '%ASKING_PRICE=%' AND e.excerpt LIKE '%OBSERVED_AT=%' AND e.excerpt LIKE '%EVIDENCE_SNAPSHOT_JSON=%' AND e.excerpt LIKE '%EVIDENCE_HASH=%' THEN 'LISTING_LEVEL' WHEN r.source_url_encrypted LIKE 'https://www.priceza.com/s/%' OR e.excerpt LIKE '%SOURCE_SEARCH_URL=%' OR LOWER(COALESCE(e.excerpt,'')) LIKE '%search result%' THEN 'SEARCH_RESULT_LEVEL' ELSE 'GENERIC_SOURCE' END";
    }

    private function rowTitle(mixed $title, mixed $subtitle): string
    {
        return '<span class="mi-row-title">' . $this->h($title) . '</span><span class="mi-row-subtitle">' . $this->h($subtitle) . '</span>';
    }

    private function short(mixed $value, int $limit): string
    {
        $text = trim((string)$value);
        return mb_strlen($text, 'UTF-8') > $limit ? mb_substr($text, 0, $limit - 3, 'UTF-8') . '...' : $text;
    }

    private function h(mixed $value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }

    private function json(mixed $value): string
    {
        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_QUOT) ?: '{}';
    }

    private function csrf(): string
    {
        return $this->h(\App\Core\Csrf::token());
    }
}
