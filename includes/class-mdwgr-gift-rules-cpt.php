<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Tipo de contenido "Regla de regalo" (mdwgr_gift_rule) y su metabox de edición.
 * Cada regla es un post; sus condiciones y su regalo se guardan como post meta.
 */
class MDW_Coupons_Gifts_Gift_Rules_CPT {

	const POST_TYPE = 'mdwgr_gift_rule';

	public function __construct() {
		add_action( 'init', array( $this, 'register_post_type' ) );
		add_action( 'add_meta_boxes', array( $this, 'add_meta_boxes' ) );

		add_filter( 'manage_' . self::POST_TYPE . '_posts_columns', array( $this, 'columns' ) );
		add_action( 'manage_' . self::POST_TYPE . '_posts_custom_column', array( $this, 'column_content' ), 10, 2 );
		add_filter( 'post_row_actions', array( $this, 'row_actions' ), 10, 2 );
	}

	public function register_post_type() {
		register_post_type(
			self::POST_TYPE,
			array(
				'label'           => __( 'Gift rules', 'marketingdeweb-gift-rules-for-woocommerce' ),
				'public'          => false,
				'show_ui'         => false, // Se gestiona desde nuestra propia pantalla, no desde el menú estándar de WP.
				'show_in_menu'    => false,
				'supports'        => array( 'title' ),
				'capability_type' => 'shop_coupon',
				'map_meta_cap'    => true,
			)
		);
	}

	public function add_meta_boxes() {
		add_meta_box( 'mdwgr_rule_condition', __( 'Condition', 'marketingdeweb-gift-rules-for-woocommerce' ), array( $this, 'render_condition_box' ), self::POST_TYPE, 'normal', 'high' );
		add_meta_box( 'mdwgr_rule_gift', __( 'Gift', 'marketingdeweb-gift-rules-for-woocommerce' ), array( $this, 'render_gift_box' ), self::POST_TYPE, 'normal', 'high' );
		add_meta_box( 'mdwgr_rule_restrictions', __( 'Restrictions', 'marketingdeweb-gift-rules-for-woocommerce' ), array( $this, 'render_restrictions_box' ), self::POST_TYPE, 'normal', 'default' );
		add_meta_box( 'mdwgr_rule_messages', __( 'Messages', 'marketingdeweb-gift-rules-for-woocommerce' ), array( $this, 'render_messages_box' ), self::POST_TYPE, 'normal', 'default' );
		add_meta_box( 'mdwgr_rule_status', __( 'Status', 'marketingdeweb-gift-rules-for-woocommerce' ), array( $this, 'render_status_box' ), self::POST_TYPE, 'side', 'default' );
	}

	protected function meta( $post_id, $key, $default = '' ) {
		$value = get_post_meta( $post_id, $key, true );
		return '' === $value ? $default : $value;
	}

