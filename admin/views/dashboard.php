<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$mdw_coupons_gifts_date_to   = current_time( 'Y-m-d' );
$mdw_coupons_gifts_date_from = gmdate( 'Y-m-d', strtotime( '-30 days', strtotime( $mdw_coupons_gifts_date_to ) ) );

$mdw_coupons_gifts_summary     = MDW_Coupons_Gifts_Logger::summary( $mdw_coupons_gifts_date_from, $mdw_coupons_gifts_date_to );
$mdw_coupons_gifts_performance = MDW_Coupons_Gifts_Logger::performance_by_promo( $mdw_coupons_gifts_date_from, $mdw_coupons_gifts_date_to, 15 );

$mdw_coupons_gifts_orders_with_promo = (int) ( $mdw_coupons_gifts_summary->orders_with_promo ?? 0 );
$mdw_coupons_gifts_total_discount     = (float) ( $mdw_coupons_gifts_summary->total_discount ?? 0 );
$mdw_coupons_gifts_total_gift_value   = (float) ( $mdw_coupons_gifts_summary->total_gift_value ?? 0 );
$mdw_coupons_gifts_total_sales        = (float) ( $mdw_coupons_gifts_summary->total_sales ?? 0 );
$mdw_coupons_gifts_new_customers      = (int) ( $mdw_coupons_gifts_summary->new_customers ?? 0 );
$mdw_coupons_gifts_total_cost         = $mdw_coupons_gifts_total_discount + $mdw_coupons_gifts_total_gift_value;
$mdw_coupons_gifts_roi                = $mdw_coupons_gifts_total_cost > 0 ? round( $mdw_coupons_gifts_total_sales / $mdw_coupons_gifts_total_cost, 1 ) : 0;
$mdw_coupons_gifts_avg_ticket         = $mdw_coupons_gifts_orders_with_promo > 0 ? $mdw_coupons_gifts_total_sales / $mdw_coupons_gifts_orders_with_promo : 0;
?>
<div class="wrap mdwgr-wrap">
	<div class="mdwgr-header">
		<div>
			<h1><?php esc_html_e( 'Marketing deweb Gift Rules for WooCommerce', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></h1>
			<p class="description"><?php esc_html_e( 'How your coupons and gifts have performed over the last 30 days.', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></p>
		</div>
	</div>

	<?php $this->tabs( MDW_Coupons_Gifts_Admin_Menu::SLUG ); ?>

	<div class="mdwgr-cards">
		<div class="mdwgr-card">
			<span class="mdwgr-card-label"><?php esc_html_e( 'Sales with promotions', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></span>
			<span class="mdwgr-card-value"><?php echo wp_kses_post( wc_price( $mdw_coupons_gifts_total_sales ) ); ?></span>
		</div>
		<div class="mdwgr-card">
			<span class="mdwgr-card-label"><?php esc_html_e( 'Orders with promotions', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></span>
			<span class="mdwgr-card-value"><?php echo esc_html( $mdw_coupons_gifts_orders_with_promo ); ?></span>
		</div>
		<div class="mdwgr-card">
			<span class="mdwgr-card-label"><?php esc_html_e( 'Discounts and gift value', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></span>
			<span class="mdwgr-card-value"><?php echo wp_kses_post( wc_price( $mdw_coupons_gifts_total_cost ) ); ?></span>
		</div>
		<div class="mdwgr-card">
			<span class="mdwgr-card-label"><?php esc_html_e( 'Average order value with promotions', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></span>
			<span class="mdwgr-card-value"><?php echo wp_kses_post( wc_price( $mdw_coupons_gifts_avg_ticket ) ); ?></span>
		</div>
		<div class="mdwgr-card mdwgr-card-highlight">
			<span class="mdwgr-card-label"><?php esc_html_e( 'Sales / promotional value', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></span>
			<span class="mdwgr-card-value"><?php echo esc_html( $mdw_coupons_gifts_roi ); ?>×</span>
		</div>
	</div>

	<div class="mdwgr-panel">
		<table class="widefat striped">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Promotion', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></th>
					<th><?php esc_html_e( 'Type', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></th>
					<th><?php esc_html_e( 'Uses', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></th>
					<th><?php esc_html_e( 'Sales', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></th>
					<th><?php esc_html_e( 'Promotional value', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></th>
					<th><?php esc_html_e( 'New customers', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></th>
					<th><?php esc_html_e( 'Sales / value', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php if ( empty( $mdw_coupons_gifts_performance ) ) : ?>
					<tr><td colspan="7"><?php esc_html_e( 'There is not enough data for this period yet.', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></td></tr>
				<?php endif; ?>
				<?php foreach ( $mdw_coupons_gifts_performance as $mdw_coupons_gifts_row ) : ?>
					<?php
					$mdw_coupons_gifts_cost       = (float) $mdw_coupons_gifts_row->cost;
					$mdw_coupons_gifts_sales      = (float) $mdw_coupons_gifts_row->sales;
					$mdw_coupons_gifts_row_roi    = $mdw_coupons_gifts_cost > 0 ? round( $mdw_coupons_gifts_sales / $mdw_coupons_gifts_cost, 1 ) : '—';
					$mdw_coupons_gifts_name       = $mdw_coupons_gifts_row->promo_code ? $mdw_coupons_gifts_row->promo_code : $mdw_coupons_gifts_row->promo_name;
					?>
					<tr>
						<td><strong><?php echo esc_html( $mdw_coupons_gifts_name ); ?></strong></td>
						<td><?php echo 'coupon' === $mdw_coupons_gifts_row->promo_type ? esc_html__( 'Coupon', 'marketingdeweb-gift-rules-for-woocommerce' ) : esc_html__( 'Rule', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></td>
						<td><?php echo esc_html( $mdw_coupons_gifts_row->uses ); ?></td>
						<td><?php echo wp_kses_post( wc_price( $mdw_coupons_gifts_sales ) ); ?></td>
						<td><?php echo wp_kses_post( wc_price( $mdw_coupons_gifts_cost ) ); ?></td>
						<td><?php echo esc_html( $mdw_coupons_gifts_row->new_customers ); ?></td>
						<td><?php echo is_numeric( $mdw_coupons_gifts_row_roi ) ? esc_html( $mdw_coupons_gifts_row_roi . '×' ) : '—'; ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<p class="description"><?php esc_html_e( 'The gift value is recorded when it is granted, using its regular price. It is not the purchase cost or profit. Sales are net of refunds, in the current store currency. Sales attributed to different promotions must not be added together.', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></p>
</div>
