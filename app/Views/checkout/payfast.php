<!doctype html>
<html lang="en-ZA">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Redirecting to secure payment…</title>
  <meta name="robots" content="noindex">
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@600;700&family=Public+Sans:wght@400;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= asset('assets/css/store.css') ?>">
</head>
<body style="display:flex;align-items:center;justify-content:center;background:var(--surface)">
  <div class="card text-center" style="max-width:460px;margin:24px">
    <img src="<?= base_url('assets/img/logo.png') ?>" alt="<?= esc(setting('store_name'), 'attr') ?>" style="height:60px;margin:0 auto 16px">
    <h2 style="font-size:22px">Taking you to PayFast…</h2>
    <p class="muted">Order <strong><?= esc($order['order_number']) ?></strong> · <?= money($order['grand_total']) ?></p>
    <?php if ($sandbox): ?><div class="alert alert-warn" style="text-align:left"><?= icon('alert', 18) ?><div>PayFast <strong>sandbox</strong> mode — no real money will be taken. Switch to live in Admin › Settings.</div></div><?php endif ?>
    <form id="pf" action="<?= esc($action, 'attr') ?>" method="post">
      <?php foreach ($fields as $k => $val): ?><input type="hidden" name="<?= esc($k, 'attr') ?>" value="<?= esc($val, 'attr') ?>"><?php endforeach ?>
      <button class="btn btn-primary btn-block" type="submit"><?= icon('lock', 16) ?> Continue to secure payment</button>
    </form>
    <p class="xs muted mt-2">You'll be redirected automatically. Your card details are entered on PayFast, never on our site.</p>
  </div>
  <script>setTimeout(function () { document.getElementById('pf').submit(); }, 1200);</script>
</body>
</html>
