<?php
/**
 * Storefront REST API backed by WooCommerce and native WordPress content.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function zellij_rest_lines( $value ) {
	if ( is_array( $value ) ) {
		return array_values( array_filter( $value ) );
	}
	return array_values( array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', (string) $value ) ) ) );
}

function zellij_rest_json_meta( $post_id, $key ) {
	$value = get_post_meta( $post_id, $key, true );
	if ( is_array( $value ) ) {
		return $value;
	}
	$decoded = json_decode( (string) $value, true );
	return is_array( $decoded ) ? $decoded : array();
}

/**
 * Prepare WooCommerce long descriptions for safe HTML rendering in the app.
 * Entity decoding happens before KSES so encoded markup is still sanitized.
 */
function zellij_rest_product_description_html( $description ) {
	$description = html_entity_decode( (string) $description, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	$description = str_replace( "\xC2\xA0", ' ', $description );

	// Prevent wpautop() from inserting paragraphs inside multiline headings.
	$description = preg_replace_callback(
		'/<(h[1-6])(\s[^>]*)?>(.*?)<\/\1>/is',
		function ( $matches ) {
			$content = preg_replace( '/\s+/u', ' ', trim( $matches[3] ) );
			return '<' . $matches[1] . ( $matches[2] ?? '' ) . '>' . $content . '</' . $matches[1] . '>';
		},
		$description
	);

	// Recover a missing separator in pasted technical dimensions such as 65mmWeight.
	$description = preg_replace(
		'/((?:\d+(?:[.,]\d+)?)\s*(?:mm|cm|kg|g|m²))(?=(?:Weight|Width|Length|Thickness|Height|Depth)\s*:)/iu',
		"$1\n\n",
		$description
	);

	return wp_kses_post( wpautop( trim( $description ) ) );
}

function zellij_rest_image( $attachment_id, $size = 'full' ) {
	$attachment_id = absint( $attachment_id );
	return array(
		'id'  => (string) $attachment_id,
		'url' => $attachment_id ? ( wp_get_attachment_image_url( $attachment_id, $size ) ?: '' ) : '',
		'alt' => $attachment_id ? (string) get_post_meta( $attachment_id, '_wp_attachment_image_alt', true ) : '',
	);
}

function zellij_rest_term_payload( $term, $type, $taxonomy ) {
	$image_id = 'product_cat' === $taxonomy ? get_term_meta( $term->term_id, 'thumbnail_id', true ) : get_term_meta( $term->term_id, '_zellij_image_id', true );
	$image = zellij_rest_image( $image_id );
	return array(
		'id'          => (string) $term->term_id,
		'type'        => $type,
		'slug'        => $term->slug,
		'name'        => html_entity_decode( $term->name, ENT_QUOTES | ENT_HTML5, 'UTF-8' ),
		'url'         => zellij_rest_term_frontend_url( $term, $type, $taxonomy ),
		'description' => $term->description ?: null,
		'image_url'   => $image['url'] ?: null,
		'image_alt'   => $image['alt'] ?: $term->name,
		'hex'         => get_term_meta( $term->term_id, '_zellij_hex', true ) ?: null,
		'featured'    => '1' === get_term_meta( $term->term_id, '_zellij_featured', true ),
		'sort_order'  => (int) get_term_meta( $term->term_id, '_zellij_sort_order', true ),
	);
}

function zellij_rest_term_frontend_url( $term, $type, $taxonomy ) {
	if ( 'product_cat' === $taxonomy ) {
		$base = 'collection' === $type ? '/collections/' : '/category/';
		return $base . rawurlencode( $term->slug );
	}
	if ( 'pa_color' === $taxonomy ) {
		return '/colors/' . rawurlencode( $term->slug );
	}
	if ( 'pa_pattern' === $taxonomy ) {
		return '/patterns/' . rawurlencode( $term->slug );
	}

	$link = get_term_link( $term, $taxonomy );
	return is_wp_error( $link ) ? '/shop' : wp_make_link_relative( $link );
}

function zellij_rest_taxonomies() {
	$items = array();
	$categories = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false ) );
	if ( ! is_wp_error( $categories ) ) {
		foreach ( $categories as $term ) {
			if ( '1' === get_term_meta( $term->term_id, '_zellij_frontend_hidden', true ) ) {
				continue;
			}
			$type = get_term_meta( $term->term_id, '_zellij_frontend_type', true ) ?: 'category';
			$items[] = zellij_rest_term_payload( $term, $type, 'product_cat' );
		}
	}
	foreach ( array( 'color' => 'pa_color', 'pattern' => 'pa_pattern', 'shape' => 'pa_shape', 'finish' => 'pa_finish', 'size' => 'pa_size' ) as $type => $taxonomy ) {
		if ( ! taxonomy_exists( $taxonomy ) ) {
			continue;
		}
		$terms = get_terms( array( 'taxonomy' => $taxonomy, 'hide_empty' => false ) );
		if ( is_wp_error( $terms ) ) {
			continue;
		}
		foreach ( $terms as $term ) {
			$items[] = zellij_rest_term_payload( $term, $type, $taxonomy );
		}
	}
	usort( $items, function ( $a, $b ) { return array( $a['type'], $a['sort_order'], $a['name'] ) <=> array( $b['type'], $b['sort_order'], $b['name'] ); } );
	return $items;
}

