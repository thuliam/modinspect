<?php
declare(strict_types=1);

namespace App\Services\Catalog;

use PDO;

/**
 * Fills the empty spec columns of products from the reference specs (the sourced evidence) once, and lists where a stored column and its reference
 * disagree. A value is copied only when the reference states exactly one value that the field accepts ("12 / 10 GB" is two, so it is left for a person).
 * plan() reads only; apply() writes the empty columns and an undo file; revert() empties them again where they still hold what was written.
 */
final class SpecBackfill
{
    /** category => column => reference spec keys, first that answers wins */
    private const SOURCES = [
        'cpu' => ['socket' => ['socket'], 'memory_type' => ['memory_type', 'memory_support'], 'cpu_cores' => ['cores'], 'cpu_threads' => ['threads'], 'base_ghz' => ['base_ghz'], 'boost_ghz' => ['boost_ghz']],
        'gpu' => ['vram_gb' => ['vram_gb'], 'vram_type' => ['memory_type'], 'tdp_watt' => ['board_power_watt'], 'recommended_psu_watt' => ['system_psu_recommendation_watt']],
        'motherboard' => ['socket' => ['socket'], 'memory_type' => ['memory_type'], 'form_factor' => ['form_factor']],
        'ram' => ['memory_type' => ['memory_type'], 'capacity_gb' => ['capacity_gb']],
        'storage' => ['capacity_gb' => ['capacity_gb'], 'form_factor' => ['form_factor']],
        'psu' => ['power_watt' => ['psu_capacity_watt'], 'form_factor' => ['form_factor']],
        'case' => ['form_factor' => ['form_factor'], 'max_gpu_length_mm' => ['max_gpu_length_mm'], 'max_cooler_height_mm' => ['max_cpu_cooler_height_mm']],
        'cooling' => ['socket' => ['socket'], 'cooler_type' => ['cooler_type'], 'cooler_height_mm' => ['cooler_height_mm']],
    ];

    public function __construct(private PDO $db) {}

    /** the one value a reference text states for a field, or null */
    public static function value(string $category, string $column, string $key, string $text): int|float|string|null
    {
        $text = trim($text);
        $def = ProductFields::of($category)[$column] ?? null;
        if ($def === null || $text === '') { return null; }
        if ($key === 'memory_support') {   // "DDR5 up to 5600 MT/s, DDR4 up to 3200 MT/s"
            preg_match_all('/DDR[345]/i', $text, $m);
            $types = array_unique(array_map('strtoupper', $m[0])); sort($types);
            $text = implode('/', $types);
            if ($text === '') { return null; }
        }
        // a number field: the unit written after the number is dropped ("32 GB"); a list whose choices are numbers is one too
        if (in_array($def['type'], ['int', 'decimal'], true) || ($def['cast'] ?? '') === 'int' || is_int(array_key_first($def['options'] ?? []))) {
            if (preg_match('/^(\d+(?:\.\d+)?)\s*(?:GB|W|mm|GHz|MB)?$/i', $text, $m) !== 1) { return null; }
            $text = $def['type'] === 'decimal' ? $m[1] : (string) (int) $m[1];
        }
        if ($column === 'form_factor' && $category === 'motherboard') { $text = (string) MotherboardFormat::formFactor($text); }
        $read = ProductFields::read($category, [$column => $text], [$column => ''], '')['values'][$column] ?? null;
        return $read;
    }

