<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Production seed: settings, categories, the supplier catalogue (catalogue.json, taken from
 * novanad.co.za), shipping zones, starter coupons and the first admin. Adds only what is missing.
 *   php spark db:seed StoreSeeder
 */
class StoreSeeder extends Seeder
{
    /** Random first-admin password, readable by the web installer. Never stored in plain text. */
    public static ?string $adminPassword = null;

    public function run()
    {
        $now = date('Y-m-d H:i:s');

        // ---------------- settings ----------------
        $settings = [
            'store_name'              => 'Weightloss Store',
            'store_tagline'           => 'Weight-management and metabolic wellness products, delivered across South Africa.',
            'store_email'             => 'sales@example.co.za',
            'admin_notify_email'      => 'sales@example.co.za',
            'store_phone'             => '+27 (0)00 000 0000',
            'store_whatsapp'          => '',
            'store_address'           => 'Add your business address',
            'store_hours'             => 'Mon–Fri, 08:00–17:00',
            'company_reg'             => '',
            'company_vat_number'      => '',
            'currency_symbol'         => 'R',
            'vat_rate'                => '15',
            'prices_include_vat'      => '1',
            'free_shipping_threshold' => '2500',
            'min_order_amount'        => '0',
            'allow_backorders'        => '0',
            'order_prefix'            => 'WL',
            'promo_bar'               => 'Adults 18+ only · Speak to a healthcare professional before using any injectable product',
            'volume_pricing_enabled'  => '0', // off until your wholesale margins are known,
            'volume_tiers'            => json_encode([
                ['min_qty' => 6, 'percent' => 5],
                ['min_qty' => 12, 'percent' => 8],
                ['min_qty' => 24, 'percent' => 12],
            ]),
            'payment_payfast_enabled' => '1',
            'payment_eft_enabled'     => '1',
            'payment_account_enabled' => '0',
            'payment_cod_enabled'     => '0',
            'payfast_sandbox'         => '1',
            'payfast_merchant_id'     => '',
            'payfast_merchant_key'    => '',
            'payfast_passphrase'      => '',
            'bank_details'            => "Bank: [Bank name]\nAccount name: [Account name]\nAccount no: [0000000000]\nBranch code: [000000]\nReference: your order number",
            'collect_address'         => '', // collection is offered at checkout once this is filled in,
            'social_facebook'         => '',
            'social_instagram'        => '',
            'social_linkedin'         => '',
            'quote_validity_days'     => '14',
        ];
        foreach ($settings as $k => $v) {
            if (! $this->db->table('settings')->where('name', $k)->countAllResults()) {
                $this->db->table('settings')->insert(['name' => $k, 'value' => $v]);
            }
        }

        // Fresh database only: the bundle builder's default 5-15% discounts stay off until margins are known.
        if (! $this->db->table('products')->countAllResults()) {
            $this->db->table('settings')->where('name', 'bundle_enabled')->update(['value' => '0']);
            $this->db->table('settings')->where('name', 'bundle_headline')->update(['value' => 'Build your own bundle']);
        }

        // ---------------- categories ----------------
        // The last group is hidden: not weight-related, switch on in Admin > Categories / Products if wanted.
        $cats = [
            ['L-Carnitine', 'zap', 'L-Carnitine pens and vials. An amino-acid derivative involved in transporting fatty acids for energy production.', 1],
            ['MICC metabolic support', 'flask', 'Methionine, inositol, choline and vitamin B12 in a pre-mixed weekly pen.', 1],
            ['Vitamin B12', 'droplet', 'Methylcobalamin pens and vials. B12 is involved in normal energy metabolism.', 1],
            ['Weight-management bundles', 'box', 'Products that are commonly used together, at a lower combined price.', 1],
            ['Injection supplies', 'shield', 'Pen needles, syringes, swabs, sharps bins and cooler cases.', 1],
            ['NAD+', 'sparkles', 'NAD+ pens, vials and testing.', 0],
            ['Glutathione', 'sparkles', 'Glutathione pens, vials and nasal spray.', 0],
            ['Hair, skin & nails', 'sparkles', 'Biotin and copper peptide products.', 0],
            ['Wellness & energy', 'sparkles', 'Wellness bundles and nasal sprays.', 0],
        ];
        $catIds = [];
        foreach ($cats as $i => [$name, $icon, $desc, $active]) {
            $slug = url_title($name, '-', true);
            $row  = $this->db->table('categories')->where('slug', $slug)->get()->getRowArray();
            if (! $row) {
                $this->db->table('categories')->insert(['name' => $name, 'slug' => $slug, 'icon' => $icon, 'description' => $desc, 'sort_order' => $i, 'is_active' => $active, 'created_at' => $now, 'updated_at' => $now]);
                $catIds[$name] = (int) $this->db->insertID();
            } else {
                $catIds[$name] = (int) $row['id'];
            }
        }

        // ---------------- products (supplier catalogue) ----------------
        $safety = "For adults 18 and over. Not intended to diagnose, treat, cure or prevent any disease. Speak to a healthcare professional before use, especially if you are pregnant, breastfeeding, have a medical condition or take other medicine.\n\n"
            . 'If you feel unwell after use, stop and get medical help.';
        $injectable = "Follow the directions supplied with the product and the advice of your healthcare professional.\n\n"
            . "• Wash your hands and clean the skin with an alcohol swab first.\n"
            . "• Do not use if the solution is cloudy, discoloured or contains particles.\n"
            . "• Use a new sterile needle every time and rotate injection sites.\n"
            . "• Put used needles straight into a sharps bin.\n\n"
            . 'Storage: keep pens and vials refrigerated between 2 and 8 °C, upright and out of direct sunlight. Do not freeze. Check the expiry date before use.';

        $featured = ['lean-lit-bundle', 'l-carnitine-pen', 'micc-metabolic-support-pen', 'nova-b12-pen', 'l-carnitine-vial-10ml', 'nova-b12-vial-10ml', 'nova-b12-vial-5ml', 'l-carnitine-vial-50ml'];
        $items    = json_decode((string) file_get_contents(__DIR__ . '/catalogue.json'), true, 512, JSON_THROW_ON_ERROR);
        foreach ($items as $i => $p) {
            if ($this->db->table('products')->where('slug', $p['slug'])->countAllResults()) {
                continue;
            }
            $supply = $p['category'] === 'Injection supplies';
            $this->db->table('products')->insert([
                'category_id'         => $catIds[$p['category']],
                'name'                => $p['name'],
                'slug'                => $p['slug'],
                'sku'                 => 'WL-' . str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT),
                'short_description'   => $p['short_description'],
                'long_description'    => $p['description'],
                'usage_instructions'  => $supply ? 'Follow the directions on the packaging.' : $injectable,
                'safety_info'         => $safety,
                'base_price'          => $p['regular_price'],
                'sale_price'          => $p['sale_price'],
                'stock_qty'           => null, // not tracked: the supplier does not publish stock levels
                'image_path'          => $p['images'][0] ?? null,
                'gallery'             => json_encode(array_slice($p['images'], 1), JSON_UNESCAPED_SLASHES),
                'is_active'           => $p['live'] ? 1 : 0,
                'is_featured'         => in_array($p['slug'], $featured, true) ? 1 : 0,
                'low_stock_threshold' => 5,
                'external_id'         => $p['external_id'],
                'created_at'          => $now,
                'updated_at'          => $now,
            ]);
        }

