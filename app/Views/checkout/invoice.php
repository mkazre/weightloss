<?php /** Printable South African tax invoice (SARS s20 VAT Act fields). */
$isPaid = $order['payment_status'] === 'paid'; ?>
<!doctype html>
<html lang="en-ZA">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Tax invoice <?= esc($order['order_number']) ?></title>
  <meta name="robots" content="noindex">
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@600;700&family=Public+Sans:wght@400;600;700&display=swap" rel="stylesheet">
  <style>
    *{box-sizing:border-box} body{font-family:'Public Sans',sans-serif;color:#0F172A;background:#F1F5F9;margin:0;font-size:13px}
    .sheet{max-width:820px;margin:24px auto;background:#fff;padding:48px;border-radius:12px;box-shadow:0 8px 24px rgba(15,23,42,.08)}
    h1{font-family:Outfit,sans-serif;color:#0B4EA2;margin:0;font-size:28px} .muted{color:#64748B}
    .top{display:flex;justify-content:space-between;gap:24px;border-bottom:3px solid #D6203A;padding-bottom:20px;margin-bottom:24px}
    .top img{height:70px} .meta td{padding:2px 0 2px 16px} .meta td:first-child{color:#64748B;padding-left:0}
    .cols{display:grid;grid-template-columns:1fr 1fr;gap:24px;margin-bottom:24px} h4{margin:0 0 6px;font-size:11px;text-transform:uppercase;letter-spacing:.08em;color:#64748B}
    table.items{width:100%;border-collapse:collapse} .items th{text-align:left;background:#0B4EA2;color:#fff;padding:9px 10px;font-size:11px;text-transform:uppercase;letter-spacing:.05em}
    .items td{padding:9px 10px;border-bottom:1px solid #E2E8F0} .r{text-align:right}
    .totals{width:300px;margin:16px 0 0 auto} .totals td{padding:5px 0} .totals .g td{font-family:Outfit;font-size:18px;color:#0B4EA2;border-top:2px solid #0B4EA2;padding-top:10px;font-weight:700}
    .stamp{display:inline-block;border:2px solid;border-radius:6px;padding:4px 10px;font-weight:700;letter-spacing:.1em;font-size:12px}
    .paid{color:#15803D} .due{color:#B45309} .foot{margin-top:32px;padding-top:16px;border-top:1px solid #E2E8F0;font-size:11.5px;color:#64748B;white-space:pre-line}
    .bar{max-width:820px;margin:16px auto 0;display:flex;justify-content:flex-end;gap:8px} .bar button{font:600 14px 'Public Sans';background:#0B4EA2;color:#fff;border:0;border-radius:8px;padding:10px 18px;cursor:pointer}
    @media print{body{background:#fff}.sheet{box-shadow:none;margin:0;padding:24px}.bar{display:none}}
    @media(max-width:640px){.sheet{padding:20px}.cols,.top{grid-template-columns:1fr;flex-direction:column}}
  </style>
</head>
<body>
<div class="bar"><button onclick="window.print()">Print / Save as PDF</button></div>
<div class="sheet">
  <div class="top">
    <div>
      <img src="<?= base_url('assets/img/logo.png') ?>" alt="<?= esc(setting('store_name'), 'attr') ?>">
      <div style="margin-top:10px"><strong><?= esc(setting('store_name')) ?></strong><br><span class="muted"><?= esc(setting('store_address')) ?><br><?= esc(setting('store_phone')) ?> · <?= esc(setting('store_email')) ?>
      <?php if (setting('company_vat_number')): ?><br>VAT no: <?= esc(setting('company_vat_number')) ?><?php endif ?><?php if (setting('company_reg')): ?> · Reg: <?= esc(setting('company_reg')) ?><?php endif ?></span></div>
    </div>
    <div style="text-align:right">
      <h1>TAX INVOICE</h1>
      <table class="meta" style="margin-left:auto;margin-top:8px">
        <tr><td>Invoice no</td><td><strong><?= esc($order['order_number']) ?></strong></td></tr>
        <tr><td>Date</td><td><?= fmt_date($order['created_at']) ?></td></tr>
        <?php if ($order['po_number']): ?><tr><td>PO number</td><td><?= esc($order['po_number']) ?></td></tr><?php endif ?>
        <tr><td>Payment</td><td><?= esc(payment_methods()[$order['payment_method']] ?? $order['payment_method']) ?></td></tr>
      </table>
      <div style="margin-top:10px"><span class="stamp <?= $isPaid ? 'paid' : 'due' ?>"><?= $isPaid ? 'PAID' : ($order['payment_method'] === 'account' ? 'DUE IN 30 DAYS' : 'PAYMENT DUE') ?></span></div>
    </div>
  </div>
  <div class="cols">
    <div><h4>Bill to</h4><strong><?= esc(trim($order['first_name'] . ' ' . $order['last_name'])) ?></strong><?= $order['company'] ? '<br>' . esc($order['company']) : '' ?><?= $order['vat_number'] ? '<br>VAT no: ' . esc($order['vat_number']) : '' ?><br><?= esc($order['email']) ?><br><?= esc($order['phone']) ?></div>
    <div><h4><?= $order['delivery_method'] === 'collect' ? 'Collection' : 'Deliver to' ?></h4>
      <?php if ($order['delivery_method'] === 'collect'): ?>Customer collection<br><span class="muted"><?= esc(setting('collect_address')) ?></span>
      <?php else: ?><?= esc($order['ship_line1']) ?><?= $order['ship_line2'] ? '<br>' . esc($order['ship_line2']) : '' ?><br><?= esc($order['ship_city']) ?>, <?= esc($order['ship_province']) ?><br><?= esc($order['ship_postal_code']) ?><?php endif ?>
    </div>
  </div>
  <table class="items">
    <thead><tr><th>Description</th><th>SKU</th><th class="r">Qty</th><th class="r">Unit price</th><th class="r">Amount</th></tr></thead>
    <tbody>
    <?php foreach ($items as $it): ?>
      <tr><td><strong><?= esc($it['product_name']) ?></strong><br><span class="muted"><?= esc($it['variant_label']) ?></span><?= $it['line_discount'] > 0 ? '<br><span class="muted">Volume discount −' . money($it['line_discount']) . '</span>' : '' ?></td>
      <td><?= esc($it['sku']) ?></td><td class="r"><?= $it['qty'] ?></td><td class="r"><?= money($it['unit_price']) ?></td><td class="r"><?= money($it['line_total']) ?></td></tr>
    <?php endforeach ?>
    </tbody>
  </table>
  <table class="totals">
    <tr><td>Subtotal</td><td class="r"><?= money($order['subtotal'] - $order['volume_discount']) ?></td></tr>
    <?php if ($order['discount_total'] > 0): ?><tr><td>Discount (<?= esc($order['coupon_code']) ?>)</td><td class="r">−<?= money($order['discount_total']) ?></td></tr><?php endif ?>
    <tr><td>Delivery</td><td class="r"><?= money($order['shipping_total']) ?></td></tr>
    <tr><td>Total excl. VAT</td><td class="r"><?= money($order['grand_total'] - $order['vat_total']) ?></td></tr>
    <tr><td>VAT @ <?= (float) setting('vat_rate', 15) ?>%</td><td class="r"><?= money($order['vat_total']) ?></td></tr>
    <tr class="g"><td>Total (ZAR)</td><td class="r"><?= money($order['grand_total']) ?></td></tr>
  </table>
  <?php if (! $isPaid && $order['payment_method'] !== 'payfast'): ?><div class="foot"><strong>Banking details</strong>
<?= esc(setting('bank_details')) ?></div><?php endif ?>
  <div class="foot">Thank you for your business. Goods remain the property of <?= esc(setting('store_name')) ?> until paid in full.</div>
</div>
</body>
</html>
