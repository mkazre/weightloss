<?= $this->extend('admin/layout') ?>
<?= $this->section('content') ?>
<?php
$v = static fn ($k, $d = '') => old($k, $p[$k] ?? $d);
$byType = [];
foreach (($p['variants'] ?? []) as $vt) {
    $byType[$vt['type']] = $vt['options'];
}
if (! $p) {
    $byType['size'] = [['id' => '', 'label' => '', 'price' => '', 'sale_price' => '', 'sku' => '', 'stock_qty' => '', 'litres' => '']];
}
$typeInfo = ['size' => ['Sizes', 'Price-setting option, e.g. 1L, 5L, 25L.'], 'pack' => ['Pack options', 'Price-setting pack, e.g. Single, Case of 6 (only if no sizes).'], 'fragrance' => ['Fragrances', 'Non-price choice, e.g. Lavender, Pine. Leave price blank.']];
?>
<form action="<?= site_url($p ? 'admin/products/' . $p['id'] : 'admin/products') ?>" method="post" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <div class="flex between flex-wrap mb-2">
    <a href="<?= site_url('admin/products') ?>" class="link-arrow"><?= icon('chevron-left', 14) ?> All products</a>
    <?php if ($p): ?><div class="flex"><a class="btn btn-ghost btn-sm" target="_blank" href="<?= site_url('product/' . $p['slug']) ?>"><?= icon('eye', 14) ?> View in store</a>
      <button class="btn btn-soft btn-sm" type="submit" formaction="<?= site_url('admin/products/' . $p['id'] . '/duplicate') ?>" formnovalidate>Duplicate</button></div><?php endif ?>
  </div>
  <div class="form-grid">
    <div>
      <div class="panel"><div class="panel-h"><h3>Product details</h3></div><div class="panel-b">
        <div class="field"><label>Name <span class="req">*</span></label><input class="input" name="name" value="<?= esc($v('name'), 'attr') ?>" required></div>
        <div class="form-row">
          <div class="field"><label>URL slug</label><input class="input" name="slug" value="<?= esc($v('slug'), 'attr') ?>" placeholder="auto from name"><span class="hint"><?= site_url('product/') ?>…</span></div>
          <div class="field"><label>Base SKU</label><input class="input" name="sku" value="<?= esc($v('sku'), 'attr') ?>"></div>
        </div>
        <div class="field"><label>Short description</label><textarea class="textarea" name="short_description" rows="2" style="min-height:70px" maxlength="400"><?= esc($v('short_description')) ?></textarea><span class="hint">Shown on product cards and search results.</span></div>
        <div class="field"><label>Full description</label><textarea class="textarea" name="long_description" rows="6"><?= esc($v('long_description')) ?></textarea></div>
        <div class="form-row">
          <div class="field"><label>How to use</label><textarea class="textarea" name="usage_instructions" rows="4"><?= esc($v('usage_instructions')) ?></textarea></div>
          <div class="field"><label>Safety information</label><textarea class="textarea" name="safety_info" rows="4"><?= esc($v('safety_info')) ?></textarea></div>
        </div>
      </div></div>

      <div class="panel"><div class="panel-h"><h3>Variants, pricing &amp; stock</h3><span class="small muted">Prices <?= setting('prices_include_vat', 1) ? 'include' : 'exclude' ?> VAT · leave stock blank to not track</span></div><div class="panel-b">
        <?php foreach ($typeInfo as $type => [$label, $hint]): $rows = $byType[$type] ?? []; ?>
          <div class="mb-3" data-vt="<?= $type ?>">
            <div class="flex between"><strong><?= $label ?></strong><button type="button" class="btn btn-soft btn-xs" data-add-row="<?= $type ?>"><?= icon('plus', 13) ?> Add <?= strtolower(rtrim($label, 's')) ?></button></div>
            <div class="hint mb-1"><?= $hint ?></div>
            <table class="var-table">
              <thead><tr><th>Label</th><th>Price (R)</th><th>Sale price</th><th>SKU</th><th>Stock</th><th>Litres</th><th></th></tr></thead>
              <tbody>
              <?php foreach ($rows as $i => $o): ?>
                <tr>
                  <td><input type="hidden" name="variants[<?= $type ?>][<?= $i ?>][id]" value="<?= esc((string) $o['id'], 'attr') ?>"><input class="input" name="variants[<?= $type ?>][<?= $i ?>][label]" value="<?= esc($o['label'], 'attr') ?>" placeholder="5L"></td>
                  <td><input class="input" name="variants[<?= $type ?>][<?= $i ?>][price]" value="<?= esc((string) $o['price'], 'attr') ?>" inputmode="decimal" style="width:100px"></td>
                  <td><input class="input" name="variants[<?= $type ?>][<?= $i ?>][sale_price]" value="<?= esc((string) $o['sale_price'], 'attr') ?>" inputmode="decimal" style="width:100px"></td>
                  <td><input class="input" name="variants[<?= $type ?>][<?= $i ?>][sku]" value="<?= esc((string) $o['sku'], 'attr') ?>"></td>
                  <td><input class="input" name="variants[<?= $type ?>][<?= $i ?>][stock_qty]" value="<?= esc((string) $o['stock_qty'], 'attr') ?>" inputmode="numeric" style="width:80px"></td>
                  <td><input class="input" name="variants[<?= $type ?>][<?= $i ?>][litres]" value="<?= esc((string) $o['litres'], 'attr') ?>" inputmode="decimal" style="width:80px" placeholder="auto"></td>
                  <td><button type="button" class="rm-btn" data-rm-row aria-label="Remove row"><?= icon('trash', 16) ?></button></td>
                </tr>
              <?php endforeach ?>
              </tbody>
            </table>
          </div>
        <?php endforeach ?>
        <details <?= ! empty($p['base_price']) ? 'open' : '' ?>><summary class="link-arrow" style="cursor:pointer">Simple product (no sizes) pricing</summary>
          <div class="form-row-3 mt-2">
            <div class="field"><label>Price (R)</label><input class="input" name="base_price" value="<?= esc((string) $v('base_price'), 'attr') ?>"></div>
            <div class="field"><label>Sale price</label><input class="input" name="sale_price" value="<?= esc((string) $v('sale_price'), 'attr') ?>"></div>
            <div class="field"><label>Stock</label><input class="input" name="stock_qty" value="<?= esc((string) $v('stock_qty'), 'attr') ?>"></div>
          </div>
        </details>
      </div></div>

      <?php
      $mode   = old('tier_mode', $p['tier_mode'] ?? 'global');
      $ctiers = old('tiers') ?: ($p['custom_tiers'] ?? []);
      if (! $ctiers) { $ctiers = [['min_qty' => '', 'percent' => '']]; }
      $global = \App\Libraries\Catalog::volumeTiers();
      ?>
      <div class="panel" id="bulk-panel"><div class="panel-h"><h3><?= icon('percent', 16) ?> Bulk pricing &amp; order rules</h3><a class="small" href="<?= site_url('admin/bulk-pricing') ?>">All products' bulk pricing →</a></div><div class="panel-b">
        <div class="seg" role="radiogroup" aria-label="Bulk pricing mode">
          <label><input type="radio" name="tier_mode" value="global" <?= $mode === 'global' ? 'checked' : '' ?>> Store default</label>
          <label><input type="radio" name="tier_mode" value="custom" <?= $mode === 'custom' ? 'checked' : '' ?>> Custom for this product</label>
          <label><input type="radio" name="tier_mode" value="none" <?= $mode === 'none' ? 'checked' : '' ?>> No bulk discount</label>
        </div>
        <div data-mode="global" <?= $mode === 'global' ? '' : 'hidden' ?>>
          <p class="small muted mb-1">Uses the store-wide tiers from <a href="<?= site_url('admin/settings#bulk') ?>">Settings › Bulk pricing</a>:</p>
          <div class="flex flex-wrap" style="gap:6px"><?php foreach ($global as $g): ?><span class="pill pill-save"><?= (int) $g['min_qty'] ?>+ units → <?= (float) $g['percent'] ?>% off</span><?php endforeach ?><?= $global ? '' : '<span class="muted small">No store tiers set.</span>' ?></div>
        </div>
        <div data-mode="custom" <?= $mode === 'custom' ? '' : 'hidden' ?>>
          <p class="small muted mb-1">Buy at least <em>X</em> units (all sizes of this product combined<?= setting('volume_tier_scope', 'product') === 'line' ? ' — <strong>currently per size</strong>' : '' ?>) and get <em>Y%</em> off. Each tier must give a bigger discount than the one before.</p>
          <table class="var-table" id="tier-rows" style="max-width:420px">
            <thead><tr><th>Min. units</th><th>% off</th><th></th></tr></thead>
            <tbody>
            <?php foreach (array_values($ctiers) as $i => $t): ?>
              <tr><td><input class="input" type="number" min="2" name="tiers[<?= $i ?>][min_qty]" value="<?= esc((string) $t['min_qty'], 'attr') ?>" placeholder="12"></td>
              <td><input class="input" type="number" step="0.5" min="0" max="90" name="tiers[<?= $i ?>][percent]" value="<?= esc((string) $t['percent'], 'attr') ?>" placeholder="8"></td>
              <td><button type="button" class="rm-btn" data-rm-row aria-label="Remove tier"><?= icon('trash', 16) ?></button></td></tr>
            <?php endforeach ?>
            </tbody>
          </table>
          <div class="flex mt-1" style="gap:6px">
            <button type="button" class="btn btn-soft btn-xs" id="add-tier"><?= icon('plus', 13) ?> Add tier</button>
            <button type="button" class="btn btn-ghost btn-xs" data-preset="6:5,12:8,24:12">Preset: 5/8/12%</button>
            <button type="button" class="btn btn-ghost btn-xs" data-preset="4:5,10:10,20:15,50:20">Preset: aggressive</button>
          </div>
          <div class="mt-2" id="tier-preview"></div>
        </div>
        <hr>
        <div class="form-row-3">
          <div class="field"><label>Minimum order qty</label><input class="input" type="number" min="1" name="min_order_qty" value="<?= esc((string) old('min_order_qty', $p['min_order_qty'] ?? 1), 'attr') ?>"></div>
          <div class="field"><label>Sold in multiples of</label><input class="input" type="number" min="1" name="qty_step" value="<?= esc((string) old('qty_step', $p['qty_step'] ?? 1), 'attr') ?>"><span class="hint">e.g. 4 for a case of 4</span></div>
          <div class="field"><label>Max per order online</label><input class="input" type="number" min="1" name="max_order_qty" value="<?= esc((string) old('max_order_qty', $p['max_order_qty'] ?? ''), 'attr') ?>" placeholder="no limit"><span class="hint">Above this, customers are sent to request a quote</span></div>
        </div>
        <label class="switch">Available in the customer bundle builder <input type="checkbox" name="bundle_eligible" value="1" <?= old('bundle_eligible', $p['bundle_eligible'] ?? 1) ? 'checked' : '' ?>></label>
      </div></div>

      <div class="panel"><div class="panel-h"><h3>Search engine listing</h3></div><div class="panel-b">
        <div class="field"><label>Meta title</label><input class="input" name="meta_title" value="<?= esc($v('meta_title'), 'attr') ?>" maxlength="200" placeholder="Defaults to product name"></div>
        <div class="field mb-0"><label>Meta description</label><textarea class="textarea" name="meta_description" rows="2" style="min-height:60px" maxlength="300" placeholder="Defaults to short description"><?= esc($v('meta_description')) ?></textarea></div>
      </div></div>
    </div>

    <div>
      <div class="panel"><div class="panel-h"><h3>Visibility</h3></div><div class="panel-b">
        <label class="switch">Show in store <input type="checkbox" name="is_active" value="1" <?= $v('is_active', 1) ? 'checked' : '' ?>></label>
        <label class="switch">Featured on home page <input type="checkbox" name="is_featured" value="1" <?= $v('is_featured') ? 'checked' : '' ?>></label>
        <label class="switch">Allow reviews <input type="checkbox" name="allow_reviews" value="1" <?= $v('allow_reviews', 1) ? 'checked' : '' ?>></label>
        <div class="field mt-2"><label>Category <span class="req">*</span></label><select class="select" name="category_id" required><?php foreach ($categories as $c): ?><option value="<?= $c['id'] ?>" <?= (int) $v('category_id') === (int) $c['id'] ? 'selected' : '' ?>><?= esc($c['name']) ?></option><?php endforeach ?></select></div>
        <div class="field mb-0"><label>Badge</label><select class="select" name="badge"><?php foreach (['' => 'None', 'Bestseller' => 'Bestseller', 'New' => 'New', 'Eco' => 'Eco', 'Limited' => 'Limited'] as $k => $l): ?><option value="<?= $k ?>" <?= $v('badge') === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach ?></select></div>
      </div></div>


      <div class="panel"><div class="panel-h"><h3>Images</h3></div><div class="panel-b">
        <div class="img-drop">
          <?php if (! empty($p['image_path'])): ?><?= product_img($p['image_path'], '') ?><label class="check" style="justify-content:center"><input type="checkbox" name="remove_image" value="1"> Remove</label><?php endif ?>
          <input type="file" name="image" accept="image/jpeg,image/png,image/webp" class="small">
        </div>
        <div class="field mt-2"><label>…or image URL</label><input class="input input-sm" name="image_url" placeholder="https://…" value=""></div>
        <label class="label">Gallery images</label>
        <input type="file" name="gallery[]" multiple accept="image/jpeg,image/png,image/webp" class="small mt-1">
        <?php if (! empty($p['gallery_arr'])): ?><div class="gal"><?php foreach ($p['gallery_arr'] as $g): ?><label title="Tick to remove"><?= product_img($g, '') ?><input type="checkbox" name="remove_gallery[]" value="<?= esc($g, 'attr') ?>"></label><?php endforeach ?></div><p class="hint">Tick an image to remove it.</p><?php endif ?>
      </div></div>

      <div class="panel"><div class="panel-h"><h3>Product leaflet (PDF)</h3></div><div class="panel-b">
        <?php if (! empty($p['sds_file_path'])): ?><p class="small"><a target="_blank" href="<?= media_url($p['sds_file_path']) ?>"><?= icon('file', 15) ?> Current leaflet (PDF)</a></p><label class="check"><input type="checkbox" name="remove_sds" value="1"> Remove SDS</label><?php else: ?><p class="small muted">No SDS uploaded — customers can request one.</p><?php endif ?>
        <input type="file" name="sds" accept="application/pdf" class="small">
        <div class="field mt-2"><label>Low-stock alert at</label><input class="input input-sm" name="low_stock_threshold" value="<?= esc((string) $v('low_stock_threshold', 5), 'attr') ?>" style="width:100px"></div>
      </div></div>

      <?php if ($p && $sales): ?>
        <div class="panel"><div class="panel-h"><h3>Performance</h3></div><div class="panel-b kv">
          <dt>Units sold</dt><dd><?= (int) $sales['qty'] ?></dd><dt>Revenue</dt><dd><?= money((float) $sales['line_total']) ?></dd>
          <dt>Page views</dt><dd><?= number_format($p['views']) ?></dd><dt>Rating</dt><dd><?= $p['rating_count'] ? $p['rating_avg'] . ' (' . $p['rating_count'] . ')' : '—' ?></dd>
        </div></div>
      <?php endif ?>
    </div>
  </div>
  <div class="sticky-save">
    <?php if ($p): ?><button class="btn btn-danger" type="submit" formaction="<?= site_url('admin/products/' . $p['id'] . '/delete') ?>" formnovalidate onclick="return confirm('Delete this product? Products with orders are archived instead.')">Delete</button><?php endif ?>
    <a class="btn btn-ghost" href="<?= site_url('admin/products') ?>">Cancel</a>
    <button class="btn btn-primary" type="submit"><?= icon('check', 16) ?> Save product</button>
  </div>
