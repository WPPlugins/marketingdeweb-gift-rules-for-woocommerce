<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Escribe y lee filas del registro (Master Log).
 */
class MDW_Coupons_Gifts_Logger {

	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'mdwgr_log';
	}

	/**
	 * Registra una aplicación de cupón o regla sobre un pedido.
	 * Si ya existe una fila para ese pedido + promoción, la actualiza en vez de duplicar
	 * (por ejemplo, cuando el pedido cambia de estado).
	 */
	public static function log( array $data ) {
		global $wpdb;

		$defaults = array(
			'order_id'        => 0,
			'promo_type'      => 'coupon', // coupon | rule
			'promo_id'        => null,
			'promo_code'      => null,
			'promo_name'      => null,
			'benefit_type'    => 'discount', // discount | gift
			'benefit_value'   => 0,
			'gift_product_id' => null,
			'gift_qty'        => null,
			'is_new_customer' => 0,
			'customer_id'     => null,
			'customer_email'  => null,
			'order_status'    => '',
			'order_total'     => 0,
		);

		$row = wp_parse_args( $data, $defaults );

		$fields = array(
			'order_id'        => (int) $row['order_id'],
			'promo_type'      => sanitize_key( $row['promo_type'] ),
			'promo_id'        => $row['promo_id'] ? (int) $row['promo_id'] : null,
			'promo_code'      => $row['promo_code'] ? sanitize_text_field( $row['promo_code'] ) : null,
			'promo_name'      => $row['promo_name'] ? sanitize_text_field( $row['promo_name'] ) : null,
			'benefit_type'    => sanitize_key( $row['benefit_type'] ),
			'benefit_value'   => (float) $row['benefit_value'],
			'gift_product_id' => $row['gift_product_id'] ? (int) $row['gift_product_id'] : null,
			'gift_qty'        => $row['gift_qty'] ? (int) $row['gift_qty'] : null,
			'is_new_customer' => $row['is_new_customer'] ? 1 : 0,
			'customer_id'     => $row['customer_id'] ? (int) $row['customer_id'] : null,
			'customer_email'  => $row['customer_email'] ? sanitize_email( $row['customer_email'] ) : null,
			'order_status'    => sanitize_key( $row['order_status'] ),
			'order_total'     => (float) $row['order_total'],
		);

        $fields['line_key'] = sanitize_text_field( $row['line_key'] ?? '' );
        $fields['currency'] = sanitize_text_field( $row['currency'] ?? get_woocommerce_currency() );
        $fields['date_created'] = $row['date_created'] ?? current_time( 'mysql' );
        $result = $wpdb->replace( self::table(), $fields );
        if ( false === $result ) { wc_get_logger()->error( 'Could not log promotion for order ' . (int) $row['order_id'], array( 'source' => 'mdwgr-gifts' ) ); }
        return $result;

	}

	/**
	 * Borra las filas asociadas a un pedido (por ejemplo si el pedido se elimina).
	 */
	public static function delete_for_order( $order_id ) {
		global $wpdb;
		$wpdb->delete( self::table(), array( 'order_id' => (int) $order_id ) );
	}

	/**
	 * Lista paginada del registro con filtros simples.
	 */
	public static function query( array $args = array() ) {
		global $wpdb;

		$defaults = array(
			'search'   => '',
			'promo_id' => '',
			'per_page' => 20,
			'page'     => 1,
			'orderby'  => 'date_created',
			'order'    => 'DESC',
		);
		$args = wp_parse_args( $args, $defaults );

		$where  = array( '1=1' );
		$params = array( self::table() );

		if ( ! empty( $args['search'] ) ) {
			$where[]  = '(promo_code LIKE %s OR promo_name LIKE %s OR customer_email LIKE %s OR order_id LIKE %s)';
			$like     = '%' . $wpdb->esc_like( $args['search'] ) . '%';
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
		}

		if ( ! empty( $args['promo_id'] ) ) {
			$where[]  = '(promo_id = %d)';
			$params[] = (int) $args['promo_id'];
		}

		$where_sql = implode( ' AND ', $where );
		$offset    = max( 0, ( (int) $args['page'] - 1 ) * (int) $args['per_page'] );

		$orderby = in_array( $args['orderby'], array( 'date_created', 'order_id', 'benefit_value' ), true ) ? $args['orderby'] : 'date_created';
		$order   = strtoupper( $args['order'] ) === 'ASC' ? 'ASC' : 'DESC';

		$sql = "SELECT * FROM %i WHERE {$where_sql} ORDER BY {$orderby} {$order} LIMIT %d OFFSET %d";
		$params[] = (int) $args['per_page'];
		$params[] = $offset;

		// SQL clauses are fixed literals; order columns/direction are allowlisted above, and all values and the table identifier are prepared.
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
		$rows = $wpdb->get_results( $wpdb->prepare( $sql, $params ) );

		$count_sql = "SELECT COUNT(*) FROM %i WHERE {$where_sql}";
		$count_params = array_slice( $params, 0, count( $params ) - 2 );
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Fixed WHERE fragments with prepared placeholders, including the table identifier.
		$total = $wpdb->get_var( $wpdb->prepare( $count_sql, $count_params ) );

		return array(
			'rows'  => $rows,
			'total' => (int) $total,
		);
	}

	/**
	 * Métricas agregadas para el panel, entre dos fechas (formato Y-m-d).
	 */
    private static function period_rows( $from, $to ) {
        global $wpdb;
        $statuses = array_map( function ( $s ) { return preg_replace( '/^wc-/', '', $s ); }, MDW_Coupons_Gifts_New_Customer::paid_statuses() );
        if ( ! $statuses ) { return array(); }
        $placeholders = implode( ',', array_fill( 0, count( $statuses ), '%s' ) );
        $args = array_merge( array( self::table(), $from . ' 00:00:00', $to . ' 23:59:59', get_woocommerce_currency() ), $statuses );
        // phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- IN list contains only generated %s placeholders; matching values are supplied in $args.
        return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i WHERE date_created BETWEEN %s AND %s AND (currency=%s OR currency='') AND order_status IN ({$placeholders})", $args ) );
    }
    public static function aggregate( $rows ) {
        $orders = array(); $discount = 0; $gifts = 0; $customers = array();
        foreach ( $rows as $row ) {
            $orders[ $row->order_id ] = (float) $row->order_total;
            if ( $row->is_new_customer && $row->customer_email ) { $customers[ strtolower( $row->customer_email ) ] = true; }
            if ( 'gift' === $row->benefit_type ) { $gifts += (float) $row->benefit_value * (int) $row->gift_qty; }
            else { $discount += (float) $row->benefit_value; }
        }
        return (object) array( 'orders_with_promo' => count( $orders ), 'total_sales' => array_sum( $orders ),
            'total_discount' => $discount, 'total_gift_value' => $gifts, 'new_customers' => count( $customers ) );
    }
    public static function summary( $from, $to ) { return self::aggregate( self::period_rows( $from, $to ) ); }
    public static function performance_by_promo( $from, $to, $limit = 20 ) {
        $groups = array();
        foreach ( self::period_rows( $from, $to ) as $row ) { $groups[ $row->promo_type . ':' . $row->promo_id . ':' . $row->promo_code ][] = $row; }
        $results = array();
        foreach ( $groups as $rows ) {
            $agg = self::aggregate( $rows ); $row = clone $rows[0];
            $row->uses = $agg->orders_with_promo; $row->sales = $agg->total_sales;
            $row->cost = $agg->total_discount + $agg->total_gift_value; $row->new_customers = $agg->new_customers;
            $results[] = $row;
        }
        usort( $results, function ( $a, $b ) { return $b->sales <=> $a->sales; } );
        return array_slice( $results, 0, $limit );
}
}
