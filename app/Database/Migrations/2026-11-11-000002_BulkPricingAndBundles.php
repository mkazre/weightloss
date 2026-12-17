<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Bulk-order controls and the customer "build your own bundle" feature:
 *  - product_price_tiers: per-product quantity discounts ("buy 12+, save 8%")
 *  - products: tier mode, min/max order qty, pack multiples, bundle eligibility
 *  - order_items: which bundle a line belonged to + what discount applied
 *  - saved_lists.is_bundle: customers can save a package and re-add it as a bundle
 */
class BulkPricingAndBundles extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'product_id' => ['type' => 'INT', 'unsigned' => true],
            'min_qty'    => ['type' => 'INT', 'default' => 1],
            'percent'    => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => 0],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addKey('product_id');
        $this->forge->addForeignKey('product_id', 'products', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('product_price_tiers', true);

        $this->forge->addColumn('products', [
            'tier_mode'       => ['type' => 'VARCHAR', 'constraint' => 10, 'default' => 'global'], // global | custom | none
            'min_order_qty'   => ['type' => 'INT', 'default' => 1],
            'max_order_qty'   => ['type' => 'INT', 'null' => true],
            'qty_step'        => ['type' => 'INT', 'default' => 1], // sold in multiples of N (e.g. cases)
            'bundle_eligible' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
        ]);
        $this->forge->addColumn('order_items', [
            'bundle_name'   => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'discount_type' => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
        ]);
        $this->forge->addColumn('saved_lists', [
            'is_bundle' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
        ]);

        $defaults = [
            'volume_tier_scope'      => 'product', // product = all sizes of a product count together; line = per size
            'bulk_quote_threshold'   => '100',
            'bundle_enabled'         => '1',
            'bundle_min_items'       => '3',
            'bundle_max_lines'       => '20',
            'bundle_stack_volume'    => '0',
            'bundle_headline'        => 'Build your own wellness bundle',
            'bundle_tiers'           => json_encode([
                ['min_items' => 3, 'percent' => 5],
                ['min_items' => 5, 'percent' => 10],
                ['min_items' => 7, 'percent' => 15],
            ]),
        ];
        foreach ($defaults as $k => $v) {
            if (! $this->db->table('settings')->where('name', $k)->countAllResults()) {
                $this->db->table('settings')->insert(['name' => $k, 'value' => $v]);
            }
        }
    }

    public function down()
    {
        $this->forge->dropTable('product_price_tiers', true);
        $this->forge->dropColumn('products', ['tier_mode', 'min_order_qty', 'max_order_qty', 'qty_step', 'bundle_eligible']);
        $this->forge->dropColumn('order_items', ['bundle_name', 'discount_type']);
        $this->forge->dropColumn('saved_lists', 'is_bundle');
    }
}
