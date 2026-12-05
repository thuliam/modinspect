<?php
declare(strict_types=1);

namespace App\Services\Collection;

use App\Services\Pricing\BrandNewClaim;

/**
 * LS-91 T1: what a collected row's own words say about it: personal data, sold or reserved, damaged, a set, a new item, an old post.
 * The inventory command, the review queue and the rule approval all read these flags, so they can never disagree.
 * It is a text rule that leans to caution: a flag keeps a row away from the automatic paths and a person can still review it.
 * It never changes an observation and never decides that a row is good.
 *
 * LS-92: fields the collector states (ListingFields) win over what the words suggest.
 *
 * $title is the listing title, $text the listing text, $notes the collector's note. The note often covers a whole post, so it is only
 * read for what is true of every row of that post (age, sale state, damage, set price), never for "new item".
 */
final class RowSignals
{
    public const PERSONAL_DATA = 'PERSONAL_DATA';
    public const SOLD_OR_RESERVED = 'SOLD_OR_RESERVED';
    public const DEFECTIVE = 'DEFECTIVE';
    public const BUNDLE = 'BUNDLE';
    public const NEW_ITEM = 'NEW_ITEM';
    public const OLD_POST = 'OLD_POST';
    public const DOUBTFUL_PRICE = 'DOUBTFUL_PRICE';
    /** the note says this offer was seen before: the row may still be reviewed, but never counted without a person */
    public const POSSIBLE_REPEAT = 'POSSIBLE_REPEAT';
    /** flags that keep a collected row out of the curated import */
    public const EXCLUDING = [self::PERSONAL_DATA, self::SOLD_OR_RESERVED, self::DEFECTIVE, self::BUNDLE, self::NEW_ITEM, self::OLD_POST, self::DOUBTFUL_PRICE];
    /** a post older than this many days when it was captured is old */
    public const OLD_DAYS = 30;

    private const MONTH = '(january|february|march|april|may|june|july|august|september|october|november|december)';

    /**
     * @param array<string,string> $fields the stated fields of the row (ListingFields)
     * @return list<string> the flags, in the order of the constants above
     */
    public static function detect(string $title, string $text, string $notes, string $capturedAt, array $fields = []): array
    {
        $flags = [];
        $all = $title . "\n" . $text . "\n" . $notes;
        if (self::personalData($all)) { $flags[] = self::PERSONAL_DATA; }
        if (self::soldOrReserved($all)) { $flags[] = self::SOLD_OR_RESERVED; }
        if (self::defective($all)) { $flags[] = self::DEFECTIVE; }
        if (self::bundle($title, $text, $notes)) { $flags[] = self::BUNDLE; }
        if (self::newItem($title . "\n" . $text)) { $flags[] = self::NEW_ITEM; }
        if (self::oldPost($text . "\n" . $notes, $capturedAt)) { $flags[] = self::OLD_POST; }
        if (preg_match('/\bplaceholder\b|\bprice\b[^.;]{0,40}\b(?:joke|dummy|not\s+real)\b/i', $all) === 1) { $flags[] = self::DOUBTFUL_PRICE; }
        if (preg_match('/\blikely\s+(?:the\s+)?same\s+(?:physical\s+)?(?:stock|offer|item|unit)\b|\bsame\s+(?:account|seller)\s+repeats?\b|\brepeats?\s+(?:the\s+)?(?:same\s+)?offer\b|โพสต์ซ้ำ|ลงซ้ำ/iu', $all) === 1) { $flags[] = self::POSSIBLE_REPEAT; }
        return $fields === [] ? $flags : self::applyFields($flags, $fields, $capturedAt);
    }

