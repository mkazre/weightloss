<?php

namespace App\Libraries;

use App\Models\CartItemModel;
use App\Models\CouponModel;
use App\Models\ShippingZoneModel;

/**
 * Session cart (persisted to cart_items for signed-in customers).
 * The session stores only product id + option ids + qty (+ bundle id) — every price,
 * bulk/bundle discount, coupon, shipping and VAT figure is recomputed from the database.
 *
 * Discounts:
 *  - Bulk tiers: per product (custom) or store-wide; quantity counted per product across
 *    all its sizes (setting volume_tier_scope=product) or per size line (=line).
 *  - Bundles: customer-built packages; discount by number of different products.
 *    Bundle lines get the bundle discount instead of bulk tiers (unless stacking is on).
 */
class Cart
{
    public const MAX_QTY = 9999;

    private Catalog $catalog;

    public function __construct()
    {
        $this->catalog = new Catalog();
    }

    /** @return array<string, array{product_id:int, option_ids:int[], qty:int, bundle?:string}> */
    public function raw(): array
    {
        return session()->get('cart') ?? [];
    }

    public function bundles(): array
    {
        return session()->get('cart_bundles') ?? [];
    }

    private function store(array $items, ?array $bundles = null): void
    {
        if ($bundles === null) {
            $bundles = $this->bundles();
        }
        // drop bundle headers with no items left
        $used = array_unique(array_filter(array_map(static fn ($i) => $i['bundle'] ?? null, $items)));
        $bundles = array_intersect_key($bundles, array_flip($used));
        session()->set('cart', $items);
        session()->set('cart_bundles', $bundles);
        $this->persist($items, $bundles);
    }

    public static function key(int $productId, array $optionIds, ?string $bundle = null): string
    {
        sort($optionIds);
        return $productId . ':' . implode('-', $optionIds) . ($bundle ? '@' . $bundle : '');
    }

    /** Add a product. Returns [ok, message]. */
    public function add(int $productId, array $optionIds, int $qty = 1, ?string $bundle = null): array
    {
        $product = $this->catalog->find($productId);
        if (! $product) {
            return [false, 'That product is no longer available.'];
        }
        $price = $this->catalog->priceFor($product, $optionIds);
        if ($price['unit_price'] <= 0) {
            return [false, 'This option is not available for online ordering — please request a quote.'];
        }
        $items = $this->raw();
        $key   = self::key($productId, $price['option_ids'], $bundle);
        $wanted = Catalog::normaliseQty($product, max(1, $qty) + ($items[$key]['qty'] ?? 0));
        $wanted = min(self::MAX_QTY, $wanted);
        $note  = '';
        if ($wanted !== max(1, $qty) + ($items[$key]['qty'] ?? 0)) {
            $note = $this->qtyRuleText($product);
        }
        if ($price['stock'] !== null && $wanted > $price['stock'] && ! (int) setting('allow_backorders', 0)) {
            if ($price['stock'] <= 0) {
                return [false, $product['name'] . ($price['label'] ? ' (' . $price['label'] . ')' : '') . ' is out of stock.'];
            }
            $wanted = $price['stock'];
            $note   = 'Only ' . $price['stock'] . ' in stock — quantity adjusted.';
        }
        $items[$key] = array_filter(['product_id' => $productId, 'option_ids' => $price['option_ids'], 'qty' => $wanted, 'bundle' => $bundle], static fn ($v) => $v !== null);
        $this->store($items);
        return [true, $note ?: $product['name'] . ' added to your cart.'];
    }

    private function qtyRuleText(array $p): string
    {
        $bits = [];
        if ($p['min_order_qty'] > 1) {
            $bits[] = 'minimum ' . $p['min_order_qty'];
        }
        if ($p['qty_step'] > 1) {
            $bits[] = 'sold in multiples of ' . $p['qty_step'];
        }
        if ($p['max_order_qty']) {
            $bits[] = 'maximum ' . $p['max_order_qty'] . ' online';
        }
        return $p['name'] . ': quantity adjusted (' . implode(', ', $bits) . ').';
    }

