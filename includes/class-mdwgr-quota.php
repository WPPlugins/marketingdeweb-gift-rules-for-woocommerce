<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Rule quotas reserve slots on order creation; cancelled, failed and refunded orders release them. */
class MDW_Coupons_Gifts_Quota {
    public function __construct() {
        add_action( 'woocommerce_checkout_order_created', array( $this, 'reserve' ), 10 );
        add_action( 'woocommerce_store_api_checkout_order_processed', array( $this, 'reserve' ), 10 );
        add_action( 'woocommerce_order_status_changed', array( $this, 'status_changed' ), 10, 4 );
        add_action( 'woocommerce_trash_order', array( $this, 'release' ) );
        add_action( 'woocommerce_before_delete_order', array( $this, 'release' ) );
        add_action( 'wp_trash_post', array( $this, 'release_legacy' ) );
    }
    public static function table() { global $wpdb; return $wpdb->prefix . 'mdwgr_claims'; }
    public static function available( $rule_id, $order_id = 0 ) {
        if ( ! $order_id && class_exists( 'MDW_Coupons_Gifts_Cart' ) ) { $order_id = MDW_Coupons_Gifts_Cart::pending_order_id(); }
        $max = (int) get_post_meta( $rule_id, '_mdwgr_max_orders', true );
        if ( $max <= 0 ) { return true; }
        global $wpdb;
        $table = self::table();
        if ( $order_id && $wpdb->get_var( $wpdb->prepare( "SELECT order_id FROM %i WHERE rule_id=%d AND order_id=%d", $table, $rule_id, $order_id ) ) ) { return true; }
        return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE rule_id=%d", $table, $rule_id ) ) < $max;
    }
    public function reserve( $order ) {
        global $wpdb;
        $ids = array();
        foreach ( $order->get_items() as $item ) {
            if ( $item->get_meta( '_mdwgr_rule_gift' ) ) { $ids[] = (int) $item->get_meta( '_mdwgr_rule_gift' ); }
        }
        $ids = array_unique( $ids ); sort( $ids, SORT_NUMERIC );
        $locks = array(); $inserted = array();
        try {
            foreach ( $ids as $id ) {
                // INSERT IGNORE is atomic; do not use add_option, whose upsert can race.
                $lock = 'mdwgr_quota_lock_' . $id;
                $token = time() . ':' . wp_generate_uuid4();
                if ( 1 !== $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO {$wpdb->options} (option_name,option_value,autoload) VALUES (%s,%s,'no')", $lock, $token ) ) ) {
                    $old = $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name=%s", $lock ) );
                    if ( $old && (int) $old < time() - 120 ) {
                        $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name=%s AND option_value=%s", $lock, $old ) );
                        wp_cache_delete( $lock, 'options' );
                    }
                    if ( 1 !== $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO {$wpdb->options} (option_name,option_value,autoload) VALUES (%s,%s,'no')", $lock, $token ) ) ) {
                    throw new Exception( __( 'This promotion is being reserved. Please wait a few seconds and try again.', 'marketingdeweb-gift-rules-for-woocommerce' ) );
                }
                }
                $locks[ $lock ] = $token;
                if ( ! self::available( $id, $order->get_id() ) ) {
                    throw new Exception( __( 'This promotion has reached its order limit. Update your cart.', 'marketingdeweb-gift-rules-for-woocommerce' ) );
                }
                $table = self::table();
                $exists = $wpdb->get_var( $wpdb->prepare( "SELECT order_id FROM %i WHERE rule_id=%d AND order_id=%d", $table, $id, $order->get_id() ) );
                if ( ! $exists ) {
                    if ( false === $wpdb->insert( $table, array( 'rule_id' => $id, 'order_id' => $order->get_id(), 'created_at' => current_time( 'mysql' ) ) ) ) {
                        throw new Exception( __( 'The promotion could not be reserved. Please try again.', 'marketingdeweb-gift-rules-for-woocommerce' ) );
                    }
                    $inserted[] = $id;
                }
            }
        } catch ( Exception $e ) {
            foreach ( $inserted as $id ) { $wpdb->delete( self::table(), array( 'rule_id' => $id, 'order_id' => $order->get_id() ) ); }
            throw $e;
        } finally {
            foreach ( $locks as $lock => $token ) {
                $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name=%s AND option_value=%s", $lock, $token ) );
                wp_cache_delete( $lock, 'options' );
            }
        }
    }
    public function release( $order_id ) { global $wpdb; $wpdb->delete( self::table(), array( 'order_id' => $order_id ) ); }
    public function release_legacy( $id ) { if ( 'shop_order' === get_post_type( $id ) ) { $this->release( $id ); } }
    public function status_changed( $id, $from, $to, $order ) {
        if ( in_array( $to, array( 'cancelled', 'failed', 'refunded', 'trash' ), true ) ) { $this->release( $id ); }
        elseif ( in_array( $from, array( 'cancelled', 'failed', 'refunded', 'trash' ), true ) ) {
            // Administrative reactivation must count the actual order, even when it exceeds a newer limit.
            global $wpdb;
            foreach ( $order->get_items() as $item ) {
                $rule_id = (int) $item->get_meta( '_mdwgr_rule_gift' );
                if ( $rule_id ) { $wpdb->replace( self::table(), array( 'rule_id' => $rule_id, 'order_id' => $id, 'created_at' => current_time( 'mysql' ) ) ); }
            }
        }
    }
}
