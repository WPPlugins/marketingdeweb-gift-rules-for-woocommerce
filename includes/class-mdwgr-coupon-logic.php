<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Gift coupons use WooCommerce's native discount allocation, rounding and taxes. */
class MDW_Coupons_Gifts_Coupon_Logic {
    const CART_ITEM_KEY = 'mdwgr_coupon_gift';
    public function __construct() {
        add_filter( 'woocommerce_coupon_get_discount_type', array( $this, 'effective_type' ), 10, 2 );
        add_filter( 'woocommerce_coupon_get_amount', array( $this, 'effective_amount' ), 10, 2 );
        add_filter( 'woocommerce_coupon_get_items_to_validate', array( $this, 'paid_validation_items' ) );
        add_filter( 'woocommerce_coupon_get_items_to_apply', array( $this, 'eligible_items' ), 10, 2 );
        add_filter( 'woocommerce_coupon_is_valid', array( $this, 'validate_customer' ), 10, 2 );
    }
    public static function customer_error() {
        $settings = get_option( 'mdwgr_settings', array() );
        return ( $settings['coupon_new_customer_error'] ?? '' ) ?: __( 'This coupon is only available to first-time customers.', 'marketingdeweb-gift-rules-for-woocommerce' );
    }
    public static function is_gift( $coupon ) { return 'mdwgr_gift' === $coupon->get_discount_type( 'edit' ); }
    private function runtime() { return ! is_admin() || wp_doing_ajax(); }
    public function effective_type( $type, $coupon ) {
        if ( ! $this->runtime() || ! self::is_gift( $coupon ) ) { return $type; }
        return 'fixed_cart' === $coupon->get_meta( '_mdwgr_extra_discount_type' ) ? 'fixed_cart' : 'percent';
    }
    public function effective_amount( $amount, $coupon ) {
        if ( ! $this->runtime() || ! self::is_gift( $coupon ) ) { return $amount; }
        if ( 'yes' !== $coupon->get_meta( '_mdwgr_also_discount' ) ) { return 0; }
        $amount = max( 0, (float) $coupon->get_meta( '_mdwgr_extra_discount_amount' ) );
        return 'fixed_cart' === $coupon->get_meta( '_mdwgr_extra_discount_type' ) ? $amount : min( 100, $amount );
    }
    public function paid_validation_items( $items ) {
        return array_filter( $items, function ( $item ) { return ! is_array( $item->object ) || ! MDW_Coupons_Gifts_Cart::is_gift( $item->object ); } );
    }
    public function eligible_items( $items, $coupon ) {
        if ( ! self::is_gift( $coupon ) ) { return $items; }
        // Use product-level eligibility even for fixed-cart discounts.
        $check = clone $coupon;
        $check->set_discount_type( 'percent' );
        return array_filter( $items, function ( $item ) use ( $check ) {
            return ! MDW_Coupons_Gifts_Cart::is_gift( $item->object ) && $check->is_valid_for_product( $item->product, $item->object );
        } );
    }
    public function validate_customer( $valid, $coupon ) {
        if ( $valid && self::is_gift( $coupon ) && ! array_filter( (array) $coupon->get_meta( '_mdwgr_gift_products' ) ) ) {
            throw new Exception( esc_html__( 'No gifts have been configured for this coupon yet.', 'marketingdeweb-gift-rules-for-woocommerce' ) );
        }
        if ( $valid && 'yes' === $coupon->get_meta( '_mdwgr_new_customers_only' ) ) {
            $mode = $coupon->get_meta( '_mdwgr_new_customer_check' ) ?: MDW_Coupons_Gifts_New_Customer::mode();
            if ( ! MDW_Coupons_Gifts_New_Customer::is_current_customer_new( $mode ) ) {
                throw new Exception( esc_html( self::customer_error() ) );
            }
        }
        return $valid;
    }
}