    /** Add a whole customer-built bundle. $lines = [[product_id, option_ids[], qty], ...] */
    public function addBundle(string $name, array $lines): array
    {
        if (! (int) setting('bundle_enabled', 1)) {
            return [false, 'Bundles are not available right now.'];
        }
        $valid = [];
        foreach ($lines as $l) {
            $p = $this->catalog->find((int) $l['product_id']);
            if ($p && $p['bundle_eligible'] && (int) $l['qty'] > 0) {
                $valid[] = $l;
            }
        }
        $distinct = count(array_unique(array_map(static fn ($l) => (int) $l['product_id'], $valid)));
        $min = (int) setting('bundle_min_items', 3);
        if ($distinct < $min) {
            return [false, "A bundle needs at least {$min} different products."];
        }
        if (count($valid) > (int) setting('bundle_max_lines', 20)) {
            return [false, 'That bundle has too many lines — please split it in two.'];
        }
        $id = substr(bin2hex(random_bytes(4)), 0, 8);
        $bundles = $this->bundles();
        $bundles[$id] = ['name' => mb_substr(trim($name) ?: 'My wellness bundle', 0, 80), 'created' => time()];
        session()->set('cart_bundles', $bundles);
        $errors = [];
        foreach ($valid as $l) {
            [$ok, $msg] = $this->add((int) $l['product_id'], (array) $l['option_ids'], (int) $l['qty'], $id);
            if (! $ok) {
                $errors[] = $msg;
            }
        }
        return [true, '“' . $bundles[$id]['name'] . '” added to your cart.' . ($errors ? ' ' . implode(' ', $errors) : '')];
    }

    public function update(string $key, int $qty): void
    {
        $items = $this->raw();
        if (! isset($items[$key])) {
            return;
        }
        if ($qty <= 0) {
            unset($items[$key]);
        } else {
            $p = $this->catalog->find((int) $items[$key]['product_id']);
            $items[$key]['qty'] = min(self::MAX_QTY, $p ? Catalog::normaliseQty($p, $qty) : $qty);
        }
        $this->store($items);
    }

    public function remove(string $key): void
    {
        $items = $this->raw();
        unset($items[$key]);
        $this->store($items);
    }

    public function removeBundle(string $bundleId): void
    {
        $this->store(array_filter($this->raw(), static fn ($i) => ($i['bundle'] ?? null) !== $bundleId));
    }

    public function clear(): void
    {
        session()->remove(['cart', 'cart_coupon', 'cart_bundles']);
        $this->persist([], []);
    }

    public function count(): int
    {
        return (int) array_sum(array_column($this->raw(), 'qty'));
    }

    public function isEmpty(): bool
    {
        return ! $this->raw();
    }

    // ---- coupons / shipping selection ------------------------------------

    public function couponCode(): ?string
    {
        return session()->get('cart_coupon');
    }

    public function applyCoupon(string $code): array
    {
        $code   = strtoupper(trim($code));
        $coupon = model(CouponModel::class)->where('code', $code)->first();
        $sum    = $this->summary(false);
        $err    = $this->couponError($coupon, $sum['items_after_volume'], auth_user()['email'] ?? null);
        if ($err) {
            return [false, $err];
        }
        session()->set('cart_coupon', $code);
        return [true, 'Promo code ' . $code . ' applied.'];
    }

    public function removeCoupon(): void
    {
        session()->remove('cart_coupon');
    }

    public function couponError(?array $c, float $spend, ?string $email): ?string
    {
        if (! $c || ! $c['is_active']) {
            return 'That promo code is not valid.';
        }
        $now = now_dt();
        if ($c['starts_at'] && $c['starts_at'] > $now) {
            return 'That promo code is not active yet.';
        }
        if ($c['expires_at'] && $c['expires_at'] < $now) {
            return 'That promo code has expired.';
        }
        if ($c['max_uses'] !== null && (int) $c['max_uses'] > 0 && (int) $c['used_count'] >= (int) $c['max_uses']) {
            return 'That promo code has reached its usage limit.';
        }
        if ((float) $c['min_spend'] > 0 && $spend < (float) $c['min_spend']) {
            return 'Spend ' . money($c['min_spend']) . ' or more to use this code.';
        }
        if ($email && $c['per_customer_limit'] !== null && (int) $c['per_customer_limit'] > 0) {
            $used = db_connect()->table('orders')->where('coupon_code', $c['code'])->where('email', $email)
                ->whereNotIn('status', ['cancelled'])->countAllResults();
            if ($used >= (int) $c['per_customer_limit']) {
                return 'You have already used this promo code.';
            }
        }
        return null;
    }

