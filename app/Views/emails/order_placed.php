<h2 style="color:#0B4EA2;margin:0 0 8px">Thanks for your order, <?= esc($order['first_name']) ?>!</h2>
<p>We've received order <strong><?= esc($order['order_number']) ?></strong> placed on <?= fmt_date($order['created_at'], 'j M Y H:i') ?>.</p>
<?= view('emails/_items', ['items' => $items]) ?>
<p style="text-align:right;font-size:14px">Delivery: <?= money($order['shipping_total']) ?><br><strong style="font-size:18px;color:#0B4EA2">Total: <?= money($order['grand_total']) ?></strong><br><span style="color:#64748B">Includes <?= money($order['vat_total']) ?> VAT</span></p>
<?php if ($order['payment_method'] === 'eft'): ?>
<div style="background:#FFFBEB;border:1px solid #FDE68A;border-radius:10px;padding:14px;white-space:pre-line"><strong>Please pay by EFT using reference <?= esc($order['order_number']) ?></strong>
<?= esc(setting('bank_details')) ?></div>
<?php endif ?>
<?= view('emails/_button', ['url' => site_url('order/' . $order['order_number'] . '/invoice?t=' . $order['guest_token']), 'label' => 'View tax invoice']) ?>
<p style="color:#64748B;font-size:13px">Track your order any time at <a href="<?= site_url('track') ?>"><?= site_url('track') ?></a>.</p>
