<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title><?= esc($subject) ?></title></head>
<body style="margin:0;background:#F1F5F9;font-family:'Public Sans',Arial,sans-serif;color:#0F172A">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F1F5F9;padding:24px 12px"><tr><td align="center">
<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#fff;border-radius:14px;overflow:hidden">
<tr><td style="background:#0B4EA2;padding:20px 28px"><img src="<?= base_url('assets/img/logo.png') ?>" alt="<?= esc(setting('store_name')) ?>" height="48" style="background:#fff;border-radius:8px;padding:4px 8px"></td></tr>
<tr><td style="padding:28px;font-size:15px;line-height:1.6"><?= $content ?></td></tr>
<tr><td style="background:#F3F8FF;padding:18px 28px;font-size:12px;color:#64748B;border-top:3px solid #D6203A">
<?= esc(setting('store_name')) ?> · <?= esc(setting('store_phone')) ?> · <a href="mailto:<?= esc(setting('store_email')) ?>" style="color:#0B4EA2"><?= esc(setting('store_email')) ?></a><br><?= esc(setting('store_address')) ?>
</td></tr></table></td></tr></table></body></html>
