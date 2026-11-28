<?php
declare(strict_types=1);

namespace App\Services\Review;

/**
 * LS-91 T3: which rows are probably the same offer seen twice. Two signs only, both cautious:
 *  - the same post names the same model more than once (one post is one source, however many units it offers);
 *  - the same model at the same price in a different post (a cross-post or a repost cannot be ruled out).
 * "Probably" is the whole claim: nothing is marked in the database and a person decides.
 */
final class DuplicateFinder
{
    public const SAME_POST = 'SAME_POST';
    public const SAME_PRICE_OTHER_POST = 'SAME_PRICE_OTHER_POST';

    /**
     * @param list<array{id:int|string,product_id:int,price:float,post:string}> $rows post '' means the row has no link, so it is never assumed to be a separate post
     * @return array<int|string,list<string>> reasons per row id; rows with no reason are absent
     */
    public static function find(array $rows): array
    {
        $byPost = [];
        $byPrice = [];
        foreach ($rows as $r) {
            $price = number_format((float)$r['price'], 2, '.', '');
            if ($r['post'] !== '') {
                $byPost[$r['product_id'] . '|' . $r['post']][] = $r['id'];
            }
            $byPrice[$r['product_id'] . '|' . $price][$r['post'] === '' ? '#' . $r['id'] : $r['post']][] = $r['id'];
        }
        $found = [];
        foreach ($byPost as $ids) {
            if (count($ids) > 1) {
                foreach ($ids as $id) { $found[$id][self::SAME_POST] = true; }
            }
        }
        foreach ($byPrice as $posts) {
            if (count($posts) > 1) {
                foreach ($posts as $ids) {
                    foreach ($ids as $id) { $found[$id][self::SAME_PRICE_OTHER_POST] = true; }
                }
            }
        }
        return array_map(static fn(array $reasons): array => array_keys($reasons), $found);
    }
}
