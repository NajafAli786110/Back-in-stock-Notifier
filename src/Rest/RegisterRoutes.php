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
            array(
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
            ),
            // FOR THOSE WHO HAS ACCESS SHOP.
            array(
                'methods' => 'GET',
                'permission_callback' => function () {
                    return current_user_can( 'manage_woocommerce' );
                },
                'callback' => array( $subscriber_controller, 'get_all_subscribers' ),
                'args' => array(
                    'page' => array(
                        'type' => 'integer',
                        'default' => 1,
                        'minimum' => 1
                    ),
                    'per_page' => array(
                        'type' => 'integer',
                        'default' => 20,
                        'minimum' => 1,
                        'maximum' => 50
                    ),
                )
            )
        ) );
    }
}