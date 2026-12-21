<?php
/**
 * Front end of the pz/dashboard-home block: the customer's Dashboard.
 *
 * Everything shown comes from Services\HomeView (packs, pause, cut-off, the
 * published dated menus) and the Settings (delivery window, Kitchen story).
 * The buttons (Skip, Undo skip, Pause, Resume) call the existing REST routes
 * through the "pz/dashboard" store (assets/js/dashboard.js); after each one
 * the page reloads, so every card shows what the server now says.
 *
 * The Dashboard is the only page that shows dated menus. The pieces are in
 * the parts/ folder: hero, plan, upcoming, story, dialogs.
 *
 * Variables WordPress provides: $attributes, $content, $block.
 *
 * @package Pazhamei
 */

use Pazhamei\Rest\PortalState;
use Pazhamei\Services\Engine;
use Pazhamei\Services\HomeView;
use Pazhamei\Settings;
use Pazhamei\Storefront\Icons;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( wp_is_serving_rest_request() ) {
	echo '<p>' . esc_html__( 'The customer’s Dashboard shows here.', 'pazhamei-core' ) . '</p>';
	return;
}
if ( ! PortalState::is_customer() ) {
	return;
}

$pz_uid  = get_current_user_id();
$pz_home = HomeView::live( Engine::live(), $pz_uid, Settings::site( 'delivery_window' ) );
$pz_dash = PortalState::dashboard();
wp_interactivity_state( 'pz/dashboard', $pz_dash + array( 'reload' => true ) );

$pz_user   = wp_get_current_user();
$pz_first  = trim( (string) get_user_meta( $pz_uid, 'first_name', true ) );
$pz_first  = '' !== $pz_first ? $pz_first : trim( (string) strtok( (string) $pz_user->display_name, ' ' ) );
$pz_area   = HomeView::area( $pz_uid );
$pz_hero   = $pz_home['hero'];
$pz_plan   = $pz_home['plan'];
$pz_assets = get_theme_file_uri( 'assets/images/dashboard/' );

/**
 * Print a part file with the variables above in scope.
 *
 * @param string $name File name in parts/ without .php.
 */
$pz_part = static function ( string $name ) use ( $pz_home, $pz_hero, $pz_plan, $pz_dash, $pz_assets, $pz_first ): void {
	include __DIR__ . '/parts/' . $name . '.php';
};
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'pz-dash' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes this. ?>
	data-wp-interactive="pz/dashboard"
	data-wp-init="callbacks.start"
>
	<header class="pz-dash__intro">
		<h1><?php echo esc_html( sprintf( /* translators: %s: first name */ __( 'Vanakkam, %s!', 'pazhamei-core' ), $pz_first ) ); ?></h1>
		<p class="pz-dash__context">
			<span><?php echo Icons::svg( 'calendar', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php echo esc_html( $pz_home['todayText'] ); ?></span>
			<?php if ( '' !== $pz_area ) : ?>
				<span><?php echo Icons::svg( 'location', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php echo esc_html( $pz_area ); ?></span>
			<?php endif; ?>
		</p>
	</header>

	<p class="pz-dash__confirming" role="status" data-wp-bind--hidden="!state.confirming" <?php echo $pz_dash['confirming'] ? '' : 'hidden'; ?>>
		<?php esc_html_e( 'Confirming your payment… Your new plan will appear here in a moment.', 'pazhamei-core' ); ?>
	</p>
	<p class="pz-dash__error" role="alert" data-wp-bind--hidden="!state.message" data-wp-text="state.message" hidden></p>
	<p class="pz-dash__error" role="alert" data-wp-bind--hidden="!state.calendarMessage" data-wp-text="state.calendarMessage" hidden></p>

	<div class="pz-dash__front<?php echo $pz_plan ? '' : ' pz-dash__front--solo'; ?>">
		<?php $pz_part( 'hero' ); ?>
		<?php $pz_part( 'plan' ); ?>
	</div>

	<?php $pz_part( 'banner' ); ?>
	<?php $pz_part( 'upcoming' ); ?>
	<?php $pz_part( 'story' ); ?>
	<?php $pz_part( 'dialogs' ); ?>
</div>
