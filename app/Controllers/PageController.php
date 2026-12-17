<?php

namespace App\Controllers;

class PageController extends BaseController
{
    public function about()
    {
        return $this->page('pages/about', ['meta_title' => 'About us | ' . setting('store_name')]);
    }

    public function faq()
    {
        return $this->page('pages/faq', ['meta_title' => 'Frequently asked questions | ' . setting('store_name')]);
    }

    public function safeUse()
    {
        return $this->page('pages/safe_use', ['meta_title' => 'Safe use & storage | ' . setting('store_name')]);
    }

    public function terms()
    {
        return $this->page('pages/legal', ['doc' => 'terms', 'meta_title' => 'Terms & conditions | ' . setting('store_name')]);
    }

    public function privacy()
    {
        return $this->page('pages/legal', ['doc' => 'privacy', 'meta_title' => 'Privacy policy (POPIA) | ' . setting('store_name')]);
    }

    public function shipping()
    {
        return $this->page('pages/shipping', [
            'zones' => db_connect()->table('shipping_zones')->where('is_active', 1)->orderBy('rate')->get()->getResultArray(),
            'meta_title' => 'Delivery & returns | ' . setting('store_name'),
        ]);
    }

    public function notFound()
    {
        $this->response->setStatusCode(404);
        if (str_starts_with(uri_string(), 'admin')) {
            echo view('errors/html/error_404', ['message' => 'Page not found']);
            return;
        }
        echo $this->page('pages/not_found', [
            'featured' => $this->catalog->featured(4),
            'meta_title' => 'Page not found | ' . setting('store_name'),
        ]);
    }
}
