<h2 style="color:#0B4EA2;margin:0 0 8px">Thanks, <?= esc($c['name']) ?> — we've got your message</h2>
<p>A member of our team will respond within one business day. For anything urgent, call us on <?= esc(setting('store_phone')) ?>.</p>
<p style="color:#64748B;font-size:13px;background:#F8FAFC;padding:12px;border-radius:8px">Your message: <?= nl2br(esc($c['message'])) ?></p>
