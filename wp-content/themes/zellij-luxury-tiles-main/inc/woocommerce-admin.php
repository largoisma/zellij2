<?php
/**
 * Native WooCommerce and WordPress administration enhancements.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function zellij_register_native_content() {
	register_nav_menus(
		array(
			'primary'     => 'Primary Navigation',
			'footer_shop' => 'Footer Shop',
			'footer_collections' => 'Footer Collections',
			'footer_info' => 'Footer Information',
		)
	);

	register_post_type(
		'zellij_project',
		array(
			'labels' => array( 'name' => 'Projects', 'singular_name' => 'Project', 'add_new_item' => 'Add New Project', 'edit_item' => 'Edit Project' ),
			'public' => true,
			'show_ui' => true,
			'show_in_menu' => 'themes.php',
			'show_in_rest' => true,
			'has_archive' => false,
			'rewrite' => false,
			'supports' => array( 'title', 'editor', 'excerpt', 'thumbnail', 'page-attributes' ),
		)
	);

	foreach ( array(
		'zellij_inquiry' => array( 'Enquiries', 'Enquiry' ),
		'zellij_subscriber' => array( 'Newsletter Subscribers', 'Subscriber' ),
	) as $type => $labels ) {
		register_post_type(
			$type,
			array(
				'labels' => array( 'name' => $labels[0], 'singular_name' => $labels[1] ),
				'public' => false,
				'show_ui' => true,
				'show_in_menu' => 'themes.php',
				'supports' => array( 'title' ),
			)
		);
	}

	// Keep migrated source records available for rollback, but remove their old
	// duplicate admin menus now that WooCommerce and Posts own the content.
	foreach ( array( 'zellij_product', 'zellij_journal', 'zellij_testimonial', 'zellij_order' ) as $legacy_type ) {
		register_post_type( $legacy_type, array( 'public' => false, 'show_ui' => false, 'rewrite' => false ) );
	}
}
add_action( 'init', 'zellij_register_native_content', 5 );

function zellij_product_custom_fields() {
	echo '<div class="options_group">';
	woocommerce_wp_text_input( array( 'id' => '_zellij_sample_price', 'label' => 'Sample price', 'type' => 'number', 'custom_attributes' => array( 'step' => '0.01', 'min' => '0' ), 'description' => 'Price for one sample tile.' ) );
	woocommerce_wp_select( array( 'id' => '_zellij_unit', 'label' => 'Price unit', 'options' => array( '' => 'Standard product price', 'per piece' => 'Per piece', 'per box' => 'Per box', 'per m²' => 'Per m²', 'sample' => 'Sample' ), 'description' => 'How the purchasable WooCommerce price is measured on the storefront.' ) );
	woocommerce_wp_checkbox( array( 'id' => '_zellij_best_seller', 'label' => 'Best seller', 'description' => 'Highlight this product as a best seller.' ) );
	woocommerce_wp_text_input( array( 'id' => '_zellij_material', 'label' => 'Zellij material', 'description' => 'Example: Moroccan clay.' ) );
	woocommerce_wp_text_input( array( 'id' => '_zellij_thickness', 'label' => 'Tile thickness', 'description' => 'Include the unit, for example 12 mm.' ) );
	woocommerce_wp_text_input( array( 'id' => '_zellij_usage', 'label' => 'Usage', 'description' => 'Example: Indoor / outdoor; wall / floor.' ) );
	woocommerce_wp_text_input( array( 'id' => '_zellij_surface', 'label' => 'Surface type', 'description' => 'Example: Smooth, textured, or glazed.' ) );
	woocommerce_wp_text_input( array( 'id' => '_zellij_country_of_origin', 'label' => 'Country of origin', 'description' => 'Example: Morocco.' ) );
	woocommerce_wp_checkbox( array( 'id' => '_zellij_handmade', 'label' => 'Handmade / artisanal', 'description' => 'Mark products made by hand using an artisanal process.' ) );
	echo '</div><div class="options_group">';
	woocommerce_wp_textarea_input( array( 'id' => '_zellij_installation', 'label' => 'Installation information' ) );
	woocommerce_wp_textarea_input( array( 'id' => '_zellij_care', 'label' => 'Care information' ) );
	woocommerce_wp_textarea_input( array( 'id' => '_zellij_shipping_info', 'label' => 'Shipping information' ) );
	woocommerce_wp_textarea_input( array( 'id' => '_zellij_returns_info', 'label' => 'Returns information' ) );
	echo '</div>';
}
add_action( 'woocommerce_product_options_general_product_data', 'zellij_product_custom_fields' );

function zellij_save_product_custom_fields( $product ) {
	foreach ( array( '_zellij_sample_price', '_zellij_unit', '_zellij_material', '_zellij_thickness', '_zellij_usage', '_zellij_surface', '_zellij_country_of_origin', '_zellij_installation', '_zellij_care', '_zellij_shipping_info', '_zellij_returns_info' ) as $key ) {
		if ( isset( $_POST[ $key ] ) ) {
			$value = wp_unslash( $_POST[ $key ] );
			$value = '_zellij_sample_price' === $key ? wc_format_decimal( $value ) : wp_kses_post( $value );
			$product->update_meta_data( $key, $value );
		}
	}
	$product->update_meta_data( '_zellij_best_seller', isset( $_POST['_zellij_best_seller'] ) ? '1' : '0' );
	$product->update_meta_data( '_zellij_handmade', isset( $_POST['_zellij_handmade'] ) ? '1' : '0' );
}
add_action( 'woocommerce_admin_process_product_object', 'zellij_save_product_custom_fields' );

/**
 * Add a visual swatch override to every native WooCommerce variation.
 * The variation image, price, stock and SKU remain the standard WooCommerce
 * fields directly above this control.
 */
