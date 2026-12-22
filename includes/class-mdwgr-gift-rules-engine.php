<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class MDW_Coupons_Gifts_Gift_Rules_Engine {
    const CART_ITEM_KEY = 'mdwgr_rule_gift';
    public static function active_rules() {
        $rules = get_posts( array( 'post_type' => MDW_Coupons_Gifts_Gift_Rules_CPT::POST_TYPE, 'post_status' => 'publish', 'posts_per_page' => -1 ) );
        usort( $rules, function ( $a, $b ) {
            $diff = (int) self::meta( $a->ID, '_mdwgr_priority', 10 ) <=> (int) self::meta( $b->ID, '_mdwgr_priority', 10 );
            return $diff ?: $a->ID <=> $b->ID;
        } );
        return $rules;
    }
    public static function meta( $id, $key, $default = '' ) {
        $value = get_post_meta( $id, $key, true );
        return '' === $value || null === $value ? $default : $value;
    }
    public static function evaluate_condition( $id, $cart ) {
        $type = self::meta( $id, '_mdwgr_condition_type', 'cart_subtotal' );
        $items = MDW_Coupons_Gifts_Cart::paid_items( $cart );
        $current = 0;
        $target = (float) self::meta( $id, '_mdwgr_condition_min', 0 );
        if ( 'cart_qty' === $type ) {
            $target = (int) self::meta( $id, '_mdwgr_condition_min_qty', 1 );
            foreach ( $items as $item ) { $current += $item['quantity']; }
        } elseif ( 'category_qty' === $type ) {
            $target = (int) self::meta( $id, '_mdwgr_condition_min_qty', 0 );
            $cat = (int) self::meta( $id, '_mdwgr_condition_category', 0 );
            $term = $cat > 0 ? get_term( $cat, 'product_cat' ) : null;
            if ( $term && ! is_wp_error( $term ) ) {
                $children = get_term_children( $cat, 'product_cat' );
                if ( ! is_wp_error( $children ) ) {
                    $categories = array_merge( array( $cat ), array_map( 'intval', $children ) );
                    // Variations use their parent product's categories. Count each line once,
                    // even when a product belongs to several matching categories.
                    foreach ( $items as $item ) {
                        if ( has_term( $categories, 'product_cat', (int) $item['product_id'] ) ) {
                            $current += $item['quantity'];
                        }
                    }
                }
            }
        } elseif ( 'buy_x_get_y' === $type ) {
            $target = max( 1, (int) self::meta( $id, '_mdwgr_trigger_qty', 1 ) );
            $trigger = (int) self::meta( $id, '_mdwgr_trigger_product', 0 );
            foreach ( $items as $item ) {
                if ( $trigger && in_array( $trigger, array( (int) $item['product_id'], (int) ( $item['variation_id'] ?? 0 ) ), true ) ) {
                    $current += $item['quantity'];
                }
            }
        } elseif ( 'cart_subtotal' === $type && 'total' === self::meta( $id, '_mdwgr_condition_calc_on' ) ) {
            $current = MDW_Coupons_Gifts_Cart::discounted_merchandise_total( $cart );
        } elseif ( in_array( $type, array( 'cart_subtotal', 'category' ), true ) ) {
            $cat = (int) self::meta( $id, '_mdwgr_condition_category', 0 );
            foreach ( $items as $item ) {
                if ( 'category' === $type && ( ! $cat || ! has_term( $cat, 'product_cat', $item['product_id'] ) ) ) { continue; }
                $current += wc_get_price_excluding_tax( $item['data'], array( 'qty' => $item['quantity'] ) );
            }
        }
        $current = round( $current, wc_get_price_decimals() );
        return array( 'met' => ! empty( $items ) && $target > 0 && $current >= $target,
            'current' => $current, 'target' => $target, 'remaining' => max( 0, $target - $current ) );
    }
    /** Repetition is opt-in and only applies to unit-based conditions. */
    public static function gift_quantity( $id, $condition ) {
        $quantity = max( 1, (int) self::meta( $id, '_mdwgr_gift_qty', 1 ) );
        if ( empty( $condition['met'] ) ) { return 0; }
        $type = self::meta( $id, '_mdwgr_condition_type', 'cart_subtotal' );
        if ( 'yes' !== self::meta( $id, '_mdwgr_repeat_groups', 'no' )
            || ! in_array( $type, array( 'category_qty', 'cart_qty', 'buy_x_get_y' ), true ) ) {
            return $quantity;
        }
        $target = (float) $condition['target'];
        if ( $target <= 0 ) { return 0; }
        return $quantity * (int) floor( (float) $condition['current'] / $target );
    }
    public static function get_rule_status( $id, $cart ) {
        $condition = self::evaluate_condition( $id, $cart );
        $today = current_time( 'Y-m-d' );
        $start = self::meta( $id, '_mdwgr_start_date' );
        $end = self::meta( $id, '_mdwgr_end_date' );
        $available = 'publish' === get_post_status( $id )
            && ( ! $start || $today >= $start ) && ( ! $end || $today <= $end )
            && MDW_Coupons_Gifts_Quota::available( $id )
            && ( 'yes' !== self::meta( $id, '_mdwgr_new_customers_only' ) || MDW_Coupons_Gifts_New_Customer::is_current_customer_new() )
            && ( 'yes' !== self::meta( $id, '_mdwgr_exclude_if_coupon' ) || ! $cart->get_applied_coupons() );
        return array_merge( $condition, array( 'available' => $available, 'eligible' => $available && $condition['met'] ) );
    }
    public static function describe_condition( $id ) {
        $type = self::meta( $id, '_mdwgr_condition_type', 'cart_subtotal' );
        if ( 'cart_qty' === $type ) { return sprintf( /* translators: %d: Number of purchased units. */ __( '%d purchased units', 'marketingdeweb-gift-rules-for-woocommerce' ), self::meta( $id, '_mdwgr_condition_min_qty', 1 ) ); }
        if ( 'category_qty' === $type ) {
            $term = get_term( (int) self::meta( $id, '_mdwgr_condition_category', 0 ), 'product_cat' );
            $name = $term && ! is_wp_error( $term ) ? $term->name : __( 'Category unavailable', 'marketingdeweb-gift-rules-for-woocommerce' );
            return sprintf( /* translators: 1: Number of units, 2: Product category name. */ __( '%1$d units from %2$s (including subcategories)', 'marketingdeweb-gift-rules-for-woocommerce' ), self::meta( $id, '_mdwgr_condition_min_qty', 0 ), $name );
        }
        if ( 'buy_x_get_y' === $type ) {
            $p = wc_get_product( self::meta( $id, '_mdwgr_trigger_product' ) );
            return self::meta( $id, '_mdwgr_trigger_qty', 1 ) . ' × ' . ( $p ? $p->get_name() : '—' );
        }
        $label = 'category' === $type ? __( 'Category', 'marketingdeweb-gift-rules-for-woocommerce' ) : __( 'Purchased products', 'marketingdeweb-gift-rules-for-woocommerce' );
        return $label . ' ≥ ' . wp_strip_all_tags( wc_price( self::meta( $id, '_mdwgr_condition_min', 0 ) ) );
    }
    public static function describe_gift( $id ) {
        $names = array();
        foreach ( (array) self::meta( $id, '_mdwgr_gift_products', array() ) as $pid ) {
            $p = wc_get_product( $pid );
            if ( $p ) { $names[] = $p->get_name(); }
        }
        return implode( ', ', $names );
    }
}