    public function setShipping(?string $province, string $method = 'delivery'): void
    {
        session()->set('cart_province', $province && in_array($province, provinces(), true) ? $province : null);
        session()->set('cart_delivery', $method === 'collect' ? 'collect' : 'delivery');
    }

    public function province(): ?string
    {
        return session()->get('cart_province') ?: null;
    }

    public function deliveryMethod(): string
    {
        return session()->get('cart_delivery') === 'collect' && setting('collect_address') ? 'collect' : 'delivery';
    }

    /** Shipping quote for a province. */
    public static function shippingQuote(?string $province, float $itemsTotal, string $method = 'delivery', bool $freeShipCoupon = false): array
    {
        if ($method === 'collect') {
            return ['cost' => 0.0, 'label' => 'Collection', 'eta' => 'Ready in 1 business day', 'free' => true, 'known' => true, 'threshold' => null];
        }
        if (! $province) {
            return ['cost' => 0.0, 'label' => 'Delivery (select province)', 'eta' => null, 'free' => false, 'known' => false, 'threshold' => (float) setting('free_shipping_threshold', 2500)];
        }
        $zone = model(ShippingZoneModel::class)->where('province', $province)->where('is_active', 1)->first();
        if (! $zone) {
            return ['cost' => 0.0, 'label' => 'Delivery quoted separately', 'eta' => null, 'free' => false, 'known' => false, 'threshold' => null];
        }
        $threshold = $zone['free_threshold'] !== null ? (float) $zone['free_threshold'] : null;
        $free      = $freeShipCoupon || ($threshold !== null && $itemsTotal >= $threshold);
        return [
            'cost'      => $free ? 0.0 : (float) $zone['rate'],
            'label'     => 'Courier to ' . $province,
            'eta'       => $zone['eta_min_days'] . '–' . $zone['eta_max_days'] . ' business days',
            'free'      => $free,
            'known'     => true,
            'threshold' => $threshold,
        ];
    }

