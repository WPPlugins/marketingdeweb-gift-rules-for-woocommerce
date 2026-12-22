<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only display/navigation; no persisted changes. Save handlers verify nonce and capability.
$mdw_coupons_gifts_rule_id = isset( $_GET['rule_id'] ) ? absint( $_GET['rule_id'] ) : 0;
$mdw_coupons_gifts_cpt     = new MDW_Coupons_Gifts_Gift_Rules_CPT();

$mdw_coupons_gifts_rule = $mdw_coupons_gifts_rule_id ? get_post( $mdw_coupons_gifts_rule_id ) : null;
if ( $mdw_coupons_gifts_rule_id && ( ! $mdw_coupons_gifts_rule || MDW_Coupons_Gifts_Gift_Rules_CPT::POST_TYPE !== $mdw_coupons_gifts_rule->post_type ) ) {
	echo '<div class="wrap"><p>' . esc_html__( 'This rule does not exist.', 'marketingdeweb-gift-rules-for-woocommerce' ) . '</p></div>';
	return;
}
$mdw_coupons_gifts_rule = $mdw_coupons_gifts_rule ? $mdw_coupons_gifts_rule : (object) array( 'ID' => 0, 'post_title' => '', 'post_status' => 'draft' );
?>
<div class="wrap mdwgr-wrap">
	<div class="mdwgr-header">
		<div>
			<p><a href="<?php echo esc_url( admin_url( 'admin.php?page=' . MDW_Coupons_Gifts_Admin_Menu::SLUG . '-reglas' ) ); ?>">&larr; <?php esc_html_e( 'Gift rules', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></a></p>
			<h1><?php echo $mdw_coupons_gifts_rule_id ? esc_html__( 'Edit rule', 'marketingdeweb-gift-rules-for-woocommerce' ) : esc_html__( 'New rule', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></h1>
		</div>
	</div>

	<?php /* phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only display/navigation; no persisted changes. Save handlers verify nonce and capability. */ if ( isset( $_GET['saved'] ) ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Rule saved.', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></p></div>
	<?php endif; ?>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
        <input type="hidden" name="action" value="mdwgr_save_rule" />
        <input type="hidden" name="rule_id" value="<?php echo esc_attr( $mdw_coupons_gifts_rule_id ); ?>" />
		<?php wp_nonce_field( 'mdwgr_save_rule_' . $mdw_coupons_gifts_rule_id, 'mdwgr_rule_nonce' ); ?>

		<div class="mdwgr-panel" style="padding: 20px;">
			<table class="form-table">
				<tr>
					<th><label for="post_title"><?php esc_html_e( 'Rule name', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></label></th>
					<td><input type="text" id="post_title" name="post_title" value="<?php echo esc_attr( $mdw_coupons_gifts_rule->post_title ); ?>" class="regular-text" placeholder="<?php esc_attr_e( 'E.g. Gift on orders of €50 or more', 'marketingdeweb-gift-rules-for-woocommerce' ); ?>" /></td>
				</tr>
			</table>
		</div>

		<div class="mdwgr-panel" style="padding: 20px;">
			<h2><?php esc_html_e( 'When does it apply?', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></h2>
			<?php $mdw_coupons_gifts_cpt->render_condition_box( $mdw_coupons_gifts_rule ); ?>
		</div>

		<div class="mdwgr-panel" style="padding: 20px;">
			<h2><?php esc_html_e( 'What is the gift?', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></h2>
			<?php $mdw_coupons_gifts_cpt->render_gift_box( $mdw_coupons_gifts_rule ); ?>
		</div>

		<div class="mdwgr-panel" style="padding: 20px;">
			<h2><?php esc_html_e( 'Restrictions', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></h2>
			<?php $mdw_coupons_gifts_cpt->render_restrictions_box( $mdw_coupons_gifts_rule ); ?>
		</div>

		<div class="mdwgr-panel" style="padding: 20px;">
			<h2><?php esc_html_e( 'Messages and progress bar', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></h2>
			<?php $mdw_coupons_gifts_cpt->render_messages_box( $mdw_coupons_gifts_rule ); ?>
		</div>

		<div class="mdwgr-panel" style="padding: 20px;">
			<?php $mdw_coupons_gifts_cpt->render_status_box( $mdw_coupons_gifts_rule ); ?>
		</div>
	</form>
</div>
