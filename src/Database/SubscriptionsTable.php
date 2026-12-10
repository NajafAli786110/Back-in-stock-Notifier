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
        dbDelta($query);
    }

    public function table_name() {
        global $wpdb;
        return $wpdb->prefix . 'bisn_subscriptions';
    }
}