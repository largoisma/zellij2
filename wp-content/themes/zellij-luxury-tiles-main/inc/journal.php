<?php
/**
 * Native WordPress Posts support for the React-powered Kasbah Journal.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const AIT_MANOS_JOURNAL_VERSION = '1.0.1';

/** Create the editable landing page and its real post categories once. */
function ait_manos_journal_maybe_install() {
	if ( AIT_MANOS_JOURNAL_VERSION === get_option( 'ait_manos_journal_version' ) ) {
		return;
	}

	$page = get_page_by_path( 'journal', OBJECT, 'page' );
	if ( ! $page ) {
		$page_id = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => 'Journal',
				'post_name'    => 'journal',
				'post_content' => '',
			)
		);
		if ( $page_id && ! is_wp_error( $page_id ) ) {
			update_post_meta( $page_id, '_ait_manos_journal_title', 'Stories of Zellij, Craftsmanship & Design' );
			update_post_meta( $page_id, '_ait_manos_journal_intro', 'Explore the world of Kasbah through Moroccan Zellij, artisan craftsmanship, interiors, colors, architecture and stories from the workshop.' );
			update_post_meta( $page_id, '_ait_manos_journal_newsletter_title', 'Stories, Materials & Inspiration' );
			update_post_meta( $page_id, '_ait_manos_journal_newsletter_text', 'Receive new Journal stories, collection launches and Zellij inspiration from Kasbah.' );
			update_post_meta( $page_id, '_ait_manos_journal_newsletter_enabled', '1' );
		}
	}

	$category_ids = array();
	foreach ( array( 'Zellij Guide', 'Craftsmanship', 'Inspiration', 'Interiors', 'Projects', 'Installation', 'Collections', 'Colors' ) as $category_name ) {
		$existing = term_exists( $category_name, 'category' );
		if ( ! $existing ) {
			$existing = wp_insert_term( $category_name, 'category' );
		}
		if ( ! is_wp_error( $existing ) ) {
			$category_ids[] = (int) ( is_array( $existing ) ? $existing['term_id'] : $existing );
		}
	}

	$page = $page ?: get_page_by_path( 'journal', OBJECT, 'page' );
	if ( $page && ! get_post_meta( $page->ID, '_ait_manos_journal_category_ids', true ) ) {
		update_post_meta( $page->ID, '_ait_manos_journal_category_ids', $category_ids );
	}

	update_option( 'ait_manos_journal_version', AIT_MANOS_JOURNAL_VERSION, false );
}
add_action( 'init', 'ait_manos_journal_maybe_install', 35 );

/** Preserve native Page/Post context while the React app renders the route. */
function ait_manos_journal_rewrite_rules() {
	add_rewrite_rule( '^journal/?$', 'index.php?pagename=journal&zellij_app=1', 'top' );
	add_rewrite_rule( '^journal/([^/]+)/?$', 'index.php?post_type=post&name=$matches[1]&zellij_app=1', 'top' );
}
add_action( 'init', 'ait_manos_journal_rewrite_rules', 9 );

function ait_manos_journal_maybe_flush_rewrites() {
	if ( AIT_MANOS_JOURNAL_VERSION !== get_option( 'ait_manos_journal_rewrite_version' ) ) {
		ait_manos_journal_rewrite_rules();
		flush_rewrite_rules( false );
		update_option( 'ait_manos_journal_rewrite_version', AIT_MANOS_JOURNAL_VERSION, false );
	}
}
add_action( 'init', 'ait_manos_journal_maybe_flush_rewrites', 100 );

