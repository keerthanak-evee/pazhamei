<?php
/**
 * Front end of the pz/manage-dashboard block: the admin Dashboard (/manage).
 *
 * Alerts first, then lunches for today and the next service day (counts count
 * every lunch, so 2 × Veg is 2), delivery progress, the overnight jobs, and
 * what is new: sign-ups, paid orders today, enquiries, packs ending in the
 * next 3 days and queued renewals. Read only; the numbers come from
 * Services\ManageDashboard, which reuses the kitchen's own counts.
 *
 * Variables WordPress provides: $attributes, $content, $block.
 *
 * @package Pazhamei
 */

use Pazhamei\Domain\Plans;
use Pazhamei\Manage\ManageUi;
use Pazhamei\Services\Engine;
use Pazhamei\Services\ManageDashboard;
use Pazhamei\Storefront\Icons;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( wp_is_serving_rest_request() ) {
	echo '<p>' . esc_html__( 'The admin Dashboard shows here.', 'pazhamei-core' ) . '</p>';
	return;
}
if ( ! ManageUi::allowed() ) {
	return;
}

ManageUi::boot();
$pz_d     = ManageDashboard::build( Engine::live() );
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'pz-m pz-m-dashboard pz-portal-block' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes this. ?>
	data-wp-interactive="pz/manage" data-wp-init="callbacks.start">
	<?php echo ManageUi::messages(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup. ?>

	<?php if ( $pz_d['alerts'] ) : ?>
		<ul class="pz-m-alerts" aria-label="<?php esc_attr_e( 'Alerts', 'pazhamei-core' ); ?>">
			<?php foreach ( $pz_d['alerts'] as $pz_alert ) : ?>
				<li class="is-<?php echo esc_attr( $pz_alert['level'] ); ?>">
					<?php if ( ManageUi::is_built( $pz_alert['path'] ) ) : ?>
						<a href="<?php echo esc_url( home_url( $pz_alert['path'] ) ); ?>"><?php echo esc_html( $pz_alert['text'] ); ?></a>
					<?php else : ?>
						<?php echo esc_html( $pz_alert['text'] ); ?>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php else : ?>
		<ul class="pz-m-alerts"><li class="is-ok"><?php esc_html_e( 'All clear: nothing needs your attention right now.', 'pazhamei-core' ); ?></li></ul>
	<?php endif; ?>

	<div class="pz-m-grid">
		<?php foreach ( $pz_d['days'] as $pz_day ) : ?>
			<section class="pz-m-card" aria-label="<?php echo esc_attr( $pz_day['title'] ); ?>">
				<h2><?php echo esc_html( $pz_day['title'] ); ?> <?php echo ManageUi::chip( $pz_day['confirmed'] ? 'Confirmed' : 'Provisional', $pz_day['confirmed'] ? 'ok' : 'warn' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside. ?></h2>
				<span class="pz-m-big"><?php echo esc_html( (string) $pz_day['total'] ); ?></span>
				<span class="pz-m-sub"><?php echo esc_html( $pz_day['date'] . ' · lunches' ); ?></span>
				<ul class="pz-m-stats">
					<?php foreach ( Plans::MEAL_TYPES as $pz_code => $pz_label ) : ?>
						<li><?php echo Icons::diet_mark( $pz_code, 14 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><strong><?php echo esc_html( (string) ( $pz_day['types'][ $pz_code ] ?? 0 ) ); ?></strong> <?php echo esc_html( $pz_label ); ?></li>
					<?php endforeach; ?>
				</ul>
				<?php if ( $pz_day['skipped'] || $pz_day['paused'] ) : ?>
					<span class="pz-m-sub"><?php echo esc_html( sprintf( '%d skipped · %d paused', $pz_day['skipped'], $pz_day['paused'] ) ); ?></span>
				<?php endif; ?>
			</section>
		<?php endforeach; ?>

		<section class="pz-m-card" aria-label="<?php esc_attr_e( 'Deliveries today', 'pazhamei-core' ); ?>">
			<h2><?php esc_html_e( 'Deliveries today', 'pazhamei-core' ); ?></h2>
			<span class="pz-m-big"><?php echo esc_html( $pz_d['deliveries']['done'] . ' / ' . $pz_d['deliveries']['total'] ); ?></span>
			<span class="pz-m-sub"><?php esc_html_e( 'customers delivered', 'pazhamei-core' ); ?></span>
			<ul class="pz-m-stats">
				<li><strong><?php echo esc_html( (string) $pz_d['deliveries']['remaining'] ); ?></strong> <?php esc_html_e( 'Pending', 'pazhamei-core' ); ?></li>
				<li><strong><?php echo esc_html( (string) $pz_d['deliveries']['failed'] ); ?></strong> <?php esc_html_e( 'Not delivered', 'pazhamei-core' ); ?></li>
				<li><strong><?php echo esc_html( (string) $pz_d['deliveries']['unconfirmed'] ); ?></strong> <?php esc_html_e( 'Unconfirmed', 'pazhamei-core' ); ?></li>
			</ul>
		</section>
	</div>

	<div class="pz-m-grid">
		<section class="pz-m-card" aria-label="<?php esc_attr_e( 'New', 'pazhamei-core' ); ?>">
			<h2><?php esc_html_e( 'New', 'pazhamei-core' ); ?></h2>
			<ul class="pz-m-stats">
				<li><strong><?php echo esc_html( (string) $pz_d['orders']['count'] ); ?></strong> <?php echo esc_html( sprintf( /* translators: %s: rupees */ __( 'paid orders today (%s)', 'pazhamei-core' ), ManageUi::money( $pz_d['orders']['total'] ) ) ); ?></li>
				<li><strong><?php echo esc_html( (string) $pz_d['signups']['today'] ); ?></strong> <?php esc_html_e( 'sign-ups today', 'pazhamei-core' ); ?></li>
				<li><strong><?php echo esc_html( (string) $pz_d['enquiries'] ); ?></strong> <a href="<?php echo esc_url( home_url( '/manage/enquiries/?status=new' ) ); ?>"><?php esc_html_e( 'new enquiries', 'pazhamei-core' ); ?></a></li>
				<li><strong><?php echo esc_html( (string) $pz_d['support'] ); ?></strong> <a href="<?php echo esc_url( home_url( '/manage/support/' ) ); ?>"><?php esc_html_e( 'support tickets waiting', 'pazhamei-core' ); ?></a></li>
			</ul>
			<span class="pz-m-sub"><?php echo esc_html( sprintf( 'Last 7 days: %d sign-ups, %d verified, %d not yet verified.', $pz_d['signups']['week'], $pz_d['signups']['verified'], $pz_d['signups']['unverified'] ) ); ?></span>
		</section>

		<section class="pz-m-card" aria-label="<?php esc_attr_e( 'Packs ending soon', 'pazhamei-core' ); ?>">
			<h2><?php esc_html_e( 'Ending in 3 days', 'pazhamei-core' ); ?></h2>
			<?php if ( $pz_d['ending'] ) : ?>
				<ul class="pz-m-stats pz-m-list">
					<?php foreach ( array_slice( $pz_d['ending'], 0, 8 ) as $pz_end ) : ?>
						<li><a href="<?php echo esc_url( home_url( '/manage/customers/?c=' . $pz_end['customer_id'] ) ); ?>"><?php echo esc_html( $pz_end['name'] ); ?></a> <span class="pz-m-sub"><?php echo esc_html( $pz_end['end'] ); ?></span></li>
					<?php endforeach; ?>
				</ul>
				<?php if ( count( $pz_d['ending'] ) > 8 ) : ?>
					<span class="pz-m-sub"><?php echo esc_html( sprintf( '+ %d more', count( $pz_d['ending'] ) - 8 ) ); ?></span>
				<?php endif; ?>
			<?php else : ?>
				<p class="pz-m-empty"><?php esc_html_e( 'No pack ends in the next 3 days.', 'pazhamei-core' ); ?></p>
			<?php endif; ?>
			<span class="pz-m-sub"><?php echo esc_html( sprintf( '%d queued renewal(s) waiting to start.', $pz_d['queued'] ) ); ?></span>
		</section>

		<section class="pz-m-card" aria-label="<?php esc_attr_e( 'Overnight jobs', 'pazhamei-core' ); ?>">
			<h2><?php esc_html_e( 'Jobs', 'pazhamei-core' ); ?></h2>
			<ul class="pz-m-stats pz-m-list">
				<?php foreach ( $pz_d['jobs'] as $pz_job ) : ?>
					<li><?php echo ManageUi::chip( 'ok' === $pz_job['state'] ? 'OK' : ( 'bad' === $pz_job['state'] ? 'Check' : '–' ), 'ok' === $pz_job['state'] ? 'ok' : ( 'bad' === $pz_job['state'] ? 'bad' : 'mute' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside. ?> <?php echo esc_html( $pz_job['name'] ); ?> <span class="pz-m-sub"><?php echo esc_html( $pz_job['text'] ); ?></span></li>
				<?php endforeach; ?>
			</ul>
		</section>
	</div>
</div>
