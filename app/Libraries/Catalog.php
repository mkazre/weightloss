<?php

namespace App\Libraries;

/**
 * Catalogue read-model: loads products with categories, variants, ratings and
 * computed pricing. All price decisions on the server go through priceFor().
 */
class Catalog
{
    /** Price-affecting variant types, in priority order. */
    public const PRICED_TYPES = ['size', 'pack'];

    private $db;

    public function __construct()
    {
        $this->db = db_connect();
    }

    /** Base product query joined with category, active only by default. */
    public function query(bool $activeOnly = true)
    {
        $b = $this->db->table('products p')
            ->select('p.*, c.name AS category_name, c.slug AS category_slug')
            ->join('categories c', 'c.id = p.category_id', 'left');
        if ($activeOnly) {
            $b->where('p.is_active', 1);
        }
        return $b;
    }

    public function find(int $id, bool $activeOnly = true): ?array
    {
        $row = $this->query($activeOnly)->where('p.id', $id)->get()->getRowArray();
        return $row ? $this->hydrate([$row])[0] : null;
    }

    public function findBySlug(string $slug): ?array
    {
        $row = $this->query()->where('p.slug', $slug)->get()->getRowArray();
        return $row ? $this->hydrate([$row])[0] : null;
    }

    /** @param int[] $ids */
    public function findMany(array $ids, bool $keepOrder = true): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (! $ids) {
            return [];
        }
        $rows = $this->hydrate($this->query()->whereIn('p.id', $ids)->get()->getResultArray());
        if (! $keepOrder) {
            return $rows;
        }
        $byId = array_column($rows, null, 'id');
        return array_values(array_filter(array_map(static fn ($id) => $byId[$id] ?? null, $ids)));
    }

    /**
     * Filtered, sorted, paginated listing.
     * @return array{items: array, total: int, page: int, pages: int, per_page: int}
     */
    public function search(array $f, int $page = 1, int $perPage = 12): array
    {
        $b = $this->query();
        if (! empty($f['q'])) {
            $q = trim($f['q']);
            $b->groupStart()->like('p.name', $q)->orLike('p.short_description', $q)->orLike('p.sku', $q)->orLike('c.name', $q)->groupEnd();
        }
        if (! empty($f['category_id'])) {
            $b->where('p.category_id', (int) $f['category_id']);
        }
        if (! empty($f['badge'])) {
            $b->where('p.badge', $f['badge']);
        }
        $rows = $this->hydrate($b->get()->getResultArray());

        // Price & stock filters operate on computed min price, so apply after hydration.
        if (isset($f['min']) && $f['min'] !== '') {
            $rows = array_filter($rows, static fn ($p) => $p['max_price'] >= (float) $f['min']);
        }
        if (isset($f['max']) && $f['max'] !== '') {
            $rows = array_filter($rows, static fn ($p) => $p['min_price'] <= (float) $f['max']);
        }
        if (! empty($f['in_stock'])) {
            $rows = array_filter($rows, static fn ($p) => $p['in_stock']);
        }
        $rows = array_values($rows);

        $sort = $f['sort'] ?? 'popular';
        usort($rows, static function ($a, $b) use ($sort) {
            switch ($sort) {
                case 'price_asc': return $a['min_price'] <=> $b['min_price'];
                case 'price_desc': return $b['min_price'] <=> $a['min_price'];
                case 'name': return strcasecmp($a['name'], $b['name']);
                case 'newest': return strcmp($b['created_at'] ?? '', $a['created_at'] ?? '');
                case 'rating': return $b['rating_avg'] <=> $a['rating_avg'];
                default: // popular: featured/bestseller first, then sales, then views
                    return [(int) ($b['badge'] === 'Bestseller'), $b['units_sold'], $b['views']]
                        <=> [(int) ($a['badge'] === 'Bestseller'), $a['units_sold'], $a['views']];
            }
        });

        $total = count($rows);
        $pages = max(1, (int) ceil($total / $perPage));
        $page  = max(1, min($page, $pages));
        return [
            'items'    => array_slice($rows, ($page - 1) * $perPage, $perPage),
            'total'    => $total,
            'page'     => $page,
            'pages'    => $pages,
            'per_page' => $perPage,
        ];
    }

    public function featured(int $limit = 6): array
    {
        $rows = $this->query()->groupStart()->where('p.is_featured', 1)->orWhere('p.badge IS NOT NULL')->groupEnd()
            ->orderBy('p.is_featured', 'DESC')->limit($limit)->get()->getResultArray();
        if (count($rows) < $limit) {
            $have = array_column($rows, 'id') ?: [0];
            $more = $this->query()->whereNotIn('p.id', $have)->orderBy('p.views', 'DESC')->limit($limit - count($rows))->get()->getResultArray();
            $rows = array_merge($rows, $more);
        }
        return $this->hydrate($rows);
    }

    public function related(array $product, int $limit = 4): array
    {
        $rows = $this->query()->where('p.category_id', $product['category_id'])->where('p.id !=', $product['id'])
            ->limit($limit)->get()->getResultArray();
        if (count($rows) < $limit) {
            $have   = array_merge([$product['id']], array_column($rows, 'id'));
            $rows   = array_merge($rows, $this->query()->whereNotIn('p.id', $have)->orderBy('p.views', 'DESC')->limit($limit - count($rows))->get()->getResultArray());
        }
        return $this->hydrate($rows);
    }

    public function categories(bool $withCounts = true): array
    {
        $b = $this->db->table('categories c')->select('c.*')->where('c.is_active', 1)->orderBy('c.sort_order')->orderBy('c.name');
        if ($withCounts) {
            $b->select('(SELECT COUNT(*) FROM ' . $this->db->prefixTable('products') . ' p WHERE p.category_id = c.id AND p.is_active = 1) AS product_count', false);
        }
        return $b->get()->getResultArray();
    }

    /** Attach variants, pricing, stock, ratings and sales figures to product rows. */
    public function hydrate(array $products): array
    {
        if (! $products) {
            return [];
        }
        $ids = array_map('intval', array_column($products, 'id'));

        $types = $this->db->table('product_variant_types')->whereIn('product_id', $ids)->orderBy('sort_order')->orderBy('id')->get()->getResultArray();
        $opts  = [];
        if ($types) {
            foreach ($this->db->table('product_variant_options')->whereIn('variant_type_id', array_column($types, 'id'))
                ->orderBy('sort_order')->orderBy('id')->get()->getResultArray() as $o) {
                $opts[$o['variant_type_id']][] = $o;
            }
        }
        $variantsByProduct = [];
        foreach ($types as $t) {
            $variantsByProduct[$t['product_id']][] = ['id' => (int) $t['id'], 'type' => $t['type'], 'options' => $opts[$t['id']] ?? []];
        }

        $ratings = [];
        foreach ($this->db->table('reviews')->select('product_id, AVG(rating) AS avg_r, COUNT(*) AS cnt')->where('status', 'approved')
            ->whereIn('product_id', $ids)->groupBy('product_id')->get()->getResultArray() as $r) {
            $ratings[$r['product_id']] = $r;
        }
        $customTiers = [];
        foreach ($this->db->table('product_price_tiers')->whereIn('product_id', $ids)->orderBy('min_qty')->get()->getResultArray() as $t) {
            $customTiers[$t['product_id']][] = ['min_qty' => (int) $t['min_qty'], 'percent' => (float) $t['percent']];
        }
        $sold = [];
        foreach ($this->db->table('order_items oi')->select('oi.product_id, SUM(oi.qty) AS units')
            ->join('orders o', 'o.id = oi.order_id')->whereNotIn('o.status', ['cancelled', 'refunded'])
            ->whereIn('oi.product_id', $ids)->groupBy('oi.product_id')->get()->getResultArray() as $s) {
            $sold[$s['product_id']] = (int) $s['units'];
        }

        foreach ($products as &$p) {
            $p['variants']    = $variantsByProduct[$p['id']] ?? [];
            $p['gallery_arr'] = json_decode($p['gallery'] ?? '', true) ?: [];
            $priced           = $this->pricedType($p);
            $prices           = [];
            $inStock          = false;
            $stockTotal       = 0;
            $tracked          = false;
            if ($priced) {
                foreach ($priced['options'] as $o) {
                    if ($o['price'] === null) {
                        continue;
                    }
                    $prices[] = (float) ($o['sale_price'] ?? $o['price']);
                    if ($o['stock_qty'] === null || (int) $o['stock_qty'] > 0) {
                        $inStock = true;
                    }
                    if ($o['stock_qty'] !== null) {
                        $tracked = true;
                        $stockTotal += max(0, (int) $o['stock_qty']);
                    }
                }
            } else {
                $prices[] = (float) ($p['sale_price'] ?? $p['base_price'] ?? 0);
                $inStock  = $p['stock_qty'] === null || (int) $p['stock_qty'] > 0;
                $tracked  = $p['stock_qty'] !== null;
                $stockTotal = (int) $p['stock_qty'];
            }
            $p['min_price']    = $prices ? min($prices) : 0.0;
            $p['max_price']    = $prices ? max($prices) : 0.0;
            $p['option_count'] = count($prices);
            $p['has_variants'] = count($prices) > 1 || $this->hasNonPricedChoices($p);
            $p['in_stock']     = $inStock;
            $p['stock_total']  = $tracked ? $stockTotal : null;
            $p['on_sale']      = $this->isOnSale($p, $priced);
            $p['rating_avg']   = isset($ratings[$p['id']]) ? round((float) $ratings[$p['id']]['avg_r'], 1) : 0.0;
            $p['rating_count'] = isset($ratings[$p['id']]) ? (int) $ratings[$p['id']]['cnt'] : 0;
            $p['units_sold']   = $sold[$p['id']] ?? 0;
            $p['from_label']   = (count($prices) > 1 && $p['min_price'] != $p['max_price']) ? 'From ' . money($p['min_price']) : money($p['min_price']);
            $p['url']          = site_url('product/' . $p['slug']);
            $p['custom_tiers'] = $customTiers[$p['id']] ?? [];
            $p['tiers']        = self::tiersFor($p); // effective tiers, ascending
            $p['max_tier_pct'] = $p['tiers'] ? max(array_column($p['tiers'], 'percent')) : 0.0;
            $p['min_order_qty'] = max(1, (int) ($p['min_order_qty'] ?? 1));
            $p['qty_step']     = max(1, (int) ($p['qty_step'] ?? 1));
            $p['max_order_qty'] = isset($p['max_order_qty']) && $p['max_order_qty'] !== null ? (int) $p['max_order_qty'] : null;
            $p['views']        = (int) $p['views'];
        }
        return $products;
    }

    public function pricedType(array $p): ?array
    {
        foreach (self::PRICED_TYPES as $type) {
            foreach ($p['variants'] as $v) {
                if ($v['type'] === $type && $v['options']) {
                    return $v;
                }
            }
        }
        return null;
    }

    private function hasNonPricedChoices(array $p): bool
    {
        foreach ($p['variants'] as $v) {
            if (! in_array($v['type'], self::PRICED_TYPES, true) && count($v['options']) > 1) {
                return true;
            }
        }
        return false;
    }

    private function isOnSale(array $p, ?array $priced): bool
    {
        if ($priced) {
            foreach ($priced['options'] as $o) {
                if ($o['sale_price'] !== null && (float) $o['sale_price'] < (float) $o['price']) {
                    return true;
                }
            }
            return false;
        }
        return $p['sale_price'] !== null && (float) $p['sale_price'] < (float) $p['base_price'];
    }

    /**
     * Authoritative price resolution for a product + chosen option ids.
     * Unknown/foreign option ids are ignored; missing choices default to the first option.
     *
     * @return array{option_ids: int[], label: string, unit_price: float, regular_price: float, sku: ?string,
     *               stock: ?int, litres: ?float, priced_option_id: ?int}
     */
    public function priceFor(array $product, array $optionIds): array
    {
        $optionIds = array_map('intval', $optionIds);
        $chosen    = [];
        $labels    = [];
        $priced    = $this->pricedType($product);
        $pricedOpt = null;

        foreach ($product['variants'] as $v) {
            if (! $v['options']) {
                continue;
            }
            $pick = null;
            foreach ($v['options'] as $o) {
                if (in_array((int) $o['id'], $optionIds, true)) {
                    $pick = $o;
                    break;
                }
            }
            if (! $pick) {
                // default: first purchasable option
                foreach ($v['options'] as $o) {
                    if ($priced && $v['id'] === $priced['id'] && $o['price'] === null) {
                        continue;
                    }
                    $pick = $o;
                    break;
                }
            }
            if (! $pick) {
                continue;
            }
            $chosen[] = (int) $pick['id'];
            $labels[] = $pick['label'];
            if ($priced && $v['id'] === $priced['id']) {
                $pricedOpt = $pick;
            }
        }

        if ($pricedOpt) {
            $regular = (float) $pricedOpt['price'];
            $unit    = $pricedOpt['sale_price'] !== null ? (float) $pricedOpt['sale_price'] : $regular;
            $sku     = $pricedOpt['sku'] ?: $product['sku'];
            $stock   = $pricedOpt['stock_qty'] === null ? null : (int) $pricedOpt['stock_qty'];
            $litres  = $pricedOpt['litres'] !== null ? (float) $pricedOpt['litres'] : self::litresFromLabel($pricedOpt['label']);
        } else {
            $regular = (float) ($product['base_price'] ?? 0);
            $unit    = $product['sale_price'] !== null ? (float) $product['sale_price'] : $regular;
            $sku     = $product['sku'];
            $stock   = $product['stock_qty'] === null ? null : (int) $product['stock_qty'];
            $litres  = null;
        }

        sort($chosen);
        return [
            'option_ids'       => $chosen,
            'label'            => implode(' · ', $labels),
            'unit_price'       => round($unit, 2),
            'regular_price'    => round($regular, 2),
            'sku'              => $sku,
            'stock'            => $stock,
            'litres'           => $litres,
            'priced_option_id' => $pricedOpt ? (int) $pricedOpt['id'] : null,
        ];
    }

    /** "400ml" → 0.4, "5L" → 5.0, "25 L" → 25.0 */
    public static function litresFromLabel(string $label): ?float
    {
        if (preg_match('/([\d.,]+)\s*(ml|l|lt|litre|liter)s?\b/i', $label, $m)) {
            $n = (float) str_replace(',', '.', $m[1]);
            return strtolower($m[2]) === 'ml' ? $n / 1000 : $n;
        }
        return null;
    }

    /** Store-wide default volume tiers, ascending by quantity. */
    public static function volumeTiers(): array
    {
        $tiers = array_map(static fn ($t) => ['min_qty' => (int) $t['min_qty'], 'percent' => (float) $t['percent']], Settings::json('volume_tiers', []));
        usort($tiers, static fn ($a, $b) => $a['min_qty'] <=> $b['min_qty']);
        return $tiers;
    }

    /** Effective tiers for a product: its own (custom), the store defaults (global) or none. */
    public static function tiersFor(array $product): array
    {
        if (! (int) Settings::get('volume_pricing_enabled', 1)) {
            return [];
        }
        return match ($product['tier_mode'] ?? 'global') {
            'none'   => [],
            'custom' => $product['custom_tiers'] ?? [],
            default  => self::volumeTiers(),
        };
    }

    /** Discount % a product earns at a given quantity. */
    public static function tierPercentFor(array $product, int $qty): float
    {
        $pct = 0.0;
        foreach ($product['tiers'] ?? self::tiersFor($product) as $t) {
            if ($qty >= $t['min_qty']) {
                $pct = $t['percent'];
            }
        }
        return $pct;
    }

    /** The next tier above $qty, if any: ['min_qty', 'percent', 'need']. */
    public static function nextTier(array $product, int $qty): ?array
    {
        foreach ($product['tiers'] ?? [] as $t) {
            if ($qty < $t['min_qty']) {
                return $t + ['need' => $t['min_qty'] - $qty];
            }
        }
        return null;
    }

    /** Snap a requested quantity to the product's min / step / max rules. */
    public static function normaliseQty(array $product, int $qty): int
    {
        $step = max(1, (int) ($product['qty_step'] ?? 1));
        $min  = max(1, (int) ($product['min_order_qty'] ?? 1));
        $qty  = max($min, $qty);
        if ($step > 1 && $qty % $step) {
            $qty = (int) (ceil($qty / $step) * $step);
        }
        if (! empty($product['max_order_qty'])) {
            $max = (int) $product['max_order_qty'];
            $qty = min($qty, $step > 1 ? (int) (floor($max / $step) * $step) : $max);
        }
        return max(1, $qty);
    }

    /** Bundle discount tiers (by number of different products in the bundle), ascending. */
    public static function bundleTiers(): array
    {
        $tiers = array_map(static fn ($t) => ['min_items' => (int) $t['min_items'], 'percent' => (float) $t['percent']], Settings::json('bundle_tiers', []));
        usort($tiers, static fn ($a, $b) => $a['min_items'] <=> $b['min_items']);
        return $tiers;
    }

    public static function bundlePercent(int $distinctProducts): float
    {
        $pct = 0.0;
        if ($distinctProducts < (int) Settings::get('bundle_min_items', 3)) {
            return 0.0;
        }
        foreach (self::bundleTiers() as $t) {
            if ($distinctProducts >= $t['min_items']) {
                $pct = $t['percent'];
            }
        }
        return $pct;
    }

    public function incrementViews(int $id): void
    {
        $this->db->table('products')->where('id', $id)->set('views', 'views + 1', false)->update();
    }

    /** Products for the instant-search dropdown. */
    public function suggest(string $q, int $limit = 6): array
    {
        $rows = $this->query()->groupStart()->like('p.name', $q)->orLike('p.sku', $q)->orLike('c.name', $q)->groupEnd()
            ->limit($limit)->get()->getResultArray();
        return array_map(static fn ($p) => [
            'name'     => $p['name'],
            'url'      => $p['url'],
            'category' => $p['category_name'],
            'price'    => $p['from_label'],
            'image'    => media_url($p['image_path']),
        ], $this->hydrate($rows));
    }
}
