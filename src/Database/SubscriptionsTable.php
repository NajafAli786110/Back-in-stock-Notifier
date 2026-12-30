<?php
/**
 * Create table for subscribers.
 * 
 * @package EngineWP\BackInStockNotifier
 */

namespace EngineWP\BackInStockNotifier\Database;

class SubscriptionsTable {
    public function register_table() {
        global $wpdb;

        $table_name = $this->table_name();
        $charset_collate = $wpdb->get_charset_collate();

        $query = "CREATE TABLE {$table_name} (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        product_id bigint(20) unsigned NOT NULL,
        email varchar(254) NOT NULL,
        user_id bigint(20),
        status varchar(20) NOT NULL DEFAULT 'waiting',
        token varchar(32) NOT NULL,
        retry int NOT NULL DEFAULT 0,
        created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
        notified_at datetime,
        PRIMARY KEY  (id),
        UNIQUE KEY product_email (product_id, email),
        UNIQUE KEY token (token),
        KEY product_status (product_id, status)
        ) {$charset_collate}";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta( $query );
    }

    public function table_name() {
        global $wpdb;
        return $wpdb->prefix . 'bisn_subscriptions';
    }

    /**
     * Saves a subscription, or puts an existing one back to waiting.
     *
     * One query: the UNIQUE (product_id, email) key decides between insert
     * and update, so there is no separate duplicate check and no race.
     *
     * @param int      $product_id Product or variation ID.
     * @param string   $email      Subscriber email.
     * @param int|null $user_id    Logged-in user ID, null for guests.
     * @return int|false 1 = new row, 2 = existing row updated, 0 = nothing changed, false = DB error.
     */
    public function subscribe( int $product_id, string $email, ?int $user_id ) {
        global $wpdb;

        $token = wp_generate_password( 32, false );

        // prepare() has no NULL placeholder (%d turns null into 0), so a guest gets a literal NULL.
        $user_sql = null === $user_id ? 'NULL' : $wpdb->prepare( '%d', $user_id );

        return $wpdb->query(
            $wpdb->prepare(
                "INSERT INTO %i ( product_id, email, user_id, token, created_at )
                VALUES ( %d, %s, {$user_sql}, %s, %s )
                ON DUPLICATE KEY UPDATE status = 'waiting', notified_at = NULL, retry = 0",
                $this->table_name(),
                $product_id,
                $email,
                $token,
                current_time( 'mysql' )
            )
        );
    }

    public function check_the_product_has_any_subscriber( int $product_id ) {
        global $wpdb;

        $result = $wpdb->get_var( $wpdb->prepare( "SELECT 1 FROM %i WHERE product_id = %d AND status = 'waiting' LIMIT 1", $this->table_name(), $product_id ) );

        return null !== $result;
    }

    public function get_all_specific_product_subscribers( int $product_id, $limit = 50 ) {
        global $wpdb;

        return $wpdb->get_results( $wpdb->prepare(
            "SELECT email, token, retry FROM %i WHERE product_id = %d AND status = 'waiting' ORDER BY retry ASC LIMIT %d",
            $this->table_name(),
            $product_id,
            $limit,
        ), ARRAY_A );
    }

    public function handle_email_success( int $product_id, string $email ) {
        global $wpdb;

        return $wpdb->query(
            $wpdb->prepare(
                "UPDATE %i
                SET status = 'sent',
                    notified_at = %s
                WHERE product_id = %d
                AND email = %s
                ",
                $this->table_name(),
                current_time( 'mysql' ),
                $product_id,
                $email
            )
        );
    }

    public function handle_email_failure( int $product_id, string $email, int $retry ) {
        global $wpdb;

        if ( 2 <= $retry ) {
            $wpdb->query(
                $wpdb->prepare(
                    "UPDATE %i
                SET status = 'fail'
                WHERE product_id = %d
                AND email = %s
                ",
                    $this->table_name(),
                    $product_id,
                    $email
                )
            );
        }

        $wpdb->query(
            $wpdb->prepare(
                "UPDATE %i
                SET retry = %d
                WHERE product_id = %d
                AND email = %s
                ",
                $this->table_name(),
                $retry + 1,
                $product_id,
                $email
            )
        );
    }

    public function delete_subscriber( int $product_id, string $email ) {
        global $wpdb;

        return $wpdb->query(
            $wpdb->prepare(
                "DELETE FROM %i WHERE product_id = %d AND email = %s",
                $this->table_name(),
                $product_id,
                $email
            )
        );
    }

    public function get_all_data_from_token( string $token ) {
        if ( '' === $token || 32 !== strlen( $token ) ) {
            return;
        }

        global $wpdb;
        return $wpdb->get_row(
            $wpdb->prepare(
                "SELECT product_id, email FROM %i 
                WHERE token = %s",
                $this->table_name(),
                $token
            ), ARRAY_A
        );
    }

    public function unsubscribe( string $token ) {
        global $wpdb;

        return $wpdb->query(
            $wpdb->prepare(
                "UPDATE %i
                SET status = 'unsubscribed'
                WHERE token = %s
                ",
                $this->table_name(),
                $token
            )
        );
    }

    // GET SUBSCRIBERS
    public function get_subscribers( int $offset = 0, int $per_page = 20 ) {
        global $wpdb;

        $table_name = $this->table_name();

        $subscribers = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT product_id, 
                SUM(status = 'waiting') AS waiting, 
                SUM(status = 'fail') AS failed
                FROM %i WHERE status IN ('waiting', 'fail') 
                GROUP BY product_id
                ORDER BY waiting DESC, product_id ASC
                LIMIT %d
                OFFSET %d
                ",
                $table_name,
                $per_page,
                $offset
            ), ARRAY_A
        );

        $total_products = (int) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(DISTINCT product_id) 
                FROM %i WHERE status IN ('waiting', 'fail')",
                $table_name
            )
        );

        $total_pages = max(1, ceil( $total_products / $per_page ));

        return array(
            'products' => $total_products,
            'pages' => $total_pages,
            'data' => $subscribers
        );
    }
}