function zellij_rest_product_variants( $product ) {
	$stored = $product->get_meta( '_zellij_variant_options', true );
	if ( is_array( $stored ) && $stored ) {
		return array_values( array_map( function ( $variant ) use ( $product ) {
			return array(
				'id'          => (string) ( $variant['id'] ?? wp_generate_uuid4() ),
				'product_id'  => (string) $product->get_id(),
				'option_type' => (string) ( $variant['option_type'] ?? '' ),
				'value'       => (string) ( $variant['value'] ?? '' ),
				'hex'         => ! empty( $variant['hex'] ) ? (string) $variant['hex'] : null,
				'price_delta' => (float) ( $variant['price_delta'] ?? 0 ),
				'stock'       => (int) ( $variant['stock'] ?? 0 ),
				'sort_order'  => (int) ( $variant['sort_order'] ?? 0 ),
			);
		}, $stored ) );
	}

	$out = array();
	foreach ( $product->get_attributes() as $attribute ) {
		if ( ! $attribute->get_variation() || ! $attribute->is_taxonomy() ) {
			continue;
		}
		$taxonomy = $attribute->get_name();
		$label = wc_attribute_label( $taxonomy );
		foreach ( $attribute->get_options() as $position => $term_id ) {
			$term = get_term( $term_id, $taxonomy );
			if ( ! $term || is_wp_error( $term ) ) {
				continue;
			}
			$out[] = array(
				'id' => $product->get_id() . '-' . $taxonomy . '-' . $term->term_id,
				'product_id' => (string) $product->get_id(),
				'option_type' => $label,
				'value' => $term->name,
				'hex' => get_term_meta( $term->term_id, '_zellij_hex', true ) ?: null,
				'price_delta' => 0,
				'stock' => 100,
				'sort_order' => $position,
			);
		}
	}
	return $out;
}

