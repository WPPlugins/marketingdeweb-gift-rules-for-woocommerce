<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Crea y actualiza la tabla de registro (Master Log) en la base de datos.
 */
class MDW_Coupons_Gifts_Install {

	const DB_VERSION = '1.1';

	public static function activate() {
        require_once MDW_COUPONS_GIFTS_PLUGIN_DIR . 'includes/class-mdwgr-migration.php';
        if ( ! MDWGR_Migration::run() ) { wp_die( esc_html__( 'Gift data migration failed. Restore your backup or contact your administrator.', 'marketingdeweb-gift-rules-for-woocommerce' ) ); }

		if ( ! get_option( 'mdwgr_settings' ) ) {
			update_option( 'mdwgr_settings', self::default_settings() );
		}
	}

	public static function default_settings() {
		return array(
			'new_customer_check_mode'   => 'email', // 'email' o 'full'
			'paid_order_statuses'       => array( 'processing', 'completed' ),
			'progress_bar_cart'         => 'yes',
			'progress_bar_checkout'     => 'yes',
			'gift_notice_added'         => __( 'Congratulations! We have added {gift} as a gift to your order.', 'marketingdeweb-gift-rules-for-woocommerce' ),
			'gift_notice_removed'       => __( 'We have removed {gift} because your cart no longer meets the conditions.', 'marketingdeweb-gift-rules-for-woocommerce' ),
			'coupon_notice_applied'     => __( 'Coupon applied! We have added {gift} to your cart.', 'marketingdeweb-gift-rules-for-woocommerce' ),
			'coupon_new_customer_error' => __( 'This coupon is only available to first-time customers.', 'marketingdeweb-gift-rules-for-woocommerce' ),
		);
	}

	public static function create_log_table() {
		global $wpdb;

		$table_name      = $wpdb->prefix . 'mdwgr_log';
		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table_name} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			line_key VARCHAR(191) NULL,
			currency VARCHAR(10) NOT NULL DEFAULT '',
			order_id BIGINT UNSIGNED NOT NULL,
			promo_type VARCHAR(20) NOT NULL,
			promo_id BIGINT UNSIGNED NULL,
			promo_code VARCHAR(191) NULL,
			promo_name VARCHAR(191) NULL,
			benefit_type VARCHAR(20) NOT NULL,
			benefit_value DECIMAL(12,2) NOT NULL DEFAULT 0,
			gift_product_id BIGINT UNSIGNED NULL,
			gift_qty INT UNSIGNED NULL,
			is_new_customer TINYINT(1) NOT NULL DEFAULT 0,
			customer_id BIGINT UNSIGNED NULL,
			customer_email VARCHAR(191) NULL,
			order_status VARCHAR(40) NULL,
			order_total DECIMAL(12,2) NULL,
			date_created DATETIME NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY order_line (order_id,line_key),
			KEY order_id (order_id),
			KEY promo_type (promo_type),
			KEY promo_id (promo_id),
			KEY promo_code (promo_code),
			KEY date_created (date_created)
		) {$charset_collate};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );
        $claims = $wpdb->prefix . 'mdwgr_claims';
        dbDelta( "CREATE TABLE {$claims} (
            rule_id BIGINT UNSIGNED NOT NULL,
            order_id BIGINT UNSIGNED NOT NULL,
            created_at DATETIME NOT NULL,
            PRIMARY KEY  (rule_id,order_id),
            KEY order_id (order_id)
        ) {$charset_collate};" );
        // Existing logs supply conservative quota history when upgrading from 1.0.
        $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO %i (rule_id,order_id,created_at)
            SELECT promo_id,order_id,MIN(date_created) FROM %i
            WHERE promo_type='rule' AND promo_id IS NOT NULL
            AND order_status NOT IN ('cancelled','failed','refunded','trash') GROUP BY promo_id,order_id", $claims, $table_name ) );

	}

	/**
	 * Comprueba en cada carga si hace falta actualizar el esquema de la BD,
	 * por si el plugin se actualiza sin pasar por la activación (auto-updates).
	 */
	public static function maybe_upgrade() {
		if ( get_option( 'mdwgr_db_version' ) !== self::DB_VERSION ) {
			self::create_log_table();
			update_option( 'mdwgr_db_version', self::DB_VERSION );
		}
	}
}