function zellij_variation_swatch_color_field( $loop, $variation_data, $variation ) {
	$color = sanitize_hex_color( (string) get_post_meta( $variation->ID, '_zellij_swatch_color', true ) );
	if ( ! $color ) {
		$variation_product = wc_get_product( $variation->ID );
		$attributes = $variation_product instanceof WC_Product_Variation ? $variation_product->get_variation_attributes() : array();
		$color_slug = isset( $attributes['attribute_pa_color'] ) ? $attributes['attribute_pa_color'] : '';
		$color_term = $color_slug ? get_term_by( 'slug', $color_slug, 'pa_color' ) : false;
		if ( $color_term && ! is_wp_error( $color_term ) ) {
			$color = sanitize_hex_color( (string) get_term_meta( $color_term->term_id, '_zellij_hex', true ) );
		}
	}

	woocommerce_wp_text_input(
		array(
			'id'            => '_zellij_swatch_color_' . $variation->ID,
			'name'          => '_zellij_swatch_color[' . $variation->ID . ']',
			'value'         => $color ?: '#d6d3d1',
			'label'         => 'Color swatch',
			'description'   => 'The circle color shown for this variation on the product page.',
			'desc_tip'      => true,
			'type'          => 'color',
			'wrapper_class' => 'form-row form-row-full',
		)
	);
}
add_action( 'woocommerce_product_after_variable_attributes', 'zellij_variation_swatch_color_field', 10, 3 );

function zellij_save_variation_swatch_color( $variation_id ) {
	if ( ! isset( $_POST['_zellij_swatch_color'] ) || ! is_array( $_POST['_zellij_swatch_color'] ) ) {
		return;
	}

	$raw_color = isset( $_POST['_zellij_swatch_color'][ $variation_id ] )
		? wp_unslash( $_POST['_zellij_swatch_color'][ $variation_id ] )
		: '';
	$color = sanitize_hex_color( $raw_color );
	if ( $color ) {
		update_post_meta( $variation_id, '_zellij_swatch_color', $color );
	} else {
		delete_post_meta( $variation_id, '_zellij_swatch_color' );
	}
}
add_action( 'woocommerce_save_product_variation', 'zellij_save_variation_swatch_color', 10, 1 );

