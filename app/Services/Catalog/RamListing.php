<?php
declare(strict_types=1);

namespace App\Services\Catalog;

use App\Services\Collection\EvidenceFields;

/**
 * What one used-RAM listing states: maker, series, type, bus, total size, stick count and form factor. Pure: nothing is guessed; a fact
 * the words do not state, or state two different ways, stays null. The collector's own fields (ram_*) fill the gaps (see applyGiven).
 */
final class RamListing
{
    private const SPEEDS = [800, 1066, 1333, 1600, 1866, 2133, 2400, 2666, 2933, 3000, 3200, 3333, 3466, 3600, 3733, 4000, 4133, 4266, 4400, 4600, 4800, 5200, 5333, 5600, 6000, 6200, 6400, 6600, 6800, 7000, 7200, 7600, 8000];
    private const SIZES = [2, 4, 8, 16, 24, 32, 48, 64];
    private const PC_CODES = ['PC3-10600' => 1333, 'PC3-12800' => 1600, 'PC3-14900' => 1866, 'PC4-17000' => 2133, 'PC4-19200' => 2400, 'PC4-21300' => 2666, 'PC4-23400' => 2933, 'PC4-25600' => 3200, 'PC4-28800' => 3600, 'PC5-38400' => 4800, 'PC5-41600' => 5200, 'PC5-44800' => 5600, 'PC5-48000' => 6000, 'PC5-51200' => 6400];

    private const BRANDS = [
        'Kingston' => 'kingston|hyper\s?x|hyper\s+fury|\bfury\b', 'Corsair' => 'corsair|ven?ge?a?nce|dominator', 'G.Skill' => 'g\.?\s?skill|trident|ripjaws',
        'TeamGroup' => 't(?:ea|ae)m\s?group|t-?force|\bteam\b(?=.*(?:ddr|delta|vulcan|elite))', 'XPG' => '\bxpg\b', 'ADATA' => '\badata\b', 'Crucial' => 'crucial|ballistix',
        'Micron' => '\bmicron\b', 'Samsung' => 'samsung', 'SK hynix' => '(?:sk\s?)?hynix', 'Apacer' => 'apacer', 'Kingbank' => 'king\s?bank', 'Lexar' => '\blexar\b', 'PNY' => '\bpny\b',
        'Patriot' => 'patriot', 'Klevv' => 'klevv', 'Hiksemi' => 'hiksemi', 'Hikvision' => 'hikvision', 'Blackberry' => 'black\s?berry', 'Colorful' => 'colorful',
        'Thermaltake' => 'thermaltake|toughram', 'Silicon Power' => 'silicon\s?power', 'V-Color' => '\bv-?color\b', 'GeIL' => '\bgeil\b', 'Netac' => '\bnetac\b',
        'Asgard' => '\basgard\b', 'Fikwot' => 'fikwot', 'Kimtigo' => 'kimtigo', 'Neo Forza' => 'neo\s?forza', 'Transcend' => 'transcend',
    ];

