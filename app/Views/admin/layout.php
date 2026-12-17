<?php
$u   = auth_user();
$seg = service('uri')->getSegment(2) ?: 'dashboard';
$db  = db_connect();
$badges = [
    'orders'   => $db->table('orders')->whereIn('status', ['pending', 'processing', 'awaiting_payment'])->countAllResults(),
    'quotes'   => $db->table('quotes')->where('status', 'new')->countAllResults(),
    'reviews'  => $db->table('reviews')->where('status', 'pending')->countAllResults(),
    'messages' => $db->table('contact_submissions')->where('is_read', 0)->countAllResults(),
    'customers' => $db->table('users')->where('account_status', 'pending')->countAllResults(),
];
$nav = [
    'Overview' => ['dashboard' => ['grid', 'Dashboard', ''], 'reports' => ['chart', 'Reports', 'reports']],
    'Sales'    => ['orders' => ['package-check', 'Orders', 'orders'], 'quotes' => ['clipboard', 'Quotes', 'quotes'], 'customers' => ['users', 'Customers', 'customers'], 'coupons' => ['tag', 'Coupons', 'coupons']],
    'Catalogue' => ['products' => ['box', 'Products', 'products'], 'categories' => ['list', 'Categories', 'categories'], 'bulk-pricing' => ['percent', 'Bulk & bundles', 'bulk-pricing'], 'inventory' => ['droplet', 'Inventory', 'inventory'], 'reviews' => ['star', 'Reviews', 'reviews']],
    'Engage'   => ['messages' => ['inbox', 'Messages', 'messages'], 'subscribers' => ['mail', 'Subscribers', 'subscribers']],
    'Store'    => ['shipping' => ['truck', 'Shipping zones', 'shipping']],
];
if (\App\Libraries\Auth::isAdmin()) {
    $nav['Store'] += ['settings' => ['settings', 'Settings', 'settings'], 'staff' => ['user', 'Staff', 'staff'], 'import' => ['upload', 'Woo import', 'import'], 'activity' => ['activity', 'Activity log', 'activity']];
}
?>
<!doctype html>
<html lang="en-ZA">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= esc($title ?? 'Admin') ?> · <?= esc(setting('store_name')) ?> Admin</title>
  <meta name="robots" content="noindex, nofollow">
  <meta name="base-url" content="<?= base_url() ?>"><meta name="csrf-name" content="<?= csrf_token() ?>"><meta name="csrf-hash" content="<?= csrf_hash() ?>">
  <link rel="icon" href="<?= base_url('assets/img/logo.png') ?>">
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@500;600;700&family=Public+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= asset('assets/css/store.css') ?>">
  <link rel="stylesheet" href="<?= asset('assets/css/admin.css') ?>">
</head>
<body class="admin">
<div class="adm">
  <aside class="adm-side" id="adm-side">
    <a href="<?= site_url('admin') ?>" class="adm-brand"><img src="<?= base_url('assets/img/logo.png') ?>" alt=""><div><strong><?= esc(setting('store_name')) ?></strong><small>Commerce admin</small></div></a>
    <nav class="adm-nav">
      <?php foreach ($nav as $grp => $items): ?>
        <div class="grp"><?= $grp ?></div>
        <?php foreach ($items as $key => [$ic, $label, $path]): ?>
          <a href="<?= site_url('admin' . ($path ? '/' . $path : '')) ?>" class="<?= $seg === $key ? 'on' : '' ?>"><?= icon($ic, 17) ?> <?= $label ?><?php if (! empty($badges[$key])): ?><span class="cnt"><?= $badges[$key] ?></span><?php endif ?></a>
        <?php endforeach ?>
      <?php endforeach ?>
    </nav>
    <div class="adm-side-foot">
      <a href="<?= site_url('/') ?>" target="_blank"><?= icon('external', 15) ?> View store</a>
      <a href="<?= site_url('admin/logout') ?>"><?= icon('logout', 15) ?> Sign out</a>
    </div>
  </aside>
  <div class="adm-main">
    <header class="adm-top">
      <button class="btn btn-ghost btn-icon adm-toggle" onclick="document.getElementById('adm-side').classList.toggle('open')" aria-label="Menu"><?= icon('menu', 20) ?></button>
      <h1><?= esc($title ?? 'Dashboard') ?></h1>
      <div class="sp"></div>
      <form class="search" action="<?= site_url('admin/orders') ?>" method="get"><?= icon('search', 15) ?><input class="input" name="q" placeholder="Search orders, customers, emails…" aria-label="Search orders"></form>
      <div class="adm-user"><span class="avatar"><?= esc(strtoupper(mb_substr($u['first_name'], 0, 1) . mb_substr((string) $u['last_name'], 0, 1))) ?></span><div><strong><?= esc($u['first_name']) ?></strong><div class="xs muted"><?= ucfirst($u['role']) ?></div></div></div>
    </header>
    <div class="adm-body">
      <?= flash() ?>
      <?= $this->renderSection('content') ?>
    </div>
  </div>
</div>
<script>
document.addEventListener('submit', function (e) { var f = e.target.closest('form[data-confirm]'); if (f && !confirm(f.dataset.confirm)) e.preventDefault(); }, true);
document.querySelectorAll('[data-autosubmit]').forEach(function (el) { el.addEventListener('change', function () { el.form.submit(); }); });
</script>
<?= $this->renderSection('scripts') ?>
</body>
</html>
