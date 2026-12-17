<h2 style="color:#0B4EA2;margin:0 0 8px">Business account application</h2>
<p><strong><?= esc($user['company'] ?: '(no company)') ?></strong><br><?= esc($user['first_name'] . ' ' . $user['last_name']) ?> · <?= esc($user['email']) ?> · <?= esc($user['phone']) ?><br>VAT: <?= esc($user['vat_number'] ?: '—') ?></p>
<?= view('emails/_button', ['url' => site_url('admin/customers/' . $user['id']), 'label' => 'Review application']) ?>