function zellij_rest_woocommerce_variations( $product ) {
	if ( ! $product->is_type( 'variable' ) ) {
		return array();
	}

	$items = array();
	foreach ( $product->get_children() as $variation_id ) {
		$variation = wc_get_product( $variation_id );
		if ( ! $variation instanceof WC_Product_Variation || ! $variation->is_purchasable() ) {
			continue;
		}

		$attributes = array();
		$labels = array();
		foreach ( $variation->get_variation_attributes() as $attribute => $value ) {
			$attribute = sanitize_key( $attribute );
			$value = (string) $value;
			$taxonomy = str_replace( 'attribute_', '', $attribute );
			$display_value = $value;
			if ( taxonomy_exists( $taxonomy ) ) {
				$term = get_term_by( 'slug', $value, $taxonomy );
				$display_value = $term && ! is_wp_error( $term ) ? $term->name : $value;
			}
			$attributes[ $attribute ] = $value;
			$labels[ wc_attribute_label( $taxonomy, $product ) ] = html_entity_decode( $display_value, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		}

		$items[] = array(
			'id'         => (int) $variation->get_id(),
			'attributes' => $attributes,
			'labels'     => $labels,
			'price'      => (float) $variation->get_price(),
			'in_stock'   => $variation->is_in_stock(),
		);
	}

	return $items;
}

function zellij_rest_product_payload( $product, $detail = false ) {
	$featured_id = $product->get_image_id();
	$image_ids = $detail
		? array_values( array_filter( array_merge( array( $featured_id ), $product->get_gallery_image_ids() ) ) )
		: array_values( array_filter( array( $featured_id ) ) );
	$image_size = $detail ? 'full' : 'large';
	$images = array_map( function ( $image_id ) use ( $image_size ) {
		return zellij_rest_image( $image_id, $image_size );
	}, $image_ids );
	$thumbnails = array_map( function ( $image_id ) {
		return zellij_rest_image( $image_id, 'woocommerce_thumbnail' );
	}, $image_ids );
	$relations = array();
	foreach ( $product->get_category_ids() as $term_id ) {
		$relations[] = array( 'taxonomy_id' => (string) $term_id );
	}
	foreach ( $product->get_attributes() as $attribute ) {
		if ( ! $attribute->is_taxonomy() ) {
			continue;
		}
		foreach ( $attribute->get_options() as $term_id ) {
			$relations[] = array( 'taxonomy_id' => (string) $term_id );
		}
	}
	$specs = array();
	if ( $detail ) {
		foreach ( $product->get_attributes() as $attribute ) {
			if ( $attribute->is_taxonomy() ) {
				continue;
			}
			$specs[] = array( 'label' => $attribute->get_name(), 'value' => implode( ', ', $attribute->get_options() ) );
		}
		if ( ! $specs ) {
			$specs = zellij_rest_json_meta( $product->get_id(), '_zellij_specs' );
		}
	}

	$base_price = $product->get_meta( '_zellij_base_price', true );
	if ( '' === $base_price ) {
		$base_price = $product->get_regular_price( 'edit' );
	}
	$sale_price = $product->get_sale_price( 'edit' );
	$stock = $product->get_stock_quantity();
	if ( $detail && null === $stock && $product->is_type( 'variable' ) ) {
		$stock = 0;
		foreach ( $product->get_children() as $variation_id ) {
			$variation = wc_get_product( $variation_id );
			$stock += $variation && null !== $variation->get_stock_quantity() ? (int) $variation->get_stock_quantity() : 0;
		}
	} elseif ( null === $stock ) {
		$stock = $product->is_in_stock() ? 1 : 0;
	}

	$image_srcset = $featured_id ? wp_get_attachment_image_srcset( $featured_id, 'large' ) : false;
	$image_sizes = $featured_id ? wp_get_attachment_image_sizes( $featured_id, 'large' ) : false;
	$sqm_quantity = function_exists( 'zellij_sqm_get_product_config' )
		? zellij_sqm_get_product_config( $product->get_id() )
		: array( 'enabled' => false, 'min' => 1, 'max' => 20, 'options' => array() );

	return array(
		'id'                   => (string) $product->get_id(),
		'slug'                 => $product->get_slug(),
		'name'                 => $product->get_name(),
		'short_description'    => $product->get_short_description() ?: null,
		'description'          => $detail && $product->get_description() ? zellij_rest_product_description_html( $product->get_description() ) : null,
		'price'                => (float) $base_price,
		'sale_price'           => '' === $sale_price ? null : (float) $sale_price,
		'sample_price'         => '' === $product->get_meta( '_zellij_sample_price', true ) ? null : (float) $product->get_meta( '_zellij_sample_price', true ),
		'unit'                 => $product->get_meta( '_zellij_unit', true ) ?: 'per m²',
		'sku'                  => $product->get_sku() ?: null,
		'stock'                => (int) $stock,
		'in_stock'             => $product->is_in_stock(),
		'featured'             => $product->is_featured(),
		'best_seller'          => '1' === $product->get_meta( '_zellij_best_seller', true ) || (int) $product->get_total_sales() > 0,
		'status'               => $product->get_status(),
		'images'               => array_values( array_filter( array_column( $images, 'url' ) ) ),
		'image_alts'           => array_values( array_column( $images, 'alt' ) ),
		'image_thumbnails'     => array_values( array_filter( array_column( $thumbnails, 'url' ) ) ),
		'image_srcset'         => $image_srcset ?: null,
		'image_sizes'          => $image_sizes ?: null,
		'sqm_quantity'         => $sqm_quantity,
		'specs'                => $specs,
		'installation'         => $detail ? ( $product->get_meta( '_zellij_installation', true ) ?: null ) : null,
		'care'                 => $detail ? ( $product->get_meta( '_zellij_care', true ) ?: null ) : null,
		'shipping_info'        => $detail ? ( $product->get_meta( '_zellij_shipping_info', true ) ?: null ) : null,
		'returns_info'         => $detail ? ( $product->get_meta( '_zellij_returns_info', true ) ?: null ) : null,
		'sort_order'           => (int) $product->get_menu_order(),
		'created_at'           => $product->get_date_created() ? $product->get_date_created()->date( DATE_ATOM ) : '',
		'product_taxonomies'   => $relations,
		'product_variants'     => zellij_rest_product_variants( $product ),
		'requires_options'     => $product->is_type( 'variable' ),
		'woocommerce_variations' => $detail ? zellij_rest_woocommerce_variations( $product ) : array(),
	);
}

function zellij_rest_products() {
	if ( ! function_exists( 'wc_get_products' ) ) {
		return array();
	}
	$products = wc_get_products( array( 'status' => 'publish', 'limit' => -1, 'orderby' => 'menu_order', 'order' => 'ASC' ) );
	return array_map( 'zellij_rest_product_payload', $products );
}

function zellij_rest_catalog() {
	return array(
		'products'   => zellij_rest_products(),
		'taxonomies' => zellij_rest_taxonomies(),
	);
}

function zellij_rest_product( WP_REST_Request $request ) {
	$posts = get_posts( array( 'post_type' => 'product', 'post_status' => 'publish', 'name' => sanitize_title( $request['slug'] ), 'posts_per_page' => 1, 'fields' => 'ids' ) );
	if ( ! $posts ) {
		return new WP_Error( 'zellij_not_found', 'Product not found.', array( 'status' => 404 ) );
	}
	return zellij_rest_product_payload( wc_get_product( $posts[0] ), true );
}

function zellij_rest_projects() {
	$posts = get_posts( array( 'post_type' => 'zellij_project', 'post_status' => 'publish', 'posts_per_page' => -1, 'orderby' => array( 'menu_order' => 'ASC', 'title' => 'ASC' ) ) );
	return array_map( function ( $post ) {
		$image = zellij_rest_image( get_post_thumbnail_id( $post->ID ) );
		$gallery_ids = get_post_meta( $post->ID, '_zellij_gallery_ids', true );
		$gallery_ids = is_array( $gallery_ids ) ? $gallery_ids : array();
		$product_ids = get_post_meta( $post->ID, '_zellij_product_ids', true );
		$product_ids = is_array( $product_ids ) ? $product_ids : array_filter( array_map( 'trim', explode( ',', (string) $product_ids ) ) );
		return array(
			'id' => (string) $post->ID,
			'slug' => $post->post_name,
			'title' => get_the_title( $post ),
			'location' => get_post_meta( $post->ID, '_zellij_location', true ) ?: null,
			'description' => $post->post_content ?: null,
			'image_url' => $image['url'] ?: null,
			'image_alt' => $image['alt'] ?: $post->post_title,
			'gallery' => array_values( array_filter( array_map( function ( $id ) { return wp_get_attachment_image_url( $id, 'full' ); }, $gallery_ids ) ) ),
			'product_ids' => array_map( 'strval', $product_ids ),
			'featured' => '1' === get_post_meta( $post->ID, '_zellij_featured', true ),
			'sort_order' => (int) $post->menu_order,
		);
	}, $posts );
}

function zellij_rest_posts() {
	$posts = get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'posts_per_page' => -1, 'orderby' => 'date', 'order' => 'DESC' ) );
	return array_map( function ( $post ) {
		$image = zellij_rest_image( get_post_thumbnail_id( $post->ID ) );
		$categories = get_the_category( $post->ID );
		return array(
			'id' => (string) $post->ID,
			'slug' => $post->post_name,
			'title' => get_the_title( $post ),
			'excerpt' => $post->post_excerpt ?: null,
			'body' => $post->post_content ?: null,
			'cover_url' => $image['url'] ?: null,
			'cover_alt' => $image['alt'] ?: $post->post_title,
			'category' => $categories ? $categories[0]->name : null,
			'author' => get_the_author_meta( 'display_name', $post->post_author ),
			'published' => true,
			'published_at' => get_post_time( DATE_ATOM, true, $post ),
		);
	}, $posts );
}