        // ---------------- shipping zones (placeholder rates — confirm with courier) ----------------
        $zones = [
            ['Gauteng', 95, 2500, 1, 2], ['Western Cape', 220, null, 2, 4], ['KwaZulu-Natal', 195, null, 2, 4],
            ['Eastern Cape', 235, null, 3, 5], ['Free State', 185, null, 2, 4], ['Limpopo', 195, null, 2, 4],
            ['Mpumalanga', 165, null, 2, 3], ['North West', 165, null, 2, 3], ['Northern Cape', 260, null, 3, 6],
        ];
        foreach ($zones as [$prov, $rate, $free, $min, $max]) {
            if (! $this->db->table('shipping_zones')->where('province', $prov)->countAllResults()) {
                $this->db->table('shipping_zones')->insert(['province' => $prov, 'rate' => $rate, 'free_threshold' => $free, 'eta_min_days' => $min, 'eta_max_days' => $max, 'is_active' => 1]);
            }
        }

        // ---------------- coupons ----------------
        foreach ([
            ['WELCOME10', '10% off your first order over R500', 'percent', 10, 500, null, 1],
            ['FREESHIP', 'Free delivery on any order over R1,000', 'free_shipping', 0, 1000, null, null],
        ] as [$code, $desc, $type, $value, $min, $max, $per]) {
            if (! $this->db->table('coupons')->where('code', $code)->countAllResults()) {
                $this->db->table('coupons')->insert([
                    'code' => $code, 'description' => $desc, 'type' => $type, 'value' => $value, 'min_spend' => $min,
                    'max_uses' => $max, 'per_customer_limit' => $per, 'used_count' => 0, 'is_active' => 0, 'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }

        // ---------------- first administrator ----------------
        if (! $this->db->table('users')->where('role', 'admin')->countAllResults()) {
            self::$adminPassword = bin2hex(random_bytes(8));
            $this->db->table('users')->insert([
                'role' => 'admin', 'first_name' => 'Store', 'last_name' => 'Admin', 'email' => 'admin@example.co.za',
                'password_hash' => password_hash(self::$adminPassword, PASSWORD_DEFAULT), 'is_active' => 1,
                'account_status' => 'none', 'created_at' => $now, 'updated_at' => $now,
            ]);
            if (is_cli()) {
                \CodeIgniter\CLI\CLI::write('Admin password (shown once): ' . self::$adminPassword, 'yellow');
            }
        }
    }
}
