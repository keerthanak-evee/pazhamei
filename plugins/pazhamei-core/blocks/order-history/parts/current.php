<?php
/**
 * Subscriptions page, top part: My plan, Every delivery and Next pack.
 *
 * My plan is the Dashboard's card (blocks/dashboard-home/parts/plan.php), so
 * Pause and Resume behave exactly the same. Every delivery adds up the
 * meals; Next pack links to the plans, because buying is one flow
 * (Meals → plans → order). With no plan it points to the plans instead.
 *
 * Variables from render.php: $pz_plan, $pz_dash, $pz_home.
 *
 * @package Pazhamei
 */

use Pazhamei\Domain\LunchMix;
use Pazhamei\Storefront\Icons;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="pz-dash pz-dash--embed">
	<?php if ( $pz_plan ) : ?>
		<div class="pz-dash__front">
			<?php include dirname( __DIR__, 2 ) . '/dashboard-home/parts/plan.php'; ?>

			<section class="pz-card pz-dash__every" aria-labelledby="pz-every-delivery">
				<h2 id="pz-every-delivery"><?php echo Icons::svg( 'truck', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Every delivery', 'pazhamei-core' ); ?></h2>
				<dl class="pz-dash__facts">
					<?php foreach ( $pz_plan['perType'] as $pz_type => $pz_left ) : ?>
						<div>
							<dt><?php echo Icons::diet_mark( (string) $pz_type, 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php echo esc_html( LunchMix::SHORT[ $pz_type ] ?? $pz_type ); ?></dt>
							<dd><?php echo esc_html( sprintf( /* translators: %d: meals */ _n( '%d meal left', '%d meals left', $pz_left, 'pazhamei-core' ), $pz_left ) ); ?></dd>
						</div>
					<?php endforeach; ?>
					<div><dt><?php esc_html_e( 'Delivered', 'pazhamei-core' ); ?></dt><dd><?php echo esc_html( sprintf( /* translators: 1: meals delivered, 2: meals in the plan */ __( '%1$d of %2$d meals', 'pazhamei-core' ), $pz_plan['delivered'], $pz_plan['totalMeals'] ) ); ?></dd></div>
					<div><dt><?php esc_html_e( 'Next delivery', 'pazhamei-core' ); ?></dt><dd><?php echo esc_html( '' !== $pz_plan['nextDelivery'] ? $pz_plan['nextDelivery'] : '—' ); ?></dd></div>
					<div><dt><?php esc_html_e( 'Final delivery', 'pazhamei-core' ); ?></dt><dd><?php echo esc_html( '' !== $pz_plan['lastDelivery'] ? $pz_plan['lastDelivery'] : '—' ); ?></dd></div>
				</dl>
				<a class="pz-dash__link" href="<?php echo esc_url( home_url( '/account/calendar/' ) ); ?>"><?php echo Icons::svg( 'calendar-days', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Delivery calendar', 'pazhamei-core' ); ?></a>
			</section>
		</div>
	<?php endif; ?>

	<section class="pz-card pz-dash__next" aria-labelledby="pz-next-pack">
		<div>
			<h2 id="pz-next-pack"><?php esc_html_e( 'Next pack', 'pazhamei-core' ); ?></h2>
			<?php if ( $pz_plan && '' !== $pz_plan['nextStart'] && '' === $pz_plan['nextPlan'] ) : ?>
				<p><?php echo esc_html( sprintf( /* translators: %s: date */ __( 'Keep this meal mix or try a different one. It starts %s, after this plan ends.', 'pazhamei-core' ), $pz_plan['nextStart'] ) ); ?></p>
			<?php elseif ( $pz_plan && '' !== $pz_plan['nextPlan'] ) : ?>
				<p><?php echo esc_html( $pz_plan['nextPlan'] . '. ' . __( 'You can add another one after it.', 'pazhamei-core' ) ); ?></p>
			<?php else : ?>
				<p><?php esc_html_e( 'Choose a plan to start your lunches.', 'pazhamei-core' ); ?></p>
			<?php endif; ?>
		</div>
		<a class="pz-dash__btn pz-dash__btn--green" href="<?php echo esc_url( home_url( '/account/meals/#plans' ) ); ?>"><?php echo esc_html( $pz_plan ? __( 'Plan next pack', 'pazhamei-core' ) : __( 'Choose a plan', 'pazhamei-core' ) ); ?></a>
	</section>
</div>