function zellij_rest_testimonials() {
	$items = get_option( 'zellij_site_settings', array() )['testimonials']['items'] ?? array();
	$out = array();
	foreach ( is_array( $items ) ? $items : array() as $index => $item ) {
		if ( isset( $item['enabled'] ) && '0' === (string) $item['enabled'] ) {
			continue;
		}
		$image = zellij_rest_image( $item['image_id'] ?? 0 );
		$out[] = array(
			'id' => 'testimonial-' . $index,
			'author' => (string) ( $item['name'] ?? '' ),
			'role' => ! empty( $item['subtitle'] ) ? (string) $item['subtitle'] : null,
			'location' => ! empty( $item['location'] ) ? (string) $item['location'] : null,
			'quote' => (string) ( $item['quote'] ?? '' ),
			'rating' => max( 1, min( 5, (int) ( $item['stars'] ?? 5 ) ) ),
			'image_url' => $image['url'] ?: null,
			'image_alt' => $image['alt'] ?: (string) ( $item['name'] ?? '' ),
			'sort_order' => $index,
		);
	}
	return $out;
}

function zellij_rest_menu( WP_REST_Request $request ) {
	$location = sanitize_key( $request['location'] );
	$locations = get_nav_menu_locations();
	if ( empty( $locations[ $location ] ) ) {
		return array();
	}
	$items = wp_get_nav_menu_items( $locations[ $location ] );
	$indexed = array();
	foreach ( $items ?: array() as $item ) {
		$url = $item->url;
		$title = $item->title;
		$hex = null;
		if ( 'taxonomy' === $item->type && taxonomy_exists( $item->object ) ) {
			$term = get_term( (int) $item->object_id, $item->object );
			if ( $term && ! is_wp_error( $term ) ) {
				$type = 'product_cat' === $item->object
					? ( get_term_meta( $term->term_id, '_zellij_frontend_type', true ) ?: 'category' )
					: str_replace( 'pa_', '', $item->object );
				$title = $term->name;
				$url = zellij_rest_term_frontend_url( $term, $type, $item->object );
				$hex = get_term_meta( $term->term_id, '_zellij_hex', true ) ?: null;
			}
		}
		$home_host = wp_parse_url( home_url(), PHP_URL_HOST );
		if ( $home_host && $home_host === wp_parse_url( $url, PHP_URL_HOST ) ) {
			$url = wp_make_link_relative( $url );
		}
		if ( preg_match( '#^/colors/([^/]+)/?#', $url, $matches ) ) {
			$color = get_term_by( 'slug', sanitize_title( $matches[1] ), 'pa_color' );
			if ( $color && ! is_wp_error( $color ) ) {
				$hex = get_term_meta( $color->term_id, '_zellij_hex', true ) ?: null;
			}
		}
		$indexed[ $item->ID ] = array( 'id' => (string) $item->ID, 'title' => html_entity_decode( $title, ENT_QUOTES | ENT_HTML5, 'UTF-8' ), 'url' => $url, 'target' => $item->target ?: '', 'hex' => $hex, 'children' => array(), 'parent' => (int) $item->menu_item_parent );
	}
	$tree = array();
	foreach ( $indexed as $id => &$item ) {
		if ( $item['parent'] && isset( $indexed[ $item['parent'] ] ) ) {
			$indexed[ $item['parent'] ]['children'][] =& $item;
		} else {
			$tree[] =& $item;
		}
	}
	unset( $item );
	return zellij_rest_sync_product_category_menu( $tree, $location );
}