    /** most specific first; $1 (when captured) completes the name */
    private const SERIES = [
        'Kingston' => ['Fury Renegade' => 'renegade', 'Fury Beast' => '\bbeast\b', 'Fury Impact' => 'fury\s*impact', 'HyperX Fury' => 'hyper\s*x?\s*fury', 'HyperX Predator' => 'predator', 'HyperX Impact' => 'hyper\s*x\s*impact', 'HyperX Savage' => 'savage', 'ValueRAM' => 'value\s*ram'],
        'Corsair' => ['Vengeance RGB Pro SL' => 'pro\s*sl\b|\bsl\s*pro\b', 'Vengeance RGB Pro' => 'rgb\s*pro\b|vengeance\s*pro\s*rgb', 'Vengeance RGB RS' => '(?:rgb|vengeance)\s*rs\b', 'Vengeance RGB RT' => '(?:rgb|vengeance)\s*rt\b', 'Vengeance LPX' => '\blpx\b', 'Dominator Titanium' => 'dominator\s*titanium', 'Dominator Platinum' => 'dominator\s*platinum', 'Dominator' => 'dominator', 'Vengeance LED' => 'vengeance\s*led', 'Vengeance Pro' => 'vengeance\s*pro\b', 'Vengeance RGB' => 'ven?ge?a?nce.*\brgb\b|\brgb\b.*ven?ge?a?nce', 'Vengeance' => 'ven?ge?a?nce'],
        'G.Skill' => ['Trident Z5 Neo' => 'trident\s*z\s*5\s*neo', 'Trident Z5 Royal' => 'trident\s*z\s*5\s*royal', 'Trident Z5' => 'trident\s*z\s*5', 'Trident Z Neo' => 'trident\s*z\s*neo', 'Trident Z Royal' => 'trident\s*z\s*royal', 'Trident Z' => 'trident', 'Ripjaws S5' => 'ripjaws\s*s5', 'Ripjaws V' => 'ripjaws\s*v\b', 'Ripjaws' => 'ripjaws', 'Flare X5' => 'flare\s*x5', 'Flare X' => 'flare', 'Aegis' => 'aegis'],
        'TeamGroup' => ['T-Force Delta' => '\bdelta\b', 'T-Force Vulcan' => 'vulcan', 'T-Force Dark Z' => 'dark\s*z\b', 'T-Force Dark' => 't-?force.*\bdark\b|\bdark\b.*t-?force', 'T-Force Zeus' => '\bzeus\b', 'T-Force Xtreem' => 'xtreem', 'Elite' => '\belite\b'],
        'XPG' => ['Spectrix D60G' => '\bd60g?\b', 'Spectrix D50' => '\bd50g?\b', 'Spectrix D41' => '\bd41\b', 'Gammix D35' => 'gammix\s*d35', 'Gammix D30' => 'gammix\s*d30', 'Gammix' => 'gammix', 'Spectrix' => 'spectrix', 'Lancer' => 'lancer', 'Hunter' => '\bhunter\b'],
        'PNY' => ['XLR8' => 'xlr8'], 'Apacer' => ['Panther' => 'panther', 'NOX' => '\bnox\b'], 'Klevv' => ['Cras X' => 'cras\s*x\b', 'Cras' => '\bcras', 'Bolt X' => 'bolt\s*x\b', 'Bolt' => '\bbolt'],
        'Hiksemi' => ['Armor' => 'armor', 'Wave' => '\bwave\b', 'Future' => 'future', 'Hiker' => 'hiker', 'Akira' => 'akira'], 'Patriot' => ['Viper Venom' => 'viper\s*venom', 'Viper Steel' => 'viper\s*steel', 'Viper Elite' => 'viper\s*elite', 'Viper' => 'viper'],
        'Lexar' => ['Ares' => '\bares\b', 'Thor' => '\bthor\b', 'Hades' => 'hades'], 'Thermaltake' => ['Toughram' => 'toughram'], 'Crucial' => ['Ballistix' => 'ballistix'], 'Silicon Power' => ['XPower' => 'x-?power'], 'GeIL' => ['Orion' => '\borion\b', 'EVO' => '\bevo\b', 'Spear' => '\bspear\b'],
    ];

    /** a listing that sells memory only: a title naming a processor, graphics card, board or drive is not one */
    public static function isRamListing(string $text): bool
    {
        return preg_match('/ddr\s?[345]|แรม|\bram\b|so-?dimm|pc[345]-\d{5}/iu', $text) === 1
            && preg_match('/ryzen|core\s?i[3579]|\bi[3579][- ]?\d{4,5}|\brtx|\bgtx|radeon|geforce|\bgt\s?\d{3,4}\b|\brx\s?\d{3,4}|motherboard|mainboard|เมนบอร์ด|\b[abhxz]\d{3}m?\b|\bnvme\b|\bssd\b/iu', $text) !== 1;
    }

    /**
     * @param array<string,mixed> $given the collector's fields (ram_brand, ram_series, ram_type, ram_bus_mhz, ram_total_gb, ram_module_count, ram_form, ram_mixed)
     * @return array{brand:?string,series:?string,memory_type:?string,memory_speed_mhz:?int,capacity_gb:?int,kit_modules:?int,form_factor:?string,mixed:bool}
     */
    public static function facts(string $text, array $given = []): array
    {
        $t = str_replace(['×', '✕', '*'], 'x', $text);
        [$brand, $mixed] = self::brand($t);
        $series = $brand === null ? null : self::series($t, $brand);
        $type = self::only(preg_match_all('/(?:ddr\s?|\bpc)([345])(?!\d)/i', $t, $m) ? array_map(static fn(string $n): string => 'DDR' . $n, $m[1]) : []);
        $speed = self::speed($t);
        if ($speed !== null && $type !== null && ($speed < RamFormat::TYPES[$type][0] || $speed > RamFormat::TYPES[$type][1])) { $speed = null; }
        // the HyperX lines ended before DDR5: a seller using the old name on DDR5 does not say which line it is
        if ($type === 'DDR5' && str_starts_with((string) $series, 'HyperX')) { $series = null; }
        [$capacity, $modules] = self::size($t);
        $out = ['brand' => $brand, 'series' => $series, 'memory_type' => $type, 'memory_speed_mhz' => $speed, 'capacity_gb' => $capacity, 'kit_modules' => $modules,
            'form_factor' => preg_match('/so[- ]?dimm|notebook|laptop|โน[้๊]?ตบุ[๊]?[กค]/iu', $t) === 1 ? 'SO-DIMM' : null,
            'mixed' => $mixed || preg_match('/mixed\s+brand|คละ(?:ยี่ห้อ|รุ่น|บัส)/iu', $t) === 1];
        return self::applyGiven($out, $given);
    }

