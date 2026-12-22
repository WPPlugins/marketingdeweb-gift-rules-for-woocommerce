<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Identity checks use WC order fields, which work with HPOS and legacy storage. */
class MDW_Coupons_Gifts_New_Customer {
    private static $cache = array();
    public static $checkout_data = null;

    public static function mode() {
        $settings = get_option( 'mdwgr_settings', array() );
        return ( $settings['new_customer_check_mode'] ?? 'email' ) === 'full' ? 'full' : 'email';
    }

    public static function paid_statuses() {
        $settings = get_option( 'mdwgr_settings', array() );
        $statuses = $settings['paid_order_statuses'] ?? array( 'processing', 'completed' );
        $valid = array_keys( wc_get_order_statuses() );
        return array_values( array_intersect( $valid, array_map( function ( $s ) {
            return 'wc-' === substr( $s, 0, 3 ) ? $s : 'wc-' . $s;
        }, (array) $statuses ) ) );
    }

    public static function current_data() {
        if ( null !== self::$checkout_data ) { return self::$checkout_data; }
        $customer = WC()->customer;
        $data = array();
        foreach ( array( 'email', 'phone', 'address_1', 'address_2', 'postcode', 'country' ) as $field ) {
            $method = 'get_billing_' . $field;
            $data[ 'billing_' . $field ] = $customer ? $customer->$method() : '';
        }
        if ( ! $data['billing_email'] && is_user_logged_in() ) {
            $data['billing_email'] = wp_get_current_user()->user_email;
        }
        return $data;
    }

    public static function check( $data, $mode = '', $exclude = 0 ) {
        $email = sanitize_email( $data['billing_email'] ?? '' );
        if ( ! $email ) { return false; }
        $mode = $mode ?: self::mode();
        $base = array( 'limit' => 1, 'status' => self::paid_statuses(), 'return' => 'ids', 'type' => 'shop_order' );
        if ( empty( $base['status'] ) ) { return true; }
        if ( $exclude ) { $base['exclude'] = array( $exclude ); }
        $queries = array( array( 'billing_email' => $email ) );
        if ( is_user_logged_in() ) { $queries[] = array( 'customer_id' => get_current_user_id() ); $queries[] = array( 'billing_email' => wp_get_current_user()->user_email ); }
        if ( 'full' === $mode ) {
            // Phone is an additional exact match, never a substitute for email.
            $phone = wc_sanitize_phone_number( $data['billing_phone'] ?? '' );
            if ( $phone ) { $queries[] = array( 'billing_phone' => $phone ); }
            $address = trim( sanitize_text_field( $data['billing_address_1'] ?? '' ) );
            $postcode = wc_normalize_postcode( $data['billing_postcode'] ?? '' );
            $country = sanitize_text_field( $data['billing_country'] ?? '' );
            if ( $address && $postcode && $country ) {
                $queries[] = array( 'billing_address_1' => $address,
                    'billing_address_2' => sanitize_text_field( $data['billing_address_2'] ?? '' ),
                    'billing_postcode' => $postcode, 'billing_country' => $country );
            }
        }
        foreach ( $queries as $query ) {
            $args = array_merge( $base, $query );
            $key = md5( wp_json_encode( $args ) );
            if ( ! array_key_exists( $key, self::$cache ) ) { self::$cache[ $key ] = ! empty( wc_get_orders( $args ) ); }
            if ( self::$cache[ $key ] ) { return false; }
        }
        return true;
    }

    public static function is_current_customer_new( $mode = '' ) {
        $data = self::current_data();
        // Eligibility remains provisional until email is supplied; final validation is mandatory.
        return empty( $data['billing_email'] ) || self::check( $data, $mode );
    }

    public static function is_new( $email, $phone = '', $postcode = '', $mode = '' ) {
        return self::check( array( 'billing_email' => $email, 'billing_phone' => $phone ), $mode );
    }
}
