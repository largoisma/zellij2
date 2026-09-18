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
	$out = array();
	$product_term_order = $product->get_meta( '_zellij_attribute_term_order', true );
	$product_term_labels = $product->get_meta( '_zellij_attribute_term_labels', true );
	$product_term_order = is_array( $product_term_order ) ? $product_term_order : array();
	$product_term_labels = is_array( $product_term_labels ) ? $product_term_labels : array();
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
			$term_order = get_term_meta( $term->term_id, '_zellij_sort_order', true );
			$sort_order = '' === $term_order ? $position : (int) $term_order;
			if ( isset( $product_term_order[ $taxonomy ] ) && is_array( $product_term_order[ $taxonomy ] ) ) {
				$product_position = array_search( (int) $term->term_id, array_map( 'absint', $product_term_order[ $taxonomy ] ), true );
				if ( false !== $product_position ) {
					$sort_order = (int) $product_position;
				}
			}
			$display_value = isset( $product_term_labels[ $taxonomy ][ $term->term_id ] )
				? (string) $product_term_labels[ $taxonomy ][ $term->term_id ]
				: $term->name;
			$swatch_image_id = absint( get_term_meta( $term->term_id, '_zellij_image_id', true ) );
			$swatch_image = $swatch_image_id ? zellij_rest_image( $swatch_image_id, 'thumbnail' ) : array();
			$out[] = array(
				'id' => $product->get_id() . '-' . $taxonomy . '-' . $term->term_id,
				'product_id' => (string) $product->get_id(),
				'option_type' => $label,
				'attribute_name' => $taxonomy,
				'option_slug' => $term->slug,
				'value' => $display_value,
				'hex' => get_term_meta( $term->term_id, '_zellij_hex', true ) ?: null,
				'swatch_image_url' => ! empty( $swatch_image['url'] ) ? $swatch_image['url'] : null,
				'price_delta' => 0,
				'stock' => 100,
				'sort_order' => $sort_order,
			);
		}
	}
	if ( $out ) {
		return $out;
	}

	// Legacy fallback for products which have not yet been converted to native
	// WooCommerce attributes. Native attributes above always take precedence so
	// edits made in Products > Edit Product are reflected immediately.
	$stored = $product->get_meta( '_zellij_variant_options', true );
	if ( ! is_array( $stored ) || ! $stored ) {
		return array();
	}

	return array_values( array_map( function ( $variant ) use ( $product ) {
		return array(
			'id'             => (string) ( $variant['id'] ?? wp_generate_uuid4() ),
			'product_id'     => (string) $product->get_id(),
			'option_type'    => (string) ( $variant['option_type'] ?? '' ),
			'attribute_name' => null,
			'option_slug'    => sanitize_title( (string) ( $variant['value'] ?? '' ) ),
			'value'          => (string) ( $variant['value'] ?? '' ),
			'hex'            => ! empty( $variant['hex'] ) ? (string) $variant['hex'] : null,
			'price_delta'    => (float) ( $variant['price_delta'] ?? 0 ),
			'stock'          => (int) ( $variant['stock'] ?? 0 ),
			'sort_order'     => (int) ( $variant['sort_order'] ?? 0 ),
		);
	}, $stored ) );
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
		$swatch_color = sanitize_hex_color( (string) $variation->get_meta( '_zellij_swatch_color', true ) );
		foreach ( $variation->get_variation_attributes() as $attribute => $value ) {
			$attribute = sanitize_key( $attribute );
			$value = (string) $value;
			$taxonomy = str_replace( 'attribute_', '', $attribute );
			$display_value = $value;
			if ( taxonomy_exists( $taxonomy ) ) {
				$term = get_term_by( 'slug', $value, $taxonomy );
				$display_value = $term && ! is_wp_error( $term ) ? $term->name : $value;
				if ( ! $swatch_color && 'pa_color' === $taxonomy && $term && ! is_wp_error( $term ) ) {
					$swatch_color = sanitize_hex_color( (string) get_term_meta( $term->term_id, '_zellij_hex', true ) );
				}
			}
			$attributes[ $attribute ] = $value;
			$labels[ wc_attribute_label( $taxonomy, $product ) ] = html_entity_decode( $display_value, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		}

		// Read the variation's own image only. WC_Product_Variation::get_image_id()
		// can inherit the parent image, which would make every color appear to
		// have the same assigned image even when the variation image is empty.
		$image_id = absint( get_post_meta( $variation->get_id(), '_thumbnail_id', true ) );
		$image = $image_id ? zellij_rest_image( $image_id, 'full' ) : array();
		$thumbnail = $image_id ? zellij_rest_image( $image_id, 'woocommerce_thumbnail' ) : array();

		$items[] = array(
			'id'         => (int) $variation->get_id(),
			'attributes' => $attributes,
			'labels'     => $labels,
			'price'      => (float) $variation->get_price(),
			'in_stock'   => $variation->is_in_stock(),
			'stock_quantity' => null === $variation->get_stock_quantity() ? null : (int) $variation->get_stock_quantity(),
			'sku'        => $variation->get_sku() ?: null,
			'image_url'  => ! empty( $image['url'] ) ? $image['url'] : null,
			'image_alt'  => ! empty( $image['alt'] ) ? $image['alt'] : null,
			'image_thumbnail' => ! empty( $thumbnail['url'] ) ? $thumbnail['url'] : null,
			'swatch_color' => $swatch_color ?: null,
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
		'total_sales'          => (int) $product->get_total_sales(),
		'view_count'           => (int) $product->get_meta( '_zellij_product_views', true ),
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
		'default_attributes'   => $detail && $product->is_type( 'variable' ) ? $product->get_default_attributes() : array(),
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

/**
 * Return a small, ranked set of live-search matches without shipping the full
 * WooCommerce catalogue to the browser.
 */
function zellij_rest_search_products( WP_REST_Request $request ) {
	global $wpdb;

	$query = trim( sanitize_text_field( (string) $request->get_param( 'q' ) ) );
	if ( function_exists( 'mb_substr' ) ) {
		$query = mb_substr( $query, 0, 80 );
	} else {
		$query = substr( $query, 0, 80 );
	}
	if ( function_exists( 'mb_strlen' ) ? mb_strlen( $query ) < 2 : strlen( $query ) < 2 ) {
		return array( 'query' => $query, 'products' => array(), 'has_more' => false );
	}

	$cache_key = 'zellij_live_search_' . md5( get_locale() . '|' . strtolower( $query ) );
	$cached = get_transient( $cache_key );
	if ( is_array( $cached ) ) {
		return $cached;
	}

	$like       = '%' . $wpdb->esc_like( $query ) . '%';
	$prefix     = $wpdb->esc_like( $query ) . '%';
	$taxonomies = "'product_cat','pa_color','pa_pattern','pa_shape'";
	$sql        = "
		SELECT DISTINCT p.ID
		FROM {$wpdb->posts} p
		LEFT JOIN {$wpdb->postmeta} sku
			ON sku.post_id = p.ID AND sku.meta_key = '_sku'
		LEFT JOIN {$wpdb->term_relationships} tr ON tr.object_id = p.ID
		LEFT JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
		LEFT JOIN {$wpdb->terms} term ON term.term_id = tt.term_id
		WHERE p.post_type = 'product'
			AND p.post_status = 'publish'
			AND (
				p.post_title LIKE %s
				OR p.post_excerpt LIKE %s
				OR sku.meta_value LIKE %s
				OR (tt.taxonomy IN ({$taxonomies}) AND (term.name LIKE %s OR term.slug LIKE %s))
				OR EXISTS (
					SELECT 1
					FROM {$wpdb->posts} variation_post
					INNER JOIN {$wpdb->postmeta} variation_sku
						ON variation_sku.post_id = variation_post.ID AND variation_sku.meta_key = '_sku'
					WHERE variation_post.post_parent = p.ID
						AND variation_post.post_type = 'product_variation'
						AND variation_sku.meta_value LIKE %s
				)
			)
		ORDER BY
			CASE
				WHEN p.post_title LIKE %s THEN 0
				WHEN sku.meta_value LIKE %s THEN 1
				WHEN term.name LIKE %s THEN 2
				ELSE 3
			END,
			p.post_title ASC
		LIMIT 9";

	$ids = $wpdb->get_col(
		$wpdb->prepare(
			$sql,
			$like,
			$like,
			$like,
			$like,
			$like,
			$like,
			$prefix,
			$prefix,
			$prefix
		)
	);
	$has_more = count( $ids ) > 8;
	$ids      = array_slice( array_map( 'absint', $ids ), 0, 8 );
	$items    = array();

	foreach ( $ids as $product_id ) {
		$product = wc_get_product( $product_id );
		if ( ! $product || ! $product->is_visible() ) {
			continue;
		}

		$image_id  = $product->get_image_id();
		$image_url = $image_id ? wp_get_attachment_image_url( $image_id, 'woocommerce_thumbnail' ) : '';
		if ( ! $image_url && function_exists( 'wc_placeholder_img_src' ) ) {
			$image_url = wc_placeholder_img_src( 'woocommerce_thumbnail' );
		}

		$price = (float) wc_get_price_to_display( $product );
		$price_prefix = '';
		if ( $product->is_type( 'variable' ) ) {
			$minimum = (float) $product->get_variation_price( 'min', true );
			$maximum = (float) $product->get_variation_price( 'max', true );
			$price = $minimum;
			if ( $maximum > $minimum ) {
				$price_prefix = 'From ';
			}
		}

		$category_name = '';
		$categories = get_the_terms( $product_id, 'product_cat' );
		if ( $categories && ! is_wp_error( $categories ) ) {
			$preferred = null;
			foreach ( $categories as $category ) {
				if ( 'collection' === get_term_meta( $category->term_id, '_zellij_frontend_type', true ) ) {
					$preferred = $category;
					break;
				}
			}
			$category_name = html_entity_decode( ( $preferred ?: reset( $categories ) )->name, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		}

		$items[] = array(
			'id'           => (string) $product_id,
			'slug'         => $product->get_slug(),
			'name'         => html_entity_decode( $product->get_name(), ENT_QUOTES | ENT_HTML5, 'UTF-8' ),
			'url'          => wp_make_link_relative( get_permalink( $product_id ) ),
			'image_url'    => $image_url,
			'image_alt'    => $image_id ? ( get_post_meta( $image_id, '_wp_attachment_image_alt', true ) ?: $product->get_name() ) : $product->get_name(),
			'price'        => $price,
			'price_prefix' => $price_prefix,
			'currency'     => get_woocommerce_currency(),
			'unit'         => $product->get_meta( '_zellij_unit', true ) ?: '',
			'category'     => $category_name,
		);
	}

	$response = array( 'query' => $query, 'products' => $items, 'has_more' => $has_more );
	set_transient( $cache_key, $response, 2 * MINUTE_IN_SECONDS );
	return $response;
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
	$posts = get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'posts_per_page' => 20, 'orderby' => 'date', 'order' => 'DESC' ) );
	if ( function_exists( 'ait_manos_journal_post_payload' ) ) {
		return array_map( function ( $post ) { return ait_manos_journal_post_payload( $post ); }, $posts );
	}
	return array();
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

/**
 * Return the most-used global Color terms across published catalogue products.
 *
 * Term relationships are stored on the parent product, so COUNT(DISTINCT p.ID)
 * counts a colour once per product regardless of how many variations use it.
 * The result is cached because the primary menu is requested on every page.
 */
function zellij_rest_top_product_colors() {
	$cache_key = 'zellij_top_product_colors_v1';
	$cached    = get_transient( $cache_key );
	if ( is_array( $cached ) ) {
		return $cached;
	}

	global $wpdb;
	$exclude_from_catalog = 0;
	if ( function_exists( 'wc_get_product_visibility_term_ids' ) ) {
		$visibility_terms     = wc_get_product_visibility_term_ids();
		$exclude_from_catalog = (int) ( $visibility_terms['exclude-from-catalog'] ?? 0 );
	}

	$visibility_sql = '';
	$query_args     = array( 'pa_color' );
	if ( $exclude_from_catalog ) {
		$visibility_sql = "
			AND NOT EXISTS (
				SELECT 1
				FROM {$wpdb->term_relationships} visibility_relationship
				INNER JOIN {$wpdb->term_taxonomy} visibility_taxonomy
					ON visibility_taxonomy.term_taxonomy_id = visibility_relationship.term_taxonomy_id
				WHERE visibility_relationship.object_id = products.ID
					AND visibility_taxonomy.taxonomy = 'product_visibility'
					AND visibility_taxonomy.term_id = %d
			)";
		$query_args[] = $exclude_from_catalog;
	}

	$sql = "
		SELECT color_taxonomy.term_id, COUNT(DISTINCT products.ID) AS product_count
		FROM {$wpdb->term_taxonomy} color_taxonomy
		INNER JOIN {$wpdb->term_relationships} color_relationship
			ON color_relationship.term_taxonomy_id = color_taxonomy.term_taxonomy_id
		INNER JOIN {$wpdb->posts} products
			ON products.ID = color_relationship.object_id
		INNER JOIN {$wpdb->terms} colors
			ON colors.term_id = color_taxonomy.term_id
		WHERE color_taxonomy.taxonomy = %s
			AND products.post_type = 'product'
			AND products.post_status = 'publish'
			{$visibility_sql}
		GROUP BY color_taxonomy.term_id, colors.name
		HAVING product_count > 0
		ORDER BY product_count DESC, colors.name ASC
		LIMIT 10";

	$rows   = $wpdb->get_results( $wpdb->prepare( $sql, $query_args ) );
	$colors = array();
	foreach ( $rows as $row ) {
		$term = get_term( (int) $row->term_id, 'pa_color' );
		if ( ! $term || is_wp_error( $term ) ) {
			continue;
		}
		$colors[] = array(
			'term_id'       => (int) $term->term_id,
			'name'          => html_entity_decode( $term->name, ENT_QUOTES | ENT_HTML5, 'UTF-8' ),
			'url'           => zellij_rest_term_frontend_url( $term, 'color', 'pa_color' ),
			'hex'           => get_term_meta( $term->term_id, '_zellij_hex', true ) ?: null,
			'product_count' => (int) $row->product_count,
		);
	}

	set_transient( $cache_key, $colors, 12 * HOUR_IN_SECONDS );
	return $colors;
}

function zellij_rest_top_product_color_menu_items( $parent = 0 ) {
	return array_map( function ( $color ) use ( $parent ) {
		return array(
			'id'            => 'top-color-' . $color['term_id'],
			'term_id'       => (string) $color['term_id'],
			'title'         => $color['name'],
			'url'           => $color['url'],
			'target'        => '',
			'hex'           => $color['hex'],
			'children'      => array(),
			'parent'        => (int) $parent,
			'product_count' => $color['product_count'],
		);
	}, zellij_rest_top_product_colors() );
}

function zellij_rest_replace_primary_colour_menu( $items ) {
	foreach ( $items as &$item ) {
		$title = sanitize_title( wp_strip_all_tags( $item['title'] ?? '' ) );
		if ( in_array( $title, array( 'colour', 'colours', 'color', 'colors' ), true ) ) {
			$item['children'] = zellij_rest_top_product_color_menu_items( $item['id'] ?? 0 );
			break;
		}
	}
	unset( $item );
	return $items;
}

/**
 * Keep the Shop dropdown concise while preserving the existing header markup.
 * These relative URLs are handled by the real catalogue route and remain valid
 * when WordPress is migrated away from localhost.
 */
function zellij_rest_replace_primary_shop_menu( $items ) {
	foreach ( $items as &$item ) {
		if ( 'shop' !== sanitize_title( wp_strip_all_tags( $item['title'] ?? '' ) ) ) {
			continue;
		}

		$parent = (int) ( $item['id'] ?? 0 );
		$item['children'] = array(
			array(
				'id'       => 'shop-all-zellij',
				'title'    => 'All Zellij',
				'url'      => '/shop',
				'target'   => '',
				'hex'      => null,
				'children' => array(),
				'parent'   => $parent,
			),
			array(
				'id'       => 'shop-best-selling',
				'title'    => 'Best Zellij Sold',
				'url'      => '/shop?sort=best',
				'target'   => '',
				'hex'      => null,
				'children' => array(),
				'parent'   => $parent,
			),
			array(
				'id'       => 'shop-most-viewed',
				'title'    => 'Most Viewed',
				'url'      => '/shop?sort=views',
				'target'   => '',
				'hex'      => null,
				'children' => array(),
				'parent'   => $parent,
			),
		);
		break;
	}
	unset( $item );
	return $items;
}

function zellij_clear_top_product_colors_cache() {
	delete_transient( 'zellij_top_product_colors_v1' );
}

function zellij_clear_top_product_colors_on_terms( $object_id, $terms, $tt_ids, $taxonomy ) {
	if ( in_array( $taxonomy, array( 'pa_color', 'product_visibility' ), true ) ) {
		zellij_clear_top_product_colors_cache();
	}
}
add_action( 'set_object_terms', 'zellij_clear_top_product_colors_on_terms', 10, 4 );

function zellij_clear_top_product_colors_on_post_save( $post_id, $post ) {
	if ( $post instanceof WP_Post && 'product' === $post->post_type ) {
		zellij_clear_top_product_colors_cache();
	}
}
add_action( 'save_post_product', 'zellij_clear_top_product_colors_on_post_save', 10, 2 );
add_action( 'before_delete_post', 'zellij_clear_top_product_colors_on_post_save', 10, 2 );

add_action( 'created_pa_color', 'zellij_clear_top_product_colors_cache' );
add_action( 'edited_pa_color', 'zellij_clear_top_product_colors_cache' );
add_action( 'delete_pa_color', 'zellij_clear_top_product_colors_cache' );

function zellij_clear_top_product_colors_on_term_meta( $meta_id, $term_id, $meta_key ) {
	if ( '_zellij_hex' !== $meta_key ) {
		return;
	}
	$term = get_term( (int) $term_id, 'pa_color' );
	if ( $term && ! is_wp_error( $term ) ) {
		zellij_clear_top_product_colors_cache();
	}
}
add_action( 'added_term_meta', 'zellij_clear_top_product_colors_on_term_meta', 10, 3 );
add_action( 'updated_term_meta', 'zellij_clear_top_product_colors_on_term_meta', 10, 3 );
add_action( 'deleted_term_meta', 'zellij_clear_top_product_colors_on_term_meta', 10, 3 );

function zellij_rest_sync_product_category_menu( $items, $location ) {
	if ( 'footer_collections' === $location ) {
		return zellij_rest_product_category_menu_items( 'collection' );
	}
	if ( 'primary' === $location ) {
		$items = zellij_rest_replace_primary_shop_menu( $items );
	}
	$items = zellij_rest_replace_product_category_groups( $items, 'category' );
	$items = zellij_rest_replace_product_category_groups( $items, 'collection' );
	if ( 'primary' === $location ) {
		$items = zellij_rest_replace_primary_colour_menu( $items );
	}
	return $items;
}

/**
 * Record genuine frontend product-page requests for the Most Viewed catalogue
 * order. REST/AJAX/admin requests and obvious crawlers are deliberately ignored.
 */
function zellij_track_frontend_product_view() {
	if ( is_admin() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return;
	}
	if ( 'GET' !== strtoupper( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ?? '' ) ) ) ) {
		return;
	}

	$user_agent = sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ?? '' ) );
	if ( $user_agent && preg_match( '/bot|crawl|spider|slurp|preview|facebookexternalhit/i', $user_agent ) ) {
		return;
	}

	$request_path = wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_PATH );
	$home_path    = wp_parse_url( home_url( '/' ), PHP_URL_PATH );
	$request_path = trim( (string) $request_path, '/' );
	$home_path    = trim( (string) $home_path, '/' );
	if ( $home_path && str_starts_with( $request_path, $home_path . '/' ) ) {
		$request_path = substr( $request_path, strlen( $home_path ) + 1 );
	}
	if ( ! preg_match( '#^product/([^/]+)/?$#i', $request_path, $matches ) ) {
		return;
	}

	$product_post = get_page_by_path( sanitize_title( rawurldecode( $matches[1] ) ), OBJECT, 'product' );
	if ( ! $product_post || 'publish' !== $product_post->post_status ) {
		return;
	}

	$current_views = (int) get_post_meta( $product_post->ID, '_zellij_product_views', true );
	update_post_meta( $product_post->ID, '_zellij_product_views', $current_views + 1 );
}
add_action( 'template_redirect', 'zellij_track_frontend_product_view', 20 );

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