    /** a stated field replaces the guess from the words about the same thing; personal data, doubtful price and repeats are not fields */
    private static function applyFields(array $flags, array $fields, string $capturedAt): array
    {
        $set = array_fill_keys($flags, true);
        $put = static function (string $flag, bool $on) use (&$set): void { if ($on) { $set[$flag] = true; } else { unset($set[$flag]); } };
        $sale = $fields['sale_state'] ?? 'unknown';
        if ($sale !== 'unknown') { $put(self::SOLD_OR_RESERVED, $sale !== 'available'); }
        $state = $fields['item_state'] ?? 'unknown';
        if ($state !== 'unknown') { $put(self::DEFECTIVE, $state === 'defective'); $put(self::NEW_ITEM, $state === 'new'); }
        if (isset($fields['is_bundle'])) { $put(self::BUNDLE, $fields['is_bundle'] === '1'); }
        $posted = strtotime((string)($fields['posted_at'] ?? ''));
        $captured = strtotime($capturedAt);
        if ($posted !== false && $captured !== false && ($fields['posted_at_basis'] ?? '') !== 'unknown') { $put(self::OLD_POST, $posted < $captured - self::OLD_DAYS * 86400); }
        $order = [self::PERSONAL_DATA, self::SOLD_OR_RESERVED, self::DEFECTIVE, self::BUNDLE, self::NEW_ITEM, self::OLD_POST, self::DOUBTFUL_PRICE, self::POSSIBLE_REPEAT];
        return array_values(array_filter($order, static fn(string $f): bool => isset($set[$f])));
    }

    public static function personalData(string $s): bool
    {
        $s = (string)preg_replace('~https?://\S+~i', ' ', $s);
        return CaptureMethod::hasPhoneNumber($s)
            || preg_match('/\bline\s*(?:id)?\s*[:=]|\bline\s+id\b|ไลน์\s*(?:ไอดี|id)?\s*[:=]|แอดไลน์|(?<![\w.\/])@[a-z][a-z0-9._-]{2,}/iu', $s) === 1;
    }

    public static function soldOrReserved(string $s): bool
    {
        foreach (self::sentences($s) as $sentence) {
            if (preg_match('/^(?:other|check)\b/i', $sentence)) { continue; }   // about other items of the post, or an instruction
            if (preg_match('/\b(?:marked|marks|shows?|shown|says|indicates|displays?)\s+(?:as\s+)?(?:sold|closed|reserved|pending)\b|\bseller[\s-]marked\s+sold\b'
                . '|\b(?:sold|closed)[\s-](?:status|marker|post|listing)\b|\blisting\s+(?:marked\s+)?(?:sold|closed)\b|\breserved\b|\bcomments\s+closed\b|ขายแล้ว|จองแล้ว|ติดจอง/iu', $sentence)) {
                return true;
            }
        }
        return false;
    }

    public static function defective(string $s): bool
    {
        // LS-100: a negated defect ("no rust", "ไม่มีสนิม", "ไร้สนิม") must not be read as the defect itself
        $s = (string)preg_replace('/\bno\s+(?:visible\s+|screen\s+)*(?:defects?|dead\s+pixels?|repairs?|damage|rust)\b|\bwithout\s+(?:any\s+)?(?:defects?|rust)\b|\blists\s+any\s+defects\b|ไม่เคย(?:ผ่านการ)?(?:แกะ)?ซ่อม|ไม่มีตำหนิ|ไม่มีสนิม|ไม่สนิม|ไร้สนิม|ปราศจากสนิม|ไม่มีเสีย|ไม่เสีย|เสียง|เสียค่า|เสียบ/iu', ' ', $s);
        return preg_match('/\bdefects?\b|defective|faulty|\bfault\b|broken|\bfor\s+(?:parts|repair)\b|\brepair[\s-](?:project|item|stock|bundle)\b|\brepaired\b|\bdamaged\b|not\s+working|untested|\bmounting\s+damage\b|\bcracks?\b|\brust\b|สนิม|\bas[\s-]is\b|sold\s+as\s+parts|\bbent\b[^.;]{0,30}\bpins?\b|\bmissing\s+(?:pins?|expansion\s+slot)\b|เสีย|ซ่อม|ตำหนิ|ใช้งานไม่ได้|เปิดไม่ติด/iu', $s) === 1;
    }

