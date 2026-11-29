<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Csrf;
use App\Core\Database;
use App\Services\Catalog\ImageImport;
use App\Services\Catalog\PictureUpload;
use App\Services\Catalog\MasterData;

/** LS-89 BE-5: brands and categories, the reference specs of one model, and its pictures. */
final class AdminMasterDataController extends AdminBaseController
{
    public function lists(): void
    {
        if (!$this->requirePermission('products.view')) return;
        $data = $this->data();
        $this->render('catalog-lists', 'Brands and categories', ['brands' => $data->brands(), 'categories' => $data->categories(), 'canManage' => $this->canManage()]);
    }

    public function listAction(): void
    {
        if (!$this->requirePermission('products.manage')) return;
        if (!Csrf::verify($_POST['_token'] ?? null)) { $this->flash('danger', t('flash.csrf')); $this->redirect('/admin/catalog-lists'); }
        $data = $this->data();
        $id = $this->number('id') ?: null;
        $action = $this->text('action');
        $result = match ($action) {
            'brand_save' => $data->saveBrand($id, $this->text('name')),
            'brand_delete' => $this->confirmed() ? $data->deleteBrand((int)$id) : ['ok' => false, 'error' => 'CONFIRM_REQUIRED'],
            'category_save' => $data->saveCategory($id, $this->text('name'), $this->text('slug'), $this->number('sort_order')),
            'category_delete' => $this->confirmed() ? $data->deleteCategory((int)$id) : ['ok' => false, 'error' => 'CONFIRM_REQUIRED'],
            default => ['ok' => false, 'error' => 'UNKNOWN_ACTION'],
        };
        if ($result['ok']) {
            $this->audit('master_' . $action, str_starts_with($action, 'brand') ? 'brand' : 'product_category', (int)$result['id'], ['name' => $this->text('name')]);
        }
        $this->report($result);
        $this->redirect('/admin/catalog-lists');
    }

    public function specs(string $id): void
    {
        if (!$this->requirePermission('products.view')) return;
        $data = $this->data();
        $product = $this->productOr404($data, $id);
        if ($product === null) return;
        try { $specs = $data->specs((int)$product['id']); $ready = true; } catch (\PDOException) { $specs = []; $ready = false; }
        $this->render('product-specs', 'Product specs', ['product' => $product, 'specs' => $specs, 'ready' => $ready, 'canManage' => $this->canManage()]);
    }

    public function specAction(): void
    {
        if (!$this->requirePermission('products.manage')) return;
        if (!Csrf::verify($_POST['_token'] ?? null)) { $this->flash('danger', t('flash.csrf')); $this->redirect('/admin/products'); }
        $productId = $this->number('product_id');
        $back = $productId > 0 ? '/admin/products/' . $productId . '/specs' : '/admin/products';
        $data = $this->data();
        try {
            if ($this->text('action') === 'delete') {
                $result = $this->confirmed() ? $data->deleteSpec($productId, $this->text('spec_key')) : ['ok' => false, 'error' => 'CONFIRM_REQUIRED'];
                $action = 'master_spec_deleted';
            } else {
                $row = [];
                foreach (['spec_key', 'spec_value', 'unit', 'source_url', 'date_checked', 'review_status', 'review_note'] as $field) { $row[$field] = $this->text($field); }
                $result = $data->saveSpec($productId, $row);
                $action = 'master_spec_saved';
            }
        } catch (\PDOException) {
            $result = ['ok' => false, 'error' => 'TABLE_MISSING'];
            $action = '';
        }
        if ($result['ok']) {
            $this->audit($action, 'product', $productId, ['before' => $result['before'] ?? null, 'after' => $result['after'] ?? null]);
        }
        $this->report($result);
        $this->redirect($back);
    }

    public function pictures(string $id): void
    {
        if (!$this->requirePermission('products.view')) return;
        $data = $this->data();
        $product = $this->productOr404($data, $id);
        if ($product === null) return;
        $this->render('product-pictures', 'Product pictures', ['product' => $product, 'pictures' => $data->pictures((int)$product['id']), 'ready' => ImageImport::tableExists($this->db()), 'maxSlots' => ImageImport::MAX_SLOTS, 'canManage' => $this->canManage()]);
    }

    public function pictureAction(): void
    {
        if (!$this->requirePermission('products.manage')) return;
        if (!Csrf::verify($_POST['_token'] ?? null)) { $this->flash('danger', t('flash.csrf')); $this->redirect('/admin/products'); }
        $productId = $this->number('product_id');
        $data = $this->data();
        $product = $data->product($productId);
        if ($product === null) { $this->flash('danger', t('md.err.NOT_FOUND')); $this->redirect('/admin/products'); }
        $action = $this->text('action');
        $slot = $this->number('slot');
        $result = match ($action) {
            'upload' => PictureUpload::store($this->db(), $product, $slot, $_FILES['picture'] ?? null, ['source_name' => $this->text('source_name'), 'source_url' => $this->text('source_url'), 'license_note' => $this->text('license_note'), 'alt' => $this->text('alt')]),
            'move' => $data->movePicture($productId, $slot, $this->number('to')),
            'remove' => $this->confirmed() ? $data->removePicture($productId, $slot) : ['ok' => false, 'error' => 'CONFIRM_REQUIRED'],
            'clear_primary' => $this->confirmed() ? $data->clearPrimary($productId) : ['ok' => false, 'error' => 'CONFIRM_REQUIRED'],
            default => ['ok' => false, 'error' => 'UNKNOWN_ACTION'],
        };
        if ($result['ok']) {
            $this->audit('master_picture_' . $action, 'product', $productId, ['slot' => $slot] + array_diff_key($result, ['ok' => 1, 'error' => 1]));
        }
        $this->report($result);
        $this->redirect('/admin/products/' . $productId . '/pictures');
    }

    private function productOr404(MasterData $data, string $id): ?array
    {
        $product = ctype_digit($id) ? $data->product((int)$id) : null;
        if ($product === null) {
            http_response_code(404);
            $this->view('errors/404', ['title' => 'Product not found']);
        }
        return $product;
    }

    private function report(array $result): void
    {
        if ($result['ok']) { $this->flash('success', t('md.saved')); return; }
        $detail = (string)($result['detail'] ?? '');
        $this->flash('danger', t('md.err.' . $result['error']) . ($detail === '' ? '' : ': ' . $detail));
    }

    private function db(): \PDO
    {
        global $config;
        return Database::connection($config['db']);
    }

    private function data(): MasterData
    {
        return new MasterData($this->db());
    }

    private function text(string $key): string
    {
        return is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
    }

    private function number(string $key): int
    {
        return max(0, (int)filter_var($this->text($key) === '' ? ($_POST[$key] ?? 0) : $this->text($key), FILTER_VALIDATE_INT));
    }

    /** destructive actions need the confirmation box of their form to be ticked */
    private function confirmed(): bool
    {
        return ($_POST['confirm'] ?? '') === '1';
    }
}
