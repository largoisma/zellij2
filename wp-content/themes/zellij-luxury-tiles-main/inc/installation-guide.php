<?php
/**
 * Editor support for the native Installation Guide page.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function zellij_installation_guide_register_meta() {
	register_post_meta(
		'page',
		'_ait_manos_installation_pdf_id',
		array(
			'type'              => 'integer',
			'single'            => true,
			'show_in_rest'      => true,
			'sanitize_callback' => 'absint',
			'auth_callback'     => function () {
				return current_user_can( 'edit_pages' );
			},
		)
	);
}
add_action( 'init', 'zellij_installation_guide_register_meta' );

function zellij_installation_guide_add_meta_box( $post ) {
	if ( 'installation' !== $post->post_name ) {
		return;
	}
	add_meta_box(
		'kasbah-installation-pdf',
		__( 'Installation Guide PDF', 'kasbah' ),
		'zellij_installation_guide_render_meta_box',
		'page',
		'side',
		'default'
	);
}
add_action( 'add_meta_boxes_page', 'zellij_installation_guide_add_meta_box' );

function zellij_installation_guide_render_meta_box( $post ) {
	$pdf_id   = absint( get_post_meta( $post->ID, '_ait_manos_installation_pdf_id', true ) );
	$pdf_url  = $pdf_id ? wp_get_attachment_url( $pdf_id ) : '';
	$pdf_name = $pdf_id ? get_the_title( $pdf_id ) : '';
	wp_nonce_field( 'ait_manos_installation_pdf', 'ait_manos_installation_pdf_nonce' );
	?>
	<p><?php esc_html_e( 'Choose the PDF used by the download button on this page.', 'kasbah' ); ?></p>
	<input type="hidden" id="kasbah-installation-pdf-id" name="ait_manos_installation_pdf_id" value="<?php echo esc_attr( $pdf_id ); ?>">
	<p id="kasbah-installation-pdf-name"><?php echo esc_html( $pdf_name ?: __( 'No PDF selected', 'kasbah' ) ); ?></p>
	<p>
		<button type="button" class="button" id="kasbah-installation-pdf-select"><?php esc_html_e( 'Choose PDF', 'kasbah' ); ?></button>
		<button type="button" class="button-link-delete" id="kasbah-installation-pdf-remove"<?php echo $pdf_id ? '' : ' hidden'; ?>><?php esc_html_e( 'Remove', 'kasbah' ); ?></button>
	</p>
	<?php if ( $pdf_url ) : ?>
		<p><a href="<?php echo esc_url( $pdf_url ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Open current PDF', 'kasbah' ); ?></a></p>
	<?php endif; ?>
	<?php
}

function zellij_installation_guide_admin_assets( $hook ) {
	if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
		return;
	}
	$post_id = absint( $_GET['post'] ?? 0 );
	$post    = $post_id ? get_post( $post_id ) : null;
	if ( ! $post || 'page' !== $post->post_type || 'installation' !== $post->post_name ) {
		return;
	}
	wp_enqueue_media();
	wp_add_inline_script(
		'media-editor',
		"document.addEventListener('DOMContentLoaded',function(){var select=document.getElementById('kasbah-installation-pdf-select');var remove=document.getElementById('kasbah-installation-pdf-remove');var input=document.getElementById('kasbah-installation-pdf-id');var name=document.getElementById('kasbah-installation-pdf-name');if(!select)return;select.addEventListener('click',function(){var frame=wp.media({title:'Choose installation guide PDF',button:{text:'Use this PDF'},library:{type:'application/pdf'},multiple:false});frame.on('select',function(){var file=frame.state().get('selection').first().toJSON();input.value=file.id;name.textContent=file.title;remove.hidden=false;});frame.open();});remove.addEventListener('click',function(){input.value='';name.textContent='No PDF selected';remove.hidden=true;});});"
	);
}
add_action( 'admin_enqueue_scripts', 'zellij_installation_guide_admin_assets' );

function zellij_installation_guide_save_pdf( $post_id ) {
	if ( ! isset( $_POST['ait_manos_installation_pdf_nonce'] )
		|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ait_manos_installation_pdf_nonce'] ) ), 'ait_manos_installation_pdf' )
		|| ! current_user_can( 'edit_post', $post_id )
		|| wp_is_post_autosave( $post_id )
		|| wp_is_post_revision( $post_id ) ) {
		return;
	}
	$pdf_id = absint( $_POST['ait_manos_installation_pdf_id'] ?? 0 );
	if ( $pdf_id && 'application/pdf' !== get_post_mime_type( $pdf_id ) ) {
		return;
	}
	update_post_meta( $post_id, '_ait_manos_installation_pdf_id', $pdf_id );
}
add_action( 'save_post_page', 'zellij_installation_guide_save_pdf' );

function zellij_installation_guide_download_shortcode( $atts ) {
	$atts = shortcode_atts(
		array( 'label' => __( 'Download the PDF Guide', 'kasbah' ) ),
		$atts,
		'ait_manos_installation_download'
	);
	$page   = get_page_by_path( 'installation', OBJECT, 'page' );
	$pdf_id = $page ? absint( get_post_meta( $page->ID, '_ait_manos_installation_pdf_id', true ) ) : 0;
	$url    = $pdf_id ? wp_get_attachment_url( $pdf_id ) : '';
	if ( ! $url ) {
		return '';
	}
	return sprintf(
		'<a class="installation-download-button" href="%1$s" download>%2$s</a>',
		esc_url( $url ),
		esc_html( $atts['label'] )
	);
}
add_shortcode( 'ait_manos_installation_download', 'zellij_installation_guide_download_shortcode' );