    public static function bundle(string $title, string $text, string $notes): bool
    {
        $title = \App\Services\Extraction\PlusSign::strip($title);
        if (preg_match('/\+|\bbundle\b|\bcombo\b|ชุด|บันเดิล|\bset\b|\bdesktop\b|complete\s+(?:pc|system)|คอมประกอบ|คอมพิวเตอร์|\blaptop\b|notebook|โน[้๊]?ตบ[ุู][๊้]?[คก]|\blot\b|ยกล็อต/iu', $title)) {
            return true;
        }
        foreach (self::sentences($text . ' ' . $notes) as $sentence) {
            if (stripos($sentence, 'alternativ') !== false) { continue; }   // this row has its own price; the set is another offer
            if (preg_match('/\bsold\s+together\b|\bsold\s+as\s+(?:a|one)\s+bundle\b|\bbundle\s+(?:asking\s+)?price(?:\s+only)?\b|\bbundle\s+only\b|^bundle[;.:]|\bcomplete\s+(?:pc|system)\b|\bwhole[\s-](?:computer|system|pc)\s+asking\b|\bprice\s+is\s+for\s+(?:the\s+)?bundle\b|^(?:[\w ,-]{0,60}\b)?(?:board|motherboard)\s+bundle\b|\b(?:used|repair|laptop\s+parts)\s+bundle\b|ขายคู่|ยกชุด|มัดรวม/iu', $sentence)) {
                return true;
            }
        }
        return false;
    }

    public static function newItem(string $titleAndText): bool
    {
        return BrandNewClaim::detect($titleAndText) !== null
            || preg_match('/\b(?:describes?|states?|stated|says|claims|reports)(?:\s+(?:it|them|the\s+\w+))?(?:\s+as)?\s+(?<!near[\s-])(?<!like[\s-])new\b(?![\s-]*(?:condition|-))|\bnew\s+old\s+stock\b|\bunopened\b|\bnot\s+yet\s+powered\s+on\b/iu', $titleAndText) === 1;
    }

    public static function oldPost(string $s, string $capturedAt): bool
    {
        if (preg_match('/\b(?:very\s+)?old(?:er)?\b(?:[\s\/-]+[a-z0-9\/]+){0,4}?[\s-]+(?:post|listing)\b|\bmay\s+be\s+stale\b|\bhistorical\s+(?:offer|asking)|โพสต์เก่า/iu', $s)) {
            return true;
        }
        $captured = strtotime($capturedAt);
        if ($captured === false) { return false; }
        $limit = $captured - self::OLD_DAYS * 86400;
        $lead = '\b(?:post(?:ed)?|listing|shown|displayed|dated)\b[^.;]{0,30}?';
        if (preg_match_all('/' . $lead . '\b(20\d\d-\d\d-\d\d)\b/iu', $s, $m)) {
            foreach ($m[1] as $date) {
                if (strtotime($date) !== false && strtotime($date) < $limit) { return true; }
            }
        }
        $dates = [];
        if (preg_match_all('/' . $lead . '\b(\d{1,2})\s+' . self::MONTH . '(?:\s+(20\d\d))?/iu', $s, $m, PREG_SET_ORDER)) {
            foreach ($m as $x) { $dates[] = [(int)$x[1], $x[2], $x[3] ?? '']; }
        }
        if (preg_match_all('/\b(\d{1,2})\s+' . self::MONTH . '(?:\s+(20\d\d))?\s+(?:post|share|listing)\b/iu', $s, $m, PREG_SET_ORDER)) {
            foreach ($m as $x) { $dates[] = [(int)$x[1], $x[2], $x[3] ?? '']; }
        }
        if (preg_match_all('/\b' . self::MONTH . '\s+(\d{1,2})(?:\s+(20\d\d))?\s+(?:post|share|listing)\b/iu', $s, $m, PREG_SET_ORDER)) {
            foreach ($m as $x) { $dates[] = [(int)$x[2], $x[1], $x[3] ?? '']; }
        }
        // a month alone ("September post") is read as its middle day
        if (preg_match_all('/\b' . self::MONTH . '(?:\s+update)?(?:\s+(20\d\d))?\s+post\b/iu', $s, $m, PREG_SET_ORDER)) {
            foreach ($m as $x) { $dates[] = [15, $x[1], $x[2] ?? '']; }
        }
        foreach ($dates as [$day, $month, $year]) {
            $at = strtotime($day . ' ' . $month . ' ' . ($year !== '' ? $year : date('Y', $captured)));
            if ($at === false) { continue; }
            if ($year === '' && $at > $captured + 86400) { $at = strtotime('-1 year', $at); }
            if ($at < $limit) { return true; }
        }
        return false;
    }

    /** @return list<string> */
    private static function sentences(string $s): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/(?<=[.;])\s+|\n+/u', $s) ?: []), static fn(string $x): bool => $x !== ''));
    }
}
