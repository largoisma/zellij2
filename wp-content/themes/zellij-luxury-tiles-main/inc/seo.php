<?php
/**
 * Dynamic SEO markup for React product routes.
 *
 * WooCommerce does not recognize /product/{slug} as a native single-product
 * query in this SPA, so it cannot emit its normal Product graph there.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function zellij_theme_requested_product() {
	static $resolved = false;
	static $product  = null;
	if ( $resolved ) {
		return $product;
	}
	$resolved = true;

	if ( is_admin() || ! class_exists( 'WooCommerce' ) ) {
		return null;
	}

	$request_path = trim( (string) wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ) ), PHP_URL_PATH ), '/' );
	$home_path    = trim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
	if ( $home_path && 0 === strpos( $request_path, $home_path . '/' ) ) {
		$request_path = substr( $request_path, strlen( $home_path ) + 1 );
	}
	if ( ! preg_match( '#^product/([^/]+)/?$#', $request_path, $matches ) ) {
		return null;
	}

	$post = get_page_by_path( sanitize_title( rawurldecode( $matches[1] ) ), OBJECT, 'product' );
	if ( ! $post || 'publish' !== $post->post_status ) {
		return null;
	}
	$product = wc_get_product( $post->ID );
	return $product instanceof WC_Product ? $product : null;
}

function zellij_theme_product_url( WC_Product $product ) {
	return home_url( '/product/' . $product->get_slug() . '/' );
}

function zellij_theme_schema_availability( WC_Product $product ) {
	$status = $product->get_stock_status();
	if ( 'onbackorder' === $status ) {
		return 'https://schema.org/BackOrder';
	}
	return $product->is_in_stock() ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock';
}

function zellij_theme_product_attribute( WC_Product $product, $keys ) {
	foreach ( (array) $keys as $key ) {
		$value = $product->get_attribute( $key );
		if ( '' !== trim( (string) $value ) ) {
			return wp_strip_all_tags( $value );
		}
	}
	return '';
}

function zellij_theme_product_meta_value( WC_Product $product, $keys ) {
	foreach ( (array) $keys as $key ) {
		$value = $product->get_meta( $key, true );
		if ( is_scalar( $value ) && '' !== trim( (string) $value ) ) {
			return wp_strip_all_tags( (string) $value );
		}
	}
	return '';
}

function zellij_theme_product_property_values( WC_Product $product ) {
	$categories = get_the_terms( $product->get_id(), 'product_cat' );
	$collection = '';
	$category   = '';
	if ( is_array( $categories ) ) {
		foreach ( $categories as $term ) {
			if ( 'collection' === get_term_meta( $term->term_id, '_zellij_frontend_type', true ) ) {
				$collection = $collection ?: $term->name;
			} elseif ( 'uncategorized' !== $term->slug ) {
				$category = $category ?: $term->name;
			}
		}
	}

	return array_filter( array(
		'category'   => $category,
		'collection' => $collection,
		'color'      => zellij_theme_product_attribute( $product, array( 'pa_color', 'color' ) ),
		'pattern'    => zellij_theme_product_attribute( $product, array( 'pa_pattern', 'pattern' ) ),
		'material'   => zellij_theme_product_attribute( $product, array( 'pa_material', 'material' ) ) ?: zellij_theme_product_meta_value( $product, '_zellij_material' ),
		'model'      => zellij_theme_product_attribute( $product, array( 'pa_model', 'model' ) ),
		'finish'     => zellij_theme_product_attribute( $product, array( 'pa_finish', 'finish', 'glazing', 'glaze' ) ),
		'size'       => zellij_theme_product_attribute( $product, array( 'pa_size', 'size', 'dimensions' ) ),
		'thickness'  => zellij_theme_product_attribute( $product, array( 'pa_thickness', 'thickness' ) ) ?: zellij_theme_product_meta_value( $product, '_zellij_thickness' ),
		'shape'      => zellij_theme_product_attribute( $product, array( 'pa_shape', 'shape' ) ),
		'surface'    => zellij_theme_product_attribute( $product, array( 'pa_surface', 'surface' ) ) ?: zellij_theme_product_meta_value( $product, '_zellij_surface' ),
		'usage'      => zellij_theme_product_attribute( $product, array( 'pa_usage', 'usage' ) ) ?: zellij_theme_product_meta_value( $product, '_zellij_usage' ),
		'origin'     => zellij_theme_product_attribute( $product, array( 'pa_country-of-origin', 'country-of-origin' ) ) ?: zellij_theme_product_meta_value( $product, '_zellij_country_of_origin' ),
		'price_unit' => zellij_theme_product_meta_value( $product, '_zellij_unit' ),
		'handmade'   => '1' === $product->get_meta( '_zellij_handmade', true ) ? 'Handmade / artisanal' : '',
	) );
}

function zellij_theme_product_images( WC_Product $product ) {
	$ids = array_filter( array_unique( array_merge( array( $product->get_image_id() ), $product->get_gallery_image_ids() ) ) );
	return array_values( array_filter( array_map( function ( $id ) {
		return wp_get_attachment_image_url( $id, 'full' ) ?: '';
	}, $ids ) ) );
}

function zellij_theme_schema_brand( WC_Product $product ) {
	foreach ( array( 'product_brand', 'pwb-brand', 'yith_product_brand' ) as $taxonomy ) {
		if ( taxonomy_exists( $taxonomy ) ) {
			$terms = get_the_terms( $product->get_id(), $taxonomy );
			if ( is_array( $terms ) && isset( $terms[0] ) ) {
				return $terms[0]->name;
			}
		}
	}
	$settings = get_option( 'zellij_site_settings', array() );
	if ( is_array( $settings ) && ! empty( $settings['brand']['name'] ) ) {
		return wp_strip_all_tags( $settings['brand']['name'] );
	}
	return get_bloginfo( 'name' );
}

function zellij_theme_schema_offer( WC_Product $product, $url ) {
	$price = $product->get_price();
	if ( '' === $price ) {
		return null;
	}
	return array(
		'@type'         => 'Offer',
		'url'           => $url,
		'priceCurrency' => get_woocommerce_currency(),
		'price'         => wc_format_decimal( $price, wc_get_price_decimals() ),
		'availability'  => zellij_theme_schema_availability( $product ),
		'itemCondition' => 'https://schema.org/NewCondition',
	);
}

function zellij_theme_schema_add_properties( array &$schema, array $values ) {
	foreach ( array( 'color', 'pattern', 'material', 'model', 'size' ) as $native_property ) {
		if ( ! empty( $values[ $native_property ] ) ) {
			$schema[ $native_property ] = $values[ $native_property ];
		}
	}
	if ( ! empty( $values['category'] ) ) {
		$schema['category'] = $values['category'];
	}
	$labels = array(
		'collection' => 'Collection', 'finish' => 'Finish', 'thickness' => 'Tile thickness',
		'shape' => 'Shape', 'surface' => 'Surface type', 'usage' => 'Indoor / outdoor and wall / floor use',
		'origin' => 'Country of origin', 'price_unit' => 'Price unit', 'handmade' => 'Production method',
	);
	foreach ( $labels as $key => $label ) {
		if ( ! empty( $values[ $key ] ) ) {
			$schema['additionalProperty'][] = array( '@type' => 'PropertyValue', 'name' => $label, 'value' => $values[ $key ] );
		}
	}
	if ( empty( $schema['additionalProperty'] ) ) {
		unset( $schema['additionalProperty'] );
	}
}

function zellij_theme_schema_reviews( WC_Product $product ) {
	$data = array();
	if ( $product->get_review_count() > 0 && $product->get_average_rating() > 0 ) {
		$data['aggregateRating'] = array(
			'@type'       => 'AggregateRating',
			'ratingValue' => (string) $product->get_average_rating(),
			'reviewCount' => (int) $product->get_review_count(),
		);
		$comments = get_comments( array( 'post_id' => $product->get_id(), 'status' => 'approve', 'type' => 'review', 'number' => 10 ) );
		foreach ( $comments as $comment ) {
			$rating = (int) get_comment_meta( $comment->comment_ID, 'rating', true );
			if ( $rating < 1 ) {
				continue;
			}
			$data['review'][] = array(
				'@type'        => 'Review',
				'author'       => array( '@type' => 'Person', 'name' => $comment->comment_author ),
				'datePublished'=> get_comment_date( DATE_W3C, $comment ),
				'reviewBody'   => wp_strip_all_tags( $comment->comment_content ),
				'reviewRating' => array( '@type' => 'Rating', 'ratingValue' => $rating, 'bestRating' => 5 ),
			);
		}
	}
	return $data;
}

function zellij_theme_product_schema( WC_Product $product ) {
	$url         = zellij_theme_product_url( $product );
	$description = wp_strip_all_tags( $product->get_short_description() ?: $product->get_description() );
	$base        = array(
		'@type'       => $product->is_type( 'variable' ) ? 'ProductGroup' : 'Product',
		'@id'         => $url . '#product',
		'name'        => $product->get_name(),
		'url'         => $url,
		'description' => $description,
		'image'       => zellij_theme_product_images( $product ),
		'brand'       => array( '@type' => 'Brand', 'name' => zellij_theme_schema_brand( $product ) ),
	);
	if ( $product->get_sku() ) {
		$base['sku'] = $product->get_sku();
	}
	zellij_theme_schema_add_properties( $base, zellij_theme_product_property_values( $product ) );
	$base = array_merge( $base, zellij_theme_schema_reviews( $product ) );

	if ( ! $product->is_type( 'variable' ) ) {
		$offer = zellij_theme_schema_offer( $product, $url );
		if ( $offer ) {
			$base['offers'] = $offer;
		}
		return $base;
	}

	$base['productGroupID'] = $product->get_sku() ?: (string) $product->get_id();
	$varies_by = array();
	foreach ( $product->get_variation_attributes() as $taxonomy => $unused ) {
		$property = str_replace( 'pa_', '', $taxonomy );
		$mapping  = array( 'color' => 'color', 'size' => 'size', 'quantity' => 'size', 'material' => 'material', 'model' => 'model', 'pattern' => 'pattern' );
		if ( isset( $mapping[ $property ] ) ) {
			$varies_by[] = 'https://schema.org/' . $mapping[ $property ];
		}
	}
	if ( $varies_by ) {
		$base['variesBy'] = array_values( array_unique( $varies_by ) );
	}

	foreach ( $product->get_children() as $variation_id ) {
		$variation = wc_get_product( $variation_id );
		if ( ! $variation instanceof WC_Product_Variation || ! $variation->is_visible() ) {
			continue;
		}
		$variation_url = add_query_arg( 'variation_id', $variation_id, $url );
		$variant = array(
			'@type'       => 'Product',
			'@id'         => $url . '#variation-' . $variation_id,
			'name'        => $variation->get_name(),
			'url'         => $variation_url,
			'isVariantOf' => array( '@id' => $url . '#product' ),
			'brand'       => $base['brand'],
		);
		if ( $variation->get_sku() ) {
			$variant['sku'] = $variation->get_sku();
		}
		$images = zellij_theme_product_images( $variation );
		$variant['image'] = $images ?: $base['image'];
		$properties = array_merge( zellij_theme_product_property_values( $product ), zellij_theme_product_property_values( $variation ) );
		foreach ( $variation->get_variation_attributes() as $taxonomy => $slug ) {
			$key  = str_replace( 'attribute_', '', $taxonomy );
			$term = taxonomy_exists( $key ) ? get_term_by( 'slug', $slug, $key ) : false;
			$name = $term && ! is_wp_error( $term ) ? $term->name : $slug;
			$short_key = str_replace( 'pa_', '', $key );
			if ( in_array( $short_key, array( 'color', 'size', 'material', 'model', 'pattern', 'finish' ), true ) ) {
				$properties[ $short_key ] = $name;
			} elseif ( 'quantity' === $short_key ) {
				// Linear-length options are the purchasable size of the variant.
				$properties['size'] = $name;
			}
		}
		zellij_theme_schema_add_properties( $variant, $properties );
		$offer = zellij_theme_schema_offer( $variation, $variation_url );
		if ( $offer ) {
			$variant['offers'] = $offer;
		}
		$base['hasVariant'][] = $variant;
	}
	return $base;
}

function zellij_theme_breadcrumb_schema( WC_Product $product ) {
	$items = array(
		array( '@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => home_url( '/' ) ),
		array( '@type' => 'ListItem', 'position' => 2, 'name' => 'Shop', 'item' => home_url( '/shop/' ) ),
	);
	$terms = get_the_terms( $product->get_id(), 'product_cat' );
	if ( is_array( $terms ) ) {
		foreach ( $terms as $term ) {
			if ( 'uncategorized' === $term->slug ) {
				continue;
			}
			$type = 'collection' === get_term_meta( $term->term_id, '_zellij_frontend_type', true ) ? 'collections' : 'category';
			$items[] = array( '@type' => 'ListItem', 'position' => count( $items ) + 1, 'name' => $term->name, 'item' => home_url( '/' . $type . '/' . $term->slug . '/' ) );
			break;
		}
	}
	$items[] = array( '@type' => 'ListItem', 'position' => count( $items ) + 1, 'name' => $product->get_name(), 'item' => zellij_theme_product_url( $product ) );
	return array( '@type' => 'BreadcrumbList', '@id' => zellij_theme_product_url( $product ) . '#breadcrumb', 'itemListElement' => $items );
}

function zellij_theme_product_seo_head() {
	$product = zellij_theme_requested_product();
	if ( ! $product ) {
		return;
	}
	$url = zellij_theme_product_url( $product );
	echo '<link rel="canonical" href="' . esc_url( $url ) . '">' . "\n";
	if ( ! apply_filters( 'zellij_theme_output_product_schema', true, $product ) ) {
		return;
	}
	$graph = array(
		'@context' => 'https://schema.org',
		'@graph'   => array( zellij_theme_product_schema( $product ), zellij_theme_breadcrumb_schema( $product ) ),
	);
	echo '<script type="application/ld+json">' . wp_json_encode( $graph, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>' . "\n";
}
add_action( 'wp_head', 'zellij_theme_product_seo_head', 3 );

/**
 * Server-rendered metadata for the React-powered Our Story route.
 * Keeping this in WordPress ensures search engines receive the title,
 * description, canonical URL and a single schema graph in the initial HTML.
 */
