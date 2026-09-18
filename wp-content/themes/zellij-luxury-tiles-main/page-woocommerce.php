<?php
/**
 * Native WooCommerce checkout and account template.
 *
 * These transactional screens intentionally use WooCommerce's own shortcode/
 * block output so payment gateways, validation and account actions remain real.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class( 'zellij-native-woocommerce' ); ?>>
<?php wp_body_open(); ?>
<header class="zellij-native-header">
	<div class="zellij-native-header__inner">
		<a class="zellij-native-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?> home">
			<span aria-hidden="true">✦</span>
			<span><?php echo esc_html( get_bloginfo( 'name' ) ); ?></span>
		</a>
		<nav aria-label="Checkout navigation">
			<a href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"><?php esc_html_e( 'Shop', 'zellij-luxury-tiles' ); ?></a>
			<a href="<?php echo esc_url( wc_get_cart_url() ); ?>"><?php esc_html_e( 'Cart', 'zellij-luxury-tiles' ); ?></a>
		</nav>
	</div>
</header>
<main id="primary" class="zellij-native-main">
	<?php while ( have_posts() ) : the_post(); ?>
		<h1><?php the_title(); ?></h1>
		<div class="zellij-native-content"><?php the_content(); ?></div>
	<?php endwhile; ?>
</main>
<footer class="zellij-native-footer">
	<p>&copy; <?php echo esc_html( gmdate( 'Y' ) ); ?> <?php echo esc_html( get_bloginfo( 'name' ) ); ?></p>
	<?php $zellij_contact = zellij_theme_contact_information(); ?>
	<address class="zellij-native-footer__contact">
		<span><strong><?php esc_html_e( 'Email:', 'zellij-luxury-tiles' ); ?></strong> <a href="mailto:<?php echo esc_attr( $zellij_contact['email'] ); ?>"><?php echo esc_html( $zellij_contact['email'] ); ?></a></span>
		<span><strong><?php esc_html_e( 'Phone:', 'zellij-luxury-tiles' ); ?></strong> <a href="tel:<?php echo esc_attr( zellij_theme_contact_phone_href( $zellij_contact['phone'] ) ); ?>"><?php echo esc_html( zellij_theme_contact_phone_display( $zellij_contact['phone'] ) ); ?></a></span>
		<span><strong><?php esc_html_e( 'City:', 'zellij-luxury-tiles' ); ?></strong> <?php echo esc_html( $zellij_contact['city'] ); ?></span>
		<span><strong><?php esc_html_e( 'Address:', 'zellij-luxury-tiles' ); ?></strong> <?php echo esc_html( $zellij_contact['address'] ); ?></span>
	</address>
</footer>
<?php wp_footer(); ?>
</body>
</html>
