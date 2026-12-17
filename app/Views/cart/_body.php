<?php /** Re-rendered via AJAX on every cart change. @var array $sum */ ?>
<?php if (! $sum['lines']): ?>
  <div class="empty">
    <div class="ic"><?= icon('cart', 28) ?></div>
    <h3>Your cart is empty</h3>
    <p>Browse the range to get started.</p>
    <div class="flex flex-wrap" style="justify-content:center">
      <a href="<?= site_url('shop') ?>" class="btn btn-primary">Browse products</a>
      <?php if (auth_user()): ?><a href="<?= site_url('account/lists') ?>" class="btn btn-ghost">My saved lists</a><?php endif ?>
    </div>
  </div>
<?php else: ?>
<div class="cart-layout">
  <div>
    <?= view('cart/_meter', ['sum' => $sum]) ?>
    <?php if ($sum['stock_issues']): ?>
      <div class="alert alert-warn"><?= icon('alert', 18) ?><div><strong>Stock has changed:</strong> <?= esc(implode('; ', $sum['stock_issues'])) ?>. Please adjust quantities before checkout.</div></div>
    <?php endif ?>
    <?php foreach ($sum['bundles'] as $b): ?>
      <div class="bundle-group">
        <div class="bundle-head">
          <strong><?= icon('box', 18) ?> <?= esc($b['name']) ?></strong>
          <div class="flex flex-wrap" style="gap:8px">
            <span class="pill"><?= $b['products'] ?> products · <?= $b['units'] ?> units</span>
            <?php if ($b['percent'] > 0): ?><span class="pill pill-save"><?= icon('percent', 12) ?> Bundle <?= (float) $b['percent'] ?>% off · you save <?= money($b['saving']) ?></span><?php endif ?>
            <?php if ($b['next_tier']): ?><a class="nudge" href="<?= site_url('build-a-bundle') ?>"><?= icon('zap', 12) ?> Add <?= $b['next_tier']['need'] ?> more product<?= $b['next_tier']['need'] > 1 ? 's' : '' ?> → <?= (float) $b['next_tier']['percent'] ?>% off</a><?php endif ?>
            <button type="button" class="btn btn-ghost btn-xs" data-remove-bundle="<?= esc($b['id'], 'attr') ?>"><?= icon('trash', 13) ?> Remove bundle</button>
          </div>
        </div>
        <table class="cart-table"><tbody><?php foreach ($b['lines'] as $l): ?><?= view('cart/_row', ['l' => $l]) ?><?php endforeach ?></tbody></table>
        <div class="text-right" style="padding:10px 16px;background:var(--surface);border-top:1px solid var(--border)">Bundle total <strong class="price" style="font-size:17px;margin-left:8px"><?= money($b['total']) ?></strong></div>
      </div>
    <?php endforeach ?>

    <?php if ($sum['loose_lines']): ?>
    <table class="cart-table">
      <thead><tr><th>Product</th><th class="c-price">Price</th><th>Quantity</th><th class="text-right">Total</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($sum['loose_lines'] as $l): ?><?= view('cart/_row', ['l' => $l]) ?><?php endforeach ?>
      </tbody>
    </table>
    <?php endif ?>
    <?php if ($sum['bulk_quote']): ?>
      <div class="alert alert-info mt-2"><?= icon('clipboard', 18) ?><div><strong>That's a big order.</strong> Above <?= (int) setting('bulk_quote_threshold') ?> units our team can usually improve on online pricing — <a href="<?= site_url('quote') ?>">request a bulk quote</a> before you check out.</div></div>
    <?php endif ?>
    <div class="flex between flex-wrap mt-3">
      <a href="<?= site_url('shop') ?>" class="btn btn-ghost"><?= icon('chevron-left', 16) ?> Continue shopping</a>
      <div class="flex flex-wrap">
        <?php if (auth_user()): ?>
          <form action="<?= site_url('account/lists/from-cart') ?>" method="post" class="flex" style="gap:6px">
            <?= csrf_field() ?>
            <input class="input input-sm" name="name" placeholder="List name, e.g. Branch 3 monthly" style="width:230px" aria-label="List name">
            <button class="btn btn-soft btn-sm" type="submit"><?= icon('list', 15) ?> Save as list</button>
          </form>
        <?php endif ?>
        <form action="<?= site_url('cart/clear') ?>" method="post" data-confirm="Remove everything from your cart?"><?= csrf_field() ?><button class="btn btn-danger btn-sm" type="submit">Clear cart</button></form>
      </div>
    </div>
  </div>

  <aside class="summary">
    <h3>Order summary</h3>
    <div class="summary-totals"><?= view('cart/_totals', ['sum' => $sum]) ?></div>

    <?php if ($sum['coupon']): ?>
      <div class="applied-coupon"><span><?= icon('tag', 14) ?> <strong><?= esc($sum['coupon']['code']) ?></strong> — <?= esc($sum['coupon']['description']) ?></span><button type="button" data-remove-coupon>Remove</button></div>
    <?php else: ?>
      <form class="coupon-form" data-coupon action="<?= site_url('cart/coupon') ?>" method="post">
        <?= csrf_field() ?>
        <label for="coupon" class="sr-only">Promo code</label>
        <input id="coupon" class="input" name="code" placeholder="Promo code" required>
        <button class="btn btn-outline btn-sm" type="submit">Apply</button>
      </form>
    <?php endif ?>

    <div class="field mb-2">
      <label for="cart-prov">Delivery province</label>
      <select id="cart-prov" class="select" data-cart-province>
        <option value="">Select to estimate delivery…</option>
        <?php foreach (provinces() as $pv): ?><option <?= $sum['province'] === $pv ? 'selected' : '' ?>><?= esc($pv) ?></option><?php endforeach ?>
      </select>
      <?php if ($sum['shipping']['eta']): ?><span class="hint"><?= icon('truck', 13) ?> <?= esc($sum['shipping']['eta']) ?></span><?php endif ?>
    </div>

    <a href="<?= site_url('checkout') ?>" class="btn btn-primary btn-lg btn-block <?= $sum['stock_issues'] ? 'is-loading' : '' ?>"><?= icon('lock', 17) ?> Proceed to checkout</a>
    <a href="<?= site_url('quote') ?>" class="btn btn-ghost btn-block mt-1"><?= icon('clipboard', 16) ?> Request a formal quote instead</a>
    <div class="pay-logos"><span>VISA</span><span>MASTERCARD</span><span>INSTANT EFT</span><span>ON ACCOUNT</span></div>
  </aside>
</div>
<?php endif ?>
