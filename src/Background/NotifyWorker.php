<?php
/**
 * Create a background job which send emails to our subcribers.
 * 
 * @package EngineWP\BackInStockNotifier
 */

namespace EngineWP\BackInStockNotifier\Background;

use EngineWP\BackInStockNotifier\Database\SubscriptionsTable;
use EngineWP\BackInStockNotifier\Email\BackInStockEmail;

class NotifyWorker {

    public function notify( int $product_id, $batch_size = 50 ) {
        $subscriber_table = new SubscriptionsTable();

        $subscribers = $subscriber_table->get_all_specific_product_subscribers( $product_id, $batch_size );
        if ( 0 >= count( $subscribers ) ) {
            return;
        }

        $product = wc_get_product( $product_id );

        if ( ! $product || ! $product->is_in_stock() ) {
            return;
        }

        $has_failures = false;
        foreach ( $subscribers as $subs ) {

            // Send email to subscribers.
            $back_in_stock_email = new BackInStockEmail();
            $sub_info = array(
                'email' => $subs['email'],
                'token' => $subs['token'],
                'subject' => 'Product Back in Stock!',
            );

            $send = $back_in_stock_email->send_email( $sub_info, $product );
            if ( ! $send ) {
                $subscriber_table->handle_email_failure( $product_id, $subs['email'], $subs['retry'] );
                $has_failures = true;
                continue;
            }

            $subscriber_table->handle_email_success( $product_id, $subs['email'] );
        }

        $delay = $has_failures ? 300 : 10;
        if ( $subscriber_table->check_the_product_has_any_subscriber( $product_id ) ) {
            $args = [ 'product_id' => $product_id ];
            as_schedule_single_action( time() + $delay, 'bisn_product_restock', $args );
        }
    }
}