function zellij_product_cat_add_fields() {
	?>
	<div class="form-field"><label for="zellij_frontend_type">Storefront type</label><select name="zellij_frontend_type" id="zellij_frontend_type"><option value="category">Category / format</option><option value="collection">Collection</option></select><p>Controls where this category appears in the storefront.</p></div>
	<div class="form-field"><label><input type="checkbox" name="zellij_featured" value="1"> Featured on homepage</label></div>
	<div class="form-field"><label for="zellij_sort_order">Storefront sort order</label><input type="number" name="zellij_sort_order" id="zellij_sort_order" value="0"></div>
	<?php
}
add_action( 'product_cat_add_form_fields', 'zellij_product_cat_add_fields' );

function zellij_product_cat_edit_fields( $term ) {
	$type = get_term_meta( $term->term_id, '_zellij_frontend_type', true ) ?: 'category';
	?>
	<tr class="form-field"><th><label for="zellij_frontend_type">Storefront type</label></th><td><select name="zellij_frontend_type" id="zellij_frontend_type"><option value="category" <?php selected( $type, 'category' ); ?>>Category / format</option><option value="collection" <?php selected( $type, 'collection' ); ?>>Collection</option></select></td></tr>
	<tr class="form-field"><th>Homepage</th><td><label><input type="checkbox" name="zellij_featured" value="1" <?php checked( '1', get_term_meta( $term->term_id, '_zellij_featured', true ) ); ?>> Featured on homepage</label></td></tr>
	<tr class="form-field"><th><label for="zellij_sort_order">Storefront sort order</label></th><td><input type="number" name="zellij_sort_order" id="zellij_sort_order" value="<?php echo esc_attr( get_term_meta( $term->term_id, '_zellij_sort_order', true ) ); ?>"></td></tr>
	<?php
}
add_action( 'product_cat_edit_form_fields', 'zellij_product_cat_edit_fields' );

function zellij_save_product_cat_fields( $term_id ) {
	update_term_meta( $term_id, '_zellij_frontend_type', isset( $_POST['zellij_frontend_type'] ) ? sanitize_key( wp_unslash( $_POST['zellij_frontend_type'] ) ) : 'category' );
	update_term_meta( $term_id, '_zellij_featured', isset( $_POST['zellij_featured'] ) ? '1' : '0' );
	update_term_meta( $term_id, '_zellij_sort_order', isset( $_POST['zellij_sort_order'] ) ? (string) intval( $_POST['zellij_sort_order'] ) : '0' );
}
add_action( 'created_product_cat', 'zellij_save_product_cat_fields' );
add_action( 'edited_product_cat', 'zellij_save_product_cat_fields' );

function zellij_invalidate_product_category_storefront_data( $term_id ) {
	clean_term_cache( (int) $term_id, 'product_cat' );
	if ( function_exists( 'wc_delete_product_transients' ) ) {
		wc_delete_product_transients();
	}
	update_option( 'zellij_product_cat_revision', (string) microtime( true ), false );
}
add_action( 'created_product_cat', 'zellij_invalidate_product_category_storefront_data', 100 );
add_action( 'edited_product_cat', 'zellij_invalidate_product_category_storefront_data', 100 );
add_action( 'delete_product_cat', 'zellij_invalidate_product_category_storefront_data', 100 );

function zellij_attribute_taxonomies() {
	return array( 'pa_color', 'pa_pattern', 'pa_shape', 'pa_finish', 'pa_size' );
}

function zellij_attribute_add_fields() {
	?>
	<div class="form-field"><label>Image</label><?php zellij_render_media_field( 'zellij_image_id', '' ); ?></div>
	<div class="form-field"><label for="zellij_hex">Color hex</label><input type="color" name="zellij_hex" id="zellij_hex"></div>
	<div class="form-field"><label><input type="checkbox" name="zellij_featured" value="1"> Featured</label></div>
	<div class="form-field"><label for="zellij_sort_order">Sort order</label><input type="number" name="zellij_sort_order" id="zellij_sort_order" value="0"></div>
	<?php
}

