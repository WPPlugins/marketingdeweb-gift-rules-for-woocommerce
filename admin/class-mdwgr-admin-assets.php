<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MDW_Coupons_Gifts_Admin_Assets {

	public function __construct() {
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
        add_action( 'wp_ajax_mdwgr_search_products', array( $this, 'search_products' ) );
	}

    /** Search names and SKUs only; descriptions must not crowd out relevant gifts. */
    public function search_products() {
        check_ajax_referer( 'search-products', 'security' );
        if ( ! current_user_can( 'manage_woocommerce' ) || ! current_user_can( 'edit_products' ) ) {
            wp_send_json_error( array( 'message' => __( 'You do not have permission to search for products.', 'marketingdeweb-gift-rules-for-woocommerce' ) ), 403 );
        }
        $term = isset( $_GET['term'] ) && is_string( $_GET['term'] ) ? sanitize_text_field( wp_unslash( $_GET['term'] ) ) : '';
        if ( strlen( $term ) < 2 ) { wp_send_json( array() ); }
        $base = array(
            'post_type' => array( 'product', 'product_variation' ),
            'post_status' => 'publish', 'posts_per_page' => 50,
            'fields' => 'ids', 'no_found_rows' => true,
            'orderby' => 'title', 'order' => 'ASC',
        );
        $names = new WP_Query( array_merge( $base, array( 's' => $term, 'search_columns' => array( 'post_title' ) ) ) );
        $skus = new WP_Query( array_merge( $base, array( 'meta_query' => array( array(
            'key' => '_sku', 'value' => $term, 'compare' => 'LIKE',
        ) ) ) ) );
        $ids = array_unique( array_merge( $names->posts, $skus->posts ) );
        $results = array();
        foreach ( $ids as $id ) {
            $product = wc_get_product( $id );
            if ( ! $product || ! $product->is_type( array( 'simple', 'variation' ) ) ) { continue; }
            $results[ $id ] = rawurldecode( wp_strip_all_tags( $product->get_formatted_name() ) );
            if ( count( $results ) >= 50 ) { break; }
        }
        wp_send_json( $results );
    }

	public function enqueue( $hook ) {
		$screen = get_current_screen();
        $own_screen = false !== strpos( $hook, 'mdwgr-gifts' );
        $coupon_screen = $screen && 'shop_coupon' === $screen->post_type && in_array( $hook, array( 'post.php', 'post-new.php' ), true );
        if ( ! $own_screen && ! $coupon_screen ) {
			return;
		}

		wp_enqueue_style( 'mdwgr-admin', MDW_COUPONS_GIFTS_PLUGIN_URL . 'admin/css/admin.css', array(), MDW_COUPONS_GIFTS_VERSION );

        wp_enqueue_script( 'mdwgr-admin', MDW_COUPONS_GIFTS_PLUGIN_URL . 'admin/js/admin.js', array( 'jquery', 'wc-enhanced-select' ), MDW_COUPONS_GIFTS_VERSION, true );
		// La búsqueda de productos en los metaboxes necesita el script select2 de WooCommerce.
		if ( function_exists( 'wc_enqueue_js' ) ) {
			wp_enqueue_script( 'wc-enhanced-select' );
			wp_enqueue_style( 'woocommerce_admin_styles' );
		}
	}
}
