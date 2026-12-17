<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="container account-layout">
  <?= view('account/_nav') ?>
  <div>
    <h1 style="font-size:30px">Hello, <?= esc($user['first_name']) ?></h1>
    <p class="muted">Manage orders, saved lists and your business account.</p>
    <div class="kpis">
      <div class="kpi"><div class="n"><?= $stats['orders'] ?></div><div class="l">Orders placed</div></div>
      <div class="kpi"><div class="n"><?= money($stats['spent'], false) ?></div><div class="l">Total spend</div></div>
      <div class="kpi"><div class="n"><?= $stats['lists'] ?></div><div class="l">Saved lists</div></div>
      <div class="kpi"><div class="n"><?= $user['account_status'] === 'approved' ? money($stats['owing'], false) : '—' ?></div><div class="l">Account balance owing</div></div>
    </div>

    <?php if ($user['account_status'] === 'approved'): ?>
      <div class="alert alert-success"><?= icon('check-circle', 18) ?><div><strong>30-day business account active.</strong> Credit limit <?= (float) $user['credit_limit'] > 0 ? money($user['credit_limit'], false) . ' · available ' . money(max(0, $user['credit_limit'] - $stats['owing']), false) : 'on request' ?>. Choose “Pay on account” at checkout.</div></div>
    <?php elseif ($user['account_status'] === 'pending'): ?>
      <div class="alert alert-info"><?= icon('clock', 18) ?><div>Your business account application is being reviewed. We'll email you once it's approved.</div></div>
    <?php else: ?>
      <div class="card-tint flex between flex-wrap mb-3">
        <div><strong style="color:var(--brand)">Get 30-day payment terms</strong><div class="small muted">Approved businesses order on account and pay monthly.</div></div>
        <form action="<?= site_url('account/apply-account') ?>" method="post"><?= csrf_field() ?><button class="btn btn-primary" type="submit">Apply now</button></form>
      </div>
    <?php endif ?>

    <div class="flex between mt-3 mb-2"><h3 class="mb-0">Recent orders</h3><a href="<?= site_url('account/orders') ?>" class="link-arrow">All orders <?= icon('arrow-right', 14) ?></a></div>
    <?= view('account/_orders_table', ['orders' => $orders]) ?>

    <div class="grid grid-3 mt-4">
      <a class="tool-card" href="<?= site_url('quick-order') ?>"><span class="ic"><?= icon('list', 20) ?></span><h3>Quick order pad</h3><p>Restock everything in one screen.</p></a>
      <a class="tool-card" href="<?= site_url('account/lists') ?>"><span class="ic"><?= icon('repeat', 20) ?></span><h3>Saved lists</h3><p>Reorder your usual basket.</p></a>
      <a class="tool-card" href="<?= site_url('safe-use') ?>"><span class="ic"><?= icon('shield', 20) ?></span><h3>Safe use &amp; storage</h3><p>Handling pens, vials and needles.</p></a>
    </div>
  </div>
</div>
<?= $this->endSection() ?>