function zellij_rest_product_category_menu_items( $type, $parent = 0 ) {
	$items = array();
	$default_product_category = (int) get_option( 'default_product_cat', 0 );
	$terms = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false ) );
	if ( is_wp_error( $terms ) ) {
		return $items;
	}

	foreach ( $terms as $term ) {
		if ( 'category' === $type && $default_product_category === (int) $term->term_id ) {
			continue;
		}
		if ( '1' === get_term_meta( $term->term_id, '_zellij_frontend_hidden', true ) ) {
			continue;
		}
		$term_type = get_term_meta( $term->term_id, '_zellij_frontend_type', true ) ?: 'category';
		if ( $term_type !== $type ) {
			continue;
		}
		$payload = zellij_rest_term_payload( $term, $term_type, 'product_cat' );
		$items[] = array(
			'id'       => 'product-cat-' . $term->term_id,
			'term_id'  => (string) $term->term_id,
			'title'    => $payload['name'],
			'url'      => $payload['url'],
			'target'   => '',
			'hex'      => null,
			'children' => array(),
			'parent'   => (int) $parent,
			'sort'     => $payload['sort_order'],
		);
	}

	usort( $items, function ( $a, $b ) {
		return array( $a['sort'], $a['title'] ) <=> array( $b['sort'], $b['title'] );
	} );
	foreach ( $items as &$item ) {
		unset( $item['sort'] );
	}
	unset( $item );
	return $items;
}

