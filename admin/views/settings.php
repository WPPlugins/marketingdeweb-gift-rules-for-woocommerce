<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$mdw_coupons_gifts_settings = get_option( 'mdwgr_settings', MDW_Coupons_Gifts_Install::default_settings() );
?>
<div class="wrap mdwgr-wrap">
	<div class="mdwgr-header">
		<div>
			<h1><?php esc_html_e( 'Settings', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></h1>
			<p class="description"><?php esc_html_e( 'How new customers are identified and default messages are configured.', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></p>
		</div>
	</div>

	<?php $this->tabs( MDW_Coupons_Gifts_Admin_Menu::SLUG . '-ajustes' ); ?>

	<?php /* phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only display/navigation; no persisted changes. Save handlers verify nonce and capability. */ if ( isset( $_GET['updated'] ) ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Settings saved.', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></p></div>
	<?php endif; ?>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="mdwgr_save_settings" />
		<?php wp_nonce_field( 'mdwgr_save_settings' ); ?>

		<div class="mdwgr-panel" style="padding: 20px;">
			<h2><?php esc_html_e( 'New customers', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></h2>
			<table class="form-table">
				<tr>
					<th><?php esc_html_e( 'Default check', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></th>
					<td>
						<select name="new_customer_check_mode">
							<option value="email" <?php selected( $mdw_coupons_gifts_settings['new_customer_check_mode'] ?? 'full', 'email' ); ?>><?php esc_html_e( 'Email only', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></option>
							<option value="full" <?php selected( $mdw_coupons_gifts_settings['new_customer_check_mode'] ?? 'full', 'full' ); ?>><?php esc_html_e( 'Email, phone or full address', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></option>
						</select>
						<p class="description"><?php esc_html_e( 'Each coupon can override this setting in its own editor.', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></p>
					</td>
				</tr>
				<tr>
					<th><?php esc_html_e( 'Order statuses that count as "paid"', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></th>
					<td>
						<?php $mdw_coupons_gifts_selected_statuses = $mdw_coupons_gifts_settings['paid_order_statuses'] ?? array( 'processing', 'completed' ); ?>
						<?php foreach ( wc_get_order_statuses() as $mdw_coupons_gifts_key => $mdw_coupons_gifts_label ) : ?>
							<?php $mdw_coupons_gifts_slug = str_replace( 'wc-', '', $mdw_coupons_gifts_key ); ?>
							<label style="display:block;">
								<input type="checkbox" name="paid_order_statuses[]" value="<?php echo esc_attr( $mdw_coupons_gifts_slug ); ?>" <?php checked( in_array( $mdw_coupons_gifts_slug, $mdw_coupons_gifts_selected_statuses, true ) ); ?> />
								<?php echo esc_html( $mdw_coupons_gifts_label ); ?>
							</label>
						<?php endforeach; ?>
					</td>
				</tr>
			</table>
		</div>

		<div class="mdwgr-panel" style="padding: 20px;">
			<h2><?php esc_html_e( 'Default messages', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></h2>
			<table class="form-table">
				<tr>
					<th><label for="coupon_notice_applied"><?php esc_html_e( 'When a gift coupon is applied', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></label></th>
					<td><input type="text" id="coupon_notice_applied" name="coupon_notice_applied" value="<?php echo esc_attr( $mdw_coupons_gifts_settings['coupon_notice_applied'] ?? '' ); ?>" class="large-text" /></td>
				</tr>
				<tr>
					<th><label for="coupon_new_customer_error"><?php esc_html_e( 'When a new-customer-only coupon is rejected', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></label></th>
					<td><input type="text" id="coupon_new_customer_error" name="coupon_new_customer_error" value="<?php echo esc_attr( $mdw_coupons_gifts_settings['coupon_new_customer_error'] ?? '' ); ?>" class="large-text" /></td>
				</tr>
				<tr>
					<th><label for="gift_notice_added"><?php esc_html_e( 'When a rule adds a gift', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></label></th>
					<td><input type="text" id="gift_notice_added" name="gift_notice_added" value="<?php echo esc_attr( $mdw_coupons_gifts_settings['gift_notice_added'] ?? '' ); ?>" class="large-text" /></td>
				</tr>
				<tr>
					<th><label for="gift_notice_removed"><?php esc_html_e( 'When a gift is removed', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></label></th>
					<td><input type="text" id="gift_notice_removed" name="gift_notice_removed" value="<?php echo esc_attr( $mdw_coupons_gifts_settings['gift_notice_removed'] ?? '' ); ?>" class="large-text" /></td>
				</tr>
			</table>
		</div>

		<?php submit_button( __( 'Save settings', 'marketingdeweb-gift-rules-for-woocommerce' ) ); ?>
	</form>
</div>
