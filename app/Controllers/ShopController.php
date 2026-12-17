<?php

namespace App\Controllers;

use App\Libraries\Browsing;
use App\Libraries\Catalog;
use App\Libraries\Wishlist;
use CodeIgniter\Exceptions\PageNotFoundException;

class ShopController extends BaseController
{
    private function filters(): array
    {
        $g = $this->request->getGet();
        return [
            'q'           => trim((string) ($g['q'] ?? '')),
            'sort'        => in_array($g['sort'] ?? '', ['popular', 'price_asc', 'price_desc', 'name', 'newest', 'rating'], true) ? $g['sort'] : 'popular',
            'min'         => is_numeric($g['min'] ?? null) ? $g['min'] : '',
            'max'         => is_numeric($g['max'] ?? null) ? $g['max'] : '',
            'in_stock'    => ! empty($g['in_stock']),
        ];
    }

    public function index()
    {
        $f = $this->filters();
        if ($slug = $this->request->getGet('category')) {
            return redirect()->to(site_url('shop/category/' . urlencode($slug)) . ($this->request->getUri()->getQuery() ? '?' . $this->request->getUri()->getQuery() : ''));
        }
        return $this->listing($f, null);
    }

    public function category(string $slug)
    {
        $cat = db_connect()->table('categories')->where('slug', $slug)->where('is_active', 1)->get()->getRowArray();
        if (! $cat) {
            throw PageNotFoundException::forPageNotFound();
        }
        $f = $this->filters();
        $f['category_id'] = $cat['id'];
        return $this->listing($f, $cat);
    }

    private function listing(array $f, ?array $cat)
    {
        $page   = max(1, (int) $this->request->getGet('page'));
        $result = $this->catalog->search($f, $page, 12);
        $title  = $cat ? $cat['name'] : ($f['q'] ? 'Search results for “' . $f['q'] . '”' : 'Full catalogue');

        if ($this->request->getGet('partial')) {
            return view('shop/_grid', ['result' => $result, 'wish' => (new Wishlist())->ids(), 'compare' => Browsing::compareIds()]);
        }
        return $this->page('shop/index', [
            'result'     => $result,
            'filters'    => $f,
            'category'   => $cat,
            'categories' => $this->catalog->categories(),
            'title'      => $title,
            'wish'       => (new Wishlist())->ids(),
            'compare'    => Browsing::compareIds(),
            'meta_title' => $title . ' | ' . setting('store_name'),
            'meta_description' => $cat['description'] ?? 'Shop L-Carnitine, MICC and vitamin B12 pens, vials and injection supplies online, delivered nationwide.',
        ]);
    }

    public function show(string $slug)
    {
        $p = $this->catalog->findBySlug($slug);
        if (! $p) {
            throw PageNotFoundException::forPageNotFound();
        }
        $this->catalog->incrementViews((int) $p['id']);
        $recent = Browsing::recent((int) $p['id'], 4);
        Browsing::recordView((int) $p['id']);

        $default = $this->catalog->priceFor($p, []);
        $reviews = db_connect()->table('reviews')->where('product_id', $p['id'])->where('status', 'approved')
            ->orderBy('created_at', 'DESC')->get()->getResultArray();
        $dist = array_fill(1, 5, 0);
        foreach ($reviews as $r) {
            $dist[(int) $r['rating']]++;
        }

        return $this->page('shop/product', [
            'p'          => $p,
            'price'      => $default,
            'related'    => $this->catalog->related($p, 4),
            'recent'     => $this->catalog->findMany($recent),
            'reviews'    => $reviews,
            'ratingDist' => $dist,
            'tiers'      => $p['tiers'],
            'inWishlist' => (new Wishlist())->has((int) $p['id']),
            'inCompare'  => in_array((int) $p['id'], Browsing::compareIds(), true),
            'meta_title' => ($p['meta_title'] ?: $p['name'] . ' — ' . $p['category_name']) . ' | ' . setting('store_name'),
            'meta_description' => $p['meta_description'] ?: $p['short_description'],
            'og_image'   => media_url($p['image_path']),
        ]);
    }

    /** AJAX: authoritative price/stock for a chosen variant combination. */
    public function price(int $id)
    {
        $p = $this->catalog->find($id);
        if (! $p) {
            return $this->response->setStatusCode(404)->setJSON(['ok' => false]);
        }
        $opts  = (array) ($this->request->getPost('options') ?? []);
        $qty   = Catalog::normaliseQty($p, max(1, (int) $this->request->getPost('qty')));
        $price = $this->catalog->priceFor($p, $opts);
        // Tier basis includes the same product already in the cart (other sizes) when scope = product
        $inCart = 0;
        if (setting('volume_tier_scope', 'product') === 'product') {
            foreach ($this->cart->raw() as $it) {
                if ((int) $it['product_id'] === $id && empty($it['bundle'])) {
                    $inCart += (int) $it['qty'];
                }
            }
        }
        $pct   = Catalog::tierPercentFor($p, $qty + $inCart);
        $next  = Catalog::nextTier($p, $qty + $inCart);
        $unitAfter = round($price['unit_price'] * (1 - $pct / 100), 2);
        $threshold = (int) setting('bulk_quote_threshold', 0);
        return $this->response->setJSON([
            'ok'             => true,
            'unit'           => money($price['unit_price']),
            'regular'        => $price['regular_price'] > $price['unit_price'] ? money($price['regular_price']) : null,
            'label'          => $price['label'],
            'sku'            => $price['sku'],
            'stock'          => $price['stock'],
            'in_stock'       => $price['stock'] === null || $price['stock'] > 0,
            'litres'         => $price['litres'],
            'per_litre'      => $price['litres'] ? money($price['unit_price'] / $price['litres']) : null,
            'unit_raw'       => $price['unit_price'],
            'tier_percent'   => $pct,
            'unit_after'     => money($unitAfter),
            'line_total'     => money($unitAfter * $qty),
            'saving'         => $pct > 0 ? money(($price['unit_price'] - $unitAfter) * $qty) : null,
            'qty'            => $qty,
            'in_cart'        => $inCart,
            'next'           => $next ? ['need' => $next['need'], 'percent' => $next['percent'], 'unit' => money($price['unit_price'] * (1 - $next['percent'] / 100))] : null,
            'bulk_quote'     => $threshold > 0 && $qty >= $threshold,
            'option_id'      => $price['priced_option_id'],
            'tiers'          => array_map(static fn ($t) => ['min_qty' => $t['min_qty'], 'percent' => $t['percent'], 'unit' => money($price['unit_price'] * (1 - $t['percent'] / 100))], $p['tiers']),
        ]);
    }

    public function suggest()
    {
        $q = trim((string) $this->request->getGet('q'));
        if (mb_strlen($q) < 2) {
            return $this->response->setJSON(['items' => []]);
        }
        $cats = db_connect()->table('categories')->like('name', $q)->where('is_active', 1)->limit(3)->get()->getResultArray();
        return $this->response->setJSON([
            'items'      => $this->catalog->suggest($q),
            'categories' => array_map(static fn ($c) => ['name' => $c['name'], 'url' => site_url('shop/category/' . $c['slug'])], $cats),
            'all_url'    => site_url('shop?q=' . urlencode($q)),
        ]);
    }
}
