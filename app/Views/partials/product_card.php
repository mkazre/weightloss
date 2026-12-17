<?php
/** @var array $p hydrated product; optional $wish, $compare id arrays */
$wish    = $wish ?? [];
$compare = $compare ?? [];
$isWish  = in_array((int) $p['id'], $wish, true);
$isCmp   = in_array((int) $p['id'], $compare, true);
$single  = ! $p['has_variants'];
?>
<article class="pcard">
  <a href="<?= $p['url'] ?>" class="pcard-media" tabindex="-1" aria-hidden="true">
    <?= product_img($p['image_path'], $p['name']) ?>
    <div class="pcard-badges">
      <?php if ($p['badge']): ?><span class="badge badge-brand"><?= esc($p['badge']) ?></span><?php endif ?>
      <?php if ($p['on_sale']): ?><span class="badge badge-sale">Sale</span><?php endif ?>
    </div>
  </a>
  <div class="pcard-tools">
    <form action="<?= site_url('wishlist/toggle') ?>" method="post" data-ajax="wish">
      <?= csrf_field() ?><input type="hidden" name="product_id" value="<?= $p['id'] ?>">
      <button type="submit" class="icon-btn wish <?= $isWish ? 'is-on' : '' ?>" data-wish-id="<?= $p['id'] ?>" aria-pressed="<?= $isWish ? 'true' : 'false' ?>" aria-label="Save <?= esc($p['name'], 'attr') ?> to wishlist" title="Wishlist"><?= icon('heart', 16) ?></button>
    </form>
    <form action="<?= site_url('compare/toggle') ?>" method="post" data-ajax="compare">
      <?= csrf_field() ?><input type="hidden" name="product_id" value="<?= $p['id'] ?>">
      <button type="submit" class="icon-btn <?= $isCmp ? 'is-on' : '' ?>" data-compare-id="<?= $p['id'] ?>" aria-pressed="<?= $isCmp ? 'true' : 'false' ?>" aria-label="Compare <?= esc($p['name'], 'attr') ?>" title="Compare"><?= icon('compare', 16) ?></button>
    </form>
  </div>
  <div class="pcard-body">
    <div class="pcard-cat"><?= esc($p['category_name']) ?></div>
    <a href="<?= $p['url'] ?>" class="pcard-name"><?= esc($p['name']) ?></a>
    <?php if ($p['rating_count']): ?>
      <div class="pcard-rating"><?= stars($p['rating_avg'], 13) ?> <span><?= number_format($p['rating_avg'], 1) ?> (<?= $p['rating_count'] ?>)</span></div>
    <?php endif ?>
    <p class="pcard-desc"><?= esc($p['short_description']) ?></p>
    <div class="pcard-price">
      <span class="price"><?= esc($p['from_label']) ?></span>
      <?php if (! $p['in_stock']): ?>
        <span class="stock-out">Out of stock</span>
      <?php elseif ($p['max_tier_pct'] > 0): ?>
        <span class="pill pill-save" title="Bulk pricing applies automatically"><?= icon('percent', 11) ?> Save up to <?= (float) $p['max_tier_pct'] ?>%</span>
      <?php elseif ($p['option_count'] > 1): ?>
        <span class="pill"><?= $p['option_count'] ?> sizes</span>
      <?php endif ?>
    </div>
    <div class="pcard-actions">
      <a href="<?= $p['url'] ?>" class="btn btn-primary btn-sm">View product</a>
      <?php if ($p['in_stock']): ?>
        <form action="<?= site_url('cart/add') ?>" method="post" data-ajax="cart">
          <?= csrf_field() ?><input type="hidden" name="product_id" value="<?= $p['id'] ?>"><input type="hidden" name="qty" value="1">
          <button type="submit" class="btn btn-soft btn-sm" aria-label="Add <?= esc($p['name'], 'attr') ?> to cart" title="<?= $single ? 'Add to cart' : 'Adds the smallest size — choose others on the product page' ?>"><?= icon('plus', 15) ?> Cart</button>
        </form>
      <?php endif ?>
    </div>
  </div>
</article>