function zellij_theme_is_story_request() {
	if ( is_admin() ) {
		return false;
	}
	$request_path = trim( (string) wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ) ), PHP_URL_PATH ), '/' );
	$home_path    = trim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
	if ( $home_path && 0 === strpos( $request_path, $home_path . '/' ) ) {
		$request_path = substr( $request_path, strlen( $home_path ) + 1 );
	}
	return 'story' === trim( $request_path, '/' );
}

function zellij_theme_story_settings() {
	$settings = get_option( 'zellij_site_settings', array() );
	return is_array( $settings['story'] ?? null ) ? $settings['story'] : array();
}

function zellij_theme_story_document_title( $title ) {
	if ( ! zellij_theme_is_story_request() ) {
		return $title;
	}
	$story = zellij_theme_story_settings();
	return wp_strip_all_tags( $story['seo_title'] ?? 'Our Story | KASBAH Moroccan Zellij from Fez' );
}
add_filter( 'pre_get_document_title', 'zellij_theme_story_document_title', 20 );

function zellij_theme_story_seo_head() {
	if ( ! zellij_theme_is_story_request() ) {
		return;
	}

	$settings    = get_option( 'zellij_site_settings', array() );
	$story       = is_array( $settings['story'] ?? null ) ? $settings['story'] : array();
	$brand       = is_array( $settings['brand'] ?? null ) ? $settings['brand'] : array();
	$page_url    = home_url( '/story/' );
	$home_url    = home_url( '/' );
	$org_id      = $home_url . '#organization';
	$title       = wp_strip_all_tags( $story['seo_title'] ?? 'Our Story | KASBAH Moroccan Zellij from Fez' );
	$description = wp_strip_all_tags( $story['meta_description'] ?? 'Discover the story of KASBAH, rooted in Fez since 2006 and dedicated to authentic Moroccan Zellij, handmade craftsmanship and contemporary design.' );
	$logo_id     = absint( $brand['logo_id'] ?? 0 );
	$logo_url    = $logo_id ? wp_get_attachment_image_url( $logo_id, 'full' ) : '';

	echo '<meta name="description" content="' . esc_attr( $description ) . '">' . "\n";
	echo '<link rel="canonical" href="' . esc_url( $page_url ) . '">' . "\n";
	echo '<meta property="og:title" content="' . esc_attr( $title ) . '">' . "\n";
	echo '<meta property="og:description" content="' . esc_attr( $description ) . '">' . "\n";
	echo '<meta property="og:type" content="website">' . "\n";

	$organization = zellij_theme_organization_schema( $brand, $logo_url, $home_url );

	$graph = array(
		'@context' => 'https://schema.org',
		'@graph'   => array(
			$organization,
			array(
				'@type'       => 'AboutPage',
				'@id'         => $page_url . '#webpage',
				'url'         => $page_url,
				'name'        => $title,
				'description' => $description,
				'about'       => array( '@id' => $org_id ),
				'breadcrumb'  => array( '@id' => $page_url . '#breadcrumb' ),
			),
			array(
				'@type'           => 'BreadcrumbList',
				'@id'             => $page_url . '#breadcrumb',
				'itemListElement' => array(
					array( '@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => $home_url ),
					array( '@type' => 'ListItem', 'position' => 2, 'name' => 'Our Story', 'item' => $page_url ),
				),
			),
		),
	);
	echo '<script type="application/ld+json">' . wp_json_encode( $graph, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>' . "\n";
}
add_action( 'wp_head', 'zellij_theme_story_seo_head', 3 );

/**
 * Server-rendered metadata and contact schema for the React Contact route.
 */
function zellij_theme_is_contact_request() {
	if ( is_admin() ) {
		return false;
	}
	$request_path = trim( (string) wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ) ), PHP_URL_PATH ), '/' );
	$home_path    = trim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
	if ( $home_path && 0 === strpos( $request_path, $home_path . '/' ) ) {
		$request_path = substr( $request_path, strlen( $home_path ) + 1 );
	}
	return 'contact' === trim( $request_path, '/' );
}

