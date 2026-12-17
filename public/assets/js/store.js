/* Weightloss store — storefront behaviour (progressive enhancement; every form also works without JS). */
(function () {
  'use strict';
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));
  const meta = (n) => (document.querySelector(`meta[name="${n}"]`) || {}).content;
  const BASE = meta('base-url') || '/';
  const CSRF_NAME = meta('csrf-name');
  let CSRF_HASH = meta('csrf-hash');
  const url = (p) => BASE.replace(/\/$/, '') + '/' + p.replace(/^\//, '');

  // ---------------------------------------------------------------- fetch helper
  async function post(path, data) {
    const body = data instanceof FormData ? data : new FormData();
    if (!(data instanceof FormData) && data) Object.entries(data).forEach(([k, v]) => {
      if (Array.isArray(v)) v.forEach((x) => body.append(k + '[]', x)); else body.append(k, v);
    });
    if (CSRF_NAME && !body.has(CSRF_NAME)) body.append(CSRF_NAME, CSRF_HASH);
    const res = await fetch(path.startsWith('http') ? path : url(path), {
      method: 'POST', body, credentials: 'same-origin',
      headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json', 'X-CSRF-TOKEN': CSRF_HASH },
    });
    let json = {};
    try { json = await res.json(); } catch (e) { json = { ok: false, message: 'Something went wrong. Please refresh and try again.' }; }
    if (typeof json.cart_count !== 'undefined') setCount('cart', json.cart_count);
    return json;
  }
  window.VP = { post, url };

  // ---------------------------------------------------------------- toasts
  function toast(msg, ok = true, link) {
    let wrap = $('.toasts');
    if (!wrap) { wrap = document.createElement('div'); wrap.className = 'toasts'; wrap.setAttribute('aria-live', 'polite'); document.body.appendChild(wrap); }
    const t = document.createElement('div');
    t.className = 'toast ' + (ok ? 'ok' : 'err');
    t.innerHTML = (ok ? '<svg class="icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M20 6 9 17l-5-5"/></svg>' : '') + '<span></span>';
    t.querySelector('span').textContent = msg;
    if (link) { const a = document.createElement('a'); a.href = link.href; a.textContent = link.text; t.appendChild(a); }
    wrap.appendChild(t);
    setTimeout(() => { t.style.transition = 'opacity .3s'; t.style.opacity = '0'; setTimeout(() => t.remove(), 300); }, 3800);
  }
  window.VP.toast = toast;

  function setCount(kind, n) {
    $$(`[data-count-${kind}]`).forEach((el) => { el.textContent = n; el.dataset.count = n; });
  }

  // ---------------------------------------------------------------- drawers
  const overlay = $('.overlay');
  function openDrawer(id) {
    const d = document.getElementById(id); if (!d) return;
    d.classList.add('is-open'); overlay && overlay.classList.add('is-open');
    d.setAttribute('aria-hidden', 'false'); document.body.style.overflow = 'hidden';
    const f = d.querySelector('button, a, input'); f && f.focus({ preventScroll: true });
  }
  function closeDrawers() {
    $$('.drawer.is-open').forEach((d) => { d.classList.remove('is-open'); d.setAttribute('aria-hidden', 'true'); });
    overlay && overlay.classList.remove('is-open'); document.body.style.overflow = '';
  }
  document.addEventListener('click', (e) => {
    const o = e.target.closest('[data-open-drawer]');
    if (o) { e.preventDefault(); if (o.dataset.openDrawer === 'cart-drawer') loadMiniCart(); openDrawer(o.dataset.openDrawer); }
    if (e.target.closest('[data-close-drawer]') || e.target === overlay) closeDrawers();
  });
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape') { closeDrawers(); closeSuggest(); } });

  async function loadMiniCart() {
    const body = $('#cart-drawer .drawer-content'); if (!body) return;
    try {
      const r = await fetch(url('cart/mini'), { headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' });
      const j = await r.json(); body.innerHTML = j.html; setCount('cart', j.count);
    } catch (e) { /* keep previous content */ }
  }

  // ---------------------------------------------------------------- AJAX forms (add to cart, wishlist, compare, newsletter…)
  document.addEventListener('submit', async (e) => {
    const f = e.target.closest('form[data-ajax]'); if (!f) return;
    if (e.submitter && e.submitter.hasAttribute('data-buy')) return; // "Buy now" does a normal POST → checkout
    e.preventDefault();
    const btn = f.querySelector('[type=submit]'); btn && btn.classList.add('is-loading');
    const j = await post(f.action, new FormData(f));
    btn && btn.classList.remove('is-loading');
    const kind = f.dataset.ajax;
    if (kind === 'cart' && j.ok) { await loadMiniCart(); openDrawer('cart-drawer'); }
    else toast(j.message || (j.ok ? 'Done' : 'Error'), j.ok, kind === 'compare' && j.ok && j.in_compare ? { href: url('compare'), text: 'Compare' } : null);
    if (kind === 'wish' && j.ok) {
      setCount('wish', j.wish_count);
      $$(`[data-wish-id="${f.querySelector('[name=product_id]').value}"]`).forEach((b) => { b.classList.toggle('is-on', !!j.saved); b.setAttribute('aria-pressed', !!j.saved); });
    }
    if (kind === 'compare' && j.ok) {
      setCount('compare', j.compare_count);
      $$(`[data-compare-id="${f.querySelector('[name=product_id]').value}"]`).forEach((b) => { b.classList.toggle('is-on', !!j.in_compare); b.setAttribute('aria-pressed', !!j.in_compare); });
    }
    if (kind === 'reset' && j.ok) f.reset();
  });

  // ---------------------------------------------------------------- qty steppers
  document.addEventListener('click', (e) => {
    const b = e.target.closest('[data-qty]'); if (!b) return;
    const input = b.closest('.qty').querySelector('input');
    const min = parseInt(input.min || '1', 10), max = parseInt(input.max || '9999', 10);
    const step = parseInt(input.step || '1', 10) || 1;
    let v = parseInt(input.value || '1', 10) + (b.dataset.qty === 'up' ? step : -step);
    input.value = Math.max(min, Math.min(max, v));
    input.dispatchEvent(new Event('change', { bubbles: true }));
  });

  // ---------------------------------------------------------------- instant search
  const sInput = $('#site-search'), sBox = $('#suggest');
  let sTimer, sCtrl, sIndex = -1;
  function closeSuggest() { if (sBox) { sBox.classList.remove('is-open'); sIndex = -1; } }
  if (sInput && sBox) {
    sInput.addEventListener('input', () => {
      clearTimeout(sTimer);
      const q = sInput.value.trim();
      if (q.length < 2) return closeSuggest();
      sTimer = setTimeout(async () => {
        sCtrl && sCtrl.abort(); sCtrl = new AbortController();
        try {
          const r = await fetch(url('search/suggest?q=' + encodeURIComponent(q)), { signal: sCtrl.signal, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
          const j = await r.json();
          const esc = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
          let html = '';
          if (j.categories && j.categories.length) html += '<div class="s-head">Categories</div>' + j.categories.map((c) => `<a href="${esc(c.url)}"><span class="s-name">${esc(c.name)}</span></a>`).join('');
          if (j.items.length) html += '<div class="s-head">Products</div>' + j.items.map((p) => `<a href="${esc(p.url)}"><img src="${esc(p.image)}" alt="" onerror="this.src='${url('assets/img/placeholder.svg')}'"><div><div class="s-name">${esc(p.name)}</div><div class="s-meta">${esc(p.category || '')}</div></div><span class="s-price">${esc(p.price)}</span></a>`).join('');
          if (!html) html = `<div class="s-empty">No products match “${esc(q)}”. Try “degreaser” or “5L”.</div>`;
          else html += `<a class="s-all" href="${esc(j.all_url)}">See all results for “${esc(q)}” →</a>`;
          sBox.innerHTML = html; sBox.classList.add('is-open'); sIndex = -1;
        } catch (e) { /* aborted */ }
      }, 180);
    });
    sInput.addEventListener('keydown', (e) => {
      const links = $$('a', sBox); if (!sBox.classList.contains('is-open') || !links.length) return;
      if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
        e.preventDefault(); sIndex = (sIndex + (e.key === 'ArrowDown' ? 1 : -1) + links.length) % links.length;
        links.forEach((l, i) => l.classList.toggle('is-focus', i === sIndex));
      } else if (e.key === 'Enter' && sIndex >= 0) { e.preventDefault(); location.href = links[sIndex].href; }
    });
    document.addEventListener('click', (e) => { if (!e.target.closest('.header-search')) closeSuggest(); });
  }

  // ---------------------------------------------------------------- tabs
  $$('[data-tabs]').forEach((wrap) => {
    const btns = $$('.tabs button', wrap);
    btns.forEach((b) => b.addEventListener('click', () => {
      btns.forEach((x) => { x.classList.toggle('is-active', x === b); x.setAttribute('aria-selected', x === b); });
      $$('.tab-panel', wrap).forEach((p) => p.classList.toggle('is-active', p.id === b.dataset.tab));
    }));
    if (location.hash) { const b = btns.find((x) => '#' + x.dataset.tab === location.hash); b && b.click(); }
  });

  // ---------------------------------------------------------------- product page
  const pdp = $('#pdp-form');
  if (pdp) {
    const pid = pdp.dataset.product;
    const priceEl = $('#pdp-price'), wasEl = $('#pdp-was'), labelEl = $('#pdp-label'), skuEl = $('#pdp-sku'),
      stockEl = $('#pdp-stock'), perL = $('#pdp-per-l'), lineEl = $('#pdp-line'), addBtn = $('#pdp-add'),
      oosBox = $('#oos-box'), oosOpt = $('#oos-option');
    const qtyInput = pdp.querySelector('input[name=qty]');
    let litres = parseFloat(pdp.dataset.litres || '0'), unitRaw = parseFloat(pdp.dataset.unit || '0');
    async function refresh() {
      const fd = new FormData();
      $$('input[name="options[]"]:checked', pdp).forEach((i) => fd.append('options[]', i.value));
      fd.append('qty', qtyInput.value || 1);
      const j = await post('product/' + pid + '/price', fd);
      if (!j.ok) return;
      priceEl.textContent = j.unit;
      if (wasEl) { wasEl.textContent = j.regular || ''; wasEl.hidden = !j.regular; }
      labelEl && (labelEl.textContent = j.label);
      skuEl && (skuEl.textContent = j.sku || '—');
      if (perL) { perL.textContent = j.per_litre ? j.per_litre + ' / litre' : ''; }
      if (lineEl) lineEl.textContent = (j.tier_percent > 0 ? `Volume price: ${j.tier_percent}% off · ` : '') + `Line total ${j.line_total}`;
      const tt = $('#tier-table');
      if (tt) {
        $$('tbody tr', tt).forEach((tr, i) => {
          tr.classList.toggle('is-active', parseFloat(tr.dataset.pct) === j.tier_percent);
          const u = tr.querySelector('[data-unit]');
          if (u) u.textContent = i === 0 ? j.unit : (j.tiers[i - 1] ? j.tiers[i - 1].unit : u.textContent);
        });
      }
      const nx = $('#tier-next');
      if (nx) {
        nx.hidden = !j.next && !j.tier_percent;
        nx.querySelector('span').innerHTML = j.next
          ? `Add <strong>${j.next.need}</strong> more to pay <strong>${j.next.unit}</strong> each (${j.next.percent}% off)` + (j.in_cart ? ` <span class="muted">· includes ${j.in_cart} already in your cart</span>` : '')
          : `You're on the best bulk price — saving <strong>${j.saving}</strong>`;
      }
      const bq = $('#bulk-quote'); if (bq) bq.hidden = !j.bulk_quote;
      if (stockEl) {
        stockEl.className = j.in_stock ? (j.stock !== null && j.stock <= 10 ? 'stock-low' : 'pill') : 'stock-out';
        stockEl.textContent = !j.in_stock ? 'Out of stock' : (j.stock !== null && j.stock <= 10 ? `Only ${j.stock} left` : 'In stock');
      }
      addBtn.disabled = !j.in_stock;
      $$('[data-buy]').forEach((b) => b.disabled = !j.in_stock);
      if (oosBox) { oosBox.hidden = j.in_stock; oosOpt && (oosOpt.value = j.option_id || ''); }
      litres = j.litres || 0; unitRaw = j.unit_raw;
      const sp = $('#sticky-price'); sp && (sp.textContent = j.unit);
    }
    pdp.addEventListener('change', (e) => { if (e.target.matches('input[name="options[]"], input[name=qty]')) refresh(); });


    // gallery
    const main = $('.gallery-main');
    $$('.gallery-thumbs button').forEach((b) => b.addEventListener('click', () => {
      $$('.gallery-thumbs button').forEach((x) => x.classList.toggle('is-active', x === b));
      main.querySelector('img').src = b.dataset.src;
    }));
    main && main.addEventListener('click', (e) => {
      main.classList.toggle('zoom');
      const r = main.getBoundingClientRect();
      main.querySelector('img').style.transformOrigin = `${((e.clientX - r.left) / r.width) * 100}% ${((e.clientY - r.top) / r.height) * 100}%`;
    });

    // sticky buy bar once the main button scrolls out of view
    const sticky = $('.sticky-buy');
    if (sticky && 'IntersectionObserver' in window) {
      new IntersectionObserver(([en]) => sticky.classList.toggle('is-visible', !en.isIntersecting && en.boundingClientRect.top < 0)).observe(addBtn);
      $('#sticky-add') && $('#sticky-add').addEventListener('click', () => addBtn.click());
    }
  }

  // shipping estimator (product page + cart)
  $$('[data-ship-est]').forEach((box) => {
    const sel = box.querySelector('select'), out = box.querySelector('.out');
    sel.addEventListener('change', async () => {
      if (!sel.value) return;
      const j = await post('cart/shipping', { province: sel.value, method: 'delivery' });
      if (box.dataset.shipEst === 'cart' && j.html) { $('#cart-body').innerHTML = j.html; return; }
      const opt = sel.selectedOptions[0];
      out.innerHTML = `<strong>${opt.dataset.rate}</strong> courier · ${opt.dataset.eta}${opt.dataset.free ? ` · <span style="color:var(--ok)">Free over ${opt.dataset.free}</span>` : ''}`;
    });
  });

  // ---------------------------------------------------------------- cart page (AJAX updates)
  const cartBody = $('#cart-body');
  if (cartBody) {
    let t;
    const swap = (j) => { if (j.html) cartBody.innerHTML = j.html; if (j.message && j.ok === false) toast(j.message, false); };
    cartBody.addEventListener('change', (e) => {
      const i = e.target.closest('input[data-line]'); if (!i) return;
      clearTimeout(t); t = setTimeout(async () => swap(await post('cart/update', { key: i.dataset.line, qty: i.value })), 350);
    });
    cartBody.addEventListener('click', async (e) => {
      const r = e.target.closest('[data-remove]');
      if (r) { e.preventDefault(); swap(await post('cart/remove', { key: r.dataset.remove })); toast('Item removed'); }
      const sq = e.target.closest('[data-set-qty]');
      if (sq) { e.preventDefault(); swap(await post('cart/update', { key: sq.dataset.setQty, qty: sq.dataset.qtyTo })); toast('Quantity updated — bulk discount applied'); }
      const rb = e.target.closest('[data-remove-bundle]');
      if (rb) { e.preventDefault(); if (confirm('Remove this whole bundle from your cart?')) { swap(await post('cart/remove-bundle', { bundle: rb.dataset.removeBundle })); toast('Bundle removed'); } }
      const rc = e.target.closest('[data-remove-coupon]');
      if (rc) { e.preventDefault(); swap(await post('cart/coupon/remove', {})); }
    });
    cartBody.addEventListener('submit', async (e) => {
      const f = e.target.closest('form[data-coupon]'); if (!f) return;
      e.preventDefault(); const j = await post('cart/coupon', new FormData(f)); swap(j); toast(j.message, j.ok);
    });
    cartBody.addEventListener('change', async (e) => {
      const s = e.target.closest('select[data-cart-province]'); if (!s) return;
      swap(await post('cart/shipping', { province: s.value, method: 'delivery' }));
    });
  }

  // ---------------------------------------------------------------- checkout
  const co = $('#checkout-form');
  if (co) {
    const toggleDelivery = () => {
      const collect = co.querySelector('input[name=delivery_method]:checked').value === 'collect';
      $('#ship-fields').hidden = collect; $('#collect-info').hidden = !collect;
      $$('#ship-fields [data-req]').forEach((i) => i.required = !collect);
      refreshTotals();
    };
    async function refreshTotals() {
      const method = co.querySelector('input[name=delivery_method]:checked').value;
      const prov = co.querySelector('[name=ship_province]').value;
      const j = await post('cart/shipping', { province: prov, method });
      if (j.html) {
        const tmp = document.createElement('div'); tmp.innerHTML = j.html;
        const totals = tmp.querySelector('.summary-totals'); const target = $('#co-totals');
        if (totals && target) target.innerHTML = totals.innerHTML;
      }
    }
    $$('input[name=delivery_method]', co).forEach((r) => r.addEventListener('change', toggleDelivery));
    co.querySelector('[name=ship_province]').addEventListener('change', refreshTotals);
    $$('[data-address]', co).forEach((b) => b.addEventListener('click', () => {
      const a = JSON.parse(b.dataset.address);
      ['line1', 'line2', 'city', 'province', 'postal_code'].forEach((k) => { const el = co.querySelector(`[name=ship_${k}]`); if (el) el.value = a[k] || ''; });
      $$('[data-address]', co).forEach((x) => x.classList.toggle('is-active', x === b)); refreshTotals();
    }));
    toggleDelivery();
    co.addEventListener('submit', () => { const b = $('#place-order'); b.classList.add('is-loading'); b.textContent = 'Placing order…'; });
  }

  // ---------------------------------------------------------------- quick order pad
  const qo = $('#quick-order');
  if (qo) {
    const calc = () => {
      let total = 0, lines = 0;
      $$('tr[data-row]', qo).forEach((tr) => {
        const sel = tr.querySelector('select'), q = parseInt(tr.querySelector('input.qty-in').value || '0', 10);
        const price = parseFloat(sel ? sel.selectedOptions[0].dataset.price : tr.dataset.price);
        let pct = 0; (JSON.parse(tr.dataset.tiers || '[]')).forEach((t) => { if (q >= t.min_qty) pct = t.percent; });
        const lt = q > 0 ? Math.round(price * q * (100 - pct)) / 100 : 0; total += lt; if (q > 0) lines++;
        tr.querySelector('.lt').textContent = q > 0 ? 'R' + lt.toLocaleString('en-ZA', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + (pct ? ` (−${pct}%)` : '') : '—';
        tr.querySelector('input.opt-in').value = sel ? sel.value : '';
        tr.classList.toggle('is-picked', q > 0);
      });
      $('#qo-total').textContent = 'R' + total.toLocaleString('en-ZA', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
      $('#qo-lines').textContent = lines;
    };
    qo.addEventListener('input', calc); qo.addEventListener('change', calc);
    const filter = $('#qo-filter');
    filter && filter.addEventListener('input', () => {
      const q = filter.value.toLowerCase();
      $$('tr[data-row]', qo).forEach((tr) => tr.hidden = q && !tr.dataset.search.includes(q));
    });
    calc();
  }

  // ---------------------------------------------------------------- shop filters
  const sortSel = $('#sort-select');
  sortSel && sortSel.addEventListener('change', () => sortSel.form.submit());
  $$('[data-autosubmit]').forEach((el) => el.addEventListener('change', () => el.form.submit()));
  const ft = $('#filter-toggle');
  ft && ft.addEventListener('click', () => $('.filters').classList.toggle('is-open'));

  // confirm dialogs
  document.addEventListener('submit', (e) => {
    const f = e.target.closest('form[data-confirm]'); if (f && !confirm(f.dataset.confirm)) e.preventDefault();
  }, true);
})();
