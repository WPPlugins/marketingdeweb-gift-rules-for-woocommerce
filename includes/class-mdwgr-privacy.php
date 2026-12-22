<?php
/** Personal-data tools for the local promotion log. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

class MDW_Coupons_Gifts_Privacy {
    public function __construct() {
        add_filter( 'wp_privacy_personal_data_exporters', array( $this, 'exporters' ) );
        add_filter( 'wp_privacy_personal_data_erasers', array( $this, 'erasers' ) );
    }
    public function exporters( $exporters ) {
        $exporters['mdwgr-promotions'] = array( 'exporter_friendly_name' => __( 'Promotion log', 'marketingdeweb-gift-rules-for-woocommerce' ), 'callback' => array( $this, 'export' ) );
        return $exporters;
    }
    public function erasers( $erasers ) {
        $erasers['mdwgr-promotions'] = array( 'eraser_friendly_name' => __( 'Promotion log', 'marketingdeweb-gift-rules-for-woocommerce' ), 'callback' => array( $this, 'erase' ) );
        return $erasers;
    }
    public function export( $email_address, $page = 1 ) {
        global $wpdb;
        $rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE customer_email = %s ORDER BY id LIMIT 100 OFFSET %d', MDW_Coupons_Gifts_Logger::table(), sanitize_email( $email_address ), ( max( 1, (int) $page ) - 1 ) * 100 ) );
        $data = array();
        foreach ( $rows as $row ) {
            $fields = array();
            foreach ( get_object_vars( $row ) as $key => $value ) {
                if ( null !== $value ) { $fields[] = array( 'name' => $key, 'value' => (string) $value ); }
            }
            $data[] = array( 'group_id' => 'mdwgr-promotions', 'group_label' => __( 'Promotion log', 'marketingdeweb-gift-rules-for-woocommerce' ), 'item_id' => 'mdwgr-log-' . $row->id, 'data' => $fields );
        }
        return array( 'data' => $data, 'done' => count( $rows ) < 100 );
    }
    public function erase( $email_address, $page = 1 ) {
        global $wpdb;
        // Remove matching rows, including their order/customer identifiers. Quota claims contain no email.
        $deleted = $wpdb->delete( MDW_Coupons_Gifts_Logger::table(), array( 'customer_email' => sanitize_email( $email_address ) ), array( '%s' ) );
        return array( 'items_removed' => $deleted > 0, 'items_retained' => false !== $deleted ? false : true, 'messages' => false === $deleted ? array( __( 'The promotion log could not be erased. Please try again.', 'marketingdeweb-gift-rules-for-woocommerce' ) ) : array(), 'done' => true );
    }
}
