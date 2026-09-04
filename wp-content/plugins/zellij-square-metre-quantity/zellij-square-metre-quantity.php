<?php
/**
 * Plugin Name: Zellij Square Metre Quantity
 * Description: Per-product m² quantity options with WooCommerce cart and order pricing.
 * Version: 1.0.0
 * Author: Ait Manos
 * Requires Plugins: woocommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'ZELLIJ_SQM_VERSION', '1.0.0' );
define( 'ZELLIJ_SQM_FILE', __FILE__ );

function zellij_sqm_default_options( $minimum = 1, $maximum = 20 ) {
	$minimum = max( 1, absint( $minimum ) );
	$maximum = max( $minimum, min( 999, absint( $maximum ) ) );
	return range( $minimum, min( $maximum, $minimum + 99 ) );
}

function zellij_sqm_get_product_config( $product_id ) {
	$product_id = absint( $product_id );
	$minimum = max( 1, absint( get_post_meta( $product_id, '_zellij_sqm_min', true ) ?: 1 ) );
	$maximum = max( $minimum, absint( get_post_meta( $product_id, '_zellij_sqm_max', true ) ?: 20 ) );
	$options = get_post_meta( $product_id, '_zellij_sqm_options', true );
	$options = is_array( $options ) ? $options : array();
	$options = array_values(
		array_unique(
			array_filter(
				array_map( 'absint', $options ),
				function ( $value ) use ( $minimum, $maximum ) {
					return $value >= $minimum && $value <= $maximum;
				}
			)
		)
	);
	if ( ! $options ) {
		$options = zellij_sqm_default_options( $minimum, $maximum );
	}

	return array(
		'enabled' => 'yes' === get_post_meta( $product_id, '_zellij_sqm_enabled', true ),
		'min'     => $minimum,
		'max'     => $maximum,
		'options' => array_slice( $options, 0, 100 ),
	);
}

function zellij_sqm_validate_quantity( $product_id, $quantity ) {
	$config = zellij_sqm_get_product_config( $product_id );
	$quantity = absint( $quantity );
	if ( ! $config['enabled'] ) {
		return 0;
	}
	return in_array( $quantity, $config['options'], true ) ? $quantity : 0;
}

function zellij_sqm_get_price_per_sqm( $product ) {
	if ( ! $product instanceof WC_Product ) {
		$product = wc_get_product( $product );
	}
	return $product ? (float) $product->get_price( 'edit' ) : 0.0;
}

function zellij_sqm_product_data_tab( $tabs ) {
	$tabs['zellij_sqm'] = array(
		'label'    => 'Quantity Options (m²)',
		'target'   => 'zellij_sqm_product_data',
		'class'    => array( 'show_if_simple', 'show_if_variable' ),
		'priority' => 65,
	);
	return $tabs;
}
add_filter( 'woocommerce_product_data_tabs', 'zellij_sqm_product_data_tab' );

function zellij_sqm_product_data_panel() {
	global $post;
	$config = zellij_sqm_get_product_config( $post ? $post->ID : 0 );
	?>
	<div id="zellij_sqm_product_data" class="panel woocommerce_options_panel hidden">
		<div class="options_group">
			<?php
			woocommerce_wp_checkbox(
				array(
					'id'          => '_zellij_sqm_enabled',
					'label'       => 'Enable m² selector',
					'value'       => $config['enabled'] ? 'yes' : 'no',
					'description' => 'Show selectable square-metre quantities on this product.',
				)
			);
			woocommerce_wp_text_input(
				array(
					'id'                => '_zellij_sqm_min',
					'label'             => 'Minimum m²',
					'type'              => 'number',
					'value'             => $config['min'],
					'custom_attributes' => array( 'min' => '1', 'max' => '999', 'step' => '1' ),
				)
			);
			woocommerce_wp_text_input(
				array(
					'id'                => '_zellij_sqm_max',
					'label'             => 'Maximum m²',
					'type'              => 'number',
					'value'             => $config['max'],
					'custom_attributes' => array( 'min' => '1', 'max' => '999', 'step' => '1' ),
				)
			);
			?>
		</div>
		<div class="options_group zellij-sqm-options-wrap">
			<p class="form-field">
				<label>Available quantities</label>
				<span class="description">Add, remove, and reorder the m² buttons saved for this product.</span>
			</p>
			<div class="zellij-sqm-options" data-next-index="<?php echo esc_attr( count( $config['options'] ) ); ?>">
				<?php foreach ( $config['options'] as $index => $option ) : ?>
					<div class="zellij-sqm-option">
						<span class="dashicons dashicons-menu" aria-hidden="true"></span>
						<input type="number" name="zellij_sqm_options[<?php echo esc_attr( $index ); ?>]" value="<?php echo esc_attr( $option ); ?>" min="1" max="999" step="1" aria-label="Square metre quantity">
						<span>m²</span>
						<button type="button" class="button-link-delete zellij-sqm-remove">Remove</button>
					</div>
				<?php endforeach; ?>
			</div>
			<p class="zellij-sqm-actions">
				<button type="button" class="button zellij-sqm-add">Add quantity</button>
				<button type="button" class="button zellij-sqm-generate">Generate min–max range</button>
			</p>
		</div>
	</div>
	<?php
}
add_action( 'woocommerce_product_data_panels', 'zellij_sqm_product_data_panel' );

function zellij_sqm_save_product_data( $product ) {
	$enabled = isset( $_POST['_zellij_sqm_enabled'] ) ? 'yes' : 'no';
	$minimum = isset( $_POST['_zellij_sqm_min'] ) ? max( 1, absint( wp_unslash( $_POST['_zellij_sqm_min'] ) ) ) : 1;
	$maximum = isset( $_POST['_zellij_sqm_max'] ) ? max( $minimum, min( 999, absint( wp_unslash( $_POST['_zellij_sqm_max'] ) ) ) ) : 20;
	$posted_options = isset( $_POST['zellij_sqm_options'] ) ? (array) wp_unslash( $_POST['zellij_sqm_options'] ) : array();
	$options = array();
	foreach ( $posted_options as $value ) {
		$value = absint( $value );
		if ( $value >= $minimum && $value <= $maximum && ! in_array( $value, $options, true ) ) {
			$options[] = $value;
		}
	}
	if ( ! $options ) {
		$options = zellij_sqm_default_options( $minimum, $maximum );
	}

	$product->update_meta_data( '_zellij_sqm_enabled', $enabled );
	$product->update_meta_data( '_zellij_sqm_min', $minimum );
	$product->update_meta_data( '_zellij_sqm_max', $maximum );
	$product->update_meta_data( '_zellij_sqm_options', array_slice( $options, 0, 100 ) );
}
add_action( 'woocommerce_admin_process_product_object', 'zellij_sqm_save_product_data' );

function zellij_sqm_admin_assets( $hook ) {
	$screen = get_current_screen();
	if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) || ! $screen || 'product' !== $screen->post_type ) {
		return;
	}
	wp_enqueue_style( 'zellij-sqm-admin', plugin_dir_url( __FILE__ ) . 'assets/admin.css', array(), ZELLIJ_SQM_VERSION );
	wp_enqueue_script( 'zellij-sqm-admin', plugin_dir_url( __FILE__ ) . 'assets/admin.js', array( 'jquery', 'jquery-ui-sortable' ), ZELLIJ_SQM_VERSION, true );
}
add_action( 'admin_enqueue_scripts', 'zellij_sqm_admin_assets' );

function zellij_sqm_add_cart_item_data( $cart_item_data, $product_id ) {
	$config = zellij_sqm_get_product_config( $product_id );
	if ( ! $config['enabled'] ) {
		return $cart_item_data;
	}
	$quantity = isset( $_REQUEST['zellij_sqm'] ) ? zellij_sqm_validate_quantity( $product_id, wp_unslash( $_REQUEST['zellij_sqm'] ) ) : 0;
	if ( ! $quantity ) {
		return $cart_item_data;
	}
	$product = wc_get_product( $product_id );
	$cart_item_data['zellij_sqm'] = $quantity;
	$cart_item_data['zellij_price_per_sqm'] = zellij_sqm_get_price_per_sqm( $product );
	return $cart_item_data;
}
add_filter( 'woocommerce_add_cart_item_data', 'zellij_sqm_add_cart_item_data', 10, 2 );

function zellij_sqm_validate_native_add_to_cart( $passed, $product_id ) {
	if ( ! empty( $_REQUEST['_zellij_sqm_validated'] ) ) {
		return $passed;
	}
	$config = zellij_sqm_get_product_config( $product_id );
	if ( $config['enabled'] ) {
		$quantity = isset( $_REQUEST['zellij_sqm'] ) ? zellij_sqm_validate_quantity( $product_id, wp_unslash( $_REQUEST['zellij_sqm'] ) ) : 0;
		if ( ! $quantity ) {
			wc_add_notice( 'Please choose a valid m² quantity.', 'error' );
			return false;
		}
	}
	return $passed;
}
add_filter( 'woocommerce_add_to_cart_validation', 'zellij_sqm_validate_native_add_to_cart', 10, 2 );

function zellij_sqm_apply_cart_prices( $cart ) {
	if ( is_admin() && ! defined( 'DOING_AJAX' ) ) {
		return;
	}
	foreach ( $cart->get_cart() as $cart_item ) {
		if ( ! empty( $cart_item['zellij_is_sample'] ) && isset( $cart_item['zellij_unit_price'] ) ) {
			$cart_item['data']->set_price( (float) $cart_item['zellij_unit_price'] );
		} elseif ( ! empty( $cart_item['zellij_sqm'] ) && isset( $cart_item['zellij_price_per_sqm'] ) ) {
			$cart_item['data']->set_price( (float) $cart_item['zellij_price_per_sqm'] * absint( $cart_item['zellij_sqm'] ) );
		}
	}
}
add_action( 'woocommerce_before_calculate_totals', 'zellij_sqm_apply_cart_prices' );

function zellij_sqm_cart_item_details( $details, $cart_item ) {
	if ( ! empty( $cart_item['zellij_sqm'] ) ) {
		$details[] = array( 'key' => 'Quantity', 'value' => absint( $cart_item['zellij_sqm'] ) . 'm²' );
		$details[] = array( 'key' => 'Price per m²', 'value' => wc_price( (float) $cart_item['zellij_price_per_sqm'] ) );
	}
	return $details;
}
add_filter( 'woocommerce_get_item_data', 'zellij_sqm_cart_item_details', 10, 2 );

function zellij_sqm_add_order_item_meta( $item, $square_metres, $price_per_sqm ) {
	$square_metres = absint( $square_metres );
	$price_per_sqm = (float) $price_per_sqm;
	if ( $square_metres > 0 ) {
		$item->add_meta_data( 'Quantity', $square_metres . 'm²', true );
		$formatted_price = html_entity_decode( wp_strip_all_tags( wc_price( $price_per_sqm ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$item->add_meta_data( 'Price per m²', $formatted_price, true );
		$item->add_meta_data( '_zellij_sqm', $square_metres, true );
		$item->add_meta_data( '_zellij_price_per_sqm', wc_format_decimal( $price_per_sqm ), true );
	}
}

function zellij_sqm_checkout_order_item_meta( $item, $cart_item_key, $values ) {
	if ( ! empty( $values['zellij_sqm'] ) ) {
		zellij_sqm_add_order_item_meta( $item, $values['zellij_sqm'], $values['zellij_price_per_sqm'] );
	}
}
add_action( 'woocommerce_checkout_create_order_line_item', 'zellij_sqm_checkout_order_item_meta', 10, 3 );

function zellij_sqm_load_cart() {
	if ( ! WC()->cart ) {
		wc_load_cart();
	}
	WC()->cart->get_cart();
}

function zellij_sqm_cart_variation_summary( $cart_item, $product ) {
	if ( ! empty( $cart_item['zellij_variant_summary'] ) ) {
		return sanitize_text_field( $cart_item['zellij_variant_summary'] );
	}

	$parts = array();
	foreach ( (array) ( $cart_item['variation'] ?? array() ) as $attribute => $value ) {
		$taxonomy = str_replace( 'attribute_', '', $attribute );
		$label = wc_attribute_label( $taxonomy, $product );
		if ( taxonomy_exists( $taxonomy ) ) {
			$term = get_term_by( 'slug', $value, $taxonomy );
			$value = $term && ! is_wp_error( $term ) ? $term->name : $value;
		}
		$parts[] = $label . ': ' . $value;
	}

	return implode( ' · ', array_filter( $parts ) );
}

function zellij_sqm_cart_item_payload( $key, $cart_item ) {
	$product = $cart_item['data'] ?? null;
	if ( ! $product instanceof WC_Product ) {
		return null;
	}

	$parent = $product->get_parent_id() ? wc_get_product( $product->get_parent_id() ) : $product;
	if ( ! $parent instanceof WC_Product ) {
		$parent = $product;
	}
	$image_id = $product->get_image_id() ?: $parent->get_image_id();
	$image_url = $image_id ? wp_get_attachment_image_url( $image_id, 'woocommerce_thumbnail' ) : '';
	$quantity = max( 1, (int) ( $cart_item['quantity'] ?? 1 ) );
	$line_total = (float) ( $cart_item['line_total'] ?? 0 );

	return array(
		'cart_key'          => (string) $key,
		'product_id'        => (int) $cart_item['product_id'],
		'variation_id'      => (int) ( $cart_item['variation_id'] ?? 0 ),
		'slug'              => $parent->get_slug(),
		'name'              => html_entity_decode( $parent->get_name(), ENT_QUOTES | ENT_HTML5, 'UTF-8' ),
		'image'             => $image_url ?: wc_placeholder_img_src( 'woocommerce_thumbnail' ),
		'image_alt'         => $image_id ? (string) get_post_meta( $image_id, '_wp_attachment_image_alt', true ) : $parent->get_name(),
		'unit'              => ! empty( $cart_item['zellij_is_sample'] ) ? 'sample tile' : ( $parent->get_meta( '_zellij_unit', true ) ?: 'per item' ),
		'unit_price'        => $line_total / $quantity,
		'line_total'        => $line_total,
		'quantity'          => $quantity,
		'variation_summary' => zellij_sqm_cart_variation_summary( $cart_item, $product ),
		'is_sample'         => ! empty( $cart_item['zellij_is_sample'] ),
		'square_metres'     => ! empty( $cart_item['zellij_sqm'] ) ? (int) $cart_item['zellij_sqm'] : null,
		'price_per_sqm'     => isset( $cart_item['zellij_price_per_sqm'] ) ? (float) $cart_item['zellij_price_per_sqm'] : null,
	);
}

function zellij_sqm_cart_response() {
	WC()->cart->calculate_totals();
	WC()->cart->set_session();
	if ( WC()->session ) {
		WC()->session->set_customer_session_cookie( true );
	}
	$items = array();
	foreach ( WC()->cart->get_cart() as $key => $cart_item ) {
		$item = zellij_sqm_cart_item_payload( $key, $cart_item );
		if ( $item ) {
			$items[] = $item;
		}
	}
	return array(
		'count'    => WC()->cart->get_cart_contents_count(),
		'subtotal' => (float) WC()->cart->get_subtotal(),
		'items'    => $items,
	);
}

function zellij_sqm_rest_cart_add( WP_REST_Request $request ) {
	zellij_sqm_load_cart();
	$product_id = absint( $request->get_param( 'product_id' ) );
	$product = wc_get_product( $product_id );
	if ( ! $product || 'publish' !== $product->get_status() ) {
		return new WP_Error( 'zellij_sqm_invalid_product', 'Product not found.', array( 'status' => 404 ) );
	}
	$item_quantity = max( 1, absint( $request->get_param( 'quantity' ) ) );
	$is_sample = rest_sanitize_boolean( $request->get_param( 'is_sample' ) );
	$variation_id = absint( $request->get_param( 'variation_id' ) );
	$variation = array();
	foreach ( (array) $request->get_param( 'variation' ) as $attribute => $value ) {
		$variation[ sanitize_key( $attribute ) ] = wc_clean( $value );
	}
	$priced_product = $product;
	if ( $variation_id ) {
		$variation_product = wc_get_product( $variation_id );
		if ( ! $variation_product instanceof WC_Product_Variation || $variation_product->get_parent_id() !== $product_id ) {
			return new WP_Error( 'zellij_sqm_invalid_variation', 'Please choose a valid product variation.', array( 'status' => 400 ) );
		}
		$priced_product = $variation_product;
	}
	$cart_item_data = array();
	$variant_summary = sanitize_text_field( (string) $request->get_param( 'variant_summary' ) );
	if ( $variant_summary ) {
		$cart_item_data['zellij_variant_summary'] = $variant_summary;
	}
	if ( $is_sample ) {
		$sample_price = (float) $product->get_meta( '_zellij_sample_price', true );
		if ( $sample_price <= 0 ) {
			return new WP_Error( 'zellij_sqm_sample_unavailable', 'A sample is not available for this product.', array( 'status' => 400 ) );
		}
		$cart_item_data['zellij_is_sample'] = true;
		$cart_item_data['zellij_unit_price'] = $sample_price;
	} else {
		$config = zellij_sqm_get_product_config( $product_id );
		if ( $config['enabled'] ) {
			$square_metres = zellij_sqm_validate_quantity( $product_id, $request->get_param( 'square_metres' ) );
			if ( ! $square_metres ) {
				return new WP_Error( 'zellij_sqm_invalid_quantity', 'Please choose a valid m² quantity.', array( 'status' => 400 ) );
			}
			$cart_item_data['zellij_sqm'] = $square_metres;
			$cart_item_data['zellij_price_per_sqm'] = zellij_sqm_get_price_per_sqm( $priced_product );
		}
	}
	$_REQUEST['_zellij_sqm_validated'] = '1';
	$cart_key = WC()->cart->add_to_cart( $product_id, $item_quantity, $variation_id, $variation, $cart_item_data );
	unset( $_REQUEST['_zellij_sqm_validated'] );
	if ( ! $cart_key ) {
		return new WP_Error( 'zellij_sqm_cart_error', 'The product could not be added to the cart.', array( 'status' => 400 ) );
	}
	$response = zellij_sqm_cart_response();
	$response['cart_key'] = $cart_key;
	return $response;
}

function zellij_sqm_rest_cart_update( WP_REST_Request $request ) {
	zellij_sqm_load_cart();
	$key = wc_clean( $request->get_param( 'cart_key' ) );
	$quantity = max( 0, absint( $request->get_param( 'quantity' ) ) );
	if ( ! isset( WC()->cart->cart_contents[ $key ] ) ) {
		return new WP_Error( 'zellij_sqm_cart_item_missing', 'Cart item not found.', array( 'status' => 404 ) );
	}
	WC()->cart->set_quantity( $key, $quantity, true );
	return zellij_sqm_cart_response();
}

function zellij_sqm_rest_cart_remove( WP_REST_Request $request ) {
	zellij_sqm_load_cart();
	$key = wc_clean( $request->get_param( 'cart_key' ) );
	if ( isset( WC()->cart->cart_contents[ $key ] ) ) {
		WC()->cart->remove_cart_item( $key );
	}
	return zellij_sqm_cart_response();
}

function zellij_sqm_rest_cart_clear() {
	zellij_sqm_load_cart();
	WC()->cart->empty_cart();
	return zellij_sqm_cart_response();
}

function zellij_sqm_rest_cart_status() {
	zellij_sqm_load_cart();
	return zellij_sqm_cart_response();
}

function zellij_sqm_register_rest_routes() {
	register_rest_route( 'zellij/v1', '/cart', array( 'methods' => 'GET', 'callback' => 'zellij_sqm_rest_cart_status', 'permission_callback' => '__return_true' ) );
	register_rest_route( 'zellij/v1', '/cart/add', array( 'methods' => 'POST', 'callback' => 'zellij_sqm_rest_cart_add', 'permission_callback' => '__return_true' ) );
	register_rest_route( 'zellij/v1', '/cart/update', array( 'methods' => 'POST', 'callback' => 'zellij_sqm_rest_cart_update', 'permission_callback' => '__return_true' ) );
	register_rest_route( 'zellij/v1', '/cart/remove', array( 'methods' => 'POST', 'callback' => 'zellij_sqm_rest_cart_remove', 'permission_callback' => '__return_true' ) );
	register_rest_route( 'zellij/v1', '/cart/clear', array( 'methods' => 'POST', 'callback' => 'zellij_sqm_rest_cart_clear', 'permission_callback' => '__return_true' ) );
}
add_action( 'rest_api_init', 'zellij_sqm_register_rest_routes' );

function zellij_sqm_rest_cart_no_cache( $response, $server, $request ) {
	if ( str_starts_with( $request->get_route(), '/zellij/v1/cart' ) ) {
		$response->header( 'Cache-Control', 'private, no-cache, no-store, must-revalidate, max-age=0' );
		$response->header( 'Pragma', 'no-cache' );
		$response->header( 'Vary', 'Cookie' );
	}
	return $response;
}
add_filter( 'rest_post_dispatch', 'zellij_sqm_rest_cart_no_cache', 10, 3 );

function zellij_sqm_activate() {
	if ( ! function_exists( 'wc_get_products' ) ) {
		return;
	}
	$product_ids = wc_get_products( array( 'limit' => -1, 'status' => array( 'publish', 'draft', 'private' ), 'return' => 'ids' ) );
	foreach ( $product_ids as $product_id ) {
		if ( '' === get_post_meta( $product_id, '_zellij_sqm_enabled', true ) ) {
			update_post_meta( $product_id, '_zellij_sqm_enabled', 'yes' );
			update_post_meta( $product_id, '_zellij_sqm_min', 1 );
			update_post_meta( $product_id, '_zellij_sqm_max', 20 );
			update_post_meta( $product_id, '_zellij_sqm_options', range( 1, 20 ) );
		}
	}
}
register_activation_hook( __FILE__, 'zellij_sqm_activate' );