function zellij_rest_menu_item_is_product_category( $item, $type ) {
	$path = wp_parse_url( $item['url'] ?? '', PHP_URL_PATH ) ?: '';
	$prefix = 'collection' === $type ? '/collections/' : '/category/';
	return str_starts_with( $path, $prefix ) && trim( substr( $path, strlen( $prefix ) ), '/' );
}

function zellij_rest_replace_product_category_groups( $items, $type ) {
	foreach ( $items as &$item ) {
		if ( empty( $item['children'] ) ) {
			continue;
		}
		$has_term_children = false;
		foreach ( $item['children'] as $child ) {
			if ( zellij_rest_menu_item_is_product_category( $child, $type ) ) {
				$has_term_children = true;
				break;
			}
		}
		if ( $has_term_children ) {
			$static_items = array_values( array_filter( $item['children'], function ( $child ) use ( $type ) {
				return ! zellij_rest_menu_item_is_product_category( $child, $type );
			} ) );
			$item['children'] = array_merge( $static_items, zellij_rest_product_category_menu_items( $type, $item['id'] ) );
		} else {
			$item['children'] = zellij_rest_replace_product_category_groups( $item['children'], $type );
		}
	}
	unset( $item );
	return $items;
}

function zellij_rest_sync_product_category_menu( $items, $location ) {
	if ( 'footer_collections' === $location ) {
		return zellij_rest_product_category_menu_items( 'collection' );
	}
	$items = zellij_rest_replace_product_category_groups( $items, 'category' );
	return zellij_rest_replace_product_category_groups( $items, 'collection' );
}

function zellij_rest_site() {
	$menus = array();
	foreach ( array( 'primary', 'footer_shop', 'footer_collections', 'footer_info' ) as $location ) {
		$request = new WP_REST_Request( 'GET' );
		$request->set_param( 'location', $location );
		$menus[ $location ] = zellij_rest_menu( $request );
	}

	return array(
		'settings'     => zellij_settings_media_payload( get_option( 'zellij_site_settings', array() ) ),
		'menus'        => $menus,
		'testimonials' => zellij_rest_testimonials(),
	);
}

function zellij_rest_create_submission( $type, $title, $data ) {
	$post_id = wp_insert_post( array( 'post_type' => $type, 'post_status' => 'private', 'post_title' => sanitize_text_field( $title ) ), true );
	if ( is_wp_error( $post_id ) ) {
		return $post_id;
	}
	update_post_meta( $post_id, '_zellij_submission_data', $data );
	return $post_id;
}

function zellij_rest_submit_inquiry( WP_REST_Request $request ) {
	$data = array(
		'kind' => sanitize_key( $request->get_param( 'kind' ) ?: 'contact' ),
		'name' => sanitize_text_field( $request->get_param( 'name' ) ),
		'email' => sanitize_email( $request->get_param( 'email' ) ),
		'phone' => sanitize_text_field( $request->get_param( 'phone' ) ),
		'country' => sanitize_text_field( $request->get_param( 'country' ) ),
		'message' => sanitize_textarea_field( $request->get_param( 'message' ) ),
	);
	if ( ! $data['name'] || ! is_email( $data['email'] ) ) {
		return new WP_Error( 'zellij_invalid_inquiry', 'Name and a valid email are required.', array( 'status' => 400 ) );
	}
	$id = zellij_rest_create_submission( 'zellij_inquiry', $data['name'] . ' — ' . $data['email'], $data );
	return is_wp_error( $id ) ? $id : array( 'id' => (string) $id, 'success' => true );
}