function zellij_theme_contact_document_title( $title ) {
	return zellij_theme_is_contact_request() ? 'Contact KASBAH | Handmade Moroccan Zellij' : $title;
}
add_filter( 'pre_get_document_title', 'zellij_theme_contact_document_title', 20 );

function zellij_theme_contact_seo_head() {
	if ( ! zellij_theme_is_contact_request() ) {
		return;
	}

	$settings    = get_option( 'zellij_site_settings', array() );
	$brand       = is_array( $settings['brand'] ?? null ) ? $settings['brand'] : array();
	$page_url    = home_url( '/contact/' );
	$home_url    = home_url( '/' );
	$title       = 'Contact KASBAH | Handmade Moroccan Zellij';
	$description = 'Contact KASBAH for handmade Moroccan Zellij samples, specifications, quantities, shipping and custom project support.';
	$logo_id     = absint( $brand['logo_id'] ?? 0 );
	$logo_url    = $logo_id ? wp_get_attachment_image_url( $logo_id, 'full' ) : '';
	$organization = zellij_theme_organization_schema( $brand, $logo_url, $home_url );

	echo '<meta name="description" content="' . esc_attr( $description ) . '">' . "\n";
	echo '<link rel="canonical" href="' . esc_url( $page_url ) . '">' . "\n";
	echo '<meta property="og:title" content="' . esc_attr( $title ) . '">' . "\n";
	echo '<meta property="og:description" content="' . esc_attr( $description ) . '">' . "\n";
	echo '<meta property="og:type" content="website">' . "\n";

	$graph = array(
		'@context' => 'https://schema.org',
		'@graph'   => array(
			$organization,
			array(
				'@type'       => 'ContactPage',
				'@id'         => $page_url . '#webpage',
				'url'         => $page_url,
				'name'        => $title,
				'description' => $description,
				'about'       => array( '@id' => $home_url . '#organization' ),
			),
		),
	);
	echo '<script type="application/ld+json">' . wp_json_encode( $graph, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>' . "\n";
}
add_action( 'wp_head', 'zellij_theme_contact_seo_head', 3 );

/**
 * Server-rendered metadata for the React-powered Trade Program route.
 */
function zellij_theme_is_trade_request() {
	if ( is_admin() ) {
		return false;
	}
	$request_path = trim( (string) wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ) ), PHP_URL_PATH ), '/' );
	$home_path    = trim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
	if ( $home_path && 0 === strpos( $request_path, $home_path . '/' ) ) {
		$request_path = substr( $request_path, strlen( $home_path ) + 1 );
	}
	return 'trade' === trim( $request_path, '/' );
}

