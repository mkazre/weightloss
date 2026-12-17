<?php

namespace App\Controllers\Admin;

use App\Libraries\Auth;
use App\Libraries\PayFast;
use App\Libraries\Settings;
use App\Models\UserModel;

class SettingsController extends AdminController
{
    /** Editable keys, grouped for the form; type: text|textarea|bool|number|secret */
    public const FIELDS = [
        'Store details' => [
            'store_name' => ['Store name', 'text'], 'store_tagline' => ['Tagline', 'text'], 'store_email' => ['Public email', 'text'],
            'store_phone' => ['Phone', 'text'], 'store_whatsapp' => ['WhatsApp number', 'text'], 'store_address' => ['Address', 'text'],
            'store_hours' => ['Trading hours', 'text'], 'collect_address' => ['Collection address', 'text'], 'map_embed_url' => ['Google Maps embed URL', 'text'],
            'admin_notify_email' => ['Send order & enquiry alerts to', 'text'], 'promo_bar' => ['Promo bar text (blank to hide)', 'text'],
        ],
        'Company & tax' => [
            'company_reg' => ['Company registration no.', 'text'], 'company_vat_number' => ['VAT number', 'text'],
            'vat_rate' => ['VAT rate (%)', 'number'], 'prices_include_vat' => ['Catalogue prices include VAT', 'bool'],
            'order_prefix' => ['Order number prefix', 'text'], 'min_order_amount' => ['Minimum order value (R)', 'number'],
            'free_shipping_threshold' => ['Default free-delivery threshold (R)', 'number'], 'allow_backorders' => ['Allow ordering out-of-stock items', 'bool'],
            'quote_validity_days' => ['Quotes valid for (days)', 'number'],
        ],
        'Payments' => [
            'payment_payfast_enabled' => ['Card / Instant EFT via PayFast', 'bool'], 'payment_eft_enabled' => ['Manual EFT', 'bool'],
            'payment_account_enabled' => ['Pay on account (approved businesses)', 'bool'], 'payment_cod_enabled' => ['Pay on collection', 'bool'],
            'bank_details' => ['EFT bank details (shown to customer)', 'textarea'],
        ],
        'PayFast' => [
            'payfast_sandbox' => ['Sandbox / test mode', 'bool'], 'payfast_merchant_id' => ['Merchant ID', 'text'],
            'payfast_merchant_key' => ['Merchant key', 'secret'], 'payfast_passphrase' => ['Passphrase (Security settings in PayFast)', 'secret'],
        ],
        'Social links' => [
            'social_facebook' => ['Facebook URL', 'text'], 'social_instagram' => ['Instagram URL', 'text'], 'social_linkedin' => ['LinkedIn URL', 'text'],
        ],
    ];

    public function index()
    {
        return $this->render('settings', ['title' => 'Settings', 'groups' => self::FIELDS, 'payfast' => (new PayFast())->diagnostics()]);
    }

    public function save()
    {
        $in = $this->request->getPost();
        foreach (self::FIELDS as $fields) {
            foreach ($fields as $key => [, $type]) {
                if ($type === 'bool') {
                    Settings::set($key, empty($in[$key]) ? '0' : '1');
                } elseif ($type === 'secret') {
                    // blank = keep existing secret
                    if (($in[$key] ?? '') !== '') {
                        Settings::set($key, trim($in[$key]));
                    }
                } elseif (array_key_exists($key, $in)) {
                    $v = trim((string) $in[$key]);
                    Settings::set($key, $type === 'number' ? (string) max(0, (float) $v) : $v);
                }
            }
        }
        if (! empty($in['clear_payfast'])) {
            foreach (['payfast_merchant_id', 'payfast_merchant_key', 'payfast_passphrase'] as $k) {
                Settings::set($k, '');
            }
        }
        if (! (int) Settings::get('payfast_sandbox', 1) && (! Settings::get('payfast_merchant_id') || ! Settings::get('payfast_merchant_key'))) {
            Settings::set('payfast_sandbox', '1');
            log_activity('settings.update', 'settings');
            return redirect()->to('admin/settings#payfast')->with('error', 'Live PayFast needs a merchant ID and key — kept in sandbox mode.');
        }
        log_activity('settings.update', 'settings');
        return redirect()->to('admin/settings')->with('success', 'Settings saved.');
    }

    // ---------------- shipping zones ----------------

    public function shipping()
    {
        return $this->render('shipping', ['title' => 'Shipping zones', 'zones' => db_connect()->table('shipping_zones')->orderBy('province')->get()->getResultArray()]);
    }

    public function saveShipping()
    {
        $db = db_connect();
        foreach ((array) $this->request->getPost('z') as $id => $z) {
            $db->table('shipping_zones')->where('id', (int) $id)->update([
                'rate' => max(0, (float) ($z['rate'] ?? 0)),
                'free_threshold' => ($z['free_threshold'] ?? '') === '' ? null : max(0, (float) $z['free_threshold']),
                'eta_min_days' => max(0, (int) ($z['eta_min_days'] ?? 1)), 'eta_max_days' => max(0, (int) ($z['eta_max_days'] ?? 3)),
                'is_active' => empty($z['is_active']) ? 0 : 1,
            ]);
        }
        log_activity('shipping.update', 'settings');
        return redirect()->to('admin/shipping')->with('success', 'Shipping zones saved.');
    }

    // ---------------- staff ----------------

    public function staff()
    {
        return $this->render('staff', ['title' => 'Staff accounts', 'staff' => model(UserModel::class)->whereIn('role', ['admin', 'manager'])->orderBy('role')->findAll()]);
    }

    public function saveStaff()
    {
        $p = $this->request->getPost();
        $m = model(UserModel::class);
        if (! empty($p['user_id'])) { // change role / deactivate existing
            $uid = (int) $p['user_id'];
            if ($uid === Auth::id()) {
                return redirect()->back()->with('error', 'You cannot change your own role.');
            }
            $role = in_array($p['role'] ?? '', ['admin', 'manager', 'customer'], true) ? $p['role'] : 'manager';
            $m->update($uid, ['role' => $role, 'is_active' => empty($p['is_active']) ? 0 : 1]);
            log_activity('staff.update', 'user', $uid, $role);
            return redirect()->back()->with('success', 'Staff member updated.');
        }
        if (! $this->validate([
            'first_name' => 'required|max_length[80]', 'last_name' => 'permit_empty|max_length[80]', 'email' => 'required|valid_email',
            'role' => 'required|in_list[admin,manager]', 'password' => 'required|min_length[10]',
        ])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $email = strtolower(trim($p['email']));
        $data = ['role' => $p['role'], 'first_name' => $p['first_name'], 'last_name' => $p['last_name'] ?? '', 'password_hash' => password_hash($p['password'], PASSWORD_DEFAULT), 'is_active' => 1];
        if ($existing = $m->where('email', $email)->first()) {
            $m->update($existing['id'], $data); // promote an existing customer account
        } else {
            $m->insert($data + ['email' => $email]);
        }
        log_activity('staff.create', 'user', null, $email);
        return redirect()->back()->with('success', 'Staff account ready for ' . $email . '.');
    }
}