function zellij_rest_submit_subscriber( WP_REST_Request $request ) {
	$email = sanitize_email( $request->get_param( 'email' ) );
	if ( ! is_email( $email ) ) {
		return new WP_Error( 'zellij_invalid_email', 'A valid email is required.', array( 'status' => 400 ) );
	}
	$existing = get_posts( array( 'post_type' => 'zellij_subscriber', 'post_status' => 'any', 'posts_per_page' => 1, 'fields' => 'ids', 'title' => $email ) );
	if ( $existing ) {
		return array( 'id' => (string) $existing[0], 'success' => true, 'existing' => true );
	}
	$id = zellij_rest_create_submission( 'zellij_subscriber', $email, array( 'email' => $email ) );
	return is_wp_error( $id ) ? $id : array( 'id' => (string) $id, 'success' => true );
}

function zellij_rest_submit_order( WP_REST_Request $request ) {
	if ( ! function_exists( 'wc_create_order' ) ) {
		return new WP_Error( 'woocommerce_missing', 'WooCommerce is unavailable.', array( 'status' => 503 ) );
	}
	$data = $request->get_json_params();
	$email = sanitize_email( $data['email'] ?? '' );
	$name = sanitize_text_field( $data['customer_name'] ?? '' );
	if ( ! $name || ! is_email( $email ) || empty( $data['items'] ) ) {
		return new WP_Error( 'zellij_invalid_order', 'Customer details and order items are required.', array( 'status' => 400 ) );
	}
	$order = wc_create_order();
	if ( is_wp_error( $order ) ) {
		return $order;
	}
	$name_parts = preg_split( '/\s+/', $name, 2 );
	$order->set_address( array(
		'first_name' => $name_parts[0] ?? '', 'last_name' => $name_parts[1] ?? '', 'email' => $email,
		'phone' => sanitize_text_field( $data['phone'] ?? '' ), 'address_1' => sanitize_text_field( $data['address_line1'] ?? '' ),
		'address_2' => sanitize_text_field( $data['address_line2'] ?? '' ), 'city' => sanitize_text_field( $data['city'] ?? '' ),
		'postcode' => sanitize_text_field( $data['postal_code'] ?? '' ), 'country' => sanitize_text_field( $data['country'] ?? '' ),
	), 'billing' );
	foreach ( $data['items'] as $item_data ) {
		$product = wc_get_product( absint( $item_data['product_id'] ?? 0 ) );
		if ( ! $product ) {
			continue;
		}
		$item = new WC_Order_Item_Product();
		$item_quantity = max( 1, absint( $item_data['quantity'] ?? 1 ) );
		$line_total = wc_format_decimal( $item_data['line_total'] ?? 0 );
		$square_metres = 0;
		$price_per_sqm = 0;
		$is_sample = rest_sanitize_boolean( $item_data['is_sample'] ?? false );

		if ( $is_sample ) {
			$sample_price = (float) $product->get_meta( '_zellij_sample_price', true );
			$line_total = wc_format_decimal( $sample_price * $item_quantity );
		} elseif ( function_exists( 'zellij_sqm_get_product_config' ) ) {
			$sqm_config = zellij_sqm_get_product_config( $product->get_id() );
			if ( $sqm_config['enabled'] ) {
				$square_metres = zellij_sqm_validate_quantity( $product->get_id(), $item_data['square_metres'] ?? 0 );
				if ( ! $square_metres ) {
					$order->delete( true );
					return new WP_Error( 'zellij_invalid_sqm_quantity', 'A valid m² quantity is required.', array( 'status' => 400 ) );
				}
				$price_per_sqm = zellij_sqm_get_price_per_sqm( $product );
				$line_total = wc_format_decimal( $price_per_sqm * $square_metres * $item_quantity );
			}
		}

		$item->set_product_id( $product->get_id() );
		$item->set_name( sanitize_text_field( $item_data['product_name'] ?? $product->get_name() ) );
		$item->set_quantity( $item_quantity );
		$item->set_subtotal( $line_total );
		$item->set_total( $line_total );
		if ( ! empty( $item_data['variant_summary'] ) ) {
			$item->add_meta_data( 'Options', sanitize_text_field( $item_data['variant_summary'] ) );
		}
		if ( $square_metres && function_exists( 'zellij_sqm_add_order_item_meta' ) ) {
			zellij_sqm_add_order_item_meta( $item, $square_metres, $price_per_sqm );
		}
		$order->add_item( $item );
	}
	if ( ! $order->get_items() ) {
		$order->delete( true );
		return new WP_Error( 'zellij_invalid_order', 'No valid products were supplied.', array( 'status' => 400 ) );
	}
	$order->set_customer_note( sanitize_textarea_field( $data['notes'] ?? '' ) );
	$order->calculate_totals( false );
	$order->set_status( 'pending' );
	$order->save();
	return array( 'id' => (string) $order->get_id(), 'success' => true, 'order_number' => $order->get_order_number() );
}

