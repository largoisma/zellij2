<?php
/**
 * One-time primary-menu upgrade for the desktop mega menus.
 *
 * The resulting content is stored as native WordPress menu items and remains
 * fully editable under Appearance -> Menus.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function zellij_header_menu_add_custom_item( $menu_id, $parent_id, $title, $path ) {
	return wp_update_nav_menu_item(
		$menu_id,
		0,
		array(
			'menu-item-title'     => $title,
			'menu-item-url'       => '#' === $path ? '#' : home_url( $path ),
			'menu-item-parent-id' => $parent_id,
			'menu-item-status'    => 'publish',
			'menu-item-type'      => 'custom',
		)
	);
}

function zellij_header_menu_add_taxonomy_item( $menu_id, $parent_id, $taxonomy, $slug ) {
	$term = get_term_by( 'slug', $slug, $taxonomy );
	if ( ! $term || is_wp_error( $term ) ) {
		return 0;
	}

	return wp_update_nav_menu_item(
		$menu_id,
		0,
		array(
			'menu-item-object-id' => $term->term_id,
			'menu-item-object'    => $taxonomy,
			'menu-item-parent-id' => $parent_id,
			'menu-item-status'    => 'publish',
			'menu-item-type'      => 'taxonomy',
		)
	);
}

function zellij_header_menu_product_categories( $type ) {
	$default_product_category = (int) get_option( 'default_product_cat', 0 );
	$terms = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false ) );
	if ( is_wp_error( $terms ) ) {
		return array();
	}
	$terms = array_values( array_filter( $terms, function ( $term ) use ( $type, $default_product_category ) {
		if ( 'category' === $type && $default_product_category === (int) $term->term_id ) {
			return false;
		}
		if ( '1' === get_term_meta( $term->term_id, '_zellij_frontend_hidden', true ) ) {
			return false;
		}
		$term_type = get_term_meta( $term->term_id, '_zellij_frontend_type', true ) ?: 'category';
		return $type === $term_type;
	} ) );
	usort( $terms, function ( $a, $b ) {
		return array(
			(int) get_term_meta( $a->term_id, '_zellij_sort_order', true ),
			$a->name,
		) <=> array(
			(int) get_term_meta( $b->term_id, '_zellij_sort_order', true ),
			$b->name,
		);
	} );
	return $terms;
}

function zellij_header_menu_descendants( $items, $parent_id ) {
	$descendants = array();
	$parents = array( (int) $parent_id );

	do {
		$found = array();
		foreach ( $items as $item ) {
			if ( in_array( (int) $item->menu_item_parent, $parents, true ) ) {
				$found[] = (int) $item->ID;
			}
		}
		$descendants = array_merge( $descendants, $found );
		$parents = $found;
	} while ( $parents );

	return array_values( array_unique( $descendants ) );
}

function zellij_install_header_mega_menu_v1() {
	if ( '2' === get_option( 'zellij_header_mega_menu_v1' ) ) {
		return;
	}

	$locations = get_nav_menu_locations();
	$menu_id = absint( $locations['primary'] ?? 0 );
	if ( ! $menu_id ) {
		return;
	}

	$items = wp_get_nav_menu_items( $menu_id );
	if ( ! $items ) {
		return;
	}

	$top_items = array();
	foreach ( $items as $item ) {
		if ( 0 === (int) $item->menu_item_parent ) {
			$top_items[ sanitize_title( $item->title ) ] = $item;
		}
	}

	if ( empty( $top_items['shop'] ) || empty( $top_items['collections'] ) || empty( $top_items['colours'] ) ) {
		return;
	}

	foreach ( array( 'shop', 'collections', 'colours' ) as $key ) {
		$descendants = zellij_header_menu_descendants( $items, $top_items[ $key ]->ID );
		foreach ( array_reverse( $descendants ) as $item_id ) {
			wp_delete_post( $item_id, true );
		}
	}

	$shop_id = (int) $top_items['shop']->ID;
	$shapes_id = zellij_header_menu_add_custom_item( $menu_id, $shop_id, 'Shapes & Formats', '#' );
	if ( ! is_wp_error( $shapes_id ) ) {
		zellij_header_menu_add_custom_item( $menu_id, $shapes_id, 'All Zellij', '/shop' );
		foreach ( zellij_header_menu_product_categories( 'category' ) as $term ) {
			zellij_header_menu_add_taxonomy_item( $menu_id, $shapes_id, 'product_cat', $term->slug );
		}
	}

	$patterns_id = zellij_header_menu_add_custom_item( $menu_id, $shop_id, 'Patterns', '#' );
	if ( ! is_wp_error( $patterns_id ) ) {
		foreach ( array( 'star-cross', 'herringbone', 'honeycomb', 'geometric-mosaic', 'plain-field' ) as $slug ) {
			zellij_header_menu_add_taxonomy_item( $menu_id, $patterns_id, 'pa_pattern', $slug );
		}
	}

	$collections_id = (int) $top_items['collections']->ID;
	$collection_group_id = zellij_header_menu_add_custom_item( $menu_id, $collections_id, 'Zellij Collections', '#' );
	if ( ! is_wp_error( $collection_group_id ) ) {
		zellij_header_menu_add_custom_item( $menu_id, $collection_group_id, 'All Collections', '/collections' );
		foreach ( zellij_header_menu_product_categories( 'collection' ) as $term ) {
			zellij_header_menu_add_taxonomy_item( $menu_id, $collection_group_id, 'product_cat', $term->slug );
		}
	}

	$colours_id = (int) $top_items['colours']->ID;
	foreach ( array( 'white', 'ivory', 'beige', 'terracotta', 'green', 'olive', 'blue', 'aqua', 'black', 'brown', 'blush' ) as $slug ) {
		zellij_header_menu_add_taxonomy_item( $menu_id, $colours_id, 'pa_color', $slug );
	}

	update_option( 'zellij_header_mega_menu_v1', '2', false );
}
add_action( 'init', 'zellij_install_header_mega_menu_v1', 30 );
