<?php

namespace App\Controllers\Admin;

use App\Libraries\Catalog;
use App\Libraries\Settings;

/** One place to control bulk-order pricing and the customer bundle builder. */
class BulkPricingController extends AdminController
{
    public function index()
    {
        $products = $this->catalog->hydrate($this->catalog->query(false)->orderBy('p.name')->get()->getResultArray());
        $db = db_connect();
        return $this->render('bulk_pricing', [
            'title'    => 'Bulk & bundles',
            'products' => $products,
            'global'   => Catalog::volumeTiers(),
            'bundleTiers' => Catalog::bundleTiers(),
            'stats'    => [
                'bulk_disc'   => (float) $db->table('order_items oi')->selectSum('oi.line_discount')->join('orders o', 'o.id = oi.order_id')->where('oi.bundle_name IS NULL')->whereNotIn('o.status', ['cancelled', 'refunded'])->get()->getRow()->line_discount,
                'bundle_orders' => $db->table('order_items oi')->select('COUNT(DISTINCT oi.order_id) AS n', false)->where('oi.bundle_name IS NOT NULL')->get()->getRow()->n,
                'bundle_rev'  => (float) $db->table('order_items')->selectSum('line_total')->where('bundle_name IS NOT NULL')->get()->getRow()->line_total,
                'saved_bundles' => $db->table('saved_lists')->where('is_bundle', 1)->countAllResults(),
            ],
        ]);
    }

    /** "6:5, 12:8" → tiers */
    private static function parseCompact(string $s): array
    {
        $rows = [];
        foreach (preg_split('/[,;\s]+/', trim($s)) as $pair) {
            if (preg_match('/^(\d+)\s*[:=]\s*([\d.]+)%?$/', $pair, $m)) {
                $rows[] = ['min_qty' => $m[1], 'percent' => $m[2]];
            }
        }
        return ProductsController::parseTiers($rows);
    }

    public function saveSettings()
    {
        $in = $this->request->getPost();
        $global = ProductsController::parseTiers((array) ($in['global_tiers'] ?? []));
        Settings::set('volume_pricing_enabled', empty($in['volume_pricing_enabled']) ? '0' : '1');
        Settings::set('volume_tiers', json_encode($global));
        Settings::set('volume_tier_scope', ($in['volume_tier_scope'] ?? 'product') === 'line' ? 'line' : 'product');
        Settings::set('bulk_quote_threshold', (string) max(0, (int) ($in['bulk_quote_threshold'] ?? 0)));

        $bt = [];
        foreach ((array) ($in['bundle_tiers'] ?? []) as $r) {
            $n = (int) ($r['min_items'] ?? 0);
            $pc = round((float) ($r['percent'] ?? 0), 2);
            if ($n >= 2 && $pc > 0 && $pc <= 50) {
                $bt[$n] = $pc;
            }
        }
        ksort($bt);
        Settings::set('bundle_tiers', json_encode(array_map(static fn ($n, $pc) => ['min_items' => $n, 'percent' => $pc], array_keys($bt), $bt)));
        Settings::set('bundle_enabled', empty($in['bundle_enabled']) ? '0' : '1');
        Settings::set('bundle_min_items', (string) max(2, (int) ($in['bundle_min_items'] ?? 3)));
        Settings::set('bundle_max_lines', (string) max(3, min(60, (int) ($in['bundle_max_lines'] ?? 20))));
        Settings::set('bundle_stack_volume', empty($in['bundle_stack_volume']) ? '0' : '1');
        Settings::set('bundle_headline', mb_substr(trim((string) ($in['bundle_headline'] ?? '')) ?: 'Build your own wellness bundle', 0, 120));
        log_activity('settings.bulk_bundles', 'settings');
        return redirect()->to('admin/bulk-pricing')->with('success', 'Bulk pricing and bundle settings saved.');
    }

    /** Per-product grid: p[id][tier_mode|tiers|min|step|max|bundle] */
    public function saveProducts()
    {
        $db = db_connect();
        $db->transStart();
        $n = 0;
        foreach ((array) $this->request->getPost('p') as $id => $r) {
            $id = (int) $id;
            $mode = in_array($r['tier_mode'] ?? 'global', ['global', 'custom', 'none'], true) ? $r['tier_mode'] : 'global';
            $tiers = self::parseCompact((string) ($r['tiers'] ?? ''));
            if ($mode === 'custom' && ! $tiers) {
                $mode = 'global';
            }
            $min = max(1, (int) ($r['min'] ?? 1));
            $max = ($r['max'] ?? '') === '' ? null : max($min, (int) $r['max']);
            $db->table('products')->where('id', $id)->update([
                'tier_mode' => $mode, 'min_order_qty' => $min, 'qty_step' => max(1, (int) ($r['step'] ?? 1)),
                'max_order_qty' => $max, 'bundle_eligible' => empty($r['bundle']) ? 0 : 1,
            ]);
            ProductsController::saveTiers($id, $tiers);
            $n++;
        }
        $db->transComplete();
        log_activity('products.bulk_pricing', 'product', null, $n . ' products');
        return redirect()->to('admin/bulk-pricing#products')->with('success', 'Bulk rules saved for ' . $n . ' products.');
    }
}
