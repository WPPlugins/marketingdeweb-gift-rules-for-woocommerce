<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Añade el tipo de cupón "Producto de regalo" y los campos nuevos
 * (regalo, envío, clientes nuevos, emails permitidos) a la pantalla
 * de edición de cupones de WooCommerce.
 */
class MDW_Coupons_Gifts_Coupon_Fields {

	public function __construct() {
		add_filter( 'woocommerce_coupon_discount_types', array( $this, 'add_gift_discount_type' ) );

		add_action( 'woocommerce_coupon_options', array( $this, 'render_gift_fields' ), 10, 2 );
		add_action( 'woocommerce_coupon_options', array( $this, 'render_extra_discount_fields' ), 15, 2 );
		add_action( 'woocommerce_coupon_options_usage_restriction', array( $this, 'render_new_customer_fields' ), 20, 2 );
		add_action( 'woocommerce_coupon_options_usage_restriction', array( $this, 'render_exclude_sale_items_note' ), 25, 2 );

		add_action( 'woocommerce_process_shop_coupon_meta', array( $this, 'save_fields' ) );


	}

	public function add_gift_discount_type( $types ) {
		$types['mdwgr_gift'] = __( 'Gift product (Marketing deweb Gift Rules for WooCommerce)', 'marketingdeweb-gift-rules-for-woocommerce' );
		return $types;
	}

	protected function get_products_select_html( $field_id, $selected_ids, $placeholder ) {
		ob_start();
		?>
		<select
			id="<?php echo esc_attr( $field_id ); ?>"
			name="<?php echo esc_attr( $field_id ); ?>[]"
			class="wc-product-search mdwgr-product-search"
			multiple="multiple"
			style="width:50%;"
			data-placeholder="<?php echo esc_attr( $placeholder ); ?>"
			data-action="woocommerce_json_search_products_and_variations"
		>
			<?php foreach ( $selected_ids as $product_id ) : ?>
				<?php $product = wc_get_product( $product_id ); ?>
				<?php if ( $product ) : ?>
					<option value="<?php echo esc_attr( $product_id ); ?>" selected="selected">
						<?php echo wp_kses_post( $product->get_formatted_name() ); ?>
					</option>
				<?php endif; ?>
			<?php endforeach; ?>
		</select>
		<?php
		return ob_get_clean();
	}

