<?php
/**
 * WooCommerce cart REST fallback used by the React storefront.
 *
 * The optional Zellij Square Metre Quantity plugin registers the same routes
 * with extra measurement logic. When it is active, that implementation wins.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function zellij_theme_cart_load() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		return new WP_Error( 'woocommerce_required', 'WooCommerce is not active.', array( 'status' => 503 ) );
	}

	if ( function_exists( 'wc_load_cart' ) && ( ! WC()->cart || ! WC()->session ) ) {
		wc_load_cart();
	}

	if ( ! WC()->cart ) {
		return new WP_Error( 'cart_unavailable', 'The cart is unavailable.', array( 'status' => 503 ) );
	}

	// WooCommerce lazily restores a guest cart from the session cookie.
	WC()->cart->get_cart();
	return WC()->cart;
}

function zellij_theme_cart_variation_label( $variation, $product = null ) {
	if ( ! is_array( $variation ) || empty( $variation ) ) {
		return '';
	}

	$parts = array();
	foreach ( $variation as $attribute => $value ) {
		$taxonomy = str_replace( 'attribute_', '', $attribute );
		$label    = wc_attribute_label( $taxonomy, $product );
		$term     = taxonomy_exists( $taxonomy ) ? get_term_by( 'slug', $value, $taxonomy ) : false;
		$parts[]  = sprintf( '%s: %s', $label, $term ? $term->name : $value );
	}

	return implode( ', ', $parts );
}

function zellij_theme_cart_payload() {
	$cart = zellij_theme_cart_load();
	if ( is_wp_error( $cart ) ) {
		return $cart;
	}

	$cart->calculate_totals();
	$cart->set_session();
	if ( WC()->session ) {
		WC()->session->set_customer_session_cookie( true );
	}
	$items = array();
	foreach ( $cart->get_cart() as $key => $cart_item ) {
		$product = $cart_item['data'] ?? null;
		if ( ! $product instanceof WC_Product ) {
			continue;
		}

		$parent   = $product->get_parent_id() ? wc_get_product( $product->get_parent_id() ) : $product;
		$parent   = $parent instanceof WC_Product ? $parent : $product;
		$image_id = $product->get_image_id() ?: $parent->get_image_id();
		$image    = $image_id ? wp_get_attachment_image_url( $image_id, 'woocommerce_thumbnail' ) : wc_placeholder_img_src();
		$quantity = max( 1, (int) $cart_item['quantity'] );
		$line_total = (float) $cart_item['line_total'];
		$items[]  = array(
			'cart_key'        => $key,
			'product_id'      => (int) ( $cart_item['product_id'] ?? 0 ),
			'variation_id'    => (int) ( $cart_item['variation_id'] ?? 0 ),
			'slug'            => $parent->get_slug(),
			'name'            => html_entity_decode( $parent->get_name(), ENT_QUOTES | ENT_HTML5, 'UTF-8' ),
			'image'           => $image ?: '',
			'image_alt'       => $image_id ? (string) get_post_meta( $image_id, '_wp_attachment_image_alt', true ) : $parent->get_name(),
			'unit'            => ! empty( $cart_item['zellij_theme_is_sample'] ) ? 'sample tile' : ( $parent->get_meta( '_zellij_unit', true ) ?: 'per item' ),
			'unit_price'      => $line_total / $quantity,
			'line_total'      => $line_total,
			'quantity'        => $quantity,
			'variation_summary' => ! empty( $cart_item['zellij_theme_variant_summary'] ) ? sanitize_text_field( $cart_item['zellij_theme_variant_summary'] ) : zellij_theme_cart_variation_label( $cart_item['variation'] ?? array(), $product ),
			'is_sample'       => ! empty( $cart_item['zellij_theme_is_sample'] ),
			'square_metres'   => null,
			'price_per_sqm'   => null,
		);
	}

	return array(
		'items'          => $items,
		'count'          => (int) $cart->get_cart_contents_count(),
		'is_empty'       => $cart->is_empty(),
		'subtotal'       => (float) $cart->get_subtotal(),
		'subtotal_html'  => $cart->get_cart_subtotal(),
		'total'          => (float) $cart->get_total( 'edit' ),
		'total_html'     => $cart->get_total(),
		'cart_url'       => wc_get_cart_url(),
		'checkout_url'   => wc_get_checkout_url(),
		'currency'       => get_woocommerce_currency(),
	);
}

function zellij_theme_cart_response() {
	$payload = zellij_theme_cart_payload();
	return is_wp_error( $payload ) ? $payload : rest_ensure_response( $payload );
}

function zellij_theme_cart_add( WP_REST_Request $request ) {
	$cart = zellij_theme_cart_load();
	if ( is_wp_error( $cart ) ) {
		return $cart;
	}

	$product_id   = absint( $request->get_param( 'product_id' ) );
	$variation_id = absint( $request->get_param( 'variation_id' ) );
	$quantity     = max( 1, absint( $request->get_param( 'quantity' ) ?: 1 ) );
	$variation    = $request->get_param( 'variation' );
	$variation    = is_array( $variation ) ? array_map( 'sanitize_text_field', $variation ) : array();
	$product      = wc_get_product( $variation_id ?: $product_id );

	if ( ! $product || ! $product->is_purchasable() ) {
		return new WP_Error( 'invalid_product', 'This product cannot be purchased.', array( 'status' => 400 ) );
	}
	if ( ! $product->is_in_stock() ) {
		return new WP_Error( 'out_of_stock', 'This product is out of stock.', array( 'status' => 400 ) );
	}
	if ( $product->is_type( 'variable' ) && ! $variation_id ) {
		return new WP_Error( 'variation_required', 'Please choose product options.', array( 'status' => 400 ) );
	}

	$cart_item_data = array();
	$variant_summary = sanitize_text_field( (string) $request->get_param( 'variant_summary' ) );
	if ( $variant_summary ) {
		$cart_item_data['zellij_theme_variant_summary'] = $variant_summary;
	}
	if ( rest_sanitize_boolean( $request->get_param( 'is_sample' ) ) ) {
		$parent = wc_get_product( $product_id );
		$sample_price = $parent ? (float) $parent->get_meta( '_zellij_sample_price', true ) : 0;
		if ( $sample_price <= 0 ) {
			return new WP_Error( 'sample_unavailable', 'A sample is not available for this product.', array( 'status' => 400 ) );
		}
		$cart_item_data['zellij_theme_is_sample'] = true;
		$cart_item_data['zellij_theme_unit_price'] = $sample_price;
	}

	$added = $cart->add_to_cart( $product_id, $quantity, $variation_id, $variation, $cart_item_data );
	if ( ! $added ) {
		return new WP_Error( 'add_failed', 'The product could not be added to the cart.', array( 'status' => 400 ) );
	}

	$cart->calculate_totals();
	return zellij_theme_cart_response();
}

function zellij_theme_cart_update( WP_REST_Request $request ) {
	$cart = zellij_theme_cart_load();
	if ( is_wp_error( $cart ) ) {
		return $cart;
	}
	$key      = wc_clean( $request->get_param( 'cart_key' ) ?: $request->get_param( 'key' ) );
	$quantity = max( 0, absint( $request->get_param( 'quantity' ) ) );
	if ( ! isset( $cart->cart_contents[ $key ] ) ) {
		return new WP_Error( 'invalid_cart_item', 'The cart item was not found.', array( 'status' => 404 ) );
	}
	$cart->set_quantity( $key, $quantity, true );
	return zellij_theme_cart_response();
}

function zellij_theme_cart_remove( WP_REST_Request $request ) {
	$cart = zellij_theme_cart_load();
	if ( is_wp_error( $cart ) ) {
		return $cart;
	}
	$key = wc_clean( $request->get_param( 'cart_key' ) ?: $request->get_param( 'key' ) );
	if ( ! $cart->remove_cart_item( $key ) ) {
		return new WP_Error( 'invalid_cart_item', 'The cart item was not found.', array( 'status' => 404 ) );
	}
	return zellij_theme_cart_response();
}

function zellij_theme_cart_clear() {
	$cart = zellij_theme_cart_load();
	if ( is_wp_error( $cart ) ) {
		return $cart;
	}
	$cart->empty_cart();
	return zellij_theme_cart_response();
}

function zellij_theme_cart_register_routes() {
	if ( function_exists( 'zellij_sqm_register_rest_routes' ) ) {
		return;
	}

	register_rest_route( 'zellij/v1', '/cart', array(
		'methods'             => WP_REST_Server::READABLE,
		'callback'            => 'zellij_theme_cart_response',
		'permission_callback' => '__return_true',
	) );
	register_rest_route( 'zellij/v1', '/cart/add', array(
		'methods'             => WP_REST_Server::CREATABLE,
		'callback'            => 'zellij_theme_cart_add',
		'permission_callback' => '__return_true',
	) );
	register_rest_route( 'zellij/v1', '/cart/update', array(
		'methods'             => WP_REST_Server::CREATABLE,
		'callback'            => 'zellij_theme_cart_update',
		'permission_callback' => '__return_true',
	) );
	register_rest_route( 'zellij/v1', '/cart/remove', array(
		'methods'             => WP_REST_Server::CREATABLE,
		'callback'            => 'zellij_theme_cart_remove',
		'permission_callback' => '__return_true',
	) );
	register_rest_route( 'zellij/v1', '/cart/clear', array(
		'methods'             => WP_REST_Server::CREATABLE,
		'callback'            => 'zellij_theme_cart_clear',
		'permission_callback' => '__return_true',
	) );
}
add_action( 'rest_api_init', 'zellij_theme_cart_register_routes', 20 );

function zellij_theme_cart_no_cache( $served, $result, $request ) {
	if ( 0 === strpos( $request->get_route(), '/zellij/v1/cart' ) ) {
		nocache_headers();
	}
	return $served;
}
add_filter( 'rest_pre_serve_request', 'zellij_theme_cart_no_cache', 10, 3 );

function zellij_theme_cart_apply_custom_prices( $cart ) {
	if ( is_admin() && ! wp_doing_ajax() ) {
		return;
	}
	foreach ( $cart->get_cart() as $cart_item ) {
		if ( ! empty( $cart_item['zellij_theme_is_sample'] ) && isset( $cart_item['zellij_theme_unit_price'] ) ) {
			$cart_item['data']->set_price( (float) $cart_item['zellij_theme_unit_price'] );
		}
	}
}
add_action( 'woocommerce_before_calculate_totals', 'zellij_theme_cart_apply_custom_prices' );
