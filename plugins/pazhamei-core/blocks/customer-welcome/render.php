<?php
/**
 * Front-end output of the pz/customer-welcome block: the greeting and the
 * hero buttons on /account. The buttons depend on the customer:
 * - a customer with an active or queued pack: "Go to my dashboard";
 * - a customer with no pack: "Start a 6-day plan" (to /account/meals/#plans) and,
 *   only when the trial is on and they can have it, "Start with a trial";
 * - everyone: "Explore the menu".
 * Read-only, so it needs no script.
 *
 * Variables WordPress provides: $attributes, $content, $block.
 *
 * @package Pazhamei
 */

use Pazhamei\Rest\PortalState;
use Pazhamei\Services\Engine;
use Pazhamei\Services\WelcomeView;
use Pazhamei\Settings;
use Pazhamei\Woo\BuyLink;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( wp_is_serving_rest_request() ) {
	echo '<p>' . esc_html__( 'The customer’s greeting and buttons show here.', 'pazhamei-core' ) . '</p>';
	return;
}
if ( ! PortalState::is_customer() ) {
	return;
}

$pz_user     = wp_get_current_user();
$pz_trial_ok = (bool) Settings::get( 'trial_enabled' ) && null === BuyLink::trial_refusal( $pz_user->ID );
$pz_view     = WelcomeView::build( Engine::live(), $pz_user->ID, $pz_trial_ok );
$pz_name     = '' !== $pz_user->first_name ? $pz_user->first_name : $pz_user->display_name;
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'pz-welcome' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes this. ?>>
	<p class="pz-welcome__hello"><?php echo esc_html( sprintf( /* translators: %s: first name. */ __( 'Vanakkam, %s!', 'pazhamei-core' ), $pz_name ) ); ?></p>
	<p class="pz-welcome__actions">
		<?php if ( $pz_view['hasPack'] ) : ?>
			<a class="pz-btn" href="<?php echo esc_url( home_url( '/account/dashboard/' ) ); ?>"><?php esc_html_e( 'Go to my dashboard', 'pazhamei-core' ); ?></a>
		<?php else : ?>
			<a class="pz-btn" href="<?php echo esc_url( home_url( '/account/meals/#plans' ) ); ?>"><?php esc_html_e( 'Start a 6-day plan', 'pazhamei-core' ); ?></a>
			<?php if ( $pz_view['offerTrial'] ) : ?>
				<a class="pz-btn pz-btn--outline" href="<?php echo esc_url( home_url( '/account/meals/#plans' ) ); ?>"><?php esc_html_e( 'Start with a trial', 'pazhamei-core' ); ?></a>
			<?php endif; ?>
		<?php endif; ?>
		<a class="pz-btn pz-btn--outline" href="<?php echo esc_url( home_url( '/account/meals/' ) ); ?>"><?php esc_html_e( 'Explore the menu', 'pazhamei-core' ); ?></a>
	</p>
</div>
