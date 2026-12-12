<?php
declare(strict_types=1);

namespace App\Services\Collection;

use App\Core\Database;
use PDO;

final class SourceHealthService
{
    private PDO $db;

    public function __construct()
    {
        global $config;
        $this->db = Database::connection($config['db']);
    }

    public function report(?int $sourceId = null): array
    {
        $sources = $this->sources($sourceId);
        if ($sources === []) {
            return ['generated_at' => date('Y-m-d H:i:s'), 'sources_scanned' => 0, 'items' => []];
        }
        // One grouped query per metric for the whole set of sources, instead of four queries per source,
        // so the admin dashboard does not pay ~4×N remote round-trips (was the bulk of its load time).
        $ids = array_map(static fn(array $s): int => (int)$s['id'], $sources);
        $jobs = $this->jobMetricsBatch($ids);
        $lanes = $this->laneMetricsBatch($ids);
        $duplicates = $this->duplicateMetricsBatch($ids);
        $consecutive = $this->consecutiveFailuresBatch($ids);
        $items = [];
        foreach ($sources as $source) {
            $items[] = $this->sourceReport($source, $jobs, $lanes, $duplicates, $consecutive);
        }
        return [
            'generated_at' => date('Y-m-d H:i:s'),
            'sources_scanned' => count($items),
            'items' => $items,
        ];
    }

    private function sourceReport(array $source, array $jobs, array $lanes, array $duplicates, array $consecutive): array
    {
        $sourceId = (int)$source['id'];
        $job = $jobs[$sourceId] ?? ['jobs_attempted' => 0, 'jobs_succeeded' => 0, 'jobs_failed' => 0, 'candidate_yield' => 0];
        $lanesRow = $lanes[$sourceId] ?? ['green' => 0, 'amber' => 0, 'red' => 0];
        $duplicate = $duplicates[$sourceId] ?? ['duplicate_count' => 0, 'duplicate_rate' => 0.0];
        $consecutiveFailures = $consecutive[$sourceId] ?? 0;
        $enabled = (int)$source['is_active'] === 1;
        $paused = (int)($source['is_paused'] ?? 0) === 1;

        return [
            'source_id' => $sourceId,
            'source_key' => $source['source_key'] ?? null,
            'name' => $source['name'],
            'source_type' => $source['source_type'],
            'enabled' => $enabled,
            'paused' => $paused,
            'allowed_collection_method' => $source['allowed_collection_method'] ?? $source['access_method'],
            'reliability_score' => (float)($source['reliability_score'] ?? 50),
            'evidence_quality' => $source['evidence_quality'] ?? 'unknown',
            'freshness_expectation_days' => $source['freshness_expectation_days'] === null ? null : (int)$source['freshness_expectation_days'],
            'jobs_attempted' => (int)$job['jobs_attempted'],
            'jobs_succeeded' => (int)$job['jobs_succeeded'],
            'jobs_failed' => (int)$job['jobs_failed'],
            'candidate_yield' => (int)$job['candidate_yield'],
            'green' => (int)$lanesRow['green'],
            'amber' => (int)$lanesRow['amber'],
            'red' => (int)$lanesRow['red'],
            'duplicate_count' => (int)$duplicate['duplicate_count'],
            'duplicate_rate' => (float)$duplicate['duplicate_rate'],
            'last_success' => $source['last_success_at'],
            'last_failure' => $source['last_failure_at'],
            'consecutive_failures' => $consecutiveFailures,
            'status' => $this->status($enabled, $paused, (int)$job['jobs_attempted'], (int)$job['jobs_failed'], $consecutiveFailures),
        ];
    }

    private function sources(?int $sourceId): array
    {
        if ($sourceId !== null) {
            $stmt = $this->db->prepare("SELECT * FROM data_sources WHERE id=:id");
            $stmt->execute(['id' => $sourceId]);
            return $stmt->fetchAll();
        }
        return $this->db->query("SELECT * FROM data_sources ORDER BY id")->fetchAll();
    }

    /** `IN (...)` placeholder list for a set of integer ids. */
    private function inList(array $ids): string
    {
        return implode(',', array_fill(0, count($ids), '?'));
    }

