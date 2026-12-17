<?= $this->extend('admin/layout') ?>
<?= $this->section('content') ?>
<?php $compact = static fn (array $t) => implode(', ', array_map(static fn ($x) => $x['min_qty'] . ':' . (float) $x['percent'], $t)); ?>
<div class="stat-grid">
  <div class="stat"><div class="l"><?= icon('percent', 15) ?> Bulk discounts given</div><div class="n"><?= money($stats['bulk_disc'], false) ?></div><div class="d muted">All time, excl. bundles</div></div>
  <div class="stat"><div class="l"><?= icon('box', 15) ?> Orders with a bundle</div><div class="n"><?= (int) $stats['bundle_orders'] ?></div></div>
  <div class="stat"><div class="l"><?= icon('chart', 15) ?> Bundle revenue</div><div class="n"><?= money($stats['bundle_rev'], false) ?></div></div>
  <div class="stat"><div class="l"><?= icon('list', 15) ?> Saved customer packages</div><div class="n"><?= (int) $stats['saved_bundles'] ?></div></div>
</div>

<form method="post" action="<?= site_url('admin/bulk-pricing/settings') ?>">
  <?= csrf_field() ?>
  <div class="two-col-even">
    <div class="panel" id="bulk">
      <div class="panel-h"><h3><?= icon('percent', 16) ?> Store-wide bulk pricing</h3></div>
      <div class="panel-b">
        <label class="switch">Bulk (volume) pricing enabled <input type="checkbox" name="volume_pricing_enabled" value="1" <?= setting('volume_pricing_enabled', 1) ? 'checked' : '' ?>></label>
        <p class="small muted mt-2 mb-1">Default tiers for every product set to “Store default”:</p>
        <table class="var-table" data-rows="global_tiers">
          <thead><tr><th>Min. units</th><th>% off</th><th></th></tr></thead>
          <tbody>
          <?php foreach ($global ?: [['min_qty' => '', 'percent' => '']] as $i => $t): ?>
            <tr><td><input class="input" type="number" min="2" name="global_tiers[<?= $i ?>][min_qty]" value="<?= esc((string) $t['min_qty'], 'attr') ?>"></td><td><input class="input" type="number" step="0.5" name="global_tiers[<?= $i ?>][percent]" value="<?= esc((string) $t['percent'], 'attr') ?>"></td><td><button type="button" class="rm-btn" data-rm-row>✕</button></td></tr>
          <?php endforeach ?>
          </tbody>
        </table>
        <button type="button" class="btn btn-soft btn-xs mt-1" data-add-row="global_tiers" data-a="min_qty" data-b="percent"><?= icon('plus', 13) ?> Add tier</button>
        <div class="field mt-3"><label>How are units counted?</label>
          <select class="select" name="volume_tier_scope">
            <option value="product" <?= setting('volume_tier_scope', 'product') === 'product' ? 'selected' : '' ?>>Per product — all sizes combined (e.g. 6×5L + 6×1L = 12 units)</option>
            <option value="line" <?= setting('volume_tier_scope', 'product') === 'line' ? 'selected' : '' ?>>Per size — each size line counts separately</option>
          </select></div>
        <div class="field mb-0"><label>Suggest a bulk quote at</label><div class="input-group"><input class="input" type="number" min="0" name="bulk_quote_threshold" value="<?= (int) setting('bulk_quote_threshold', 100) ?>"><span class="flex muted small" style="white-space:nowrap">units in cart (0 = off)</span></div></div>
      </div>
    </div>

    <div class="panel" id="bundles">
      <div class="panel-h"><h3><?= icon('box', 16) ?> Customer bundle builder</h3><a class="small" target="_blank" href="<?= site_url('build-a-bundle') ?>">View page →</a></div>
      <div class="panel-b">
        <label class="switch">Bundle builder enabled <input type="checkbox" name="bundle_enabled" value="1" <?= setting('bundle_enabled', 1) ? 'checked' : '' ?>></label>
        <div class="field mt-2"><label>Page headline</label><input class="input" name="bundle_headline" value="<?= esc(setting('bundle_headline', 'Build your own wellness bundle'), 'attr') ?>"></div>
        <p class="small muted mb-1">Discount by number of <strong>different products</strong> in the bundle:</p>
        <table class="var-table" data-rows="bundle_tiers">
          <thead><tr><th>Different products</th><th>% off bundle</th><th></th></tr></thead>
          <tbody>
          <?php foreach ($bundleTiers ?: [['min_items' => '', 'percent' => '']] as $i => $t): ?>
            <tr><td><input class="input" type="number" min="2" name="bundle_tiers[<?= $i ?>][min_items]" value="<?= esc((string) $t['min_items'], 'attr') ?>"></td><td><input class="input" type="number" step="0.5" max="50" name="bundle_tiers[<?= $i ?>][percent]" value="<?= esc((string) $t['percent'], 'attr') ?>"></td><td><button type="button" class="rm-btn" data-rm-row>✕</button></td></tr>
          <?php endforeach ?>
          </tbody>
        </table>
        <button type="button" class="btn btn-soft btn-xs mt-1" data-add-row="bundle_tiers" data-a="min_items" data-b="percent"><?= icon('plus', 13) ?> Add tier</button>
        <div class="form-row mt-3">
          <div class="field"><label>Minimum different products</label><input class="input" type="number" min="2" name="bundle_min_items" value="<?= (int) setting('bundle_min_items', 3) ?>"></div>
          <div class="field"><label>Maximum lines per bundle</label><input class="input" type="number" min="3" max="60" name="bundle_max_lines" value="<?= (int) setting('bundle_max_lines', 20) ?>"></div>
        </div>
        <label class="switch">Also apply bulk tiers inside bundles (stack discounts) <input type="checkbox" name="bundle_stack_volume" value="1" <?= setting('bundle_stack_volume', 0) ? 'checked' : '' ?>></label>
      </div>
    </div>
  </div>
  <div class="flex mb-3" style="justify-content:flex-end"><button class="btn btn-primary" type="submit"><?= icon('check', 15) ?> Save bulk &amp; bundle settings</button></div>
