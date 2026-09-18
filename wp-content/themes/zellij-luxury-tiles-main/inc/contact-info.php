<?php
/**
 * Central business contact information used across the storefront, emails,
 * enquiries, and structured data.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function zellij_theme_contact_information() {
	$settings = get_option( 'zellij_site_settings', array() );
	$contact  = is_array( $settings['contact'] ?? null ) ? $settings['contact'] : array();

	return wp_parse_args(
		$contact,
		array(
			'email'    => '',
			'phone'    => '',
			'city'     => '',
			'address'  => '',
			'whatsapp' => '',
			'hours'    => '',
			'map_note' => '',
		)
	);
}

function zellij_theme_contact_phone_href( $phone ) {
	return preg_replace( '/(?!^)\D+/', '', sanitize_text_field( $phone ) );
}

function zellij_theme_contact_phone_display( $phone ) {
	$digits = preg_replace( '/\D+/', '', (string) $phone );
	if ( 11 === strlen( $digits ) && '1' === $digits[0] ) {
		return sprintf( '+1 %s %s %s', substr( $digits, 1, 3 ), substr( $digits, 4, 3 ), substr( $digits, 7, 4 ) );
	}
	return sanitize_text_field( $phone );
}

function zellij_theme_contact_schema_properties() {
	$contact = zellij_theme_contact_information();
	$schema  = array();

	if ( is_email( $contact['email'] ) ) {
		$schema['email'] = sanitize_email( $contact['email'] );
	}
	if ( ! empty( $contact['phone'] ) ) {
		$schema['telephone'] = sanitize_text_field( $contact['phone'] );
	}
	if ( ! empty( $contact['address'] ) || ! empty( $contact['city'] ) ) {
		$schema['address'] = array_filter(
			array(
				'@type'           => 'PostalAddress',
				'streetAddress'   => sanitize_text_field( $contact['address'] ),
				'addressLocality' => sanitize_text_field( $contact['city'] ),
			)
		);
	}

	return $schema;
}

function zellij_theme_organization_schema( $brand = array(), $logo_url = '', $home_url = '' ) {
	$home_url = $home_url ?: home_url( '/' );
	$schema   = array_merge(
		array(
			'@type' => 'Organization',
			'@id'   => $home_url . '#organization',
			'name'  => wp_strip_all_tags( $brand['name'] ?? 'KASBAH' ),
			'url'   => $home_url,
		),
		zellij_theme_contact_schema_properties()
	);
	if ( $logo_url ) {
		$schema['logo'] = array( '@type' => 'ImageObject', 'url' => esc_url_raw( $logo_url ) );
	}
	return $schema;
}

function zellij_theme_sync_contact_system_options( $old_value, $new_value ) {
	$contact = is_array( $new_value['contact'] ?? null ) ? $new_value['contact'] : array();
	$email   = sanitize_email( $contact['email'] ?? '' );
	if ( ! is_email( $email ) ) {
		return;
	}

	// Public contact details must never silently change the privileged
	// WordPress administrator address or bypass its confirmation flow.
	update_option( 'woocommerce_email_from_address', $email );
	update_option( 'woocommerce_stock_email_recipient', $email );
	update_option( 'woocommerce_pos_store_email', $email );
}
add_action( 'update_option_zellij_site_settings', 'zellij_theme_sync_contact_system_options', 10, 2 );

function zellij_theme_mail_from_address( $email ) {
	$contact_email = sanitize_email( zellij_theme_contact_information()['email'] ?? '' );
	return is_email( $contact_email ) ? $contact_email : $email;
}
add_filter( 'wp_mail_from', 'zellij_theme_mail_from_address', 20 );
add_filter( 'woocommerce_email_from_address', 'zellij_theme_mail_from_address', 20 );

function zellij_theme_mail_from_name( $name ) {
	$settings = get_option( 'zellij_site_settings', array() );
	$brand    = is_array( $settings['brand'] ?? null ) ? $settings['brand'] : array();
	return sanitize_text_field( $brand['name'] ?? 'KASBAH' ) ?: $name;
}
add_filter( 'wp_mail_from_name', 'zellij_theme_mail_from_name', 20 );
add_filter( 'woocommerce_email_from_name', 'zellij_theme_mail_from_name', 20 );

function zellij_theme_woocommerce_email_footer_text( $text ) {
	$contact = zellij_theme_contact_information();
	$parts   = array_filter(
		array(
			'KASBAH',
			sanitize_email( $contact['email'] ?? '' ),
			sanitize_text_field( $contact['phone'] ?? '' ),
			sanitize_text_field( $contact['city'] ?? '' ),
			sanitize_text_field( $contact['address'] ?? '' ),
		)
	);
	return implode( ' · ', $parts );
}
add_filter( 'woocommerce_email_footer_text', 'zellij_theme_woocommerce_email_footer_text', 20 );

function zellij_theme_stock_email_recipient( $recipient ) {
	$email = sanitize_email( zellij_theme_contact_information()['email'] ?? '' );
	return is_email( $email ) ? $email : $recipient;
}
add_filter( 'woocommerce_email_recipient_low_stock', 'zellij_theme_stock_email_recipient', 20 );
add_filter( 'woocommerce_email_recipient_no_stock', 'zellij_theme_stock_email_recipient', 20 );
add_filter( 'woocommerce_email_recipient_backorder', 'zellij_theme_stock_email_recipient', 20 );
