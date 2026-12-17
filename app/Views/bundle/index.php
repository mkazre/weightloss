<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php $maxPct = $tiers ? max(array_column($tiers, 'percent')) : 0; $user = auth_user(); ?>
<section class="page-hero">
  <div class="container" style="position:relative;z-index:1">
    <?= view('partials/crumbs', ['items' => ['Build a bundle' => null]]) ?>
    <div class="eyebrow"><?= icon('box', 14) ?> Bundle builder</div>
    <h1><?= esc(setting('bundle_headline', 'Build your own wellness bundle')) ?></h1>
    <p>Mix any products and sizes into one package. The more <em>different</em> products you add, the bigger the discount — up to <strong style="color:var(--accent)"><?= (float) $maxPct ?>% off</strong> the whole bundle.</p>
    <div class="bb-steps">
      <?php foreach ($tiers as $t): ?>
        <div class="bb-step"><strong><?= (float) $t['percent'] ?>% off</strong><span><?= (int) $t['min_items'] ?>+ different products</span></div>
      <?php endforeach ?>
      <div class="bb-step"><strong><?= icon('repeat', 20) ?></strong><span><?= $user ? 'Save your package and reorder in one click' : 'Sign in to save packages for reordering' ?></span></div>
    </div>
  </div>
</section>

