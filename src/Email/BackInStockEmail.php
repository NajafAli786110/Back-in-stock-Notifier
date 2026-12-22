<?php
/**
 * Send email to subscriber.
 * 
 * @package EngineWP\BackInStockNotifier
 */

namespace EngineWP\BackInStockNotifier\Email;

class BackInStockEmail {
    public function send_email( array $subcriber, \WC_Product $product ) {
        $to = $subcriber['email'];
        $subject = $subcriber['subject'];
        $token = $subcriber['token'];

        // For email.
        $product_name = $product->get_name();
        $product_url = $product->get_permalink();
        $unsubscribe_url = home_url( "/?bisn_unsubscribe={$token}" );
        $message_body = require __DIR__ . '/template/back-in-stock.php';

        $headers = array(
            'Content-Type: text/html; charset=UTF-8',
        );

        return wp_mail( $to, $subject, $message_body, $headers );
    }
}