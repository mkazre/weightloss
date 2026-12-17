<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php
$images = array_values(array_filter(array_merge([$p['image_path']], $p['gallery_arr'])));
$zones  = model('ShippingZoneModel')->where('is_active', 1)->orderBy('province')->findAll();
$typeLabels = ['size' => 'Size', 'pack' => 'Pack', 'fragrance' => 'Fragrance'];
$inStock = $price['stock'] === null || $price['stock'] > 0;
$user = auth_user();
$priced = (new \App\Libraries\Catalog())->pricedType($p);
$sizes = array_map(static fn ($o) => $o['label'], array_filter($priced['options'] ?? [], static fn ($o) => $o['price'] !== null));
?>
<div class="container" style="padding-top:28px;padding-bottom:72px">
  <?= view('partials/crumbs', ['items' => ['Shop' => site_url('shop'), $p['category_name'] => site_url('shop/category/' . $p['category_slug']), $p['name'] => null]]) ?>

  <div class="pdp mt-2">
    <div class="gallery">
      <div class="gallery-main" title="Click to zoom">
        <?= product_img($images[0] ?? null, $p['name'], '', 'eager') ?>
        <div class="pcard-badges">
          <?php if ($p['badge']): ?><span class="badge badge-brand"><?= esc($p['badge']) ?></span><?php endif ?>
          <?php if ($p['on_sale']): ?><span class="badge badge-sale">Sale</span><?php endif ?>
        </div>
      </div>
      <?php if (count($images) > 1): ?>
        <div class="gallery-thumbs">
          <?php foreach ($images as $i => $img): ?>
            <button type="button" class="<?= $i === 0 ? 'is-active' : '' ?>" data-src="<?= esc(media_url($img), 'attr') ?>" aria-label="Image <?= $i + 1 ?>"><?= product_img($img, '') ?></button>
          <?php endforeach ?>
        </div>
      <?php endif ?>
    </div>

    <div class="pdp-info">
      <a href="<?= site_url('shop/category/' . $p['category_slug']) ?>" class="pcard-cat"><?= esc($p['category_name']) ?></a>
      <h1><?= esc($p['name']) ?></h1>
      <div class="pdp-meta">
        <?php if ($p['rating_count']): ?>
          <a href="#reviews" class="flex" style="gap:6px" onclick="document.querySelector('[data-tab=reviews]').click()"><?= stars($p['rating_avg']) ?> <?= number_format($p['rating_avg'], 1) ?> · <?= $p['rating_count'] ?> review<?= $p['rating_count'] > 1 ? 's' : '' ?></a>
        <?php endif ?>
        <span>SKU: <strong id="pdp-sku" style="color:var(--ink)"><?= esc($price['sku'] ?: '—') ?></strong></span>
        <span id="pdp-stock" class="<?= $inStock ? ($price['stock'] !== null && $price['stock'] <= 10 ? 'stock-low' : 'pill') : 'stock-out' ?>"><?= ! $inStock ? 'Out of stock' : ($price['stock'] !== null && $price['stock'] <= 10 ? 'Only ' . $price['stock'] . ' left' : 'In stock') ?></span>
        <?php if ($p['units_sold'] >= 10): ?><span class="pill"><?= icon('zap', 12) ?> <?= $p['units_sold'] ?>+ sold</span><?php endif ?>
      </div>
      <p class="lead" style="font-size:15.5px"><?= esc($p['short_description']) ?></p>

      <form id="pdp-form" action="<?= site_url('cart/add') ?>" method="post" data-ajax="cart"
            data-product="<?= $p['id'] ?>" data-litres="<?= (float) $price['litres'] ?>" data-unit="<?= $price['unit_price'] ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="product_id" value="<?= $p['id'] ?>">

        <div class="pdp-price">
          <span class="price" id="pdp-price"><?= money($price['unit_price']) ?></span>
          <span class="price-was" id="pdp-was" <?= $price['regular_price'] > $price['unit_price'] ? '' : 'hidden' ?>><?= $price['regular_price'] > $price['unit_price'] ? money($price['regular_price']) : '' ?></span>
          <span class="per-l" id="pdp-per-l"><?= $price['litres'] ? money($price['unit_price'] / $price['litres']) . ' / litre' : '' ?></span>
        </div>
        <div class="pdp-sub"><?= setting('prices_include_vat', 1) ? 'Incl. ' . (float) setting('vat_rate', 15) . '% VAT' : 'Excl. VAT' ?><span<?= $p['option_count'] > 1 ? '' : ' hidden' ?>> · Selected: <strong id="pdp-label"><?= esc($price['label'] ?: 'Standard') ?></strong></span></div>

        <?php foreach ($p['variants'] as $v): if (! $v['options']) continue; ?>
          <div class="opt-group" role="radiogroup" aria-label="<?= esc($typeLabels[$v['type']] ?? ucfirst($v['type']), 'attr') ?>">
            <span class="label"><?= esc($typeLabels[$v['type']] ?? ucfirst($v['type'])) ?></span>
            <div class="opts">
              <?php foreach ($v['options'] as $o):
                  if (in_array($v['type'], \App\Libraries\Catalog::PRICED_TYPES, true) && $o['price'] === null) continue;
                  $checked = in_array((int) $o['id'], $price['option_ids'], true);
                  $oos = $o['stock_qty'] !== null && (int) $o['stock_qty'] <= 0; ?>
                <label class="opt <?= $oos ? 'is-oos' : '' ?>">
                  <input type="radio" name="options[]" value="<?= $o['id'] ?>" <?= $checked ? 'checked' : '' ?> data-type="<?= $v['type'] ?>">
                  <span><?= esc($o['label']) ?><?php if ($o['price'] !== null && $p['option_count'] > 1): ?><small><?= money($o['sale_price'] ?? $o['price']) ?></small><?php endif ?></span>
                </label>
              <?php endforeach ?>
            </div>
          </div>
        <?php endforeach ?>

        <?php if ($tiers): ?>
          <div class="tier-box">
            <div class="flex between flex-wrap" style="gap:6px">
              <h4 class="mb-0"><?= icon('percent', 16) ?> Bulk pricing — applied automatically</h4>
              <?php if (setting('volume_tier_scope', 'product') === 'product' && $p['option_count'] > 1): ?><span class="xs muted">Mix sizes — all <?= esc($p['name']) ?> sizes count together</span><?php endif ?>
            </div>
            <table class="bulk-table" id="tier-table">
              <thead><tr><th>Quantity</th><th>Discount</th><th class="text-right">Price each</th></tr></thead>
              <tbody>
                <tr data-min="1" data-pct="0" class="is-active"><td>1–<?= (int) $tiers[0]['min_qty'] - 1 ?></td><td>—</td><td class="text-right" data-unit><?= money($price['unit_price']) ?></td></tr>
                <?php foreach ($tiers as $i => $t): $nextMin = $tiers[$i + 1]['min_qty'] ?? null; ?>
                  <tr data-min="<?= (int) $t['min_qty'] ?>" data-pct="<?= (float) $t['percent'] ?>"><td><?= (int) $t['min_qty'] ?><?= $nextMin ? '–' . ($nextMin - 1) : '+' ?></td><td><span class="badge badge-green"><?= (float) $t['percent'] ?>% off</span></td><td class="text-right" data-unit><?= money($price['unit_price'] * (1 - $t['percent'] / 100)) ?></td></tr>
                <?php endforeach ?>
              </tbody>
            </table>
            <div class="tier-next" id="tier-next"><?= icon('zap', 14) ?> <span>Buy <strong><?= (int) $tiers[0]['min_qty'] ?></strong> to save <strong><?= (float) $tiers[0]['percent'] ?>%</strong></span></div>
            <div class="small muted mt-1" id="pdp-line">Line total <?= money($price['unit_price']) ?></div>
          </div>
        <?php endif ?>

        <div class="buy-row">
          <div class="qty" aria-label="Quantity">
            <button type="button" data-qty="down" aria-label="Decrease quantity"><?= icon('minus', 16) ?></button>
            <input type="number" name="qty" value="<?= (int) $p['min_order_qty'] ?>" min="<?= (int) $p['min_order_qty'] ?>" step="<?= (int) $p['qty_step'] ?>" max="<?= (int) ($p['max_order_qty'] ?: 9999) ?>" aria-label="Quantity">
            <button type="button" data-qty="up" aria-label="Increase quantity"><?= icon('plus', 16) ?></button>
          </div>
          <button type="submit" class="btn btn-primary btn-lg" id="pdp-add" <?= $inStock ? '' : 'disabled' ?>><?= icon('cart', 18) ?> Add to cart</button>
          <button type="submit" name="buy_now" value="1" class="btn btn-accent btn-lg" data-buy <?= $inStock ? '' : 'disabled' ?>>Buy now</button>
        </div>
      </form>
      <?php if ($p['min_order_qty'] > 1 || $p['qty_step'] > 1 || $p['max_order_qty']): ?>
        <p class="small muted mb-2"><?= icon('info', 14) ?>
          <?= $p['min_order_qty'] > 1 ? 'Minimum order ' . $p['min_order_qty'] . '. ' : '' ?><?= $p['qty_step'] > 1 ? 'Sold in multiples of ' . $p['qty_step'] . '. ' : '' ?><?= $p['max_order_qty'] ? 'Need more than ' . $p['max_order_qty'] . '? <a href="' . site_url('quote') . '">Request a bulk quote</a>.' : '' ?></p>
      <?php endif ?>
      <div class="alert alert-info" id="bulk-quote" hidden><?= icon('clipboard', 18) ?><div><strong>Ordering in serious volume?</strong> For <?= (int) setting('bulk_quote_threshold', 100) ?>+ units we can often beat online pricing. <a href="<?= site_url('quote') ?>">Request a bulk quote</a> — or add to cart as normal.</div></div>

      <div id="oos-box" class="alert alert-warn" <?= $inStock ? 'hidden' : '' ?>>
        <?= icon('bell', 18) ?>
        <form action="<?= site_url('stock-alert') ?>" method="post" data-ajax="reset" style="flex:1">
          <?= csrf_field() ?>
          <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
          <input type="hidden" name="option_id" id="oos-option" value="<?= (int) $price['priced_option_id'] ?>">
          <strong>This option is out of stock.</strong> Get an email the moment it's back.
          <div class="input-group mt-1"><input class="input input-sm" type="email" name="email" value="<?= esc($user['email'] ?? '', 'attr') ?>" placeholder="you@example.co.za" required><button class="btn btn-primary btn-sm" type="submit">Notify me</button></div>
        </form>
      </div>

      <div class="pdp-actions">
        <form action="<?= site_url('wishlist/toggle') ?>" method="post" data-ajax="wish">
          <?= csrf_field() ?><input type="hidden" name="product_id" value="<?= $p['id'] ?>">
          <button type="submit" class="<?= $inWishlist ? 'is-on' : '' ?>" data-wish-id="<?= $p['id'] ?>"><?= icon('heart', 16) ?> Wishlist</button>
        </form>
        <form action="<?= site_url('compare/toggle') ?>" method="post" data-ajax="compare">
          <?= csrf_field() ?><input type="hidden" name="product_id" value="<?= $p['id'] ?>">
          <button type="submit" class="<?= $inCompare ? 'is-on' : '' ?>" data-compare-id="<?= $p['id'] ?>"><?= icon('compare', 16) ?> Compare</button>
        </form>
        <?php if ($p['sds_file_path']): ?><a href="<?= site_url('leaflet/' . $p['id']) ?>"><?= icon('download', 16) ?> Product leaflet</a><?php endif ?>
        <a href="<?= site_url('quote') ?>"><?= icon('clipboard', 16) ?> Bulk quote</a>
      </div>

      <div class="ship-est" data-ship-est="product">
        <div class="flex between flex-wrap">
          <strong class="small flex" style="gap:8px;color:var(--brand)"><?= icon('truck', 18) ?> Delivery estimate</strong>
          <select class="select" aria-label="Your province">
            <option value="">Choose your province…</option>
            <?php foreach ($zones as $z): ?>
              <option value="<?= esc($z['province'], 'attr') ?>" data-rate="<?= esc(money($z['rate']), 'attr') ?>" data-eta="<?= $z['eta_min_days'] ?>–<?= $z['eta_max_days'] ?> business days" data-free="<?= $z['free_threshold'] !== null ? esc(money($z['free_threshold'], false), 'attr') : '' ?>"><?= esc($z['province']) ?></option>
            <?php endforeach ?>
          </select>
        </div>
        <div class="out">Orders normally leave within 1 to 3 business days after payment.</div>
      </div>

      <div class="assure">
        <div><?= icon('shield', 18) ?> Secure checkout</div>
        <div><?= icon('repeat', 18) ?> Damaged stock replaced</div>
        <div><?= icon('file', 18) ?> Adults 18 and over only</div>
        <div><?= icon('credit-card', 18) ?> Card, Instant EFT or bank transfer</div>
      </div>
    </div>
  </div>

  <section class="mt-4" data-tabs id="details">
    <div class="tabs" role="tablist">
      <button type="button" class="is-active" data-tab="desc" role="tab" aria-selected="true">Description</button>
      <button type="button" data-tab="usage" role="tab">How to use</button>
      <button type="button" data-tab="safety" role="tab">Safety</button>
      <button type="button" data-tab="specs" role="tab">Specifications</button>
      <button type="button" data-tab="reviews" role="tab">Reviews (<?= count($reviews) ?>)</button>
    </div>
    <div class="tab-panel is-active prose" id="desc" role="tabpanel"><p><?= nl2br(esc($p['long_description'] ?: $p['short_description'])) ?></p></div>
    <div class="tab-panel prose" id="usage" role="tabpanel">
      <p><?= nl2br(esc($p['usage_instructions'] ?: 'Follow the directions on the product label.')) ?></p>
    </div>
    <div class="tab-panel prose" id="safety" role="tabpanel">
      <div class="alert alert-warn"><?= icon('alert', 18) ?><div><?= nl2br(esc($p['safety_info'] ?: 'Speak to a healthcare professional before use.')) ?></div></div>
      <?php if ($p['sds_file_path']): ?><a href="<?= site_url('leaflet/' . $p['id']) ?>" class="btn btn-outline"><?= icon('download', 16) ?> Download product leaflet (PDF)</a><?php endif ?>
      <p><a href="<?= site_url('safe-use') ?>">Read the safe use and storage guide</a></p>
    </div>
    <div class="tab-panel" id="specs" role="tabpanel">
      <table class="spec-table">
        <tr><th>Category</th><td><?= esc($p['category_name']) ?></td></tr>
        <tr><th>Product code</th><td><?= esc($p['sku'] ?: '—') ?></td></tr>
        <?php if ($sizes): ?><tr><th>Available sizes</th><td><?= esc(implode(', ', $sizes)) ?></td></tr><?php endif ?>
        <tr><th>Price</th><td><?= money($p['min_price']) ?><?= $p['max_price'] > $p['min_price'] ? ' – ' . money($p['max_price']) : '' ?></td></tr>
      </table>
    </div>
    <div class="tab-panel" id="reviews" role="tabpanel">
      <div class="rating-summary">
        <div>
          <div class="rating-big"><?= $p['rating_count'] ? number_format($p['rating_avg'], 1) : '—' ?></div>
          <?= stars($p['rating_avg'], 18) ?>
          <div class="small muted mt-1"><?= $p['rating_count'] ?> verified review<?= $p['rating_count'] === 1 ? '' : 's' ?></div>
        </div>
        <div>
          <?php for ($s = 5; $s >= 1; $s--): $pct = $p['rating_count'] ? round($ratingDist[$s] / $p['rating_count'] * 100) : 0; ?>
            <div class="rbar"><span><?= $s ?>★</span><div class="track"><span style="width:<?= $pct ?>%"></span></div><span><?= $ratingDist[$s] ?></span></div>
          <?php endfor ?>
        </div>
      </div>
      <?php foreach ($reviews as $r): ?>
        <div class="review">
          <div class="meta"><?= stars((float) $r['rating']) ?> <strong style="color:var(--ink)"><?= esc($r['name']) ?></strong> · <?= fmt_date($r['created_at']) ?><?php if ($r['is_verified']): ?> · <span class="verified"><?= icon('check-circle', 13) ?> Verified buyer</span><?php endif ?></div>
          <?php if ($r['title']): ?><h4><?= esc($r['title']) ?></h4><?php endif ?>
          <p><?= nl2br(esc($r['body'])) ?></p>
        </div>
      <?php endforeach ?>
      <?php if ($p['allow_reviews']): ?>
        <div class="card mt-3" style="max-width:680px">
          <h3>Write a review</h3>
          <form action="<?= site_url('product/' . $p['id'] . '/review') ?>" method="post">
            <?= csrf_field() ?>
            <div class="field"><span class="label">Your rating <span class="req">*</span></span>
              <div class="star-input">
                <?php for ($s = 5; $s >= 1; $s--): ?>
                  <input type="radio" id="star<?= $s ?>" name="rating" value="<?= $s ?>" <?= (int) old('rating') === $s ? 'checked' : '' ?> required><label for="star<?= $s ?>" title="<?= $s ?> star<?= $s > 1 ? 's' : '' ?>"><svg viewBox="0 0 24 24"><path d="M12 2l3.1 6.3 6.9 1-5 4.9 1.2 6.8L12 17.8 5.8 21l1.2-6.8-5-4.9 6.9-1z"/></svg></label>
                <?php endfor ?>
              </div>
            </div>
            <div class="form-row">
              <div class="field"><label for="rv-name">Name <span class="req">*</span></label><input id="rv-name" class="input" name="name" value="<?= esc(old('name', $user ? $user['first_name'] . ' ' . mb_substr((string) $user['last_name'], 0, 1) . '.' : ''), 'attr') ?>" required></div>
              <div class="field"><label for="rv-email">Email <span class="req">*</span></label><input id="rv-email" class="input" type="email" name="email" value="<?= esc(old('email', $user['email'] ?? ''), 'attr') ?>" required><span class="hint">Never published. Used to verify purchases.</span></div>
            </div>
            <div class="field"><label for="rv-title">Headline</label><input id="rv-title" class="input" name="title" value="<?= esc(old('title'), 'attr') ?>" maxlength="150"></div>
            <div class="field"><label for="rv-body">Your review <span class="req">*</span></label><textarea id="rv-body" class="textarea" name="body" required minlength="10"><?= esc(old('body')) ?></textarea></div>
            <button class="btn btn-primary" type="submit">Submit review</button>
          </form>
        </div>
      <?php endif ?>
    </div>
  </section>

  <?php if ($related): ?>
    <section class="mt-4">
      <div class="sec-head"><h2>You may also need</h2></div>
      <div class="product-grid"><?php foreach ($related as $rp): ?><?= view('partials/product_card', ['p' => $rp]) ?><?php endforeach ?></div>
    </section>
  <?php endif ?>
  <?php if ($recent): ?>
    <section class="mt-4">
      <div class="sec-head"><h2>Recently viewed</h2></div>
      <div class="product-grid"><?php foreach ($recent as $rp): ?><?= view('partials/product_card', ['p' => $rp]) ?><?php endforeach ?></div>
    </section>
  <?php endif ?>