function ait_manos_journal_register_meta() {
	$auth = function () {
		return current_user_can( 'edit_posts' );
	};
	foreach ( array( '_ait_manos_journal_title', '_ait_manos_journal_intro', '_ait_manos_journal_newsletter_title', '_ait_manos_journal_newsletter_text' ) as $key ) {
		register_post_meta( 'page', $key, array( 'type' => 'string', 'single' => true, 'show_in_rest' => true, 'sanitize_callback' => 'sanitize_textarea_field', 'auth_callback' => $auth ) );
	}
	register_post_meta( 'page', '_ait_manos_journal_featured_post_id', array( 'type' => 'integer', 'single' => true, 'show_in_rest' => true, 'sanitize_callback' => 'absint', 'auth_callback' => $auth ) );
	register_post_meta( 'page', '_ait_manos_journal_newsletter_enabled', array( 'type' => 'boolean', 'single' => true, 'show_in_rest' => true, 'sanitize_callback' => 'rest_sanitize_boolean', 'auth_callback' => $auth ) );
	register_post_meta( 'page', '_ait_manos_journal_category_ids', array( 'type' => 'array', 'single' => true, 'show_in_rest' => array( 'schema' => array( 'type' => 'array', 'items' => array( 'type' => 'integer' ) ) ), 'sanitize_callback' => function ( $value ) { return array_values( array_filter( array_map( 'absint', (array) $value ) ) ); }, 'auth_callback' => $auth ) );
	foreach ( array( '_ait_manos_seo_title', '_ait_manos_meta_description' ) as $key ) {
		register_post_meta( 'post', $key, array( 'type' => 'string', 'single' => true, 'show_in_rest' => true, 'sanitize_callback' => 'sanitize_text_field', 'auth_callback' => $auth ) );
	}
}
add_action( 'init', 'ait_manos_journal_register_meta' );

function ait_manos_journal_add_meta_boxes( $post ) {
	if ( 'page' === $post->post_type && 'journal' === $post->post_name ) {
		add_meta_box( 'kasbah-journal-settings', __( 'Journal Landing Page', 'kasbah' ), 'ait_manos_journal_render_page_meta_box', 'page', 'normal', 'high' );
	}
	if ( 'post' === $post->post_type ) {
		add_meta_box( 'kasbah-journal-seo', __( 'Kasbah Journal SEO', 'kasbah' ), 'ait_manos_journal_render_seo_meta_box', 'post', 'normal', 'default' );
	}
}
add_action( 'add_meta_boxes', 'ait_manos_journal_add_meta_boxes' );

function ait_manos_journal_render_seo_meta_box( $post ) {
	wp_nonce_field( 'ait_manos_journal_seo', 'ait_manos_journal_seo_nonce' );
	?>
	<p><label for="kasbah-seo-title"><strong><?php esc_html_e( 'SEO title', 'kasbah' ); ?></strong></label></p>
	<input class="widefat" id="kasbah-seo-title" name="ait_manos_seo_title" maxlength="70" value="<?php echo esc_attr( get_post_meta( $post->ID, '_ait_manos_seo_title', true ) ); ?>" placeholder="<?php echo esc_attr( get_the_title( $post ) . ' | Kasbah Journal' ); ?>">
	<p><label for="kasbah-meta-description"><strong><?php esc_html_e( 'Meta description', 'kasbah' ); ?></strong></label></p>
	<textarea class="widefat" rows="3" maxlength="170" id="kasbah-meta-description" name="ait_manos_meta_description"><?php echo esc_textarea( get_post_meta( $post->ID, '_ait_manos_meta_description', true ) ); ?></textarea>
	<p class="description"><?php esc_html_e( 'Used by the theme only when Yoast SEO or Rank Math is not active. The featured image is used for Open Graph.', 'kasbah' ); ?></p>
	<?php
}