function zellij_theme_trade_settings() {
	$settings = get_option( 'zellij_site_settings', array() );
	return is_array( $settings['trade'] ?? null ) ? $settings['trade'] : array();
}

function zellij_theme_trade_document_title( $title ) {
	if ( ! zellij_theme_is_trade_request() ) {
		return $title;
	}
	$trade = zellij_theme_trade_settings();
	return wp_strip_all_tags( $trade['seo_title'] ?? 'Trade Program | Kasbah Moroccan Zellij for Professionals' );
}
add_filter( 'pre_get_document_title', 'zellij_theme_trade_document_title', 20 );

function zellij_theme_trade_seo_head() {
	if ( ! zellij_theme_is_trade_request() ) {
		return;
	}

	$settings    = get_option( 'zellij_site_settings', array() );
	$trade       = is_array( $settings['trade'] ?? null ) ? $settings['trade'] : array();
	$brand       = is_array( $settings['brand'] ?? null ) ? $settings['brand'] : array();
	$page_url    = home_url( '/trade/' );
	$home_url    = home_url( '/' );
	$org_id      = $home_url . '#organization';
	$title       = wp_strip_all_tags( $trade['seo_title'] ?? 'Trade Program | Kasbah Moroccan Zellij for Professionals' );
	$description = wp_strip_all_tags( $trade['meta_description'] ?? 'Join the Kasbah Trade Program for architects, designers and professionals. Discover authentic handmade Moroccan Zellij, project support, samples and tailored solutions.' );
	$logo_id     = absint( $brand['logo_id'] ?? 0 );
	$logo_url    = $logo_id ? wp_get_attachment_image_url( $logo_id, 'full' ) : '';
	$hero_id     = absint( $trade['hero_image_id'] ?? 0 );
	$hero_url    = $hero_id ? wp_get_attachment_image_url( $hero_id, 'full' ) : '';

	echo '<meta name="description" content="' . esc_attr( $description ) . '">' . "\n";
	echo '<link rel="canonical" href="' . esc_url( $page_url ) . '">' . "\n";
	echo '<meta property="og:title" content="' . esc_attr( $title ) . '">' . "\n";
	echo '<meta property="og:description" content="' . esc_attr( $description ) . '">' . "\n";
	echo '<meta property="og:type" content="website">' . "\n";
	if ( $hero_url ) {
		echo '<meta property="og:image" content="' . esc_url( $hero_url ) . '">' . "\n";
	}

	$organization = zellij_theme_organization_schema( $brand, $logo_url, $home_url );

	$service = array(
		'@type'       => 'Service',
		'@id'         => $page_url . '#trade-program',
		'name'        => 'Kasbah Trade Program',
		'serviceType' => 'Moroccan Zellij trade and project support',
		'description' => $description,
		'url'         => $page_url,
		'provider'    => array( '@id' => $org_id ),
		'audience'    => array(
			array( '@type' => 'Audience', 'audienceType' => 'Architects' ),
			array( '@type' => 'Audience', 'audienceType' => 'Interior designers' ),
			array( '@type' => 'Audience', 'audienceType' => 'Hospitality and property professionals' ),
		),
	);
	if ( $hero_url ) {
		$service['image'] = $hero_url;
	}

	$graph = array(
		'@context' => 'https://schema.org',
		'@graph'   => array(
			$organization,
			$service,
			array(
				'@type'       => 'WebPage',
				'@id'         => $page_url . '#webpage',
				'url'         => $page_url,
				'name'        => $title,
				'description' => $description,
				'about'       => array( '@id' => $page_url . '#trade-program' ),
				'breadcrumb'  => array( '@id' => $page_url . '#breadcrumb' ),
			),
			array(
				'@type'           => 'BreadcrumbList',
				'@id'             => $page_url . '#breadcrumb',
				'itemListElement' => array(
					array( '@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => $home_url ),
					array( '@type' => 'ListItem', 'position' => 2, 'name' => 'Trade Program', 'item' => $page_url ),
				),
			),
		),
	);
	echo '<script type="application/ld+json">' . wp_json_encode( $graph, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>' . "\n";
}
add_action( 'wp_head', 'zellij_theme_trade_seo_head', 3 );

/**
 * Server-rendered metadata and FAQPage structured data for the React FAQ route.
 */
function zellij_theme_is_faq_request() {
	if ( is_admin() ) {
		return false;
	}
	$request_path = trim( (string) wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ) ), PHP_URL_PATH ), '/' );
	$home_path    = trim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
	if ( $home_path && 0 === strpos( $request_path, $home_path . '/' ) ) {
		$request_path = substr( $request_path, strlen( $home_path ) + 1 );
	}
	return 'faq' === trim( $request_path, '/' );
}

