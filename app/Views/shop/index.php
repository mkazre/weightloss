<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php
$base = $category ? site_url('shop/category/' . $category['slug']) : site_url('shop');
$qs = static function (array $over = []) use ($filters) {
    $q = array_filter(array_merge([
        'q' => $filters['q'], 'sort' => $filters['sort'] !== 'popular' ? $filters['sort'] : null, 'min' => $filters['min'], 'max' => $filters['max'],
        'in_stock' => $filters['in_stock'] ? 1 : null,
    ], $over), static fn ($v) => $v !== null && $v !== '' && $v !== false);
    return $q ? '?' . http_build_query($q) : '';
};
?>
<div class="container">
  <div class="page-head">
    <?= view('partials/crumbs', ['items' => $category ? ['Shop' => site_url('shop'), $category['name'] => null] : ['Shop' => null]]) ?>
    <h1><?= esc($title) ?></h1>
    <p><?= esc($category['description'] ?? 'Pens, vials, bundles and injection supplies.') ?></p>
  </div>

  <div class="shop-layout">
    <aside class="filters" aria-label="Filters">
      <form method="get" action="<?= $base ?>">
        <?php if ($filters['q']): ?><input type="hidden" name="q" value="<?= esc($filters['q'], 'attr') ?>"><?php endif ?>
        <input type="hidden" name="sort" value="<?= esc($filters['sort'], 'attr') ?>">
        <div class="filter-block">
          <h4>Category</h4>
          <a class="filter-link <?= ! $category ? 'is-active' : '' ?>" href="<?= site_url('shop') . $qs() ?>">All products</a>
          <?php foreach ($categories as $c): ?>
            <a class="filter-link <?= $category && $category['id'] == $c['id'] ? 'is-active' : '' ?>" href="<?= site_url('shop/category/' . $c['slug']) . $qs() ?>">
              <span><?= esc($c['name']) ?></span><span class="count"><?= (int) $c['product_count'] ?></span>
            </a>
          <?php endforeach ?>
        </div>
        <div class="filter-block">
          <h4>Price (R)</h4>
          <div class="flex">
            <input class="input input-sm" type="number" min="0" step="1" name="min" value="<?= esc($filters['min'], 'attr') ?>" placeholder="Min" aria-label="Minimum price">
            <span class="muted">–</span>
            <input class="input input-sm" type="number" min="0" step="1" name="max" value="<?= esc($filters['max'], 'attr') ?>" placeholder="Max" aria-label="Maximum price">
          </div>
        </div>
        <div class="filter-block">
          <h4>Availability</h4>
          <label class="check"><input type="checkbox" name="in_stock" value="1" <?= $filters['in_stock'] ? 'checked' : '' ?> data-autosubmit> In stock only</label>
        </div>
        <button class="btn btn-primary btn-sm btn-block" type="submit"><?= icon('filter', 15) ?> Apply filters</button>
        <a href="<?= $base ?>" class="btn btn-ghost btn-sm btn-block mt-1">Clear all</a>
      </form>
      <div class="card-tint mt-3" style="padding:18px">
        <strong style="color:var(--brand)">Know what you need?</strong>
        <p class="small muted mt-1 mb-2">Add several products at once with the quick order pad.</p>
        <a href="<?= site_url('quick-order') ?>" class="link-arrow">Quick order pad <?= icon('arrow-right', 14) ?></a>
      </div>
    </aside>

    <div>
      <div class="toolbar">
        <div class="flex">
          <button type="button" class="btn btn-soft btn-sm" id="filter-toggle" style="display:none"><?= icon('filter', 15) ?> Filters</button>
          <span class="result-count"><strong><?= $result['total'] ?></strong> product<?= $result['total'] === 1 ? '' : 's' ?></span>
        </div>
        <form method="get" action="<?= $base ?>">
          <?php foreach (['q', 'min', 'max'] as $k): if ($filters[$k] !== ''): ?><input type="hidden" name="<?= $k ?>" value="<?= esc($filters[$k], 'attr') ?>"><?php endif; endforeach ?>
          <?php if ($filters['in_stock']): ?><input type="hidden" name="in_stock" value="1"><?php endif ?>
          <label for="sort-select" class="sr-only">Sort by</label>
          <select id="sort-select" name="sort" class="select">
            <?php foreach (['popular' => 'Most popular', 'price_asc' => 'Price: low to high', 'price_desc' => 'Price: high to low', 'name' => 'Name A–Z', 'newest' => 'Newest', 'rating' => 'Top rated'] as $k => $v): ?>
              <option value="<?= $k ?>" <?= $filters['sort'] === $k ? 'selected' : '' ?>><?= $v ?></option>
            <?php endforeach ?>
          </select>
        </form>
      </div>

      <?php $chips = [];
      if ($filters['q']) $chips['“' . $filters['q'] . '”'] = $base . $qs(['q' => null]);
      if ($filters['min'] !== '') $chips['From R' . $filters['min']] = $base . $qs(['min' => null]);
      if ($filters['max'] !== '') $chips['Up to R' . $filters['max']] = $base . $qs(['max' => null]);
      if ($filters['in_stock']) $chips['In stock'] = $base . $qs(['in_stock' => null]);
      if ($chips): ?>
        <div class="active-filters">
          <?php foreach ($chips as $label => $href): ?><a href="<?= esc($href, 'attr') ?>"><?= esc($label) ?> <?= icon('x', 12) ?></a><?php endforeach ?>
        </div>
      <?php endif ?>

      <?= view('shop/_grid', ['result' => $result, 'wish' => $wish, 'compare' => $compare]) ?>

      <?php if ($result['pages'] > 1): ?>
        <nav class="pagination" aria-label="Pagination">
          <?php if ($result['page'] > 1): ?><a href="<?= $base . $qs(['page' => $result['page'] - 1]) ?>" aria-label="Previous page"><?= icon('chevron-left', 16) ?></a><?php endif ?>
          <?php for ($i = 1; $i <= $result['pages']; $i++): ?>
            <?php if ($i === $result['page']): ?><span class="is-active" aria-current="page"><?= $i ?></span><?php else: ?><a href="<?= $base . $qs(['page' => $i]) ?>"><?= $i ?></a><?php endif ?>
          <?php endfor ?>
          <?php if ($result['page'] < $result['pages']): ?><a href="<?= $base . $qs(['page' => $result['page'] + 1]) ?>" aria-label="Next page"><?= icon('chevron-right', 16) ?></a><?php endif ?>
        </nav>
      <?php endif ?>
    </div>
  </div>
</div>
<style>@media (max-width:960px){#filter-toggle{display:inline-flex!important}}</style>
<?= $this->endSection() ?>