    /** the facts of one stored listing: the collector's fields and the title first, the full stored words for what they leave out */
    public static function fromStored(string $rawTitle, string $excerpt): array
    {
        $given = [];
        foreach (['ram_brand', 'ram_series', 'ram_type', 'ram_form', 'ram_bus_mhz', 'ram_total_gb', 'ram_module_count', 'ram_mixed', 'ram_facts_basis'] as $k) {
            $v = EvidenceFields::value($excerpt, strtoupper($k));
            if ($v !== '') { $given[$k] = $v; }
        }
        $title = EvidenceFields::value($excerpt, 'LISTING_TITLE');
        $facts = self::facts($title !== '' ? $title : $rawTitle, $given);
        if ($title !== '' && $title !== $rawTitle) {
            $more = self::facts($rawTitle, $given);
            foreach ($facts as $k => $v) { if ($v === null && !$facts['mixed']) { $facts[$k] = $more[$k]; } }
        }
        return $facts;
    }

    /** maker name as one spelling ("g skill", "HyperX", "T-Force" and so on); null when the word is not a known maker */
    public static function canonicalBrand(string $name): ?string
    {
        [$brand] = self::brand($name);
        return $brand;
    }

    /** @return array{0:?string,1:bool} the one maker named, and whether more than one was */
    private static function brand(string $t): array
    {
        // a chip maker named as the chip inside another maker's module is not the maker
        $t = (string) preg_replace('/(?:sk\s?)?(?:hynix|samsung|micron)\s*(?:[a-z]-?die|chips?\b|ic\b)|ชิป\s*(?:sk\s?)?(?:hynix|samsung|micron)/iu', ' ', $t);
        $found = [];
        foreach (self::BRANDS as $name => $re) { if (preg_match('/' . $re . '/iu', $t) === 1) { $found[$name] = true; } }
        if (isset($found['XPG'])) { unset($found['ADATA']); }
        if (isset($found['Crucial'])) { unset($found['Micron']); }
        return count($found) === 1 ? [(string) array_key_first($found), false] : [null, count($found) > 1];
    }

    private static function series(string $t, string $brand): ?string
    {
        foreach (self::SERIES[$brand] ?? [] as $name => $re) {
            if (preg_match('/' . $re . '/iu', $t) !== 1) { continue; }
            // an RGB version is its own product; Corsair's lines already say it in their names (Dominator is the exception)
            if (!str_contains($name, 'RGB') && ($brand !== 'Corsair' || str_starts_with($name, 'Dominator')) && preg_match('/\brgb\b/i', $t) === 1) { $name .= ' RGB'; }
            return $name;
        }
        return null;
    }

    private static function speed(string $t): ?int
    {
        $stated = [];
        foreach (self::PC_CODES as $code => $mhz) { if (stripos($t, $code) !== false) { $stated[] = $mhz; } }
        foreach (['/ddr\s?[345]\s*[-\/ ]?\s*(\d{4})(?!\d|\s*gb)/i', '/(?:buss?|\bbas|บัส)\s*[:\-]?\s*(\d{3,4})(?!\d)/iu', '/(?<![\d,])(\d{4})\s*(?:mhz|mt\/?s|hz\b)(?!\s*ขึ้นไป)/iu'] as $re) {
            if (preg_match_all($re, $t, $m)) { foreach ($m[1] as $n) { if (in_array((int) $n, self::SPEEDS, true)) { $stated[] = (int) $n; } } }
        }
        if ($stated === []) {
            // bare numbers count only after the prices are taken out
            $clean = (string) preg_replace('/\d{1,3}(?:,\d{3})+|(?:ราคา|฿|price|asking|=)\s*[:=]?\s*\d+|\d+\s*(?:บาท|thb|฿|\.-)/iu', ' ', $t);
            if (preg_match_all('/(?<![a-z\d.])(\d{4})(?![\d])/i', $clean, $m)) { foreach ($m[1] as $n) { if (in_array((int) $n, self::SPEEDS, true)) { $stated[] = (int) $n; } } }
        }
        return self::only($stated);
    }

