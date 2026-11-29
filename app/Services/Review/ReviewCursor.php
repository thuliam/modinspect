<?php
declare(strict_types=1);

namespace App\Services\Review;

/**
 * LS-93 B2: where a row stands in the queue the reviewer is working through, and which row comes after a decision. Pure; the ids come in the queue's own order.
 */
final class ReviewCursor
{
    /** @param list<int> $ids @return array{position:?int,total:int,prev:?int,next:?int} a row that is not in the queue points at its first row */
    public static function around(array $ids, int $current): array
    {
        $i = array_search($current, $ids, true);
        if ($i === false) { return ['position' => null, 'total' => count($ids), 'prev' => null, 'next' => $ids[0] ?? null]; }
        return ['position' => $i + 1, 'total' => count($ids), 'prev' => $ids[$i - 1] ?? null, 'next' => $ids[$i + 1] ?? null];
    }

    /**
     * The row to open once $current is decided: the first one after it (in the order before the decision) that is still in the queue,
     * otherwise the first row left, otherwise none.
     * @param list<int> $before @param list<int> $after
     */
    public static function afterDecision(array $before, int $current, array $after): ?int
    {
        $left = array_flip($after);
        unset($left[$current]);
        $i = array_search($current, $before, true);
        foreach ($i === false ? [] : array_slice($before, $i + 1) as $id) { if (isset($left[$id])) { return $id; } }
        foreach ($after as $id) { if ($id !== $current) { return $id; } }
        return null;
    }
}
