<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="container-md" style="padding-bottom:72px">
  <div class="page-head">
    <?= view('partials/crumbs', ['items' => ['Contact' => null]]) ?>
    <h1>Get in touch</h1>
    <p>Ask about a product or an order and we'll reply by email. We can't give medical advice, so please speak to a healthcare professional about dosing or suitability.</p>
  </div>
  <div class="grid grid-2" style="gap:40px;align-items:start">
    <div>
      <?php if (session()->getFlashdata('contact_done')): ?>
        <div class="card text-center" style="padding:40px">
          <div class="empty" style="padding:0"><div class="ic" style="background:var(--ok-50);color:var(--ok)"><?= icon('check', 28) ?></div>
          <h3>Message received</h3><p>We'll be in touch shortly. Need it faster? Call <a href="tel:<?= esc(preg_replace('/[^\d+]/', '', setting('store_phone')), 'attr') ?>"><?= esc(setting('store_phone')) ?></a>.</p></div>
        </div>
      <?php else: ?>
        <form action="<?= site_url('contact') ?>" method="post" class="card">
          <?= csrf_field() ?>
          <input type="text" name="website" class="hp-field" tabindex="-1" autocomplete="off" aria-hidden="true">
          <div class="form-row">
            <div class="field"><label for="c-name">Full name <span class="req">*</span></label><input id="c-name" class="input" name="name" value="<?= esc(old('name', auth_user() ? auth_user()['first_name'] . ' ' . auth_user()['last_name'] : ''), 'attr') ?>" required></div>
            <div class="field"><label for="c-email">Email <span class="req">*</span></label><input id="c-email" class="input" type="email" name="email" value="<?= esc(old('email', auth_user()['email'] ?? ''), 'attr') ?>" required></div>
          </div>
          <div class="form-row">
            <div class="field"><label for="c-phone">Phone</label><input id="c-phone" class="input" type="tel" name="phone" value="<?= esc(old('phone', auth_user()['phone'] ?? ''), 'attr') ?>"></div>
            <div class="field"><label for="c-company">Company</label><input id="c-company" class="input" name="company" value="<?= esc(old('company', auth_user()['company'] ?? ''), 'attr') ?>"></div>
          </div>
          <div class="field"><label for="c-topic">What's it about?</label>
            <select id="c-topic" class="select" name="topic">
              <?php foreach ($topics as $t): ?><option <?= old('topic', $topic) === $t ? 'selected' : '' ?>><?= esc($t) ?></option><?php endforeach ?>
            </select>
          </div>
          <div class="field"><label for="c-msg">How can we help? <span class="req">*</span></label><textarea id="c-msg" class="textarea" name="message" rows="5" required minlength="10" placeholder="Tell us about your site, the products you use now and roughly how much per month."><?= esc(old('message')) ?></textarea></div>
          <button class="btn btn-primary" type="submit"><?= icon('mail', 16) ?> Send message</button>
          <p class="xs muted mt-2 mb-0">We use your details only to respond to this enquiry. See our <a href="<?= site_url('privacy') ?>">privacy policy</a>.</p>
        </form>
      <?php endif ?>
    </div>
    <aside class="card-tint">
      <h3>Contact details</h3>
      <ul class="footer-contact" style="list-style:none;padding:0;display:flex;flex-direction:column;gap:14px;color:var(--ink-2)">
        <li><?= icon('map-pin', 18) ?><div><strong>Address</strong><br><?= esc(setting('store_address')) ?></div></li>
        <li><?= icon('phone', 18) ?><div><strong>Phone</strong><br><a href="tel:<?= esc(preg_replace('/[^\d+]/', '', setting('store_phone')), 'attr') ?>"><?= esc(setting('store_phone')) ?></a></div></li>
        <li><?= icon('mail', 18) ?><div><strong>Email</strong><br><a href="mailto:<?= esc(setting('store_email'), 'attr') ?>"><?= esc(setting('store_email')) ?></a></div></li>
        <li><?= icon('clock', 18) ?><div><strong>Hours</strong><br><?= esc(setting('store_hours')) ?></div></li>
      </ul>
      <?php if ($map = setting('map_embed_url')): ?>
        <iframe src="<?= esc($map, 'attr') ?>" style="width:100%;aspect-ratio:4/3;border:0;border-radius:12px;margin-top:16px" loading="lazy" title="Map" referrerpolicy="no-referrer-when-downgrade"></iframe>
      <?php else: ?>
        <a class="btn btn-outline btn-block mt-2" target="_blank" rel="noopener" href="https://www.google.com/maps/search/?api=1&query=<?= urlencode(setting('store_address')) ?>"><?= icon('map-pin', 16) ?> Open in Google Maps</a>
      <?php endif ?>
      <hr>
      <div class="stack small">
        <a class="link-arrow" href="<?= site_url('quote') ?>">Request a formal quote <?= icon('arrow-right', 14) ?></a>
        <a class="link-arrow" href="<?= site_url('track') ?>">Track an existing order <?= icon('arrow-right', 14) ?></a>
        <a class="link-arrow" href="<?= site_url('faq') ?>">Read the FAQ <?= icon('arrow-right', 14) ?></a>
      </div>
    </aside>
  </div>
</div>
<?= $this->endSection() ?>
