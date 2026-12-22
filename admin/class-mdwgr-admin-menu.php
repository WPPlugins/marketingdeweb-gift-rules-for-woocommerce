<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MDW_Coupons_Gifts_Admin_Menu {

	const SLUG = 'mdwgr-gifts';

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_post_mdwgr_save_rule', array( $this, 'save_rule' ) );
        add_action( 'admin_post_mdwgr_rule_action', array( $this, 'rule_action' ) );
		add_action( 'admin_post_mdwgr_export_log', array( $this, 'export_log_csv' ) );
		add_action( 'admin_post_mdwgr_save_settings', array( $this, 'save_settings' ) );
	}

	public function save_rule() {
        if ( ! current_user_can( 'manage_woocommerce' ) ) { wp_die( esc_html__( 'You do not have permission.', 'marketingdeweb-gift-rules-for-woocommerce' ) ); }
        $id = absint( $_POST['rule_id'] ?? 0 );
        check_admin_referer( 'mdwgr_save_rule_' . $id, 'mdwgr_rule_nonce' );
        if ( $id && ( MDW_Coupons_Gifts_Gift_Rules_CPT::POST_TYPE !== get_post_type( $id ) || ! current_user_can( 'edit_post', $id ) ) ) {
            wp_die( esc_html__( 'Invalid rule or insufficient permissions.', 'marketingdeweb-gift-rules-for-woocommerce' ) );
        }
        if ( ! $id && ! current_user_can( 'edit_shop_coupons' ) ) { wp_die( esc_html__( 'You cannot create rules.', 'marketingdeweb-gift-rules-for-woocommerce' ) ); }
        $title = sanitize_text_field( wp_unslash( $_POST['post_title'] ?? '' ) );
        if ( ! $title ) { wp_die( esc_html__( 'Enter a name for the rule.', 'marketingdeweb-gift-rules-for-woocommerce' ) ); }
        MDW_Coupons_Gifts_Gift_Rules_CPT::validate_input();
        $post = array( 'post_title' => $title, 'post_type' => MDW_Coupons_Gifts_Gift_Rules_CPT::POST_TYPE );
        if ( $id ) { $post['ID'] = $id; }
        else { $post['post_status'] = 'draft'; }
        $id = $id ? wp_update_post( $post, true ) : wp_insert_post( $post, true );
        if ( is_wp_error( $id ) ) { wp_die( esc_html( $id->get_error_message() ) ); }
        $cpt = new MDW_Coupons_Gifts_Gift_Rules_CPT();
        $cpt->save( $id );
        wp_safe_redirect( admin_url( 'admin.php?page=' . self::SLUG . '-reglas&mdwgr_action=edit&rule_id=' . $id . '&saved=1' ) ); exit;
    }
    public function rule_action() {
        $id = absint( $_POST['rule_id'] ?? 0 );
        $operation = sanitize_key( $_POST['operation'] ?? '' );
        check_admin_referer( 'mdwgr_' . $operation . '_' . $id );
        if ( ! current_user_can( 'manage_woocommerce' ) || MDW_Coupons_Gifts_Gift_Rules_CPT::POST_TYPE !== get_post_type( $id )
            || ! current_user_can( 'delete' === $operation ? 'delete_post' : 'edit_post', $id ) ) {
            wp_die( esc_html__( 'Invalid rule or insufficient permissions.', 'marketingdeweb-gift-rules-for-woocommerce' ) );
        }
        if ( 'delete' === $operation ) { wp_trash_post( $id ); }
        elseif ( 'toggle' === $operation ) { wp_update_post( array( 'ID' => $id, 'post_status' => 'publish' === get_post_status( $id ) ? 'draft' : 'publish' ) ); }
        else { wp_die( esc_html__( 'Invalid action.', 'marketingdeweb-gift-rules-for-woocommerce' ) ); }
        wp_safe_redirect( admin_url( 'admin.php?page=' . self::SLUG . '-reglas' ) ); exit;
    }

	public function register_menu() {
		add_menu_page(
			__( 'Marketing deweb Gift Rules for WooCommerce', 'marketingdeweb-gift-rules-for-woocommerce' ),
			__( 'Marketing deweb Gift Rules for WooCommerce', 'marketingdeweb-gift-rules-for-woocommerce' ),
			'manage_woocommerce',
			self::SLUG,
			array( $this, 'render_dashboard' ),
			'dashicons-tickets-alt',
			56
		);

		add_submenu_page( self::SLUG, __( 'Dashboard', 'marketingdeweb-gift-rules-for-woocommerce' ), __( 'Dashboard', 'marketingdeweb-gift-rules-for-woocommerce' ), 'manage_woocommerce', self::SLUG, array( $this, 'render_dashboard' ) );
		add_submenu_page( self::SLUG, __( 'Gift rules', 'marketingdeweb-gift-rules-for-woocommerce' ), __( 'Gift rules', 'marketingdeweb-gift-rules-for-woocommerce' ), 'manage_woocommerce', self::SLUG . '-reglas', array( $this, 'render_rules' ) );
		add_submenu_page( self::SLUG, __( 'Log', 'marketingdeweb-gift-rules-for-woocommerce' ), __( 'Log', 'marketingdeweb-gift-rules-for-woocommerce' ), 'manage_woocommerce', self::SLUG . '-registro', array( $this, 'render_log' ) );
		add_submenu_page( self::SLUG, __( 'Settings', 'marketingdeweb-gift-rules-for-woocommerce' ), __( 'Settings', 'marketingdeweb-gift-rules-for-woocommerce' ), 'manage_woocommerce', self::SLUG . '-ajustes', array( $this, 'render_settings' ) );

		// Acceso directo a "Cupones" (pantalla nativa de WooCommerce): no duplicamos esa pantalla.
		$coupon_page = add_submenu_page( self::SLUG, __( 'Coupons', 'marketingdeweb-gift-rules-for-woocommerce' ), __( 'Coupons', 'marketingdeweb-gift-rules-for-woocommerce' ), 'manage_woocommerce', self::SLUG . '-cupones', array( $this, 'render_coupons' ) );
        if ( $coupon_page ) { add_action( 'load-' . $coupon_page, array( $this, 'open_native_coupons' ) ); }
	}

    public function open_native_coupons() {
        if ( current_user_can( 'manage_woocommerce' ) && current_user_can( 'edit_shop_coupons' ) && post_type_exists( 'shop_coupon' ) ) {
            wp_safe_redirect( admin_url( 'edit.php?post_type=shop_coupon' ) );
            exit;
        }
    }

    public function render_coupons() {
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_die( esc_html__( 'You do not have permission.', 'marketingdeweb-gift-rules-for-woocommerce' ) );
        }
        echo '<div class="wrap mdwgr-wrap"><h1>' . esc_html__( 'Coupons', 'marketingdeweb-gift-rules-for-woocommerce' ) . '</h1>';
        $this->tabs( self::SLUG . '-cupones' );
        echo '<div class="mdwgr-panel" style="padding:20px">';
        if ( 'yes' !== get_option( 'woocommerce_enable_coupons' ) ) {
            echo '<p>' . esc_html__( 'Coupon codes are disabled in WooCommerce. To manage them, turn on “Enable the use of coupon codes” in WooCommerce > Settings > General and save your changes.', 'marketingdeweb-gift-rules-for-woocommerce' ) . '</p>';
            echo '<p>' . esc_html__( 'This plugin does not enable that option automatically. Automatic gift rules are managed separately.', 'marketingdeweb-gift-rules-for-woocommerce' ) . '</p>';
            echo '<a class="button button-primary" href="' . esc_url( admin_url( 'admin.php?page=wc-settings&tab=general' ) ) . '">' . esc_html__( 'Go to WooCommerce settings', 'marketingdeweb-gift-rules-for-woocommerce' ) . '</a>';
        } elseif ( ! post_type_exists( 'shop_coupon' ) ) {
            echo '<p>' . esc_html__( 'Coupons are enabled in WooCommerce, but the coupon screen is unavailable. Check whether another plugin is disabling coupons.', 'marketingdeweb-gift-rules-for-woocommerce' ) . '</p>';
        } else {
            echo '<p>' . esc_html__( 'Your account does not have permission to manage coupons. Ask an administrator for access.', 'marketingdeweb-gift-rules-for-woocommerce' ) . '</p>';
        }
        echo '</div></div>';
    }

	protected function tabs( $current ) {
		$tabs = array(
			self::SLUG            => __( 'Dashboard', 'marketingdeweb-gift-rules-for-woocommerce' ),
			self::SLUG . '-cupones' => __( 'Coupons', 'marketingdeweb-gift-rules-for-woocommerce' ),
			self::SLUG . '-reglas' => __( 'Gift rules', 'marketingdeweb-gift-rules-for-woocommerce' ),
			self::SLUG . '-registro' => __( 'Log', 'marketingdeweb-gift-rules-for-woocommerce' ),
			self::SLUG . '-ajustes' => __( 'Settings', 'marketingdeweb-gift-rules-for-woocommerce' ),
		);
		echo '<nav class="mdwgr-tabs">';
		foreach ( $tabs as $slug => $label ) {
			$url = false !== strpos( $slug, '.php' ) ? admin_url( $slug ) : admin_url( 'admin.php?page=' . $slug );
			$active = ( $slug === $current ) ? ' class="active"' : '';
			echo '<a href="' . esc_url( $url ) . '"' . ( $slug === $current ? ' class="active"' : '' ) . '>' . esc_html( $label ) . '</a>';
		}
		echo '</nav>';
	}

	public function render_dashboard() {
		include MDW_COUPONS_GIFTS_PLUGIN_DIR . 'admin/views/dashboard.php';
	}

	public function render_rules() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only display/navigation; no persisted changes. Save handlers verify nonce and capability.
		$action = sanitize_key( wp_unslash( $_GET['mdwgr_action'] ?? 'list' ) );
		if ( 'edit' === $action || 'new' === $action ) {
			include MDW_COUPONS_GIFTS_PLUGIN_DIR . 'admin/views/rule-edit.php';
		} else {
			include MDW_COUPONS_GIFTS_PLUGIN_DIR . 'admin/views/rules-list.php';
		}
	}

	public function render_log() {
		include MDW_COUPONS_GIFTS_PLUGIN_DIR . 'admin/views/log.php';
	}

	public function render_settings() {
		include MDW_COUPONS_GIFTS_PLUGIN_DIR . 'admin/views/settings.php';
	}

    public function csv_cell( $value ) { return is_string( $value ) && preg_match( '/^[\s]*[=+@-]/u', $value ) ? "'" . $value : $value; }

	public function export_log_csv() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'marketingdeweb-gift-rules-for-woocommerce' ) );
		}
		check_admin_referer( 'mdwgr_export_log' );

		$results = MDW_Coupons_Gifts_Logger::query( array( 'per_page' => 100000, 'page' => 1 ) );

		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=registro-mdwgr-gifts.csv' );

		$out = fopen( 'php://output', 'w' );
		fputcsv( $out, array( __( 'Order', 'marketingdeweb-gift-rules-for-woocommerce' ), __( 'Date', 'marketingdeweb-gift-rules-for-woocommerce' ), __( 'Type', 'marketingdeweb-gift-rules-for-woocommerce' ), __( 'Promotion', 'marketingdeweb-gift-rules-for-woocommerce' ), __( 'Benefit', 'marketingdeweb-gift-rules-for-woocommerce' ), __( 'Value', 'marketingdeweb-gift-rules-for-woocommerce' ), __( 'Gift product', 'marketingdeweb-gift-rules-for-woocommerce' ), __( 'Quantity', 'marketingdeweb-gift-rules-for-woocommerce' ), __( 'New customer', 'marketingdeweb-gift-rules-for-woocommerce' ), __( 'Email', 'marketingdeweb-gift-rules-for-woocommerce' ), __( 'Order status', 'marketingdeweb-gift-rules-for-woocommerce' ), __( 'Order total', 'marketingdeweb-gift-rules-for-woocommerce' ), __( 'Currency', 'marketingdeweb-gift-rules-for-woocommerce' ) ) );

		foreach ( $results['rows'] as $row ) {
			fputcsv(
				$out,
				array_map( array( $this, 'csv_cell' ), array(
					$row->order_id,
					$row->date_created,
					'coupon' === $row->promo_type ? __( 'Coupon', 'marketingdeweb-gift-rules-for-woocommerce' ) : __( 'Rule', 'marketingdeweb-gift-rules-for-woocommerce' ),
					$row->promo_code ?: $row->promo_name,
					'gift' === $row->benefit_type ? __( 'Gift', 'marketingdeweb-gift-rules-for-woocommerce' ) : __( 'Discount', 'marketingdeweb-gift-rules-for-woocommerce' ),
					$row->benefit_value,
					$row->gift_product_id ? get_the_title( $row->gift_product_id ) : '',
					$row->gift_qty,
					$row->is_new_customer ? __( 'Yes', 'marketingdeweb-gift-rules-for-woocommerce' ) : __( 'No', 'marketingdeweb-gift-rules-for-woocommerce' ),
					$row->customer_email,
					$row->order_status,
					$row->order_total,
                    $row->currency ?: get_woocommerce_currency(),
				) )
			);
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Closing php://output for a streamed CSV response, not a filesystem file.
		fclose( $out );
		exit;
	}

	public function save_settings() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'marketingdeweb-gift-rules-for-woocommerce' ) );
		}
		check_admin_referer( 'mdwgr_save_settings' );

		$settings = get_option( 'mdwgr_settings', array() );

		$settings['new_customer_check_mode'] = sanitize_key( wp_unslash( $_POST['new_customer_check_mode'] ?? 'email' ) ) === 'email' ? 'email' : 'full';
		$settings['paid_order_statuses']     = isset( $_POST['paid_order_statuses'] ) ? array_values( array_intersect( array_map( 'sanitize_key', (array) $_POST['paid_order_statuses'] ), array_map( function ( $key ) { return preg_replace( '/^wc-/', '', $key ); }, array_keys( wc_get_order_statuses() ) ) ) ) : array( 'processing', 'completed' );
		$settings['gift_notice_added']       = sanitize_text_field( wp_unslash( $_POST['gift_notice_added'] ?? '' ) );
		$settings['gift_notice_removed']     = sanitize_text_field( wp_unslash( $_POST['gift_notice_removed'] ?? '' ) );
		$settings['coupon_notice_applied']   = sanitize_text_field( wp_unslash( $_POST['coupon_notice_applied'] ?? '' ) );
		$settings['coupon_new_customer_error'] = sanitize_text_field( wp_unslash( $_POST['coupon_new_customer_error'] ?? '' ) );

		update_option( 'mdwgr_settings', $settings );

		wp_safe_redirect( admin_url( 'admin.php?page=' . self::SLUG . '-ajustes&updated=1' ) );
		exit;
	}
}
