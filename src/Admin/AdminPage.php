<?php
/**
 * Register Page.
 * 
 * @package EngineWP\BackInStockNotifier
 */

namespace EngineWP\BackInStockNotifier\Admin;

class AdminPage {
    public function register_page() {
        $hook_suffix = add_submenu_page(
            'woocommerce',
            'Back In Stock Notifier',
            'Waitlist',
            'manage_woocommerce',
            'back-in-stock-notifier',
            array( $this, 'page_html' )
        );

        add_action( "load-{$hook_suffix}", array( $this, 'enqueue_assets' ) );
    }

    public function page_html() {
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            return;
        }

        ?>
        <div class="wrap">
            <h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
            <div id="bisn_waitlist_table"></div>
        </div>
        <?php
    }

    public function enqueue_assets() {
        $js_build = plugin_dir_path( BISN_MAIN_FILE ) . 'build/main.asset.php';

        if ( file_exists( $js_build ) ) {
            $file_data = require $js_build;
            wp_enqueue_script(
                'bisn-notifier-admin-page',
                plugin_dir_url( BISN_MAIN_FILE ) . 'build/main.js',
                $file_data['dependencies'],
                $file_data['version'],
                true
            );

            wp_enqueue_style(
                'bisn-notifier-admin-page',
                plugin_dir_url( BISN_MAIN_FILE ) . 'build/main.css',
                array(),
                $file_data['version'],
                false
            );
        }

    }
}