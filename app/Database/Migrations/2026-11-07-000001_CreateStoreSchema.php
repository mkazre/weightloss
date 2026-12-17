<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Full store schema.
 * Written with Forge only (no vendor-specific SQL) so it runs on MySQL in
 * production and SQLite for local development.
 */
class CreateStoreSchema extends Migration
{
    private function id(): array
    {
        return ['id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true]];
    }

    private function fk(bool $null = false): array
    {
        return ['type' => 'INT', 'unsigned' => true, 'null' => $null];
    }

    private function str(int $len = 255, bool $null = true, $default = null): array
    {
        $f = ['type' => 'VARCHAR', 'constraint' => $len, 'null' => $null];
        if ($default !== null) {
            $f['default'] = $default;
        }
        return $f;
    }

    private function money(bool $null = false): array
    {
        return $null
            ? ['type' => 'DECIMAL', 'constraint' => '12,2', 'null' => true]
            : ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0];
    }

    private function int(int $default = 0, bool $null = false): array
    {
        return $null ? ['type' => 'INT', 'null' => true] : ['type' => 'INT', 'default' => $default];
    }

    private function bool(int $default = 0): array
    {
        return ['type' => 'TINYINT', 'constraint' => 1, 'default' => $default];
    }

    private function text(): array
    {
        return ['type' => 'TEXT', 'null' => true];
    }

    private function dt(): array
    {
        return ['type' => 'DATETIME', 'null' => true];
    }

    private function stamps(): array
    {
        return ['created_at' => $this->dt(), 'updated_at' => $this->dt()];
    }

    private function make(string $table, array $fields, array $keys = [], array $unique = [], array $fks = []): void
    {
        $this->forge->addField($fields);
        $this->forge->addPrimaryKey('id');
        foreach ($keys as $k) {
            $this->forge->addKey($k);
        }
        foreach ($unique as $u) {
            $this->forge->addUniqueKey($u);
        }
        foreach ($fks as [$col, $refTable, $onDelete]) {
            $this->forge->addForeignKey($col, $refTable, 'id', 'CASCADE', $onDelete);
        }
        $this->forge->createTable($table, true);
    }

