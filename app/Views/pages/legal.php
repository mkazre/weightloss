<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php $name = esc(setting('store_name')); ?>
<div class="container-sm" style="padding-bottom:72px">
  <div class="page-head">
    <?= view('partials/crumbs', ['items' => [$doc === 'terms' ? 'Terms & conditions' : 'Privacy policy' => null]]) ?>
    <h1><?= $doc === 'terms' ? 'Terms &amp; conditions' : 'Privacy policy (POPIA)' ?></h1>
    <div class="alert alert-warn"><?= icon('alert', 18) ?><div>Template text — have this reviewed by your legal advisor before launch.</div></div>
  </div>
  <div class="prose">
  <?php if ($doc === 'terms'): ?>
    <h2>1. About these terms</h2><p>These terms govern purchases from <?= $name ?> through this website. By placing an order you accept them. This site is operated in accordance with the Electronic Communications and Transactions Act 25 of 2002 and the Consumer Protection Act 68 of 2008 where applicable.</p>
    <h2>2. Prices &amp; payment</h2><p>Prices are in South African Rand and <?= setting('prices_include_vat', 1) ? 'include' : 'exclude' ?> VAT at <?= (float) setting('vat_rate', 15) ?>%. We verify every price on our server at checkout. Volume discounts and promo codes are applied as shown in your cart. Orders paid by EFT are processed once payment reflects.</p>
    <h2>3. Delivery</h2><p>Delivery times are estimates. Risk passes to you on delivery or collection. Please inspect goods on arrival and report damage within 48 hours.</p>
    <h2>4. Returns</h2><p>Damaged or incorrect goods are replaced at no cost. Pens, vials and needles cannot be returned for any other reason once delivered, because safe storage cannot be verified. This does not limit your rights under the Consumer Protection Act.</p>
    <h2>5. Product use &amp; safety</h2><p>Products are for adults aged 18 and over. They are not medicines and are not intended to diagnose, treat, cure or prevent any disease. Consult a healthcare professional before use and follow the instructions supplied.</p>
    <h2>6. Cancellations</h2><p>You may cancel an order before dispatch for a full refund.</p>
  <?php else: ?>
    <h2>Who we are</h2><p><?= $name ?> is the responsible party for personal information collected on this website, in terms of the Protection of Personal Information Act 4 of 2013 (POPIA).</p>
    <h2>What we collect</h2><p>Name, contact details, delivery addresses, order history, and technical data such as IP address needed to secure the site. Card details are entered on PayFast and never stored by us.</p>
    <h2>Why we use it</h2><p>To process and deliver orders, issue invoices, respond to enquiries and — only if you opt in — send product news.</p>
    <h2>Sharing</h2><p>Only with service providers needed to fulfil your order (courier, payment provider, email provider), under confidentiality obligations. We never sell personal information.</p>
    <h2>Your rights</h2><p>You may request access to, correction of, or deletion of your personal information, and object to processing, by emailing <a href="mailto:<?= esc(setting('store_email'), 'attr') ?>"><?= esc(setting('store_email')) ?></a>. You may also lodge a complaint with the Information Regulator.</p>
    <h2>Cookies</h2><p>We use essential cookies for your session, cart and security (CSRF protection). We do not use advertising cookies.</p>
  <?php endif ?>
  </div>
</div>
<?= $this->endSection() ?>
