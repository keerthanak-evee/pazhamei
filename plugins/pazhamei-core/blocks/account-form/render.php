<?php
/**
 * Front-end output of the pz/account-form block.
 *
 * The sign-in page (/sign-in, WooCommerce's My Account page) has three tabs
 * and an account view (Domain\AuthView), each with one of these forms:
 *   sign-in        Login tab: "Email or phone number" + password, Forgot
 *                  password (Reset tab), and the Resend-link form
 *   register       Register tab: full name, email, phone, delivery pincode,
 *                  password, confirm, "I accept the terms and privacy policy"
 *   lost-password  Reset tab: email and "Send reset link"; then the generic
 *                  "link sent" reply, and WooCommerce's choose-a-new-password
 *                  form when the emailed link is opened
 *   account        WooCommerce's account pages for signed-in customers (order details)
 * Woo\AccountForms::view() picks the view; a form whose view isn't showing
 * prints nothing.
 *
 * The forms post to WooCommerce's own handlers (same field names and nonces),
 * so WooCommerce signs in, registers, emails and resets passwords.
 *
 * Variables WordPress provides: $attributes, $content, $block.
 *
 * @package Pazhamei
 */

use Pazhamei\Services\Honeypot;
use Pazhamei\Woo\AccountForms;
use Pazhamei\Woo\SignUp;
use Pazhamei\Storefront\Icons;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pz_mode    = in_array( $attributes['mode'] ?? '', AccountForms::VIEWS, true ) ? $attributes['mode'] : 'sign-in';
$pz_preview = wp_is_serving_rest_request(); // Editor preview: always draw the form.

if ( ! $pz_preview && AccountForms::view() !== $pz_mode ) {
	return;
}
if ( ! function_exists( 'WC' ) ) {
	return;
}

// phpcs:disable WordPress.Security.NonceVerification -- Only refills what the customer typed after a failed submit, or picks what to show.
$pz_old = static function ( string $key ): string {
	return isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : '';
};
$pz_reset_sent = 'lost-password' === $pz_mode && ! empty( $_GET['reset-link-sent'] );
$pz_reset_form = 'lost-password' === $pz_mode && ! empty( $_GET['show-reset-form'] ); // Opened from the reset email.
// phpcs:enable

$pz_action = AccountForms::page_url();

/**
 * One labelled input.
 *
 * @param string $id          Input id.
 * @param string $name        Input name.
 * @param string $label       Label text.
 * @param string $type        Input type.
 * @param string $value       Value.
 * @param string $placeholder Placeholder.
 * @param string $extra       Extra attributes (fixed strings only).
 */