function zellij_attribute_edit_fields( $term ) {
	?>
	<tr class="form-field"><th>Image</th><td><?php zellij_render_media_field( 'zellij_image_id', get_term_meta( $term->term_id, '_zellij_image_id', true ) ); ?></td></tr>
	<tr class="form-field"><th><label for="zellij_hex">Color hex</label></th><td><input type="color" name="zellij_hex" id="zellij_hex" value="<?php echo esc_attr( get_term_meta( $term->term_id, '_zellij_hex', true ) ?: '#ffffff' ); ?>"></td></tr>
	<tr class="form-field"><th>Featured</th><td><label><input type="checkbox" name="zellij_featured" value="1" <?php checked( '1', get_term_meta( $term->term_id, '_zellij_featured', true ) ); ?>> Featured</label></td></tr>
	<tr class="form-field"><th><label for="zellij_sort_order">Sort order</label></th><td><input type="number" name="zellij_sort_order" id="zellij_sort_order" value="<?php echo esc_attr( get_term_meta( $term->term_id, '_zellij_sort_order', true ) ); ?>"></td></tr>
	<?php
}

function zellij_save_attribute_fields( $term_id ) {
	update_term_meta( $term_id, '_zellij_image_id', isset( $_POST['zellij_image_id'] ) ? (string) absint( $_POST['zellij_image_id'] ) : '' );
	update_term_meta( $term_id, '_zellij_hex', isset( $_POST['zellij_hex'] ) ? sanitize_hex_color( wp_unslash( $_POST['zellij_hex'] ) ) : '' );
	update_term_meta( $term_id, '_zellij_featured', isset( $_POST['zellij_featured'] ) ? '1' : '0' );
	update_term_meta( $term_id, '_zellij_sort_order', isset( $_POST['zellij_sort_order'] ) ? (string) intval( $_POST['zellij_sort_order'] ) : '0' );
}

foreach ( zellij_attribute_taxonomies() as $taxonomy ) {
	add_action( $taxonomy . '_add_form_fields', 'zellij_attribute_add_fields' );
	add_action( $taxonomy . '_edit_form_fields', 'zellij_attribute_edit_fields' );
	add_action( 'created_' . $taxonomy, 'zellij_save_attribute_fields' );
	add_action( 'edited_' . $taxonomy, 'zellij_save_attribute_fields' );
}

function zellij_project_meta_box() {
	add_meta_box( 'zellij_project_details', 'Project Details', 'zellij_render_project_meta_box_native', 'zellij_project', 'normal', 'high' );
	foreach ( array( 'zellij_inquiry', 'zellij_subscriber' ) as $type ) {
		add_meta_box( 'zellij_submission_details', 'Submission Details', 'zellij_render_submission_meta_box_native', $type, 'normal', 'high' );
	}
}
add_action( 'add_meta_boxes', 'zellij_project_meta_box' );

