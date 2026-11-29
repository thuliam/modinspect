<?php
declare(strict_types=1);

namespace App\Services\Catalog;

use PDO;

/** One uploaded picture into one slot of one model, through the same checks as the bulk picture import (type, size, dimensions, source and licence). */
final class PictureUpload
{
    /**
     * @param array{id:int|string,slug:string} $product
     * @param array<string,mixed>|null $file one entry of $_FILES
     * @param array{source_name:string,source_url:string,license_note:string,alt:string} $meta
     * @return array{ok:bool,error:?string,detail?:string,source?:string,licence?:string}
     */
    public static function store(PDO $db, array $product, int $slot, ?array $file, array $meta): array
    {
        if (!ImageImport::tableExists($db)) { return ['ok' => false, 'error' => 'TABLE_MISSING']; }
        if ($slot < 1 || $slot > ImageImport::MAX_SLOTS) { return ['ok' => false, 'error' => 'SLOT_INVALID']; }
        if ($file === null || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) { return ['ok' => false, 'error' => 'NO_FILE']; }
        $dir = ROOT_PATH . '/storage/import_uploads';
        if (!is_dir($dir) && !mkdir($dir, 0775, true)) { return ['ok' => false, 'error' => 'UPLOAD_FAILED']; }
        $tmp = $dir . '/picture-' . bin2hex(random_bytes(6)) . '.bin';
        $source = (string) $file['tmp_name'];
        if (!(move_uploaded_file($source, $tmp) || (defined('MODINSPECT_TESTING') && is_file($source) && copy($source, $tmp)))) { return ['ok' => false, 'error' => 'UPLOAD_FAILED']; }
        try {
            $plan = ImageImport::plan($db, [['name' => $product['slug'] . '_' . $slot . '.jpg', 'path' => $tmp]], $meta);
            // the slot the person chose wins over anything the file name could suggest
            if (($plan[0]['data'] ?? null) === null) { return ['ok' => false, 'error' => 'PICTURE_REFUSED', 'detail' => (string) $plan[0]['error']]; }
            if ((int) $plan[0]['product_id'] !== (int) $product['id'] || (int) $plan[0]['data']['slot'] !== $slot) { return ['ok' => false, 'error' => 'SLOT_INVALID']; }
            ImageImport::apply($db, $plan, ROOT_PATH . '/public/assets/products');
            return ['ok' => true, 'error' => null, 'source' => $meta['source_name'], 'licence' => $meta['license_note']];
        } catch (\Throwable $e) {
            error_log('PICTURE_UPLOAD_FAILED product=' . (int) $product['id'] . ' ' . get_class($e) . ': ' . $e->getMessage());
            return ['ok' => false, 'error' => 'UPLOAD_FAILED'];
        } finally {
            @unlink($tmp);
        }
    }
}