/** Limit anonymous form writes without retaining a visitor's raw IP address. */
function zellij_rest_submission_rate_limit( $action, $limit, $window ) {
	$remote_address = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? 'unknown' ) );
	$key            = 'zellij_rate_' . md5( $action . '|' . $remote_address . '|' . wp_salt( 'nonce' ) );
	$count          = (int) get_transient( $key );
	if ( $count >= $limit ) {
		return new WP_Error(
			'zellij_rate_limited',
			'Too many requests. Please wait a few minutes and try again.',
			array( 'status' => 429 )
		);
	}
	set_transient( $key, $count + 1, $window );
	return true;
}

function zellij_rest_submit_inquiry( WP_REST_Request $request ) {
	$data = array(
		'kind' => sanitize_key( $request->get_param( 'kind' ) ?: 'contact' ),
		'name' => sanitize_text_field( $request->get_param( 'name' ) ),
		'company' => sanitize_text_field( $request->get_param( 'company' ) ),
		'profession' => sanitize_text_field( $request->get_param( 'profession' ) ),
		'email' => sanitize_email( $request->get_param( 'email' ) ),
		'phone' => sanitize_text_field( $request->get_param( 'phone' ) ),
		'country' => sanitize_text_field( $request->get_param( 'country' ) ),
		'project_type' => sanitize_text_field( $request->get_param( 'project_type' ) ),
		'estimated_quantity' => sanitize_text_field( $request->get_param( 'estimated_quantity' ) ),
		'message' => sanitize_textarea_field( $request->get_param( 'message' ) ),
	);
	if ( ! $data['name'] || ! is_email( $data['email'] ) ) {
		return new WP_Error( 'zellij_invalid_inquiry', 'Name and a valid email are required.', array( 'status' => 400 ) );
	}
	$rate_limit = zellij_rest_submission_rate_limit( 'inquiry', 5, 10 * MINUTE_IN_SECONDS );
	if ( is_wp_error( $rate_limit ) ) {
		return $rate_limit;
	}
	$id = zellij_rest_create_submission( 'zellij_inquiry', $data['name'] . ' — ' . $data['email'], $data );
	if ( is_wp_error( $id ) ) {
		return $id;
	}

	$notification_sent = false;
	if ( 'trade' === $data['kind'] ) {
		$settings  = get_option( 'zellij_site_settings', array() );
		$contact   = is_array( $settings['contact'] ?? null ) ? $settings['contact'] : array();
		$recipient = sanitize_email( $contact['email'] ?? get_option( 'admin_email' ) );
		if ( is_email( $recipient ) ) {
			$lines = array( 'A new Trade Program application was submitted.', '' );
			foreach ( $data as $key => $value ) {
				if ( '' !== (string) $value ) {
					$lines[] = ucwords( str_replace( '_', ' ', $key ) ) . ': ' . $value;
				}
			}
			$headers = array( 'Reply-To: ' . $data['name'] . ' <' . $data['email'] . '>' );
			$notification_sent = (bool) wp_mail( $recipient, 'New Trade Program application — ' . $data['name'], implode( "\n", $lines ), $headers );
		}
		update_post_meta( $id, '_zellij_notification_sent', $notification_sent ? '1' : '0' );
	}

	return array( 'id' => (string) $id, 'success' => true, 'notification_sent' => $notification_sent );
}