function ait_manos_journal_render_page_meta_box( $post ) {
	$posts = get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'posts_per_page' => 100, 'orderby' => 'date', 'order' => 'DESC' ) );
	$categories = get_categories( array( 'hide_empty' => false ) );
	$selected_categories = array_map( 'absint', (array) get_post_meta( $post->ID, '_ait_manos_journal_category_ids', true ) );
	wp_nonce_field( 'ait_manos_journal_page', 'ait_manos_journal_nonce' );
	?>
	<p><label for="kasbah-journal-title"><strong><?php esc_html_e( 'Journal headline', 'kasbah' ); ?></strong></label></p>
	<input class="widefat" id="kasbah-journal-title" name="ait_manos_journal_title" value="<?php echo esc_attr( get_post_meta( $post->ID, '_ait_manos_journal_title', true ) ); ?>">
	<p><label for="kasbah-journal-intro"><strong><?php esc_html_e( 'Introduction', 'kasbah' ); ?></strong></label></p>
	<textarea class="widefat" rows="3" id="kasbah-journal-intro" name="ait_manos_journal_intro"><?php echo esc_textarea( get_post_meta( $post->ID, '_ait_manos_journal_intro', true ) ); ?></textarea>
	<p><label for="kasbah-journal-featured"><strong><?php esc_html_e( 'Featured article', 'kasbah' ); ?></strong></label></p>
	<select class="widefat" id="kasbah-journal-featured" name="ait_manos_journal_featured_post_id">
		<option value="0"><?php esc_html_e( 'Use the newest published article', 'kasbah' ); ?></option>
		<?php foreach ( $posts as $article ) : ?>
			<option value="<?php echo esc_attr( $article->ID ); ?>" <?php selected( absint( get_post_meta( $post->ID, '_ait_manos_journal_featured_post_id', true ) ), $article->ID ); ?>><?php echo esc_html( $article->post_title ); ?></option>
		<?php endforeach; ?>
	</select>
	<p><strong><?php esc_html_e( 'Category filters shown', 'kasbah' ); ?></strong></p>
	<div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;">
		<?php foreach ( $categories as $category ) : ?>
			<label><input type="checkbox" name="ait_manos_journal_category_ids[]" value="<?php echo esc_attr( $category->term_id ); ?>" <?php checked( in_array( (int) $category->term_id, $selected_categories, true ) ); ?>> <?php echo esc_html( $category->name ); ?></label>
		<?php endforeach; ?>
	</div>
	<hr>
	<p><label><input type="checkbox" name="ait_manos_journal_newsletter_enabled" value="1" <?php checked( '1', get_post_meta( $post->ID, '_ait_manos_journal_newsletter_enabled', true ) ); ?>> <strong><?php esc_html_e( 'Show the existing newsletter signup', 'kasbah' ); ?></strong></label></p>
	<p><label for="kasbah-journal-newsletter-title"><strong><?php esc_html_e( 'Newsletter title', 'kasbah' ); ?></strong></label></p>
	<input class="widefat" id="kasbah-journal-newsletter-title" name="ait_manos_journal_newsletter_title" value="<?php echo esc_attr( get_post_meta( $post->ID, '_ait_manos_journal_newsletter_title', true ) ); ?>">
	<p><label for="kasbah-journal-newsletter-text"><strong><?php esc_html_e( 'Newsletter text', 'kasbah' ); ?></strong></label></p>
	<textarea class="widefat" rows="2" id="kasbah-journal-newsletter-text" name="ait_manos_journal_newsletter_text"><?php echo esc_textarea( get_post_meta( $post->ID, '_ait_manos_journal_newsletter_text', true ) ); ?></textarea>
	<p class="description"><?php esc_html_e( 'Articles remain managed in Posts. Their title, excerpt, content, featured image, author, date, categories and tags update the Journal automatically.', 'kasbah' ); ?></p>
	<?php
}