<div class="container section">
  <div class="bb-layout">
    <div>
      <div class="flex flex-wrap mb-3" style="gap:8px" id="bb-filters">
        <button type="button" class="chip is-active" data-cat="0">All products</button>
        <?php foreach ($categories as $c): if (! (int) $c['product_count']) continue; ?>
          <button type="button" class="chip" data-cat="<?= $c['id'] ?>"><?= esc($c['name']) ?></button>
        <?php endforeach ?>
      </div>
      <div class="bb-grid" id="bb-grid">
        <?php foreach ($data as $d): ?>
          <article class="bb-card" data-pid="<?= $d['id'] ?>" data-cat="<?= $d['catId'] ?>">
            <span class="in-tag"><?= icon('check', 12) ?> In package</span>
            <a class="pcard-media" href="<?= esc($d['url'], 'attr') ?>" target="_blank" rel="noopener" tabindex="-1"><img src="<?= esc($d['img'], 'attr') ?>" alt="" loading="lazy" onerror="this.onerror=null;this.src='<?= base_url('assets/img/placeholder.svg') ?>'"></a>
            <div class="body">
              <div class="pcard-cat"><?= esc($d['cat']) ?></div>
              <strong style="color:var(--ink);font-family:var(--font-display);font-size:16px"><?= esc($d['name']) ?></strong>
              <label class="sr-only" for="opt-<?= $d['id'] ?>">Size</label>
              <select class="select" id="opt-<?= $d['id'] ?>" data-opt>
                <?php foreach ($d['opts'] as $o): ?><option value="<?= $o['id'] ?>" data-price="<?= $o['price'] ?>"><?= esc($o['label']) ?> — <?= money($o['price']) ?></option><?php endforeach ?>
              </select>
              <div class="row">
                <div class="qty sm"><button type="button" data-qty="down" aria-label="Fewer"><?= icon('minus', 14) ?></button><input type="number" value="<?= max(1, $d['min']) ?>" min="<?= max(1, $d['min']) ?>" step="<?= $d['step'] ?>" max="9999" data-q aria-label="Quantity"><button type="button" data-qty="up" aria-label="More"><?= icon('plus', 14) ?></button></div>
                <button type="button" class="btn btn-primary btn-sm" style="flex:1" data-add><?= icon('plus', 14) ?> Add</button>
              </div>
            </div>
          </article>
        <?php endforeach ?>
      </div>
      <?php if (! $data): ?><div class="empty"><h3>No products are available for bundles right now.</h3></div><?php endif ?>
    </div>

    <aside class="bb-panel" aria-label="Your package" aria-live="polite">
      <div class="hd">
        <label for="bb-name" class="xs" style="color:#CBD5E1;font-weight:600">Name your package</label>
        <input id="bb-name" class="input mt-1" maxlength="80" value="<?= esc($prefillName ?: 'My wellness bundle', 'attr') ?>">
        <div class="bb-meter" id="bb-meter"></div>
        <div class="small" id="bb-msg" style="color:#DCEBFF"></div>
      </div>
      <div class="bd" id="bb-lines"><div class="bb-empty"><?= icon('box', 26) ?><br>Your package is empty.<br>Pick at least <?= $minItems ?> different products to unlock bundle pricing.</div></div>
      <div class="ft">
        <div class="sum-row"><span>Items subtotal</span><span id="bb-sub">R0.00</span></div>
        <div class="sum-row discount"><span id="bb-disc-l">Bundle discount</span><span id="bb-disc">−R0.00</span></div>
        <div class="sum-row total" style="margin-top:8px"><span>Package total</span><span id="bb-total">R0.00</span></div>
        <button type="button" class="btn btn-primary btn-lg btn-block mt-2" id="bb-add" disabled><?= icon('cart', 17) ?> Add package to cart</button>
        <div class="flex mt-1" style="gap:8px">
          <?php if ($user): ?><button type="button" class="btn btn-soft btn-sm" style="flex:1" id="bb-save" disabled><?= icon('list', 14) ?> Save package</button>
          <?php else: ?><a class="btn btn-soft btn-sm" style="flex:1" href="<?= site_url('account/login?next=build-a-bundle') ?>"><?= icon('user', 14) ?> Sign in to save</a><?php endif ?>
          <button type="button" class="btn btn-ghost btn-sm" id="bb-clear">Clear</button>
        </div>
        <p class="sum-note">Prices incl. VAT. Final pricing is confirmed in your cart.</p>
      </div>
    </aside>
  </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function () {
  const TIERS = <?= json_encode($tiers) ?>, MIN = <?= (int) $minItems ?>, MAXL = <?= (int) $maxLines ?>;
  const DATA = <?= json_encode(array_column($data, null, 'id')) ?>;
  const PREFILL = <?= json_encode($prefill) ?>;
  const $ = (s, r = document) => r.querySelector(s), $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const R = (n) => 'R' + n.toLocaleString('en-ZA', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  const esc = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const KEY = 'vp-bundle-draft';
  let lines = [];   // {pid, opt, qty}

  try {
    if (PREFILL.length) lines = PREFILL.filter((l) => DATA[l.id]).map((l) => ({ pid: l.id, opt: l.opt, qty: l.qty }));
    else lines = (JSON.parse(localStorage.getItem(KEY) || '{}').lines || []).filter((l) => DATA[l.pid]);
  } catch (e) { lines = []; }

  const optOf = (l) => DATA[l.pid].opts.find((o) => o.id === l.opt) || DATA[l.pid].opts[0];
  const pctFor = (n) => { let p = 0; if (n < MIN) return 0; TIERS.forEach((t) => { if (n >= t.min_items) p = t.percent; }); return p; };

  function render() {
    const distinct = new Set(lines.map((l) => l.pid)).size, pct = pctFor(distinct);
    const sub = lines.reduce((s, l) => s + optOf(l).price * l.qty, 0), disc = Math.round(sub * pct) / 100;
    // meter: one segment per item up to the top tier
    const top = TIERS.length ? TIERS[TIERS.length - 1].min_items : MIN;
    $('#bb-meter').innerHTML = Array.from({ length: top }, (_, i) => `<span class="${i < distinct ? 'on' : ''}"></span>`).join('');
    const next = TIERS.find((t) => distinct < t.min_items);
    $('#bb-msg').innerHTML = next
      ? `${distinct} product${distinct === 1 ? '' : 's'} · add <strong>${next.min_items - distinct}</strong> more different product${next.min_items - distinct === 1 ? '' : 's'} to unlock <strong>${next.percent}% off</strong>`
      : `<strong>Top bundle discount unlocked — ${pct}% off!</strong>`;
    $('#bb-lines').innerHTML = lines.length ? lines.map((l, i) => {
      const d = DATA[l.pid], o = optOf(l);
      return `<div class="bb-line"><div class="nm"><strong>${esc(d.name)}</strong><small>${esc(o.label)} · ${R(o.price)} each</small></div>
        <input class="input input-sm" type="number" min="1" step="${d.step}" value="${l.qty}" data-i="${i}" style="width:68px" aria-label="Quantity">
        <button type="button" class="rm-btn" data-rm="${i}" aria-label="Remove">✕</button></div>`;
    }).join('') : `<div class="bb-empty">Your package is empty.<br>Pick at least ${MIN} different products to unlock bundle pricing.</div>`;
    $('#bb-sub').textContent = R(sub);
    $('#bb-disc-l').textContent = pct ? `Bundle discount (${pct}%)` : 'Bundle discount';
    $('#bb-disc').textContent = '−' + R(disc);
    $('#bb-total').textContent = R(sub - disc);
    const ok = distinct >= MIN && lines.length <= MAXL;
    $('#bb-add').disabled = !ok;
    $('#bb-add').title = ok ? '' : `Choose at least ${MIN} different products`;
    if ($('#bb-save')) $('#bb-save').disabled = !lines.length;
    $$('.bb-card').forEach((c) => c.classList.toggle('is-in', lines.some((l) => l.pid === +c.dataset.pid)));
    try { localStorage.setItem(KEY, JSON.stringify({ lines })); } catch (e) { /* storage unavailable */ }
  }

  $('#bb-grid').addEventListener('click', (e) => {
    const b = e.target.closest('[data-add]'); if (!b) return;
    const card = b.closest('.bb-card'), pid = +card.dataset.pid, opt = +$('[data-opt]', card).value, qty = Math.max(1, +$('[data-q]', card).value || 1);
    const ex = lines.find((l) => l.pid === pid && l.opt === opt);
    if (ex) ex.qty += qty; else {
      if (lines.length >= MAXL) return VP.toast(`A package can have up to ${MAXL} lines.`, false);
      lines.push({ pid, opt, qty });
    }
    render(); VP.toast(`${DATA[pid].name} added to your package`);
  });
  $('#bb-lines').addEventListener('change', (e) => {
    const i = e.target.dataset.i; if (i === undefined) return;
    const q = Math.max(0, parseInt(e.target.value || '0', 10));
    if (q === 0) lines.splice(i, 1); else lines[i].qty = q; render();
  });
  $('#bb-lines').addEventListener('click', (e) => { const r = e.target.closest('[data-rm]'); if (r) { lines.splice(+r.dataset.rm, 1); render(); } });
  $('#bb-clear').addEventListener('click', () => { if (!lines.length || confirm('Clear your package?')) { lines = []; render(); } });
  $('#bb-filters').addEventListener('click', (e) => {
    const c = e.target.closest('[data-cat]'); if (!c) return;
    $$('#bb-filters .chip').forEach((x) => x.classList.toggle('is-active', x === c));
    $$('.bb-card').forEach((card) => card.hidden = c.dataset.cat !== '0' && card.dataset.cat !== c.dataset.cat);
  });

  const payload = () => {
    const fd = new FormData(); fd.append('name', $('#bb-name').value);
    lines.forEach((l, i) => { fd.append(`items[${i}][product_id]`, l.pid); fd.append(`items[${i}][option]`, l.opt); fd.append(`items[${i}][qty]`, l.qty); });
    return fd;
  };
  $('#bb-add').addEventListener('click', async (e) => {
    e.target.classList.add('is-loading');
    const j = await VP.post('bundle/add', payload());
    e.target.classList.remove('is-loading');
    if (j.ok) { try { localStorage.removeItem(KEY); } catch (er) {} location.href = j.redirect; } else VP.toast(j.message, false);
  });
  const save = $('#bb-save');
  save && save.addEventListener('click', async () => { const j = await VP.post('bundle/save', payload()); VP.toast(j.message, j.ok, j.ok ? { href: VP.url('account/lists'), text: 'View' } : null); });

  render();
})();
</script>
<?= $this->endSection() ?>