function zellij_rest_submit_subscriber( WP_REST_Request $request ) {
	$email = sanitize_email( $request->get_param( 'email' ) );
	if ( ! is_email( $email ) ) {
		return new WP_Error( 'zellij_invalid_email', 'A valid email is required.', array( 'status' => 400 ) );
	}
	$rate_limit = zellij_rest_submission_rate_limit( 'subscriber', 10, 10 * MINUTE_IN_SECONDS );
	if ( is_wp_error( $rate_limit ) ) {
		return $rate_limit;
	}
	$existing = get_posts( array( 'post_type' => 'zellij_subscriber', 'post_status' => 'any', 'posts_per_page' => 1, 'fields' => 'ids', 'title' => $email ) );
	if ( $existing ) {
		return array( 'id' => (string) $existing[0], 'success' => true, 'existing' => true );
	}
	$id = zellij_rest_create_submission( 'zellij_subscriber', $email, array( 'email' => $email ) );
	return is_wp_error( $id ) ? $id : array( 'id' => (string) $id, 'success' => true );
}

/**
 * Return a published WordPress page for frontend routes that intentionally use
 * the native page editor as their content source.
 */
function zellij_rest_page( WP_REST_Request $request ) {
	$slug = sanitize_title( $request->get_param( 'slug' ) );
	$page = get_page_by_path( $slug, OBJECT, 'page' );
	if ( ! $page || 'publish' !== $page->post_status ) {
		return new WP_Error( 'zellij_page_not_found', 'Page not found.', array( 'status' => 404 ) );
	}

	return array(
		'id'       => (string) $page->ID,
		'slug'     => $page->post_name,
		'title'    => html_entity_decode( wp_strip_all_tags( get_the_title( $page ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ),
		'content'  => apply_filters( 'the_content', $page->post_content ),
		'modified' => get_post_modified_time( DATE_W3C, true, $page ),
	);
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
	register_rest_route( $namespace, '/search-products', array(
		'methods'             => 'GET',
		'callback'            => 'zellij_rest_search_products',
		'permission_callback' => $public,
		'args'                => array(
			'q' => array( 'required' => true, 'sanitize_callback' => 'sanitize_text_field' ),
		),
	) );
	register_rest_route( $namespace, '/projects', array( 'methods' => 'GET', 'callback' => 'zellij_rest_projects', 'permission_callback' => $public ) );
	register_rest_route( $namespace, '/posts', array( 'methods' => 'GET', 'callback' => 'zellij_rest_posts', 'permission_callback' => $public ) );
	register_rest_route( $namespace, '/pages/(?P<slug>[a-zA-Z0-9-]+)', array( 'methods' => 'GET', 'callback' => 'zellij_rest_page', 'permission_callback' => $public ) );
	register_rest_route( $namespace, '/testimonials', array( 'methods' => 'GET', 'callback' => 'zellij_rest_testimonials', 'permission_callback' => $public ) );
	register_rest_route( $namespace, '/menus/(?P<location>[a-zA-Z0-9_-]+)', array( 'methods' => 'GET', 'callback' => 'zellij_rest_menu', 'permission_callback' => $public ) );
	register_rest_route( $namespace, '/inquiries', array( 'methods' => 'POST', 'callback' => 'zellij_rest_submit_inquiry', 'permission_callback' => $public ) );
	register_rest_route( $namespace, '/subscribers', array( 'methods' => 'POST', 'callback' => 'zellij_rest_submit_subscriber', 'permission_callback' => $public ) );
	// Orders must be created through WooCommerce checkout so gateway, shipping,
	// coupon, tax, stock, and customer validation all run normally.
}
add_action( 'rest_api_init', 'zellij_register_rest_api' );

function zellij_rest_storefront_data_no_cache( $response, $server, $request ) {
	$route = $request->get_route();
	if ( preg_match( '#^/zellij/v1/(?:site|catalog|taxonomies|menus/|pages/|journal(?:/|$))#', $route ) ) {
		$response->header( 'Cache-Control', 'no-cache, no-store, must-revalidate, max-age=0' );
		$response->header( 'Pragma', 'no-cache' );
		$response->header( 'Expires', 'Wed, 11 Jan 1984 05:00:00 GMT' );
	}
	return $response;
}
add_filter( 'rest_post_dispatch', 'zellij_rest_storefront_data_no_cache', 10, 3 );
