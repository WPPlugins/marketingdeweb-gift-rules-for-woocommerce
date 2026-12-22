<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Snapshot actual order lines once. Later status/price edits cannot rewrite promotion history. */
class MDW_Coupons_Gifts_Order_Logging {
    public function __construct() {
        add_action( 'woocommerce_checkout_order_processed', array( $this, 'log_order' ), 30 );
        add_action( 'woocommerce_store_api_checkout_order_processed', array( $this, 'log_object' ), 30 );
        add_action( 'woocommerce_order_status_changed', array( $this, 'status_changed' ), 30, 4 );
        add_action( 'woocommerce_order_refunded', array( $this, 'log_order' ), 30 );
        add_action( 'woocommerce_trash_order', array( 'MDW_Coupons_Gifts_Logger', 'delete_for_order' ) );
        add_action( 'woocommerce_before_delete_order', array( 'MDW_Coupons_Gifts_Logger', 'delete_for_order' ) );
        add_action( 'wp_trash_post', array( $this, 'legacy_trash' ) );
    }
    public function legacy_trash( $id ) { if ( 'shop_order' === get_post_type( $id ) ) { MDW_Coupons_Gifts_Logger::delete_for_order( $id ); } }
    public function log_order( $id ) { $this->log_object( wc_get_order( $id ) ); }
    public function status_changed( $id, $from, $to, $order ) { $this->log_object( $order ); }
    public function log_object( $order ) {
        if ( ! $order instanceof WC_Order || $order->has_status( 'checkout-draft' ) ) { return; }
        $snapshot = $order->get_meta( '_mdwgr_log_snapshot', true );
        if ( ! is_array( $snapshot ) ) {
            $snapshot = array();
            $previous = wc_get_orders( array( 'limit' => 1, 'return' => 'ids', 'type' => 'shop_order',
                'billing_email' => $order->get_billing_email(), 'status' => MDW_Coupons_Gifts_New_Customer::paid_statuses(),
                'exclude' => array( $order->get_id() ), 'date_created' => '<' . $order->get_date_created()->getTimestamp() ) );
            $base = array( 'order_id' => $order->get_id(), 'customer_id' => $order->get_customer_id(),
                'customer_email' => $order->get_billing_email(), 'is_new_customer' => empty( $previous ),
                'currency' => $order->get_currency(), 'date_created' => $order->get_date_created()->date( 'Y-m-d H:i:s' ) );
            foreach ( $order->get_items( 'coupon' ) as $item_id => $item ) {
                $coupon = new WC_Coupon( $item->get_code() );
                $snapshot[] = array_merge( $base, array( 'line_key' => 'coupon:' . $item_id,
                    'promo_type' => 'coupon', 'promo_id' => $coupon->get_id(), 'promo_code' => $item->get_code(),
                    'promo_name' => $item->get_code(), 'benefit_type' => 'discount',
                    'benefit_value' => (float) $item->get_discount() + (float) $item->get_discount_tax() ) );
            }
            foreach ( $order->get_items() as $item_id => $item ) {
                $rule = $item->get_meta( '_mdwgr_rule_gift' );
                $code = $item->get_meta( '_mdwgr_coupon_gift' );
                if ( ! $rule && ! $code ) { continue; }
                $coupon = $code ? new WC_Coupon( $code ) : null;
                $snapshot[] = array_merge( $base, array( 'line_key' => 'gift:' . $item_id,
                    'promo_type' => $code ? 'coupon' : 'rule', 'promo_id' => $code ? $coupon->get_id() : (int) $rule,
                    'promo_code' => $code ?: null, 'promo_name' => $item->get_meta( '_mdwgr_promo_name' ) ?: ( $code ?: get_the_title( $rule ) ),
                    'benefit_type' => 'gift', 'benefit_value' => (float) $item->get_meta( '_mdwgr_gift_value' ),
                    'gift_product_id' => $item->get_variation_id() ?: $item->get_product_id(), 'gift_qty' => $item->get_quantity() ) );
            }
            // Do not freeze an empty snapshot during an early status transition.
            if ( ! $snapshot ) { return; }
            $order->update_meta_data( '_mdwgr_log_snapshot', $snapshot );
            $order->save_meta_data();
        }
        global $wpdb;
        $table = MDW_Coupons_Gifts_Logger::table();
        $wpdb->query( $wpdb->prepare( "DELETE FROM %i WHERE order_id=%d AND (line_key IS NULL OR line_key='')", $table, $order->get_id() ) );
        foreach ( $snapshot as $row ) {
            $row['order_status'] = $order->get_status();
            $row['order_total'] = max( 0, (float) $order->get_total() - (float) $order->get_total_refunded() );
            MDW_Coupons_Gifts_Logger::log( $row );
        }
    }
}