    /** Job counts per source, keyed by source_id. Sources with no jobs are simply absent (callers default to zeros). */
    private function jobMetricsBatch(array $ids): array
    {
        $stmt = $this->db->prepare(
            "SELECT source_id,
               SUM(CASE WHEN status IN ('completed','partial','failed') THEN 1 ELSE 0 END) jobs_attempted,
               SUM(CASE WHEN status IN ('completed','partial') THEN 1 ELSE 0 END) jobs_succeeded,
               SUM(CASE WHEN status='failed' THEN 1 ELSE 0 END) jobs_failed,
               COALESCE(SUM(raw_count),0) candidate_yield
             FROM collector_jobs
             WHERE source_id IN ({$this->inList($ids)})
             GROUP BY source_id"
        );
        $stmt->execute($ids);
        $out = [];
        foreach ($stmt->fetchAll() as $row) {
            $out[(int)$row['source_id']] = $row;
        }
        return $out;
    }

    /** Review-lane counts per source, keyed by source_id → ['green'=>,'amber'=>,'red'=>]. */
    private function laneMetricsBatch(array $ids): array
    {
        $stmt = $this->db->prepare(
            "SELECT r.source_id, d.lane, COUNT(*) count
             FROM observation_review_decisions d
             JOIN raw_price_observations r ON r.id=d.raw_observation_id
             WHERE r.source_id IN ({$this->inList($ids)})
             GROUP BY r.source_id, d.lane"
        );
        $stmt->execute($ids);
        $out = [];
        foreach ($stmt->fetchAll() as $row) {
            $sid = (int)$row['source_id'];
            $out[$sid] ??= ['green' => 0, 'amber' => 0, 'red' => 0];
            $out[$sid][(string)$row['lane']] = (int)$row['count'];
        }
        return $out;
    }

    /** Duplicate observation rate per source, keyed by source_id. */
    private function duplicateMetricsBatch(array $ids): array
    {
        $stmt = $this->db->prepare(
            "SELECT r.source_id, COUNT(*) total, SUM(CASE WHEN o.is_duplicate=1 THEN 1 ELSE 0 END) duplicate_count
             FROM price_observations o
             JOIN raw_price_observations r ON r.id=o.raw_observation_id
             WHERE r.source_id IN ({$this->inList($ids)})
             GROUP BY r.source_id"
        );
        $stmt->execute($ids);
        $out = [];
        foreach ($stmt->fetchAll() as $row) {
            $total = (int)$row['total'];
            $duplicates = (int)$row['duplicate_count'];
            $out[(int)$row['source_id']] = [
                'duplicate_count' => $duplicates,
                'duplicate_rate' => $total === 0 ? 0.0 : round($duplicates / $total, 4),
            ];
        }
        return $out;
    }

    /**
     * Leading run of failures in each source's 20 most recent attempted jobs, keyed by source_id.
     * ROW_NUMBER windows the recent jobs per source (MariaDB 10.6); the leading-failure count is done in PHP,
     * matching the previous per-source "ORDER BY completed_at DESC, id DESC LIMIT 20, count until first non-failure".
     */
    private function consecutiveFailuresBatch(array $ids): array
    {
        $stmt = $this->db->prepare(
            "SELECT source_id, status FROM (
               SELECT source_id, status,
                 ROW_NUMBER() OVER (PARTITION BY source_id ORDER BY completed_at DESC, id DESC) rn
               FROM collector_jobs
               WHERE status IN ('completed','partial','failed') AND source_id IN ({$this->inList($ids)})
             ) t WHERE rn <= 20 ORDER BY source_id, rn"
        );
        $stmt->execute($ids);
        $stopped = [];
        $out = [];
        foreach ($stmt->fetchAll() as $row) {
            $sid = (int)$row['source_id'];
            if (($stopped[$sid] ?? false) === true) {
                continue;
            }
            if ($row['status'] !== 'failed') {
                $stopped[$sid] = true;
                continue;
            }
            $out[$sid] = ($out[$sid] ?? 0) + 1;
        }
        return $out;
    }

    private function status(bool $enabled, bool $paused, int $attempted, int $failed, int $consecutiveFailures): string
    {
        if (!$enabled || $paused) {
            return 'paused';
        }
        if ($attempted === 0) {
            return 'unknown';
        }
        if ($consecutiveFailures >= 2 || ($failed / max(1, $attempted)) > 0.25) {
            return 'degraded';
        }
        return 'healthy';
    }
}
