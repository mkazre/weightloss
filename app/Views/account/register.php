<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="auth-wrap">
  <div class="auth-form">
    <h1 style="font-size:30px">Create your account</h1>
    <p class="muted">Takes a minute. Business details are optional — add them for VAT invoices and 30-day terms.</p>
    <form action="<?= site_url('account/register') ?>" method="post">
      <?= csrf_field() ?>
      <div class="form-row">
        <div class="field"><label for="r-fn">First name <span class="req">*</span></label><input id="r-fn" class="input" name="first_name" value="<?= esc(old('first_name'), 'attr') ?>" required autocomplete="given-name"></div>
        <div class="field"><label for="r-ln">Last name <span class="req">*</span></label><input id="r-ln" class="input" name="last_name" value="<?= esc(old('last_name'), 'attr') ?>" required autocomplete="family-name"></div>
      </div>
      <div class="form-row">
        <div class="field"><label for="r-email">Email <span class="req">*</span></label><input id="r-email" class="input" type="email" name="email" value="<?= esc(old('email'), 'attr') ?>" required autocomplete="email"></div>
        <div class="field"><label for="r-phone">Mobile</label><input id="r-phone" class="input" type="tel" name="phone" value="<?= esc(old('phone'), 'attr') ?>" autocomplete="tel"></div>
      </div>
      <div class="form-row">
        <div class="field"><label for="r-co">Company</label><input id="r-co" class="input" name="company" value="<?= esc(old('company'), 'attr') ?>" autocomplete="organization"></div>
        <div class="field"><label for="r-vat">VAT number</label><input id="r-vat" class="input" name="vat_number" value="<?= esc(old('vat_number'), 'attr') ?>" placeholder="4xxxxxxxxx"></div>
      </div>
      <div class="form-row">
        <div class="field"><label for="r-pw">Password <span class="req">*</span></label><input id="r-pw" class="input" type="password" name="password" required minlength="8" autocomplete="new-password"><span class="hint">8+ characters with a letter and a number.</span></div>
        <div class="field"><label for="r-pw2">Confirm password <span class="req">*</span></label><input id="r-pw2" class="input" type="password" name="password_confirm" required autocomplete="new-password"></div>
      </div>
      <label class="check"><input type="checkbox" name="apply_account" value="1" <?= old('apply_account') ? 'checked' : '' ?>> Apply for a 30-day business account (pay on invoice)</label>
      <label class="check"><input type="checkbox" name="marketing" value="1" <?= old('marketing') ? 'checked' : '' ?>> Email me product news and offers</label>
      <button class="btn btn-primary btn-lg btn-block" type="submit">Create account</button>
      <p class="xs muted mt-2">By creating an account you agree to our <a href="<?= site_url('terms') ?>">terms</a> and <a href="<?= site_url('privacy') ?>">privacy policy</a>.</p>
    </form>
    <p class="text-center small">Already registered? <a href="<?= site_url('account/login') ?>"><strong>Sign in</strong></a></p>
  </div>
  <div class="auth-side">
    <h2>Built for businesses</h2>
    <ul>
      <li><?= icon('percent', 18) ?> Automatic volume pricing on every order</li>
      <li><?= icon('credit-card', 18) ?> 30-day terms with credit limit for approved accounts</li>
      <li><?= icon('list', 18) ?> Saved order lists</li>
      <li><?= icon('file', 18) ?> Invoices in one place</li>
    </ul>
  </div>
</div>
<?= $this->endSection() ?>
