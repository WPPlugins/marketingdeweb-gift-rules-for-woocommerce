<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** One-time legacy import; keeps rule IDs and legacy records for audit/rollback. */
class MDWGR_Migration {
    const VERSION = '1';

    public function __construct() {
        add_filter( 'woocommerce_get_cart_item_from_session', array( $this, 'cart_item' ), 5, 2 );
    }

    public function cart_item( $item, $stored ) {
        foreach ( array( 'coupon_gift', 'rule_gift', 'no_shipping', 'gift_value', 'promo_name' ) as $suffix ) {
            if ( ! array_key_exists( 'mdwgr_' . $suffix, $item ) && array_key_exists( 'cyr_' . $suffix, $stored ) ) {
                $item[ 'mdwgr_' . $suffix ] = $stored[ 'cyr_' . $suffix ];
            }
        }
        return $item;
    }

    private static function exists( $table ) {
        global $wpdb;
        return $table === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) );
    }

    private static function assert_result( $result ) {
        if ( false === $result ) { throw new RuntimeException( 'Migration query failed.' ); }
    }

    public static function run() {
        global $wpdb;
        if ( self::VERSION === get_option( 'mdwgr_legacy_migration' ) ) {
            MDW_Coupons_Gifts_Install::maybe_upgrade();
            return true;
        }
        $lock = 'mdwgr_migrate_' . md5( DB_NAME . $wpdb->prefix );
        // SQLite has no MySQL advisory locks. Use the core option lock there.
        $sqlite = defined( 'DB_ENGINE' ) && 'sqlite' === DB_ENGINE;
        if ( $sqlite ) {
            require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
            if ( ! WP_Upgrader::create_lock( $lock, 3600 ) ) { return false; }
        } elseif ( '1' !== (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 5)', $lock ) ) ) { return false; }
        try {
            // Another request may have finished while this request waited for the lock.
            wp_cache_delete( 'mdwgr_legacy_migration', 'options' );
            if ( self::VERSION === get_option( 'mdwgr_legacy_migration' ) ) { return true; }
            MDW_Coupons_Gifts_Install::create_log_table();
            foreach ( array( 'mdwgr_log', 'mdwgr_claims' ) as $suffix ) {
                if ( ! self::exists( $wpdb->prefix . $suffix ) ) { throw new RuntimeException( 'Migration table missing.' ); }
            }
            self::assert_result( $wpdb->query( 'START TRANSACTION' ) );
            $keys = array( 'also_discount', 'condition_calc_on', 'condition_category', 'condition_min', 'condition_min_qty', 'condition_type', 'coupon_gift', 'end_date', 'exclude_if_coupon', 'extra_discount_amount', 'extra_discount_type', 'gift_mode', 'gift_no_shipping', 'gift_products', 'gift_qty', 'gift_value', 'log_snapshot', 'max_orders', 'new_customer_check', 'new_customers_only', 'no_shipping', 'priority', 'progress_text', 'promo_name', 'removable', 'repeat_groups', 'rule_gift', 'show_progress', 'start_date', 'success_text', 'trigger_product', 'trigger_qty' );
            $tables = array( array( $wpdb->postmeta, 'post_id' ), array( $wpdb->prefix . 'woocommerce_order_itemmeta', 'order_item_id' ), array( $wpdb->prefix . 'wc_orders_meta', 'order_id' ) );
            foreach ( $tables as $definition ) {
                list( $table, $owner ) = $definition;
                if ( ! self::exists( $table ) ) { continue; }
                foreach ( $keys as $suffix ) {
                    self::assert_result( $wpdb->query( $wpdb->prepare(
                        'INSERT INTO %i (%i,meta_key,meta_value) SELECT old.%i,%s,old.meta_value FROM %i old LEFT JOIN %i fresh ON fresh.%i=old.%i AND fresh.meta_key=%s WHERE old.meta_key=%s AND fresh.meta_key IS NULL',
                        $table, $owner, $owner, '_mdwgr_' . $suffix, $table, $table, $owner, $owner, '_mdwgr_' . $suffix, '_cyr_' . $suffix
                    ) ) );
                }
            }
            // Copy complete rows, preserving log IDs and quota reservations.
            foreach ( array( 'log', 'claims' ) as $suffix ) {
                $old = $wpdb->prefix . 'cyr_' . $suffix;
                $new = $wpdb->prefix . 'mdwgr_' . $suffix;
                if ( self::exists( $old ) ) {
                    // Explicit column lists keep identifiers static and preserve the original IDs.
                    if ( 'claims' === $suffix ) {
                        self::assert_result( $wpdb->query( $wpdb->prepare(
                            'INSERT IGNORE INTO %i (rule_id,order_id,created_at) SELECT rule_id,order_id,created_at FROM %i', $new, $old
                        ) ) );
                    } else {
                        self::assert_result( $wpdb->query( $wpdb->prepare(
                            'INSERT IGNORE INTO %i (id,order_id,promo_type,promo_id,promo_code,promo_name,benefit_type,benefit_value,gift_product_id,gift_qty,is_new_customer,customer_id,customer_email,order_status,order_total,date_created) SELECT id,order_id,promo_type,promo_id,promo_code,promo_name,benefit_type,benefit_value,gift_product_id,gift_qty,is_new_customer,customer_id,customer_email,order_status,order_total,date_created FROM %i', $new, $old
                        ) ) );
                        // These columns were introduced after the first private package.
                        $columns = $wpdb->get_col( $wpdb->prepare( 'SHOW COLUMNS FROM %i', $old ) );
                        if ( in_array( 'line_key', $columns, true ) ) {
                            self::assert_result( $wpdb->query( $wpdb->prepare(
                                'UPDATE %i fresh INNER JOIN %i legacy ON fresh.id=legacy.id SET fresh.line_key=legacy.line_key', $new, $old
                            ) ) );
                        }
                        if ( in_array( 'currency', $columns, true ) ) {
                            self::assert_result( $wpdb->query( $wpdb->prepare(
                                'UPDATE %i fresh INNER JOIN %i legacy ON fresh.id=legacy.id SET fresh.currency=legacy.currency', $new, $old
                            ) ) );
                        }
                    }
                    if ( (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', $new ) ) < (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', $old ) ) ) { throw new RuntimeException( 'Incomplete legacy log import.' ); }
                }
            }
            // Older packages may have logs but no reservation table.
            self::assert_result( $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO %i (rule_id,order_id,created_at)
                SELECT promo_id,order_id,MIN(date_created) FROM %i
                WHERE promo_type='rule' AND promo_id IS NOT NULL
                AND order_status NOT IN ('cancelled','failed','refunded','trash') GROUP BY promo_id,order_id",
                $wpdb->prefix . 'mdwgr_claims', $wpdb->prefix . 'mdwgr_log' ) ) );
            $rule_ids = $wpdb->get_col( $wpdb->prepare( 'SELECT ID FROM %i WHERE post_type=%s', $wpdb->posts, 'cyr_gift_rule' ) );
            self::assert_result( $wpdb->query( $wpdb->prepare( 'UPDATE %i SET post_type=%s WHERE post_type=%s', $wpdb->posts, 'mdwgr_gift_rule', 'cyr_gift_rule' ) ) );
            $coupon_ids = $wpdb->get_col( $wpdb->prepare( 'SELECT post_id FROM %i WHERE meta_key=%s AND meta_value=%s', $wpdb->postmeta, 'discount_type', 'cyr_gift' ) );
            self::assert_result( $wpdb->query( $wpdb->prepare( 'UPDATE %i SET meta_value=%s WHERE meta_key=%s AND meta_value=%s', $wpdb->postmeta, 'mdwgr_gift', 'discount_type', 'cyr_gift' ) ) );
            if ( false === get_option( 'mdwgr_settings', false ) ) {
                $settings = get_option( 'cyr_settings', null );
                add_option( 'mdwgr_settings', is_array( $settings ) ? $settings : MDW_Coupons_Gifts_Install::default_settings(), '', false );
            }
            update_option( 'mdwgr_db_version', MDW_Coupons_Gifts_Install::DB_VERSION, false );
            update_option( 'mdwgr_legacy_migration', self::VERSION, false );
            self::assert_result( $wpdb->query( 'COMMIT' ) );
            foreach ( array_merge( $rule_ids, $coupon_ids ) as $id ) { clean_post_cache( $id ); }
            // Imported order metadata may have been cached by WooCommerce before migration.
            wp_cache_flush();
            return true;
        } catch ( Throwable $error ) {
            $wpdb->query( 'ROLLBACK' );
            wp_cache_flush();
            return false;
        } finally {
            if ( $sqlite ) {
                WP_Upgrader::release_lock( $lock );
            } else {
                $wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock ) );
            }
        }
    }
}