    /** @return array{0:?int,1:?int} total size and number of sticks; both null when the words disagree with each other */
    private static function size(string $t): array
    {
        $kits = []; $unread = [];   // pairs whose stick count cannot be told, kept for their total
        if (preg_match_all('/(?<![\d.])(\d{1,3})\s*(gb|g(?![a-z]))?\s*x\s*(\d{1,3})\s*(gb|g(?![a-z]))?(?!\d)/i', $t, $m, PREG_SET_ORDER)) {
            foreach ($m as $p) {
                $a = (int) $p[1]; $b = (int) $p[3]; $unitA = ($p[2] ?? '') !== ''; $unitB = ($p[4] ?? '') !== '';
                if ($unitA && $unitB) { continue; }
                if ($unitA) { [$count, $size] = [$b, $a]; }
                elseif ($unitB) { [$count, $size] = [$a, $b]; }
                elseif ($a === $b || min($a, $b) <= 2 || (min($a, $b) === 4 && max($a, $b) >= 16)) { [$count, $size] = [min($a, $b), max($a, $b)]; }
                else { $unread[] = [$a, $b]; continue; }   // 4x8 with no unit can be read either way
                if (in_array($count, RamFormat::MODULES, true) && in_array($size, self::SIZES, true)) { $kits[$count . 'x' . $size] = [$count, $size]; }
                else { $unread[] = [$count, $size]; }
            }
        }
        $stated = preg_match_all('/(?<![\d.])(\d{1,3})\s*gb/i', $t, $g) ? array_values(array_unique(array_map('intval', $g[1]))) : [];
        $single = preg_match('/แท่งเดี[่]?ยว|(?<!\d)1\s*แท่ง|single\s*(?:stick|module|dimm)|\bone\s+\d{1,2}\s*gb\s+(?:ram\s+)?module/iu', $t) === 1;
        if (count($kits) > 1) { return [null, null]; }
        if ($kits === [] && $unread !== []) {
            // the total still counts when the words state it and it agrees with the pair
            [$a, $b] = $unread[0];
            return in_array($a * $b, $stated, true) && array_diff($stated, [$a * $b, $a, $b]) === [] ? [$a * $b, null] : [null, null];
        }
        if ($kits !== []) {
            [$count, $size] = array_values($kits)[0];
            if (array_diff($stated, [$count * $size, $size]) !== [] || ($single && $count !== 1)) { return [null, null]; }
            return [$count * $size, $count];
        }
        return count($stated) === 1 ? [$stated[0], $single ? 1 : null] : [null, null];
    }

    /**
     * The collector's fields fill what the words leave out. Where the two disagree the words stand, because a field is derived from them
     * and a derived value has been seen to be wrong (a price filed as the bus speed). A field read from a photo of the label
     * (ram_facts_basis=photo_label) is the better source and wins.
     */
    private static function applyGiven(array $out, array $given): array
    {
        $g = static fn(string $k): string => trim((string) ($given[$k] ?? ''));
        $label = strcasecmp($g('ram_facts_basis'), 'photo_label') === 0;
        $put = static function (string $key, mixed $value) use (&$out, $label): void { if ($value !== null && ($label || $out[$key] === null)) { $out[$key] = $value; } };
        if ($g('ram_brand') !== '') { $put('brand', self::canonicalBrand($g('ram_brand')) ?? mb_substr($g('ram_brand'), 0, 60)); }
        if ($g('ram_series') !== '') { $put('series', ($out['brand'] !== null ? self::series($g('ram_series'), $out['brand']) : null) ?? mb_substr($g('ram_series'), 0, 80)); }
        if (preg_match('/^DDR[345]$/i', $g('ram_type'))) { $put('memory_type', strtoupper($g('ram_type'))); }
        if (ctype_digit($g('ram_bus_mhz')) && in_array((int) $g('ram_bus_mhz'), self::SPEEDS, true)) { $put('memory_speed_mhz', (int) $g('ram_bus_mhz')); }
        if (ctype_digit($g('ram_total_gb')) && (int) $g('ram_total_gb') > 0) { $put('capacity_gb', (int) $g('ram_total_gb')); }
        if (ctype_digit($g('ram_module_count')) && in_array((int) $g('ram_module_count'), RamFormat::MODULES, true)) { $put('kit_modules', (int) $g('ram_module_count')); }
        if (strcasecmp($g('ram_form'), 'SO-DIMM') === 0) { $put('form_factor', 'SO-DIMM'); } elseif (strcasecmp($g('ram_form'), 'DIMM') === 0) { $put('form_factor', 'DIMM'); }
        if (strcasecmp($g('ram_mixed'), 'yes') === 0) { $out['mixed'] = true; }
        if ($out['mixed']) { $out['brand'] = null; $out['series'] = null; }
        return $out;
    }

    /** the value when every mention agrees, otherwise null */
    private static function only(array $values): mixed
    {
        $values = array_values(array_unique($values));
        return count($values) === 1 ? $values[0] : null;
    }
}