    /** Full recalculated cart. */
    public function summary(bool $withCoupon = true, ?string $province = null, ?string $method = null): array
    {
        $raw      = $this->raw();
        $products = $this->catalog->findMany(array_column($raw, 'product_id'), false);
        $byId     = array_column($products, null, 'id');
        $bundleMeta = $this->bundles();
        $scope    = setting('volume_tier_scope', 'product');
        $stack    = (bool) (int) setting('bundle_stack_volume', 0);
        $changed  = false;

        // Pass 1: drop vanished products; gather tier-basis quantities and bundle sizes
        $basis = [];      // product_id => qty across non-bundle lines (scope=product)
        $bundleProducts = []; // bundle id => [product ids]
        foreach ($raw as $key => $item) {
            if (! isset($byId[$item['product_id']])) {
                unset($raw[$key]);
                $changed = true;
                continue;
            }
            if (! empty($item['bundle'])) {
                $bundleProducts[$item['bundle']][(int) $item['product_id']] = true;
            } else {
                $basis[$item['product_id']] = ($basis[$item['product_id']] ?? 0) + (int) $item['qty'];
            }
        }
        if ($changed) {
            $this->store($raw);
        }
        $bundlePct = [];
        foreach ($bundleProducts as $bid => $pids) {
            $bundlePct[$bid] = Catalog::bundlePercent(count($pids));
        }

        $lines = [];
        $subtotal = $bulkDisc = $bundleDisc = 0.0;
        $issues = [];
        $bundles = [];
        foreach ($raw as $key => $item) {
            $p     = $byId[$item['product_id']];
            $price = $this->catalog->priceFor($p, $item['option_ids']);
            $qty   = (int) $item['qty'];
            $bid   = $item['bundle'] ?? null;
            $stockIssue = null;
            if ($price['stock'] !== null && $qty > $price['stock'] && ! (int) setting('allow_backorders', 0)) {
                $stockIssue = $price['stock'] <= 0 ? 'Out of stock' : 'Only ' . $price['stock'] . ' available';
                $issues[]   = $p['name'] . ': ' . $stockIssue;
            }

            $tierQty  = $scope === 'line' ? $qty : ($bid ? $qty : ($basis[$p['id']] ?? $qty));
            $bulkPct  = (! $bid || $stack) ? Catalog::tierPercentFor($p, $tierQty) : 0.0;
            $bPct     = $bid ? ($bundlePct[$bid] ?? 0.0) : 0.0;
            $pct      = min(90, $bulkPct + $bPct);
            $gross    = round($price['unit_price'] * $qty, 2);
            $disc     = round($gross * $pct / 100, 2);
            $bDisc    = $pct > 0 ? round($disc * $bPct / $pct, 2) : 0.0;
            $subtotal += $gross;
            $bundleDisc += $bDisc;
            $bulkDisc += $disc - $bDisc;
            $next = $bid ? null : Catalog::nextTier($p, $tierQty);

            $line = [
                'key'           => $key,
                'product'       => $p,
                'product_id'    => (int) $p['id'],
                'name'          => $p['name'],
                'slug'          => $p['slug'],
                'image'         => $p['image_path'],
                'variant_label' => $price['label'],
                'option_ids'    => $price['option_ids'],
                'sku'           => $price['sku'],
                'unit_price'    => $price['unit_price'],
                'regular_price' => $price['regular_price'],
                'qty'           => $qty,
                'qty_step'      => $p['qty_step'],
                'min_qty'       => $p['min_order_qty'],
                'tier_percent'  => $pct,
                'bulk_percent'  => $bulkPct,
                'bundle'        => $bid,
                'bundle_name'   => $bid ? ($bundleMeta[$bid]['name'] ?? 'Custom bundle') : null,
                'discount_type' => $pct > 0 ? trim(($bPct > 0 ? 'Bundle ' . (float) $bPct . '%' : '') . ($bulkPct > 0 ? ' Bulk ' . (float) $bulkPct . '%' : '')) : null,
                'line_gross'    => $gross,
                'line_discount' => $disc,
                'line_total'    => round($gross - $disc, 2),
                'litres'        => $price['litres'],
                'stock'         => $price['stock'],
                'stock_issue'   => $stockIssue,
                // "Add N more to save X%" nudge (bulk tiers, non-bundle lines)
                'next_tier'     => $next ? ['need' => $next['need'], 'percent' => $next['percent'], 'target_qty' => $qty + $next['need']] : null,
            ];
            $lines[] = $line;

            if ($bid) {
                $b = &$bundles[$bid];
                $b ??= ['id' => $bid, 'name' => $line['bundle_name'], 'percent' => $bPct, 'products' => count($bundleProducts[$bid]), 'units' => 0, 'gross' => 0.0, 'saving' => 0.0, 'total' => 0.0, 'lines' => []];
                $b['units'] += $qty;
                $b['gross'] += $gross;
                $b['saving'] += $disc;
                $b['total'] += $line['line_total'];
                $b['lines'][] = $line;
                unset($b);
            }
        }
        foreach ($bundles as &$b) {
            $next = null;
            foreach (Catalog::bundleTiers() as $t) {
                if ($b['products'] < $t['min_items']) {
                    $next = $t + ['need' => $t['min_items'] - $b['products']];
                    break;
                }
            }
            $b['next_tier'] = $next;
        }
        unset($b);

        $volume = round($bulkDisc + $bundleDisc, 2);
        $itemsAfterVolume = round($subtotal - $volume, 2);

        // Coupon
        $coupon = null;
        $couponDiscount = 0.0;
        $couponError = null;
        $freeShipCoupon = false;
        if ($withCoupon && ($code = $this->couponCode())) {
            $c = model(CouponModel::class)->where('code', $code)->first();
            $couponError = $this->couponError($c, $itemsAfterVolume, auth_user()['email'] ?? null);
            if ($couponError) {
                $this->removeCoupon();
            } else {
                $coupon = $c;
                if ($c['type'] === 'percent') {
                    $couponDiscount = round($itemsAfterVolume * min(100, (float) $c['value']) / 100, 2);
                } elseif ($c['type'] === 'fixed') {
                    $couponDiscount = min($itemsAfterVolume, (float) $c['value']);
                } elseif ($c['type'] === 'free_shipping') {
                    $freeShipCoupon = true;
                }
            }
        }
        $itemsTotal = round($itemsAfterVolume - $couponDiscount, 2);

        $province = $province ?? $this->province();
        $method   = $method ?? $this->deliveryMethod();
        $ship     = self::shippingQuote($province, $itemsTotal, $method, $freeShipCoupon);

        $rate      = (float) setting('vat_rate', 15);
        $inclusive = (bool) (int) setting('prices_include_vat', 1);
        $taxable   = $itemsTotal + $ship['cost'];
        if ($inclusive) {
            $vat   = round($taxable * $rate / (100 + $rate), 2);
            $total = round($taxable, 2);
        } else {
            $vat   = round($taxable * $rate / 100, 2);
            $total = round($taxable + $vat, 2);
        }

        $globalThreshold = $ship['threshold'] ?? (float) setting('free_shipping_threshold', 2500);
        $remaining       = $globalThreshold ? max(0, $globalThreshold - $itemsTotal) : null;

        return [
            'lines'               => $lines,
            'loose_lines'         => array_values(array_filter($lines, static fn ($l) => ! $l['bundle'])),
            'bundles'             => $bundles,
            'count'               => (int) array_sum(array_column($lines, 'qty')),
            'subtotal'            => round($subtotal, 2),
            'bulk_discount'       => round($bulkDisc, 2),
            'bundle_discount'     => round($bundleDisc, 2),
            'volume_discount'     => $volume,
            'items_after_volume'  => $itemsAfterVolume,
            'coupon'              => $coupon,
            'coupon_discount'     => $couponDiscount,
            'coupon_error'        => $couponError,
            'items_total'         => $itemsTotal,
            'shipping'            => $ship,
            'province'            => $province,
            'delivery_method'     => $method,
            'vat_rate'            => $rate,
            'prices_incl_vat'     => $inclusive,
            'vat'                 => $vat,
            'total'               => $total,
            'free_ship_threshold' => $globalThreshold,
            'free_ship_remaining' => $remaining,
            'free_ship_progress'  => $globalThreshold ? min(100, (int) round($itemsTotal / $globalThreshold * 100)) : 100,
            'stock_issues'        => $issues,
            'bulk_quote'          => (int) setting('bulk_quote_threshold', 0) > 0 && array_sum(array_column($lines, 'qty')) >= (int) setting('bulk_quote_threshold', 0),
            'total_litres'        => round(array_sum(array_map(static fn ($l) => ($l['litres'] ?? 0) * $l['qty'], $lines)), 2),
        ];
    }

