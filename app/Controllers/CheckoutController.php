<?php

namespace App\Controllers;

use App\Libraries\Auth;
use App\Libraries\OrderService;
use App\Libraries\PayFast;
use App\Models\AddressModel;
use App\Models\OrderHistoryModel;
use App\Models\OrderItemModel;
use App\Models\OrderModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use RuntimeException;

class CheckoutController extends BaseController
{
    private function enabledMethods(): array
    {
        $user = auth_user();
        $out  = [];
        foreach (payment_methods() as $k => $label) {
            if (! (int) setting('payment_' . $k . '_enabled', 1)) {
                continue;
            }
            if ($k === 'account' && (! $user || $user['account_status'] !== 'approved')) {
                continue; // pay-on-account is only for approved business accounts
            }
            $out[$k] = $label;
        }
        return $out;
    }

    public function index()
    {
        if ($this->cart->isEmpty()) {
            return redirect()->to('cart')->with('info', 'Your cart is empty.');
        }
        $user = auth_user();
        $addresses = $user ? model(AddressModel::class)->where('user_id', $user['id'])->orderBy('is_default', 'DESC')->findAll() : [];
        $default = $addresses[0] ?? null;
        if ($default && ! $this->cart->province()) {
            $this->cart->setShipping($default['province'], $this->cart->deliveryMethod());
        }
        return $this->page('checkout/index', [
            'sum'       => $this->cart->summary(),
            'user'      => $user,
            'addresses' => $addresses,
            'default'   => $default,
            'methods'   => $this->enabledMethods(),
            'meta_title' => 'Checkout | ' . setting('store_name'),
        ]);
    }