$pz_field = static function ( string $id, string $name, string $label, string $type, string $value, string $placeholder, string $extra = '' ): void {
	?>
	<p class="pz-auth-form__field">
		<label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label>
		<input type="<?php echo esc_attr( $type ); ?>" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>" placeholder="<?php echo esc_attr( $placeholder ); ?>" required <?php echo $extra; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed strings written below. ?> />
	</p>
	<?php
};
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'pz-auth-form pz-auth-form--' . $pz_mode ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes this. ?>>
	<?php
	if ( ! $pz_preview && 'account' !== $pz_mode ) {
		// Coming back from "choose a new password" (WooCommerce adds ?password-reset=true).
		if ( 'sign-in' === $pz_mode && isset( $_GET['password-reset'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only.
			wc_add_notice( __( 'Your password has been changed. Please sign in with your new password.', 'pazhamei-core' ) );
		}
		woocommerce_output_all_notices(); // Wrong password, unverified, form errors: inside the card.
	}

	// Sign-up and email-confirmation results (?pz_verified=…), set by Woo\SignUp.
	$pz_result = ( ! $pz_preview && 'sign-in' === $pz_mode && isset( $_GET[ SignUp::RESULT_ARG ] ) && is_string( $_GET[ SignUp::RESULT_ARG ] ) ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only.
		? SignUp::result_message( sanitize_key( wp_unslash( $_GET[ SignUp::RESULT_ARG ] ) ) ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		: null;
	if ( $pz_reset_sent && ! $pz_preview ) {
		// The same words whether or not the email has an account (Woo\AccountForms::reset_unknown_email).
		$pz_result = array( __( 'If that email belongs to an account, we’ve sent it a link to choose a new password. Check your inbox (and spam folder); the link works for 24 hours.', 'pazhamei-core' ), true );
	}
	if ( $pz_result ) :
		?>
		<p class="pz-auth-form__result <?php echo $pz_result[1] ? 'is-success' : 'is-error'; ?>" role="status"><?php echo esc_html( $pz_result[0] ); ?></p>
		<?php
	endif;

	if ( 'sign-in' === $pz_mode ) :
		?>
		<form class="woocommerce-form woocommerce-form-login login" method="post" action="<?php echo esc_url( $pz_action ); ?>">
			<?php do_action( 'woocommerce_login_form_start' ); ?>
			<?php $pz_field( 'username', 'username', __( 'Email or phone number', 'pazhamei-core' ), 'text', $pz_old( 'username' ), 'e.g. arun.k@email.com', 'autocomplete="username" autocapitalize="off" spellcheck="false"' ); ?>
			<p class="pz-auth-form__field">
				<span class="pz-auth-form__label-row">
					<label for="password"><?php esc_html_e( 'Password', 'pazhamei-core' ); ?></label>
					<a class="pz-auth-form__forgot" href="<?php echo esc_url( AccountForms::tab_url( 'reset' ) ); ?>"><?php esc_html_e( 'Forgot password?', 'pazhamei-core' ); ?></a>
				</span>
				<input type="password" id="password" name="password" autocomplete="current-password" required />
			</p>
			<?php do_action( 'woocommerce_login_form' ); ?>
			<?php wp_nonce_field( 'woocommerce-login', 'woocommerce-login-nonce' ); ?>
			<button type="submit" class="pz-auth-form__submit wp-element-button" name="login" value="<?php esc_attr_e( 'Sign in', 'pazhamei-core' ); ?>"><?php esc_html_e( 'Sign in', 'pazhamei-core' ); ?> <?php echo Icons::svg( 'arrow-right', 14 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?></button>
			<?php do_action( 'woocommerce_login_form_end' ); ?>
		</form>
		<?php
		// "Resend": open when asked for (?view=resend) or after a bad link.
		$pz_resend_open  = isset( $_GET['view'] ) && 'resend' === $_GET['view']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only.
		$pz_resend_email = isset( $_GET['email'] ) && is_string( $_GET['email'] ) ? sanitize_email( wp_unslash( $_GET['email'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only.
		?>
		<details class="pz-auth-form__resend" id="resend"<?php echo $pz_resend_open ? ' open' : ''; ?>>
			<summary><?php esc_html_e( 'Didn’t get the confirmation email?', 'pazhamei-core' ); ?> <span class="pz-auth-form__resend-link"><?php esc_html_e( 'Resend', 'pazhamei-core' ); ?></span></summary>
			<form method="post" action="<?php echo esc_url( $pz_action ); ?>">
				<?php $pz_field( 'pz_resend_email', 'pz_resend_email', __( 'Email address', 'pazhamei-core' ), 'email', $pz_resend_email, 'e.g. arun.k@email.com', 'autocomplete="email"' ); ?>
				<?php wp_nonce_field( SignUp::RESEND_NONCE, SignUp::RESEND_NONCE ); ?>
				<button type="submit" class="pz-auth-form__submit pz-auth-form__submit--secondary wp-element-button"><?php esc_html_e( 'Send a new link', 'pazhamei-core' ); ?></button>
			</form>
		</details>
		<?php
	elseif ( 'register' === $pz_mode ) :
		?>
		<form class="woocommerce-form woocommerce-form-register register" method="post" action="<?php echo esc_url( AccountForms::tab_url( 'register' ) ); ?>">
			<?php do_action( 'woocommerce_register_form_start' ); ?>
			<?php $pz_field( 'pz_full_name', 'pz_full_name', __( 'Full name', 'pazhamei-core' ), 'text', $pz_old( 'pz_full_name' ), 'e.g. Arun Kumar', 'autocomplete="name" maxlength="100"' ); ?>
			<?php $pz_field( 'reg_email', 'email', __( 'Email address', 'pazhamei-core' ), 'email', $pz_old( 'email' ), 'e.g. arun.k@email.com', 'autocomplete="email"' ); ?>
			<?php $pz_field( 'pz_mobile', 'pz_mobile', __( 'Phone number', 'pazhamei-core' ), 'tel', $pz_old( 'pz_mobile' ), 'e.g. 91234 56789', 'autocomplete="tel-national" inputmode="tel" maxlength="16"' ); ?>
			<?php $pz_field( 'pz_pincode', 'pz_pincode', __( 'Delivery pincode', 'pazhamei-core' ), 'text', $pz_old( 'pz_pincode' ), 'e.g. 600032', 'autocomplete="postal-code" inputmode="numeric" pattern="[1-9][0-9]{5}" maxlength="6"' ); ?>
			<?php $pz_field( 'reg_password', 'password', __( 'Password', 'pazhamei-core' ), 'password', '', '', 'autocomplete="new-password" minlength="8"' ); ?>
			<?php $pz_field( 'pz_password2', 'pz_password2', __( 'Confirm password', 'pazhamei-core' ), 'password', '', '', 'autocomplete="new-password" minlength="8"' ); ?>
			<p class="pz-auth-form__check">
				<input type="checkbox" id="pz_terms" name="pz_terms" value="1" required<?php checked( '' !== $pz_old( 'pz_terms' ) ); ?> />
				<label for="pz_terms">
					<?php
					printf(
						/* translators: 1: link to the terms, 2: link to the privacy policy. */
						esc_html__( 'I accept the %1$s and %2$s', 'pazhamei-core' ),
						'<a href="' . esc_url( home_url( '/terms/' ) ) . '">' . esc_html__( 'terms', 'pazhamei-core' ) . '</a>',
						'<a href="' . esc_url( home_url( '/privacy-policy/' ) ) . '">' . esc_html__( 'privacy policy', 'pazhamei-core' ) . '</a>'
					);
					?>
				</label>
			</p>
			<?php // Honeypot: hidden from people and screen readers. Bots fill it in. ?>
			<p class="pz-auth-form__hp" aria-hidden="true">
				<label for="pz-register-hp"><?php esc_html_e( 'Company website', 'pazhamei-core' ); ?></label>
				<input id="pz-register-hp" type="text" name="<?php echo esc_attr( Honeypot::FIELD ); ?>" value="" tabindex="-1" autocomplete="off" />
			</p>
			<?php do_action( 'woocommerce_register_form' ); ?>
			<?php wp_nonce_field( 'woocommerce-register', 'woocommerce-register-nonce' ); ?>
			<button type="submit" class="pz-auth-form__submit wp-element-button" name="register" value="<?php esc_attr_e( 'Register', 'pazhamei-core' ); ?>"><?php esc_html_e( 'Create account', 'pazhamei-core' ); ?> <?php echo Icons::svg( 'arrow-right', 14 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?></button>
			<?php do_action( 'woocommerce_register_form_end' ); ?>
		</form>
		<?php
	elseif ( 'lost-password' === $pz_mode ) :
		if ( $pz_reset_form && ! $pz_preview ) :
			WC_Shortcode_My_Account::lost_password(); // WooCommerce's "choose a new password" form (checks the emailed key).
		elseif ( ! $pz_reset_sent ) :
			?>
			<form class="woocommerce-ResetPassword lost_reset_password" method="post" action="<?php echo esc_url( AccountForms::tab_url( 'reset' ) ); ?>">
				<p class="pz-auth-form__hint"><?php esc_html_e( 'Enter the email address of your account and we’ll send you a link to choose a new password.', 'pazhamei-core' ); ?></p>
				<?php $pz_field( 'user_login', 'user_login', __( 'Email address', 'pazhamei-core' ), 'email', $pz_old( 'user_login' ), 'e.g. arun.k@email.com', 'autocomplete="email"' ); ?>
				<?php do_action( 'woocommerce_lostpassword_form' ); ?>
				<input type="hidden" name="wc_reset_password" value="true" />
				<?php wp_nonce_field( 'lost_password', 'woocommerce-lost-password-nonce' ); ?>
				<button type="submit" class="pz-auth-form__submit wp-element-button" value="<?php esc_attr_e( 'Send reset link', 'pazhamei-core' ); ?>"><?php esc_html_e( 'Send reset link', 'pazhamei-core' ); ?> <?php echo Icons::svg( 'arrow-right', 14 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?></button>
			</form>
			<?php
		endif;
	elseif ( ! $pz_preview ) :
		echo do_shortcode( '[woocommerce_my_account]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WooCommerce escapes its own output.
	else :
		?>
		<p><?php esc_html_e( 'Signed-in customers see their WooCommerce order details here.', 'pazhamei-core' ); ?></p>
		<?php
	endif;
	?>
</div>
