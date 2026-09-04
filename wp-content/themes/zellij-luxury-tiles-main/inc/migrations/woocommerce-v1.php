<?php
/**
 * One-time, idempotent migration from the original Zellij content model to
 * native WooCommerce, WordPress posts, menus, and Media Library attachments.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function zellij_migration_legacy_taxonomies() {
	return array(
		'category'   => 'zellij_category',
		'collection' => 'zellij_collection',
		'color'      => 'zellij_color',
		'pattern'    => 'zellij_pattern',
		'shape'      => 'zellij_shape',
		'finish'     => 'zellij_finish',
		'size'       => 'zellij_size',
	);
}

function zellij_migration_label( $key ) {
	return ucwords( str_replace( array( '_', '-' ), ' ', (string) $key ) );
}

function zellij_migration_decode_entities( $value ) {
	if ( is_array( $value ) ) {
		return array_map( 'zellij_migration_decode_entities', $value );
	}
	return is_string( $value ) ? html_entity_decode( $value, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) : $value;
}

function zellij_migration_json_meta( $post_id, $key ) {
	$value = get_post_meta( $post_id, $key, true );
	if ( is_array( $value ) ) {
		return $value;
	}
	$decoded = json_decode( (string) $value, true );
	return is_array( $decoded ) ? $decoded : array();
}

function zellij_migration_media_id( $source, $title = '', $alt = '' ) {
	$source = trim( (string) $source );
	if ( '' === $source ) {
		return 0;
	}
	if ( ctype_digit( $source ) && 'attachment' === get_post_type( (int) $source ) ) {
		return (int) $source;
	}

	$existing = get_posts(
		array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_key'       => '_zellij_source_url',
			'meta_value'     => $source,
		)
	);
	if ( $existing ) {
		return (int) $existing[0];
	}

	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';

	$path       = (string) wp_parse_url( $source, PHP_URL_PATH );
	$local_file = '';
	if ( str_starts_with( $path, '/images/' ) ) {
		$local_file = get_template_directory() . '/public' . $path;
	} elseif ( str_starts_with( $path, '/wp-content/' ) ) {
		$local_file = ABSPATH . ltrim( $path, '/' );
	}

	$filename = sanitize_file_name( basename( $path ?: $source ) );
	if ( ! $filename ) {
		$filename = 'zellij-image.jpg';
	}

	if ( $local_file && is_readable( $local_file ) ) {
		$temp_file = wp_tempnam( $filename );
		if ( ! $temp_file || ! copy( $local_file, $temp_file ) ) {
			return 0;
		}
	} else {
		$remote = str_starts_with( $source, '/' ) ? home_url( $source ) : $source;
		$temp_file = download_url( $remote, 60 );
		if ( is_wp_error( $temp_file ) ) {
			return 0;
		}
	}

	$file = array(
		'name'     => $filename,
		'tmp_name' => $temp_file,
	);
	$attachment_id = media_handle_sideload( $file, 0, $title ?: pathinfo( $filename, PATHINFO_FILENAME ) );
	if ( is_wp_error( $attachment_id ) ) {
		@unlink( $temp_file );
		return 0;
	}
	update_post_meta( $attachment_id, '_zellij_source_url', $source );
	update_post_meta( $attachment_id, '_wp_attachment_image_alt', sanitize_text_field( $alt ?: $title ) );
	return (int) $attachment_id;
}

function zellij_migration_ensure_attribute( $label, $slug ) {
	$slug = wc_sanitize_taxonomy_name( $slug );
	$id   = wc_attribute_taxonomy_id_by_name( $slug );
	if ( ! $id ) {
		$id = wc_create_attribute(
			array(
				'name'         => $label,
				'slug'         => $slug,
				'type'         => 'select',
				'order_by'     => 'menu_order',
				'has_archives' => true,
			)
		);
		if ( is_wp_error( $id ) ) {
			return '';
		}
		delete_transient( 'wc_attribute_taxonomies' );
		wp_cache_flush();
	}

	$taxonomy = wc_attribute_taxonomy_name( $slug );
	if ( ! taxonomy_exists( $taxonomy ) ) {
		register_taxonomy(
			$taxonomy,
			array( 'product' ),
			array(
				'labels'       => array( 'name' => $label ),
				'public'       => true,
				'show_ui'      => true,
				'show_in_rest' => true,
				'hierarchical' => false,
				'rewrite'      => false,
			)
		);
	}
	return $taxonomy;
}

function zellij_migration_term( $name, $taxonomy, $args = array() ) {
	$slug = sanitize_title( $args['slug'] ?? $name );
	$term = get_term_by( 'slug', $slug, $taxonomy );
	if ( $term ) {
		return (int) $term->term_id;
	}
	$result = wp_insert_term( wp_strip_all_tags( html_entity_decode( $name, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ), $taxonomy, $args );
	return is_wp_error( $result ) ? 0 : (int) $result['term_id'];
}

function zellij_migration_terms() {
	$map = array();

	$parents = array();
	foreach ( array( 'category' => 'Formats', 'collection' => 'Collections' ) as $type => $label ) {
		$parents[ $type ] = zellij_migration_term( $label, 'product_cat', array( 'slug' => sanitize_title( $label ) ) );
		if ( $parents[ $type ] ) {
			update_term_meta( $parents[ $type ], '_zellij_frontend_hidden', '1' );
		}
	}

	$attribute_labels = array(
		'color'   => 'Color',
		'pattern' => 'Pattern',
		'shape'   => 'Shape',
		'finish'  => 'Finish',
		'size'    => 'Size',
	);
	$attribute_taxonomies = array();
	foreach ( $attribute_labels as $type => $label ) {
		$attribute_taxonomies[ $type ] = zellij_migration_ensure_attribute( $label, $type );
	}

	foreach ( zellij_migration_legacy_taxonomies() as $type => $legacy_taxonomy ) {
		$terms = get_terms( array( 'taxonomy' => $legacy_taxonomy, 'hide_empty' => false ) );
		if ( is_wp_error( $terms ) ) {
			continue;
		}
		foreach ( $terms as $term ) {
			if ( in_array( $type, array( 'category', 'collection' ), true ) ) {
				$target_taxonomy = 'product_cat';
				$target_id = zellij_migration_term(
					$term->name,
					$target_taxonomy,
					array(
						'slug'        => $term->slug,
						'description' => $term->description,
						'parent'      => $parents[ $type ],
					)
				);
				update_term_meta( $target_id, '_zellij_frontend_type', $type );
			} else {
				$target_taxonomy = $attribute_taxonomies[ $type ];
				$target_id = zellij_migration_term( $term->name, $target_taxonomy, array( 'slug' => $term->slug, 'description' => $term->description ) );
			}
			if ( ! $target_id ) {
				continue;
			}
			$map[ (int) $term->term_id ] = array( 'taxonomy' => $target_taxonomy, 'term_id' => $target_id, 'type' => $type );
			update_term_meta( $target_id, '_zellij_featured', get_term_meta( $term->term_id, '_zellij_featured', true ) ?: '0' );
			update_term_meta( $target_id, '_zellij_sort_order', get_term_meta( $term->term_id, '_zellij_sort_order', true ) ?: '0' );
			$hex = get_term_meta( $term->term_id, '_zellij_hex', true );
			if ( $hex ) {
				update_term_meta( $target_id, '_zellij_hex', $hex );
			}
			$image_source = get_term_meta( $term->term_id, '_zellij_image_url', true );
			if ( $image_source ) {
				$image_id = zellij_migration_media_id( $image_source, $term->name, $term->name );
				if ( 'product_cat' === $target_taxonomy ) {
					update_term_meta( $target_id, 'thumbnail_id', $image_id );
				} else {
					update_term_meta( $target_id, '_zellij_image_id', $image_id );
				}
			}
		}
	}

	return array( $map, $attribute_taxonomies );
}

function zellij_migration_product_attribute( $taxonomy, $term_ids, $position, $variation ) {
	$attribute = new WC_Product_Attribute();
	$attribute->set_id( wc_attribute_taxonomy_id_by_name( $taxonomy ) );
	$attribute->set_name( $taxonomy );
	$attribute->set_options( array_values( array_unique( array_map( 'intval', $term_ids ) ) ) );
	$attribute->set_position( $position );
	$attribute->set_visible( true );
	$attribute->set_variation( $variation );
	return $attribute;
}

function zellij_migration_combinations( $groups, $index = 0, $current = array() ) {
	$keys = array_keys( $groups );
	if ( $index >= count( $keys ) ) {
		return array( $current );
	}
	$key = $keys[ $index ];
	$out = array();
	foreach ( $groups[ $key ] as $option ) {
		foreach ( zellij_migration_combinations( $groups, $index + 1, array_merge( $current, array( $key => $option ) ) ) as $combination ) {
			$out[] = $combination;
		}
	}
	return $out;
}

function zellij_migration_products( $term_map, $attribute_taxonomies ) {
	$legacy_products = get_posts(
		array(
			'post_type'      => 'zellij_product',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'orderby'        => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
		)
	);
	foreach ( $legacy_products as $legacy ) {
		$existing = get_posts(
			array(
				'post_type'      => 'product',
				'post_status'    => 'any',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_key'       => '_zellij_legacy_product_id',
				'meta_value'     => (string) $legacy->ID,
			)
		);
		$variants = zellij_migration_json_meta( $legacy->ID, '_zellij_variants' );
		$product  = $existing ? wc_get_product( $existing[0] ) : ( $variants ? new WC_Product_Variable() : new WC_Product_Simple() );
		if ( ! $product ) {
			continue;
		}

		$base_price = (float) get_post_meta( $legacy->ID, '_zellij_price', true );
		$sale_meta  = get_post_meta( $legacy->ID, '_zellij_sale_price', true );
		$product->set_name( get_the_title( $legacy ) );
		$product->set_slug( $legacy->post_name );
		$product->set_description( $legacy->post_content );
		$product->set_short_description( $legacy->post_excerpt );
		$product->set_status( 'publish' === $legacy->post_status ? 'publish' : 'draft' );
		$product->set_menu_order( (int) $legacy->menu_order );
		$product->set_featured( '1' === get_post_meta( $legacy->ID, '_zellij_featured', true ) );
		$product->set_catalog_visibility( 'visible' );
		$product->set_regular_price( wc_format_decimal( $base_price ) );
		if ( '' !== $sale_meta ) {
			$product->set_sale_price( wc_format_decimal( $sale_meta ) );
		}
		$sku = get_post_meta( $legacy->ID, '_zellij_sku', true );
		if ( $sku && ( ! wc_get_product_id_by_sku( $sku ) || (int) wc_get_product_id_by_sku( $sku ) === (int) $product->get_id() ) ) {
			$product->set_sku( $sku );
		}

		$category_ids = array();
		$attribute_term_ids = array();
		foreach ( zellij_migration_legacy_taxonomies() as $legacy_taxonomy ) {
			$terms = wp_get_post_terms( $legacy->ID, $legacy_taxonomy );
			if ( is_wp_error( $terms ) ) {
				continue;
			}
			foreach ( $terms as $term ) {
				$target = $term_map[ (int) $term->term_id ] ?? null;
				if ( ! $target ) {
					continue;
				}
				if ( 'product_cat' === $target['taxonomy'] ) {
					$category_ids[] = $target['term_id'];
				} else {
					$attribute_term_ids[ $target['taxonomy'] ][] = $target['term_id'];
				}
			}
		}

		$variation_groups = array();
		foreach ( $variants as $variant ) {
			$type = strtolower( (string) ( $variant['option_type'] ?? '' ) );
			$type = 'colour' === $type ? 'color' : sanitize_title( $type );
			if ( ! isset( $attribute_taxonomies[ $type ] ) ) {
				continue;
			}
			$taxonomy = $attribute_taxonomies[ $type ];
			$term_id = zellij_migration_term( (string) $variant['value'], $taxonomy );
			if ( ! $term_id ) {
				continue;
			}
			if ( ! empty( $variant['hex'] ) ) {
				update_term_meta( $term_id, '_zellij_hex', sanitize_hex_color( $variant['hex'] ) );
			}
			$attribute_term_ids[ $taxonomy ][] = $term_id;
			$term = get_term( $term_id, $taxonomy );
			$variation_groups[ $taxonomy ][ $term->slug ] = array(
				'term_id'     => $term_id,
				'slug'        => $term->slug,
				'price_delta' => (float) ( $variant['price_delta'] ?? 0 ),
				'stock'       => max( 0, (int) ( $variant['stock'] ?? 0 ) ),
			);
		}

		$attributes = array();
		$position   = 0;
		foreach ( $attribute_term_ids as $taxonomy => $term_ids ) {
			$attributes[] = zellij_migration_product_attribute( $taxonomy, $term_ids, $position++, isset( $variation_groups[ $taxonomy ] ) );
		}
		foreach ( zellij_migration_json_meta( $legacy->ID, '_zellij_specs' ) as $spec ) {
			if ( empty( $spec['label'] ) || ! isset( $spec['value'] ) ) {
				continue;
			}
			$spec_attribute = new WC_Product_Attribute();
			$spec_attribute->set_id( 0 );
			$spec_attribute->set_name( wp_strip_all_tags( $spec['label'] ) );
			$spec_attribute->set_options( array( wp_strip_all_tags( (string) $spec['value'] ) ) );
			$spec_attribute->set_position( $position++ );
			$spec_attribute->set_visible( true );
			$spec_attribute->set_variation( false );
			$attributes[] = $spec_attribute;
		}
		$product->set_attributes( $attributes );
		$product->set_category_ids( array_values( array_unique( $category_ids ) ) );
		$product->set_stock_status( '0' === get_post_meta( $legacy->ID, '_zellij_in_stock', true ) ? 'outofstock' : 'instock' );
		if ( $product instanceof WC_Product_Simple ) {
			$product->set_manage_stock( true );
			$product->set_stock_quantity( max( 0, (int) get_post_meta( $legacy->ID, '_zellij_stock', true ) ) );
		} else {
			$product->set_manage_stock( false );
			$defaults = array();
			foreach ( $variation_groups as $taxonomy => $options ) {
				$defaults[ $taxonomy ] = array_key_first( $options );
			}
			$product->set_default_attributes( $defaults );
		}

		$product_id = $product->save();
		update_post_meta( $product_id, '_zellij_legacy_product_id', (string) $legacy->ID );
		update_post_meta( $product_id, '_zellij_base_price', wc_format_decimal( $base_price ) );
		update_post_meta( $product_id, '_zellij_variant_options', $variants );
		foreach ( array( '_zellij_sample_price', '_zellij_unit', '_zellij_installation', '_zellij_care', '_zellij_shipping_info', '_zellij_returns_info', '_zellij_best_seller' ) as $key ) {
			update_post_meta( $product_id, $key, get_post_meta( $legacy->ID, $key, true ) );
		}

		$images = preg_split( '/\r\n|\r|\n/', (string) get_post_meta( $legacy->ID, '_zellij_images', true ) );
		$image_ids = array();
		foreach ( array_filter( array_map( 'trim', $images ) ) as $source ) {
			$image_id = zellij_migration_media_id( $source, get_the_title( $legacy ), get_the_title( $legacy ) );
			if ( $image_id ) {
				wp_update_post( array( 'ID' => $image_id, 'post_parent' => $product_id ) );
				$image_ids[] = $image_id;
			}
		}
		if ( $image_ids ) {
			$product->set_image_id( array_shift( $image_ids ) );
			$product->set_gallery_image_ids( $image_ids );
			$product->save();
		}

		if ( $product instanceof WC_Product_Variable && ! $product->get_children() ) {
			$groups = array_map( 'array_values', $variation_groups );
			foreach ( zellij_migration_combinations( $groups ) as $position => $combination ) {
				$variation = new WC_Product_Variation();
				$variation->set_parent_id( $product_id );
				$attributes_for_variation = array();
				$delta = 0;
				$stock = null;
				foreach ( $combination as $taxonomy => $option ) {
					$attributes_for_variation[ $taxonomy ] = $option['slug'];
					$delta += (float) $option['price_delta'];
					$stock = null === $stock ? (int) $option['stock'] : min( $stock, (int) $option['stock'] );
				}
				$variation->set_attributes( $attributes_for_variation );
				$variation->set_regular_price( wc_format_decimal( max( 0, $base_price + $delta ) ) );
				if ( '' !== $sale_meta ) {
					$variation->set_sale_price( wc_format_decimal( max( 0, (float) $sale_meta + $delta ) ) );
				}
				$variation->set_manage_stock( true );
				$variation->set_stock_quantity( max( 0, (int) $stock ) );
				$variation->set_status( 'publish' );
				$variation->set_menu_order( $position );
				$variation->save();
			}
			WC_Product_Variable::sync( $product_id );
		}
	}
}

function zellij_migration_blog_posts() {
	$sample = get_page_by_path( 'hello-world', OBJECT, 'post' );
	if ( $sample && str_contains( $sample->post_content, 'Welcome to WordPress' ) ) {
		wp_update_post( array( 'ID' => $sample->ID, 'post_status' => 'draft' ) );
	}
	$legacy_posts = get_posts( array( 'post_type' => 'zellij_journal', 'post_status' => 'any', 'posts_per_page' => -1 ) );
	foreach ( $legacy_posts as $legacy ) {
		$existing = get_posts( array( 'post_type' => 'post', 'post_status' => 'any', 'posts_per_page' => 1, 'fields' => 'ids', 'meta_key' => '_zellij_legacy_journal_id', 'meta_value' => (string) $legacy->ID ) );
		$post_id = $existing ? (int) $existing[0] : wp_insert_post(
			array(
				'post_type'    => 'post',
				'post_status'  => 'publish' === $legacy->post_status ? 'publish' : 'draft',
				'post_title'   => $legacy->post_title,
				'post_name'    => $legacy->post_name,
				'post_content' => $legacy->post_content,
				'post_excerpt' => $legacy->post_excerpt,
				'post_date'    => $legacy->post_date,
			),
			true
		);
		if ( is_wp_error( $post_id ) ) {
			continue;
		}
		update_post_meta( $post_id, '_zellij_legacy_journal_id', (string) $legacy->ID );
		$category_name = get_post_meta( $legacy->ID, '_zellij_category', true );
		if ( $category_name ) {
			$category = term_exists( $category_name, 'category' );
			if ( ! $category ) {
				$category = wp_insert_term( $category_name, 'category' );
			}
			if ( ! is_wp_error( $category ) ) {
				$category_id = is_array( $category ) ? (int) $category['term_id'] : (int) $category;
				wp_set_post_categories( $post_id, array( $category_id ) );
			}
		}
		$cover_source = get_post_meta( $legacy->ID, '_zellij_cover_url', true );
		$image_id = zellij_migration_media_id( $cover_source, $legacy->post_title, $legacy->post_title );
		if ( $image_id ) {
			set_post_thumbnail( $post_id, $image_id );
		}
	}
}

function zellij_migration_settings_and_projects() {
	$settings = get_option( 'zellij_site_settings', array() );
	$image_fields = array(
		array( 'brand', 'logo_url', 'logo_id' ),
		array( 'hero', 'image_url', 'image_id' ),
		array( 'craft', 'image_1', 'image_1_id' ),
		array( 'craft', 'image_2', 'image_2_id' ),
		array( 'custom', 'image_url', 'image_id' ),
		array( 'story', 'image_url', 'image_id' ),
	);
	foreach ( $image_fields as $field ) {
		list( $section, $old_key, $new_key ) = $field;
		$source = $settings[ $section ][ $old_key ] ?? '';
		if ( $source && empty( $settings[ $section ][ $new_key ] ) ) {
			$settings[ $section ][ $new_key ] = zellij_migration_media_id( $source, zellij_migration_label( $section . ' ' . $old_key ), zellij_migration_label( $section . ' ' . $old_key ) );
		}
		unset( $settings[ $section ][ $old_key ] );
	}

	$settings['header'] = array_merge(
		array(
			'announcement_enabled' => '1',
			'announcement_text'    => 'Handmade in Fez · Worldwide shipping · Samples from €8',
			'search_placeholder'   => 'Search for a colour, shape or collection…',
			'account_enabled'      => '1',
			'account_url'          => '/my-account/',
			'cart_enabled'         => '1',
			'cart_url'             => '/cart',
		),
		$settings['header'] ?? array()
	);
	foreach ( array( 'hero', 'craft', 'why', 'custom' ) as $section ) {
		$settings[ $section ]['enabled'] = $settings[ $section ]['enabled'] ?? '1';
	}
	$settings['categories_section'] = array_merge( array( 'enabled' => '1', 'eyebrow' => 'Shop by shape', 'title' => 'Formats & Categories', 'limit' => '6' ), $settings['categories_section'] ?? array() );
	$settings['featured_products']  = array_merge( array( 'enabled' => '1', 'eyebrow' => 'The Collection', 'title' => 'Featured Zellij', 'button_label' => 'View all zellij', 'limit' => '6' ), $settings['featured_products'] ?? array() );
	$settings['testimonials']['enabled'] = $settings['testimonials']['enabled'] ?? '1';
	$settings['footer'] = array_merge(
		array(
			'shop_menu_title'        => 'Shop',
			'collections_menu_title' => 'Collections',
			'information_menu_title' => 'Information',
		),
		$settings['footer'] ?? array()
	);

	$testimonials = get_posts( array( 'post_type' => 'zellij_testimonial', 'post_status' => 'publish', 'posts_per_page' => -1, 'orderby' => array( 'menu_order' => 'ASC', 'title' => 'ASC' ) ) );
	if ( $testimonials && empty( $settings['testimonials']['items'] ) ) {
		$items = array();
		foreach ( $testimonials as $index => $testimonial ) {
			$image_id = get_post_thumbnail_id( $testimonial->ID );
			$items[] = array(
				'enabled'  => '1',
				'order'    => (string) $index,
				'image_id' => (string) $image_id,
				'quote'    => $testimonial->post_content,
				'name'     => $testimonial->post_title,
				'subtitle' => get_post_meta( $testimonial->ID, '_zellij_role', true ),
				'location' => get_post_meta( $testimonial->ID, '_zellij_location', true ),
				'stars'    => get_post_meta( $testimonial->ID, '_zellij_rating', true ) ?: '5',
			);
		}
		$settings['testimonials']['items'] = $items;
	}

	$settings['design'] = array_merge(
		array(
			'primary_color'       => '#b96043',
			'secondary_color'     => '#eee5d5',
			'background_color'    => '#faf7f0',
			'text_color'          => '#3b332e',
			'button_text_color'   => '#fffaf2',
			'heading_font'        => 'Cormorant Garamond',
			'body_font'           => 'Karla',
			'container_width'     => '1408',
			'border_radius'       => '4',
		),
		$settings['design'] ?? array()
	);
	$settings = zellij_migration_decode_entities( $settings );
	update_option( 'zellij_site_settings', $settings );

	$migrated_media = get_posts(
		array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'meta_key'       => '_zellij_source_url',
		)
	);
	foreach ( $migrated_media as $attachment_id ) {
		$alt = get_post_meta( $attachment_id, '_wp_attachment_image_alt', true );
		update_post_meta( $attachment_id, '_wp_attachment_image_alt', zellij_migration_decode_entities( $alt ) );
	}

	$projects = get_posts( array( 'post_type' => 'zellij_project', 'post_status' => 'any', 'posts_per_page' => -1 ) );
	foreach ( $projects as $project ) {
		$image_source = get_post_meta( $project->ID, '_zellij_image_url', true );
		$image_id = zellij_migration_media_id( $image_source, $project->post_title, $project->post_title );
		if ( $image_id ) {
			set_post_thumbnail( $project->ID, $image_id );
			update_post_meta( $project->ID, '_zellij_image_id', $image_id );
			delete_post_meta( $project->ID, '_zellij_image_url' );
		}
		$gallery_urls = preg_split( '/\r\n|\r|\n/', (string) get_post_meta( $project->ID, '_zellij_gallery', true ) );
		$gallery_ids = array();
		foreach ( array_filter( array_map( 'trim', $gallery_urls ) ) as $url ) {
			$id = zellij_migration_media_id( $url, $project->post_title, $project->post_title );
			if ( $id ) {
				$gallery_ids[] = $id;
			}
		}
		update_post_meta( $project->ID, '_zellij_gallery_ids', $gallery_ids );
		$related_value = get_post_meta( $project->ID, '_zellij_product_ids', true );
		$legacy_product_ids = is_array( $related_value ) ? $related_value : array_filter( array_map( 'trim', explode( ',', (string) $related_value ) ) );
		$woo_product_ids = array();
		foreach ( $legacy_product_ids as $legacy_product_id ) {
			if ( 'product' === get_post_type( (int) $legacy_product_id ) ) {
				$woo_product_ids[] = (int) $legacy_product_id;
				continue;
			}
			$matches = get_posts( array( 'post_type' => 'product', 'post_status' => 'any', 'posts_per_page' => 1, 'fields' => 'ids', 'meta_key' => '_zellij_legacy_product_id', 'meta_value' => (string) $legacy_product_id ) );
			if ( $matches ) {
				$woo_product_ids[] = (int) $matches[0];
			}
		}
		if ( $woo_product_ids ) {
			update_post_meta( $project->ID, '_zellij_product_ids', $woo_product_ids );
		}
	}
}

function zellij_migration_create_menu( $name, $items ) {
	$menu = wp_get_nav_menu_object( $name );
	$menu_id = $menu ? (int) $menu->term_id : wp_create_nav_menu( $name );
	if ( is_wp_error( $menu_id ) ) {
		return 0;
	}
	if ( wp_get_nav_menu_items( $menu_id ) ) {
		return $menu_id;
	}
	$created = array();
	foreach ( $items as $key => $item ) {
		$parent = empty( $item['parent'] ) ? 0 : ( $created[ $item['parent'] ] ?? 0 );
		$created[ $key ] = wp_update_nav_menu_item(
			$menu_id,
			0,
			array(
				'menu-item-title'     => $item['title'],
				'menu-item-url'       => home_url( $item['url'] ),
				'menu-item-parent-id' => $parent,
				'menu-item-status'    => 'publish',
			)
		);
	}
	return $menu_id;
}

function zellij_migration_menus() {
	register_nav_menus( array( 'primary' => 'Primary Navigation', 'footer_shop' => 'Footer Shop', 'footer_collections' => 'Footer Collections', 'footer_info' => 'Footer Information' ) );
	$primary = array(
		'shop' => array( 'title' => 'Shop', 'url' => '/shop' ),
		'all' => array( 'title' => 'All Zellij', 'url' => '/shop', 'parent' => 'shop' ),
	);
	$categories = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false, 'meta_query' => array( array( 'key' => '_zellij_frontend_type', 'value' => 'category', 'compare' => '=' ) ) ) );
	foreach ( is_wp_error( $categories ) ? array() : $categories as $term ) {
		$primary[ 'category-' . $term->term_id ] = array( 'title' => $term->name, 'url' => '/category/' . $term->slug, 'parent' => 'shop' );
	}
	$primary['collections'] = array( 'title' => 'Collections', 'url' => '/collections' );
	$collections = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false, 'meta_query' => array( array( 'key' => '_zellij_frontend_type', 'value' => 'collection', 'compare' => '=' ) ) ) );
	foreach ( is_wp_error( $collections ) ? array() : $collections as $term ) {
		$primary[ 'collection-' . $term->term_id ] = array( 'title' => $term->name, 'url' => '/collections/' . $term->slug, 'parent' => 'collections' );
	}
	$primary['colours'] = array( 'title' => 'Colours', 'url' => '/shop' );
	$colors = get_terms( array( 'taxonomy' => 'pa_color', 'hide_empty' => false ) );
	foreach ( is_wp_error( $colors ) ? array() : $colors as $term ) {
		$primary[ 'color-' . $term->term_id ] = array( 'title' => $term->name, 'url' => '/colors/' . $term->slug, 'parent' => 'colours' );
	}
	$primary += array(
		'inspiration' => array( 'title' => 'Inspiration', 'url' => '/inspiration' ),
		'story'       => array( 'title' => 'Our Story', 'url' => '/story' ),
		'contact'     => array( 'title' => 'Contact', 'url' => '/contact' ),
	);

	$primary_id = zellij_migration_create_menu( 'Primary Navigation', $primary );
	$footer_shop_id = zellij_migration_create_menu(
		'Footer Shop',
		array(
			'all' => array( 'title' => 'All Zellij', 'url' => '/shop' ),
			'inspiration' => array( 'title' => 'Inspiration', 'url' => '/inspiration' ),
			'custom' => array( 'title' => 'Custom Zellij', 'url' => '/custom' ),
			'trade' => array( 'title' => 'Trade Program', 'url' => '/trade' ),
			'journal' => array( 'title' => 'Journal', 'url' => '/journal' ),
		)
	);
	$footer_collection_items = array();
	foreach ( is_wp_error( $collections ) ? array() : $collections as $term ) {
		$footer_collection_items[ 'collection-' . $term->term_id ] = array( 'title' => $term->name, 'url' => '/collections/' . $term->slug );
	}
	$footer_collections_id = zellij_migration_create_menu( 'Footer Collections', $footer_collection_items );
	$footer_info_id = zellij_migration_create_menu(
		'Footer Information',
		array(
			'about' => array( 'title' => 'About', 'url' => '/story' ),
			'contact' => array( 'title' => 'Contact', 'url' => '/contact' ),
			'faq' => array( 'title' => 'FAQ', 'url' => '/faq' ),
			'shipping' => array( 'title' => 'Shipping', 'url' => '/shipping' ),
			'returns' => array( 'title' => 'Returns', 'url' => '/returns' ),
			'installation' => array( 'title' => 'Installation Guide', 'url' => '/installation' ),
			'care' => array( 'title' => 'Care Guide', 'url' => '/care' ),
			'privacy' => array( 'title' => 'Privacy Policy', 'url' => '/privacy' ),
			'terms' => array( 'title' => 'Terms & Conditions', 'url' => '/terms' ),
		)
	);
	$locations = get_theme_mod( 'nav_menu_locations', array() );
	$locations['primary'] = $primary_id;
	$locations['footer_shop'] = $footer_shop_id;
	$locations['footer_collections'] = $footer_collections_id;
	$locations['footer_info'] = $footer_info_id;
	set_theme_mod( 'nav_menu_locations', $locations );
}

function zellij_run_woocommerce_v1_migration() {
	if ( ! function_exists( 'WC' ) ) {
		return new WP_Error( 'woocommerce_missing', 'WooCommerce must be active before migration.' );
	}
	list( $term_map, $attribute_taxonomies ) = zellij_migration_terms();
	zellij_migration_products( $term_map, $attribute_taxonomies );
	zellij_migration_blog_posts();
	zellij_migration_settings_and_projects();
	zellij_migration_menus();
	update_option( 'zellij_woocommerce_migration_version', '1' );
	flush_rewrite_rules();
	return true;
}
