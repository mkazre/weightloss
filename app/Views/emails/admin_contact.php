<h2 style="color:#0B4EA2;margin:0 0 8px">Website enquiry: <?= esc($c['topic'] ?? 'General') ?></h2>
<p><strong><?= esc($c['name']) ?></strong><?= ! empty($c['company']) ? ' · ' . esc($c['company']) : '' ?><br><?= esc($c['email']) ?><?= ! empty($c['phone']) ? ' · ' . esc($c['phone']) : '' ?></p>
<p style="background:#F3F8FF;border-radius:10px;padding:14px"><?= nl2br(esc($c['message'])) ?></p>
<?= view('emails/_button', ['url' => site_url('admin/messages'), 'label' => 'Open inbox']) ?>
