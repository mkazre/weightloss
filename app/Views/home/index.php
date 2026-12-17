<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<section class="hero">
  <div class="container hero-grid">
    <div>
      <h1>Support for your weight-management routine, delivered to your door.</h1>
      <p class="lead">L-Carnitine, MICC and vitamin B12 in pens and vials, plus the needles, swabs and cooler cases that go with them.</p>
      <div class="hero-ctas">
        <a href="<?= site_url('shop') ?>" class="btn btn-primary btn-lg">Shop all products <?= icon('arrow-right', 18) ?></a>
        <a href="<?= site_url('safe-use') ?>" class="btn btn-outline btn-lg">Safe use &amp; storage</a>
      </div>
    </div>
    <div class="hero-visual">
      <div class="hero-card hero-photo"><img src="<?= base_url('assets/img/products/nova-b12-sq-pen.webp') ?>" alt="Nova B12 injection pen with its cap removed" width="1200" height="1200"></div>
    </div>
  </div>
</section>

<div class="trust-strip">
  <div class="container">
    <div class="trust-item"><?= icon('truck', 26) ?><div><strong>Delivery in South Africa</strong><span>To all nine provinces</span></div></div>
    <div class="trust-item"><?= icon('lock', 26) ?><div><strong>Secure checkout</strong><span>Card, Instant EFT or bank transfer</span></div></div>
    <div class="trust-item"><?= icon('file', 26) ?><div><strong>Clear product information</strong><span>Ingredients, strength and storage</span></div></div>
    <div class="trust-item"><?= icon('users', 26) ?><div><strong>Adults 18 and over</strong><span>Speak to a professional first</span></div></div>
  </div>
</div>

<section class="section">
  <div class="container">
    <div class="sec-head"><div><h2>Shop by category</h2></div><a href="<?= site_url('shop') ?>" class="link-arrow">All products <?= icon('arrow-right', 14) ?></a></div>
    <div class="cat-grid">
      <?php foreach ($categories as $c): ?>
        <a href="<?= site_url('shop/category/' . $c['slug']) ?>" class="cat-card">
          <span class="ic"><?= icon($c['icon'] ?: 'box', 22) ?></span>
          <strong><?= esc($c['name']) ?></strong>
          <span class="muted small"><?= (int) $c['product_count'] ?> product<?= (int) $c['product_count'] === 1 ? '' : 's' ?></span>
        </a>
      <?php endforeach ?>
    </div>
  </div>
</section>

<section class="section" style="padding-top:0">
  <div class="container">
    <div class="sec-head"><div><h2>Pens, vials and bundles</h2></div></div>
    <div class="product-grid">
      <?php foreach ($featured as $p): ?><?= view('partials/product_card', ['p' => $p]) ?><?php endforeach ?>
    </div>
  </div>
</section>

<section class="section section-tint">
  <div class="container">
    <div class="sec-head"><div><h2>Pen or vial?</h2></div></div>
    <div class="how-grid">
      <div><h3>Pens</h3><p>Pre-mixed. You turn a dial to set the dose, so there is nothing to draw up. Each pen comes with needles and a cooler case.</p></div>
      <div><h3>Vials</h3><p>You draw each dose with a sterile syringe. Add one syringe kit for every vial.</p></div>
      <div><h3>Storage</h3><p>Keep both in the fridge between 2 and 8 °C. Do not freeze them. <a href="<?= site_url('safe-use') ?>">Read the full guide</a>.</p></div>
    </div>
  </div>
</section>

<?php if ($reviews): ?>
<section class="section">
  <div class="container">
    <div class="sec-head"><div><h2>What customers say</h2><p>Reviews from people who bought here.</p></div></div>
    <div class="testimonials">
      <?php foreach ($reviews as $r): ?>
        <div class="quote-card">
          <?= stars((float) $r['rating'], 16) ?>
          <strong style="color:var(--ink)"><?= esc($r['title']) ?></strong>
          <p>“<?= esc($r['body']) ?>”</p>
          <div class="who"><strong><?= esc($r['name']) ?></strong> on <a href="<?= site_url('product/' . $r['slug']) ?>"><?= esc($r['product_name']) ?></a><?php if ($r['is_verified']): ?> · <span class="verified"><?= icon('check-circle', 13) ?> Verified buyer</span><?php endif ?></div>
        </div>
      <?php endforeach ?>
    </div>
  </div>
</section>
<?php endif ?>

<?php if ($recent): ?>
<section class="section" style="padding-top:0">
  <div class="container">
    <div class="sec-head"><div><h2>Recently viewed</h2></div></div>
    <div class="product-grid"><?php foreach ($recent as $p): ?><?= view('partials/product_card', ['p' => $p]) ?><?php endforeach ?></div>
  </div>
</section>
<?php endif ?>

<section class="section">
  <div class="container">
    <div class="cta-band">
      <h2>Not sure if a product is right for you?</h2>
      <p>Ask your doctor or pharmacist before you start. For questions about an order or a product, contact us.</p>
      <div class="flex flex-wrap"><a href="<?= site_url('contact') ?>" class="btn btn-white btn-lg">Contact us</a></div>
    </div>
  </div>
</section>
<?= $this->endSection() ?>
