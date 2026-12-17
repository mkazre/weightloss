<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="container-sm" style="padding-bottom:72px">
  <div class="page-head">
    <?= view('partials/crumbs', ['items' => ['Safe use & storage' => null]]) ?>
    <h1>Safe use &amp; storage</h1>
    <p>General guidance for pens and vials. Always follow the instructions supplied with your product and the advice of your healthcare professional.</p>
  </div>
  <div class="prose">
    <h2>Storage</h2>
    <ul><li>Keep pens and vials in the fridge between 2 and 8 °C. Do not freeze.</li><li>Store them upright and away from direct sunlight.</li><li>Check the expiry date before each use.</li></ul>
    <h2>Before you inject</h2>
    <ul><li>Wash your hands and work on a clean surface.</li><li>Clean the skin, and the top of the vial, with a sterile alcohol swab.</li><li>Do not use the product if it looks cloudy, is discoloured or contains particles.</li></ul>
    <h2>Injecting</h2>
    <ul><li>These products are made for subcutaneous injection, which means into the fat just under the skin.</li><li>Use a new sterile needle every time. Never share pens, needles or syringes.</li><li>Change the injection site each time to avoid irritation.</li><li>Confirm your dose with a healthcare professional.</li></ul>
    <h2>Afterwards</h2>
    <ul><li>Put the used needle straight into a <a href="<?= site_url('product/disposable-sharps-bin') ?>">sharps bin</a>.</li></ul>
    <div class="alert alert-warn"><?= icon('alert', 18) ?><div><strong>Get medical help straight away</strong> if you use too much, have an unexpected reaction or feel unwell after an injection.</div></div>
  </div>
</div>
<?= $this->endSection() ?>
