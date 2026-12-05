<?php
declare(strict_types=1);

/** LS-100 / Phase G: ListingSignals reads inspection attributes (warranty / box / condition / receipt / hand) from the
 * full listing text, honestly (found / explicitly-denied / not-mentioned), parses a concrete value only when stated,
 * and flags a mismatch when the text shows something the stored observation does not. Pure unit test, no database. */
require __DIR__ . '/bootstrap.php';

use App\Services\Review\ListingSignals;

function ok_ls(bool $c, string $m): void { if (!$c) { throw new RuntimeException($m); } }

/** @return array<string,mixed> */
function sig(array $signals, string $key): array {
    foreach ($signals as $s) { if ($s['key'] === $key) { return $s; } }
    throw new RuntimeException("signal not found: $key");
}

$empty = ['warranty_months' => null, 'condition_level' => null];

// 1. the owner's real case: "ครบกล่องประกัน Svoa 12/28" has a warranty even though it is not "ประกัน N เดือน"
$s = ListingSignals::detect('รวมส่ง CPU R5 7500F ครบกล่องประกัน Svoa 12/28 ราคา 3090', $empty);
$w = sig($s, 'warranty');
ok_ls($w['present'] === true, 'warranty present in ครบกล่องประกัน');
ok_ls($w['evidence'] !== null && str_contains($w['evidence'], 'ประกัน'), 'warranty evidence shown');
ok_ls($w['value'] === null, 'warranty months not guessed when not stated');
ok_ls($w['mismatch'] === true, 'warranty mismatch when stored empty');
ok_ls($w['applicable'] === false, 'ambiguous warranty is not one-click (no value)');
$b = sig($s, 'box');
ok_ls($b['present'] === true, 'box present (ครบกล่อง)');

// 2. a stated duration is parsed and is one-click applicable
$w = sig(ListingSignals::detect('RTX 3070 ประกัน 12 เดือน', $empty), 'warranty');
ok_ls($w['present'] === true && $w['value'] === '12' && $w['applicable'] === true, 'warranty 12 months parsed + applicable');
$w = sig(ListingSignals::detect('RTX 3070 ประกันเหลือ 1 ปี', $empty), 'warranty');
ok_ls($w['value'] === '12', 'warranty 1 ปี => 12 months');

// 3. explicit denial is honest (not treated as present)
$w = sig(ListingSignals::detect('RTX 3070 ไม่มีประกัน', $empty), 'warranty');
ok_ls($w['present'] === false, 'ไม่มีประกัน => warranty false');

// 4. no mismatch when the stored value already matches
$w = sig(ListingSignals::detect('RTX 3070 มีประกัน', ['warranty_months' => 6, 'condition_level' => null]), 'warranty');
ok_ls($w['mismatch'] === false, 'no warranty mismatch when months already recorded');

// 5. condition detected and mapped to the enum; flagged when stored is unknown
$c = sig(ListingSignals::detect('RTX 3070 สภาพสวย ใช้น้อย', ['warranty_months' => null, 'condition_level' => 'unknown']), 'condition');
ok_ls($c['present'] === true && $c['value'] === 'like_new' && $c['field'] === 'condition_level', 'condition like_new mapped');
ok_ls($c['mismatch'] === true && $c['applicable'] === true, 'condition mismatch + one-click applicable');
$c = sig(ListingSignals::detect('RTX 3070 สภาพดี', ['warranty_months' => null, 'condition_level' => 'good']), 'condition');
ok_ls($c['mismatch'] === false, 'condition already recorded => no mismatch');

// 6. receipt and hand
$r = sig(ListingSignals::detect('RTX 3070 มีใบเสร็จ', $empty), 'receipt');
ok_ls($r['present'] === true, 'receipt present');
$h = sig(ListingSignals::detect('RTX 3070 มือ1 ยังไม่แกะ', $empty), 'hand');
ok_ls($h['present'] === true && $h['value'] === 'first', 'hand = first');
$h = sig(ListingSignals::detect('RTX 3070 มือสอง', $empty), 'hand');
ok_ls($h['value'] === 'second', 'hand = second');

// 7. not mentioned => null (no fake data), and informational signals never carry a correctable field
$s = ListingSignals::detect('RTX 3070 8GB 7900 บาท', $empty);
ok_ls(sig($s, 'warranty')['present'] === null, 'warranty not mentioned => null');
ok_ls(sig($s, 'condition')['present'] === null, 'condition not mentioned => null');
ok_ls(sig($s, 'box')['field'] === null && sig($s, 'receipt')['field'] === null, 'box/receipt are informational only');
ok_ls(ListingSignals::hasMismatch($s) === false, 'a plain title has no mismatch');

// 8. hasMismatch true when a signal flags one
ok_ls(ListingSignals::hasMismatch(ListingSignals::detect('RTX 3070 มีประกัน', $empty)) === true, 'hasMismatch detects a flag');

echo "listing_signals_test: PASS\n";
