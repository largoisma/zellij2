<?php
/**
 * WordPress integration for the Zellij React storefront.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once get_template_directory() . '/inc/theme-settings.php';
require_once get_template_directory() . '/inc/contact-info.php';
require_once get_template_directory() . '/inc/woocommerce-admin.php';
require_once get_template_directory() . '/inc/journal.php';
require_once get_template_directory() . '/inc/rest-api.php';
require_once get_template_directory() . '/inc/cart-api.php';
require_once get_template_directory() . '/inc/seo.php';
require_once get_template_directory() . '/inc/installation-guide.php';
require_once get_template_directory() . '/inc/email-verification.php';
require_once get_template_directory() . '/inc/migrations/header-mega-menu-v1.php';

function zellij_luxury_tiles_setup() {
	add_theme_support( 'title-tag' );
	add_theme_support( 'html5', array( 'style', 'script' ) );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'woocommerce' );
	add_theme_support( 'wc-product-gallery-zoom' );
	add_theme_support( 'wc-product-gallery-lightbox' );
	add_theme_support( 'wc-product-gallery-slider' );
}
add_action( 'after_setup_theme', 'zellij_luxury_tiles_setup' );

/**
 * Preserve menu assignments when the development theme folder is installed
 * under the production `ait-manos-theme` slug. Menu items stay in the database;
 * only the theme-specific location mapping needs to be copied once.
 */
function zellij_luxury_tiles_migrate_legacy_theme_mods() {
	$current_slug = get_stylesheet();
	if ( 'ait-manos-theme' !== $current_slug ) {
		return;
	}

	$current_mods = get_option( 'theme_mods_' . $current_slug, array() );
	$current_locations = is_array( $current_mods ) ? ( $current_mods['nav_menu_locations'] ?? array() ) : array();
	if ( ! empty( $current_locations ) ) {
		return;
	}

	$legacy_mods = get_option( 'theme_mods_zellij-luxury-tiles-main', array() );
	$legacy_locations = is_array( $legacy_mods ) ? ( $legacy_mods['nav_menu_locations'] ?? array() ) : array();
	if ( empty( $legacy_locations ) ) {
		return;
	}

	if ( ! is_array( $current_mods ) ) {
		$current_mods = array();
	}
	$current_mods['nav_menu_locations'] = $legacy_locations;
	update_option( 'theme_mods_' . $current_slug, $current_mods );
}
add_action( 'after_switch_theme', 'zellij_luxury_tiles_migrate_legacy_theme_mods', 5 );

function zellij_luxury_tiles_assets() {
	$theme_dir = get_template_directory();
	$theme_uri = get_template_directory_uri();
	$manifest_path = $theme_dir . '/dist/.vite/manifest.json';

	wp_enqueue_style(
		'zellij-theme',
		get_stylesheet_uri(),
		array(),
		(string) filemtime( $theme_dir . '/style.css' )
	);

	// Checkout and account use native WooCommerce templates; the React
	// storefront bundle is unnecessary on those pages.
	if ( zellij_luxury_tiles_is_native_woocommerce_page() ) {
		return;
	}

	if ( ! is_readable( $manifest_path ) ) {
		return;
	}

	$manifest = json_decode( file_get_contents( $manifest_path ), true );
	$entry    = $manifest['src/wordpress-entry.tsx'] ?? null;

	if ( ! is_array( $entry ) || empty( $entry['file'] ) ) {
		return;
	}

	foreach ( $entry['css'] ?? array() as $index => $css_file ) {
		wp_enqueue_style(
			'zellij-app-' . $index,
			$theme_uri . '/dist/' . ltrim( $css_file, '/' ),
			array(),
			(string) filemtime( $theme_dir . '/dist/' . ltrim( $css_file, '/' ) )
		);
	}

	wp_enqueue_script_module(
		'zellij-app',
		$theme_uri . '/dist/' . ltrim( $entry['file'], '/' ),
		array(),
		(string) filemtime( $theme_dir . '/dist/' . ltrim( $entry['file'], '/' ) )
	);
}
add_action( 'wp_enqueue_scripts', 'zellij_luxury_tiles_assets' );

function zellij_luxury_tiles_query_vars( $vars ) {
	$vars[] = 'zellij_app';
	return $vars;
}
add_filter( 'query_vars', 'zellij_luxury_tiles_query_vars' );

function zellij_luxury_tiles_rewrite_rules() {
	$static_routes = 'account|care|cart|collections|contact|custom|faq|inspiration|installation|journal|privacy|returns|shipping|shop|story|terms|trade|wishlist';
	$detail_routes = 'category|collections|colors|journal|patterns|product';

	add_rewrite_rule( '^(' . $static_routes . ')/?$', 'index.php?zellij_app=1', 'top' );
	add_rewrite_rule( '^(' . $detail_routes . ')/[^/]+/?$', 'index.php?zellij_app=1', 'top' );
}
add_action( 'init', 'zellij_luxury_tiles_rewrite_rules' );

/**
 * Keep a real published WordPress page behind the React wishlist route.
 * The page survives domain migrations because all links use home_url/siteUrl.
 */
