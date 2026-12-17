<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php
$v = static fn ($k, $d = '') => old($k, $d);
$pref = $default ?? [];
$descs = [
    'payfast' => 'Pay securely by card, Instant EFT, SnapScan or Zapper via PayFast.',
    'eft'     => 'Pay by bank transfer. We dispatch once the payment reflects (1–2 business days).',
    'account' => 'Charge to your approved business account — invoice payable within 30 days.',
    'cod'     => 'Pay by card or EFT when you collect or on delivery (Gauteng only).',
];
?>
<div class="container" style="padding-bottom:72px">
  <div class="page-head" style="padding-bottom:16px">
    <div class="steps"><a href="<?= site_url('cart') ?>">Cart</a> <?= icon('chevron-right', 14) ?> <span class="on">Details &amp; delivery</span> <?= icon('chevron-right', 14) ?> <span>Payment</span> <?= icon('chevron-right', 14) ?> <span>Confirmation</span></div>
    <h1>Checkout</h1>
  </div>

  <?php if (! $user): ?>
    <div class="alert alert-info"><?= icon('user', 18) ?><div>Have an account? <a href="<?= site_url('account/login?next=checkout') ?>"><strong>Sign in</strong></a> for saved addresses, order history and pay-on-account. Or continue as a guest below.</div></div>
  <?php endif ?>

  <form id="checkout-form" action="<?= site_url('checkout') ?>" method="post" novalidate>
    <?= csrf_field() ?>
    <div class="checkout-layout">
      <div>
        <section class="co-section">
          <h3><span class="n">1</span> Contact details</h3>
          <div class="form-row">
            <div class="field"><label for="first_name">First name <span class="req">*</span></label><input class="input" id="first_name" name="first_name" value="<?= esc($v('first_name', $user['first_name'] ?? ''), 'attr') ?>" required autocomplete="given-name"></div>
            <div class="field"><label for="last_name">Last name <span class="req">*</span></label><input class="input" id="last_name" name="last_name" value="<?= esc($v('last_name', $user['last_name'] ?? ''), 'attr') ?>" required autocomplete="family-name"></div>
          </div>
          <div class="form-row">
            <div class="field"><label for="email">Email <span class="req">*</span></label><input class="input" type="email" id="email" name="email" value="<?= esc($v('email', $user['email'] ?? ''), 'attr') ?>" required autocomplete="email"><span class="hint">Order confirmation &amp; tax invoice are sent here.</span></div>
            <div class="field"><label for="phone">Mobile number <span class="req">*</span></label><input class="input" type="tel" id="phone" name="phone" value="<?= esc($v('phone', $user['phone'] ?? ''), 'attr') ?>" required autocomplete="tel" placeholder="082 000 0000"><span class="hint">For courier delivery updates.</span></div>
          </div>
          <details <?= ($v('company', $user['company'] ?? '') || $v('vat_number')) ? 'open' : '' ?>>
            <summary class="link-arrow" style="cursor:pointer;margin-bottom:12px"><?= icon('building', 15) ?> Buying for a business? Add company, VAT &amp; PO number</summary>
            <div class="form-row-3">
              <div class="field"><label for="company">Company name</label><input class="input" id="company" name="company" value="<?= esc($v('company', $user['company'] ?? ''), 'attr') ?>" autocomplete="organization"></div>
              <div class="field"><label for="vat_number">VAT number</label><input class="input" id="vat_number" name="vat_number" value="<?= esc($v('vat_number', $user['vat_number'] ?? ''), 'attr') ?>" placeholder="4xxxxxxxxx" inputmode="numeric"></div>
              <div class="field"><label for="po_number">PO / reference</label><input class="input" id="po_number" name="po_number" value="<?= esc($v('po_number'), 'attr') ?>"></div>
            </div>
            <p class="hint">Your company and VAT number appear on the tax invoice.</p>
          </details>
        </section>

        <section class="co-section">
          <h3><span class="n">2</span> Delivery</h3>
          <div class="seg" role="radiogroup" aria-label="Delivery method">
            <label><input type="radio" name="delivery_method" value="delivery" <?= $v('delivery_method', $sum['delivery_method']) !== 'collect' ? 'checked' : '' ?>><?= icon('truck', 16) ?> Courier delivery</label>
            <?php if (setting('collect_address')): ?><label><input type="radio" name="delivery_method" value="collect" <?= $v('delivery_method', $sum['delivery_method']) === 'collect' ? 'checked' : '' ?>><?= icon('building', 16) ?> Collect (free)</label><?php endif ?>
          </div>
          <div id="ship-fields">
            <?php if ($addresses): ?>
              <div class="flex flex-wrap mb-2" style="gap:8px">
                <span class="small muted">Saved addresses:</span>
                <?php foreach ($addresses as $a): ?>
                  <button type="button" class="chip <?= $a['is_default'] ? 'is-active' : '' ?>" data-address="<?= esc(json_encode($a), 'attr') ?>"><?= esc($a['label'] ?: $a['city']) ?></button>
                <?php endforeach ?>
              </div>
            <?php endif ?>
            <div class="field"><label for="ship_line1">Street address <span class="req">*</span></label><input class="input" id="ship_line1" name="ship_line1" data-req value="<?= esc($v('ship_line1', $pref['line1'] ?? ''), 'attr') ?>" autocomplete="address-line1" placeholder="Unit, building, street"></div>
            <div class="field"><label for="ship_line2">Suburb / complex <span class="muted">(optional)</span></label><input class="input" id="ship_line2" name="ship_line2" value="<?= esc($v('ship_line2', $pref['line2'] ?? ''), 'attr') ?>" autocomplete="address-line2"></div>
            <div class="form-row-3">
              <div class="field"><label for="ship_city">City / town <span class="req">*</span></label><input class="input" id="ship_city" name="ship_city" data-req value="<?= esc($v('ship_city', $pref['city'] ?? ''), 'attr') ?>" autocomplete="address-level2"></div>
              <div class="field"><label for="ship_province">Province <span class="req">*</span></label>
                <select class="select" id="ship_province" name="ship_province" data-req>
                  <option value="">Select…</option>
                  <?php foreach (provinces() as $pv): ?><option <?= $v('ship_province', $sum['province'] ?? ($pref['province'] ?? '')) === $pv ? 'selected' : '' ?>><?= esc($pv) ?></option><?php endforeach ?>
                </select>
              </div>
              <div class="field"><label for="ship_postal_code">Postal code <span class="req">*</span></label><input class="input" id="ship_postal_code" name="ship_postal_code" data-req value="<?= esc($v('ship_postal_code', $pref['postal_code'] ?? ''), 'attr') ?>" inputmode="numeric" maxlength="4" autocomplete="postal-code"></div>
            </div>
            <?php if ($user): ?><label class="check"><input type="checkbox" name="save_address" value="1" checked> Save this address to my address book</label><?php endif ?>
          </div>
          <div id="collect-info" class="alert alert-info" hidden><?= icon('map-pin', 18) ?><div><strong>Collect from:</strong> <?= esc(setting('collect_address')) ?><br><?= esc(setting('store_hours')) ?>. We'll SMS you when your order is ready (usually within 1 business day).</div></div>
          <div class="field mb-0"><label for="customer_notes">Delivery / order notes <span class="muted">(optional)</span></label><textarea class="textarea" id="customer_notes" name="customer_notes" rows="2" style="min-height:70px" placeholder="Gate code, receiving hours, site contact…"><?= esc($v('customer_notes')) ?></textarea></div>
        </section>

        <section class="co-section">
          <h3><span class="n">3</span> Payment</h3>
          <?php $sel = $v('payment_method', array_key_first($methods)); foreach ($methods as $k => $label): ?>
            <label class="choice">
              <input type="radio" name="payment_method" value="<?= $k ?>" <?= $sel === $k ? 'checked' : '' ?>>
              <div><strong><?= esc($label) ?></strong><small><?= esc($descs[$k] ?? '') ?></small></div>
              <span class="end"><?= icon($k === 'payfast' ? 'credit-card' : ($k === 'account' ? 'building' : 'lock'), 18) ?></span>
            </label>
          <?php endforeach ?>
          <?php if ($user && $user['account_status'] === 'none'): ?>
            <p class="small muted">Want 30-day terms? <a href="<?= site_url('account') ?>">Apply for a business account</a>.</p>
          <?php elseif ($user && $user['account_status'] === 'pending'): ?>
            <p class="small muted">Your business account application is being reviewed.</p>
          <?php endif ?>
          <label class="check mt-2"><input type="checkbox" name="terms" value="1" required <?= $v('terms') ? 'checked' : '' ?>> I accept the <a href="<?= site_url('terms') ?>" target="_blank">terms &amp; conditions</a> and <a href="<?= site_url('privacy') ?>" target="_blank">privacy policy</a>.</label>
        </section>
      </div>

      <aside class="summary">
        <h3>Your order</h3>
        <?php foreach ($sum['lines'] as $l): ?>
          <div class="co-line">
            <div class="thumb"><?= product_img($l['image'], $l['name']) ?><span class="q"><?= $l['qty'] ?></span></div>
            <div class="nm"><?= esc($l['name']) ?><small><?= esc($l['variant_label']) ?><?= $l['tier_percent'] > 0 ? ' · ' . (float) $l['tier_percent'] . '% off' : '' ?></small></div>
            <strong class="nowrap"><?= money($l['line_total']) ?></strong>
          </div>
        <?php endforeach ?>
        <div class="mt-2" id="co-totals"><?= view('cart/_totals', ['sum' => $sum]) ?></div>
        <?php if ($sum['coupon']): ?><div class="applied-coupon"><span><?= icon('tag', 14) ?> <?= esc($sum['coupon']['code']) ?> applied</span></div><?php else: ?><p class="small muted mt-1">Have a promo code? <a href="<?= site_url('cart') ?>">Add it in your cart</a>.</p><?php endif ?>
        <button type="submit" class="btn btn-primary btn-lg btn-block mt-2" id="place-order"><?= icon('lock', 17) ?> Place order</button>
        <div class="secure-note"><?= icon('shield', 14) ?> 256-bit SSL · POPIA compliant · prices validated server-side</div>
      </aside>
    </div>
  </form>
</div>
<?= $this->endSection() ?>
