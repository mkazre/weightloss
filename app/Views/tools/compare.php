<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="container" style="padding-bottom:72px">
  <div class="page-head">
    <?= view('partials/crumbs', ['items' => ['Compare' => null]]) ?>
    <h1>Compare products</h1>
    <p>Side-by-side comparison of up to <?= \App\Libraries\Browsing::COMPARE_MAX ?> products.</p>
  </div>
  <?php if (! $products): ?>
    <div class="empty"><div class="ic"><?= icon('compare', 28) ?></div><h3>Nothing to compare yet</h3><p>Use the compare icon on any product card to add it here.</p><a href="<?= site_url('shop') ?>" class="btn btn-primary">Browse products</a></div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="compare-table">
        <tr><th></th><?php foreach ($products as $p): ?><td><?= product_img($p['image_path'], $p['name']) ?><a href="<?= $p['url'] ?>" class="pcard-name" style="display:block;margin-top:10px"><?= esc($p['name']) ?></a>
          <form action="<?= site_url('compare/toggle') ?>" method="post" class="mt-1"><?= csrf_field() ?><input type="hidden" name="product_id" value="<?= $p['id'] ?>"><button class="btn btn-ghost btn-xs" type="submit"><?= icon('x', 13) ?> Remove</button></form></td><?php endforeach ?></tr>
        <tr><th>Category</th><?php foreach ($products as $p): ?><td><?= esc($p['category_name']) ?></td><?php endforeach ?></tr>
        <tr><th>Price</th><?php foreach ($products as $p): ?><td><strong class="price" style="font-size:16px"><?= esc($p['from_label']) ?></strong></td><?php endforeach ?></tr>
        <tr><th>Rating</th><?php foreach ($products as $p): ?><td><?= $p['rating_count'] ? stars($p['rating_avg']) . ' ' . $p['rating_avg'] : '<span class="muted">No reviews yet</span>' ?></td><?php endforeach ?></tr>
        <tr><th>Availability</th><?php foreach ($products as $p): ?><td><?= $p['in_stock'] ? '<span class="pill">In stock</span>' : '<span class="stock-out">Out of stock</span>' ?></td><?php endforeach ?></tr>
        <tr><th>Description</th><?php foreach ($products as $p): ?><td class="small"><?= esc($p['short_description']) ?></td><?php endforeach ?></tr>
        <tr><th></th><?php foreach ($products as $p): ?><td><a class="btn btn-primary btn-sm" href="<?= $p['url'] ?>">View product</a></td><?php endforeach ?></tr>
      </table>
    </div>
  <?php endif ?>
</div>
<?= $this->endSection() ?>