	public function render_gift_fields( $coupon_id, $coupon ) {
        wp_nonce_field( 'mdwgr_save_coupon_' . $coupon_id, 'mdwgr_coupon_nonce' );
		$gift_products = array_filter( (array) $coupon->get_meta( '_mdwgr_gift_products' ) );
		$gift_qty      = $coupon->get_meta( '_mdwgr_gift_qty' ) ?: 1;
		$gift_mode     = $coupon->get_meta( '_mdwgr_gift_mode' ) ?: 'all';
		$no_shipping   = $coupon->get_meta( '_mdwgr_gift_no_shipping' );
		?>
		<div class="options_group mdwgr-gift-fields" style="display:<?php echo 'mdwgr_gift' === $coupon->get_discount_type() ? 'block' : 'none'; ?>;">
			<p class="form-field">
				<label><?php esc_html_e( 'Gift products', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></label>
				<?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The helper escapes every select attribute and option; wp_kses_post would remove form controls.
                echo $this->get_products_select_html( '_mdwgr_gift_products', $gift_products, __( 'Search for a product…', 'marketingdeweb-gift-rules-for-woocommerce' ) ); ?>
				<span class="description"><?php esc_html_e( 'Only published products with available stock will be offered.', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></span>
			</p>
			<p class="form-field">
				<label for="_mdwgr_gift_qty"><?php esc_html_e( 'Quantity of each gift', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></label>
				<input type="number" min="1" step="1" id="_mdwgr_gift_qty" name="_mdwgr_gift_qty" value="<?php echo esc_attr( $gift_qty ); ?>" style="width:80px;" />
			</p>
			<p class="form-field">
				<label for="_mdwgr_gift_mode"><?php esc_html_e( 'If there are multiple gift products', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></label>
				<select id="_mdwgr_gift_mode" name="_mdwgr_gift_mode">
					<option value="all" <?php selected( $gift_mode, 'all' ); ?>><?php esc_html_e( 'Add all gifts', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></option>
					<option value="choice" <?php selected( $gift_mode, 'choice' ); ?>><?php esc_html_e( 'The customer chooses one', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></option>
				</select>
			</p>
			<p class="form-field">
				<label for="_mdwgr_gift_no_shipping">
					<input type="checkbox" id="_mdwgr_gift_no_shipping" name="_mdwgr_gift_no_shipping" value="yes" <?php checked( $no_shipping, 'yes' ); ?> />
					<?php esc_html_e( 'Exclude the gift from shipping calculations', 'marketingdeweb-gift-rules-for-woocommerce' ); ?>
				</label>
				<span class="description"><?php esc_html_e( 'The gift is excluded from packages used to calculate shipping rates. Check the result with your shipping provider.', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></span>
			</p>
		</div>
		<?php
	}

	public function render_extra_discount_fields( $coupon_id, $coupon ) {
		$also_discount = $coupon->get_meta( '_mdwgr_also_discount' );
		$extra_type    = $coupon->get_meta( '_mdwgr_extra_discount_type' ) ?: 'percent';
		$extra_amount  = $coupon->get_meta( '_mdwgr_extra_discount_amount' );
		?>
		<div class="options_group mdwgr-extra-discount-fields" style="display:<?php echo 'mdwgr_gift' === $coupon->get_discount_type() ? 'block' : 'none'; ?>;">
			<p class="form-field">
				<label for="_mdwgr_also_discount">
					<input type="checkbox" id="_mdwgr_also_discount" name="_mdwgr_also_discount" value="yes" <?php checked( $also_discount, 'yes' ); ?> />
					<?php esc_html_e( 'Also apply a monetary discount in addition to the gift', 'marketingdeweb-gift-rules-for-woocommerce' ); ?>
				</label>
			</p>
			<p class="form-field mdwgr-extra-discount-row" style="<?php echo 'yes' === $also_discount ? '' : 'display:none;'; ?>">
				<label for="_mdwgr_extra_discount_type"><?php esc_html_e( 'Additional discount type', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></label>
				<select id="_mdwgr_extra_discount_type" name="_mdwgr_extra_discount_type" style="width:160px;">
					<option value="percent" <?php selected( $extra_type, 'percent' ); ?>><?php esc_html_e( 'Percentage', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></option>
					<option value="fixed_cart" <?php selected( $extra_type, 'fixed_cart' ); ?>><?php esc_html_e( 'Fixed cart discount', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></option>
				</select>
				<input type="text" id="_mdwgr_extra_discount_amount" name="_mdwgr_extra_discount_amount" value="<?php echo esc_attr( $extra_amount ); ?>" placeholder="<?php esc_attr_e( 'Amount', 'marketingdeweb-gift-rules-for-woocommerce' ); ?>" style="width:100px;" />
			</p>
		</div>
		<?php
	}

	public function render_new_customer_fields( $coupon_id, $coupon ) {
		$new_only     = $coupon->get_meta( '_mdwgr_new_customers_only' );
		$check_mode   = $coupon->get_meta( '_mdwgr_new_customer_check' ) ?: 'default';
		?>
		<div class="options_group">
			<p class="form-field">
				<label for="_mdwgr_new_customers_only">
					<input type="checkbox" id="_mdwgr_new_customers_only" name="_mdwgr_new_customers_only" value="yes" <?php checked( $new_only, 'yes' ); ?> />
					<?php esc_html_e( 'New customers only (no previous paid orders)', 'marketingdeweb-gift-rules-for-woocommerce' ); ?>
				</label>
			</p>
			<p class="form-field mdwgr-new-customer-mode-row" style="<?php echo 'yes' === $new_only ? '' : 'display:none;'; ?>">
				<label for="_mdwgr_new_customer_check"><?php esc_html_e( 'How do we identify new customers?', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></label>
				<select id="_mdwgr_new_customer_check" name="_mdwgr_new_customer_check">
					<option value="default" <?php selected( $check_mode, 'default' ); ?>><?php esc_html_e( 'Use the general setting', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></option>
                    <option value="email" <?php selected( $check_mode, 'email' ); ?>><?php esc_html_e( 'Email only', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></option>
					<option value="full" <?php selected( $check_mode, 'full' ); ?>><?php esc_html_e( 'Email, phone or full address (may match family members)', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></option>
				</select>
			</p>
		</div>
		<?php
	}

	public function render_exclude_sale_items_note( $coupon_id, $coupon ) {
		// WooCommerce ya trae "Excluir artículos en oferta" de forma nativa en esta misma pestaña;
		// no duplicamos el campo, solo dejamos el gancho disponible para futuras opciones.
	}

	public function save_fields( $coupon_id ) {
        if ( ! isset( $_POST['mdwgr_coupon_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['mdwgr_coupon_nonce'] ) ), 'mdwgr_save_coupon_' . $coupon_id ) ) { return; }
		if ( ! current_user_can( 'edit_shop_coupon', $coupon_id ) ) { return; }
		$coupon = new WC_Coupon( $coupon_id );

		$gift_products = isset( $_POST['_mdwgr_gift_products'] ) ? array_map( 'absint', (array) $_POST['_mdwgr_gift_products'] ) : array();
		$gift_products = array_values( array_unique( array_filter( $gift_products, function ( $id ) {
            $product = wc_get_product( $id );
            return $product && $product->is_type( array( 'simple', 'variation' ) );
        } ) ) );
        $coupon->update_meta_data( '_mdwgr_gift_products', $gift_products );
        if ( 'mdwgr_gift' === $coupon->get_discount_type( 'edit' ) && ! $gift_products ) {
            WC_Admin_Meta_Boxes::add_error( __( 'Select at least one simple gift product or a specific variation. This coupon will not grant gifts until configured.', 'marketingdeweb-gift-rules-for-woocommerce' ) );
        }

		$coupon->update_meta_data( '_mdwgr_gift_qty', isset( $_POST['_mdwgr_gift_qty'] ) ? max( 1, absint( $_POST['_mdwgr_gift_qty'] ) ) : 1 );
		$coupon->update_meta_data( '_mdwgr_gift_mode', isset( $_POST['_mdwgr_gift_mode'] ) && 'choice' === $_POST['_mdwgr_gift_mode'] ? 'choice' : 'all' );
		$coupon->update_meta_data( '_mdwgr_gift_no_shipping', isset( $_POST['_mdwgr_gift_no_shipping'] ) ? 'yes' : 'no' );

		$coupon->update_meta_data( '_mdwgr_also_discount', isset( $_POST['_mdwgr_also_discount'] ) ? 'yes' : 'no' );
		$coupon->update_meta_data( '_mdwgr_extra_discount_type', isset( $_POST['_mdwgr_extra_discount_type'] ) && 'fixed_cart' === $_POST['_mdwgr_extra_discount_type'] ? 'fixed_cart' : 'percent' );
		$coupon->update_meta_data( '_mdwgr_extra_discount_amount', isset( $_POST['_mdwgr_extra_discount_amount'] ) ? MDW_Coupons_Gifts_Gift_Rules_CPT::decimal( sanitize_text_field( wp_unslash( $_POST['_mdwgr_extra_discount_amount'] ) ) ) : '' );

		$coupon->update_meta_data( '_mdwgr_new_customers_only', isset( $_POST['_mdwgr_new_customers_only'] ) ? 'yes' : 'no' );
		$coupon->update_meta_data( '_mdwgr_new_customer_check', in_array( $_POST['_mdwgr_new_customer_check'] ?? '', array( 'email', 'full' ), true ) ? sanitize_key( wp_unslash( $_POST['_mdwgr_new_customer_check'] ) ) : '' );

        $amount = max( 0, (float) $coupon->get_meta( '_mdwgr_extra_discount_amount' ) );
        if ( 'percent' === $coupon->get_meta( '_mdwgr_extra_discount_type' ) ) { $amount = min( 100, $amount ); }
        $coupon->update_meta_data( '_mdwgr_extra_discount_amount', wc_format_decimal( $amount ) );
		$coupon->save();
	}

}
