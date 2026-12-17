<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php $faqs = [
    'Products' => [
        ['What is the difference between a pen and a vial?', 'A pen is pre-mixed and has a dial to set the dose. With a vial you draw each dose using a sterile syringe.'],
        ['Do I need to buy needles?', 'Pens come with needles. Vials need syringes, so add one syringe kit for every vial you order.'],
        ['How do I store my products?', 'Keep pens and vials in the fridge between 2 and 8 °C. Do not freeze them.'],
        ['Will these products make me lose weight?', 'We cannot promise that. They are wellness products, not medicines, and results differ from person to person. Speak to a healthcare professional about a weight-loss plan.'],
        ['Can anyone use them?', 'They are for adults aged 18 and over. Speak to a healthcare professional first, especially if you are pregnant or breastfeeding, have a medical condition or take other medicine.'],
    ],
    'Ordering & payment' => [
        ['Do I need an account to order?', 'No. You can check out as a guest. With an account you can reorder, save addresses and see past orders.'],
        ['How can I pay?', 'By card or Instant EFT through PayFast, or by bank transfer.'],
    ],
    'Delivery' => [
        ['Where do you deliver?', 'To all nine provinces. Rates are on the Delivery & returns page.'],
        ['How long does dispatch take?', 'Orders normally leave within 1 to 3 business days after payment is confirmed. Products that are made to order can take longer, and the product page says so.'],
    ],
]; ?>
<div class="container-sm" style="padding-bottom:72px">
  <div class="page-head">
    <?= view('partials/crumbs', ['items' => ['FAQ' => null]]) ?>
    <h1>Frequently asked questions</h1>
    <p>Can't find your answer? <a href="<?= site_url('contact') ?>">Contact our team</a>.</p>
  </div>
  <div class="faq">
    <?php foreach ($faqs as $group => $items): ?>
      <h3 class="mt-3"><?= esc($group) ?></h3>
      <?php foreach ($items as [$q, $a]): ?><details><summary><?= esc($q) ?></summary><p><?= esc($a) ?></p></details><?php endforeach ?>
    <?php endforeach ?>
  </div>
</div>
<script type="application/ld+json"><?= json_encode(['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_merge(...array_map(static fn ($items) => array_map(static fn ($x) => ['@type' => 'Question', 'name' => $x[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $x[1]]], $items), array_values($faqs)))], JSON_UNESCAPED_SLASHES) ?></script>
<?= $this->endSection() ?>
