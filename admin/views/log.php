<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only display/navigation; no persisted changes. Save handlers verify nonce and capability.
$mdw_coupons_gifts_search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only display/navigation; no persisted changes. Save handlers verify nonce and capability.
$mdw_coupons_gifts_paged  = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;

$mdw_coupons_gifts_results  = MDW_Coupons_Gifts_Logger::query(
	array(
		'search'   => $mdw_coupons_gifts_search,
		'per_page' => 20,
		'page'     => $mdw_coupons_gifts_paged,
	)
);
$mdw_coupons_gifts_total_pages = max( 1, ceil( $mdw_coupons_gifts_results['total'] / 20 ) );
?>
<div class="wrap mdwgr-wrap">
	<div class="mdwgr-header">
		<div>
			<h1><?php esc_html_e( 'Log', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></h1>
			<p class="description"><?php esc_html_e( 'Every time a coupon or rule was applied to an order.', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></p>
		</div>
	</div>

	<?php $this->tabs( MDW_Coupons_Gifts_Admin_Menu::SLUG . '-registro' ); ?>

	<form method="get" class="mdwgr-toolbar">
		<input type="hidden" name="page" value="<?php echo esc_attr( MDW_Coupons_Gifts_Admin_Menu::SLUG . '-registro' ); ?>" />
		<input type="search" name="s" value="<?php echo esc_attr( $mdw_coupons_gifts_search ); ?>" placeholder="<?php esc_attr_e( 'Search by order, customer or code', 'marketingdeweb-gift-rules-for-woocommerce' ); ?>" style="min-width:280px;" />
		<button class="button"><?php esc_html_e( 'Search', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></button>
		<span class="spacer"></span>
		<a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=mdwgr_export_log' ), 'mdwgr_export_log' ) ); ?>">
			<?php esc_html_e( 'Export CSV', 'marketingdeweb-gift-rules-for-woocommerce' ); ?>
		</a>
	</form>

	<div class="mdwgr-panel">
		<table class="widefat striped">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Order', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></th>
					<th><?php esc_html_e( 'Date', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></th>
					<th><?php esc_html_e( 'Customer', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></th>
					<th><?php esc_html_e( 'Promotion', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></th>
					<th><?php esc_html_e( 'Benefit received', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></th>
					<th><?php esc_html_e( 'Value', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></th>
					<th><?php esc_html_e( 'New customer', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></th>
					<th><?php esc_html_e( 'Status', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php if ( empty( $mdw_coupons_gifts_results['rows'] ) ) : ?>
					<tr><td colspan="8"><?php esc_html_e( 'No records yet.', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></td></tr>
				<?php endif; ?>
				<?php foreach ( $mdw_coupons_gifts_results['rows'] as $mdw_coupons_gifts_row ) : ?>
					<?php
					$mdw_coupons_gifts_order    = wc_get_order( $mdw_coupons_gifts_row->order_id );
					$mdw_coupons_gifts_order_url = $mdw_coupons_gifts_order ? $mdw_coupons_gifts_order->get_edit_order_url() : '#';
					$mdw_coupons_gifts_what     = 'gift' === $mdw_coupons_gifts_row->benefit_type
						? ( $mdw_coupons_gifts_row->gift_product_id ? get_the_title( $mdw_coupons_gifts_row->gift_product_id ) : __( 'Gift', 'marketingdeweb-gift-rules-for-woocommerce' ) )
						: sprintf( /* translators: %s: Formatted discount amount. */ __( 'Discount of %s', 'marketingdeweb-gift-rules-for-woocommerce' ), wc_price( $mdw_coupons_gifts_row->benefit_value ) );
					$mdw_coupons_gifts_status_map = array(
						'processing' => array( __( 'Processing', 'marketingdeweb-gift-rules-for-woocommerce' ), 'mdwgr-badge-amber' ),
						'completed'  => array( __( 'Completed', 'marketingdeweb-gift-rules-for-woocommerce' ), 'mdwgr-badge-green' ),
						'on-hold'    => array( __( 'On hold', 'marketingdeweb-gift-rules-for-woocommerce' ), 'mdwgr-badge-amber' ),
						'cancelled'  => array( __( 'Cancelled', 'marketingdeweb-gift-rules-for-woocommerce' ), 'mdwgr-badge-gray' ),
						'refunded'   => array( __( 'Refunded', 'marketingdeweb-gift-rules-for-woocommerce' ), 'mdwgr-badge-gray' ),
					);
					$mdw_coupons_gifts_status_info = $mdw_coupons_gifts_status_map[ $mdw_coupons_gifts_row->order_status ] ?? array( $mdw_coupons_gifts_row->order_status, 'mdwgr-badge-gray' );
					?>
					<tr>
						<td><a href="<?php echo esc_url( $mdw_coupons_gifts_order_url ); ?>">#<?php echo esc_html( $mdw_coupons_gifts_row->order_id ); ?></a></td>
						<td><?php echo esc_html( date_i18n( 'd M, H:i', strtotime( $mdw_coupons_gifts_row->date_created ) ) ); ?></td>
						<td><?php echo esc_html( $mdw_coupons_gifts_row->customer_email ); ?></td>
						<td><?php echo esc_html( $mdw_coupons_gifts_row->promo_code ?: $mdw_coupons_gifts_row->promo_name ); ?></td>
						<td><?php echo esc_html( $mdw_coupons_gifts_what ); ?></td>
						<td><?php echo wp_kses_post( wc_price( $mdw_coupons_gifts_row->benefit_value * ( $mdw_coupons_gifts_row->gift_qty ?: 1 ), array( 'currency' => $mdw_coupons_gifts_row->currency ?: get_woocommerce_currency() ) ) ); ?></td>
						<td><?php echo $mdw_coupons_gifts_row->is_new_customer ? esc_html__( 'Yes', 'marketingdeweb-gift-rules-for-woocommerce' ) : esc_html__( 'No', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></td>
						<td><span class="mdwgr-badge <?php echo esc_attr( $mdw_coupons_gifts_status_info[1] ); ?>"><?php echo esc_html( $mdw_coupons_gifts_status_info[0] ); ?></span></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>

	<?php if ( $mdw_coupons_gifts_total_pages > 1 ) : ?>
		<div class="tablenav"><div class="tablenav-pages">
			<?php
			echo wp_kses_post( paginate_links(
				array(
					'base'      => add_query_arg( 'paged', '%#%' ),
					'format'    => '',
					'current'   => $mdw_coupons_gifts_paged,
					'total'     => $mdw_coupons_gifts_total_pages,
				)
			) );
			?>
		</div></div>
	<?php endif; ?>
</div>
