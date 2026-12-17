<h2 style="color:#0B4EA2;margin:0 0 8px">Welcome to <?= esc(setting('store_name')) ?>, <?= esc($user['first_name']) ?></h2>
<p>Your account is ready. You can now reorder in one click, save order lists for each site, keep an address book and download VAT invoices.</p>
<?php if ($user['account_status'] === 'pending'): ?><p>We've received your application for a 30-day business account and will be in touch within 2 business days.</p><?php endif ?>
<?= view('emails/_button', ['url' => site_url('account'), 'label' => 'Go to my account']) ?>
