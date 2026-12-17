<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="container account-layout">
  <?= view('account/_nav') ?>
  <div>
    <h1 style="font-size:30px">Saved order lists</h1>
    <p class="muted">Save the products you buy often, then add them all to your cart at once.</p>
    <form action="<?= site_url('account/lists') ?>" method="post" class="input-group mb-3" style="max-width:480px">
      <?= csrf_field() ?><input class="input" name="name" placeholder="New list, e.g. Sandton branch – monthly" required><button class="btn btn-primary" type="submit"><?= icon('plus', 16) ?> Create</button>
    </form>
    <?php if (! $lists): ?>
      <div class="empty card"><div class="ic"><?= icon('list', 26) ?></div><h3>No lists yet</h3><p>Tip: fill your cart, then click “Save as list” on the cart page.</p></div>
    <?php else: ?>
      <div class="grid grid-2">
        <?php foreach ($lists as $l): ?>
          <div class="card">
            <div class="flex between"><a href="<?= site_url('account/lists/' . $l['id']) ?>"><h3 class="mb-0"><?= esc($l['name']) ?></h3></a><span class="pill"><?= (int) $l['item_count'] ?> items</span></div>
            <div class="small muted mt-1">Updated <?= time_ago($l['updated_at']) ?></div>
            <div class="flex mt-2">
              <form action="<?= site_url('account/lists/' . $l['id'] . '/to-cart') ?>" method="post"><?= csrf_field() ?><button class="btn btn-primary btn-sm" type="submit"><?= icon('cart', 15) ?> Add all to cart</button></form>
              <a class="btn btn-ghost btn-sm" href="<?= site_url('account/lists/' . $l['id']) ?>">Edit</a>
            </div>
          </div>
        <?php endforeach ?>
      </div>
    <?php endif ?>
  </div>
</div>
<?= $this->endSection() ?>