function zellij_theme_faq_settings() {
	$settings = get_option( 'zellij_site_settings', array() );
	return is_array( $settings['faq'] ?? null ) ? $settings['faq'] : array();
}

function zellij_theme_faq_document_title( $title ) {
	if ( ! zellij_theme_is_faq_request() ) {
		return $title;
	}
	$faq = zellij_theme_faq_settings();
	return wp_strip_all_tags( $faq['seo_title'] ?? 'Moroccan Zellij FAQ | Kasbah' );
}
add_filter( 'pre_get_document_title', 'zellij_theme_faq_document_title', 20 );

function zellij_theme_faq_entities( array $faq ) {
	$entities = array();
	foreach ( array( 'about', 'choosing', 'ordering', 'installation', 'applications', 'shipping', 'care', 'trade' ) as $section ) {
		$questions = is_array( $faq[ $section . '_questions' ] ?? null ) ? $faq[ $section . '_questions' ] : array();
		foreach ( $questions as $item ) {
			if ( ! is_array( $item ) || isset( $item['enabled'] ) && ! in_array( (string) $item['enabled'], array( '1', 'true', 'on' ), true ) ) {
				continue;
			}
			$question = trim( wp_strip_all_tags( $item['question'] ?? '' ) );
			$answer   = trim( wp_strip_all_tags( $item['answer'] ?? '' ) );
			if ( '' === $question || '' === $answer ) {
				continue;
			}
			$entities[] = array(
				'@type'          => 'Question',
				'name'           => $question,
				'acceptedAnswer' => array( '@type' => 'Answer', 'text' => $answer ),
			);
		}
	}
	return $entities;
}