    /** @return array{fills:list<array{id:int,name:string,category:string,column:string,value:int|float|string,from:string}>,conflicts:list<array{id:int,name:string,column:string,stored:string,reference:string}>,skipped:list<array{id:int,name:string,column:string,reference:string}>} */
    public function plan(): array
    {
        $products = [];
        foreach ($this->db->query('SELECT p.*, c.slug category_slug FROM products p JOIN product_categories c ON c.id = p.category_id WHERE p.is_active = 1 ORDER BY p.id')->fetchAll(PDO::FETCH_ASSOC) as $p) { $products[(int) $p['id']] = $p; }
        $specs = [];
        foreach ($this->db->query('SELECT product_id, spec_key, spec_value FROM product_reference_specs')->fetchAll(PDO::FETCH_ASSOC) as $r) { $specs[(int) $r['product_id']][(string) $r['spec_key']] = (string) $r['spec_value']; }
        $out = ['fills' => [], 'conflicts' => [], 'skipped' => []];
        // numbers compare as numbers ("5.00" is "5.0"); words ignore spacing and separators
        $norm = static fn(string $v): string => is_numeric(trim($v)) ? (string) (float) trim($v) : strtoupper(str_replace([' ', ';', ',', '/', '-'], '', $v));
        foreach ($products as $id => $p) {
            $category = (string) $p['category_slug'];
            foreach (self::SOURCES[$category] ?? [] as $column => $keys) {
                if (!array_key_exists($column, $p)) { continue; }
                foreach ($keys as $key) {
                    $text = trim($specs[$id][$key] ?? '');
                    if ($text === '') { continue; }
                    $value = self::value($category, $column, $key, $text);
                    $stored = trim((string) ($p[$column] ?? ''));
                    if ($value === null) { if ($stored === '') { $out['skipped'][] = ['id' => $id, 'name' => (string) $p['full_name'], 'column' => $column, 'reference' => $text]; } }
                    elseif ($stored === '') { $out['fills'][] = ['id' => $id, 'name' => (string) $p['full_name'], 'category' => $category, 'column' => $column, 'value' => $value, 'from' => $key]; }
                    elseif ($norm($stored) !== $norm((string) $value)) { $out['conflicts'][] = ['id' => $id, 'name' => (string) $p['full_name'], 'column' => $column, 'stored' => $stored, 'reference' => $text]; }
                    break;
                }
            }
        }
        return $out;
    }

    /** @return array{filled:int,undo:string} */
    public function apply(string $undoDir): array
    {
        $fills = $this->plan()['fills'];
        if ($fills === []) { return ['filled' => 0, 'undo' => '']; }
        if (!is_dir($undoDir) && !mkdir($undoDir, 0775, true)) { throw new \RuntimeException('Cannot create the folder for the undo file.'); }
        $undo = rtrim($undoDir, '/\\') . '/spec_backfill_' . date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.json';
        if (file_put_contents($undo, json_encode(['database' => $this->database(), 'fills' => $fills], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) === false) { throw new \RuntimeException('Cannot write the undo file; nothing was changed.'); }
        $own = !$this->db->inTransaction();
        if ($own) { $this->db->beginTransaction(); }
        try {
            $filled = 0;
            foreach ($fills as $f) {   // the column name comes from SOURCES, never from data
                $st = $this->db->prepare("UPDATE products SET {$f['column']} = ? WHERE id = ? AND ({$f['column']} IS NULL OR {$f['column']} = '')");
                $st->execute([$f['value'], $f['id']]); $filled += $st->rowCount();
            }
            if ($own) { $this->db->commit(); }
        } catch (\Throwable $e) { if ($own) { $this->db->rollBack(); } throw $e; }
        return ['filled' => $filled, 'undo' => $undo];
    }

    /** @return int columns emptied again */
    public function revert(string $file): int
    {
        $data = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;
        if (!is_array($data) || !is_array($data['fills'] ?? null)) { throw new \RuntimeException('Not an undo file of this command.'); }
        if (($data['database'] ?? '') !== $this->database()) { throw new \RuntimeException('The undo file belongs to another database.'); }
        $n = 0;
        foreach ($data['fills'] as $f) {
            $column = (string) ($f['column'] ?? '');
            if (!isset(self::SOURCES[$f['category'] ?? ''][$column])) { throw new \RuntimeException('The undo file names a column this command never writes.'); }
            $st = $this->db->prepare("UPDATE products SET $column = NULL WHERE id = ? AND $column = ?");   // a value changed since is left alone
            $st->execute([(int) $f['id'], $f['value']]); $n += $st->rowCount();
        }
        return $n;
    }

    private function database(): string { return (string) $this->db->query('SELECT DATABASE()')->fetchColumn(); }
}