    public function up()
    {
        $this->make('settings', $this->id() + [
            'name'  => $this->str(100, false),
            'value' => $this->text(),
        ], [], ['name']);

        $this->make('users', $this->id() + [
            'role'               => $this->str(20, false, 'customer'), // customer | admin | manager
            'first_name'         => $this->str(80, false),
            'last_name'          => $this->str(80),
            'email'              => $this->str(150, false),
            'password_hash'      => $this->str(255, false),
            'phone'              => $this->str(40),
            'company'            => $this->str(150),
            'vat_number'         => $this->str(40),
            'account_status'     => $this->str(20, false, 'none'), // none | pending | approved (pay-on-account)
            'credit_limit'       => $this->money(),
            'is_active'          => $this->bool(1),
            'marketing_opt_in'   => $this->bool(0),
            'reset_token'        => $this->str(100),
            'reset_expires'      => $this->dt(),
            'last_login_at'      => $this->dt(),
        ] + $this->stamps(), [], ['email']);

        $this->make('addresses', $this->id() + [
            'user_id'     => $this->fk(),
            'label'       => $this->str(60),
            'recipient'   => $this->str(150, false),
            'company'     => $this->str(150),
            'phone'       => $this->str(40),
            'line1'       => $this->str(200, false),
            'line2'       => $this->str(200),
            'city'        => $this->str(100, false),
            'province'    => $this->str(60, false),
            'postal_code' => $this->str(12, false),
            'is_default'  => $this->bool(0),
        ] + $this->stamps(), ['user_id'], [], [['user_id', 'users', 'CASCADE']]);

        $this->make('categories', $this->id() + [
            'parent_id'   => $this->fk(true),
            'name'        => $this->str(120, false),
            'slug'        => $this->str(140, false),
            'description' => $this->text(),
            'icon'        => $this->str(40),
            'image_path'  => $this->str(255),
            'sort_order'  => $this->int(),
            'is_active'   => $this->bool(1),
        ] + $this->stamps(), [], ['slug']);

        $this->make('products', $this->id() + [
            'category_id'          => $this->fk(),
            'name'                 => $this->str(200, false),
            'slug'                 => $this->str(220, false),
            'sku'                  => $this->str(60),
            'short_description'    => $this->str(400),
            'long_description'     => $this->text(),
            'usage_instructions'   => $this->text(),
            'safety_info'          => $this->text(),
            'badge'                => $this->str(30),
            'is_concentrate'       => $this->bool(0),
            'dilution_min'         => $this->int(0, true), // e.g. 1:20 → 20
            'dilution_max'         => $this->int(0, true), // e.g. 1:100 → 100
            'base_price'           => $this->money(true),
            'sale_price'           => $this->money(true),
            'stock_qty'            => $this->int(0, true), // simple products only
            'low_stock_threshold'  => $this->int(5),
            'image_path'           => $this->str(255),
            'gallery'              => $this->text(), // JSON array of extra image paths
            'sds_file_path'        => $this->str(255),
            'is_active'            => $this->bool(1),
            'is_featured'          => $this->bool(0),
            'allow_reviews'        => $this->bool(1),
            'meta_title'           => $this->str(200),
            'meta_description'     => $this->str(300),
            'views'                => $this->int(),
            'external_id'          => $this->str(40), // WooCommerce ID when imported
        ] + $this->stamps(), ['category_id', 'is_active'], ['slug'], [['category_id', 'categories', 'RESTRICT']]);

        $this->make('product_variant_types', $this->id() + [
            'product_id' => $this->fk(),
            'type'       => $this->str(20, false), // size | pack | fragrance
            'sort_order' => $this->int(),
        ], ['product_id'], [], [['product_id', 'products', 'CASCADE']]);

        $this->make('product_variant_options', $this->id() + [
            'variant_type_id' => $this->fk(),
            'label'           => $this->str(100, false),
            'price'           => $this->money(true), // NULL = does not affect price (fragrance)
            'sale_price'      => $this->money(true),
            'sku'             => $this->str(60),
            'stock_qty'       => $this->int(0, true), // NULL = not tracked
            'litres'          => ['type' => 'DECIMAL', 'constraint' => '8,3', 'null' => true], // used by cost-per-litre tools
            'sort_order'      => $this->int(),
        ], ['variant_type_id'], [], [['variant_type_id', 'product_variant_types', 'CASCADE']]);

        $this->make('cart_items', $this->id() + [
            'session_id'         => $this->str(128),
            'user_id'            => $this->fk(true),
            'product_id'         => $this->fk(),
            'variant_option_ids' => $this->str(100),
            'variant_label'      => $this->str(255),
            'unit_price'         => $this->money(),
            'qty'                => $this->int(1),
        ] + $this->stamps(), ['user_id', 'session_id'], [], [['product_id', 'products', 'CASCADE']]);

        $this->make('coupons', $this->id() + [
            'code'               => $this->str(40, false),
            'description'        => $this->str(255),
            'type'               => $this->str(20, false, 'percent'), // percent | fixed | free_shipping
            'value'              => $this->money(),
            'min_spend'          => $this->money(),
            'max_uses'           => $this->int(0, true),
            'per_customer_limit' => $this->int(0, true),
            'used_count'         => $this->int(),
            'starts_at'          => $this->dt(),
            'expires_at'         => $this->dt(),
            'is_active'          => $this->bool(1),
        ] + $this->stamps(), [], ['code']);

        $this->make('shipping_zones', $this->id() + [
            'province'       => $this->str(60, false),
            'rate'           => $this->money(),
            'free_threshold' => $this->money(true),
            'eta_min_days'   => $this->int(1),
            'eta_max_days'   => $this->int(3),
            'is_active'      => $this->bool(1),
        ], [], ['province']);

        $this->make('orders', $this->id() + [
            'order_number'     => $this->str(30, false),
            'user_id'          => $this->fk(true),
            'guest_token'      => $this->str(64),
            'status'           => $this->str(30, false, 'pending'),
            'payment_method'   => $this->str(30, false),
            'payment_status'   => $this->str(20, false, 'unpaid'),
            'email'            => $this->str(150, false),
            'phone'            => $this->str(40),
            'first_name'       => $this->str(80, false),
            'last_name'        => $this->str(80),
            'company'          => $this->str(150),
            'vat_number'       => $this->str(40),
            'po_number'        => $this->str(60),
            'ship_line1'       => $this->str(200),
            'ship_line2'       => $this->str(200),
            'ship_city'        => $this->str(100),
            'ship_province'    => $this->str(60),
            'ship_postal_code' => $this->str(12),
            'billing_address'  => $this->text(),
            'delivery_method'  => $this->str(30, false, 'delivery'), // delivery | collect
            'subtotal'         => $this->money(),
            'discount_total'   => $this->money(),
            'volume_discount'  => $this->money(),
            'shipping_total'   => $this->money(),
            'vat_total'        => $this->money(),
            'grand_total'      => $this->money(),
            'prices_incl_vat'  => $this->bool(1),
            'coupon_code'      => $this->str(40),
            'customer_notes'   => $this->text(),
            'courier'          => $this->str(80),
            'tracking_number'  => $this->str(80),
            'paid_at'          => $this->dt(),
            'ip_address'       => $this->str(45),
        ] + $this->stamps(), ['user_id', 'status', 'created_at'], ['order_number'], [['user_id', 'users', 'SET NULL']]);

        $this->make('order_items', $this->id() + [
            'order_id'           => $this->fk(),
            'product_id'         => $this->fk(true),
            'variant_option_ids' => $this->str(100),
            'product_name'       => $this->str(200, false),
            'variant_label'      => $this->str(255),
            'sku'                => $this->str(60),
            'unit_price'         => $this->money(),
            'qty'                => $this->int(1),
            'line_discount'      => $this->money(),
            'line_total'         => $this->money(),
        ], ['order_id', 'product_id'], [], [['order_id', 'orders', 'CASCADE']]);

        $this->make('order_status_history', $this->id() + [
            'order_id'        => $this->fk(),
            'status'          => $this->str(30, false),
            'note'            => $this->text(),
            'is_customer_note' => $this->bool(0),
            'created_by'      => $this->fk(true),
            'created_at'      => $this->dt(),
        ], ['order_id'], [], [['order_id', 'orders', 'CASCADE']]);

        $this->make('payments', $this->id() + [
            'order_id'  => $this->fk(),
            'gateway'   => $this->str(30, false),
            'reference' => $this->str(100),
            'amount'    => $this->money(),
            'status'    => $this->str(20, false),
            'payload'   => $this->text(),
            'created_at' => $this->dt(),
        ], ['order_id'], [], [['order_id', 'orders', 'CASCADE']]);

        $this->make('reviews', $this->id() + [
            'product_id'  => $this->fk(),
            'user_id'     => $this->fk(true),
            'name'        => $this->str(120, false),
            'email'       => $this->str(150),
            'rating'      => $this->int(5),
            'title'       => $this->str(150),
            'body'        => $this->text(),
            'is_verified' => $this->bool(0),
            'status'      => $this->str(20, false, 'pending'),
        ] + $this->stamps(), ['product_id', 'status'], [], [['product_id', 'products', 'CASCADE']]);

        $this->make('wishlists', $this->id() + [
            'user_id'    => $this->fk(),
            'product_id' => $this->fk(),
            'created_at' => $this->dt(),
        ], [], [['user_id', 'product_id']], [['user_id', 'users', 'CASCADE'], ['product_id', 'products', 'CASCADE']]);

        $this->make('saved_lists', $this->id() + [
            'user_id' => $this->fk(),
            'name'    => $this->str(120, false),
        ] + $this->stamps(), ['user_id'], [], [['user_id', 'users', 'CASCADE']]);

        $this->make('saved_list_items', $this->id() + [
            'list_id'            => $this->fk(),
            'product_id'         => $this->fk(),
            'variant_option_ids' => $this->str(100),
            'qty'                => $this->int(1),
        ], ['list_id'], [], [['list_id', 'saved_lists', 'CASCADE'], ['product_id', 'products', 'CASCADE']]);

        $this->make('quotes', $this->id() + [
            'quote_number' => $this->str(30, false),
            'user_id'      => $this->fk(true),
            'name'         => $this->str(150, false),
            'email'        => $this->str(150, false),
            'phone'        => $this->str(40),
            'company'      => $this->str(150),
            'province'     => $this->str(60),
            'message'      => $this->text(),
            'items'        => $this->text(), // JSON snapshot of cart lines
            'subtotal'     => $this->money(),
            'quoted_total' => $this->money(true),
            'status'       => $this->str(20, false, 'new'), // new | sent | accepted | declined
            'admin_notes'  => $this->text(),
            'valid_until'  => $this->dt(),
        ] + $this->stamps(), ['status'], ['quote_number']);

        $this->make('contact_submissions', $this->id() + [
            'name'       => $this->str(150),
            'email'      => $this->str(150),
            'phone'      => $this->str(50),
            'company'    => $this->str(150),
            'topic'      => $this->str(60),
            'message'    => $this->text(),
            'is_read'    => $this->bool(0),
            'ip_address' => $this->str(45),
            'created_at' => $this->dt(),
        ]);

        $this->make('stock_notifications', $this->id() + [
            'product_id'        => $this->fk(),
            'variant_option_id' => $this->fk(true),
            'email'             => $this->str(150, false),
            'notified_at'       => $this->dt(),
            'created_at'        => $this->dt(),
        ], ['product_id'], [], [['product_id', 'products', 'CASCADE']]);

        $this->make('newsletter_subscribers', $this->id() + [
            'email'      => $this->str(150, false),
            'source'     => $this->str(40),
            'created_at' => $this->dt(),
        ], [], ['email']);

        $this->make('activity_log', $this->id() + [
            'user_id'    => $this->fk(true),
            'action'     => $this->str(60, false),
            'entity'     => $this->str(40),
            'entity_id'  => $this->fk(true),
            'details'    => $this->text(),
            'ip_address' => $this->str(45),
            'created_at' => $this->dt(),
        ], ['entity', 'created_at']);
    }

    public function down()
    {
        foreach ([
            'activity_log', 'newsletter_subscribers', 'stock_notifications', 'contact_submissions', 'quotes',
            'saved_list_items', 'saved_lists', 'wishlists', 'reviews', 'payments', 'order_status_history',
            'order_items', 'orders', 'shipping_zones', 'coupons', 'cart_items', 'product_variant_options',
            'product_variant_types', 'products', 'categories', 'addresses', 'users', 'settings',
        ] as $t) {
            $this->forge->dropTable($t, true);
        }
    }
}
