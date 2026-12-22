<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Shared forms for classic templates and blocks, refreshed after Store API cart changes. */
class MDW_Coupons_Gifts_Notices {
    public function __construct() {
        add_action( 'woocommerce_before_cart', array( $this, 'render' ) );
        add_action( 'woocommerce_before_checkout_form', array( $this, 'render' ), 5 );
        add_shortcode( 'mdwgr_barra_regalo', array( $this, 'shortcode' ) );
        // Deprecated, read-only compatibility alias for previously saved page content.
        add_shortcode( 'cyr_barra_regalo', array( $this, 'shortcode' ) );
        add_filter( 'render_block', array( $this, 'block_panel' ), 10, 2 );
        add_action( 'wp_enqueue_scripts', array( $this, 'assets' ) );
        add_action( 'wp_loaded', array( $this, 'submit' ), 30 );
        add_action( 'wc_ajax_mdwgr_panel', array( $this, 'ajax_panel' ) );
    }
    public function assets() {
        if ( ! is_cart() && ! is_checkout() && ! ( is_singular() && ( has_shortcode( get_post()->post_content, 'mdwgr_barra_regalo' ) || has_shortcode( get_post()->post_content, 'cyr_barra_regalo' ) ) ) ) { return; }
        wp_enqueue_style( 'mdwgr-public', MDW_COUPONS_GIFTS_PLUGIN_URL . 'public/css/public.css', array(), MDW_COUPONS_GIFTS_VERSION );
        $deps = array( 'wp-data', 'jquery' );
        if ( wp_script_is( 'wc-blocks-checkout', 'registered' ) ) { $deps[] = 'wc-blocks-checkout'; }
        wp_enqueue_script( 'mdwgr-public', MDW_COUPONS_GIFTS_PLUGIN_URL . 'public/js/public.js', $deps, MDW_COUPONS_GIFTS_VERSION, true );
        wp_localize_script( 'mdwgr-public', 'mdwgrPanel', array( 'url' => WC_AJAX::get_endpoint( 'mdwgr_panel' ), 'checkout' => is_checkout() ) );
    }
    public function block_panel( $html, $block ) {
        if ( ! in_array( $block['blockName'] ?? '', array( 'woocommerce/cart', 'woocommerce/checkout' ), true ) || is_admin() ) { return $html; }
        ob_start(); $this->render(); return ob_get_clean() . $html;
    }
    public function ajax_panel() {
        if ( ! WC()->cart ) { wp_send_json_success( array( 'html' => '' ) ); }
        WC()->cart->calculate_totals();
        ob_start(); $this->render(); $html = ob_get_clean();
        wp_send_json_success( array( 'html' => $html ) );
    }
    public function shortcode( $atts ) {
        $atts = shortcode_atts( array( 'regla' => '' ), $atts, 'mdwgr_barra_regalo' );
        ob_start();
        if ( $atts['regla'] ) { $this->bar( absint( $atts['regla'] ) ); }
        else { $this->render(); }
        return ob_get_clean();
    }
    public function render() {
        if ( ! WC()->cart ) { return; }
        echo '<div class="mdwgr-promotion-panel" aria-live="polite">';
        // Cart updates can print WooCommerce notices before gift reconciliation.
        // Derive confirmation from gifts actually present, so it cannot be lost.
        foreach ( WC()->cart->get_cart() as $item ) {
            if ( ! MDW_Coupons_Gifts_Cart::is_gift( $item ) || $item['quantity'] <= 0 ) { continue; }
            $message = MDW_Coupons_Gifts_Cart::gift_added_message( $item );
            if ( '' !== $message ) {
                echo '<div class="woocommerce-info mdwgr-gift-confirmation" role="status">' . esc_html( $message ) . '</div>';
            }
        }
        $settings = get_option( 'mdwgr_settings', array() );
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only display/navigation; no persisted changes. Save handlers verify nonce and capability.
        $show_bars = is_checkout() || ! empty( $_GET['checkout'] ) ? ( $settings['progress_bar_checkout'] ?? 'yes' ) : ( $settings['progress_bar_cart'] ?? 'yes' );
        foreach ( MDW_Coupons_Gifts_Gift_Rules_Engine::active_rules() as $rule ) {
            $status = MDW_Coupons_Gifts_Gift_Rules_Engine::get_rule_status( $rule->ID, WC()->cart );
            if ( $status['eligible'] ) {
                $products = (array) get_post_meta( $rule->ID, '_mdwgr_gift_products', true );
                if ( MDW_Coupons_Gifts_Cart::session_get( 'mdwgr_declined_' . $rule->ID ) ) { $this->form( 'rule', $rule->ID, array(), true ); }
                elseif ( 'choice' === get_post_meta( $rule->ID, '_mdwgr_gift_mode', true ) && count( $products ) > 1 ) { $this->form( 'rule', $rule->ID, $products ); }
            } elseif ( $status['available'] && 'yes' === $show_bars ) { $this->bar( $rule->ID ); }
        }
        foreach ( WC()->cart->get_coupons() as $code => $coupon ) {
            if ( ! MDW_Coupons_Gifts_Coupon_Logic::is_gift( $coupon ) ) { continue; }
            $products = array_filter( (array) $coupon->get_meta( '_mdwgr_gift_products' ) );
            if ( 'choice' === $coupon->get_meta( '_mdwgr_gift_mode' ) && count( $products ) > 1 ) { $this->form( 'coupon', $code, $products ); }
        }
        foreach ( MDW_Coupons_Gifts_Cart::$missing as $gift ) {
            $product = wc_get_product( $gift['pid'] );
            echo '<p class="mdwgr-stock-notice">' . esc_html( sprintf( /* translators: %s: Gift product name. */ __( 'There is not enough stock for the gift %s.', 'marketingdeweb-gift-rules-for-woocommerce' ), $product ? $product->get_name() : '#' . $gift['pid'] ) ) . '</p>';
        }
        echo '</div>';
    }
    private function form( $type, $id, $products, $restore = false ) {
        $prefix = 'rule' === $type ? 'mdwgr_rule_choice_' : 'mdwgr_gift_choice_';
        $chosen = (int) MDW_Coupons_Gifts_Cart::session_get( $prefix . $id, 0 );
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only display/navigation; no persisted changes. Save handlers verify nonce and capability.
        $checkout = is_checkout() || ! empty( $_GET['checkout'] );
        ?>
        <form method="post" class="mdwgr-gift-chooser">
            <fieldset><legend><?php echo esc_html( $restore ? __( 'You have declined this gift', 'marketingdeweb-gift-rules-for-woocommerce' ) : __( 'Choose your gift', 'marketingdeweb-gift-rules-for-woocommerce' ) ); ?></legend>
            <?php foreach ( $products as $pid ) : $p = wc_get_product( $pid ); if ( ! $p ) { continue; } $available = MDW_Coupons_Gifts_Cart::valid_product( $pid ); ?>
                <label><input type="radio" name="mdwgr_gift_choice" value="<?php echo esc_attr( $pid ); ?>" <?php checked( $chosen, (int) $pid ); disabled( ! $available ); ?> required />
                    <?php echo esc_html( $p->get_name() . ( $available ? '' : ' — ' . __( 'Unavailable', 'marketingdeweb-gift-rules-for-woocommerce' ) ) ); ?></label>
            <?php endforeach; ?>
            <input type="hidden" name="mdwgr_choice_type" value="<?php echo esc_attr( $type ); ?>" />
            <input type="hidden" name="mdwgr_choice_id" value="<?php echo esc_attr( $id ); ?>" />
            <input type="hidden" name="mdwgr_return_checkout" value="<?php echo $checkout ? '1' : '0'; ?>" />
            <?php if ( $restore ) : ?><input type="hidden" name="mdwgr_restore_gift" value="1" /><?php endif; ?>
            <?php wp_nonce_field( 'mdwgr_gift_choice', 'mdwgr_gift_choice_nonce' ); ?>
            <button type="submit" class="button" name="mdwgr_gift_choice_submit" value="1"><?php echo esc_html( $restore ? __( 'Restore gift', 'marketingdeweb-gift-rules-for-woocommerce' ) : __( 'Confirm gift', 'marketingdeweb-gift-rules-for-woocommerce' ) ); ?></button>
            </fieldset>
        </form>
        <?php
    }
    public function submit() {
        if ( ! isset( $_POST['mdwgr_gift_choice_submit'] ) ) { return; }
        if ( ! WC()->cart || ! WC()->session || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['mdwgr_gift_choice_nonce'] ?? '' ) ), 'mdwgr_gift_choice' ) ) {
            wp_die( esc_html__( 'Your session has expired. Reload your cart.', 'marketingdeweb-gift-rules-for-woocommerce' ) );
        }
        $type = sanitize_key( $_POST['mdwgr_choice_type'] ?? '' );
        $id = sanitize_text_field( wp_unslash( $_POST['mdwgr_choice_id'] ?? '' ) );
        $pid = absint( $_POST['mdwgr_gift_choice'] ?? 0 );
        $products = array(); $allowed = false; $choice = false;
        if ( 'rule' === $type ) {
            $id = absint( $id );
            $allowed = MDW_Coupons_Gifts_Gift_Rules_CPT::POST_TYPE === get_post_type( $id ) && MDW_Coupons_Gifts_Gift_Rules_Engine::get_rule_status( $id, WC()->cart )['eligible'];
            $products = (array) get_post_meta( $id, '_mdwgr_gift_products', true );
            $choice = 'choice' === get_post_meta( $id, '_mdwgr_gift_mode', true );
        } elseif ( 'coupon' === $type && WC()->cart->has_discount( $id ) ) {
            $coupon = new WC_Coupon( $id ); $id = $coupon->get_code();
            $allowed = MDW_Coupons_Gifts_Coupon_Logic::is_gift( $coupon );
            $products = (array) $coupon->get_meta( '_mdwgr_gift_products' );
            $choice = 'choice' === $coupon->get_meta( '_mdwgr_gift_mode' );
        }
        $restore = 'rule' === $type && ! empty( $_POST['mdwgr_restore_gift'] );
        if ( ! $allowed || ( ! $restore && ( ! $choice || ! in_array( $pid, array_map( 'absint', $products ), true ) || ! MDW_Coupons_Gifts_Cart::valid_product( $pid ) ) ) ) {
            wc_add_notice( __( 'The selected gift is no longer available for this promotion.', 'marketingdeweb-gift-rules-for-woocommerce' ), 'error' );
        } else {
            if ( ! $restore ) { WC()->session->set( ( 'rule' === $type ? 'mdwgr_rule_choice_' : 'mdwgr_gift_choice_' ) . $id, $pid ); }
            if ( 'rule' === $type ) { WC()->session->__unset( 'mdwgr_declined_' . $id ); }
            WC()->cart->calculate_totals();
        }
        wp_safe_redirect( ! empty( $_POST['mdwgr_return_checkout'] ) ? wc_get_checkout_url() : wc_get_cart_url() ); exit;
    }
    private function bar( $id ) {
        if ( ! WC()->cart || MDW_Coupons_Gifts_Gift_Rules_CPT::POST_TYPE !== get_post_type( $id ) || 'yes' !== get_post_meta( $id, '_mdwgr_show_progress', true ) ) { return; }
        $status = MDW_Coupons_Gifts_Gift_Rules_Engine::get_rule_status( $id, WC()->cart );
        if ( ! $status['available'] || $status['eligible'] || $status['target'] <= 0 ) { return; }
        $money = in_array( get_post_meta( $id, '_mdwgr_condition_type', true ), array( 'cart_subtotal', 'category' ), true );
        $template = get_post_meta( $id, '_mdwgr_progress_text', true ) ?: ( $money ? __( 'Spend {remaining} more on products to receive {gift}.', 'marketingdeweb-gift-rules-for-woocommerce' ) : __( 'Add {remaining} more units to receive {gift}.', 'marketingdeweb-gift-rules-for-woocommerce' ) );
        $category_name = '';
        if ( 'category_qty' === get_post_meta( $id, '_mdwgr_condition_type', true ) ) {
            $term = get_term( (int) get_post_meta( $id, '_mdwgr_condition_category', true ), 'product_cat' );
            $category_name = $term && ! is_wp_error( $term ) ? $term->name : __( 'the promotional category', 'marketingdeweb-gift-rules-for-woocommerce' );
            if ( ! get_post_meta( $id, '_mdwgr_progress_text', true ) ) {
                $template = __( 'Add {remaining} units from {category} to receive {gift}.', 'marketingdeweb-gift-rules-for-woocommerce' );
            }
        }
        $message = MDW_Coupons_Gifts_Cart::render_template( $template, array(
            'restante' => $money ? html_entity_decode( wp_strip_all_tags( wc_price( $status['remaining'] ) ), ENT_QUOTES, 'UTF-8' ) : $status['remaining'],
            'minimo' => $money ? html_entity_decode( wp_strip_all_tags( wc_price( $status['target'] ) ), ENT_QUOTES, 'UTF-8' ) : $status['target'],
            'regalo' => MDW_Coupons_Gifts_Gift_Rules_Engine::describe_gift( $id ),
            'categoria' => $category_name,
        ) );
        $percent = min( 100, max( 0, 100 * $status['current'] / $status['target'] ) );
        echo '<div class="mdwgr-progress-bar"><p>' . esc_html( $message ) . '</p><progress max="100" value="' . esc_attr( $percent ) . '" aria-label="' . esc_attr__( 'Promotion progress', 'marketingdeweb-gift-rules-for-woocommerce' ) . '"></progress></div>';
    }
}
