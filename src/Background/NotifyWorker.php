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
        $subcriber_table = new SubscriptionsTable();

        $subscribers = $subcriber_table->get_all_specific_product_subscribers( $product_id, $batch_size );
        if ( 0 >= count( $subscribers ) ) {
            return;
        }

        $product = wc_get_product( $product_id );

        if ( ! $product || ! $product->is_in_stock() ) {
            return;
        }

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
                $subcriber_table->handle_email_failure( $product_id, $subs['email'], $subs['retry'] );
                continue;
            }

            $subcriber_table->handle_email_success( $product_id, $subs['email'] );
        }

        if ( count( $subscribers ) === $batch_size ) {
            $args = [ 'product_id' => $product_id ];
            as_schedule_single_action( time() + 10, 'bisn_product_restock', $args );
        }
    }
}