<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<section class="page-hero">
  <div class="container-sm" style="position:relative;z-index:1">
    <?= view('partials/crumbs', ['items' => ['About' => null]]) ?>
    <h1 style="font-size:clamp(28px,4vw,40px)">About <?= esc(setting('store_name')) ?></h1>
  </div>
</section>
<div class="container-sm section">
  <div class="prose">
    <p class="lead">We sell weight-management and metabolic wellness products online, with delivery across South Africa.</p>
    <p>The range covers L-Carnitine, MICC and vitamin B12 in pens and vials, and the supplies needed to use them. Our products are supplied by NovaNAD+, a South African wellness company.</p>
    <h2>Before you buy</h2>
    <p>These products are not medicines and do not replace medical care. Speak to a healthcare professional before you start, especially if you have a medical condition, are pregnant or breastfeeding, or take other medicine.</p>
    <p><a href="<?= site_url('shop') ?>" class="btn btn-primary">See the range</a> <a href="<?= site_url('contact') ?>" class="btn btn-outline">Contact us</a></p>
  </div>
</div>
<?= $this->endSection() ?>
