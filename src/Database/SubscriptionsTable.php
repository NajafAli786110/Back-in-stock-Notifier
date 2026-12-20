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
                ON DUPLICATE KEY UPDATE status = 'waiting', notified_at = NULL",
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
}