function zellij_luxury_tiles_ensure_wishlist_page() {
	$page = get_page_by_path( 'wishlist', OBJECT, 'page' );
	if ( ! $page ) {
		$page_id = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => 'Wishlist',
				'post_name'    => 'wishlist',
				'post_content' => '',
			),
			true
		);
		if ( ! is_wp_error( $page_id ) ) {
			update_option( 'zellij_wishlist_page_id', (int) $page_id, false );
		}
		return;
	}

	if ( 'publish' !== $page->post_status || 'Wishlist' !== $page->post_title ) {
		wp_update_post(
			array(
				'ID'          => $page->ID,
				'post_status' => 'publish',
				'post_title'  => 'Wishlist',
			)
		);
	}
	update_option( 'zellij_wishlist_page_id', (int) $page->ID, false );
}
add_action( 'init', 'zellij_luxury_tiles_ensure_wishlist_page', 40 );

function zellij_luxury_tiles_is_native_woocommerce_page() {
	return ( function_exists( 'is_checkout' ) && is_checkout() )
		|| ( function_exists( 'is_account_page' ) && is_account_page() )
		|| is_page( (int) get_option( 'ait_manos_verification_page_id', 0 ) );
}

function zellij_luxury_tiles_template( $template ) {
	if ( zellij_luxury_tiles_is_native_woocommerce_page() ) {
		return get_template_directory() . '/page-woocommerce.php';
	}

	$react_woocommerce_page = function_exists( 'is_shop' ) && ( is_shop() || is_cart() );
	if ( get_query_var( 'zellij_app' ) || $react_woocommerce_page ) {
		return get_template_directory() . '/index.php';
	}

	return $template;
}
add_filter( 'template_include', 'zellij_luxury_tiles_template', 99999 );

function zellij_luxury_tiles_woocommerce_styles( $styles ) {
	if ( zellij_luxury_tiles_is_native_woocommerce_page() ) {
		return $styles;
	}
	if ( ! is_admin() ) {
		return array();
	}
	return $styles;
}
add_filter( 'woocommerce_enqueue_styles', 'zellij_luxury_tiles_woocommerce_styles' );

function zellij_luxury_tiles_dequeue_woocommerce_assets() {
	if ( is_admin() || zellij_luxury_tiles_is_native_woocommerce_page() ) {
		return;
	}
	foreach ( array( 'woocommerce-general', 'woocommerce-layout', 'woocommerce-smallscreen', 'wc-blocks-style', 'wc-blocks-packages-style', 'wc-blocks-style-cart', 'wc-blocks-style-checkout' ) as $handle ) {
		wp_dequeue_style( $handle );
	}
	foreach ( array( 'wc-add-to-cart', 'woocommerce', 'wc-cart-fragments', 'wc-checkout', 'wc-cart', 'wc-order-attribution', 'sourcebuster-js' ) as $handle ) {
		wp_dequeue_script( $handle );
	}
}
add_action( 'wp_enqueue_scripts', 'zellij_luxury_tiles_dequeue_woocommerce_assets', 999 );
add_action( 'wp_head', 'zellij_luxury_tiles_dequeue_woocommerce_assets', 11 );

function zellij_luxury_tiles_flush_rewrites() {
	zellij_luxury_tiles_rewrite_rules();
	flush_rewrite_rules();
}
add_action( 'after_switch_theme', 'zellij_luxury_tiles_flush_rewrites' );

/** Flush stale development rewrites once after checkout was returned to WooCommerce. */
function zellij_luxury_tiles_maybe_flush_rewrites() {
	$rewrite_version = '3';
	if ( get_option( 'zellij_theme_rewrite_version' ) !== $rewrite_version ) {
		zellij_luxury_tiles_rewrite_rules();
		flush_rewrite_rules( false );
		update_option( 'zellij_theme_rewrite_version', $rewrite_version, false );
	}
}
add_action( 'init', 'zellij_luxury_tiles_maybe_flush_rewrites', 99 );

/** Make the one required plugin explicit without forcing any optional extension. */
function zellij_luxury_tiles_required_plugin_notice() {
	if ( current_user_can( 'activate_plugins' ) && ! class_exists( 'WooCommerce' ) ) {
		echo '<div class="notice notice-error"><p><strong>Kasbah theme:</strong> WooCommerce is required for products, cart, checkout, and customer accounts. Please install and activate WooCommerce.</p></div>';
	}
}
add_action( 'admin_notices', 'zellij_luxury_tiles_required_plugin_notice' );

/**
 * Remove Western Sahara from WooCommerce's server-side country datasets.
 * Filtering the base, billing, and shipping lists keeps classic checkout and
 * the Store API used by Checkout Blocks consistent without changing any UI.
 */
function kasbah_remove_western_sahara_from_checkout( $countries ) {
	if ( is_array( $countries ) ) {
		unset( $countries['EH'] );
	}
	return $countries;
}
add_filter( 'woocommerce_countries', 'kasbah_remove_western_sahara_from_checkout', 20 );
add_filter( 'woocommerce_allowed_countries', 'kasbah_remove_western_sahara_from_checkout', 20 );
add_filter( 'woocommerce_shipping_countries', 'kasbah_remove_western_sahara_from_checkout', 20 );
