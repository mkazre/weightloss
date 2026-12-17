<?php

namespace App\Controllers;

use App\Libraries\Cart;
use App\Libraries\Catalog;
use CodeIgniter\Controller;
use CodeIgniter\HTTP\CLIRequest;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

/**
 * @property CLIRequest|IncomingRequest $request
 */
abstract class BaseController extends Controller
{
    protected Catalog $catalog;
    protected Cart $cart;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        $this->helpers = ['url', 'form', 'text', 'store'];
        parent::initController($request, $response, $logger);
        $this->catalog = new Catalog();
        $this->cart    = new Cart();
    }

    /** Render a storefront page with SEO meta. */
    protected function page(string $view, array $data = []): string
    {
        $data['meta_title']       = $data['meta_title'] ?? setting('store_name', 'Weightloss Store');
        $data['meta_description'] = $data['meta_description'] ?? setting('store_tagline');
        return view($view, $data);
    }

    protected function wantsJson(): bool
    {
        return $this->request->isAJAX() || str_contains($this->request->getHeaderLine('Accept'), 'application/json');
    }

    /** JSON for AJAX callers, redirect-with-flash for normal form posts. */
    protected function respond(bool $ok, string $message, array $extra = [], ?string $redirect = null)
    {
        if ($this->wantsJson()) {
            return $this->response->setJSON(['ok' => $ok, 'message' => $message, 'cart_count' => $this->cart->count()] + $extra)
                ->setStatusCode($ok ? 200 : 422);
        }
        $r = $redirect ? redirect()->to($redirect) : redirect()->back();
        return $r->with($ok ? 'success' : 'error', $message);
    }
}