function zellij_render_project_meta_box_native( $post ) {
	wp_nonce_field( 'zellij_project_save', 'zellij_project_nonce' );
	$gallery_ids = get_post_meta( $post->ID, '_zellij_gallery_ids', true );
	$gallery_ids = is_array( $gallery_ids ) ? $gallery_ids : array();
	$selected_products = get_post_meta( $post->ID, '_zellij_product_ids', true );
	$selected_products = array_filter( array_map( 'absint', is_array( $selected_products ) ? $selected_products : explode( ',', (string) $selected_products ) ) );
	echo '<p><label><strong>Location</strong></label><br><input class="regular-text" type="text" name="zellij_project_location" value="' . esc_attr( get_post_meta( $post->ID, '_zellij_location', true ) ) . '"></p>';
	echo '<p><label><input type="checkbox" name="zellij_project_featured" value="1" ' . checked( '1', get_post_meta( $post->ID, '_zellij_featured', true ), false ) . '> Featured project</label></p>';
	echo '<div class="zellij-gallery-field"><strong>Gallery</strong><input type="hidden" class="zellij-gallery-ids" name="zellij_project_gallery_ids" value="' . esc_attr( implode( ',', $gallery_ids ) ) . '"><div class="zellij-gallery-preview">';
	foreach ( $gallery_ids as $image_id ) {
		echo wp_kses_post( wp_get_attachment_image( $image_id, 'thumbnail' ) );
	}
	echo '</div><p><button type="button" class="button zellij-gallery-select">Choose gallery images</button> <button type="button" class="button-link-delete zellij-gallery-clear">Clear gallery</button></p></div>';
	echo '<p><label><strong>Related WooCommerce products</strong></label><br><select name="zellij_project_product_ids[]" multiple size="8" style="min-width:420px">';
	foreach ( wc_get_products( array( 'limit' => -1, 'status' => array( 'publish', 'draft' ), 'orderby' => 'name', 'order' => 'ASC' ) ) as $product ) {
		echo '<option value="' . esc_attr( $product->get_id() ) . '" ' . selected( in_array( $product->get_id(), $selected_products, true ), true, false ) . '>' . esc_html( $product->get_name() ) . '</option>';
	}
	echo '</select></p><p class="description">Use the normal Featured Image panel for the project cover image.</p>';
}

function zellij_save_project_native( $post_id ) {
	if ( ! isset( $_POST['zellij_project_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['zellij_project_nonce'] ) ), 'zellij_project_save' ) || ! current_user_can( 'edit_post', $post_id ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) ) {
		return;
	}
	update_post_meta( $post_id, '_zellij_location', isset( $_POST['zellij_project_location'] ) ? sanitize_text_field( wp_unslash( $_POST['zellij_project_location'] ) ) : '' );
	update_post_meta( $post_id, '_zellij_featured', isset( $_POST['zellij_project_featured'] ) ? '1' : '0' );
	$gallery_ids = isset( $_POST['zellij_project_gallery_ids'] ) ? array_filter( array_map( 'absint', explode( ',', sanitize_text_field( wp_unslash( $_POST['zellij_project_gallery_ids'] ) ) ) ) ) : array();
	update_post_meta( $post_id, '_zellij_gallery_ids', $gallery_ids );
	$product_ids = isset( $_POST['zellij_project_product_ids'] ) ? array_filter( array_map( 'absint', (array) $_POST['zellij_project_product_ids'] ) ) : array();
	update_post_meta( $post_id, '_zellij_product_ids', $product_ids );
}
add_action( 'save_post_zellij_project', 'zellij_save_project_native' );

function zellij_render_submission_meta_box_native( $post ) {
	$data = get_post_meta( $post->ID, '_zellij_submission_data', true );
	$data = is_array( $data ) ? $data : array();
	echo '<table class="widefat striped"><tbody>';
	foreach ( $data as $key => $value ) {
		echo '<tr><th style="width:180px">' . esc_html( ucwords( str_replace( '_', ' ', $key ) ) ) . '</th><td><pre style="white-space:pre-wrap;margin:0">' . esc_html( is_scalar( $value ) ? (string) $value : wp_json_encode( $value, JSON_PRETTY_PRINT ) ) . '</pre></td></tr>';
	}
	echo '</tbody></table>';
}

function zellij_native_admin_media_assets( $hook ) {
	if ( ! in_array( $hook, array( 'edit-tags.php', 'term.php', 'post.php', 'post-new.php' ), true ) ) {
		return;
	}
	wp_enqueue_media();
	wp_enqueue_style( 'zellij-theme-settings', get_template_directory_uri() . '/assets/admin-theme-settings.css', array(), '1.0.0' );
	wp_enqueue_script( 'zellij-theme-settings', get_template_directory_uri() . '/assets/admin-theme-settings.js', array( 'jquery' ), '1.0.0', true );
}
add_action( 'admin_enqueue_scripts', 'zellij_native_admin_media_assets' );
