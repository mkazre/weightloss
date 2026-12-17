<?php

namespace App\Controllers;

use App\Libraries\Browsing;

class HomeController extends BaseController
{
    public function index()
    {
        return $this->page('home/index', [
            'categories' => $this->catalog->categories(),
            'featured'   => $this->catalog->featured(8),
            'recent'     => $this->catalog->findMany(Browsing::recent(null, 4)),
            'reviews'    => db_connect()->table('reviews r')->select('r.*, p.name AS product_name, p.slug')
                ->join('products p', 'p.id = r.product_id')->where('r.status', 'approved')->where('r.rating >=', 4)
                ->orderBy('r.created_at', 'DESC')->limit(3)->get()->getResultArray(),
            'meta_title' => setting('store_name') . ' — Weight-management and metabolic wellness products',
        ]);
    }
}
