<h2 style="color:#0B4EA2;margin:0 0 8px">We've received your quote request</h2>
<p>Hi <?= esc($q['name']) ?>, thanks for request <strong><?= esc($q['quote_number']) ?></strong>. A sales consultant will send your formal quote within one business day.</p>
<?php if ($items): ?><?= view('emails/_items', ['items' => $items]) ?><?php endif ?>