function ait_manos_journal_save_page( $post_id ) {
	if ( ! isset( $_POST['ait_manos_journal_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ait_manos_journal_nonce'] ) ), 'ait_manos_journal_page' ) || ! current_user_can( 'edit_post', $post_id ) || wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) ) {
		return;
	}
	$page = get_post( $post_id );
	if ( ! $page || 'journal' !== $page->post_name ) {
		return;
	}
	$text_fields = array(
		'_ait_manos_journal_title'            => 'ait_manos_journal_title',
		'_ait_manos_journal_intro'            => 'ait_manos_journal_intro',
		'_ait_manos_journal_newsletter_title' => 'ait_manos_journal_newsletter_title',
		'_ait_manos_journal_newsletter_text'  => 'ait_manos_journal_newsletter_text',
	);
	foreach ( $text_fields as $meta_key => $field ) {
		update_post_meta( $post_id, $meta_key, sanitize_textarea_field( wp_unslash( $_POST[ $field ] ?? '' ) ) );
	}
	update_post_meta( $post_id, '_ait_manos_journal_featured_post_id', absint( $_POST['ait_manos_journal_featured_post_id'] ?? 0 ) );
	update_post_meta( $post_id, '_ait_manos_journal_category_ids', array_values( array_filter( array_map( 'absint', (array) ( $_POST['ait_manos_journal_category_ids'] ?? array() ) ) ) ) );
	update_post_meta( $post_id, '_ait_manos_journal_newsletter_enabled', isset( $_POST['ait_manos_journal_newsletter_enabled'] ) ? '1' : '0' );
}
add_action( 'save_post_page', 'ait_manos_journal_save_page' );

function ait_manos_journal_save_post_seo( $post_id ) {
	if ( ! isset( $_POST['ait_manos_journal_seo_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ait_manos_journal_seo_nonce'] ) ), 'ait_manos_journal_seo' ) || ! current_user_can( 'edit_post', $post_id ) || wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) ) {
		return;
	}
	update_post_meta( $post_id, '_ait_manos_seo_title', sanitize_text_field( wp_unslash( $_POST['ait_manos_seo_title'] ?? '' ) ) );
	update_post_meta( $post_id, '_ait_manos_meta_description', sanitize_text_field( wp_unslash( $_POST['ait_manos_meta_description'] ?? '' ) ) );
}
add_action( 'save_post_post', 'ait_manos_journal_save_post_seo' );

