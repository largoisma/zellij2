<?php
/**
 * One-time CLI importer from the original Supabase storefront into WordPress.
 */

require dirname( __DIR__, 4 ) . '/wp-load.php';

if ( PHP_SAPI !== 'cli' ) {
	exit( "This importer is CLI-only.\n" );
}

$payload = json_decode( stream_get_contents( STDIN ), true );
if ( ! is_array( $payload ) ) {
	exit( "Invalid import payload.\n" );
}

zellij_register_content_types();

function zellij_import_upsert_post( $post_type, $slug, $args ) {
	$existing = get_posts(
		array(
			'post_type'      => $post_type,
			'post_status'    => 'any',
			'name'           => sanitize_title( $slug ),
			'posts_per_page' => 1,
			'fields'         => 'ids',
		)
	);
	if ( $existing ) {
		$args['ID'] = $existing[0];
	}
	$args['post_type'] = $post_type;
	$args['post_name'] = sanitize_title( $slug );
	return wp_insert_post( $args, true );
}

function zellij_import_meta( $post_id, $values ) {
	foreach ( $values as $key => $value ) {
		update_post_meta( $post_id, $key, $value );
	}
}

$settings = array();
foreach ( $payload['settings'] ?? array() as $row ) {
	if ( isset( $row['key'] ) && is_array( $row['value'] ?? null ) ) {
		$settings[ $row['key'] ] = $row['value'];
	}
}
update_option( 'zellij_site_settings', $settings, false );

$term_map = array();
foreach ( $payload['taxonomies'] ?? array() as $row ) {
	$type = $row['type'] ?? '';
	$taxonomy = zellij_taxonomy_map()[ $type ] ?? '';
	if ( ! $taxonomy ) {
		continue;
	}
	$existing = term_exists( $row['slug'], $taxonomy );
	if ( $existing ) {
		$term_id = (int) ( is_array( $existing ) ? $existing['term_id'] : $existing );
		wp_update_term( $term_id, $taxonomy, array( 'name' => $row['name'], 'description' => $row['description'] ?? '', 'slug' => $row['slug'] ) );
	} else {
		$created = wp_insert_term( $row['name'], $taxonomy, array( 'slug' => $row['slug'], 'description' => $row['description'] ?? '' ) );
		if ( is_wp_error( $created ) ) {
			continue;
		}
		$term_id = (int) $created['term_id'];
	}
	update_term_meta( $term_id, '_zellij_source_id', $row['id'] );
	update_term_meta( $term_id, '_zellij_image_url', $row['image_url'] ?? '' );
	update_term_meta( $term_id, '_zellij_hex', $row['hex'] ?? '' );
	update_term_meta( $term_id, '_zellij_featured', ! empty( $row['featured'] ) ? '1' : '0' );
	update_term_meta( $term_id, '_zellij_sort_order', (string) (int) ( $row['sort_order'] ?? 0 ) );
	$term_map[ $row['id'] ] = array( 'id' => $term_id, 'taxonomy' => $taxonomy );
}