</div>

<div class="sticky-buy no-print" aria-hidden="true">
  <div class="container">
    <?= product_img($p['image_path'], '') ?>
    <div class="nm"><?= esc($p['name']) ?></div>
    <span class="price" id="sticky-price"><?= money($price['unit_price']) ?></span>
    <button type="button" class="btn btn-primary btn-sm" id="sticky-add" tabindex="-1">Add to cart</button>
  </div>
</div>

<script type="application/ld+json"><?php
$offers = [];
foreach (($priced['options'] ?? []) as $o) {
    if ($o['price'] === null) continue;
    $offers[] = ['@type' => 'Offer', 'name' => $o['label'], 'sku' => $o['sku'], 'price' => number_format((float) ($o['sale_price'] ?? $o['price']), 2, '.', ''),
        'priceCurrency' => 'ZAR', 'availability' => ($o['stock_qty'] === null || $o['stock_qty'] > 0) ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock', 'url' => $p['url']];
}
$ld = ['@context' => 'https://schema.org', '@type' => 'Product', 'name' => $p['name'], 'description' => $p['short_description'], 'sku' => $p['sku'],
    'image' => media_url($p['image_path']), 'brand' => ['@type' => 'Brand', 'name' => 'NovaNAD+'], 'category' => $p['category_name'],
    'offers' => $offers ?: ['@type' => 'Offer', 'price' => number_format($p['min_price'], 2, '.', ''), 'priceCurrency' => 'ZAR']];
if ($p['rating_count']) $ld['aggregateRating'] = ['@type' => 'AggregateRating', 'ratingValue' => $p['rating_avg'], 'reviewCount' => $p['rating_count']];
echo json_encode($ld, JSON_UNESCAPED_SLASHES);
?></script>
<?= $this->endSection() ?>
