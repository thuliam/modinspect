<?php
declare(strict_types=1);

namespace App\Services\Pricing;

/**
 * LS-93 A3: the Thai wording of every code the price engine stores, for public pages.
 * A visitor never sees a code: a code without wording gets a general sentence (exclusions) or is left out (confidence), and the tests fail
 * when the engine gains a code that has no wording here.
 */
final class PublicReasons
{
    public const EXCLUSION = [
        'NOT_ACCEPTED' => 'ยังไม่ผ่านการตรวจ', 'WRONG_PRICE_TYPE' => 'ไม่ใช่ราคาเสนอขาย', 'OUTSIDE_COHORT' => 'ราคาอยู่นอกช่วงเปรียบเทียบ', 'INVALID_PRICE' => 'ราคาไม่ถูกต้อง',
        'DEPOSIT' => 'ราคามัดจำ', 'DEFECTIVE' => 'สินค้าชำรุด/อะไหล่', 'DUPLICATE' => 'ประกาศซ้ำ', 'WRONG_PRODUCT' => 'ไม่ใช่รุ่นนี้', 'MOBILE_GPU' => 'เป็นการ์ดจอโน้ตบุ๊ก',
        'WANTED' => 'ประกาศรับซื้อ', 'WHOLE_PC' => 'ขายเป็นคอมทั้งเครื่อง', 'BUNDLE' => 'ขายรวมกับของอื่น', 'MOCK_SOURCE' => 'ข้อมูลทดสอบระบบ',
        'NEW_PRICE_REFERENCE_SOURCE' => 'ราคาอ้างอิงของใหม่ (ไม่นับรวมราคามือสอง)', 'INSUFFICIENT_PROVENANCE' => 'ไม่มีข้อมูลที่มาของประกาศพอ', 'BRAND_NEW_CLAIM' => 'ประกาศระบุว่าเป็นของใหม่',
        'RAM_KIT_NOT_STATED' => 'ประกาศไม่บอกจำนวนแท่ง', 'RAM_REFERENCE_ONLY' => 'ใช้คิดราคาอ้างอิงเท่านั้น',
        'MODEL_FLAG_UNCONFIRMED' => 'ข้อความประกาศไม่ตรงรุ่นหรือระบุหลายรุ่น รอคนตรวจ', 'OTHER_DETERMINISTIC_RULE' => 'ตามกฎการคัดกรอง',
    ];

    public const CONFIDENCE = [
        'FRESH_OBSERVATIONS' => 'ข้อมูลใหม่', 'GOOD_SOURCE_DIVERSITY' => 'แหล่งข้อมูลหลากหลาย', 'HIGH_SOURCE_CONCENTRATION' => 'ข้อมูลกระจุกอยู่ในไม่กี่แหล่ง',
        'INSUFFICIENT_SAMPLE' => 'ตัวอย่างไม่พอ', 'LIMITED_FRESHNESS' => 'ข้อมูลเริ่มเก่า', 'LOW_SAMPLE_SIZE' => 'ตัวอย่างน้อย', 'MIXED_EVIDENCE_QUALITY' => 'คุณภาพหลักฐานปะปนกัน',
        'MIXED_FRESHNESS' => 'อายุข้อมูลปะปนกัน', 'MODERATE_SAMPLE_SIZE' => 'ตัวอย่างพอสมควร', 'MODERATE_SOURCE_DIVERSITY' => 'แหล่งข้อมูลพอสมควร', 'SINGLE_SOURCE' => 'มาจากแหล่งเดียว',
        'SINGLE_SOURCE_CAP' => 'จำกัดเพราะมาจากแหล่งเดียว', 'OWNER_TEXT_ONLY_CAP' => 'จำกัดเพราะเป็นข้อความที่ทีมงานรวบรวมทั้งหมด ไม่มีลิงก์ต้นทาง', 'SOURCE_CONCENTRATION_CAP' => 'จำกัดเพราะข้อมูลกระจุกตัว', 'STALE_COHORT_CAP' => 'จำกัดเพราะข้อมูลเก่า', 'STALE_DATA' => 'ข้อมูลเก่า',
        'STRONG_EVIDENCE' => 'หลักฐานแข็งแรง', 'STRONG_SAMPLE_SIZE' => 'ตัวอย่างมาก', 'SUFFICIENT_SAMPLE' => 'ตัวอย่างเพียงพอ', 'TINY_SAMPLE_CAP' => 'จำกัดเพราะตัวอย่างน้อยมาก',
        'WEAK_EVIDENCE' => 'หลักฐานอ่อน', 'WEAK_EVIDENCE_CAP' => 'จำกัดเพราะหลักฐานอ่อน', 'HUMAN_RECORDED_EVIDENCE_CAP' => 'จำกัดเพราะข้อมูลทั้งหมดเป็นข้อมูลที่ทีมงานบันทึกเอง ยังไม่มีการเก็บหน้าประกาศโดยระบบ',
    ];

    public static function exclusion(string $code): string
    {
        return self::EXCLUSION[$code] ?? self::EXCLUSION['OTHER_DETERMINISTIC_RULE'];
    }

    /** Excluded counts keyed by their wording, so two codes with the same wording are added up. @param array<string,int> $byCode @return array<string,int> */
    public static function exclusionCounts(array $byCode): array
    {
        $out = [];
        foreach ($byCode as $code => $count) { $label = self::exclusion((string)$code); $out[$label] = ($out[$label] ?? 0) + (int)$count; }
        return $out;
    }

    /** the first reasons of a stored confidence as one line @param list<string> $codes */
    public static function confidence(array $codes, int $limit = 3): string
    {
        $words = [];
        foreach ($codes as $code) { if (isset(self::CONFIDENCE[(string)$code])) { $words[] = self::CONFIDENCE[(string)$code]; } }
        return $words ? implode(' · ', array_slice($words, 0, $limit)) : 'พิจารณาจากจำนวนข้อมูล ความสด และความหลากหลายของแหล่งข้อมูล';
    }
}
