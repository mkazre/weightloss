<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="container-sm" style="padding-bottom:72px">
  <div class="page-head">
    <?= view('partials/crumbs', ['items' => ['Delivery & returns' => null]]) ?>
    <h1>Delivery &amp; returns</h1>
    <p>Orders normally leave within 1 to 3 business days after payment is confirmed. Products made to order can take longer.</p>
  </div>
  <h3>Delivery rates by province</h3>
  <div class="table-wrap mb-4">
    <table class="table">
      <thead><tr><th>Province</th><th>Courier rate</th><th>Free delivery</th><th>Estimated delivery</th></tr></thead>
      <tbody>
      <?php foreach ($zones as $z): ?>
        <tr><td><strong><?= esc($z['province']) ?></strong></td><td><?= money($z['rate']) ?></td><td><?= $z['free_threshold'] !== null ? 'Orders over ' . money($z['free_threshold'], false) : '—' ?></td><td><?= $z['eta_min_days'] ?>–<?= $z['eta_max_days'] ?> business days</td></tr>
      <?php endforeach ?>
      </tbody>
    </table>
  </div>
  <div class="prose">
    <h2>Keeping products cool</h2><p>Put pens and vials in the fridge as soon as they arrive.</p>
    <h2>Returns &amp; damaged stock</h2><p>Report damaged or incorrect items within 48 hours of delivery with a photo and we'll replace them free of charge. Pens, vials and needles cannot be returned once delivered unless they are damaged, defective or incorrect, because we cannot check how they were stored. This does not affect your rights under the Consumer Protection Act.</p>
    <p><a class="btn btn-outline" href="<?= site_url('contact?topic=' . urlencode('Order support')) ?>">Log a return</a></p>
  </div>
</div>
<?= $this->endSection() ?>
