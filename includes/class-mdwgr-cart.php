<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** One reconciliation pass. Cart mutations must not recursively calculate totals. */
class MDW_Coupons_Gifts_Cart {
    public static $syncing = false;
    public static $missing = array();
    public function __construct() {
        if ( did_action( 'woocommerce_blocks_loaded' ) ) { $this->register_block_data(); }
        else { add_action( 'woocommerce_blocks_loaded', array( $this, 'register_block_data' ) ); }
        add_filter( 'woocommerce_store_api_product_quantity_editable', array( $this, 'block_editable' ), 10, 3 );
        add_filter( 'woocommerce_store_api_product_quantity_minimum', array( $this, 'block_quantity' ), 10, 3 );
        add_filter( 'woocommerce_store_api_product_quantity_maximum', array( $this, 'block_quantity' ), 10, 3 );
        add_action( 'woocommerce_before_calculate_totals', array( $this, 'sync' ), 90 );
        add_action( 'woocommerce_remove_cart_item', array( $this, 'remember_removal' ), 5, 2 );
        add_filter( 'woocommerce_cart_item_price', array( $this, 'price_label' ), 10, 2 );
        add_filter( 'woocommerce_cart_item_quantity', array( $this, 'quantity_label' ), 10, 3 );
        add_filter( 'woocommerce_update_cart_validation', array( $this, 'validate_quantity' ), 10, 4 );
        add_filter( 'woocommerce_cart_item_remove_link', array( $this, 'remove_link' ), 10, 2 );
        add_filter( 'woocommerce_cart_shipping_packages', array( $this, 'shipping_packages' ), 20 );
        add_action( 'woocommerce_checkout_create_order_line_item', array( $this, 'order_meta' ), 10, 4 );
        add_action( 'woocommerce_checkout_update_order_review', array( $this, 'checkout_identity' ), 5 );
        add_action( 'woocommerce_after_checkout_validation', array( $this, 'classic_validate' ), 20, 2 );
        add_action( 'woocommerce_store_api_checkout_update_order_from_request', array( $this, 'block_validate' ), 20, 2 );
    }
    public function register_block_data() {
        if ( ! function_exists( 'woocommerce_store_api_register_endpoint_data' ) ) { return; }
        woocommerce_store_api_register_endpoint_data( array(
            'endpoint' => \Automattic\WooCommerce\StoreApi\Schemas\V1\CartItemSchema::IDENTIFIER,
            'namespace' => 'mdwgr',
            'data_callback' => function ( $item ) {
                $gift = self::is_gift( $item );
                $removable = empty( $item['mdwgr_rule_gift'] ) || 'yes' === MDW_Coupons_Gifts_Gift_Rules_Engine::meta( $item['mdwgr_rule_gift'], '_mdwgr_removable', 'yes' );
                return array( 'gift' => $gift, 'removable' => $removable );
            },
            'schema_callback' => function () { return array(
                'gift' => array( 'description' => 'Promotion gift', 'type' => 'boolean', 'readonly' => true ),
                'removable' => array( 'description' => 'Customer may remove this gift', 'type' => 'boolean', 'readonly' => true ),
            ); },
            'schema_type' => ARRAY_A,
        ) );
    }
    public static function is_gift( $item ) { return ! empty( $item['mdwgr_coupon_gift'] ) || ! empty( $item['mdwgr_rule_gift'] ); }
    public static function product_id( $item ) { return (int) ( ! empty( $item['variation_id'] ) ? $item['variation_id'] : $item['product_id'] ); }
    public static function paid_items( $cart ) {
        return array_filter( $cart->get_cart(), function ( $item ) { return ! self::is_gift( $item ) && $item['quantity'] > 0; } );
    }
    public static function validation_cart( $cart ) {
        $snapshot = clone $cart;
        $snapshot->set_cart_contents( self::paid_items( $cart ) );
        $net = 0; $gross = 0;
        foreach ( $snapshot->get_cart() as $item ) {
            $net += wc_get_price_excluding_tax( $item['data'], array( 'qty' => $item['quantity'] ) );
            $gross += wc_get_price_including_tax( $item['data'], array( 'qty' => $item['quantity'] ) );
        }
        $snapshot->set_subtotal( $net );
        $snapshot->set_subtotal_tax( $gross - $net );
        return $snapshot;
    }
    public static function discounted_merchandise_total( $cart ) {
        $discounts = new WC_Discounts( $cart );
        $items = array_filter( $discounts->get_items(), function ( $item ) { return ! self::is_gift( $item->object ); } );
        $discounts->set_items( $items );
        foreach ( $cart->get_coupons() as $coupon ) { $discounts->apply_coupon( $coupon, false ); }
        $amounts = $discounts->get_discounts_by_item();
        $total = 0;
        foreach ( self::paid_items( $cart ) as $key => $item ) {
            $raw = max( 0, (float) $item['data']->get_price() * $item['quantity'] - ( $amounts[ $key ] ?? 0 ) );
            $total += wc_get_price_including_tax( $item['data'], array( 'qty' => $item['quantity'], 'price' => $raw / $item['quantity'] ) );
        }
        return $total;
    }
    public static function token( $type, $id, $pid ) { return $type . ':' . $id . ':' . $pid; }
    public static function session_get( $key, $default = null ) {
        if ( ! WC()->session ) { return $default; }
        if ( 0 === strpos( $key, 'mdwgr_' ) ) {
            $old = 'cyr_' . substr( $key, 6 );
            $legacy = WC()->session->get( $old, null );
            if ( null !== $legacy ) {
                if ( null === WC()->session->get( $key, null ) ) { WC()->session->set( $key, $legacy ); }
                WC()->session->__unset( $old );
            }
        }
        return WC()->session->get( $key, $default );
    }
    public static function pending_order_id() {
        $id = (int) self::session_get( 'store_api_draft_order', 0 );
        if ( ! $id ) { $id = (int) self::session_get( 'order_awaiting_payment', 0 ); }
        $order = $id ? wc_get_order( $id ) : false;
        return $order && $order->has_status( array( 'checkout-draft', 'pending', 'failed' ) ) ? $id : 0;
    }
    public static function valid_product( $pid ) {
        $p = wc_get_product( $pid );
        return $p && $p->is_type( array( 'simple', 'variation' ) ) && $p->is_purchasable() && $p->is_in_stock() && ! $p->is_on_backorder( 1 ) ? $p : false;
    }
    public static function selected( $type, $id, $products, $choice ) {
        $products = array_values( array_unique( array_filter( array_map( 'absint', (array) $products ) ) ) );
        if ( ! $choice || count( $products ) <= 1 ) { return $products; }
        $key = 'rule' === $type ? 'mdwgr_rule_choice_' : 'mdwgr_gift_choice_';
        $chosen = (int) self::session_get( $key . $id, 0 );
        return in_array( $chosen, $products, true ) ? array( $chosen ) : array();
    }
    public static function wanted( $cart ) {
        $wanted = array();
        if ( ! self::paid_items( $cart ) ) { return $wanted; }
        foreach ( $cart->get_coupons() as $code => $coupon ) {
            if ( ! MDW_Coupons_Gifts_Coupon_Logic::is_gift( $coupon ) ) { continue; }
            // Native validation covers expiry, usage and restrictions before a gift is granted.
            $check = new WC_Discounts( self::validation_cart( $cart ) );
            if ( is_wp_error( $check->is_coupon_valid( $coupon ) ) ) { continue; }
            foreach ( self::selected( 'coupon', $code, $coupon->get_meta( '_mdwgr_gift_products' ), 'choice' === $coupon->get_meta( '_mdwgr_gift_mode' ) ) as $pid ) {
                $wanted[ self::token( 'coupon', $code, $pid ) ] = array( 'type' => 'coupon', 'id' => $code, 'pid' => $pid,
                    'qty' => max( 1, (int) $coupon->get_meta( '_mdwgr_gift_qty' ) ), 'no_shipping' => 'yes' === $coupon->get_meta( '_mdwgr_gift_no_shipping' ) );
            }
        }
        $claimed = array();
        foreach ( MDW_Coupons_Gifts_Gift_Rules_Engine::active_rules() as $rule ) {
            $status = MDW_Coupons_Gifts_Gift_Rules_Engine::get_rule_status( $rule->ID, $cart );
            $decline_key = 'mdwgr_declined_' . $rule->ID;
            if ( ! $status['eligible'] ) {
                if ( WC()->session ) { WC()->session->__unset( $decline_key ); WC()->session->__unset( 'cyr_declined_' . $rule->ID ); }
                continue;
            }
            if ( self::session_get( $decline_key ) ) { continue; }
            $meta = function ( $key, $default = '' ) use ( $rule ) { return MDW_Coupons_Gifts_Gift_Rules_Engine::meta( $rule->ID, $key, $default ); };
            foreach ( self::selected( 'rule', $rule->ID, $meta( '_mdwgr_gift_products', array() ), 'choice' === $meta( '_mdwgr_gift_mode' ) ) as $pid ) {
                if ( isset( $claimed[ $pid ] ) ) { continue; }
                $claimed[ $pid ] = true;
                $wanted[ self::token( 'rule', $rule->ID, $pid ) ] = array( 'type' => 'rule', 'id' => $rule->ID, 'pid' => $pid,
                    'qty' => MDW_Coupons_Gifts_Gift_Rules_Engine::gift_quantity( $rule->ID, $status ), 'no_shipping' => 'yes' === $meta( '_mdwgr_no_shipping' ) );
            }
        }
        return $wanted;
    }
    public function sync( $cart ) {
        if ( self::$syncing || ( is_admin() && ! wp_doing_ajax() ) ) { return; }
        self::$syncing = true;
        self::$missing = array();
        $hooks = array( 'woocommerce_add_to_cart', 'woocommerce_cart_item_removed', 'woocommerce_cart_item_restored' );
        $removed_hooks = array();
        foreach ( $hooks as $hook ) {
            $priority = has_action( $hook, array( $cart, 'calculate_totals' ) );
            if ( false !== $priority ) {
                remove_action( $hook, array( $cart, 'calculate_totals' ), $priority );
                $removed_hooks[ $hook ] = $priority;
            }
        }
        try {
            $wanted = self::wanted( $cart );
            $used = array();
            foreach ( self::paid_items( $cart ) as $item ) {
                $stock_id = $item['data']->get_stock_managed_by_id();
                $used[ $stock_id ] = ( $used[ $stock_id ] ?? 0 ) + $item['quantity'];
            }
            foreach ( $wanted as $token => $gift ) {
                $p = self::valid_product( $gift['pid'] );
                $stock_id = $p ? $p->get_stock_managed_by_id() : 0;
                $required = ( $used[ $stock_id ] ?? 0 ) + $gift['qty'];
                if ( ! $p || ( $p->is_sold_individually() && $required > 1 ) || ( $p->managing_stock() && $p->get_stock_quantity() < $required + wc_get_held_stock_quantity( $p, self::pending_order_id() ) ) ) {
                    self::$missing[ $token ] = $gift;
                    unset( $wanted[ $token ] );
                } else { $used[ $stock_id ] = $required; }
            }
            foreach ( $cart->get_cart() as $key => $item ) {
                if ( ! self::is_gift( $item ) ) { continue; }
                $type = ! empty( $item['mdwgr_coupon_gift'] ) ? 'coupon' : 'rule';
                $id = $item[ 'mdwgr_' . $type . '_gift' ];
                $token = self::token( $type, $id, self::product_id( $item ) );
                if ( ! isset( $wanted[ $token ] ) ) {
                    $cart->remove_cart_item( $key );
                    $this->notice( 'removed', $item );
                    continue;
                }
                $gift = $wanted[ $token ];
                $cart->set_quantity( $key, $gift['qty'], false );
                $cart->cart_contents[ $key ]['mdwgr_no_shipping'] = $gift['no_shipping'];
                $this->zero( $cart, $key );
                unset( $wanted[ $token ] );
            }
            foreach ( $wanted as $token => $gift ) {
                $p = self::valid_product( $gift['pid'] );
                $variation_id = $p->is_type( 'variation' ) ? $p->get_id() : 0;
                $product_id = $variation_id ? $p->get_parent_id() : $p->get_id();
                $data = array( 'mdwgr_' . $gift['type'] . '_gift' => $gift['id'], 'mdwgr_no_shipping' => $gift['no_shipping'],
                    'mdwgr_gift_value' => (float) $p->get_regular_price(), 'mdwgr_promo_name' => 'rule' === $gift['type'] ? get_the_title( $gift['id'] ) : $gift['id'] );
                $key = $cart->add_to_cart( $product_id, $gift['qty'], $variation_id, $variation_id ? $p->get_variation_attributes() : array(), $data );
                if ( $key ) { $this->zero( $cart, $key ); $this->notice( 'added', $cart->cart_contents[ $key ] ); }
                else { self::$missing[ $token ] = $gift; }
            }
        } finally {
            foreach ( $removed_hooks as $hook => $priority ) { add_action( $hook, array( $cart, 'calculate_totals' ), $priority, 0 ); }
            self::$syncing = false;
        }
    }
    private function zero( $cart, $key ) {
        $item = &$cart->cart_contents[ $key ];
        if ( ! isset( $item['mdwgr_gift_value'] ) ) { $item['mdwgr_gift_value'] = (float) $item['data']->get_regular_price(); }
        $item['data'] = clone $item['data'];
        $item['data']->set_price( 0 );
    }
    /** Rendered from current cart state, including AJAX cart refreshes. */
    /** Accept both marker languages without changing stored templates or recursively replacing product names. */
    public static function render_template( $template, array $values ) {
        $aliases = array( 'regalo' => 'gift', 'restante' => 'remaining', 'minimo' => 'minimum', 'categoria' => 'category', 'cantidad' => 'quantity' );
        $replacements = array();
        foreach ( $values as $key => $value ) {
            if ( ! isset( $aliases[ $key ] ) ) { continue; }
            $replacements[ '{' . $key . '}' ] = (string) $value;
            $replacements[ '{' . $aliases[ $key ] . '}' ] = (string) $value;
        }
        return strtr( (string) $template, $replacements );
    }
    public static function gift_added_message( $item ) {
        $settings = get_option( 'mdwgr_settings', array() );
        $template = $settings['gift_notice_added'] ?? __( 'Congratulations! We have added {gift} as a gift.', 'marketingdeweb-gift-rules-for-woocommerce' );
        if ( ! empty( $item['mdwgr_rule_gift'] ) ) {
            $template = get_post_meta( $item['mdwgr_rule_gift'], '_mdwgr_success_text', true ) ?: $template;
        }
        if ( ! empty( $item['mdwgr_coupon_gift'] ) ) { $template = $settings['coupon_notice_applied'] ?? $template; }
        return self::render_template( $template, array( 'regalo' => $item['data']->get_name(), 'cantidad' => (int) $item['quantity'] ) );
    }
    private function notice( $event, $item ) {
        // Added gifts are shown by the refreshed promotion panel, not the notice queue.
        if ( 'added' === $event ) { return; }
        if ( ! WC()->session || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) { return; }
        $settings = get_option( 'mdwgr_settings', array() );
        $default = 'added' === $event ? __( 'Congratulations! We have added {gift} as a gift.', 'marketingdeweb-gift-rules-for-woocommerce' ) : __( 'We have removed {gift} because it is no longer available for this cart.', 'marketingdeweb-gift-rules-for-woocommerce' );
        $template = $settings[ 'gift_notice_' . $event ] ?? $default;
        if ( 'added' === $event && ! empty( $item['mdwgr_rule_gift'] ) ) { $template = get_post_meta( $item['mdwgr_rule_gift'], '_mdwgr_success_text', true ) ?: $template; }
        if ( 'added' === $event && ! empty( $item['mdwgr_coupon_gift'] ) ) { $template = $settings['coupon_notice_applied'] ?? $template; }
        $message = self::render_template( $template, array( 'regalo' => $item['data']->get_name(), 'cantidad' => (int) $item['quantity'] ) );
        if ( $message && ! wc_has_notice( $message, 'notice' ) ) { wc_add_notice( $message, 'notice' ); }
    }
    public function remember_removal( $key, $cart ) {
        if ( self::$syncing || ! WC()->session ) { return; }
        $item = $cart->get_cart_item( $key );
        if ( ! empty( $item['mdwgr_rule_gift'] ) && 'yes' === MDW_Coupons_Gifts_Gift_Rules_Engine::meta( $item['mdwgr_rule_gift'], '_mdwgr_removable', 'yes' ) ) {
            WC()->session->set( 'mdwgr_declined_' . $item['mdwgr_rule_gift'], true );
        }
    }
    public function block_editable( $value, $product, $item ) { return $item && self::is_gift( $item ) ? false : $value; }
    public function block_quantity( $value, $product, $item ) {
        if ( ! $item || ! self::is_gift( $item ) ) { return $value; }
        return max( 1, (int) $item['quantity'] );
    }
    public function price_label( $html, $item ) { return self::is_gift( $item ) ? esc_html__( 'Gift', 'marketingdeweb-gift-rules-for-woocommerce' ) : $html; }
    public function quantity_label( $html, $key, $item ) { return self::is_gift( $item ) ? esc_html( $item['quantity'] ) : $html; }
    public function validate_quantity( $valid, $key, $item, $qty ) {
        if ( self::is_gift( $item ) && $qty > 0 && (float) $qty !== (float) $item['quantity'] ) {
            wc_add_notice( __( 'The gift quantity is determined by the promotion.', 'marketingdeweb-gift-rules-for-woocommerce' ), 'error' );
            return false;
        }
        return $valid;
    }
    public function remove_link( $html, $key ) {
        $item = WC()->cart->get_cart_item( $key );
        return ! empty( $item['mdwgr_rule_gift'] ) && 'yes' !== MDW_Coupons_Gifts_Gift_Rules_Engine::meta( $item['mdwgr_rule_gift'], '_mdwgr_removable', 'yes' ) ? '' : $html;
    }
    public function shipping_packages( $packages ) {
        foreach ( $packages as &$package ) {
            $package['contents'] = array_filter( $package['contents'], function ( $item ) { return ! self::is_gift( $item ) || empty( $item['mdwgr_no_shipping'] ); } );
            $package['contents_cost'] = array_sum( wp_list_pluck( $package['contents'], 'line_total' ) );
        }
        return array_values( array_filter( $packages, function ( $package ) { return ! empty( $package['contents'] ); } ) );
    }
    public function order_meta( $line, $key, $values, $order ) {
        if ( ! self::is_gift( $values ) ) { return; }
        foreach ( array( 'mdwgr_coupon_gift', 'mdwgr_rule_gift', 'mdwgr_gift_value', 'mdwgr_promo_name' ) as $meta ) {
            if ( isset( $values[ $meta ] ) ) { $line->add_meta_data( '_' . $meta, $values[ $meta ], true ); }
        }
        $line->add_meta_data( __( 'Gift', 'marketingdeweb-gift-rules-for-woocommerce' ), __( 'Yes', 'marketingdeweb-gift-rules-for-woocommerce' ), true );
    }
    public static function validate_checkout( $data, $exclude_order = 0 ) {
        $errors = array();
        if ( ! WC()->cart ) { return $errors; }
        MDW_Coupons_Gifts_New_Customer::$checkout_data = $data;
        foreach ( WC()->cart->get_coupons() as $coupon ) {
            if ( MDW_Coupons_Gifts_Coupon_Logic::is_gift( $coupon ) && 'choice' === $coupon->get_meta( '_mdwgr_gift_mode' ) && ! self::selected( 'coupon', $coupon->get_code(), $coupon->get_meta( '_mdwgr_gift_products' ), true ) ) {
                $errors[] = __( 'Choose your coupon gift before placing your order.', 'marketingdeweb-gift-rules-for-woocommerce' );
            }
            $mode = $coupon->get_meta( '_mdwgr_new_customer_check' ) ?: MDW_Coupons_Gifts_New_Customer::mode();
            if ( 'yes' === $coupon->get_meta( '_mdwgr_new_customers_only' ) && ! MDW_Coupons_Gifts_New_Customer::check( $data, $mode, $exclude_order ) ) {
                $errors[] = MDW_Coupons_Gifts_Coupon_Logic::customer_error() . ' (' . $coupon->get_code() . ')' ;
            }
        }
        $wanted = self::wanted( WC()->cart );
        foreach ( WC()->cart->get_cart() as $item ) {
            if ( self::is_gift( $item ) ) {
                $type = ! empty( $item['mdwgr_coupon_gift'] ) ? 'coupon' : 'rule';
                $token = self::token( $type, $item[ 'mdwgr_' . $type . '_gift' ], self::product_id( $item ) );
                if ( ! isset( $wanted[ $token ] ) || (int) $item['quantity'] !== (int) $wanted[ $token ]['qty'] ) {
                    $errors[] = __( 'The conditions for a gift have changed. Update your cart before continuing.', 'marketingdeweb-gift-rules-for-woocommerce' );
                }
            }
            $id = $item['mdwgr_rule_gift'] ?? 0;
            if ( $id && 'yes' === get_post_meta( $id, '_mdwgr_new_customers_only', true ) && ! MDW_Coupons_Gifts_New_Customer::check( $data, '', $exclude_order ) ) {
                $errors[] = __( 'This gift is only available for a first purchase. Update your cart to continue.', 'marketingdeweb-gift-rules-for-woocommerce' );
            }
        }
        if ( array_filter( self::$missing, function ( $gift ) { return 'coupon' === $gift['type']; } ) ) { $errors[] = __( 'A selected gift no longer has enough stock. Review the promotion or remove the coupon before continuing.', 'marketingdeweb-gift-rules-for-woocommerce' ); }
        return array_unique( $errors );
    }
    public function checkout_identity( $posted ) {
        parse_str( $posted, $data );
        $identity = array();
        foreach ( array( 'email', 'phone', 'address_1', 'address_2', 'postcode', 'country' ) as $field ) {
            $key = 'billing_' . $field;
            $identity[ $key ] = isset( $data[ $key ] ) && is_scalar( $data[ $key ] ) ? wc_clean( $data[ $key ] ) : '';
        }
        MDW_Coupons_Gifts_New_Customer::$checkout_data = $identity;
        if ( WC()->customer ) {
            WC()->customer->set_billing_email( sanitize_email( $identity['billing_email'] ) );
            WC()->customer->save();
        }
    }
    public function classic_validate( $data, $errors ) {
        foreach ( self::validate_checkout( $data ) as $error ) { $errors->add( 'mdwgr_promotion', $error ); }
    }
    public function block_validate( $order, $request ) {
        $data = array();
        foreach ( $order->get_address( 'billing' ) as $key => $value ) { $data[ 'billing_' . $key ] = $value; }
        $errors = self::validate_checkout( $data, $order->get_id() );
        if ( $errors ) { throw new \Automattic\WooCommerce\StoreApi\Exceptions\RouteException( 'mdwgr_promotion', esc_html( implode( ' ', $errors ) ), 400 ); }
    }
}
