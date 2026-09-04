<?php
/**
 * WordPress integration for the Zellij React storefront.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once get_template_directory() . '/inc/theme-settings.php';
require_once get_template_directory() . '/inc/woocommerce-admin.php';
require_once get_template_directory() . '/inc/rest-api.php';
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
	$static_routes = 'account|care|cart|checkout|collections|contact|custom|faq|inspiration|installation|journal|privacy|returns|shipping|shop|story|terms|trade';
	$detail_routes = 'category|collections|colors|journal|patterns|product';

	add_rewrite_rule( '^(' . $static_routes . ')/?$', 'index.php?zellij_app=1', 'top' );
	add_rewrite_rule( '^(' . $detail_routes . ')/[^/]+/?$', 'index.php?zellij_app=1', 'top' );
}
add_action( 'init', 'zellij_luxury_tiles_rewrite_rules' );

function zellij_luxury_tiles_template( $template ) {
	$react_woocommerce_page = function_exists( 'is_shop' ) && ( is_shop() || is_cart() || is_checkout() );
	if ( get_query_var( 'zellij_app' ) || $react_woocommerce_page ) {
		return get_template_directory() . '/index.php';
	}

	return $template;
}
add_filter( 'template_include', 'zellij_luxury_tiles_template', 99999 );

function zellij_luxury_tiles_woocommerce_styles( $styles ) {
	if ( ! is_admin() ) {
		return array();
	}
	return $styles;
}
add_filter( 'woocommerce_enqueue_styles', 'zellij_luxury_tiles_woocommerce_styles' );

function zellij_luxury_tiles_dequeue_woocommerce_assets() {
	if ( is_admin() ) {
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
