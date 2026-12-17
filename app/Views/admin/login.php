<!doctype html>
<html lang="en-ZA">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin sign in · <?= esc(setting('store_name')) ?></title>
  <meta name="robots" content="noindex, nofollow">
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@600;700&family=Public+Sans:wght@400;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= asset('assets/css/store.css') ?>"><link rel="stylesheet" href="<?= asset('assets/css/admin.css') ?>">
</head>
<body class="admin">
<div class="login-wrap">
  <form class="login-card" action="<?= site_url('admin/login') ?>" method="post">
    <?= csrf_field() ?>
    <img src="<?= base_url('assets/img/logo.png') ?>" alt="<?= esc(setting('store_name'), 'attr') ?>" style="height:64px;margin:0 auto 12px">
    <h2 class="text-center" style="font-size:22px">Commerce admin</h2>
    <p class="text-center muted small">Sign in with your staff account.</p>
    <?= flash() ?>
    <div class="field"><label for="a-email">Email</label><input id="a-email" class="input" type="email" name="email" value="<?= esc(old('email'), 'attr') ?>" required autofocus autocomplete="username"></div>
    <div class="field"><label for="a-pass">Password</label><input id="a-pass" class="input" type="password" name="password" required autocomplete="current-password"></div>
    <button class="btn btn-primary btn-block btn-lg" type="submit"><?= icon('lock', 16) ?> Sign in</button>
    <p class="text-center xs muted mt-2"><a href="<?= site_url('/') ?>">← Back to store</a></p>
  </form>
</div>
</body>
</html>
