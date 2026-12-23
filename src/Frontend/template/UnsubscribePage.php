<?php
/**
 * HTML page for unsubscribe with functionality.
 * 
 * @package EngineWP\BackInStockNotifier.
 */

namespace EngineWP\BackInStockNotifier\Frontend\template;

class UnsubscribePage {
    public function page_html( $product = null, $type = null ) {
        ob_start();
        ?>

        <!DOCTYPE html>
        <html lang="en">

        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Confirm Unsubscription</title>
            <?php wp_head(); ?>

            <style>
                .bisn-unsubscribe-wrapper {
                    min-height: 85vh;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    padding: 20px;
                    background: #f6f7f7;
                    font-family: Arial, sans-serif;
                }

                .bisn-unsubscribe-card {
                    width: 100%;
                    max-width: 460px;
                    padding: 35px;
                    background: #fff;
                    border: 1px solid #e5e5e5;
                    border-radius: 10px;
                    text-align: center;
                    box-sizing: border-box;
                }

                .bisn-unsubscribe-card h2 {
                    font-size: 25px;
                    margin-bottom: 18px;
                }

                .bisn-unsubscribe-card p {
                    color: #646970;
                    line-height: 1.7;
                }

                .bisn-unsubscribe-card .button {
                    display: inline-block;
                    padding: 8px 20px;
                    background: #2271b1;
                    color: #fff;
                    border: none;
                    border-radius: 4px;
                    text-decoration: none;
                    cursor: pointer;
                }

                .bisn-unsubscribe-card .button:hover {
                    background: #135e96;
                }

                .bisn-cancel {
                    margin-top: 22px;
                }

                .bisn-status-icon {
                    width: 55px;
                    height: 55px;
                    margin: 0 auto 20px;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    border-radius: 50%;
                    font-size: 28px;
                    font-weight: bold;
                }

                .bisn-status-warning {
                    color: #946200;
                    background: #fff3cd;
                }

                .bisn-unsubscribe-card .button {
                    margin-top: 15px;
                }

                .bisn-status-success {
                    width: 58px;
                    height: 58px;
                    margin: 0 auto 20px;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    border-radius: 50%;
                    background: #d1fae5;
                    color: #059669;
                    font-size: 28px;
                    font-weight: bold;
                }

                .bisn-unsubscribe-card h2 {
                    color: #1d2327;
                    margin-bottom: 16px;
                }

                .bisn-unsubscribe-card .description {
                    margin-top: 12px;
                    margin-bottom: 20px;
                }

                .bisn-unsubscribe-card .button {
                    margin-top: 12px;
                }
            </style>
        </head>

        <body class="wp-core-ui">

            <?php 
            if ( $product && 'success' === $type ) {
                $this->success( $product );
            } else if ( ! $product ) {
                $this->subscription_not_found();
            } else {
                $this->confirmation_box( $product );
            } ?>
        </body>

        </html>

        <?php return ob_get_clean();
    }

    private function subscription_not_found() {
        ?>
        <div class="bisn-unsubscribe-wrapper">
            <div class="bisn-unsubscribe-card">

                <div class="bisn-status-icon bisn-status-warning">!</div>

                <h2>Subscription Not Found</h2>

                <p>
                    We couldn't find your email address in any waiting list.
                </p>

                <p class="description">
                    You may have already unsubscribed, or you never subscribed
                    to any back-in-stock notifications.
                </p>

                <a href="<?php echo esc_url( home_url() ); ?>" class="button button-primary">
                    Back to Store
                </a>

            </div>
        </div>
        <?php
    }

    private function confirmation_box( array $product ) {
        ?>
        <div class="bisn-unsubscribe-wrapper">
            <div class="bisn-unsubscribe-card">

                <?php
                $product_data = wc_get_product( $product['product_id'] );
                ?>
                <h2>Leave the Waiting List?</h2>
                <p>
                    Are you sure you want to unsubscribe from back-in-stock
                    notifications for
                    <strong><?php echo $product_data ? esc_html( $product_data->get_name() ) : 'this product'; ?></strong>?
                </p>

                <p class="description">
                    You will no longer receive an email when this product becomes available again.
                </p>

                <form method="POST">
                    <button type="submit" name="confirm_unsubscribe" class="button button-primary">
                        Yes, Unsubscribe Me
                    </button>
                </form>

                <p class="bisn-cancel">
                    <a href="<?php echo esc_url( home_url() ); ?>">
                        No, keep me subscribed
                    </a>
                </p>

            </div>
        </div>
        <?php
    }

    private function success( array $product ) {
        ?>
        <div class="bisn-unsubscribe-wrapper">
            <div class="bisn-unsubscribe-card">

                <?php
                $product_data = wc_get_product( $product['product_id'] );
                ?>

                <div class="bisn-status-icon bisn-status-success">
                    &#10003;
                </div>

                <h2>Successfully Unsubscribed!</h2>

                <p>
                    You have been successfully removed from the waiting list
                    for <strong><?php echo $product_data ? esc_html( $product_data->get_name() ) : 'this product'; ?></strong>.
                </p>

                <p class="description">
                    You will no longer receive back-in-stock notifications
                    for this product.
                </p>

                <a href="<?php echo esc_url( home_url() ); ?>" class="button button-primary">
                    Continue Shopping
                </a>

            </div>
        </div>

        <?php
    }
}