	public function render_condition_box( $post ) {
		// Nonce is rendered by the enclosing form.
		$type       = $this->meta( $post->ID, '_mdwgr_condition_type', 'cart_subtotal' );
		$calc_on    = $this->meta( $post->ID, '_mdwgr_condition_calc_on', 'subtotal' );
		$min_amount = $this->meta( $post->ID, '_mdwgr_condition_min', '' );
		$category   = $this->meta( $post->ID, '_mdwgr_condition_category', '' );
		$trigger_id = $this->meta( $post->ID, '_mdwgr_trigger_product', '' );
		$trigger_qty = $this->meta( $post->ID, '_mdwgr_trigger_qty', 1 );
		$min_qty    = $this->meta( $post->ID, '_mdwgr_condition_min_qty', '' );
		?>
		<table class="form-table">
			<tr>
				<th><label for="mdwgr_condition_type"><?php esc_html_e( 'Condition type', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></label></th>
				<td>
					<select id="mdwgr_condition_type" name="mdwgr_condition_type">
						<option value="cart_subtotal" <?php selected( $type, 'cart_subtotal' ); ?>><?php esc_html_e( 'Cart amount', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></option>
						<option value="buy_x_get_y" <?php selected( $type, 'buy_x_get_y' ); ?>><?php esc_html_e( 'Buy a product (Buy X Get Y)', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></option>
						<option value="category" <?php selected( $type, 'category' ); ?>><?php esc_html_e( 'Purchase from a category', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></option>
						<option value="category_qty" <?php selected( $type, 'category_qty' ); ?>><?php esc_html_e( 'Quantity of products in a category', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></option>
						<option value="cart_qty" <?php selected( $type, 'cart_qty' ); ?>><?php esc_html_e( 'Quantity of products in the cart', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></option>
					</select>
				</td>
			</tr>
			<tr class="mdwgr-row-cart_subtotal">
				<th><label for="mdwgr_condition_calc_on"><?php esc_html_e( 'Calculate using', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></label></th>
				<td>
					<select id="mdwgr_condition_calc_on" name="mdwgr_condition_calc_on">
						<option value="subtotal" <?php selected( $calc_on, 'subtotal' ); ?>><?php esc_html_e( 'Products before discounts, excluding tax', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></option>
						<option value="total" <?php selected( $calc_on, 'total' ); ?>><?php esc_html_e( 'Products after discounts, including tax (excluding shipping and fees)', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></option>
					</select>
				</td>
			</tr>
			<tr class="mdwgr-row-cart_subtotal mdwgr-row-category">
				<th><label for="mdwgr_condition_min"><?php esc_html_e( 'Minimum amount (store currency)', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></label></th>
				<td><input type="text" id="mdwgr_condition_min" name="mdwgr_condition_min" value="<?php echo esc_attr( $min_amount ); ?>" class="regular-text" /></td>
			</tr>
			<tr class="mdwgr-row-category mdwgr-row-category_qty">
				<th><label for="mdwgr_condition_category"><?php esc_html_e( 'Category', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></label></th>
				<td>
					<?php
					wp_dropdown_categories(
						array(
							'taxonomy'        => 'product_cat',
							'name'            => 'mdwgr_condition_category',
							'id'              => 'mdwgr_condition_category',
							'selected'        => $category,
							'show_option_none' => __( 'Select a category', 'marketingdeweb-gift-rules-for-woocommerce' ),
							'hide_empty'      => false,
						)
					);
					?>
				</td>
			</tr>
			<tr class="mdwgr-row-buy_x_get_y">
				<th><label for="mdwgr_trigger_product"><?php esc_html_e( 'Product to purchase', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></label></th>
				<td>
					<select id="mdwgr_trigger_product" name="mdwgr_trigger_product" class="wc-product-search" style="width:50%;" data-placeholder="<?php esc_attr_e( 'Search for a product…', 'marketingdeweb-gift-rules-for-woocommerce' ); ?>" data-action="mdwgr_search_products" data-minimum_input_length="2">
						<?php if ( $trigger_id ) : $p = wc_get_product( $trigger_id ); ?>
							<?php if ( $p ) : ?>
								<option value="<?php echo esc_attr( $trigger_id ); ?>" selected="selected"><?php echo wp_kses_post( $p->get_formatted_name() ); ?></option>
							<?php endif; ?>
						<?php endif; ?>
					</select>
				</td>
			</tr>
			<tr class="mdwgr-row-buy_x_get_y">
				<th><label for="mdwgr_trigger_qty"><?php esc_html_e( 'Required quantity', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></label></th>
				<td><input type="number" min="1" id="mdwgr_trigger_qty" name="mdwgr_trigger_qty" value="<?php echo esc_attr( $trigger_qty ); ?>" style="width:80px;" /></td>
			</tr>
			<tr class="mdwgr-row-cart_qty mdwgr-row-category_qty">
				<th><label for="mdwgr_condition_min_qty"><?php esc_html_e( 'Minimum purchased units', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></label></th>
				<td><input type="number" min="1" id="mdwgr_condition_min_qty" name="mdwgr_condition_min_qty" value="<?php echo esc_attr( $min_qty ); ?>" style="width:80px;" /></td>
			</tr>
			<tr class="mdwgr-row-category_qty"><td colspan="2"><p class="description"><?php esc_html_e( 'Counts units from the category and all its subcategories, whether from the same product or different products. Excludes gifts. Enable “Repeat for each group of units” to multiply gifts for each complete group.', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></p></td></tr>
		</table>
		<?php
	}

	public function render_gift_box( $post ) {
		$gift_products = array_filter( (array) get_post_meta( $post->ID, '_mdwgr_gift_products', true ) );
		$qty           = $this->meta( $post->ID, '_mdwgr_gift_qty', 1 );
		$mode          = $this->meta( $post->ID, '_mdwgr_gift_mode', 'auto' );
		$removable     = $this->meta( $post->ID, '_mdwgr_removable', 'yes' );
		$no_shipping   = $this->meta( $post->ID, '_mdwgr_no_shipping', '' );
		?>
		<table class="form-table">
			<tr>
				<th><label for="mdwgr_gift_products"><?php esc_html_e( 'Gift products', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></label></th>
				<td>
					<select id="mdwgr_gift_products" name="mdwgr_gift_products[]" multiple="multiple" class="wc-product-search" style="width:50%;" data-placeholder="<?php esc_attr_e( 'Search for a product…', 'marketingdeweb-gift-rules-for-woocommerce' ); ?>" data-action="mdwgr_search_products" data-minimum_input_length="2">
						<?php foreach ( $gift_products as $pid ) : $p = wc_get_product( $pid ); ?>
							<?php if ( $p ) : ?>
								<option value="<?php echo esc_attr( $pid ); ?>" selected="selected"><?php echo wp_kses_post( $p->get_formatted_name() ); ?></option>
							<?php endif; ?>
						<?php endforeach; ?>
					</select>
				</td>
			</tr>
			<tr>
				<th><label for="mdwgr_gift_qty"><?php esc_html_e( 'Quantity', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></label></th>
				<td><input type="number" min="1" id="mdwgr_gift_qty" name="mdwgr_gift_qty" value="<?php echo esc_attr( $qty ); ?>" style="width:80px;" /></td>
			</tr>
            <tr>
                <th><?php esc_html_e( 'Repetition', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></th>
                <td>
                    <label><input type="checkbox" name="mdwgr_repeat_groups" value="yes" <?php checked( $this->meta( $post->ID, '_mdwgr_repeat_groups', 'no' ), 'yes' ); ?> /> <?php esc_html_e( 'Repeat for each group of units', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></label>
                    <p class="description"><?php esc_html_e( 'Only applies to quantity-based or specific-product conditions. With a minimum of 2 and a gift quantity of 1: 2 products give 1 gift; 4 give 2; 6 give 3. With 3 products, the customer still receives 1 gift. Does not apply to minimum spending conditions.', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></p>
                    <p class="description"><?php esc_html_e( 'The gift quantity is recalculated when purchased quantities increase or decrease. Each automatic gift is multiplied; when the customer chooses a gift, only that gift is multiplied. The order limit still counts orders, not gifted units.', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></p>
                </td>
            </tr>
			<tr>
				<th><label for="mdwgr_gift_mode"><?php esc_html_e( 'How to add the gift', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></label></th>
				<td>
					<select id="mdwgr_gift_mode" name="mdwgr_gift_mode">
						<option value="auto" <?php selected( $mode, 'auto' ); ?>><?php esc_html_e( 'Automatically', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></option>
						<option value="choice" <?php selected( $mode, 'choice' ); ?>><?php esc_html_e( 'The customer chooses (if there are several)', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></option>
					</select>
				</td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Options', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></th>
				<td>
					<label><input type="checkbox" name="mdwgr_removable" value="yes" <?php checked( $removable, 'yes' ); ?> /> <?php esc_html_e( 'The customer can remove the gift from the cart', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></label><br />
					<label><input type="checkbox" name="mdwgr_no_shipping" value="yes" <?php checked( $no_shipping, 'yes' ); ?> /> <?php esc_html_e( 'Exclude the gift from shipping charges', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></label>
				</td>
			</tr>
		</table>
		<?php
	}

	public function render_restrictions_box( $post ) {
		$priority       = $this->meta( $post->ID, '_mdwgr_priority', 10 );
		$max_orders     = $this->meta( $post->ID, '_mdwgr_max_orders', '' );
		$start_date     = $this->meta( $post->ID, '_mdwgr_start_date', '' );
		$end_date       = $this->meta( $post->ID, '_mdwgr_end_date', '' );
		$new_only       = $this->meta( $post->ID, '_mdwgr_new_customers_only', '' );
		$exclude_coupon = $this->meta( $post->ID, '_mdwgr_exclude_if_coupon', '' );
		?>
		<table class="form-table">
			<tr>
				<th><label for="mdwgr_priority"><?php esc_html_e( 'Priority', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></label></th>
				<td><input type="number" id="mdwgr_priority" name="mdwgr_priority" value="<?php echo esc_attr( $priority ); ?>" style="width:80px;" />
					<p class="description"><?php esc_html_e( 'A lower number wins if multiple rules grant the same product; different gift products can be combined.', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></p>
				</td>
			</tr>
			<tr>
				<th><label for="mdwgr_max_orders"><?php esc_html_e( 'Maximum reserved orders with this gift', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></label></th>
				<td><input type="number" min="0" id="mdwgr_max_orders" name="mdwgr_max_orders" value="<?php echo esc_attr( $max_orders ); ?>" style="width:100px;" placeholder="<?php esc_attr_e( 'Unlimited', 'marketingdeweb-gift-rules-for-woocommerce' ); ?>" /><p class="description"><?php esc_html_e( 'Leave blank or enter 0 for unlimited orders.', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></p></td>
			</tr>
			<tr>
				<th><label for="mdwgr_start_date"><?php esc_html_e( 'Starts', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></label></th>
				<td><input type="date" id="mdwgr_start_date" name="mdwgr_start_date" value="<?php echo esc_attr( $start_date ); ?>" /></td>
			</tr>
			<tr>
				<th><label for="mdwgr_end_date"><?php esc_html_e( 'Ends', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></label></th>
				<td><input type="date" id="mdwgr_end_date" name="mdwgr_end_date" value="<?php echo esc_attr( $end_date ); ?>" /></td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Customers', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></th>
				<td>
					<label><input type="checkbox" name="mdwgr_new_customers_only" value="yes" <?php checked( $new_only, 'yes' ); ?> /> <?php esc_html_e( 'New customers only', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></label><br />
					<label><input type="checkbox" name="mdwgr_exclude_if_coupon" value="yes" <?php checked( $exclude_coupon, 'yes' ); ?> /> <?php esc_html_e( 'Do not apply if the order already uses a coupon', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></label>
				</td>
			</tr>
		</table>
		<?php
	}

	public function render_messages_box( $post ) {
		$show_progress  = $this->meta( $post->ID, '_mdwgr_show_progress', 'yes' );
		$progress_text  = $this->meta( $post->ID, '_mdwgr_progress_text', __( 'Spend {remaining} more to receive {gift} as a gift', 'marketingdeweb-gift-rules-for-woocommerce' ) );
		$success_text   = $this->meta( $post->ID, '_mdwgr_success_text', __( 'Congratulations! We have added {gift} as a gift to your order.', 'marketingdeweb-gift-rules-for-woocommerce' ) );
		?>
		<table class="form-table">
			<tr>
				<th><?php esc_html_e( 'Progress bar', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></th>
				<td><label><input type="checkbox" name="mdwgr_show_progress" value="yes" <?php checked( $show_progress, 'yes' ); ?> /> <?php esc_html_e( 'Show in the cart and checkout', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></label></td>
			</tr>
			<tr>
				<th><label for="mdwgr_progress_text"><?php esc_html_e( 'Message before reaching the minimum', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></label></th>
				<td>
					<input type="text" id="mdwgr_progress_text" name="mdwgr_progress_text" value="<?php echo esc_attr( $progress_text ); ?>" class="large-text" />
					<p class="description"><?php esc_html_e( 'You can use: {remaining}, {gift}, {minimum}, {category}', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></p>
                    <p class="description"><?php esc_html_e( 'Examples to copy and paste:', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></p>
                    <p><strong><?php esc_html_e( 'By amount:', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></strong><br><code><?php esc_html_e( 'Spend {remaining} more on products to receive {gift} as a gift. The minimum is {minimum}, excluding shipping.', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></code></p>
                    <p><strong><?php esc_html_e( 'By category quantity:', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></strong><br><code><?php esc_html_e( 'Add {remaining} units from {category} and receive {gift} as a gift.', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></code></p>
                    <p><strong><?php esc_html_e( 'By product quantity:', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></strong><br><code><?php esc_html_e( 'Add {remaining} more units of the promotional products to receive {gift} as a gift.', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></code></p>
				</td>
			</tr>
			<tr>
				<th><label for="mdwgr_success_text"><?php esc_html_e( 'Message when the gift is added', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></label></th>
				<td><input type="text" id="mdwgr_success_text" name="mdwgr_success_text" value="<?php echo esc_attr( $success_text ); ?>" class="large-text" />
                    <p class="description"><?php esc_html_e( 'You can use: {gift}, {quantity}. Example to copy and paste:', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></p>
                    <p><code><?php esc_html_e( 'Congratulations! We have added {gift} to your cart for free. Enjoy!', 'marketingdeweb-gift-rules-for-woocommerce' ); ?></code></p>
                </td>
			</tr>
		</table>
		<?php
	}

	public function render_status_box( $post ) {
		$active = get_post_status( $post->ID ) === 'publish';
		?>
		<p>
			<label>
				<input type="checkbox" name="mdwgr_rule_active" value="yes" <?php checked( $active, true ); ?> />
				<?php esc_html_e( 'Rule active', 'marketingdeweb-gift-rules-for-woocommerce' ); ?>
			</label>
		</p>
		<?php submit_button( __( 'Save rule', 'marketingdeweb-gift-rules-for-woocommerce' ), 'primary', 'publish', false ); ?>
		<?php
	}

    public static function decimal( $value ) {
        $value = trim( (string) $value );
        if ( false !== strpos( $value, ',' ) && false === strpos( $value, '.' ) ) { $value = str_replace( ',', '.', $value ); }
        return wc_format_decimal( $value, wc_get_price_decimals() );
    }
    public static function validate_input() {
        check_admin_referer( 'mdwgr_save_rule_' . absint( $_POST['rule_id'] ?? 0 ), 'mdwgr_rule_nonce' );
        $input = map_deep( wp_unslash( $_POST ), 'sanitize_text_field' );
        $type = sanitize_key( $input['mdwgr_condition_type'] ?? '' );
        $errors = array();
        if ( ! in_array( $type, array( 'cart_subtotal', 'category', 'category_qty', 'cart_qty', 'buy_x_get_y' ), true ) ) { $errors[] = __( 'Invalid condition type.', 'marketingdeweb-gift-rules-for-woocommerce' ); }
        if ( in_array( $type, array( 'cart_subtotal', 'category' ), true ) && (float) self::decimal( $input['mdwgr_condition_min'] ?? '' ) <= 0 ) { $errors[] = __( 'The minimum amount must be greater than zero.', 'marketingdeweb-gift-rules-for-woocommerce' ); }
        if ( in_array( $type, array( 'category', 'category_qty' ), true ) && ! term_exists( absint( $input['mdwgr_condition_category'] ?? 0 ), 'product_cat' ) ) { $errors[] = __( 'Select a valid category.', 'marketingdeweb-gift-rules-for-woocommerce' ); }
        if ( 'buy_x_get_y' === $type && ( ! wc_get_product( absint( $input['mdwgr_trigger_product'] ?? 0 ) ) || (int) ( $input['mdwgr_trigger_qty'] ?? 0 ) < 1 ) ) { $errors[] = __( 'Select a product and a positive quantity.', 'marketingdeweb-gift-rules-for-woocommerce' ); }
        if ( in_array( $type, array( 'cart_qty', 'category_qty' ), true ) && (int) ( $input['mdwgr_condition_min_qty'] ?? 0 ) < 1 ) { $errors[] = __( 'The minimum quantity must be positive.', 'marketingdeweb-gift-rules-for-woocommerce' ); }
        if ( 'category_qty' === $type && ! preg_match( '/^[1-9][0-9]*$/D', (string) ( $input['mdwgr_condition_min_qty'] ?? '' ) ) ) { $errors[] = __( 'The category quantity must be a positive whole number.', 'marketingdeweb-gift-rules-for-woocommerce' ); }
        if ( ! in_array( $input['mdwgr_gift_mode'] ?? '', array( 'auto', 'choice' ), true ) || (int) ( $input['mdwgr_gift_qty'] ?? 0 ) < 1 ) { $errors[] = __( 'Invalid gift mode or quantity.', 'marketingdeweb-gift-rules-for-woocommerce' ); }
        if ( ! in_array( $input['mdwgr_condition_calc_on'] ?? 'subtotal', array( 'subtotal', 'total' ), true ) ) { $errors[] = __( 'Invalid calculation basis.', 'marketingdeweb-gift-rules-for-woocommerce' ); }
        $products = array_filter( array_map( 'absint', (array) ( $input['mdwgr_gift_products'] ?? array() ) ) );
        if ( ! $products ) { $errors[] = __( 'Select at least one gift product.', 'marketingdeweb-gift-rules-for-woocommerce' ); }
        foreach ( $products as $id ) { $p = wc_get_product( $id ); if ( ! $p || ! $p->is_type( array( 'simple', 'variation' ) ) ) { $errors[] = __( 'Choose a simple product or a specific variation.', 'marketingdeweb-gift-rules-for-woocommerce' ); } }
        foreach ( array( 'mdwgr_start_date', 'mdwgr_end_date' ) as $field ) {
            $value = sanitize_text_field( $input[ $field ] ?? '' );
            if ( $value && ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $value, $parts ) || ! checkdate( (int) $parts[2], (int) $parts[3], (int) $parts[1] ) ) ) { $errors[] = __( 'Invalid date.', 'marketingdeweb-gift-rules-for-woocommerce' ); }
        }
        if ( ! empty( $input['mdwgr_start_date'] ) && ! empty( $input['mdwgr_end_date'] ) && $input['mdwgr_start_date'] > $input['mdwgr_end_date'] ) { $errors[] = __( 'The end date must be on or after the start date.', 'marketingdeweb-gift-rules-for-woocommerce' ); }
        if ( $errors ) { wp_die( esc_html( implode( ' ', array_unique( $errors ) ) ), '', array( 'back_link' => true ) ); }
    }
	public function save( $post_id ) {
		if ( ! isset( $_POST['mdwgr_rule_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['mdwgr_rule_nonce'] ) ), 'mdwgr_save_rule_' . absint( $_POST['rule_id'] ?? 0 ) ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

        if ( ! current_user_can( 'manage_woocommerce' ) || ! current_user_can( 'edit_post', $post_id ) || self::POST_TYPE !== get_post_type( $post_id ) ) { return; }
        self::validate_input();
		$fields_text = array(
			'_mdwgr_condition_type'     => 'mdwgr_condition_type',
			'_mdwgr_condition_calc_on'  => 'mdwgr_condition_calc_on',
			'_mdwgr_condition_min'      => 'mdwgr_condition_min',
			'_mdwgr_condition_category' => 'mdwgr_condition_category',
			'_mdwgr_trigger_product'    => 'mdwgr_trigger_product',
			'_mdwgr_trigger_qty'        => 'mdwgr_trigger_qty',
			'_mdwgr_condition_min_qty'  => 'mdwgr_condition_min_qty',
			'_mdwgr_gift_qty'           => 'mdwgr_gift_qty',
			'_mdwgr_gift_mode'          => 'mdwgr_gift_mode',
			'_mdwgr_priority'           => 'mdwgr_priority',
			'_mdwgr_max_orders'         => 'mdwgr_max_orders',
			'_mdwgr_start_date'         => 'mdwgr_start_date',
			'_mdwgr_end_date'           => 'mdwgr_end_date',
			'_mdwgr_progress_text'      => 'mdwgr_progress_text',
			'_mdwgr_success_text'       => 'mdwgr_success_text',
		);

		foreach ( $fields_text as $meta_key => $post_key ) {
			if ( isset( $_POST[ $post_key ] ) ) {
				$value = sanitize_text_field( wp_unslash( $_POST[ $post_key ] ) );
                if ( 'mdwgr_condition_min' === $post_key ) { $value = self::decimal( $value ); }
                elseif ( in_array( $post_key, array( 'mdwgr_condition_category', 'mdwgr_trigger_product', 'mdwgr_trigger_qty', 'mdwgr_condition_min_qty', 'mdwgr_gift_qty', 'mdwgr_max_orders' ), true ) ) { $value = absint( $value ); }
                elseif ( 'mdwgr_priority' === $post_key ) { $value = (int) $value; }
                update_post_meta( $post_id, $meta_key, $value );
			}
		}

		$gift_products = isset( $_POST['mdwgr_gift_products'] ) ? array_map( 'absint', (array) $_POST['mdwgr_gift_products'] ) : array();
		update_post_meta( $post_id, '_mdwgr_gift_products', array_filter( $gift_products ) );

		$checkboxes = array( '_mdwgr_removable', '_mdwgr_no_shipping', '_mdwgr_new_customers_only', '_mdwgr_exclude_if_coupon', '_mdwgr_show_progress', '_mdwgr_repeat_groups' );
		$post_keys  = array( 'mdwgr_removable', 'mdwgr_no_shipping', 'mdwgr_new_customers_only', 'mdwgr_exclude_if_coupon', 'mdwgr_show_progress', 'mdwgr_repeat_groups' );
		foreach ( $checkboxes as $i => $meta_key ) {
			update_post_meta( $post_id, $meta_key, isset( $_POST[ $post_keys[ $i ] ] ) ? 'yes' : 'no' );
		}

		$status = isset( $_POST['mdwgr_rule_active'] ) ? 'publish' : 'draft';

		wp_update_post(
			array(
				'ID'          => $post_id,
				'post_status' => $status,
			)
		);

	}

	public function columns( $columns ) {
		return array(
			'cb'        => $columns['cb'],
			'title'     => __( 'Rule', 'marketingdeweb-gift-rules-for-woocommerce' ),
			'condition' => __( 'Condition', 'marketingdeweb-gift-rules-for-woocommerce' ),
			'gift'      => __( 'Gift', 'marketingdeweb-gift-rules-for-woocommerce' ),
			'status'    => __( 'Status', 'marketingdeweb-gift-rules-for-woocommerce' ),
		);
	}

	public function column_content( $column, $post_id ) {
		if ( 'condition' === $column ) {
			echo esc_html( MDW_Coupons_Gifts_Gift_Rules_Engine::describe_condition( $post_id ) );
		} elseif ( 'gift' === $column ) {
			echo esc_html( MDW_Coupons_Gifts_Gift_Rules_Engine::describe_gift( $post_id ) );
		} elseif ( 'status' === $column ) {
			echo 'publish' === get_post_status( $post_id ) ? esc_html__( 'Active', 'marketingdeweb-gift-rules-for-woocommerce' ) : esc_html__( 'Paused', 'marketingdeweb-gift-rules-for-woocommerce' );
		}
	}

	public function row_actions( $actions, $post ) {
		if ( self::POST_TYPE === $post->post_type ) {
			$actions = array(
				'edit'   => $actions['edit'] ?? '',
				'trash'  => $actions['trash'] ?? '',
			);
		}
		return $actions;
	}
}