</form>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
  let n = 1000;
  document.addEventListener('click', (e) => {
    const add = e.target.closest('[data-add-row]');
    if (add) {
      const t = add.dataset.addRow, tb = document.querySelector(`[data-vt="${t}"] tbody`), i = n++;
      const f = (k, w, ph) => `<td><input class="input" name="variants[${t}][${i}][${k}]" ${w ? `style="width:${w}px"` : ''} ${ph ? `placeholder="${ph}"` : ''}></td>`;
      tb.insertAdjacentHTML('beforeend', `<tr><td><input type="hidden" name="variants[${t}][${i}][id]" value=""><input class="input" name="variants[${t}][${i}][label]" placeholder="${t === 'fragrance' ? 'Lavender' : '5L'}"></td>${f('price', 100)}${f('sale_price', 100)}${f('sku')}${f('stock_qty', 80)}${f('litres', 80, 'auto')}<td><button type="button" class="rm-btn" data-rm-row aria-label="Remove row">✕</button></td></tr>`);
      tb.lastElementChild.querySelector('input:not([type=hidden])').focus();
    }
    const rm = e.target.closest('[data-rm-row]');
    if (rm) { rm.closest('tr').remove(); preview(); }
  });

  // ---- bulk pricing panel
  const panel = document.getElementById('bulk-panel'), tb = document.querySelector('#tier-rows tbody');
  let tn = 500;
  const tierRow = (q = '', pc = '') => { const i = tn++; tb.insertAdjacentHTML('beforeend', `<tr><td><input class="input" type="number" min="2" name="tiers[${i}][min_qty]" value="${q}" placeholder="12"></td><td><input class="input" type="number" step="0.5" min="0" max="90" name="tiers[${i}][percent]" value="${pc}" placeholder="8"></td><td><button type="button" class="rm-btn" data-rm-row aria-label="Remove tier">✕</button></td></tr>`); };
  panel.querySelectorAll('input[name=tier_mode]').forEach((r) => r.addEventListener('change', () => {
    panel.querySelectorAll('[data-mode]').forEach((d) => d.hidden = d.dataset.mode !== r.value);
  }));
  document.getElementById('add-tier').addEventListener('click', () => { tierRow(); preview(); });
  panel.querySelectorAll('[data-preset]').forEach((b) => b.addEventListener('click', () => {
    tb.innerHTML = ''; b.dataset.preset.split(',').forEach((p) => { const [q, pc] = p.split(':'); tierRow(q, pc); }); preview();
  }));
  function preview() {
    const tiers = [...tb.querySelectorAll('tr')].map((tr) => { const [q, pc] = tr.querySelectorAll('input'); return { q: +q.value, pc: +pc.value }; })
      .filter((t) => t.q >= 2 && t.pc > 0).sort((a, b) => a.q - b.q);
    const sizes = [...document.querySelectorAll('[data-vt="size"] tbody tr, [data-vt="pack"] tbody tr')].map((tr) => {
      const label = tr.querySelector('input[name$="[label]"]').value, sale = tr.querySelector('input[name$="[sale_price]"]').value, price = tr.querySelector('input[name$="[price]"]').value;
      return { label, price: parseFloat(sale || price) };
    }).filter((s) => s.label && s.price > 0);
    const box = document.getElementById('tier-preview');
    if (!tiers.length || !sizes.length) { box.innerHTML = ''; return; }
    const R = (n) => 'R' + n.toFixed(2);
    box.innerHTML = `<div class="table-wrap"><table class="table"><thead><tr><th>Size</th><th>1+ units</th>${tiers.map((t) => `<th>${t.q}+ (−${t.pc}%)</th>`).join('')}</tr></thead><tbody>${
      sizes.map((s) => `<tr><td><strong>${s.label}</strong></td><td>${R(s.price)}</td>${tiers.map((t) => `<td>${R(s.price * (100 - t.pc) / 100)}</td>`).join('')}</tr>`).join('')}</tbody></table></div><p class="hint">Customer unit price at each tier (preview).</p>`;
  }
  tb.addEventListener('input', preview);
  document.querySelectorAll('[data-vt] tbody').forEach((t) => t.addEventListener('input', preview));
  preview();
})();
</script>
<?= $this->endSection() ?>
