<?php
/**
 * Mandatory customer email verification for WooCommerce registrations.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const AIT_MANOS_VERIFICATION_CODE_TTL    = 600;
const AIT_MANOS_VERIFICATION_RESEND_WAIT = 60;
const AIT_MANOS_VERIFICATION_MAX_TRIES   = 5;
const AIT_MANOS_PENDING_COOKIE            = 'ait_manos_pending_verification';

function ait_manos_verification_page_url() {
	$page_id = (int) get_option( 'ait_manos_verification_page_id', 0 );
	return $page_id ? get_permalink( $page_id ) : home_url( '/verify-email/' );
}

function ait_manos_ensure_verification_page() {
	$page = get_page_by_path( 'verify-email', OBJECT, 'page' );
	if ( ! $page ) {
		$page_id = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => 'Verify your email',
				'post_name'    => 'verify-email',
				'post_content' => '[ait_manos_email_verification]',
			),
			true
		);
		if ( ! is_wp_error( $page_id ) ) {
			update_option( 'ait_manos_verification_page_id', (int) $page_id, false );
		}
		return;
	}

	if ( 'publish' !== $page->post_status || false === strpos( $page->post_content, '[ait_manos_email_verification]' ) ) {
		wp_update_post(
			array(
				'ID'           => $page->ID,
				'post_status'  => 'publish',
				'post_content' => '[ait_manos_email_verification]',
			)
		);
	}
	update_option( 'ait_manos_verification_page_id', (int) $page->ID, false );
}
add_action( 'init', 'ait_manos_ensure_verification_page', 35 );

function ait_manos_customer_is_verified( $user_id ) {
	if ( ! $user_id ) {
		return false;
	}
	// Accounts which existed before this feature remain active.
	if ( 'yes' !== get_user_meta( $user_id, '_ait_manos_verification_required', true ) ) {
		return true;
	}
	return 'yes' === get_user_meta( $user_id, '_ait_manos_email_verified', true );
}

function ait_manos_set_pending_cookie( $user_id ) {
	try {
		$token = bin2hex( random_bytes( 32 ) );
	} catch ( Exception $exception ) {
		$token = wp_generate_password( 64, false, false );
	}
	update_user_meta( $user_id, '_ait_manos_pending_token_hash', hash( 'sha256', $token ) );

	$options = array(
		'expires'  => time() + DAY_IN_SECONDS,
		'path'     => COOKIEPATH ?: '/',
		'samesite' => 'Lax',
		'secure'   => is_ssl(),
		'httponly' => true,
	);
	if ( defined( 'COOKIE_DOMAIN' ) && COOKIE_DOMAIN ) {
		$options['domain'] = COOKIE_DOMAIN;
	}
	if ( ! headers_sent() ) {
		setcookie( AIT_MANOS_PENDING_COOKIE, $token, $options );
	}
	$_COOKIE[ AIT_MANOS_PENDING_COOKIE ] = $token;
	return $token;
}

function ait_manos_clear_pending_cookie() {
	$options = array(
		'expires'  => time() - HOUR_IN_SECONDS,
		'path'     => COOKIEPATH ?: '/',
		'samesite' => 'Lax',
		'secure'   => is_ssl(),
		'httponly' => true,
	);
	if ( defined( 'COOKIE_DOMAIN' ) && COOKIE_DOMAIN ) {
		$options['domain'] = COOKIE_DOMAIN;
	}
	if ( ! headers_sent() ) {
		setcookie( AIT_MANOS_PENDING_COOKIE, '', $options );
	}
	unset( $_COOKIE[ AIT_MANOS_PENDING_COOKIE ] );
}

function ait_manos_pending_user() {
	$token = sanitize_text_field( wp_unslash( $_COOKIE[ AIT_MANOS_PENDING_COOKIE ] ?? '' ) );
	if ( ! $token ) {
		return null;
	}
	$users = get_users(
		array(
			'number'     => 1,
			'count_total' => false,
			'meta_key'   => '_ait_manos_pending_token_hash',
			'meta_value' => hash( 'sha256', $token ),
		)
	);
	$user = $users ? reset( $users ) : null;
	return $user instanceof WP_User && ! ait_manos_customer_is_verified( $user->ID ) ? $user : null;
}

function ait_manos_code_hash( $user_id, $code ) {
	return hash_hmac( 'sha256', (string) $code, wp_salt( 'auth' ) . '|' . (int) $user_id );
}

function ait_manos_send_verification_email( $user_id, $force = false ) {
	$user = get_user_by( 'id', $user_id );
	if ( ! $user || ait_manos_customer_is_verified( $user_id ) ) {
		return new WP_Error( 'invalid_pending_account', 'This account is not awaiting verification.' );
	}

	$last_sent = (int) get_user_meta( $user_id, '_ait_manos_verification_sent_at', true );
	if ( ! $force && $last_sent && time() - $last_sent < AIT_MANOS_VERIFICATION_RESEND_WAIT ) {
		return new WP_Error( 'verification_rate_limited', 'Please wait before requesting another code.' );
	}

	try {
		$code = (string) random_int( 100000, 999999 );
	} catch ( Exception $exception ) {
		$code = (string) wp_rand( 100000, 999999 );
	}

	update_user_meta( $user_id, '_ait_manos_verification_hash', ait_manos_code_hash( $user_id, $code ) );
	update_user_meta( $user_id, '_ait_manos_verification_expires', time() + AIT_MANOS_VERIFICATION_CODE_TTL );
	update_user_meta( $user_id, '_ait_manos_verification_attempts', 0 );
	update_user_meta( $user_id, '_ait_manos_verification_sent_at', time() );

	$contact = function_exists( 'zellij_theme_contact_information' ) ? zellij_theme_contact_information() : array();
	$email   = sanitize_email( $contact['email'] ?? '' );
	$phone   = sanitize_text_field( $contact['phone'] ?? '' );
	$support = '';
	if ( $email || $phone ) {
		$support = '<p>Need help? '
			. ( $email ? '<a href="mailto:' . esc_attr( $email ) . '">' . esc_html( $email ) . '</a>' : '' )
			. ( $email && $phone ? ' · ' : '' )
			. ( $phone ? '<a href="tel:' . esc_attr( preg_replace( '/(?!^)\D+/', '', $phone ) ) . '">' . esc_html( $phone ) . '</a>' : '' )
			. '</p>';
	}

	$subject = 'Verify your Kasbah account';
	$body    = '<p>Hello,</p>'
		. '<p>Your Kasbah verification code is:</p>'
		. '<p style="font-size:28px;font-weight:700;letter-spacing:8px;margin:24px 0;">' . esc_html( $code ) . '</p>'
		. '<p>This code will expire shortly. If you did not request this account, you can ignore this email.</p>'
		. $support
		. '<p>Kasbah</p>';

	$mailer  = function_exists( 'WC' ) && WC()->mailer() ? WC()->mailer() : null;
	$message = $mailer ? $mailer->wrap_message( $subject, $body ) : $body;
	$sent    = $mailer
		? $mailer->send( $user->user_email, $subject, $message, array( 'Content-Type: text/html; charset=UTF-8' ) )
		: wp_mail( $user->user_email, $subject, $message, array( 'Content-Type: text/html; charset=UTF-8' ) );

	update_user_meta( $user_id, '_ait_manos_verification_mail_sent', $sent ? 'yes' : 'no' );
	return $sent ? true : new WP_Error( 'verification_mail_failed', 'The verification email could not be sent. Please contact us or try again.' );
}

function ait_manos_mark_new_customer_pending( $customer_id ) {
	update_user_meta( $customer_id, '_ait_manos_verification_required', 'yes' );
	update_user_meta( $customer_id, '_ait_manos_email_verified', 'no' );
	if ( 'checkout' === sanitize_key( wp_unslash( $_REQUEST['return_to'] ?? '' ) ) ) {
		update_user_meta( $customer_id, '_ait_manos_verification_return', 'checkout' );
	}
	ait_manos_set_pending_cookie( $customer_id );
	$result = ait_manos_send_verification_email( $customer_id, true );
	if ( is_wp_error( $result ) && function_exists( 'wc_add_notice' ) ) {
		wc_add_notice( $result->get_error_message(), 'error' );
	}
}
add_action( 'woocommerce_created_customer', 'ait_manos_mark_new_customer_pending', 1 );

function ait_manos_registration_redirect( $redirect ) {
	$user = ait_manos_pending_user();
	if ( ! $user ) {
		return $redirect;
	}
	// WooCommerce only runs its registration redirect after setting an auth
	// cookie. Clear it immediately so the pending account never becomes active.
	wp_clear_auth_cookie();
	wp_set_current_user( 0 );
	if ( function_exists( 'wc_clear_notices' ) ) {
		wc_clear_notices();
		if ( 'yes' === get_user_meta( $user->ID, '_ait_manos_verification_mail_sent', true ) ) {
			wc_add_notice( 'We sent a 6-digit verification code to your email address.', 'success' );
		} else {
			wc_add_notice( 'The verification email could not be sent. Please configure email delivery or try again.', 'error' );
		}
	}
	return ait_manos_verification_page_url();
}
add_filter( 'woocommerce_registration_redirect', 'ait_manos_registration_redirect', 20 );

function ait_manos_gate_pending_customer_session() {
	if ( ! is_user_logged_in() || ait_manos_customer_is_verified( get_current_user_id() ) ) {
		return;
	}
	$page_id = (int) get_option( 'ait_manos_verification_page_id', 0 );
	if ( $page_id && is_page( $page_id ) ) {
		return;
	}
	ait_manos_set_pending_cookie( get_current_user_id() );
	wp_clear_auth_cookie();
	wp_set_current_user( 0 );
	wp_safe_redirect( ait_manos_verification_page_url() );
	exit;
}
add_action( 'template_redirect', 'ait_manos_gate_pending_customer_session', 7 );

function ait_manos_handle_duplicate_registration( $errors, $username, $email ) {
	$existing_id = email_exists( $email );
	if ( ! $existing_id ) {
		return $errors;
	}
	$errors->remove( 'registration-error-email-exists' );
	$errors->remove( 'registration-error-username-exists' );
	if ( ait_manos_customer_is_verified( $existing_id ) ) {
		$errors->add( 'ait_manos_verified_email_exists', 'An account already exists with this email. Please log in.' );
		return $errors;
	}

	ait_manos_set_pending_cookie( $existing_id );
	$expires = (int) get_user_meta( $existing_id, '_ait_manos_verification_expires', true );
	if ( $expires < time() ) {
		ait_manos_send_verification_email( $existing_id );
	}
	$errors->add(
		'ait_manos_pending_email_exists',
		'This account is pending email verification. <a href="' . esc_url( ait_manos_verification_page_url() ) . '">Continue verification</a>.'
	);
	return $errors;
}
add_filter( 'woocommerce_registration_errors', 'ait_manos_handle_duplicate_registration', 20, 3 );

function ait_manos_block_pending_login( $user ) {
	if ( ! $user instanceof WP_User || ait_manos_customer_is_verified( $user->ID ) ) {
		return $user;
	}
	ait_manos_set_pending_cookie( $user->ID );
	$expires = (int) get_user_meta( $user->ID, '_ait_manos_verification_expires', true );
	if ( $expires < time() ) {
		ait_manos_send_verification_email( $user->ID );
	}
	return new WP_Error(
		'ait_manos_email_not_verified',
		'Please verify your email before logging in. <a href="' . esc_url( ait_manos_verification_page_url() ) . '">Verify email</a>.'
	);
}
add_filter( 'authenticate', 'ait_manos_block_pending_login', 99 );

function ait_manos_customer_new_account_email_enabled( $enabled, $email ) {
	$customer = is_object( $email ) && method_exists( $email, 'get_object' ) ? $email->get_object() : null;
	return $customer instanceof WC_Customer && ! ait_manos_customer_is_verified( $customer->get_id() ) ? false : $enabled;
}
add_filter( 'woocommerce_email_enabled_customer_new_account', 'ait_manos_customer_new_account_email_enabled', 20, 2 );

function ait_manos_checkout_gate() {
	if ( ! function_exists( 'is_checkout' ) || ! is_checkout() || is_wc_endpoint_url( 'order-received' ) || is_wc_endpoint_url( 'order-pay' ) ) {
		return;
	}
	if ( is_user_logged_in() && ait_manos_customer_is_verified( get_current_user_id() ) ) {
		return;
	}

	if ( function_exists( 'WC' ) && WC()->session ) {
		WC()->session->set( 'ait_manos_verification_return', 'checkout' );
	}
	if ( is_user_logged_in() ) {
		ait_manos_set_pending_cookie( get_current_user_id() );
		wp_clear_auth_cookie();
		wp_set_current_user( 0 );
		wp_safe_redirect( ait_manos_verification_page_url() );
		exit;
	}

	$account_url = add_query_arg( 'return_to', 'checkout', wc_get_page_permalink( 'myaccount' ) );
	wp_safe_redirect( $account_url );
	exit;
}
add_action( 'template_redirect', 'ait_manos_checkout_gate', 9 );

function ait_manos_account_checkout_intro() {
	if ( 'checkout' !== sanitize_key( wp_unslash( $_GET['return_to'] ?? '' ) ) ) {
		return;
	}
	echo '<div class="woocommerce-info kasbah-checkout-account-intro"><strong>Already have an account?</strong> Log in below.<br><strong>New customer?</strong> Create an account to continue to checkout.</div>';
}
add_action( 'woocommerce_before_customer_login_form', 'ait_manos_account_checkout_intro', 5 );

function ait_manos_disable_guest_checkout( $value ) {
	return 'no';
}
function ait_manos_enable_account_registration( $value ) {
	return 'yes';
}
add_filter( 'option_woocommerce_enable_guest_checkout', 'ait_manos_disable_guest_checkout' );
add_filter( 'option_woocommerce_enable_myaccount_registration', 'ait_manos_enable_account_registration' );

function ait_manos_checkout_verification_error( $data, $errors ) {
	if ( ! is_user_logged_in() ) {
		$errors->add( 'ait_manos_login_required', 'Please log in with a verified account before placing your order.' );
	} elseif ( ! ait_manos_customer_is_verified( get_current_user_id() ) ) {
		$errors->add( 'ait_manos_verification_required', 'Please verify your email before placing your order.' );
	}
}
add_action( 'woocommerce_after_checkout_validation', 'ait_manos_checkout_verification_error', 20, 2 );

function ait_manos_blocks_checkout_verification_error( $order, $errors ) {
	$customer_id = $order instanceof WC_Order ? $order->get_customer_id() : 0;
	if ( ! $customer_id ) {
		$errors->add( 'ait_manos_login_required', 'Please log in with a verified account before placing your order.' );
	} elseif ( ! ait_manos_customer_is_verified( $customer_id ) ) {
		$errors->add( 'ait_manos_verification_required', 'Please verify your email before placing your order.' );
	}
}
add_action( 'woocommerce_checkout_validate_order_before_payment', 'ait_manos_blocks_checkout_verification_error', 20, 2 );

function ait_manos_verification_redirect_with_notice( $message, $type = 'error' ) {
	if ( function_exists( 'wc_add_notice' ) ) {
		wc_add_notice( $message, $type );
	}
	wp_safe_redirect( ait_manos_verification_page_url() );
	exit;
}

function ait_manos_validate_verification_code( $user_id, $code ) {
	$code     = preg_replace( '/\D+/', '', (string) $code );
	$expires  = (int) get_user_meta( $user_id, '_ait_manos_verification_expires', true );
	$attempts = (int) get_user_meta( $user_id, '_ait_manos_verification_attempts', true );
	$stored   = (string) get_user_meta( $user_id, '_ait_manos_verification_hash', true );

	if ( $attempts >= AIT_MANOS_VERIFICATION_MAX_TRIES ) {
		return new WP_Error( 'ait_manos_too_many_attempts', 'Too many incorrect attempts. Please request a new code.' );
	}
	if ( ! $stored || $expires < time() ) {
		delete_user_meta( $user_id, '_ait_manos_verification_hash' );
		return new WP_Error( 'ait_manos_code_expired', 'This verification code has expired. Please request a new one.' );
	}
	if ( 6 !== strlen( $code ) || ! hash_equals( $stored, ait_manos_code_hash( $user_id, $code ) ) ) {
		$attempts++;
		update_user_meta( $user_id, '_ait_manos_verification_attempts', $attempts );
		if ( $attempts >= AIT_MANOS_VERIFICATION_MAX_TRIES ) {
			delete_user_meta( $user_id, '_ait_manos_verification_hash' );
			delete_user_meta( $user_id, '_ait_manos_verification_expires' );
			return new WP_Error( 'ait_manos_too_many_attempts', 'Too many incorrect attempts. Please request a new code.' );
		}
		return new WP_Error( 'ait_manos_code_incorrect', 'The verification code is incorrect. Please try again.' );
	}
	return true;
}

function ait_manos_activate_verified_customer( $user_id ) {
	update_user_meta( $user_id, '_ait_manos_email_verified', 'yes' );
	foreach ( array( '_ait_manos_verification_hash', '_ait_manos_verification_expires', '_ait_manos_verification_attempts', '_ait_manos_verification_sent_at', '_ait_manos_pending_token_hash' ) as $meta_key ) {
		delete_user_meta( $user_id, $meta_key );
	}
}

function ait_manos_handle_verification_actions() {
	$page_id = (int) get_option( 'ait_manos_verification_page_id', 0 );
	if ( ! $page_id || ! is_page( $page_id ) || 'POST' !== strtoupper( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ?? '' ) ) ) ) {
		return;
	}
	$user = ait_manos_pending_user();
	if ( ! $user ) {
		ait_manos_verification_redirect_with_notice( 'Your verification session has expired. Please register or log in again.' );
	}
	$action = sanitize_key( wp_unslash( $_POST['ait_manos_action'] ?? '' ) );
	if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ait_manos_nonce'] ?? '' ) ), 'ait_manos_' . $action ) ) {
		ait_manos_verification_redirect_with_notice( 'Your request could not be verified. Please try again.' );
	}

	if ( 'resend' === $action ) {
		$result = ait_manos_send_verification_email( $user->ID );
		if ( is_wp_error( $result ) ) {
			ait_manos_verification_redirect_with_notice( $result->get_error_message() );
		}
		ait_manos_verification_redirect_with_notice( 'A new verification code has been sent.', 'success' );
	}

	if ( 'change_email' === $action ) {
		$email = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
		if ( ! is_email( $email ) ) {
			ait_manos_verification_redirect_with_notice( 'Please enter a valid email address.' );
		}
		$existing_id = email_exists( $email );
		if ( $existing_id && (int) $existing_id !== (int) $user->ID ) {
			ait_manos_verification_redirect_with_notice( 'An account already exists with this email. Please log in.' );
		}
		$result = wp_update_user( array( 'ID' => $user->ID, 'user_email' => $email ) );
		if ( is_wp_error( $result ) ) {
			ait_manos_verification_redirect_with_notice( 'The email address could not be changed. Please try again.' );
		}
		update_user_meta( $user->ID, 'billing_email', $email );
		$result = ait_manos_send_verification_email( $user->ID, true );
		if ( is_wp_error( $result ) ) {
			ait_manos_verification_redirect_with_notice( $result->get_error_message() );
		}
		ait_manos_verification_redirect_with_notice( 'Your email address was changed and a new code was sent.', 'success' );
	}

	if ( 'verify' !== $action ) {
		ait_manos_verification_redirect_with_notice( 'Invalid verification request.' );
	}
	$validation = ait_manos_validate_verification_code( $user->ID, wp_unslash( $_POST['verification_code'] ?? '' ) );
	if ( is_wp_error( $validation ) ) {
		ait_manos_verification_redirect_with_notice( $validation->get_error_message() );
	}
	ait_manos_activate_verified_customer( $user->ID );
	$return_to_checkout = 'checkout' === get_user_meta( $user->ID, '_ait_manos_verification_return', true )
		|| ( function_exists( 'WC' ) && WC()->session && 'checkout' === WC()->session->get( 'ait_manos_verification_return' ) );
	delete_user_meta( $user->ID, '_ait_manos_verification_return' );
	if ( function_exists( 'WC' ) && WC()->session ) {
		WC()->session->__unset( 'ait_manos_verification_return' );
	}

	ait_manos_clear_pending_cookie();
	wp_set_current_user( $user->ID );
	wp_set_auth_cookie( $user->ID, true, is_ssl() );
	do_action( 'wp_login', $user->user_login, $user );

	if ( function_exists( 'WC' ) && WC()->mailer() ) {
		$emails = WC()->mailer()->get_emails();
		if ( isset( $emails['WC_Email_Customer_New_Account'] ) ) {
			$emails['WC_Email_Customer_New_Account']->trigger( $user->ID, null, true );
		}
	}

	wp_safe_redirect( $return_to_checkout ? wc_get_checkout_url() : wc_get_page_permalink( 'myaccount' ) );
	exit;
}
add_action( 'template_redirect', 'ait_manos_handle_verification_actions', 8 );

function ait_manos_email_verification_shortcode() {
	$user = ait_manos_pending_user();
	if ( ! $user ) {
		return '<div class="woocommerce-info">Your verification session has expired. <a href="' . esc_url( wc_get_page_permalink( 'myaccount' ) ) . '">Register or log in again</a>.</div>';
	}
	$last_sent = (int) get_user_meta( $user->ID, '_ait_manos_verification_sent_at', true );
	$remaining = max( 0, AIT_MANOS_VERIFICATION_RESEND_WAIT - ( time() - $last_sent ) );

	ob_start();
	if ( function_exists( 'woocommerce_output_all_notices' ) ) {
		woocommerce_output_all_notices();
	}
	$mail_sent = 'yes' === get_user_meta( $user->ID, '_ait_manos_verification_mail_sent', true );
	?>
	<section class="kasbah-email-verification" aria-labelledby="kasbah-verification-title">
		<h2 id="kasbah-verification-title">Verify your email</h2>
		<?php if ( $mail_sent ) : ?>
			<p>We sent a 6-digit verification code to <strong><?php echo esc_html( $user->user_email ); ?></strong>. Enter the code below to activate your Kasbah account.</p>
		<?php else : ?>
			<div class="woocommerce-error" role="alert">The verification email could not be sent. Please configure WordPress email delivery, then request a new code.</div>
		<?php endif; ?>
		<form method="post" class="woocommerce-form kasbah-verification-form">
			<label for="kasbah-verification-code">Verification code</label>
			<input id="kasbah-verification-code" name="verification_code" type="text" inputmode="numeric" pattern="[0-9]{6}" minlength="6" maxlength="6" autocomplete="one-time-code" required autofocus>
			<input type="hidden" name="ait_manos_action" value="verify">
			<?php wp_nonce_field( 'ait_manos_verify', 'ait_manos_nonce' ); ?>
			<button type="submit" class="woocommerce-button button">Verify email</button>
		</form>

		<form method="post" class="kasbah-resend-form">
			<input type="hidden" name="ait_manos_action" value="resend">
			<?php wp_nonce_field( 'ait_manos_resend', 'ait_manos_nonce' ); ?>
			<button type="submit" class="woocommerce-button button alt" <?php disabled( $remaining > 0 ); ?>>Resend code</button>
			<?php if ( $remaining > 0 ) : ?><small>Available in <?php echo esc_html( $remaining ); ?> seconds.</small><?php endif; ?>
		</form>

		<details class="kasbah-change-email">
			<summary>Wrong email? Change email address</summary>
			<form method="post" class="woocommerce-form">
				<label for="kasbah-new-email">New email address</label>
				<input id="kasbah-new-email" name="email" type="email" autocomplete="email" required>
				<input type="hidden" name="ait_manos_action" value="change_email">
				<?php wp_nonce_field( 'ait_manos_change_email', 'ait_manos_nonce' ); ?>
				<button type="submit" class="woocommerce-button button">Change email and send code</button>
			</form>
		</details>
	</section>
	<?php
	return ob_get_clean();
}
add_shortcode( 'ait_manos_email_verification', 'ait_manos_email_verification_shortcode' );

function ait_manos_verification_user_column( $columns ) {
	$columns['ait_manos_email_verification'] = 'Email verification';
	return $columns;
}
add_filter( 'manage_users_columns', 'ait_manos_verification_user_column' );

function ait_manos_verification_user_column_value( $value, $column, $user_id ) {
	if ( 'ait_manos_email_verification' !== $column ) {
		return $value;
	}
	return ait_manos_customer_is_verified( $user_id ) ? 'Verified' : 'Pending verification';
}
add_filter( 'manage_users_custom_column', 'ait_manos_verification_user_column_value', 10, 3 );

function ait_manos_verification_profile_status( $user ) {
	?>
	<h2>Email verification</h2>
	<table class="form-table"><tr><th>Status</th><td><strong><?php echo esc_html( ait_manos_customer_is_verified( $user->ID ) ? 'Verified' : 'Pending verification' ); ?></strong></td></tr></table>
	<?php
}
add_action( 'show_user_profile', 'ait_manos_verification_profile_status' );
add_action( 'edit_user_profile', 'ait_manos_verification_profile_status' );
