<?php
/**
 * Dashboard part: the cut-off line under the two top cards.
 *
 * Before the cut-off: "Changes close at 8 pm today · 6 hours left" (the
 * hours tick down). After it: "Changes for Tuesday are closed. Next changes
 * close Wednesday at 8 pm." "Manage dates" opens the Lunch calendar. While
 * the plan is paused it says so and offers Resume.
 *
 * Variables from render.php: $pz_home.
 *
 * @package Pazhamei
 */

use Pazhamei\Storefront\Icons;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pz_banner = $pz_home['banner'];
if ( ! $pz_banner ) {
	return;
}
?>
<div class="pz-dash__banner">
	<p>
		<?php echo Icons::svg( 'clock', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?>
		<?php if ( $pz_banner['paused'] ) : ?>
			<span><?php esc_html_e( 'Your lunches are paused.', 'pazhamei-core' ); ?></span>
		<?php else : ?>
			<span><strong><?php echo esc_html( $pz_banner['text'] ); ?></strong><?php if ( ! $pz_banner['closed'] ) : ?> · <span data-wp-text="state.hoursLeft"><?php echo esc_html( $pz_banner['hoursLeft'] ); ?></span><?php endif; ?></span>
		<?php endif; ?>
	</p>
	<a href="<?php echo esc_url( home_url( '/account/calendar/' ) ); ?>"><?php esc_html_e( 'Manage dates', 'pazhamei-core' ); ?><?php echo Icons::svg( 'angle-right', 14 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?></a>
</div>
