<?php $label = order_statuses()[$order['status']] ?? $order['status']; ?>
<h2 style="color:#0B4EA2;margin:0 0 8px">Order <?= esc($order['order_number']) ?>: <?= esc($label) ?></h2>
<p>Hi <?= esc($order['first_name']) ?>, your order status has been updated to <strong><?= esc($label) ?></strong>.</p>
<?php if ($note): ?><p style="background:#F3F8FF;border-radius:10px;padding:14px"><?= nl2br(esc($note)) ?></p><?php endif ?>
<?php if ($order['tracking_number']): ?><p>Courier: <strong><?= esc($order['courier']) ?></strong> · Waybill: <strong><?= esc($order['tracking_number']) ?></strong></p><?php endif ?>
<?= view('emails/_button', ['url' => site_url('track'), 'label' => 'Track your order']) ?>
