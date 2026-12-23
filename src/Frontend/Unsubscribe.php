<?php
/**
 * Showing Unsubscribe page.
 * 
 * @package EngineWP\BackInStockNotifier.
 */

namespace EngineWP\BackInStockNotifier\Frontend;

use EngineWP\BackInStockNotifier\Database\SubscriptionsTable;
use EngineWP\BackInStockNotifier\Frontend\template\UnsubscribePage;

class Unsubscribe {
    public function unsubscribed() {
        $token = isset( $_GET['bisn_unsubscribe'] )
            ? sanitize_text_field( wp_unslash( $_GET['bisn_unsubscribe'] ) )
            : '';

        if ( '' === $token || 32 !== strlen( $token ) || ! is_front_page() ) {
            return;
        }

        // The URL holds a secret token: browsers must not store this page, search engines must not list it.
        nocache_headers();
        add_filter( 'wp_robots', 'wp_robots_sensitive_page' );

        $subs_table = new SubscriptionsTable();
        $unsubcribe_page = new UnsubscribePage();

        // Check token is correct or not!
        $data = $subs_table->get_all_data_from_token( $token );
        if ( null === $data ) {
            echo $unsubcribe_page->page_html();
            exit();
        }

        // if request type is POST, we've to change state and show success message.
        if( 'POST' === $_SERVER['REQUEST_METHOD'] ) {
            // change status.
            $subs_table->unsubscribe( $token );

            // Show success.
            echo $unsubcribe_page->page_html($data, 'success');
            exit();
        }

        $data['token'] = $token;
        echo $unsubcribe_page->page_html( $data );
        exit();
    }
}