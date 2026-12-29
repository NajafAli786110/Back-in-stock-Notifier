<?php
/**
 * Create form to show on frontend, so user can fill the form and join the waitlist.
 * 
 * @package EngineWP\BackInStockNotifier
 */

namespace EngineWP\BackInStockNotifier\Frontend;

class SubscribeForm {
    public function enqueue_scripts() {
        wp_enqueue_script(
            'bisn-subscribe-form',
            plugin_dir_url( BISN_MAIN_FILE ) . 'src/Frontend/Js/main.js',
            array(),
            BISN_DB_VERSION,
            true
        );

        wp_enqueue_style( 'bisn-subscription-form',
            plugin_dir_url( BISN_MAIN_FILE ) . 'src/Frontend/Css/main.css',
            array(),
            BISN_DB_VERSION,
            null
        );

        wp_localize_script( 'bisn-subscribe-form', 'bisnData', array(
            'restUrl' => rest_url( 'bisn/v1/subscribe' ),
            'nonce' => is_user_logged_in() ? wp_create_nonce( 'wp_rest' ) : '',
        ) );
    }

    public function custom_out_of_stock_html( string $html, \WC_Product $product ) {
        if ( $product->is_type( 'simple' ) && ! $product->is_in_stock() ) {
            return $this->get_custom_notify_html( $product->get_id() );
        }

        return $html;
    }
    public function custom_variation_out_of_stock_html( array $variation_data, $product, \WC_Product $variation ) {
        if ( ! $variation->is_in_stock() ) {
            $variation_data['availability_html'] = $this->get_custom_notify_html( $variation->get_id() );
        }

        return $variation_data;
    }

    private function get_custom_notify_html( int $product_id ) {
        ob_start();
        ?>
        <div class="bisn_custom-notify-wrapper" data-product-id="<?php echo esc_attr( $product_id ); ?>">
            <p class="stock out-of-stock">Out of stock, Join waitlist!</p>
            <div class="notify-form" style="display: flex; gap: 4px;">
                <?php
                $current_user_email = '';
                if ( is_user_logged_in() ) {
                    $user = wp_get_current_user();
                    $current_user_email = $user->user_email;
                }
                ?>
                <input type="text" name="website_url" class="website_url" value="" aria-hidden="true" tabindex="-1"
                    autocomplete="off">
                <input type="email" placeholder="Enter your email" name="email" class="subscriber_email"
                    value="<?php echo esc_attr( $current_user_email ) ?>" required />
                <button type="button" class="button notify-submit-btn">Notify Me</button>
            </div>
            <p class="notice bisn-notice-message" aria-live="polite"></p>
        </div>
        <?php
        $this->enqueue_scripts();
        return ob_get_clean();
    }
}