function ait_manos_journal_post_payload( $post, $include_content = false ) {
	$categories = get_the_category( $post->ID );
	$tags = get_the_tags( $post->ID );
	$image_id = get_post_thumbnail_id( $post );
	$excerpt = has_excerpt( $post ) ? get_the_excerpt( $post ) : wp_trim_words( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ), 28 );
	$seo_title = get_post_meta( $post->ID, '_ait_manos_seo_title', true ) ?: get_the_title( $post ) . ' | Kasbah Journal';
	$meta_description = get_post_meta( $post->ID, '_ait_manos_meta_description', true ) ?: wp_trim_words( wp_strip_all_tags( $excerpt ), 28, '' );
	$payload = array(
		'id'               => (string) $post->ID,
		'slug'             => $post->post_name,
		'title'            => html_entity_decode( wp_strip_all_tags( get_the_title( $post ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ),
		'excerpt'          => html_entity_decode( wp_strip_all_tags( $excerpt ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ),
		'cover_url'        => $image_id ? ( wp_get_attachment_image_url( $image_id, 'full' ) ?: null ) : null,
		'cover_srcset'     => $image_id ? ( wp_get_attachment_image_srcset( $image_id, 'full' ) ?: null ) : null,
		'cover_alt'        => $image_id ? ( get_post_meta( $image_id, '_wp_attachment_image_alt', true ) ?: get_the_title( $post ) ) : get_the_title( $post ),
		'categories'       => array_map( function ( $term ) { return array( 'id' => (string) $term->term_id, 'slug' => $term->slug, 'name' => html_entity_decode( $term->name, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ); }, $categories ),
		'tags'             => $tags ? array_map( function ( $term ) { return array( 'id' => (string) $term->term_id, 'slug' => $term->slug, 'name' => html_entity_decode( $term->name, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ); }, $tags ) : array(),
		'author'           => get_the_author_meta( 'display_name', $post->post_author ),
		'published_at'     => get_post_time( DATE_W3C, true, $post ),
		'modified_at'      => get_post_modified_time( DATE_W3C, true, $post ),
		'url'              => home_url( '/journal/' . $post->post_name . '/' ),
		'seo_title'        => wp_strip_all_tags( $seo_title ),
		'meta_description' => wp_strip_all_tags( $meta_description ),
	);
	if ( $include_content ) {
		$payload['content'] = apply_filters( 'the_content', $post->post_content );
	}
	return $payload;
}

function ait_manos_journal_page_settings() {
	$page = get_page_by_path( 'journal', OBJECT, 'page' );
	return array(
		'title'              => $page ? ( get_post_meta( $page->ID, '_ait_manos_journal_title', true ) ?: 'Stories of Zellij, Craftsmanship & Design' ) : 'Stories of Zellij, Craftsmanship & Design',
		'intro'              => $page ? ( get_post_meta( $page->ID, '_ait_manos_journal_intro', true ) ?: 'Explore the world of Kasbah through Moroccan Zellij, artisan craftsmanship, interiors, colors, architecture and stories from the workshop.' ) : '',
		'featured_post_id'   => $page ? absint( get_post_meta( $page->ID, '_ait_manos_journal_featured_post_id', true ) ) : 0,
		'category_ids'       => $page ? array_map( 'absint', (array) get_post_meta( $page->ID, '_ait_manos_journal_category_ids', true ) ) : array(),
		'newsletter_enabled' => $page ? '1' === get_post_meta( $page->ID, '_ait_manos_journal_newsletter_enabled', true ) : true,
		'newsletter_title'   => $page ? ( get_post_meta( $page->ID, '_ait_manos_journal_newsletter_title', true ) ?: 'Stories, Materials & Inspiration' ) : 'Stories, Materials & Inspiration',
		'newsletter_text'    => $page ? ( get_post_meta( $page->ID, '_ait_manos_journal_newsletter_text', true ) ?: 'Receive new Journal stories, collection launches and Zellij inspiration from Kasbah.' ) : '',
	);
}

function ait_manos_rest_journal_index( WP_REST_Request $request ) {
	$settings = ait_manos_journal_page_settings();
	$page = max( 1, absint( $request->get_param( 'page' ) ) );
	$per_page = min( 12, max( 1, absint( $request->get_param( 'per_page' ) ?: 6 ) ) );
	$category_slug = sanitize_title( $request->get_param( 'category' ) );

	$featured = $settings['featured_post_id'] ? get_post( $settings['featured_post_id'] ) : null;
	if ( ! $featured || 'post' !== $featured->post_type || 'publish' !== $featured->post_status ) {
		$featured_rows = get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'posts_per_page' => 1, 'orderby' => 'date', 'order' => 'DESC' ) );
		$featured = $featured_rows[0] ?? null;
	}

	$args = array(
		'post_type'           => 'post',
		'post_status'         => 'publish',
		'posts_per_page'      => $per_page,
		'paged'               => $page,
		'orderby'             => 'date',
		'order'               => 'DESC',
		'ignore_sticky_posts' => true,
	);
	if ( $featured && ! $category_slug ) {
		$args['post__not_in'] = array( $featured->ID );
	}
	if ( $category_slug ) {
		$args['category_name'] = $category_slug;
	}
	$query = new WP_Query( $args );

	$category_args = array( 'hide_empty' => false );
	if ( $settings['category_ids'] ) {
		$category_args['include'] = $settings['category_ids'];
		$category_args['orderby'] = 'include';
	}
	$categories = get_categories( $category_args );

	return array(
		'settings'   => $settings,
		'featured'   => $featured ? ait_manos_journal_post_payload( $featured ) : null,
		'posts'      => array_map( function ( $post ) { return ait_manos_journal_post_payload( $post ); }, $query->posts ),
		'categories' => array_map( function ( $term ) { return array( 'id' => (string) $term->term_id, 'slug' => $term->slug, 'name' => html_entity_decode( $term->name, ENT_QUOTES | ENT_HTML5, 'UTF-8' ), 'count' => (int) $term->count ); }, $categories ),
		'pagination' => array( 'page' => $page, 'per_page' => $per_page, 'total' => (int) $query->found_posts, 'total_pages' => (int) $query->max_num_pages ),
	);
}

function ait_manos_rest_journal_post( WP_REST_Request $request ) {
	$post = get_page_by_path( sanitize_title( $request->get_param( 'slug' ) ), OBJECT, 'post' );
	if ( ! $post || 'publish' !== $post->post_status ) {
		return new WP_Error( 'ait_manos_journal_not_found', 'Article not found.', array( 'status' => 404 ) );
	}
	$category_ids = wp_get_post_categories( $post->ID );
	$tag_ids = wp_get_post_tags( $post->ID, array( 'fields' => 'ids' ) );
	$args = array( 'post_type' => 'post', 'post_status' => 'publish', 'posts_per_page' => 3, 'post__not_in' => array( $post->ID ), 'ignore_sticky_posts' => true );
	if ( $category_ids || $tag_ids ) {
		$args['tax_query'] = array( 'relation' => 'OR' );
		if ( $category_ids ) {
			$args['tax_query'][] = array( 'taxonomy' => 'category', 'field' => 'term_id', 'terms' => $category_ids );
		}
		if ( $tag_ids ) {
			$args['tax_query'][] = array( 'taxonomy' => 'post_tag', 'field' => 'term_id', 'terms' => $tag_ids );
		}
	}
	$related = get_posts( $args );
	if ( count( $related ) < 3 ) {
		$exclude = array_merge( array( $post->ID ), wp_list_pluck( $related, 'ID' ) );
		$fallback = get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'posts_per_page' => 3 - count( $related ), 'post__not_in' => $exclude, 'ignore_sticky_posts' => true ) );
		$related = array_merge( $related, $fallback );
	}
	return array( 'post' => ait_manos_journal_post_payload( $post, true ), 'related' => array_map( function ( $item ) { return ait_manos_journal_post_payload( $item ); }, $related ) );
}

