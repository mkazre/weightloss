<h2 style="color:#0B4EA2;margin:0 0 8px">Your business account is approved</h2>
<p>Hi <?= esc($user['first_name']) ?>, you can now choose <strong>Pay on account</strong> at checkout<?= (float) $user['credit_limit'] > 0 ? ' up to a credit limit of ' . money($user['credit_limit']) : '' ?>. Invoices are payable within 30 days.</p>
<?= view('emails/_button', ['url' => site_url('shop'), 'label' => 'Start ordering']) ?>
