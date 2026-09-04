<?php
/**
 * Native WordPress content types and editing screens for the Zellij storefront.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function zellij_taxonomy_map() {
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

function zellij_register_content_types() {
	$post_types = array(
		'zellij_product' => array( 'Products', 'Product', 'dashicons-cart', array( 'title', 'editor', 'excerpt', 'thumbnail', 'page-attributes' ) ),
		'zellij_project' => array( 'Projects', 'Project', 'dashicons-format-gallery', array( 'title', 'editor', 'thumbnail', 'page-attributes' ) ),
		'zellij_journal' => array( 'Journal', 'Journal Post', 'dashicons-welcome-write-blog', array( 'title', 'editor', 'excerpt', 'thumbnail' ) ),
		'zellij_testimonial' => array( 'Testimonials', 'Testimonial', 'dashicons-format-quote', array( 'title', 'editor', 'page-attributes' ) ),
		'zellij_order' => array( 'Orders', 'Order', 'dashicons-clipboard', array( 'title' ) ),
		'zellij_inquiry' => array( 'Enquiries', 'Enquiry', 'dashicons-email-alt', array( 'title' ) ),
		'zellij_subscriber' => array( 'Subscribers', 'Subscriber', 'dashicons-groups', array( 'title' ) ),
	);

	foreach ( $post_types as $type => $config ) {
		register_post_type(
			$type,
			array(
				'labels' => array(
					'name'          => $config[0],
					'singular_name' => $config[1],
					'add_new_item'  => 'Add New ' . $config[1],
					'edit_item'     => 'Edit ' . $config[1],
				),
				'public'       => in_array( $type, array( 'zellij_product', 'zellij_project', 'zellij_journal', 'zellij_testimonial' ), true ),
				'show_ui'      => true,
				'show_in_menu' => 'zellij-content',
				'show_in_rest' => true,
				'has_archive'  => false,
				'rewrite'      => false,
				'menu_icon'    => $config[2],
				'supports'     => $config[3],
			)
		);
	}

	$labels = array(
		'category'   => array( 'Categories', 'Category' ),
		'collection' => array( 'Collections', 'Collection' ),
		'color'      => array( 'Colors', 'Color' ),
		'pattern'    => array( 'Patterns', 'Pattern' ),
		'shape'      => array( 'Shapes', 'Shape' ),
		'finish'     => array( 'Finishes', 'Finish' ),
		'size'       => array( 'Sizes', 'Size' ),
	);

	foreach ( zellij_taxonomy_map() as $type => $taxonomy ) {
		register_taxonomy(
			$taxonomy,
			array( 'zellij_product' ),
			array(
				'labels' => array(
					'name'          => $labels[ $type ][0],
					'singular_name' => $labels[ $type ][1],
				),
				'public'            => true,
				'show_ui'           => true,
				'show_admin_column' => true,
				'show_in_rest'      => true,
				'hierarchical'      => 'category' === $type,
				'rewrite'           => false,
			)
		);
	}
}
add_action( 'init', 'zellij_register_content_types' );

function zellij_admin_menu() {
	add_menu_page(
		'Zellij Site',
		'Zellij Site',
		'edit_posts',
		'zellij-content',
		'zellij_render_settings_page',
		'dashicons-store',
		3
	);

	add_submenu_page( 'zellij-content', 'Site Text & Images', 'Site Text & Images', 'manage_options', 'zellij-content', 'zellij_render_settings_page' );

	$labels = array(
		'zellij_category'   => 'Categories',
		'zellij_collection' => 'Collections',
		'zellij_color'      => 'Colors',
		'zellij_pattern'    => 'Patterns',
		'zellij_shape'      => 'Shapes',
		'zellij_finish'     => 'Finishes',
		'zellij_size'       => 'Sizes',
	);

	foreach ( $labels as $taxonomy => $label ) {
		add_submenu_page(
			'zellij-content',
			$label,
			$label,
			'manage_categories',
			'edit-tags.php?taxonomy=' . $taxonomy . '&post_type=zellij_product'
		);
	}
}
add_action( 'admin_menu', 'zellij_admin_menu' );

function zellij_register_settings() {
	register_setting(
		'zellij_content_settings',
		'zellij_site_settings',
		array(
			'type'              => 'array',
			'sanitize_callback' => 'zellij_sanitize_settings',
			'default'           => array(),
		)
	);
}
add_action( 'admin_init', 'zellij_register_settings' );

function zellij_sanitize_settings( $value ) {
	if ( is_array( $value ) ) {
		$clean = array();
		foreach ( $value as $key => $item ) {
			$clean[ sanitize_key( (string) $key ) ] = zellij_sanitize_settings( $item );
		}
		return $clean;
	}

	return wp_kses_post( (string) $value );
}

function zellij_setting_label( $key ) {
	return ucwords( str_replace( array( '_', '-' ), ' ', (string) $key ) );
}

function zellij_render_setting_fields( $value, $name, $label, $depth = 0 ) {
	if ( is_array( $value ) ) {
		echo '<fieldset style="margin:12px 0 18px;padding:14px;border:1px solid #dcdcde;background:#fff">';
		echo '<legend style="padding:0 6px;font-weight:600">' . esc_html( $label ) . '</legend>';
		foreach ( $value as $key => $item ) {
			zellij_render_setting_fields( $item, $name . '[' . $key . ']', zellij_setting_label( $key ), $depth + 1 );
		}
		echo '</fieldset>';
		return;
	}

	$is_long = strlen( (string) $value ) > 90 || preg_match( '/body|text|description|subheadline|about|privacy|terms|installation|care|quote/i', $label );
	echo '<p style="margin:10px 0">';
	echo '<label style="display:block;font-weight:600;margin-bottom:4px">' . esc_html( $label ) . '</label>';
	if ( $is_long ) {
		echo '<textarea class="large-text" rows="4" name="' . esc_attr( $name ) . '">' . esc_textarea( (string) $value ) . '</textarea>';
	} else {
		echo '<input class="regular-text" type="text" name="' . esc_attr( $name ) . '" value="' . esc_attr( (string) $value ) . '">';
	}
	echo '</p>';
}

function zellij_render_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$settings = get_option( 'zellij_site_settings', array() );
	echo '<div class="wrap"><h1>Zellij Site Text & Images</h1>';
	echo '<p>Edit the storefront wording, contact details, links, and image URLs here. Products and catalog classifications have their own menus under <strong>Zellij Site</strong>.</p>';
	echo '<form method="post" action="options.php">';
	settings_fields( 'zellij_content_settings' );
	foreach ( $settings as $section => $value ) {
		zellij_render_setting_fields( $value, 'zellij_site_settings[' . $section . ']', zellij_setting_label( $section ) );
	}
	submit_button( 'Save Site Content' );
	echo '</form></div>';
}

function zellij_product_fields() {
	return array(
		'_zellij_price'          => array( 'Price', 'number' ),
		'_zellij_sale_price'     => array( 'Sale price', 'number' ),
		'_zellij_sample_price'   => array( 'Sample price', 'number' ),
		'_zellij_unit'           => array( 'Unit', 'text' ),
		'_zellij_sku'            => array( 'SKU', 'text' ),
		'_zellij_stock'          => array( 'Stock', 'number' ),
		'_zellij_in_stock'       => array( 'In stock', 'checkbox' ),
		'_zellij_featured'       => array( 'Featured', 'checkbox' ),
		'_zellij_best_seller'    => array( 'Best seller', 'checkbox' ),
		'_zellij_images'         => array( 'Image URLs (one per line)', 'textarea' ),
		'_zellij_specs'          => array( 'Specifications (JSON)', 'textarea' ),
		'_zellij_variants'       => array( 'Variants (JSON)', 'textarea' ),
		'_zellij_installation'   => array( 'Installation', 'textarea' ),
		'_zellij_care'           => array( 'Care', 'textarea' ),
		'_zellij_shipping_info'  => array( 'Shipping information', 'textarea' ),
		'_zellij_returns_info'   => array( 'Returns information', 'textarea' ),
	);
}

function zellij_project_fields() {
	return array(
		'_zellij_location'    => array( 'Location', 'text' ),
		'_zellij_image_url'   => array( 'Main image URL', 'text' ),
		'_zellij_gallery'     => array( 'Gallery image URLs (one per line)', 'textarea' ),
		'_zellij_product_ids' => array( 'Related product IDs (comma separated)', 'text' ),
		'_zellij_featured'    => array( 'Featured', 'checkbox' ),
	);
}

function zellij_journal_fields() {
	return array(
		'_zellij_cover_url' => array( 'Cover image URL', 'text' ),
		'_zellij_category'  => array( 'Journal category', 'text' ),
		'_zellij_author'    => array( 'Display author', 'text' ),
	);
}

function zellij_testimonial_fields() {
	return array(
		'_zellij_role'     => array( 'Role', 'text' ),
		'_zellij_location' => array( 'Location', 'text' ),
		'_zellij_rating'   => array( 'Rating (1–5)', 'number' ),
	);
}

function zellij_add_meta_boxes() {
	add_meta_box( 'zellij_product_details', 'Product Details', 'zellij_render_product_meta_box', 'zellij_product', 'normal', 'high' );
	add_meta_box( 'zellij_project_details', 'Project Details', 'zellij_render_project_meta_box', 'zellij_project', 'normal', 'high' );
	add_meta_box( 'zellij_journal_details', 'Journal Details', 'zellij_render_journal_meta_box', 'zellij_journal', 'normal', 'high' );
	add_meta_box( 'zellij_testimonial_details', 'Testimonial Details', 'zellij_render_testimonial_meta_box', 'zellij_testimonial', 'normal', 'high' );
	foreach ( array( 'zellij_order', 'zellij_inquiry', 'zellij_subscriber' ) as $type ) {
		add_meta_box( 'zellij_submission_details', 'Submission Details', 'zellij_render_submission_meta_box', $type, 'normal', 'high' );
	}
}
add_action( 'add_meta_boxes', 'zellij_add_meta_boxes' );

function zellij_render_fields( $post, $fields ) {
	wp_nonce_field( 'zellij_save_meta', 'zellij_meta_nonce' );
	echo '<table class="form-table"><tbody>';
	foreach ( $fields as $key => $config ) {
		$value = get_post_meta( $post->ID, $key, true );
		echo '<tr><th><label for="' . esc_attr( $key ) . '">' . esc_html( $config[0] ) . '</label></th><td>';
		if ( 'textarea' === $config[1] ) {
			echo '<textarea class="large-text" rows="5" id="' . esc_attr( $key ) . '" name="' . esc_attr( $key ) . '">' . esc_textarea( (string) $value ) . '</textarea>';
		} elseif ( 'checkbox' === $config[1] ) {
			echo '<label><input type="checkbox" id="' . esc_attr( $key ) . '" name="' . esc_attr( $key ) . '" value="1" ' . checked( '1', (string) $value, false ) . '> Yes</label>';
		} else {
			$step = 'number' === $config[1] ? ' step="0.01"' : '';
			echo '<input class="regular-text" type="' . esc_attr( $config[1] ) . '"' . $step . ' id="' . esc_attr( $key ) . '" name="' . esc_attr( $key ) . '" value="' . esc_attr( (string) $value ) . '">';
		}
		echo '</td></tr>';
	}
	echo '</tbody></table>';
}

function zellij_render_product_meta_box( $post ) { zellij_render_fields( $post, zellij_product_fields() ); }
function zellij_render_project_meta_box( $post ) { zellij_render_fields( $post, zellij_project_fields() ); }
function zellij_render_journal_meta_box( $post ) { zellij_render_fields( $post, zellij_journal_fields() ); }
function zellij_render_testimonial_meta_box( $post ) { zellij_render_fields( $post, zellij_testimonial_fields() ); }

function zellij_render_submission_meta_box( $post ) {
	$data = get_post_meta( $post->ID, '_zellij_submission_data', true );
	if ( ! is_array( $data ) ) {
		$data = array();
	}
	echo '<table class="widefat striped"><tbody>';
	foreach ( $data as $key => $value ) {
		echo '<tr><th style="width:180px">' . esc_html( zellij_setting_label( $key ) ) . '</th><td><pre style="white-space:pre-wrap;margin:0">' . esc_html( is_scalar( $value ) ? (string) $value : wp_json_encode( $value, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE ) ) . '</pre></td></tr>';
	}
	echo '</tbody></table>';
}

function zellij_save_post_meta( $post_id ) {
	if ( ! isset( $_POST['zellij_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['zellij_meta_nonce'] ) ), 'zellij_save_meta' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	$type = get_post_type( $post_id );
	$maps = array(
		'zellij_product'     => zellij_product_fields(),
		'zellij_project'     => zellij_project_fields(),
		'zellij_journal'     => zellij_journal_fields(),
		'zellij_testimonial' => zellij_testimonial_fields(),
	);
	if ( empty( $maps[ $type ] ) ) {
		return;
	}

	foreach ( $maps[ $type ] as $key => $config ) {
		if ( 'checkbox' === $config[1] ) {
			update_post_meta( $post_id, $key, isset( $_POST[ $key ] ) ? '1' : '0' );
			continue;
		}
		$value = isset( $_POST[ $key ] ) ? wp_unslash( $_POST[ $key ] ) : '';
		if ( 'number' === $config[1] ) {
			$value = '' === $value ? '' : (string) (float) $value;
		} elseif ( 'textarea' === $config[1] ) {
			$value = sanitize_textarea_field( $value );
		} else {
			$value = sanitize_text_field( $value );
		}
		update_post_meta( $post_id, $key, $value );
	}
}
add_action( 'save_post', 'zellij_save_post_meta' );

function zellij_taxonomy_add_fields() {
	?>
	<div class="form-field"><label for="zellij_image_url">Image URL</label><input type="text" name="zellij_image_url" id="zellij_image_url"></div>
	<div class="form-field"><label for="zellij_hex">Color hex</label><input type="text" name="zellij_hex" id="zellij_hex" placeholder="#c4654a"></div>
	<div class="form-field"><label><input type="checkbox" name="zellij_featured" value="1"> Featured</label></div>
	<div class="form-field"><label for="zellij_sort_order">Sort order</label><input type="number" name="zellij_sort_order" id="zellij_sort_order" value="0"></div>
	<?php
}

function zellij_taxonomy_edit_fields( $term ) {
	?>
	<tr class="form-field"><th><label for="zellij_image_url">Image URL</label></th><td><input type="text" name="zellij_image_url" id="zellij_image_url" value="<?php echo esc_attr( get_term_meta( $term->term_id, '_zellij_image_url', true ) ); ?>"></td></tr>
	<tr class="form-field"><th><label for="zellij_hex">Color hex</label></th><td><input type="text" name="zellij_hex" id="zellij_hex" value="<?php echo esc_attr( get_term_meta( $term->term_id, '_zellij_hex', true ) ); ?>"></td></tr>
	<tr class="form-field"><th>Featured</th><td><label><input type="checkbox" name="zellij_featured" value="1" <?php checked( '1', get_term_meta( $term->term_id, '_zellij_featured', true ) ); ?>> Yes</label></td></tr>
	<tr class="form-field"><th><label for="zellij_sort_order">Sort order</label></th><td><input type="number" name="zellij_sort_order" id="zellij_sort_order" value="<?php echo esc_attr( get_term_meta( $term->term_id, '_zellij_sort_order', true ) ); ?>"></td></tr>
	<?php
}

function zellij_save_term_fields( $term_id ) {
	update_term_meta( $term_id, '_zellij_image_url', isset( $_POST['zellij_image_url'] ) ? esc_url_raw( wp_unslash( $_POST['zellij_image_url'] ) ) : '' );
	update_term_meta( $term_id, '_zellij_hex', isset( $_POST['zellij_hex'] ) ? sanitize_hex_color( wp_unslash( $_POST['zellij_hex'] ) ) : '' );
	update_term_meta( $term_id, '_zellij_featured', isset( $_POST['zellij_featured'] ) ? '1' : '0' );
	update_term_meta( $term_id, '_zellij_sort_order', isset( $_POST['zellij_sort_order'] ) ? (string) intval( $_POST['zellij_sort_order'] ) : '0' );
}

foreach ( zellij_taxonomy_map() as $taxonomy ) {
	add_action( $taxonomy . '_add_form_fields', 'zellij_taxonomy_add_fields' );
	add_action( $taxonomy . '_edit_form_fields', 'zellij_taxonomy_edit_fields' );
	add_action( 'created_' . $taxonomy, 'zellij_save_term_fields' );
	add_action( 'edited_' . $taxonomy, 'zellij_save_term_fields' );
}
