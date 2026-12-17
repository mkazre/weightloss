<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php $catalog = new \App\Libraries\Catalog(); ?>
<div class="container">
  <div class="page-head">
    <?= view('partials/crumbs', ['items' => ['Quick order pad' => null]]) ?>
    <h1>Quick order pad</h1>
    <p>The whole range on one screen. Type quantities, then add everything to your cart at once.</p>
  </div>
  <div class="flex between flex-wrap mb-2">
    <div class="header-search" style="max-width:360px;flex:1"><?= icon('search', 18, 'icon-search') ?><input id="qo-filter" class="input" type="search" placeholder="Filter by name or SKU…" aria-label="Filter products"></div>
    <?php if (auth_user()): ?><a href="<?= site_url('account/lists') ?>" class="link-arrow"><?= icon('list', 15) ?> Use a saved list instead</a><?php endif ?>
  </div>
  <form id="quick-order" action="<?= site_url('cart/add-many') ?>" method="post">
    <?= csrf_field() ?>
    <div class="table-wrap">
      <table class="table qo-table">
        <thead><tr><th>Product</th><th>Size</th><th class="text-right">Unit price</th><th>Qty</th><th class="text-right">Line total</th></tr></thead>
        <tbody>
        <?php foreach ($products as $i => $p): $priced = $catalog->pricedType($p); $opts = array_filter($priced['options'] ?? [], static fn ($o) => $o['price'] !== null); ?>
          <tr data-row data-search="<?= esc(strtolower($p['name'] . ' ' . $p['sku'] . ' ' . $p['category_name']), 'attr') ?>" data-price="<?= $p['min_price'] ?>" data-tiers="<?= esc(json_encode($p['tiers']), 'attr') ?>">
            <td>
              <div class="cart-prod"><?= product_img($p['image_path'], $p['name']) ?><div><a class="nm" href="<?= $p['url'] ?>"><?= esc($p['name']) ?></a><div class="vr"><?= esc($p['category_name']) ?></div></div></div>
              <input type="hidden" name="items[<?= $i ?>][product_id]" value="<?= $p['id'] ?>">
              <input type="hidden" class="opt-in" name="items[<?= $i ?>][options]" value="">
            </td>
            <td>
              <?php if ($opts): ?>
                <select class="select" aria-label="Size for <?= esc($p['name'], 'attr') ?>">
                  <?php foreach ($opts as $o): $oos = $o['stock_qty'] !== null && $o['stock_qty'] <= 0; ?>
                    <option value="<?= $o['id'] ?>" data-price="<?= $o['sale_price'] ?? $o['price'] ?>" <?= $oos ? 'disabled' : '' ?>><?= esc($o['label']) ?><?= $oos ? ' (out of stock)' : '' ?></option>
                  <?php endforeach ?>
                </select>
              <?php else: ?>—<?php endif ?>
            </td>
            <td class="text-right nowrap"><?= esc($p['from_label']) ?></td>
            <td><input class="input qty-in" type="number" min="0" step="<?= $p['qty_step'] ?>" max="<?= $p['max_order_qty'] ?: 9999 ?>" name="items[<?= $i ?>][qty]" value="0" aria-label="Quantity for <?= esc($p['name'], 'attr') ?>"></td>
            <td class="text-right nowrap"><strong class="lt">—</strong><div class="xs" style="color:var(--ok)" data-tier-note><?= $p['tiers'] ? 'Bulk: ' . implode(' · ', array_map(static fn ($t) => $t['min_qty'] . '+ ' . (float) $t['percent'] . '%', $p['tiers'])) : '' ?></div></td>
          </tr>
        <?php endforeach ?>
        </tbody>
      </table>
    </div>
    <div class="qo-bar">
      <div class="container" style="padding:0">
        <div><strong id="qo-lines">0</strong> lines · <span class="price" id="qo-total">R0.00</span> <span class="small muted">incl. bulk discounts</span></div>
        <button type="submit" class="btn btn-primary btn-lg"><?= icon('cart', 18) ?> Add all to cart</button>
      </div>
    </div>
  </form>
</div>
<style>.qo-table tr.is-picked td{background:var(--accent-50)}.qo-table .cart-prod img{width:48px;height:48px}</style>
<?= $this->endSection() ?>