$product_map = array();
foreach ( $payload['products'] ?? array() as $row ) {
	$post_id = zellij_import_upsert_post(
		'zellij_product',
		$row['slug'],
		array(
			'post_status'  => ( $row['status'] ?? 'published' ) === 'published' ? 'publish' : 'draft',
			'post_title'   => $row['name'],
			'post_excerpt' => $row['short_description'] ?? '',
			'post_content' => $row['description'] ?? '',
			'menu_order'   => (int) ( $row['sort_order'] ?? 0 ),
		)
	);
	if ( is_wp_error( $post_id ) ) {
		continue;
	}
	$product_map[ $row['id'] ] = $post_id;
	zellij_import_meta(
		$post_id,
		array(
			'_zellij_source_id'      => $row['id'],
			'_zellij_price'          => (string) ( $row['price'] ?? 0 ),
			'_zellij_sale_price'     => isset( $row['sale_price'] ) ? (string) $row['sale_price'] : '',
			'_zellij_sample_price'   => isset( $row['sample_price'] ) ? (string) $row['sample_price'] : '',
			'_zellij_unit'           => $row['unit'] ?? 'per m²',
			'_zellij_sku'            => $row['sku'] ?? '',
			'_zellij_stock'          => (string) (int) ( $row['stock'] ?? 0 ),
			'_zellij_in_stock'       => ! empty( $row['in_stock'] ) ? '1' : '0',
			'_zellij_featured'       => ! empty( $row['featured'] ) ? '1' : '0',
			'_zellij_best_seller'    => ! empty( $row['best_seller'] ) ? '1' : '0',
			'_zellij_images'         => implode( "\n", $row['images'] ?? array() ),
			'_zellij_specs'          => wp_json_encode( $row['specs'] ?? array(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ),
			'_zellij_variants'       => wp_json_encode( $row['product_variants'] ?? array(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ),
			'_zellij_installation'   => $row['installation'] ?? '',
			'_zellij_care'           => $row['care'] ?? '',
			'_zellij_shipping_info'  => $row['shipping_info'] ?? '',
			'_zellij_returns_info'   => $row['returns_info'] ?? '',
		)
	);

	$assignments = array();
	foreach ( $row['product_taxonomies'] ?? array() as $relation ) {
		$mapped = $term_map[ $relation['taxonomy_id'] ] ?? null;
		if ( $mapped ) {
			$assignments[ $mapped['taxonomy'] ][] = $mapped['id'];
		}
	}
	foreach ( $assignments as $taxonomy => $term_ids ) {
		wp_set_object_terms( $post_id, array_map( 'intval', $term_ids ), $taxonomy, false );
	}
}

foreach ( $payload['projects'] ?? array() as $row ) {
	$post_id = zellij_import_upsert_post(
		'zellij_project',
		$row['slug'],
		array(
			'post_status' => 'publish', 'post_title' => $row['title'], 'post_content' => $row['description'] ?? '',
			'menu_order' => (int) ( $row['sort_order'] ?? 0 ),
		)
	);
	if ( is_wp_error( $post_id ) ) continue;
	$related = array();
	foreach ( $row['product_ids'] ?? array() as $source_id ) {
		if ( isset( $product_map[ $source_id ] ) ) $related[] = $product_map[ $source_id ];
	}
	zellij_import_meta( $post_id, array(
		'_zellij_source_id' => $row['id'], '_zellij_location' => $row['location'] ?? '',
		'_zellij_image_url' => $row['image_url'] ?? '', '_zellij_gallery' => implode( "\n", $row['gallery'] ?? array() ),
		'_zellij_product_ids' => implode( ',', $related ), '_zellij_featured' => ! empty( $row['featured'] ) ? '1' : '0',
	) );
}

foreach ( $payload['posts'] ?? array() as $row ) {
	$post_id = zellij_import_upsert_post(
		'zellij_journal',
		$row['slug'],
		array(
			'post_status' => ! empty( $row['published'] ) ? 'publish' : 'draft', 'post_title' => $row['title'],
			'post_excerpt' => $row['excerpt'] ?? '', 'post_content' => $row['body'] ?? '',
			'post_date' => isset( $row['published_at'] ) ? gmdate( 'Y-m-d H:i:s', strtotime( $row['published_at'] ) ) : current_time( 'mysql' ),
		)
	);
	if ( is_wp_error( $post_id ) ) continue;
	zellij_import_meta( $post_id, array(
		'_zellij_source_id' => $row['id'], '_zellij_cover_url' => $row['cover_url'] ?? '',
		'_zellij_category' => $row['category'] ?? '', '_zellij_author' => $row['author'] ?? '',
	) );
}

foreach ( $payload['testimonials'] ?? array() as $row ) {
	$post_id = zellij_import_upsert_post(
		'zellij_testimonial',
		sanitize_title( $row['author'] ),
		array(
			'post_status' => 'publish', 'post_title' => $row['author'], 'post_content' => $row['quote'],
			'menu_order' => (int) ( $row['sort_order'] ?? 0 ),
		)
	);
	if ( is_wp_error( $post_id ) ) continue;
	zellij_import_meta( $post_id, array(
		'_zellij_source_id' => $row['id'], '_zellij_role' => $row['role'] ?? '',
		'_zellij_location' => $row['location'] ?? '', '_zellij_rating' => (string) (int) ( $row['rating'] ?? 5 ),
	) );
}

update_option( 'zellij_content_imported_at', current_time( 'mysql' ), false );

printf(
	"Imported %d settings sections, %d taxonomies, %d products, %d projects, %d journal posts, and %d testimonials.\n",
	count( $settings ), count( $term_map ), count( $product_map ), count( $payload['projects'] ?? array() ),
	count( $payload['posts'] ?? array() ), count( $payload['testimonials'] ?? array() )
);