function zellij_theme_faq_seo_head() {
	if ( ! zellij_theme_is_faq_request() ) {
		return;
	}

	$settings    = get_option( 'zellij_site_settings', array() );
	$faq         = is_array( $settings['faq'] ?? null ) ? $settings['faq'] : array();
	$brand       = is_array( $settings['brand'] ?? null ) ? $settings['brand'] : array();
	$page_url    = home_url( '/faq/' );
	$home_url    = home_url( '/' );
	$org_id      = $home_url . '#organization';
	$title       = wp_strip_all_tags( $faq['seo_title'] ?? 'Moroccan Zellij FAQ | Kasbah' );
	$description = wp_strip_all_tags( $faq['meta_description'] ?? 'Find answers about Kasbah Moroccan Zellij, including colors, quantities, installation, bathrooms, kitchens, shipping, maintenance and professional projects.' );
	$logo_id     = absint( $brand['logo_id'] ?? 0 );
	$logo_url    = $logo_id ? wp_get_attachment_image_url( $logo_id, 'full' ) : '';
	$hero_id     = absint( $faq['hero_image_id'] ?? 0 );
	$hero_url    = $hero_id ? wp_get_attachment_image_url( $hero_id, 'full' ) : '';

	echo '<meta name="description" content="' . esc_attr( $description ) . '">' . "\n";
	echo '<link rel="canonical" href="' . esc_url( $page_url ) . '">' . "\n";
	echo '<meta property="og:title" content="' . esc_attr( $title ) . '">' . "\n";
	echo '<meta property="og:description" content="' . esc_attr( $description ) . '">' . "\n";
	echo '<meta property="og:type" content="website">' . "\n";
	if ( $hero_url ) {
		echo '<meta property="og:image" content="' . esc_url( $hero_url ) . '">' . "\n";
	}

	$organization = zellij_theme_organization_schema( $brand, $logo_url, $home_url );

	$faq_page = array(
		'@type'       => 'FAQPage',
		'@id'         => $page_url . '#webpage',
		'url'         => $page_url,
		'name'        => $title,
		'description' => $description,
		'about'       => array( '@id' => $org_id ),
		'breadcrumb'  => array( '@id' => $page_url . '#breadcrumb' ),
		'mainEntity'  => zellij_theme_faq_entities( $faq ),
	);
	if ( $hero_url ) {
		$faq_page['primaryImageOfPage'] = array( '@type' => 'ImageObject', 'url' => $hero_url );
	}

	$graph = array(
		'@context' => 'https://schema.org',
		'@graph'   => array(
			$organization,
			$faq_page,
			array(
				'@type'           => 'BreadcrumbList',
				'@id'             => $page_url . '#breadcrumb',
				'itemListElement' => array(
					array( '@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => $home_url ),
					array( '@type' => 'ListItem', 'position' => 2, 'name' => 'FAQ', 'item' => $page_url ),
				),
			),
		),
	);
	echo '<script type="application/ld+json">' . wp_json_encode( $graph, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>' . "\n";
}
add_action( 'wp_head', 'zellij_theme_faq_seo_head', 3 );

/**
 * Server-rendered metadata for the native, editor-managed Privacy Policy page.
 */
function zellij_theme_is_privacy_request() {
	if ( is_admin() ) {
		return false;
	}
	$request_path = trim( (string) wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ) ), PHP_URL_PATH ), '/' );
	$home_path    = trim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
	if ( $home_path && 0 === strpos( $request_path, $home_path . '/' ) ) {
		$request_path = substr( $request_path, strlen( $home_path ) + 1 );
	}
	return 'privacy' === trim( $request_path, '/' );
}

function zellij_theme_privacy_document_title( $title ) {
	return zellij_theme_is_privacy_request() ? 'Privacy Policy | Kasbah' : $title;
}
add_filter( 'pre_get_document_title', 'zellij_theme_privacy_document_title', 20 );

function zellij_theme_privacy_seo_head() {
	if ( ! zellij_theme_is_privacy_request() ) {
		return;
	}
	$page_url    = home_url( '/privacy/' );
	$home_url    = home_url( '/' );
	$title       = 'Privacy Policy | Kasbah';
	$description = 'Learn how Kasbah handles personal information for WooCommerce orders, accounts, enquiries, newsletters, wishlists and website use.';

	echo '<meta name="description" content="' . esc_attr( $description ) . '">' . "\n";
	echo '<link rel="canonical" href="' . esc_url( $page_url ) . '">' . "\n";
	echo '<meta property="og:title" content="' . esc_attr( $title ) . '">' . "\n";
	echo '<meta property="og:description" content="' . esc_attr( $description ) . '">' . "\n";
	echo '<meta property="og:type" content="website">' . "\n";

	$graph = array(
		'@context' => 'https://schema.org',
		'@graph'   => array(
			array(
				'@type'       => 'WebPage',
				'@id'         => $page_url . '#webpage',
				'url'         => $page_url,
				'name'        => $title,
				'description' => $description,
				'breadcrumb'  => array( '@id' => $page_url . '#breadcrumb' ),
			),
			array(
				'@type'           => 'BreadcrumbList',
				'@id'             => $page_url . '#breadcrumb',
				'itemListElement' => array(
					array( '@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => $home_url ),
					array( '@type' => 'ListItem', 'position' => 2, 'name' => 'Privacy Policy', 'item' => $page_url ),
				),
			),
		),
	);
	echo '<script type="application/ld+json">' . wp_json_encode( $graph, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>' . "\n";
}
add_action( 'wp_head', 'zellij_theme_privacy_seo_head', 3 );

/**
 * Server-rendered metadata for the native, editor-managed Terms page.
 */
function zellij_theme_is_terms_request() {
	if ( is_admin() ) {
		return false;
	}
	$request_path = trim( (string) wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ) ), PHP_URL_PATH ), '/' );
	$home_path    = trim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
	if ( $home_path && 0 === strpos( $request_path, $home_path . '/' ) ) {
		$request_path = substr( $request_path, strlen( $home_path ) + 1 );
	}
	return 'terms' === trim( $request_path, '/' );
}

function zellij_theme_terms_document_title( $title ) {
	return zellij_theme_is_terms_request() ? 'Terms & Conditions | Kasbah' : $title;
}
add_filter( 'pre_get_document_title', 'zellij_theme_terms_document_title', 20 );

