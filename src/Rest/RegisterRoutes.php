<?php
/**
 * Register Routes which take product id + email from subscribers.
 * 
 * @package EngineWP/BackInStockNotifier
 */

namespace EngineWP\BackInStockNotifier\Rest;
use EngineWP\BackInStockNotifier\Rest\SubscribeController;

class RegisterRoutes {
    public function register_custom_routes() {
        $subscriber_controller = new SubscribeController();

        register_rest_route( 'bisn/v1', '/subscribe', array(
            'methods' => 'POST',
            'permission_callback' => '__return_true',
            'callback' => array( $subscriber_controller, 'subscribe' ),
            'args' => array(
                'product_id' => array(
                    'type' => 'integer',
                    'required' => true,
                    'minimum' => 1,
                ),
                'email' => array(
                    'required' => true,
                    'sanitize_callback' => 'sanitize_email',
                    'validate_callback' => function ( $value ) {
                        return (bool) is_email( $value );
                    }
                )
            )
        ) );
    }
}