    // ---- persistence for signed-in users ------------------------------------

    private function persist(array $items, array $bundles): void
    {
        $uid = Auth::id();
        if (! $uid) {
            return;
        }
        $m = model(CartItemModel::class);
        $m->where('user_id', $uid)->delete();
        foreach ($items as $i) {
            $bid = $i['bundle'] ?? null;
            $m->insert([
                'user_id' => $uid, 'session_id' => session_id(), 'product_id' => $i['product_id'],
                'variant_option_ids' => implode(',', $i['option_ids']), 'qty' => $i['qty'], 'unit_price' => 0,
                // bundle membership is kept in variant_label as "bundle:<id>:<name>"
                'variant_label' => $bid ? 'bundle:' . $bid . ':' . ($bundles[$bid]['name'] ?? '') : null,
            ]);
        }
    }

    public function mergeSavedCart(int $userId): void
    {
        $items = $this->raw();
        $bundles = $this->bundles();
        foreach (model(CartItemModel::class)->where('user_id', $userId)->findAll() as $row) {
            $opts = array_values(array_filter(array_map('intval', explode(',', (string) $row['variant_option_ids']))));
            $bid = null;
            if (str_starts_with((string) $row['variant_label'], 'bundle:')) {
                [, $bid, $bname] = array_pad(explode(':', $row['variant_label'], 3), 3, '');
                $bundles[$bid] ??= ['name' => $bname ?: 'My wellness bundle', 'created' => time()];
            }
            $key = self::key((int) $row['product_id'], $opts, $bid);
            $items[$key] = array_filter([
                'product_id' => (int) $row['product_id'], 'option_ids' => $opts,
                'qty' => max((int) $row['qty'], $items[$key]['qty'] ?? 0), 'bundle' => $bid,
            ], static fn ($v) => $v !== null);
        }
        $this->store($items, $bundles);
    }
}
