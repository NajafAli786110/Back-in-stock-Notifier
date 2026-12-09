<?php
/**
 * Plugin Name:       Back In Stock Notifier
 * Description:       Lets customers subscribe to out-of-stock products and emails them when the stock is back.
 * Version:           0.1.0
 * Author:            EngineWP
 * Requires Plugins:  woocommerce
 * Text Domain:       back-in-stock-notifier
 *
 * @package EngineWP\BackInStockNotifier
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'is_plugin_active' ) ) {
	require_once ABSPATH . 'wp-admin/includes/plugin.php';
}

if ( ! is_plugin_active( 'woocommerce/woocommerce.php' ) ) {
	add_action(
		'admin_notices',
		function () {
			wp_admin_notice(
				'<strong>Back In Stock Notifier</strong> needs WooCommerce. Please install and activate WooCommerce.',
				array(
					'type'        => 'warning',
					'dismissible' => true,
				)
			);
		}
	);

	return;
}

require_once __DIR__ . '/vendor/autoload.php';
