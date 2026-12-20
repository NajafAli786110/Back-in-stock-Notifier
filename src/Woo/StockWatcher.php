<?php
/**
 * Checking Stock is available or not.
 * 
 * @package EngineWP\BackInStockNotifier
 */

namespace EngineWP\BackInStockNotifier\Woo;

use EngineWP\BackInStockNotifier\Database\SubscriptionsTable;

class StockWatcher {
    public function check_stock( int $id, string $stock_status, $product ) {
        if( 'instock' !== $stock_status || $product->get_stock_quantity() < 0 ) {
            return;
        }

        // Check if any job running or not.
        $args = array('product_id' => $id);
        if( as_has_scheduled_action( 'bisn_product_restock', $args ) ) {
            return;
        }

        // Check subscriber exist for this product or variaition or not?.
        $subscriber_table = new SubscriptionsTable();
        if( ! $subscriber_table->check_the_product_has_any_subscriber( $id ) ) {
            return;
        }

        as_schedule_single_action( time() + 10, 'bisn_product_restock', $args );
    } 
}