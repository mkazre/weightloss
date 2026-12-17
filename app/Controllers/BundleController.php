<?php

namespace App\Controllers;

use App\Libraries\Auth;
use App\Libraries\Catalog;
use App\Models\SavedListItemModel;
use App\Models\SavedListModel;

/**
 * "Build your own package": customers pick any mix of eligible products and sizes,
 * earn a bundle discount by number of different products, then add the package to
 * the cart as one grouped bundle (or save it to their account to reorder later).
 */
class BundleController extends BaseController
{
    public function index()
    {
        if (! (int) setting('bundle_enabled', 1)) {
            return redirect()->to('shop')->with('info', 'The bundle builder is not available right now.');
        }
        $products = array_values(array_filter(
            $this->catalog->search(['sort' => 'popular'], 1, 500)['items'],
            static fn ($p) => $p['bundle_eligible'] && $p['in_stock'] && $p['min_price'] > 0
        ));

        // Client-side data: only what the builder needs (prices are re-validated on add)
        $data = [];
        foreach ($products as $p) {
            $priced = $this->catalog->pricedType($p);
            $opts = [];
            foreach (($priced['options'] ?? []) as $o) {
                if ($o['price'] === null || ($o['stock_qty'] !== null && (int) $o['stock_qty'] <= 0)) {
                    continue;
                }
                $opts[] = ['id' => (int) $o['id'], 'label' => $o['label'], 'price' => (float) ($o['sale_price'] ?? $o['price'])];
            }
            if (! $opts && $priced) {
                continue;
            }
            $data[] = [
                'id' => (int) $p['id'], 'name' => $p['name'], 'cat' => $p['category_name'], 'catId' => (int) $p['category_id'],
                'img' => media_url($p['image_path']), 'url' => $p['url'], 'short' => $p['short_description'],
                'step' => $p['qty_step'], 'min' => $p['min_order_qty'],
                'opts' => $opts ?: [['id' => 0, 'label' => 'Standard', 'price' => $p['min_price']]],
            ];
        }

        // Re-open a saved package
        $prefill = [];
        $prefillName = '';
        if (($lid = (int) $this->request->getGet('list')) && Auth::id()) {
            $list = model(SavedListModel::class)->where('user_id', Auth::id())->find($lid);
            if ($list) {
                $prefillName = $list['name'];
                foreach (model(SavedListItemModel::class)->where('list_id', $lid)->findAll() as $r) {
                    $prefill[] = ['id' => (int) $r['product_id'], 'opt' => (int) explode(',', (string) $r['variant_option_ids'])[0], 'qty' => (int) $r['qty']];
                }
            }
        }

        return $this->page('bundle/index', [
            'products'   => $products,
            'data'       => $data,
            'tiers'      => Catalog::bundleTiers(),
            'minItems'   => (int) setting('bundle_min_items', 3),
            'maxLines'   => (int) setting('bundle_max_lines', 20),
            'categories' => $this->catalog->categories(),
            'prefill'    => $prefill,
            'prefillName' => $prefillName,
            'meta_title' => setting('bundle_headline', 'Build your own package') . ' | ' . setting('store_name'),
            'meta_description' => 'Mix any products into your own package and save up to ' . (Catalog::bundleTiers() ? max(array_column(Catalog::bundleTiers(), 'percent')) : 0) . '%.',
        ]);
    }

    /** items[i][product_id|option|qty] → normalised lines */
    private function lines(): array
    {
        $out = [];
        foreach ((array) $this->request->getPost('items') as $it) {
            $qty = (int) ($it['qty'] ?? 0);
            $pid = (int) ($it['product_id'] ?? 0);
            if ($qty > 0 && $pid) {
                $out[] = ['product_id' => $pid, 'option_ids' => array_filter([(int) ($it['option'] ?? 0)]), 'qty' => min(9999, $qty)];
            }
        }
        return $out;
    }

    public function add()
    {
        [$ok, $msg] = $this->cart->addBundle((string) $this->request->getPost('name'), $this->lines());
        return $this->respond($ok, $msg, ['redirect' => site_url('cart')], $ok ? site_url('cart') : null);
    }

    public function save()
    {
        if (! Auth::id()) {
            return $this->respond(false, 'Sign in to save packages to your account.');
        }
        $lines = $this->lines();
        if (! $lines) {
            return $this->respond(false, 'Add some products to your package first.');
        }
        $name = mb_substr(trim((string) $this->request->getPost('name')) ?: 'My wellness bundle', 0, 120);
        $id = model(SavedListModel::class)->insert(['user_id' => Auth::id(), 'name' => $name, 'is_bundle' => 1], true);
        foreach ($lines as $l) {
            if ($p = $this->catalog->find($l['product_id'])) {
                $price = $this->catalog->priceFor($p, $l['option_ids']);
                model(SavedListItemModel::class)->insert(['list_id' => $id, 'product_id' => $l['product_id'], 'variant_option_ids' => implode(',', $price['option_ids']), 'qty' => $l['qty']]);
            }
        }
        return $this->respond(true, '“' . $name . '” saved to your account — reorder it any time from Saved lists.');
    }
}
