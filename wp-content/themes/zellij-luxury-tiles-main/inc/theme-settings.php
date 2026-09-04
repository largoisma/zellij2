<?php
/**
 * Consolidated, media-aware theme settings under Appearance.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function zellij_theme_settings_schema() {
	return array(
		'general' => array(
			'label' => 'General',
			'sections' => array(
				'brand' => array(
					'label' => 'Brand',
					'fields' => array(
						'name'      => array( 'label' => 'Brand name', 'type' => 'text' ),
						'tagline'   => array( 'label' => 'Tagline', 'type' => 'text' ),
						'logo_text' => array( 'label' => 'Text logo fallback', 'type' => 'text' ),
						'logo_id'   => array( 'label' => 'Logo', 'type' => 'media' ),
					),
				),
				'contact' => array(
					'label' => 'Contact details',
					'fields' => array(
						'address'  => array( 'label' => 'Address', 'type' => 'textarea' ),
						'email'    => array( 'label' => 'Email', 'type' => 'email' ),
						'phone'    => array( 'label' => 'Phone', 'type' => 'text' ),
						'whatsapp' => array( 'label' => 'WhatsApp', 'type' => 'text' ),
						'hours'    => array( 'label' => 'Business hours', 'type' => 'textarea' ),
						'map_note' => array( 'label' => 'Map note', 'type' => 'textarea' ),
					),
				),
			),
		),
		'header' => array(
			'label' => 'Header',
			'sections' => array(
				'header' => array(
					'label' => 'Header controls',
					'fields' => array(
						'announcement_enabled' => array( 'label' => 'Show announcement bar', 'type' => 'checkbox' ),
						'announcement_text'    => array( 'label' => 'Announcement text', 'type' => 'text' ),
						'sticky_logo_id'       => array( 'label' => 'Sticky logo (optional)', 'type' => 'media' ),
						'search_placeholder'   => array( 'label' => 'Search placeholder', 'type' => 'text' ),
						'account_enabled'      => array( 'label' => 'Show account icon', 'type' => 'checkbox' ),
						'account_url'          => array( 'label' => 'Account URL', 'type' => 'text' ),
						'cart_enabled'         => array( 'label' => 'Show cart icon', 'type' => 'checkbox' ),
						'cart_url'             => array( 'label' => 'Cart URL', 'type' => 'text' ),
						'currency_label'       => array( 'label' => 'Currency label (optional)', 'type' => 'text' ),
						'language_label'       => array( 'label' => 'Language label (optional)', 'type' => 'text' ),
					),
				),
				'mini_cart' => array(
					'label' => 'Mini-cart drawer',
					'description' => 'Text and destinations used by the right-side bag opened from the header cart icon.',
					'fields' => array(
						'title'             => array( 'label' => 'Drawer title', 'type' => 'text' ),
						'loading_text'      => array( 'label' => 'Loading message', 'type' => 'text' ),
						'empty_text'        => array( 'label' => 'Empty bag message', 'type' => 'text' ),
						'continue_label'    => array( 'label' => 'Continue shopping button', 'type' => 'text' ),
						'continue_url'      => array( 'label' => 'Continue shopping URL', 'type' => 'text' ),
						'subtotal_label'    => array( 'label' => 'Subtotal label', 'type' => 'text' ),
						'shipping_message'  => array( 'label' => 'Shipping and tax message', 'type' => 'textarea' ),
						'checkout_label'    => array( 'label' => 'Checkout button', 'type' => 'text' ),
						'checkout_url'      => array( 'label' => 'Checkout URL', 'type' => 'text' ),
						'view_bag_label'    => array( 'label' => 'View bag button', 'type' => 'text' ),
					),
				),
			),
		),
		'homepage' => array(
			'label' => 'Homepage',
			'sections' => array(
				'hero' => array(
					'label' => 'Hero',
					'fields' => array(
						'enabled'         => array( 'label' => 'Enable section', 'type' => 'checkbox' ),
						'image_id'        => array( 'label' => 'Hero image', 'type' => 'media' ),
						'video_url'       => array( 'label' => 'Optional video URL', 'type' => 'url' ),
						'eyebrow'         => array( 'label' => 'Eyebrow', 'type' => 'text' ),
						'headline'        => array( 'label' => 'Title', 'type' => 'text' ),
						'subheadline'     => array( 'label' => 'Subtitle', 'type' => 'textarea' ),
						'primary_label'   => array( 'label' => 'Primary button text', 'type' => 'text' ),
						'primary_href'    => array( 'label' => 'Primary button URL', 'type' => 'text' ),
						'secondary_label' => array( 'label' => 'Secondary button text', 'type' => 'text' ),
						'secondary_href'  => array( 'label' => 'Secondary button URL', 'type' => 'text' ),
					),
				),
				'categories_section' => array(
					'label' => 'Featured categories',
					'description' => 'Choose and order categories under Products → Categories using the Featured and Sort order fields.',
					'fields' => array(
						'enabled' => array( 'label' => 'Enable section', 'type' => 'checkbox' ),
						'eyebrow' => array( 'label' => 'Eyebrow', 'type' => 'text' ),
						'title'   => array( 'label' => 'Title', 'type' => 'text' ),
						'limit'   => array( 'label' => 'Number of categories', 'type' => 'number', 'min' => 1, 'max' => 12 ),
					),
				),
				'featured_products' => array(
					'label' => 'Featured products',
					'description' => 'This section automatically uses products marked Featured in WooCommerce.',
					'fields' => array(
						'enabled'      => array( 'label' => 'Enable section', 'type' => 'checkbox' ),
						'eyebrow'      => array( 'label' => 'Eyebrow', 'type' => 'text' ),
						'title'        => array( 'label' => 'Title', 'type' => 'text' ),
						'button_label' => array( 'label' => 'Button text', 'type' => 'text' ),
						'button_url'   => array( 'label' => 'Button URL', 'type' => 'text' ),
						'limit'        => array( 'label' => 'Number of products', 'type' => 'number', 'min' => 1, 'max' => 12 ),
					),
				),
				'craft' => array(
					'label' => 'Craft section',
					'fields' => array(
						'enabled'    => array( 'label' => 'Enable section', 'type' => 'checkbox' ),
						'image_1_id' => array( 'label' => 'Primary image', 'type' => 'media' ),
						'image_2_id' => array( 'label' => 'Secondary image', 'type' => 'media' ),
						'eyebrow'    => array( 'label' => 'Eyebrow', 'type' => 'text' ),
						'title'      => array( 'label' => 'Title', 'type' => 'text' ),
						'body'       => array( 'label' => 'Description', 'type' => 'textarea' ),
						'button_label' => array( 'label' => 'Button text', 'type' => 'text' ),
						'button_url'   => array( 'label' => 'Button URL', 'type' => 'text' ),
						'steps'      => array(
							'label' => 'Craft steps',
							'type' => 'repeater',
							'fields' => array(
								'enabled' => array( 'label' => 'Enabled', 'type' => 'checkbox' ),
								'title'   => array( 'label' => 'Title', 'type' => 'text' ),
								'text'    => array( 'label' => 'Description', 'type' => 'textarea' ),
							),
						),
					),
				),
				'why' => array(
					'label' => 'Trust features',
					'fields' => array(
						'enabled' => array( 'label' => 'Enable section', 'type' => 'checkbox' ),
						'eyebrow' => array( 'label' => 'Eyebrow', 'type' => 'text' ),
						'title'   => array( 'label' => 'Title', 'type' => 'text' ),
						'items'   => array(
							'label' => 'Trust features',
							'type' => 'repeater',
							'fields' => array(
								'enabled' => array( 'label' => 'Enabled', 'type' => 'checkbox' ),
								'icon'    => array( 'label' => 'Icon name', 'type' => 'text' ),
								'title'   => array( 'label' => 'Title', 'type' => 'text' ),
								'text'    => array( 'label' => 'Description', 'type' => 'textarea' ),
							),
						),
					),
				),
				'custom' => array(
					'label' => 'Custom-project section',
					'fields' => array(
						'enabled'   => array( 'label' => 'Enable section', 'type' => 'checkbox' ),
						'image_id'  => array( 'label' => 'Image', 'type' => 'media' ),
						'title'     => array( 'label' => 'Title', 'type' => 'text' ),
						'body'      => array( 'label' => 'Description', 'type' => 'textarea' ),
						'cta_label' => array( 'label' => 'Button text', 'type' => 'text' ),
						'cta_href'  => array( 'label' => 'Button URL', 'type' => 'text' ),
					),
				),
				'testimonials' => array(
					'label' => 'Testimonials',
					'fields' => array(
						'enabled' => array( 'label' => 'Enable section', 'type' => 'checkbox' ),
						'eyebrow' => array( 'label' => 'Eyebrow', 'type' => 'text' ),
						'title'   => array( 'label' => 'Title', 'type' => 'text' ),
						'items'   => array(
							'label' => 'Testimonials',
							'type' => 'repeater',
							'fields' => array(
								'enabled'  => array( 'label' => 'Enabled', 'type' => 'checkbox' ),
								'image_id' => array( 'label' => 'Image', 'type' => 'media' ),
								'stars'    => array( 'label' => 'Stars', 'type' => 'number', 'min' => 1, 'max' => 5 ),
								'quote'    => array( 'label' => 'Quote', 'type' => 'textarea' ),
								'name'     => array( 'label' => 'Customer / company', 'type' => 'text' ),
								'subtitle' => array( 'label' => 'Subtitle', 'type' => 'text' ),
								'location' => array( 'label' => 'Location', 'type' => 'text' ),
							),
						),
					),
				),
			),
		),
		'shop' => array(
			'label' => 'Shop & Products',
			'sections' => array(
				'variation' => array(
					'label' => 'Natural-variation content',
					'fields' => array(
						'title' => array( 'label' => 'Title', 'type' => 'text' ),
						'body'  => array( 'label' => 'Description', 'type' => 'textarea' ),
						'items' => array(
							'label' => 'Variation points', 'type' => 'repeater',
							'fields' => array(
								'enabled' => array( 'label' => 'Enabled', 'type' => 'checkbox' ),
								'title' => array( 'label' => 'Title', 'type' => 'text' ),
								'text' => array( 'label' => 'Description', 'type' => 'textarea' ),
							),
						),
					),
				),
				'trade' => array(
					'label' => 'Trade programme',
					'fields' => array(
						'title'     => array( 'label' => 'Title', 'type' => 'text' ),
						'body'      => array( 'label' => 'Description', 'type' => 'textarea' ),
						'cta_label' => array( 'label' => 'Button text', 'type' => 'text' ),
					),
				),
			),
		),
		'pages' => array(
			'label' => 'Pages',
			'sections' => array(
				'story' => array(
					'label' => 'Our Story',
					'fields' => array(
						'image_id' => array( 'label' => 'Hero image', 'type' => 'media' ),
						'title' => array( 'label' => 'Title', 'type' => 'text' ),
						'body' => array( 'label' => 'Body', 'type' => 'textarea' ),
					),
				),
				'shipping' => array( 'label' => 'Shipping', 'fields' => array( 'title' => array( 'label' => 'Title', 'type' => 'text' ), 'body' => array( 'label' => 'Body', 'type' => 'textarea' ) ) ),
				'returns' => array( 'label' => 'Returns', 'fields' => array( 'title' => array( 'label' => 'Title', 'type' => 'text' ), 'body' => array( 'label' => 'Body', 'type' => 'textarea' ) ) ),
				'policies' => array(
					'label' => 'Policies and guides',
					'fields' => array(
						'installation' => array( 'label' => 'Installation guide', 'type' => 'textarea' ),
						'care' => array( 'label' => 'Care guide', 'type' => 'textarea' ),
						'privacy' => array( 'label' => 'Privacy policy', 'type' => 'textarea' ),
						'terms' => array( 'label' => 'Terms and conditions', 'type' => 'textarea' ),
					),
				),
			),
		),
		'blog' => array(
			'label' => 'Blog & Newsletter',
			'sections' => array(
				'newsletter' => array(
					'label' => 'Newsletter',
					'fields' => array(
						'title' => array( 'label' => 'Title', 'type' => 'text' ),
						'body' => array( 'label' => 'Description', 'type' => 'textarea' ),
						'button_label' => array( 'label' => 'Button text', 'type' => 'text' ),
					),
				),
			),
		),
		'footer' => array(
			'label' => 'Footer',
			'sections' => array(
				'footer' => array(
					'label' => 'Footer content',
					'fields' => array(
						'about' => array( 'label' => 'About text', 'type' => 'textarea' ),
						'shop_menu_title' => array( 'label' => 'Shop menu title', 'type' => 'text' ),
						'collections_menu_title' => array( 'label' => 'Collections menu title', 'type' => 'text' ),
						'information_menu_title' => array( 'label' => 'Information menu title', 'type' => 'text' ),
						'payment_note' => array( 'label' => 'Payment note', 'type' => 'text' ),
						'copyright' => array( 'label' => 'Copyright', 'type' => 'text' ),
					),
				),
			),
		),
		'social' => array(
			'label' => 'Social Media',
			'sections' => array(
				'social' => array(
					'label' => 'Social links',
					'fields' => array(
						'instagram' => array( 'label' => 'Instagram URL', 'type' => 'url' ),
						'pinterest' => array( 'label' => 'Pinterest URL', 'type' => 'url' ),
						'facebook' => array( 'label' => 'Facebook URL', 'type' => 'url' ),
						'linkedin' => array( 'label' => 'LinkedIn URL', 'type' => 'url' ),
					),
				),
			),
		),
		'design' => array(
			'label' => 'Design',
			'sections' => array(
				'design' => array(
					'label' => 'Global appearance',
					'fields' => array(
						'primary_color' => array( 'label' => 'Main / button color', 'type' => 'color' ),
						'secondary_color' => array( 'label' => 'Secondary color', 'type' => 'color' ),
						'background_color' => array( 'label' => 'Background color', 'type' => 'color' ),
						'text_color' => array( 'label' => 'Text color', 'type' => 'color' ),
						'button_text_color' => array( 'label' => 'Button text color', 'type' => 'color' ),
						'heading_font' => array( 'label' => 'Heading font family', 'type' => 'text' ),
						'body_font' => array( 'label' => 'Body font family', 'type' => 'text' ),
						'container_width' => array( 'label' => 'Container width (px)', 'type' => 'number', 'min' => 960, 'max' => 1920 ),
						'border_radius' => array( 'label' => 'Border radius (px)', 'type' => 'number', 'min' => 0, 'max' => 40 ),
					),
				),
			),
		),
	);
}

function zellij_sanitize_theme_settings( $value, $key = '' ) {
	if ( is_array( $value ) ) {
		$clean = array();
		foreach ( $value as $child_key => $child_value ) {
			$clean[ sanitize_key( (string) $child_key ) ] = zellij_sanitize_theme_settings( $child_value, (string) $child_key );
		}
		return $clean;
	}
	if ( str_ends_with( $key, '_id' ) || in_array( $key, array( 'limit', 'stars', 'order', 'container_width', 'border_radius' ), true ) ) {
		return (string) absint( $value );
	}
	if ( str_contains( $key, 'email' ) ) {
		return sanitize_email( $value );
	}
	if ( str_contains( $key, 'url' ) || str_contains( $key, 'href' ) ) {
		return esc_url_raw( $value );
	}
	if ( str_contains( $key, 'color' ) ) {
		return sanitize_hex_color( $value ) ?: '';
	}
	return wp_kses_post( (string) $value );
}

function zellij_sanitize_theme_settings_option( $value ) {
	$existing = get_option( 'zellij_site_settings', array() );
	$clean = zellij_sanitize_theme_settings( is_array( $value ) ? $value : array() );
	return array_replace( is_array( $existing ) ? $existing : array(), $clean );
}

function zellij_register_theme_settings() {
	register_setting(
		'zellij_theme_settings_group',
		'zellij_site_settings',
		array( 'type' => 'array', 'sanitize_callback' => 'zellij_sanitize_theme_settings_option', 'default' => array() )
	);
}
add_action( 'admin_init', 'zellij_register_theme_settings' );

function zellij_theme_settings_menu() {
	add_theme_page( 'Theme Settings', 'Theme Settings', 'manage_options', 'zellij-theme-settings', 'zellij_render_theme_settings_page' );
}
add_action( 'admin_menu', 'zellij_theme_settings_menu' );

function zellij_theme_settings_assets( $hook ) {
	if ( 'appearance_page_zellij-theme-settings' !== $hook ) {
		return;
	}
	wp_enqueue_media();
	wp_enqueue_style( 'zellij-theme-settings', get_template_directory_uri() . '/assets/admin-theme-settings.css', array(), '1.0.0' );
	wp_enqueue_script( 'zellij-theme-settings', get_template_directory_uri() . '/assets/admin-theme-settings.js', array( 'jquery' ), '1.0.0', true );
}
add_action( 'admin_enqueue_scripts', 'zellij_theme_settings_assets' );

function zellij_render_media_field( $name, $value ) {
	$id = absint( $value );
	$image = $id ? wp_get_attachment_image( $id, 'medium' ) : '';
	echo '<div class="zellij-media-field">';
	echo '<input type="hidden" class="zellij-media-id" name="' . esc_attr( $name ) . '" value="' . esc_attr( $id ) . '">';
	echo '<div class="zellij-media-preview">' . ( $image ? wp_kses_post( $image ) : '<span>No image selected</span>' ) . '</div>';
	echo '<p><button type="button" class="button zellij-media-select">Choose from Media Library</button> ';
	echo '<button type="button" class="button-link-delete zellij-media-remove"' . ( $id ? '' : ' hidden' ) . '>Remove</button></p>';
	if ( $id ) {
		echo '<a href="' . esc_url( get_edit_post_link( $id ) ) . '">Edit image and alt text</a>';
	}
	echo '</div>';
}

function zellij_render_setting_control( $name, $value, $field ) {
	$type = $field['type'] ?? 'text';
	if ( 'media' === $type ) {
		zellij_render_media_field( $name, $value );
		return;
	}
	if ( 'checkbox' === $type ) {
		echo '<input type="hidden" name="' . esc_attr( $name ) . '" value="0">';
		echo '<label><input type="checkbox" name="' . esc_attr( $name ) . '" value="1" ' . checked( '1', (string) $value, false ) . '> Enabled</label>';
		return;
	}
	if ( 'textarea' === $type ) {
		echo '<textarea class="large-text" rows="5" name="' . esc_attr( $name ) . '">' . esc_textarea( (string) $value ) . '</textarea>';
		return;
	}
	$attributes = '';
	foreach ( array( 'min', 'max', 'step' ) as $attribute ) {
		if ( isset( $field[ $attribute ] ) ) {
			$attributes .= ' ' . $attribute . '="' . esc_attr( $field[ $attribute ] ) . '"';
		}
	}
	$class = 'color' === $type ? 'zellij-color-field' : 'regular-text';
	echo '<input class="' . esc_attr( $class ) . '" type="' . esc_attr( $type ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( (string) $value ) . '"' . $attributes . '>';
}

function zellij_render_repeater( $name, $items, $field ) {
	$items = is_array( $items ) ? array_values( $items ) : array();
	echo '<div class="zellij-repeater" data-name="' . esc_attr( $name ) . '" data-fields="' . esc_attr( wp_json_encode( $field['fields'] ) ) . '">';
	echo '<div class="zellij-repeater-rows">';
	foreach ( $items as $index => $item ) {
		zellij_render_repeater_row( $name, $index, is_array( $item ) ? $item : array( 'text' => $item ), $field['fields'] );
	}
	echo '</div><p><button type="button" class="button button-secondary zellij-repeater-add">Add New</button></p></div>';
}

function zellij_render_repeater_row( $name, $index, $item, $fields ) {
	echo '<div class="zellij-repeater-row">';
	echo '<div class="zellij-repeater-toolbar"><strong>Item <span class="zellij-item-number">' . esc_html( $index + 1 ) . '</span></strong><span><button type="button" class="button-link zellij-move-up">↑ Up</button> <button type="button" class="button-link zellij-move-down">↓ Down</button> <button type="button" class="button-link-delete zellij-repeater-delete">Delete</button></span></div>';
	foreach ( $fields as $key => $child_field ) {
		$child_name = $name . '[' . $index . '][' . $key . ']';
		echo '<div class="zellij-repeater-field" data-field-key="' . esc_attr( $key ) . '"><label>' . esc_html( $child_field['label'] ) . '</label>';
		zellij_render_setting_control( $child_name, $item[ $key ] ?? ( 'checkbox' === $child_field['type'] ? '1' : '' ), $child_field );
		echo '</div>';
	}
	echo '</div>';
}

function zellij_render_theme_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$schema = zellij_theme_settings_schema();
	$active_tab = sanitize_key( $_GET['tab'] ?? 'general' );
	if ( ! isset( $schema[ $active_tab ] ) ) {
		$active_tab = 'general';
	}
	$settings = get_option( 'zellij_site_settings', array() );
	echo '<div class="wrap zellij-theme-settings"><h1>Theme Settings</h1>';
	echo '<p>Manage the Zellij storefront without editing code. Native content remains in WooCommerce Products, WordPress Posts, Menus, and Media.</p>';
	echo '<nav class="nav-tab-wrapper">';
	foreach ( $schema as $tab => $config ) {
		$url = add_query_arg( array( 'page' => 'zellij-theme-settings', 'tab' => $tab ), admin_url( 'themes.php' ) );
		echo '<a class="nav-tab ' . ( $active_tab === $tab ? 'nav-tab-active' : '' ) . '" href="' . esc_url( $url ) . '">' . esc_html( $config['label'] ) . '</a>';
	}
	echo '</nav><form method="post" action="options.php">';
	settings_fields( 'zellij_theme_settings_group' );
	foreach ( $schema[ $active_tab ]['sections'] as $section_key => $section ) {
		echo '<section class="zellij-settings-card"><h2>' . esc_html( $section['label'] ) . '</h2>';
		if ( ! empty( $section['description'] ) ) {
			echo '<p class="description">' . esc_html( $section['description'] ) . '</p>';
		}
		echo '<table class="form-table" role="presentation"><tbody>';
		foreach ( $section['fields'] as $key => $field ) {
			$value = $settings[ $section_key ][ $key ] ?? '';
			$name = 'zellij_site_settings[' . $section_key . '][' . $key . ']';
			echo '<tr><th scope="row"><label>' . esc_html( $field['label'] ) . '</label></th><td>';
			if ( 'repeater' === $field['type'] ) {
				zellij_render_repeater( $name, $value, $field );
			} else {
				zellij_render_setting_control( $name, $value, $field );
			}
			echo '</td></tr>';
		}
		echo '</tbody></table></section>';
	}
	submit_button( 'Save Theme Settings' );
	echo '</form></div>';
}

function zellij_settings_media_payload( $settings ) {
	$mappings = array(
		'brand'  => array( 'logo_id' => 'logo_url' ),
		'header' => array( 'sticky_logo_id' => 'sticky_logo_url' ),
		'hero'   => array( 'image_id' => 'image_url' ),
		'craft'  => array( 'image_1_id' => 'image_1', 'image_2_id' => 'image_2' ),
		'custom' => array( 'image_id' => 'image_url' ),
		'story'  => array( 'image_id' => 'image_url' ),
	);
	foreach ( $mappings as $section => $fields ) {
		foreach ( $fields as $id_key => $url_key ) {
			$id = absint( $settings[ $section ][ $id_key ] ?? 0 );
			if ( $id ) {
				$settings[ $section ][ $url_key ] = wp_get_attachment_image_url( $id, 'full' ) ?: '';
				$settings[ $section ][ $url_key . '_alt' ] = get_post_meta( $id, '_wp_attachment_image_alt', true );
			}
		}
	}
	return $settings;
}

function zellij_theme_design_css() {
	$design = get_option( 'zellij_site_settings', array() )['design'] ?? array();
	$variables = array(
		'--primary' => sanitize_hex_color( $design['primary_color'] ?? '' ),
		'--secondary' => sanitize_hex_color( $design['secondary_color'] ?? '' ),
		'--background' => sanitize_hex_color( $design['background_color'] ?? '' ),
		'--foreground' => sanitize_hex_color( $design['text_color'] ?? '' ),
		'--primary-foreground' => sanitize_hex_color( $design['button_text_color'] ?? '' ),
		'--radius' => isset( $design['border_radius'] ) ? absint( $design['border_radius'] ) . 'px' : '',
		'--zellij-container-width' => isset( $design['container_width'] ) ? absint( $design['container_width'] ) . 'px' : '',
		'--font-display' => ! empty( $design['heading_font'] ) ? '"' . sanitize_text_field( $design['heading_font'] ) . '", serif' : '',
		'--font-sans' => ! empty( $design['body_font'] ) ? '"' . sanitize_text_field( $design['body_font'] ) . '", sans-serif' : '',
	);
	$css = ':root{';
	foreach ( array_filter( $variables ) as $name => $value ) {
		$css .= $name . ':' . $value . ';';
	}
	$css .= '}.container-wide{max-width:var(--zellij-container-width,88rem)!important;}';
	wp_add_inline_style( 'zellij-app-0', $css );
}
add_action( 'wp_enqueue_scripts', 'zellij_theme_design_css', 30 );