function ait_manos_journal_register_rest_routes() {
	register_rest_route( 'zellij/v1', '/journal', array( 'methods' => 'GET', 'callback' => 'ait_manos_rest_journal_index', 'permission_callback' => '__return_true', 'args' => array( 'category' => array( 'sanitize_callback' => 'sanitize_title' ), 'page' => array( 'sanitize_callback' => 'absint' ), 'per_page' => array( 'sanitize_callback' => 'absint' ) ) ) );
	register_rest_route( 'zellij/v1', '/journal/(?P<slug>[a-zA-Z0-9-]+)', array( 'methods' => 'GET', 'callback' => 'ait_manos_rest_journal_post', 'permission_callback' => '__return_true' ) );
}
add_action( 'rest_api_init', 'ait_manos_journal_register_rest_routes' );

function ait_manos_journal_request_parts() {
	if ( is_admin() ) {
		return array();
	}
	$path = trim( (string) wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ) ), PHP_URL_PATH ), '/' );
	$home_path = trim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
	if ( $home_path && ( $path === $home_path || 0 === strpos( $path, $home_path . '/' ) ) ) {
		$path = ltrim( substr( $path, strlen( $home_path ) ), '/' );
	}
	$parts = array_values( array_filter( explode( '/', $path ) ) );
	return isset( $parts[0] ) && 'journal' === $parts[0] ? $parts : array();
}

function ait_manos_journal_has_seo_plugin() {
	return defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || class_exists( 'WPSEO_Frontend' );
}

/** Core would canonicalize the mapped post to its default permalink, not /journal/{slug}. */
function ait_manos_journal_remove_core_canonical() {
	if ( ait_manos_journal_request_parts() ) {
		remove_action( 'wp_head', 'rel_canonical' );
	}
}
add_action( 'wp', 'ait_manos_journal_remove_core_canonical' );

