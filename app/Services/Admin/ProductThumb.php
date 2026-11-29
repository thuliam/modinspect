<?php
declare(strict_types=1);

namespace App\Services\Admin;

/**
 * The small picture of a model in Admin lists. The first that exists wins: the stored picture, the catalogue photo (assets/products/{slug}.jpg),
 * the category picture (assets/brand/cat-{category}.jpg|png|webp), and last the category icon. Only files under public/ are shown: the page
 * policy blocks pictures from other hosts, and a stored path that points nowhere must not leave a broken picture.
 */
final class ProductThumb
{
    private const ICONS = ['cpu' => 'fa-microchip', 'gpu' => 'fa-gamepad', 'motherboard' => 'fa-server', 'ram' => 'fa-memory', 'storage' => 'fa-hdd', 'psu' => 'fa-plug', 'case' => 'fa-box', 'cooling' => 'fa-fan'];
    private const FALLBACK_ICON = 'fa-box-open';
    private const SIZE = 48;

    /** @return string escaped markup of a fixed size square */
    public static function html(string $base, ?string $imagePath, string $slug, string $categorySlug, string $alt): string
    {
        $category = preg_match('/^[a-z0-9-]+$/', $categorySlug) === 1 ? $categorySlug : '';
        $candidates = [(string) $imagePath];
        if (preg_match('/^[a-z0-9-]+$/', $slug) === 1) { $candidates[] = "assets/products/$slug.jpg"; }
        $own = count($candidates);   // the first ones are pictures of this model, the rest stand for its category
        if ($category !== '') { foreach (['jpg', 'png', 'webp'] as $ext) { $candidates[] = "assets/brand/cat-$category.$ext"; } }
        foreach ($candidates as $i => $path) {
            $url = self::publicUrl($base, $path);
            if ($url !== null) {
                $img = '<img class="rounded border" src="' . htmlspecialchars($url) . '" alt="' . htmlspecialchars($alt) . '" width="' . self::SIZE . '" height="' . self::SIZE . '" style="object-fit:contain" loading="lazy">';
                // its own album: rows that share a picture file are not one gallery
                return $i < $own ? self::zoom($url, $alt, 'p-' . bin2hex(random_bytes(4)), $img) : $img;
            }
        }
        return '<span class="d-inline-flex align-items-center justify-content-center rounded border text-muted" style="width:' . self::SIZE . 'px;height:' . self::SIZE . 'px" title="' . htmlspecialchars($alt) . '"><i class="fas ' . (self::ICONS[$category] ?? self::FALLBACK_ICON) . '" aria-hidden="true"></i></span>';
    }

    /**
     * A list cell for a row that names a model: the picture, then the text.
     * @param array<string,mixed> $row needs image_path, product_slug, category_slug, full_name
     * @param string $textHtml already escaped
     */
    public static function named(string $base, array $row, string $textHtml): string
    {
        $thumb = self::html($base, isset($row['image_path']) ? (string) $row['image_path'] : null, (string) ($row['product_slug'] ?? ''), (string) ($row['category_slug'] ?? ''), (string) ($row['full_name'] ?? ''));
        return '<div class="d-flex align-items-center"><span class="js-thumb mr-3 flex-shrink-0">' . $thumb . '</span><span>' . $textHtml . '</span></div>';
    }

    /** a picture that opens large (Lightbox2). Pictures with the same $album can be stepped through. All text is escaped here. */
    public static function zoom(string $url, string $title, string $album, string $inner): string
    {
        return '<a href="' . htmlspecialchars($url) . '" data-lightbox="' . htmlspecialchars($album) . '" data-title="' . htmlspecialchars($title) . '">' . $inner . '</a>';
    }

    private const LOGO_ALIASES = ['westerndigital' => 'wd', 'coolermaster' => 'cooler-master', 'microstarinternational' => 'msi', 'gigabytetechnology' => 'gigabyte', 'kingstontechnology' => 'kingston', 'nvidiacorporation' => 'nvidia'];

    /** the logo file name (without .png) of a brand under assets/brands, empty when the name gives none */
    public static function logoFile(string $brand): string
    {
        $key = strtolower((string) preg_replace('/[^a-z0-9]/i', '', $brand));
        return self::LOGO_ALIASES[$key] ?? $key;
    }

    /** the small picture of a brand: its logo, or its first two letters; the brand "Generic" (spec classes) has its own icon */
    public static function brand(string $base, string $name): string
    {
        $name = trim($name);
        $box = 'width:' . self::SIZE . 'px;height:' . self::SIZE . 'px';
        $file = self::logoFile($name);
        $url = $file === '' ? null : self::publicUrl($base, "assets/brands/$file.png");
        if ($url !== null) {   // logos are drawn for a light ground; the NVIDIA one is light itself
            return '<img class="rounded border p-1" src="' . htmlspecialchars($url) . '" alt="' . htmlspecialchars($name) . '" width="' . self::SIZE . '" height="' . self::SIZE . '" style="object-fit:contain;background:' . ($file === 'nvidia' ? '#111' : '#fff') . '" loading="lazy">';
        }
        $inside = strcasecmp($name, 'Generic') === 0 ? '<i class="fas fa-layer-group" aria-hidden="true"></i>' : '<strong>' . htmlspecialchars(mb_strtoupper(mb_substr($name, 0, 2))) . '</strong>';
        return '<span class="d-inline-flex align-items-center justify-content-center rounded border text-muted" style="' . $box . '" title="' . htmlspecialchars($name) . '">' . $inside . '</span>';
    }

    private static function publicUrl(string $base, string $path): ?string
    {
        $path = ltrim(trim($path), '/');
        if (preg_match('#^assets/[^?\#\\\\]+\.(jpe?g|png|webp|svg)$#i', $path) !== 1 || str_contains($path, '..')) { return null; }
        $file = ROOT_PATH . '/public/' . $path;
        if (!is_file($file)) { return null; }
        return $base . '/' . implode('/', array_map('rawurlencode', explode('/', $path))) . '?v=' . (int) filemtime($file);
    }
}