function zellij_theme_terms_seo_head() {
	if ( ! zellij_theme_is_terms_request() ) {
		return;
	}
	$page_url    = home_url( '/terms/' );
	$home_url    = home_url( '/' );
	$title       = 'Terms & Conditions | Kasbah';
	$description = 'Terms for using Kasbah and purchasing handmade Moroccan Zellij, samples, decorative pieces, accessories and project-specific products.';

	echo '<meta name="description" content="' . esc_attr( $description ) . '">' . "\n";
	echo '<link rel="canonical" href="' . esc_url( $page_url ) . '">' . "\n";
	echo '<meta property="og:title" content="' . esc_attr( $title ) . '">' . "\n";
	echo '<meta property="og:description" content="' . esc_attr( $description ) . '">' . "\n";
	echo '<meta property="og:type" content="website">' . "\n";

	$graph = array(
		'@context' => 'https://schema.org',
		'@graph'   => array(
			array(
				'@type'       => 'WebPage',
				'@id'         => $page_url . '#webpage',
				'url'         => $page_url,
				'name'        => $title,
				'description' => $description,
				'breadcrumb'  => array( '@id' => $page_url . '#breadcrumb' ),
			),
			array(
				'@type'           => 'BreadcrumbList',
				'@id'             => $page_url . '#breadcrumb',
				'itemListElement' => array(
					array( '@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => $home_url ),
					array( '@type' => 'ListItem', 'position' => 2, 'name' => 'Terms & Conditions', 'item' => $page_url ),
				),
			),
		),
	);
	echo '<script type="application/ld+json">' . wp_json_encode( $graph, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>' . "\n";
}
add_action( 'wp_head', 'zellij_theme_terms_seo_head', 3 );

/**
 * Server-rendered metadata for the native, editor-managed Shipping page.
 */
function zellij_theme_is_shipping_request() {
	if ( is_admin() ) {
		return false;
	}
	$request_path = trim( (string) wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ) ), PHP_URL_PATH ), '/' );
	$home_path    = trim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
	if ( $home_path && 0 === strpos( $request_path, $home_path . '/' ) ) {
		$request_path = substr( $request_path, strlen( $home_path ) + 1 );
	}
	return 'shipping' === trim( $request_path, '/' );
}

function zellij_theme_shipping_document_title( $title ) {
	return zellij_theme_is_shipping_request() ? 'Shipping & Delivery | Handmade Moroccan Zellij | Kasbah' : $title;
}
add_filter( 'pre_get_document_title', 'zellij_theme_shipping_document_title', 20 );

function zellij_theme_shipping_seo_head() {
	if ( ! zellij_theme_is_shipping_request() ) {
		return;
	}
	$page_url    = home_url( '/shipping/' );
	$home_url    = home_url( '/' );
	$title       = 'Shipping & Delivery | Handmade Moroccan Zellij | Kasbah';
	$description = 'Learn how Kasbah prepares and packs handmade Moroccan Zellij, including production timing, international delivery enquiries, project orders and shipment care.';

	echo '<meta name="description" content="' . esc_attr( $description ) . '">' . "\n";
	echo '<link rel="canonical" href="' . esc_url( $page_url ) . '">' . "\n";
	echo '<meta property="og:title" content="' . esc_attr( $title ) . '">' . "\n";
	echo '<meta property="og:description" content="' . esc_attr( $description ) . '">' . "\n";
	echo '<meta property="og:type" content="website">' . "\n";

	$graph = array(
		'@context' => 'https://schema.org',
		'@graph'   => array(
			array(
				'@type'       => 'WebPage',
				'@id'         => $page_url . '#webpage',
				'url'         => $page_url,
				'name'        => $title,
				'description' => $description,
				'breadcrumb'  => array( '@id' => $page_url . '#breadcrumb' ),
			),
			array(
				'@type'           => 'BreadcrumbList',
				'@id'             => $page_url . '#breadcrumb',
				'itemListElement' => array(
					array( '@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => $home_url ),
					array( '@type' => 'ListItem', 'position' => 2, 'name' => 'Shipping', 'item' => $page_url ),
				),
			),
		),
	);
	echo '<script type="application/ld+json">' . wp_json_encode( $graph, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>' . "\n";
}
add_action( 'wp_head', 'zellij_theme_shipping_seo_head', 3 );

/**
 * Server-rendered metadata for the native, editor-managed Returns & Refunds page.
 */
function zellij_theme_is_returns_request() {
	if ( is_admin() ) {
		return false;
	}
	$request_path = trim( (string) wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ) ), PHP_URL_PATH ), '/' );
	$home_path    = trim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
	if ( $home_path && 0 === strpos( $request_path, $home_path . '/' ) ) {
		$request_path = substr( $request_path, strlen( $home_path ) + 1 );
	}
	return 'returns' === trim( $request_path, '/' );
}

function zellij_theme_returns_document_title( $title ) {
	return zellij_theme_is_returns_request() ? 'Returns & Refunds | Kasbah Moroccan Zellij' : $title;
}
add_filter( 'pre_get_document_title', 'zellij_theme_returns_document_title', 20 );

