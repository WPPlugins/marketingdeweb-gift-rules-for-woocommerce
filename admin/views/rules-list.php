<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$mdw_coupons_gifts_rules = get_posts(
	array(
		'post_type'      => MDW_Coupons_Gifts_Gift_Rules_CPT::POST_TYPE,
		'post_status'    => array( 'publish', 'draft' ),
		'posts_per_page' => -1,
		'orderby'        => 'meta_value_num',
		'meta_key'       => '_mdwgr_priority',
		'order'          => 'ASC',
	)
);
?>
<div class="wrap mdwgr-wrap">
	<div class="mdwgr-header">
		<div>
			<h1><?php esc_html_e( 'Gift rules', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></h1>
			<p class="description"><?php esc_html_e( 'Automatic gifts based on cart contents. No coupon code required.', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></p>
		</div>
	</div>

	<?php $this->tabs( MDW_Coupons_Gifts_Admin_Menu::SLUG . '-reglas' ); ?>

	<div class="mdwgr-toolbar">
		<span class="spacer"></span>
		<a class="button button-primary" href="<?php echo esc_url( admin_url( 'admin.php?page=' . MDW_Coupons_Gifts_Admin_Menu::SLUG . '-reglas&mdwgr_action=new' ) ); ?>">
			<?php esc_html_e( '+ New rule', 'marketingdeweb-gift-rules-for-woocommerce' ); ?>
		</a>
	</div>

	<div class="mdwgr-panel">
		<table class="widefat striped">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Rule', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></th>
					<th><?php esc_html_e( 'Condition', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></th>
					<th><?php esc_html_e( 'Gift', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></th>
					<th><?php esc_html_e( 'Uses', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></th>
					<th><?php esc_html_e( 'Priority', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></th>
					<th><?php esc_html_e( 'Status', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></th>
					<th></th>
				</tr>
			</thead>
			<tbody>
				<?php if ( empty( $mdw_coupons_gifts_rules ) ) : ?>
					<tr><td colspan="7"><?php esc_html_e( 'You have not created any rules yet.', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></td></tr>
				<?php endif; ?>
				<?php foreach ( $mdw_coupons_gifts_rules as $mdw_coupons_gifts_rule ) : ?>
					<?php
					global $wpdb;
					$mdw_coupons_gifts_uses = (int) $wpdb->get_var(
						$wpdb->prepare( "SELECT COUNT(DISTINCT order_id) FROM %i WHERE promo_type = 'rule' AND promo_id = %d", MDW_Coupons_Gifts_Logger::table(), $mdw_coupons_gifts_rule->ID )
					);
					$mdw_coupons_gifts_edit_url   = admin_url( 'admin.php?page=' . MDW_Coupons_Gifts_Admin_Menu::SLUG . '-reglas&mdwgr_action=edit&rule_id=' . $mdw_coupons_gifts_rule->ID );
					$mdw_coupons_gifts_active     = 'publish' === $mdw_coupons_gifts_rule->post_status;
					?>
					<tr>
						<td><a href="<?php echo esc_url( $mdw_coupons_gifts_edit_url ); ?>"><strong><?php echo esc_html( $mdw_coupons_gifts_rule->post_title ); ?></strong></a></td>
						<td><?php echo esc_html( MDW_Coupons_Gifts_Gift_Rules_Engine::describe_condition( $mdw_coupons_gifts_rule->ID ) ); ?></td>
						<td><?php echo esc_html( MDW_Coupons_Gifts_Gift_Rules_Engine::describe_gift( $mdw_coupons_gifts_rule->ID ) ); ?></td>
						<td><?php echo esc_html( $mdw_coupons_gifts_uses ); ?></td>
						<td><?php echo esc_html( get_post_meta( $mdw_coupons_gifts_rule->ID, '_mdwgr_priority', true ) ?: 10 ); ?></td>
						<td>
							<span class="mdwgr-badge <?php echo $mdw_coupons_gifts_active ? 'mdwgr-badge-green' : 'mdwgr-badge-gray'; ?>">
								<?php echo $mdw_coupons_gifts_active ? esc_html__( 'Active', 'marketingdeweb-gift-rules-for-woocommerce' ) : esc_html__( 'Paused', 'marketingdeweb-gift-rules-for-woocommerce' ); ?>
							</span>
						</td>
						<td>
							<a href="<?php echo esc_url( $mdw_coupons_gifts_edit_url ); ?>"><?php esc_html_e( 'Edit', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></a>
							&nbsp;|&nbsp;
                            <?php foreach ( array( 'toggle' => $mdw_coupons_gifts_active ? __( 'Pause', 'marketingdeweb-gift-rules-for-woocommerce' ) : __( 'Activate', 'marketingdeweb-gift-rules-for-woocommerce' ), 'delete' => __( 'Delete', 'marketingdeweb-gift-rules-for-woocommerce' ) ) as $mdw_coupons_gifts_op => $mdw_coupons_gifts_label ) : ?>
                            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline">
                                <input type="hidden" name="action" value="mdwgr_rule_action" />
                                <input type="hidden" name="rule_id" value="<?php echo esc_attr( $mdw_coupons_gifts_rule->ID ); ?>" />
                                <input type="hidden" name="operation" value="<?php echo esc_attr( $mdw_coupons_gifts_op ); ?>" />
                                <?php wp_nonce_field( 'mdwgr_' . $mdw_coupons_gifts_op . '_' . $mdw_coupons_gifts_rule->ID ); ?>
                                <button type="submit" class="button-link"><?php echo esc_html( $mdw_coupons_gifts_label ); ?></button>
                            </form>
                            <?php endforeach; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<p class="description"><?php esc_html_e( 'When multiple rules are active, priority awards each product to the first eligible rule; different gift products can be combined.', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></p>
</div>
