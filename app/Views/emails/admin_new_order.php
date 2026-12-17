<h2 style="color:#0B4EA2;margin:0 0 8px">New order <?= esc($order['order_number']) ?></h2>
<p><strong><?= esc($order['first_name'] . ' ' . $order['last_name']) ?></strong><?= $order['company'] ? ' (' . esc($order['company']) . ')' : '' ?> · <?= esc($order['email']) ?> · <?= esc($order['phone']) ?><br>
Payment: <?= esc(payment_methods()[$order['payment_method']] ?? $order['payment_method']) ?> · <?= $order['delivery_method'] === 'collect' ? 'Collection' : 'Delivery to ' . esc($order['ship_city'] . ', ' . $order['ship_province']) ?><?= $order['po_number'] ? ' · PO ' . esc($order['po_number']) : '' ?></p>
<?= view('emails/_items', ['items' => $items]) ?>
<p style="text-align:right"><strong style="font-size:18px">Total <?= money($order['grand_total']) ?></strong></p>
<?php if ($order['customer_notes']): ?><p><em>Customer note:</em> <?= esc($order['customer_notes']) ?></p><?php endif ?>
<?= view('emails/_button', ['url' => site_url('admin/orders/' . $order['id']), 'label' => 'Open in admin']) ?>
