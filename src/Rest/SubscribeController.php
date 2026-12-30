<?php
/**
 * Controller for subscribers route.
 * 
 * @package EngineWP\BackInStockNotifier
 */

namespace EngineWP\BackInStockNotifier\Rest;

use EngineWP\BackInStockNotifier\Database\SubscriptionsTable;

class SubscribeController {
    public function subscribe( $request ) {
        $id = $request->get_param( 'product_id' );
        $email = $request->get_param( 'email' );
        $bot_detect = $request->get_param( 'bot_detect' );

        // Honeypot, bot fill our fake input and catch...
        if ( ! empty( $bot_detect ) ) {
            return new \WP_REST_Response( array(
                "code" => "subscribed",
                "message" => "You've subscribed, Thank you so much, we'll email you first when product will restock!"
            ), 200 );
        }

        // Rate limiting, Allow at most 10 requests per IP every 10 minutes..
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $key = 'bisn_rate_limit_' . md5( $ip );

        $check_limit = $this->check_rate_limiting( $key );
        if ( ! $check_limit ) {
            return new \WP_REST_Response( array(
                "code" => "rate_limit",
                "message" => "Too many requests. Try again later."
            ), 429 );
        }

        // Check product exist.
        $is_product_exist = $this->check_product_exist( $id );
        if ( ! $is_product_exist ) {
            return new \WP_Error(
                'invalid_product',
                'Product does not exist.',
                array(
                    'status' => 404
                )
            );
        }

        // A variable product has no stock of its own; each variation does.
        // Checked before stock: the parent counts as in stock if any variation is.
        if ( wc_get_product( $id )->is_type( 'variable' ) ) {
            return new \WP_Error(
                'choose_variation',
                'Please choose a product option (for example size or color) first.',
                array(
                    'status' => 400
                )
            );
        }

        // Check product stock, if available reject!.
        if ( $this->check_product_stock( $id ) ) {
            return new \WP_Error(
                'stock_available',
                'Product have stock already.',
                array(
                    'status' => 400
                )
            );
        }

        $subscription_table = new SubscriptionsTable();

        $user_id = is_user_logged_in() ? get_current_user_id() : null;
        $result = $subscription_table->subscribe( $id, $email, $user_id );

        if ( false === $result ) {
            return new \WP_Error(
                'insert_failed',
                'Internal issue! try again.',
                array(
                    'status' => 500,
                ) );
        }

        return new \WP_REST_Response( array(
            "code" => "subscribed",
            "message" => "You've subscribed, Thank you so much, we'll email you first when product will restock!"
        ), 200 );
    }
    public function check_product_exist( int $id ) {
        if ( ! function_exists( 'wc_get_product' ) ) {
            return;
        }

        $product = wc_get_product( $id );
        if ( ! $product || 'publish' !== $product->get_status() ) {
            return false;
        }

        return true;
    }

    public function check_product_stock( int $id ) {
        if ( ! function_exists( 'wc_get_product' ) ) {
            return;
        }

        $product = wc_get_product( $id );

        return $product->is_in_stock();
    }

    private function check_rate_limiting( string $key ): bool {
        $window = 10 * MINUTE_IN_SECONDS;
        $limit = get_transient( $key );

        if ( false === $limit || ! is_array( $limit ) || ! isset( $limit['hits'], $limit['expires_at'] ) ) {
            $data = [
                'hits' => 1,
                'expires_at' => time() + $window
            ];

            set_transient( $key, $data, $window );
        } else {
            // 10, not lower: people in one office or on one mobile network can share an IP.
            if ( 10 <= $limit['hits'] ) {
                return false;
            }

            $remaining = max( 1, $limit['expires_at'] - time() );
            $limit['hits']++;

            set_transient( $key, $limit, $remaining );
            return true;
        }

        return true;
    }

    // Get Subscribers.
    public function get_all_subscribers( \WP_REST_Request $request ) {
        $subcription_table = new SubscriptionsTable();

        $per_page = $request->get_param( 'per_page' ) ?? 20;
        $page = $request->get_param( 'page' ) ?? 1;
        $offset = ( $page - 1 ) * $per_page;


        $subcribers_data = $subcription_table->get_subscribers( $offset, $per_page );
        $result = [];

        foreach ( $subcribers_data['data'] as $subscriber ) {

            // If Product is not available!!!
            $product = wc_get_product( $subscriber['product_id'] );
            if ( false === $product ) {
                $result[] = [
                    'id' => (int) $subscriber['product_id'],
                    'product_name' => 'Deleted Product!',
                    'waiting' => (int) $subscriber['waiting'],
                    'failed' => (int) $subscriber['failed'],
                ];

                continue;
            }

            $name = $product->get_name();
            $result[] = [
                'id' => (int) $subscriber['product_id'],
                'product_name' => $name,
                'waiting' => (int) $subscriber['waiting'],
                'failed' => (int) $subscriber['failed'],
            ];
        }

        return new \WP_REST_Response(
            array(
                'code' => 'subscribers',
                'message' => 'All Subscribers fetched successfully',
                'data' => $result,
                'status' => 'success',
                'total_products' => $subcribers_data['products'],
                'total_pages' => $subcribers_data['pages']
            ), 200 );
    }
}