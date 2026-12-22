<?php
/**
 * Plugin Name: Marketing deweb Gift Rules for WooCommerce
 * Description: Automatic gift rules and gift coupons for WooCommerce, with new-customer restrictions, progress messages and promotion logs.
 * Version: 1.5.1
 * Author: marketing deweb
 * Author URI: https://marketingdeweb.es
 * Text Domain: marketingdeweb-gift-rules-for-woocommerce
 * Requires Plugins: woocommerce
 * WC requires at least: 9.4
 * Requires at least: 6.6
 * Requires PHP: 7.4
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}



/** Show actionable notices only on plugin management screens, to authorized users. */
function mdwgr_admin_notice( $message ) {
    $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
    if ( ! current_user_can( 'activate_plugins' ) || ! $screen || ( 'plugins' !== $screen->id && false === strpos( $screen->id, 'mdwgr-gifts' ) ) ) { return; }
    echo '<div class="notice notice-warning"><p>' . esc_html( $message ) . '</p></div>';
}

// A legacy package must never run concurrently with this package or its migration.
$mdwgr_active = array_merge( (array) get_option( 'active_plugins', array() ), array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) ) );
$mdwgr_previous = array( 'cupones-y-regalos-woocommerce/cupones-y-regalos-woocommerce.php', 'mdw-coupons-gifts/mdw-coupons-gifts.php' );
$mdwgr_previous = array_diff( $mdwgr_previous, array( plugin_basename( __FILE__ ) ) );
if ( array_intersect( $mdwgr_previous, $mdwgr_active ) || defined( 'CYR_VERSION' ) || defined( 'MDW_COUPONS_GIFTS_VERSION' ) ) {
    add_action( 'admin_notices', function () {
        mdwgr_admin_notice( __( 'Marketing deweb Gift Rules for WooCommerce is paused while a previous gifts plugin is active. Deactivate the previous package before using this version. Back up your database before migration.', 'marketingdeweb-gift-rules-for-woocommerce' ) );
    } );
    return;
}
unset( $mdwgr_active, $mdwgr_previous );

define( 'MDW_COUPONS_GIFTS_VERSION', '1.5.1' );
define( 'MDW_COUPONS_GIFTS_PLUGIN_FILE', __FILE__ );
define( 'MDW_COUPONS_GIFTS_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'MDW_COUPONS_GIFTS_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'MDW_COUPONS_GIFTS_TEXT_DOMAIN', 'marketingdeweb-gift-rules-for-woocommerce' );

/**
 * Comprueba que WooCommerce está activo antes de arrancar nada.
 */
function mdw_coupons_gifts_woocommerce_missing_notice() {
    mdwgr_admin_notice( __( 'Marketing deweb Gift Rules for WooCommerce requires WooCommerce to be installed and active.', 'marketingdeweb-gift-rules-for-woocommerce' ) );
}

function mdw_coupons_gifts_init_plugin() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		add_action( 'admin_notices', 'mdw_coupons_gifts_woocommerce_missing_notice' );
		return;
	}

    if ( defined( 'WC_VERSION' ) && version_compare( WC_VERSION, '9.4', '<' ) ) {
        add_action( 'admin_notices', function () { mdwgr_admin_notice( __( 'Marketing deweb Gift Rules for WooCommerce requires WooCommerce 9.4 or later.', 'marketingdeweb-gift-rules-for-woocommerce' ) ); } );
        return;
    }
	require_once MDW_COUPONS_GIFTS_PLUGIN_DIR . 'includes/class-mdwgr-install.php';
    require_once MDW_COUPONS_GIFTS_PLUGIN_DIR . 'includes/class-mdwgr-migration.php';
    if ( ! MDWGR_Migration::run() ) {
        add_action( 'admin_notices', function () { mdwgr_admin_notice( __( 'Gift rules are paused because the legacy data migration could not finish. Check the database backup and contact the site administrator before retrying.', 'marketingdeweb-gift-rules-for-woocommerce' ) ); } );
        return;
    }
    new MDWGR_Migration();

	require_once MDW_COUPONS_GIFTS_PLUGIN_DIR . 'includes/class-mdwgr-logger.php';
	require_once MDW_COUPONS_GIFTS_PLUGIN_DIR . 'includes/class-mdwgr-new-customer.php';
	require_once MDW_COUPONS_GIFTS_PLUGIN_DIR . 'includes/class-mdwgr-quota.php';
	require_once MDW_COUPONS_GIFTS_PLUGIN_DIR . 'includes/class-mdwgr-cart.php';
	require_once MDW_COUPONS_GIFTS_PLUGIN_DIR . 'includes/class-mdwgr-coupon-fields.php';
	require_once MDW_COUPONS_GIFTS_PLUGIN_DIR . 'includes/class-mdwgr-coupon-logic.php';
	require_once MDW_COUPONS_GIFTS_PLUGIN_DIR . 'includes/class-mdwgr-gift-rules-cpt.php';
	require_once MDW_COUPONS_GIFTS_PLUGIN_DIR . 'includes/class-mdwgr-gift-rules-engine.php';
	require_once MDW_COUPONS_GIFTS_PLUGIN_DIR . 'includes/class-mdwgr-notices.php';
	require_once MDW_COUPONS_GIFTS_PLUGIN_DIR . 'includes/class-mdwgr-order-logging.php';

	if ( is_admin() ) {
		require_once MDW_COUPONS_GIFTS_PLUGIN_DIR . 'admin/class-mdwgr-admin-menu.php';
		require_once MDW_COUPONS_GIFTS_PLUGIN_DIR . 'admin/class-mdwgr-admin-assets.php';
		new MDW_Coupons_Gifts_Admin_Menu();
		new MDW_Coupons_Gifts_Admin_Assets();
	}

	new MDW_Coupons_Gifts_Cart();
	new MDW_Coupons_Gifts_Quota();
	new MDW_Coupons_Gifts_Coupon_Fields();
	new MDW_Coupons_Gifts_Coupon_Logic();
	new MDW_Coupons_Gifts_Gift_Rules_CPT();
	new MDW_Coupons_Gifts_Gift_Rules_Engine();
	new MDW_Coupons_Gifts_Notices();
	new MDW_Coupons_Gifts_Order_Logging();
	require_once MDW_COUPONS_GIFTS_PLUGIN_DIR . 'includes/class-mdwgr-privacy.php';
	new MDW_Coupons_Gifts_Privacy();
}
add_action( 'plugins_loaded', 'mdw_coupons_gifts_init_plugin', 20 );

/**
 * Compatibilidad declarada con el almacenamiento de pedidos de alto rendimiento (HPOS).
 */
add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
		}
	}
);

require_once MDW_COUPONS_GIFTS_PLUGIN_DIR . 'includes/class-mdwgr-install.php';
register_activation_hook( __FILE__, array( 'MDW_Coupons_Gifts_Install', 'activate' ) );