function zellij_register_rest_api() {
	$namespace = 'zellij/v1';
	$public = '__return_true';
	register_rest_route( $namespace, '/settings', array( 'methods' => 'GET', 'callback' => function () { return zellij_settings_media_payload( get_option( 'zellij_site_settings', array() ) ); }, 'permission_callback' => $public ) );
	register_rest_route( $namespace, '/site', array( 'methods' => 'GET', 'callback' => 'zellij_rest_site', 'permission_callback' => $public ) );
	register_rest_route( $namespace, '/taxonomies', array( 'methods' => 'GET', 'callback' => 'zellij_rest_taxonomies', 'permission_callback' => $public ) );
	register_rest_route( $namespace, '/products', array( 'methods' => 'GET', 'callback' => 'zellij_rest_products', 'permission_callback' => $public ) );
	register_rest_route( $namespace, '/catalog', array( 'methods' => 'GET', 'callback' => 'zellij_rest_catalog', 'permission_callback' => $public ) );
	register_rest_route( $namespace, '/products/(?P<slug>[a-zA-Z0-9-]+)', array( 'methods' => 'GET', 'callback' => 'zellij_rest_product', 'permission_callback' => $public ) );
	register_rest_route( $namespace, '/projects', array( 'methods' => 'GET', 'callback' => 'zellij_rest_projects', 'permission_callback' => $public ) );
	register_rest_route( $namespace, '/posts', array( 'methods' => 'GET', 'callback' => 'zellij_rest_posts', 'permission_callback' => $public ) );
	register_rest_route( $namespace, '/testimonials', array( 'methods' => 'GET', 'callback' => 'zellij_rest_testimonials', 'permission_callback' => $public ) );
	register_rest_route( $namespace, '/menus/(?P<location>[a-zA-Z0-9_-]+)', array( 'methods' => 'GET', 'callback' => 'zellij_rest_menu', 'permission_callback' => $public ) );
	register_rest_route( $namespace, '/inquiries', array( 'methods' => 'POST', 'callback' => 'zellij_rest_submit_inquiry', 'permission_callback' => $public ) );
	register_rest_route( $namespace, '/subscribers', array( 'methods' => 'POST', 'callback' => 'zellij_rest_submit_subscriber', 'permission_callback' => $public ) );
	register_rest_route( $namespace, '/orders', array( 'methods' => 'POST', 'callback' => 'zellij_rest_submit_order', 'permission_callback' => $public ) );
}
add_action( 'rest_api_init', 'zellij_register_rest_api' );

function zellij_rest_storefront_data_no_cache( $response, $server, $request ) {
	$route = $request->get_route();
	if ( preg_match( '#^/zellij/v1/(?:site|catalog|taxonomies|menus/)#', $route ) ) {
		$response->header( 'Cache-Control', 'no-cache, no-store, must-revalidate, max-age=0' );
		$response->header( 'Pragma', 'no-cache' );
		$response->header( 'Expires', 'Wed, 11 Jan 1984 05:00:00 GMT' );
	}
	return $response;
}
add_filter( 'rest_post_dispatch', 'zellij_rest_storefront_data_no_cache', 10, 3 );
