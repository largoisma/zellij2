<?php
/**
 * Front controller for the Zellij React application.
 */
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<script>window.ZellijWP = <?php echo wp_json_encode( array( 'restUrl' => rest_url( 'zellij/v1/' ) ) ); ?>;</script>
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
	<?php wp_body_open(); ?>
	<div id="zellij-app"></div>
	<?php wp_footer(); ?>
</body>
</html>
