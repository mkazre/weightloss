<h2 style="color:#0B4EA2;margin:0 0 8px">Reset your password</h2>
<p>Hi <?= esc($user['first_name']) ?>, click the button below to choose a new password. This link expires in 1 hour. If you didn't ask for this, you can ignore this email.</p>
<?= view('emails/_button', ['url' => $url, 'label' => 'Choose a new password']) ?>