    public function place()
    {
        if ($this->cart->isEmpty()) {
            return redirect()->to('cart');
        }
        $methods  = array_keys($this->enabledMethods());
        $delivery = $this->request->getPost('delivery_method') === 'collect' && setting('collect_address') ? 'collect' : 'delivery';
        $rules = [
            'email'          => 'required|valid_email|max_length[150]',
            'first_name'     => 'required|max_length[80]',
            'last_name'      => 'required|max_length[80]',
            'phone'          => 'required|min_length[9]|max_length[40]',
            'company'        => 'permit_empty|max_length[150]',
            'vat_number'     => 'permit_empty|regex_match[/^4\d{9}$/]',
            'po_number'      => 'permit_empty|max_length[60]',
            'payment_method' => 'required|in_list[' . implode(',', $methods) . ']',
            'customer_notes' => 'permit_empty|max_length[1000]',
            'terms'          => 'required',
        ];
        if ($delivery === 'delivery') {
            $rules += [
                'ship_line1'       => 'required|max_length[200]',
                'ship_line2'       => 'permit_empty|max_length[200]',
                'ship_city'        => 'required|max_length[100]',
                'ship_province'    => 'required|in_list[' . implode(',', provinces()) . ']',
                'ship_postal_code' => 'required|regex_match[/^\d{4}$/]',
            ];
        }
        $messages = [
            'vat_number' => ['regex_match' => 'SA VAT numbers are 10 digits starting with 4.'],
            'ship_postal_code' => ['regex_match' => 'Enter a 4-digit postal code.'],
            'terms' => ['required' => 'Please accept the terms & conditions.'],
            'payment_method' => ['in_list' => 'Please choose a payment method.'],
        ];
        if (! $this->validate($rules, $messages)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $c = $this->validator->getValidated();
        $c['delivery_method'] = $delivery;
        if ($delivery === 'collect') {
            $c['ship_province'] = null;
        }

        // Account-credit check for pay-on-account
        if ($c['payment_method'] === 'account') {
            $user  = auth_user();
            $limit = (float) $user['credit_limit'];
            if ($limit > 0) {
                $owing = (float) db_connect()->table('orders')->selectSum('grand_total')->where('user_id', $user['id'])
                    ->where('payment_method', 'account')->where('payment_status', 'unpaid')->whereNotIn('status', ['cancelled', 'refunded'])
                    ->get()->getRow()->grand_total;
                $sum = $this->cart->summary(true, $c['ship_province'] ?? null, $delivery);
                if ($owing + $sum['total'] > $limit) {
                    return redirect()->back()->withInput()->with('error', 'This order would exceed your account credit limit of ' . money($limit) . ' (currently owing ' . money($owing) . '). Please choose another payment method or contact us.');
                }
            }
        }

        try {
            $order = (new OrderService())->placeFromCart($this->cart, $c);
        } catch (RuntimeException $e) {
            return redirect()->to('cart')->with('error', $e->getMessage());
        }

        // Save address to the customer's address book
        if (($user = auth_user()) && $delivery === 'delivery' && $this->request->getPost('save_address')) {
            $am = model(AddressModel::class);
            $exists = $am->where('user_id', $user['id'])->where('line1', $c['ship_line1'])->where('postal_code', $c['ship_postal_code'])->first();
            if (! $exists) {
                $am->insert([
                    'user_id' => $user['id'], 'label' => 'Delivery', 'recipient' => $c['first_name'] . ' ' . $c['last_name'], 'company' => $c['company'] ?? null,
                    'phone' => $c['phone'], 'line1' => $c['ship_line1'], 'line2' => $c['ship_line2'] ?? null, 'city' => $c['ship_city'],
                    'province' => $c['ship_province'], 'postal_code' => $c['ship_postal_code'],
                    'is_default' => $am->where('user_id', $user['id'])->countAllResults() === 0 ? 1 : 0,
                ]);
            }
        }
        session()->set('last_order', $order['order_number']);

        if ($order['payment_method'] === 'payfast') {
            return redirect()->to('checkout/pay/' . $order['order_number'] . '?t=' . $order['guest_token']);
        }
        return redirect()->to('checkout/success/' . $order['order_number'] . '?t=' . $order['guest_token']);
    }

    /** Loads an order the visitor is allowed to see: owner, staff, or holder of the guest token. */
    private function authorisedOrder(string $number): array
    {
        $order = model(OrderModel::class)->where('order_number', $number)->first();
        if (! $order) {
            throw PageNotFoundException::forPageNotFound();
        }
        $token = (string) $this->request->getGet('t');
        $ok = Auth::isStaff()
            || ($order['user_id'] && (int) $order['user_id'] === Auth::id())
            || ($token !== '' && hash_equals((string) $order['guest_token'], $token));
        if (! $ok) {
            throw PageNotFoundException::forPageNotFound();
        }
        return $order;
    }

    /** Auto-submitting form that posts the signed payment request to PayFast. */
    public function pay(string $number)
    {
        $order = $this->authorisedOrder($number);
        if ($order['payment_status'] === 'paid') {
            return redirect()->to('checkout/success/' . $number . '?t=' . $order['guest_token']);
        }
        $pf = new PayFast();
        return view('checkout/payfast', ['order' => $order, 'action' => $pf->processUrl(), 'fields' => $pf->buildForm($order), 'sandbox' => $pf->isSandbox()]);
    }

    public function success(string $number)
    {
        $order = $this->authorisedOrder($number);
        return $this->page('checkout/success', [
            'order'   => $order,
            'items'   => model(OrderItemModel::class)->where('order_id', $order['id'])->findAll(),
            'token'   => $order['guest_token'],
            'meta_title' => 'Order ' . $number . ' received | ' . setting('store_name'),
        ]);
    }

    public function cancelled(string $number)
    {
        $order = $this->authorisedOrder($number);
        return $this->page('checkout/cancelled', ['order' => $order, 'meta_title' => 'Payment cancelled | ' . setting('store_name')]);
    }

    /** PayFast Instant Transaction Notification (server-to-server). CSRF-exempt. */
    public function itn()
    {
        // Read raw body to preserve PayFast's field order for the signature.
        parse_str((string) $this->request->getBody(), $post);
        $order = model(OrderModel::class)->where('order_number', $post['m_payment_id'] ?? '')->first();
        if (! $order) {
            log_message('warning', 'PayFast ITN for unknown order: ' . ($post['m_payment_id'] ?? '?'));
            return $this->response->setStatusCode(200)->setContentType('text/plain')->setBody('OK');
        }
        $pf = new PayFast();
        $err = $pf->isValidSourceIp($this->request->getIPAddress()) ? $pf->validateItn($post, $order) : 'Untrusted source IP ' . $this->request->getIPAddress();
        if (! $err && $order['payment_status'] === 'paid') {
            return $this->response->setStatusCode(200)->setContentType('text/plain')->setBody('OK'); // duplicate ITN — already processed
        }
        db_connect()->table('payments')->insert([
            'order_id' => $order['id'], 'gateway' => 'payfast', 'reference' => $post['pf_payment_id'] ?? null,
            'amount' => (float) ($post['amount_gross'] ?? 0), 'status' => $err ? 'invalid' : strtolower($post['payment_status'] ?? 'unknown'),
            'payload' => json_encode($post), 'created_at' => now_dt(),
        ]);
        if ($err) {
            log_message('error', 'PayFast ITN rejected for ' . $order['order_number'] . ': ' . $err);
            return $this->response->setStatusCode(200)->setContentType('text/plain')->setBody('OK');
        }
        $svc = new OrderService();
        $status = strtoupper($post['payment_status'] ?? '');
        if ($status === 'COMPLETE') {
            $svc->markPaid($order, 'PayFast', $post['pf_payment_id'] ?? null, (float) $post['amount_gross'], null);
        } elseif ($status === 'CANCELLED') {
            model(OrderModel::class)->update($order['id'], ['payment_status' => 'failed']);
            $svc->history((int) $order['id'], 'on_hold', 'PayFast reported the payment as cancelled.');
        }
        return $this->response->setStatusCode(200)->setContentType('text/plain')->setBody('OK');
    }

    /** Printable SA tax invoice. */
    public function invoice(string $number)
    {
        $order = $this->authorisedOrder($number);
        return view('checkout/invoice', [
            'order' => $order,
            'items' => model(OrderItemModel::class)->where('order_id', $order['id'])->findAll(),
        ]);
    }
}
