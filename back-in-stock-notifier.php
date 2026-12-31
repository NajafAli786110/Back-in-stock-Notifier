<?php
/**
 * Plugin Name:       Back In Stock Notifier
 * Description:       Lets customers subscribe to out-of-stock products and emails them when the stock is back.
 * Version:           0.1.1
 * Author:            EngineWP
 * Requires Plugins:  woocommerce
 * Text Domain:       back-in-stock-notifier
 *
 * @package EngineWP\BackInStockNotifier
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Checking is_plugin_active function present or not.
if ( ! function_exists( 'is_plugin_active' ) ) {
    require_once ABSPATH . 'wp-admin/includes/plugin.php';
}

// If Woocommerce is not Installed!.
if ( ! is_plugin_active( 'woocommerce/woocommerce.php' ) ) {
    add_action(
        'admin_notices',
        function () {
            wp_admin_notice(
                '<strong>Back In Stock Notifier</strong> needs WooCommerce. Please install and activate WooCommerce.',
                array(
                    'type' => 'warning',
                    'dismissible' => true,
                )
            );
        }
    );

    return;
}

require_once __DIR__ . '/vendor/autoload.php';

define( 'BISN_MAIN_FILE', __FILE__ );
define( 'BISN_DB_VERSION', '0.1.1' );

use EngineWP\BackInStockNotifier\Admin\AdminPage;
use EngineWP\BackInStockNotifier\Database\SubscriptionsTable;
use EngineWP\BackInStockNotifier\Rest\RegisterRoutes;
use EngineWP\BackInStockNotifier\Woo\StockWatcher;
use EngineWP\BackInStockNotifier\Background\NotifyWorker;
use EngineWP\BackInStockNotifier\Frontend\Unsubscribe;
use EngineWP\BackInStockNotifier\Frontend\SubscribeForm;

$subscription_table = new SubscriptionsTable();

register_activation_hook( __FILE__, array( $subscription_table, 'register_table' ) );

add_action(
    'plugins_loaded',
    function () use ($subscription_table) {
        if ( get_option( 'bisn_db_version' ) !== BISN_DB_VERSION ) {
            $subscription_table->register_table();
            update_option( 'bisn_db_version', BISN_DB_VERSION );
        }
    }
);


// Rest FUNCTIONS
$register_route = new RegisterRoutes();
add_action( 'rest_api_init', array( $register_route, 'register_custom_routes' ) );

// Show subscribe form on out of stock products.
$subscribe_form = new SubscribeForm();
add_filter( "woocommerce_get_stock_html", array( $subscribe_form, 'custom_out_of_stock_html' ), 10, 2 );
add_filter( "woocommerce_available_variation", array( $subscribe_form, 'custom_variation_out_of_stock_html' ), 10, 3 );

// Check product stock status changes.
$stock_watcher = new StockWatcher();
add_action( 'woocommerce_product_set_stock_status', array( $stock_watcher, 'check_stock' ), 10, 3 );
add_action( 'woocommerce_variation_set_stock_status', array( $stock_watcher, 'check_stock' ), 10, 3 );

// Run Background Job.
$notify_worker = new NotifyWorker();
add_action( 'bisn_product_restock', array( $notify_worker, 'notify' ) );

// Showing Unsubscribe page.
$unsubscribe = new Unsubscribe();
add_action( "template_redirect", array( $unsubscribe, 'unsubscribed' ) );

// Register Page in Woocommerce menu.
$admin_page = new AdminPage();
add_action( "admin_menu", array( $admin_page, 'register_page' ) );