</form>

<form class="panel" id="products" method="post" action="<?= site_url('admin/bulk-pricing/products') ?>">
  <?= csrf_field() ?>
  <div class="panel-h"><h3>Per-product bulk rules</h3><span class="small muted">Custom tiers format: <code>6:5, 12:8, 24:12</code> = 6+ units 5% off, 12+ 8%, 24+ 12%</span></div>
  <div class="table-wrap" style="border:0;border-radius:0">
    <table class="table">
      <thead><tr><th>Product</th><th>Bulk pricing</th><th style="min-width:200px">Custom tiers</th><th>Min qty</th><th>Multiples of</th><th>Max online</th><th>In bundles</th></tr></thead>
      <tbody>
      <?php foreach ($products as $p): $f = 'p[' . $p['id'] . ']'; ?>
        <tr>
          <td><a href="<?= site_url('admin/products/' . $p['id'] . '/edit#bulk-panel') ?>"><strong><?= esc($p['name']) ?></strong></a><div class="xs muted">from <?= money($p['min_price']) ?><?= $p['is_active'] ? '' : ' · hidden' ?></div></td>
          <td><select class="select input-sm" name="<?= $f ?>[tier_mode]" style="min-width:140px"><?php foreach (['global' => 'Store default', 'custom' => 'Custom', 'none' => 'None'] as $k => $l): ?><option value="<?= $k ?>" <?= $p['tier_mode'] === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach ?></select></td>
          <td><input class="input input-sm" name="<?= $f ?>[tiers]" value="<?= esc($compact($p['custom_tiers']), 'attr') ?>" placeholder="<?= esc($compact($global), 'attr') ?>"><div class="xs muted mt-1">Effective: <?= $p['tiers'] ? esc(implode(' · ', array_map(static fn ($t) => $t['min_qty'] . '+ ' . (float) $t['percent'] . '%', $p['tiers']))) : 'none' ?></div></td>
          <td><input class="input input-sm" type="number" min="1" name="<?= $f ?>[min]" value="<?= (int) $p['min_order_qty'] ?>" style="width:72px"></td>
          <td><input class="input input-sm" type="number" min="1" name="<?= $f ?>[step]" value="<?= (int) $p['qty_step'] ?>" style="width:72px"></td>
          <td><input class="input input-sm" type="number" min="1" name="<?= $f ?>[max]" value="<?= $p['max_order_qty'] ?? '' ?>" placeholder="∞" style="width:80px"></td>
          <td><input type="checkbox" name="<?= $f ?>[bundle]" value="1" <?= $p['bundle_eligible'] ? 'checked' : '' ?> aria-label="Bundle eligible" style="width:18px;height:18px;accent-color:var(--brand)"></td>
        </tr>
      <?php endforeach ?>
      </tbody>
    </table>
  </div>
  <div class="panel-b flex" style="justify-content:flex-end"><button class="btn btn-primary" type="submit"><?= icon('check', 15) ?> Save product rules</button></div>
</form>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
document.addEventListener('click', function (e) {
  const add = e.target.closest('[data-add-row]');
  if (add) {
    const name = add.dataset.addRow, tb = document.querySelector(`[data-rows="${name}"] tbody`), i = Date.now() % 100000;
    tb.insertAdjacentHTML('beforeend', `<tr><td><input class="input" type="number" min="2" name="${name}[${i}][${add.dataset.a}]"></td><td><input class="input" type="number" step="0.5" name="${name}[${i}][${add.dataset.b}]"></td><td><button type="button" class="rm-btn" data-rm-row>✕</button></td></tr>`);
  }
  const rm = e.target.closest('[data-rm-row]'); if (rm) rm.closest('tr').remove();
});
</script>
<?= $this->endSection() ?>
