<h2 style="color:#0B4EA2;margin:0 0 8px">Your quote <?= esc($q['quote_number']) ?></h2>
<p>Hi <?= esc($q['name']) ?>, thank you for the opportunity to quote.</p>
<?php if ($items): ?><?= view('emails/_items', ['items' => $items]) ?><?php endif ?>
<p style="font-size:18px;color:#0B4EA2"><strong>Quoted total: <?= money($q['quoted_total'] ?? $q['subtotal']) ?></strong></p>
<?php if ($q['admin_notes']): ?><p style="background:#F3F8FF;border-radius:10px;padding:14px"><?= nl2br(esc($q['admin_notes'])) ?></p><?php endif ?>
<p>This quote is valid until <strong><?= fmt_date($q['valid_until']) ?></strong>. Reply to this email or call <?= esc(setting('store_phone')) ?> to accept.</p>