function zellij_theme_returns_seo_head() {
	if ( ! zellij_theme_is_returns_request() ) {
		return;
	}
	$page_url    = home_url( '/returns/' );
	$home_url    = home_url( '/' );
	$title       = 'Returns & Refunds | Kasbah Moroccan Zellij';
	$description = 'Learn about returns, damaged orders, refunds and handmade Zellij variations when ordering authentic Moroccan tiles from Kasbah.';

	echo '<meta name="description" content="' . esc_attr( $description ) . '">' . "\n";
	echo '<link rel="canonical" href="' . esc_url( $page_url ) . '">' . "\n";
	echo '<meta property="og:title" content="' . esc_attr( $title ) . '">' . "\n";
	echo '<meta property="og:description" content="' . esc_attr( $description ) . '">' . "\n";
	echo '<meta property="og:type" content="website">' . "\n";

	$graph = array(
		'@context' => 'https://schema.org',
		'@graph'   => array(
			array(
				'@type'       => 'WebPage',
				'@id'         => $page_url . '#webpage',
				'url'         => $page_url,
				'name'        => $title,
				'description' => $description,
				'breadcrumb'  => array( '@id' => $page_url . '#breadcrumb' ),
			),
			array(
				'@type'           => 'BreadcrumbList',
				'@id'             => $page_url . '#breadcrumb',
				'itemListElement' => array(
					array( '@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => $home_url ),
					array( '@type' => 'ListItem', 'position' => 2, 'name' => 'Returns & Refunds', 'item' => $page_url ),
				),
			),
		),
	);
	echo '<script type="application/ld+json">' . wp_json_encode( $graph, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>' . "\n";
}
add_action( 'wp_head', 'zellij_theme_returns_seo_head', 3 );

/**
 * Server-rendered metadata for the native, editor-managed Installation Guide.
 */
function zellij_theme_is_installation_request() {
	if ( is_admin() ) {
		return false;
	}
	$request_path = trim( (string) wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ) ), PHP_URL_PATH ), '/' );
	$home_path    = trim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
	if ( $home_path && 0 === strpos( $request_path, $home_path . '/' ) ) {
		$request_path = substr( $request_path, strlen( $home_path ) + 1 );
	}
	return 'installation' === trim( $request_path, '/' );
}

function zellij_theme_installation_document_title( $title ) {
	return zellij_theme_is_installation_request() ? 'How to Install Moroccan Zellij | Kasbah Installation Guide' : $title;
}
add_filter( 'pre_get_document_title', 'zellij_theme_installation_document_title', 20 );

function zellij_theme_installation_faq_entities() {
	$page = get_page_by_path( 'installation', OBJECT, 'page' );
	if ( ! $page ) {
		return array();
	}
	$entities = array();
	if ( preg_match_all( '#<details[^>]*>\s*<summary[^>]*>(.*?)</summary>\s*<p[^>]*>(.*?)</p>\s*</details>#si', $page->post_content, $matches, PREG_SET_ORDER ) ) {
		foreach ( $matches as $match ) {
			$question = trim( wp_strip_all_tags( $match[1] ) );
			$answer   = trim( wp_strip_all_tags( $match[2] ) );
			if ( $question && $answer ) {
				$entities[] = array(
					'@type'          => 'Question',
					'name'           => $question,
					'acceptedAnswer' => array( '@type' => 'Answer', 'text' => $answer ),
				);
			}
		}
	}
	return $entities;
}

function zellij_theme_installation_seo_head() {
	if ( ! zellij_theme_is_installation_request() ) {
		return;
	}
	$page_url    = home_url( '/installation/' );
	$home_url    = home_url( '/' );
	$title       = 'How to Install Moroccan Zellij | Kasbah Installation Guide';
	$description = 'Learn how to prepare, install, grout, seal and care for authentic handmade Kasbah Moroccan Zellij for bathrooms, kitchens, walls and floors.';
	$page        = get_page_by_path( 'installation', OBJECT, 'page' );
	$hero_id     = $page ? get_post_thumbnail_id( $page->ID ) : 0;
	$hero_url    = $hero_id ? wp_get_attachment_image_url( $hero_id, 'full' ) : '';

	echo '<meta name="description" content="' . esc_attr( $description ) . '">' . "\n";
	echo '<link rel="canonical" href="' . esc_url( $page_url ) . '">' . "\n";
	echo '<meta property="og:title" content="' . esc_attr( $title ) . '">' . "\n";
	echo '<meta property="og:description" content="' . esc_attr( $description ) . '">' . "\n";
	echo '<meta property="og:type" content="article">' . "\n";
	echo '<meta property="og:url" content="' . esc_url( $page_url ) . '">' . "\n";
	if ( $hero_url ) {
		echo '<meta property="og:image" content="' . esc_url( $hero_url ) . '">' . "\n";
	}

	$graph = array(
		'@context' => 'https://schema.org',
		'@graph'   => array(
			array(
				'@type'       => 'WebPage',
				'@id'         => $page_url . '#webpage',
				'url'         => $page_url,
				'name'        => $title,
				'description' => $description,
				'breadcrumb'  => array( '@id' => $page_url . '#breadcrumb' ),
				'primaryImageOfPage' => $hero_url ? array( '@type' => 'ImageObject', 'url' => $hero_url ) : null,
			),
			array(
				'@type'           => 'BreadcrumbList',
				'@id'             => $page_url . '#breadcrumb',
				'itemListElement' => array(
					array( '@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => $home_url ),
					array( '@type' => 'ListItem', 'position' => 2, 'name' => 'Installation Guide', 'item' => $page_url ),
				),
			),
		),
	);
	$graph['@graph'][0] = array_filter( $graph['@graph'][0], static fn( $value ) => null !== $value );
	$faq_entities = zellij_theme_installation_faq_entities();
	if ( $faq_entities ) {
		$graph['@graph'][] = array(
			'@type'      => 'FAQPage',
			'@id'        => $page_url . '#faq',
			'mainEntity' => $faq_entities,
		);
	}
	echo '<script type="application/ld+json">' . wp_json_encode( $graph, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>' . "\n";
}
add_action( 'wp_head', 'zellij_theme_installation_seo_head', 3 );
