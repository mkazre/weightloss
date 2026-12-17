<h2 style="color:#0B4EA2;margin:0 0 8px">Quote request <?= esc($q['quote_number']) ?></h2>
<p><strong><?= esc($q['name']) ?></strong><?= $q['company'] ? ' · ' . esc($q['company']) : '' ?> · <?= esc($q['email']) ?> · <?= esc($q['phone']) ?><?= $q['province'] ? ' · ' . esc($q['province']) : '' ?></p>
<?php if ($items): ?><?= view('emails/_items', ['items' => $items]) ?><p style="text-align:right">Indicative: <strong><?= money($q['subtotal']) ?></strong></p><?php endif ?>
<?php if ($q['message']): ?><p style="background:#F3F8FF;border-radius:10px;padding:14px"><?= nl2br(esc($q['message'])) ?></p><?php endif ?>
<?= view('emails/_button', ['url' => site_url('admin/quotes/' . $q['id']), 'label' => 'Prepare quote']) ?>