function ait_manos_journal_document_title( $title ) {
	$parts = ait_manos_journal_request_parts();
	if ( ! $parts ) {
		return $title;
	}
	if ( isset( $parts[1] ) ) {
		$post = get_page_by_path( sanitize_title( $parts[1] ), OBJECT, 'post' );
		if ( $post && 'publish' === $post->post_status ) {
			return get_post_meta( $post->ID, '_ait_manos_seo_title', true ) ?: get_the_title( $post ) . ' | Kasbah Journal';
		}
	}
	return 'Kasbah Journal | Moroccan Zellij, Design & Craftsmanship';
}
add_filter( 'pre_get_document_title', 'ait_manos_journal_document_title', 25 );

function ait_manos_journal_seo_head() {
	$parts = ait_manos_journal_request_parts();
	if ( ! $parts || ait_manos_journal_has_seo_plugin() ) {
		return;
	}
	$home = home_url( '/' );
	$journal = home_url( '/journal/' );
	$post = isset( $parts[1] ) ? get_page_by_path( sanitize_title( $parts[1] ), OBJECT, 'post' ) : null;
	if ( $post && 'publish' === $post->post_status ) {
		$title = get_post_meta( $post->ID, '_ait_manos_seo_title', true ) ?: get_the_title( $post ) . ' | Kasbah Journal';
		$description = get_post_meta( $post->ID, '_ait_manos_meta_description', true ) ?: wp_trim_words( wp_strip_all_tags( get_the_excerpt( $post ) ), 28, '' );
		$url = home_url( '/journal/' . $post->post_name . '/' );
		$image = get_the_post_thumbnail_url( $post, 'full' );
		$type = 'article';
		$graph_item = array( '@type' => 'Article', '@id' => $url . '#article', 'headline' => get_the_title( $post ), 'description' => $description, 'datePublished' => get_post_time( DATE_W3C, true, $post ), 'dateModified' => get_post_modified_time( DATE_W3C, true, $post ), 'mainEntityOfPage' => array( '@id' => $url . '#webpage' ), 'author' => array( '@type' => 'Person', 'name' => get_the_author_meta( 'display_name', $post->post_author ) ), 'publisher' => array( '@type' => 'Organization', 'name' => 'Kasbah', 'url' => $home ) );
		if ( $image ) {
			$graph_item['image'] = array( $image );
		}
		$breadcrumb_items = array( array( '@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => $home ), array( '@type' => 'ListItem', 'position' => 2, 'name' => 'Journal', 'item' => $journal ), array( '@type' => 'ListItem', 'position' => 3, 'name' => get_the_title( $post ), 'item' => $url ) );
	} else {
		$title = 'Kasbah Journal | Moroccan Zellij, Design & Craftsmanship';
		$description = 'Discover Kasbah stories about Moroccan Zellij, handmade craftsmanship, interiors, architecture, installation, colors and design inspiration.';
		$url = $journal;
		$image = '';
		$type = 'website';
		$graph_item = array( '@type' => 'CollectionPage', '@id' => $url . '#webpage', 'url' => $url, 'name' => $title, 'description' => $description );
		$breadcrumb_items = array( array( '@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => $home ), array( '@type' => 'ListItem', 'position' => 2, 'name' => 'Journal', 'item' => $url ) );
	}
	echo '<meta name="description" content="' . esc_attr( $description ) . '">' . "\n";
	echo '<link rel="canonical" href="' . esc_url( $url ) . '">' . "\n";
	echo '<meta property="og:title" content="' . esc_attr( $title ) . '">' . "\n";
	echo '<meta property="og:description" content="' . esc_attr( $description ) . '">' . "\n";
	echo '<meta property="og:type" content="' . esc_attr( $type ) . '">' . "\n";
	echo '<meta property="og:url" content="' . esc_url( $url ) . '">' . "\n";
	if ( $image ) {
		echo '<meta property="og:image" content="' . esc_url( $image ) . '">' . "\n";
	}
	$breadcrumb = array( '@type' => 'BreadcrumbList', '@id' => $url . '#breadcrumb', 'itemListElement' => $breadcrumb_items );
	echo '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org', '@graph' => array( $graph_item, $breadcrumb ) ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>' . "\n";
}
add_action( 'wp_head', 'ait_manos_journal_seo_head', 3 );
