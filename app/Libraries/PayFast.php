<?php

namespace App\Libraries;

/**
 * PayFast (South Africa) hosted-payment integration.
 * Docs: https://developers.payfast.co.za/docs#step_1_form_fields
 * - buildForm(): signed POST fields for the redirect page
 * - validateItn(): signature + amount + server-side confirmation for the notify (ITN) callback
 */
class PayFast
{
    private const SANDBOX_HOST = 'sandbox.payfast.co.za';
    private const LIVE_HOST    = 'www.payfast.co.za';

    public function isSandbox(): bool
    {
        return (bool) (int) setting('payfast_sandbox', 1);
    }

    public function host(): string
    {
        return $this->isSandbox() ? self::SANDBOX_HOST : self::LIVE_HOST;
    }

    public function processUrl(): string
    {
        return 'https://' . $this->host() . '/eng/process';
    }

    private function credentials(): array
    {
        if ($this->isSandbox() && ! setting('payfast_merchant_id')) {
            // Public PayFast sandbox test merchant
            return ['10000100', '46f0cd694581a', setting('payfast_passphrase', '')];
        }
        return [setting('payfast_merchant_id', ''), setting('payfast_merchant_key', ''), setting('payfast_passphrase', '')];
    }

    /** Signed form fields, in the order PayFast requires. */
    public function buildForm(array $order): array
    {
        [$id, $key, $pass] = $this->credentials();
        $token = $order['guest_token'];
        $data = [
            'merchant_id'   => $id,
            'merchant_key'  => $key,
            'return_url'    => site_url('checkout/success/' . $order['order_number'] . '?t=' . $token),
            'cancel_url'    => site_url('checkout/cancelled/' . $order['order_number'] . '?t=' . $token),
            'notify_url'    => site_url('payfast/itn'),
            'name_first'    => mb_substr($order['first_name'], 0, 100),
            'name_last'     => mb_substr((string) $order['last_name'], 0, 100),
            'email_address' => $order['email'],
            'm_payment_id'  => $order['order_number'],
            'amount'        => number_format((float) $order['grand_total'], 2, '.', ''),
            'item_name'     => mb_substr(setting('store_name', 'Weightloss Store') . ' order ' . $order['order_number'], 0, 100),
        ];
        $data = array_filter($data, static fn ($v) => $v !== '' && $v !== null);
        $data['signature'] = $this->signature($data, $pass);
        return $data;
    }

    public function signature(array $data, ?string $passphrase): string
    {
        $parts = [];
        foreach ($data as $k => $v) {
            if ($k === 'signature' || $v === '' || $v === null) {
                continue;
            }
            $parts[] = $k . '=' . urlencode(trim((string) $v));
        }
        $str = implode('&', $parts);
        if ($passphrase) {
            $str .= '&passphrase=' . urlencode(trim($passphrase));
        }
        return md5($str);
    }

    /**
     * Validate an ITN POST. Returns null if valid, otherwise an error string.
     * $post must keep PayFast's original field order.
     */
    public function validateItn(array $post, array $order): ?string
    {
        [, , $pass] = $this->credentials();
        $given = $post['signature'] ?? '';
        unset($post['signature']);
        if (! hash_equals($this->signature($post, $pass), (string) $given)) {
            return 'Signature mismatch';
        }
        if (abs((float) ($post['amount_gross'] ?? 0) - (float) $order['grand_total']) > 0.01) {
            return 'Amount mismatch';
        }
        if (! $this->confirmWithServer($post)) {
            return 'Server confirmation failed';
        }
        return null;
    }

    /**
     * ITN must originate from PayFast's servers. Enforced in live mode (sandbox requests
     * also come from PayFast, but local tunnels/proxies often rewrite the IP while testing).
     */
    public function isValidSourceIp(string $ip): bool
    {
        if ($this->isSandbox()) {
            return true;
        }
        $hosts = ['www.payfast.co.za', 'sandbox.payfast.co.za', 'w1w.payfast.co.za', 'w2w.payfast.co.za'];
        $valid = [];
        foreach ($hosts as $h) {
            $valid = array_merge($valid, gethostbynamel($h) ?: []);
        }
        // Published PayFast ranges (fallback if DNS lookup fails)
        foreach (['197.97.145.144/28', '41.74.179.192/27', '102.216.36.0/28', '102.216.36.128/28', '144.126.193.139/32'] as $cidr) {
            [$net, $bits] = explode('/', $cidr);
            $mask = -1 << (32 - (int) $bits);
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) && (ip2long($ip) & $mask) === (ip2long($net) & $mask)) {
                return true;
            }
        }
        return in_array($ip, array_unique($valid), true);
    }

    /** Human-readable checks for Admin › Settings › Payments. */
    public function diagnostics(): array
    {
        [$id, $key, $pass] = $this->credentials();
        $base = (string) config('App')->baseURL;
        $public = ! preg_match('#//(localhost|127\.|10\.|192\.168\.)#', $base);
        return [
            ['ok' => true, 'label' => 'Mode', 'detail' => $this->isSandbox() ? 'Sandbox (test payments, no real money)' : 'LIVE — real payments'],
            ['ok' => $id !== '' && $key !== '', 'label' => 'Merchant ID & key', 'detail' => $id !== '' ? 'Merchant ' . $id . ($this->isSandbox() && ! setting('payfast_merchant_id') ? ' (public sandbox test merchant)' : '') : 'Missing'],
            ['ok' => $this->isSandbox() || $pass !== '', 'label' => 'Passphrase', 'detail' => $pass !== '' ? 'Set (signatures include passphrase)' : ($this->isSandbox() ? 'Not set (optional in sandbox)' : 'Required for live — set the same passphrase as in your PayFast dashboard')],
            ['ok' => $public, 'label' => 'Notify URL reachable', 'detail' => site_url('payfast/itn') . ($public ? '' : ' — PayFast cannot reach localhost. ITN will only work on the live domain (use “Mark as paid” while testing locally).')],
            ['ok' => str_starts_with($base, 'https://') || $this->isSandbox(), 'label' => 'HTTPS', 'detail' => str_starts_with($base, 'https://') ? 'Site uses HTTPS' : 'Live payments require the site to run on HTTPS'],
            ['ok' => function_exists('curl_init'), 'label' => 'Server validation (cURL)', 'detail' => function_exists('curl_init') ? 'Available' : 'PHP cURL extension missing'],
        ];
    }

    private function confirmWithServer(array $post): bool
    {
        try {
            $client = service('curlrequest', ['timeout' => 15, 'http_errors' => false]);
            $res = $client->post('https://' . $this->host() . '/eng/query/validate', ['form_params' => $post]);
            return trim($res->getBody()) === 'VALID';
        } catch (\Throwable $e) {
            log_message('error', 'PayFast validate error: ' . $e->getMessage());
            return false;
        }
    }
}
