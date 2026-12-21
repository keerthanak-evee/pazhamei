<?php
/**
 * Front end of the pz/lunch-calendar block: the month view (/account/calendar).
 *
 * Left: the month (Monday first) with a state colour for each day, previous /
 * next month links and a legend. Right: the chosen day: its status, the meals
 * (the real menu once published) and Skip / Undo skip while the day can still
 * change. Choosing a day or a month is a plain link (?cm=2026-12&cd=2026-12-28),
 * so it works without scripts. Skip and Undo use the same REST routes as the
 * Dashboard and reload the page.
 *
 * Variables WordPress provides: $attributes, $content, $block.
 *
 * @package Pazhamei
 */

use Pazhamei\Domain\DayMeals;
use Pazhamei\Domain\Dates;
use Pazhamei\Domain\MenuBoard;
use Pazhamei\Repositories\MenuRepository;
use Pazhamei\Rest\PortalState;
use Pazhamei\Services\CalendarView;
use Pazhamei\Services\Engine;
use Pazhamei\Services\HomeView;
use Pazhamei\Services\MealCatalog;
use Pazhamei\Storefront\Icons;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( wp_is_serving_rest_request() ) {
	echo '<p>' . esc_html__( 'The customer’s lunch calendar shows here.', 'pazhamei-core' ) . '</p>';
	return;
}
if ( ! PortalState::is_customer() ) {
	return;
}

$pz_uid    = get_current_user_id();
$pz_engine = Engine::live();
// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only view of the customer's own calendar.
$pz_month_q = isset( $_GET['cm'] ) ? sanitize_text_field( wp_unslash( $_GET['cm'] ) ) : '';
$pz_day_q   = isset( $_GET['cd'] ) ? sanitize_text_field( wp_unslash( $_GET['cd'] ) ) : '';
// phpcs:enable
$pz_month = CalendarView::month( $pz_engine, $pz_uid, $pz_month_q );
wp_interactivity_state( 'pz/dashboard', PortalState::dashboard() + array( 'reload' => true ) );

// The chosen day: ?day= if it is in this month, else today, else the 1st.
$pz_today  = $pz_engine->today();
$pz_chosen = Dates::is_valid( $pz_day_q ) && substr( $pz_day_q, 0, 7 ) === $pz_month['month'] ? $pz_day_q : ( substr( $pz_today, 0, 7 ) === $pz_month['month'] ? $pz_today : $pz_month['first'] );

$pz_menus = MenuBoard::visible( MenuRepository::item_rows( $pz_chosen, $pz_chosen ) );
$pz_ids   = array();
foreach ( $pz_menus as $pz_types ) {
	foreach ( $pz_types as $pz_items ) {
		$pz_ids = array_merge( $pz_ids, array_values( $pz_items ) );
	}
}
$pz_day    = HomeView::day_detail( $pz_engine, $pz_uid, $pz_chosen, $pz_menus, $pz_ids ? MealCatalog::get( $pz_ids ) : array() );
$pz_assets = get_theme_file_uri( 'assets/images/dashboard/' );
$pz_base   = home_url( '/account/calendar/' );
$pz_ctx    = array(
	'day' => array(
		'date'    => $pz_day['date'],
		'display' => $pz_day['display'],
	),
);

// When changes for the chosen day close ("Change by 8 pm today").
$pz_locks  = $pz_engine->cutoff()->locks_at( $pz_chosen );
$pz_locks_d = Dates::date_of( $pz_locks );
$pz_by     = DayMeals::clock( $pz_locks->format( 'H:i' ) ) . ' ' . ( $pz_locks_d === $pz_today ? 'today' : ( Dates::add_days( $pz_today, 1 ) === $pz_locks_d ? 'tomorrow' : 'on ' . DayMeals::long_weekday( $pz_locks_d ) ) );
$pz_link   = static function ( string $month, string $day = '' ) use ( $pz_base ): string {
	return esc_url( add_query_arg( array_filter( array( 'cm' => $month, 'cd' => $day ) ), $pz_base ) );
};
$pz_names  = array(
	'scheduled' => __( 'Scheduled', 'pazhamei-core' ),
	'locked'    => __( 'Locked', 'pazhamei-core' ),
	'skipped'   => __( 'Skipped', 'pazhamei-core' ),
	'delivered' => __( 'Delivered', 'pazhamei-core' ),
	'failed'    => __( 'Not delivered', 'pazhamei-core' ),
	'off'       => __( 'Kitchen closed', 'pazhamei-core' ),
	'none'      => __( 'No lunch', 'pazhamei-core' ),
);
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'pz-lcal pz-dash pz-portal-block' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes this. ?>
	data-wp-interactive="pz/dashboard" data-wp-init="callbacks.start">
	<p class="pz-dash__error" role="alert" data-wp-bind--hidden="!state.calendarMessage" data-wp-text="state.calendarMessage" hidden></p>
	<div class="pz-lcal__layout">
		<section class="pz-card pz-lcal__month" aria-labelledby="pz-lcal-title">
			<div class="pz-lcal__nav">
				<?php if ( '' !== $pz_month['prev'] ) : ?>
					<a href="<?php echo $pz_link( $pz_month['prev'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the closure. ?>" aria-label="<?php esc_attr_e( 'Previous month', 'pazhamei-core' ); ?>"><?php echo Icons::svg( 'angle-left', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?></a>
				<?php else : ?>
					<span class="pz-lcal__nav-off"></span>
				<?php endif; ?>
				<h2 id="pz-lcal-title"><?php echo esc_html( $pz_month['label'] ); ?></h2>
				<?php if ( '' !== $pz_month['next'] ) : ?>
					<a href="<?php echo $pz_link( $pz_month['next'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the closure. ?>" aria-label="<?php esc_attr_e( 'Next month', 'pazhamei-core' ); ?>"><?php echo Icons::svg( 'angle-right', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?></a>
				<?php else : ?>
					<span class="pz-lcal__nav-off"></span>
				<?php endif; ?>
			</div>

			<div class="pz-lcal__grid" role="grid" aria-labelledby="pz-lcal-title">
				<?php foreach ( array( 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa', 'Su' ) as $pz_head ) : ?>
					<span class="pz-lcal__head" role="columnheader"><?php echo esc_html( $pz_head ); ?></span>
				<?php endforeach; ?>
				<?php foreach ( $pz_month['weeks'] as $pz_week ) : ?>
					<?php foreach ( $pz_week as $pz_cell ) : ?>
						<?php if ( null === $pz_cell ) : ?>
							<span class="pz-lcal__blank"></span>
						<?php elseif ( 'off' === $pz_cell['state'] ) : ?>
							<span class="pz-lcal__cell" data-state="off" title="<?php echo esc_attr( $pz_names['off'] ); ?>"><?php echo esc_html( (string) $pz_cell['num'] ); ?></span>
						<?php else : ?>
							<a class="pz-lcal__cell" data-state="<?php echo esc_attr( $pz_cell['state'] ); ?>"<?php echo $pz_cell['isToday'] ? ' data-today="1"' : ''; ?> href="<?php echo $pz_link( $pz_month['month'], $pz_cell['date'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the closure. ?>"<?php echo $pz_cell['date'] === $pz_chosen ? ' aria-current="date"' : ''; ?> aria-label="<?php echo esc_attr( Dates::weekday_name( $pz_cell['date'] ) . ' ' . Dates::display( $pz_cell['date'] ) . ', ' . $pz_names[ $pz_cell['state'] ] ); ?>"><?php echo esc_html( (string) $pz_cell['num'] ); ?></a>
						<?php endif; ?>
					<?php endforeach; ?>
				<?php endforeach; ?>
			</div>

			<ul class="pz-lcal__legend">
				<li data-state="scheduled"><?php esc_html_e( 'Scheduled', 'pazhamei-core' ); ?></li>
				<li data-state="delivered"><?php esc_html_e( 'Delivered', 'pazhamei-core' ); ?></li>
				<li data-state="skipped"><?php esc_html_e( 'Skipped / paused', 'pazhamei-core' ); ?></li>
				<li data-state="locked"><?php esc_html_e( 'Locked', 'pazhamei-core' ); ?></li>
				<li data-state="off"><?php esc_html_e( 'Sundays closed', 'pazhamei-core' ); ?></li>
			</ul>
			<p class="pz-lcal__note"><?php esc_html_e( 'Skip one day and your pack extends to the next service day. Sundays and kitchen holidays don’t count towards a pack.', 'pazhamei-core' ); ?></p>
		</section>

		<aside class="pz-card pz-lcal__day" aria-live="polite"
			<?php echo wp_interactivity_data_wp_context( $pz_ctx ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes this. ?>>
			<h2><?php echo esc_html( $pz_day['short'] ); ?></h2>
			<p class="pz-lcal__status"><span class="pz-dash__state pz-dash__state--<?php echo esc_attr( sanitize_title( $pz_day['status'] ) ); ?>"><?php echo esc_html( $pz_day['chip'] ); ?></span></p>

			<?php if ( ! $pz_day['rows'] ) : ?>
				<p class="pz-dash__day-empty"><?php echo esc_html( $pz_day['lunches'] || 'none' !== $pz_day['status'] ? '' : __( 'No lunch on this day.', 'pazhamei-core' ) ); ?></p>
			<?php endif; ?>
			<?php foreach ( $pz_day['rows'] as $pz_row ) : ?>
				<div class="pz-dash__row">
					<img src="<?php echo esc_url( $pz_assets . ( 'nonveg' === $pz_row['image'] ? 'thumb-nonveg.webp' : 'thumb-veg.webp' ) ); ?>" alt="" width="68" height="48" loading="lazy" decoding="async">
					<span class="pz-dash__row-text">
						<strong<?php echo $pz_row['ready'] ? '' : ' class="pz-dash__soon"'; ?>><?php echo esc_html( $pz_row['ready'] ? $pz_row['dish'] : __( 'Menu coming soon', 'pazhamei-core' ) ); ?></strong>
						<small>
							<?php echo Icons::diet_mark( $pz_row['type'], 13 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?>
							<span><?php echo esc_html( $pz_row['count'] . ' ' . $pz_row['label'] ); ?></span>
							<?php if ( $pz_row['ready'] && $pz_row['kcal'] > 0 ) : ?><span>· ~<?php echo esc_html( (string) $pz_row['kcal'] ); ?> kcal</span><?php endif; ?>
						</small>
					</span>
				</div>
			<?php endforeach; ?>

			<?php if ( $pz_day['rows'] && $pz_day['canSkip'] ) : ?>
				<p class="pz-lcal__by"><?php echo esc_html( sprintf( /* translators: %s: e.g. "8 pm today" */ __( 'Change by %s', 'pazhamei-core' ), $pz_by ) ); ?></p>
				<button type="button" class="pz-dash__btn pz-dash__btn--green pz-dash__btn--wide" data-wp-on--click="actions.skip" data-wp-bind--disabled="state.busy">
					<?php echo esc_html( sprintf( /* translators: %d: lunches */ _n( 'Skip this lunch', 'Skip all %d lunches', $pz_day['lunches'], 'pazhamei-core' ), $pz_day['lunches'] ) ); ?>
				</button>
			<?php elseif ( $pz_day['rows'] && $pz_day['canUndo'] ) : ?>
				<p class="pz-lcal__by"><?php echo esc_html( sprintf( /* translators: %s: e.g. "8 pm today" */ __( 'Change by %s', 'pazhamei-core' ), $pz_by ) ); ?></p>
				<button type="button" class="pz-dash__btn pz-dash__btn--green pz-dash__btn--wide" data-wp-on--click="actions.undo" data-wp-bind--disabled="state.busy"><?php esc_html_e( 'Undo skip', 'pazhamei-core' ); ?></button>
			<?php elseif ( $pz_day['rows'] && $pz_day['locked'] && 'delivered' !== $pz_day['status'] ) : ?>
				<p class="pz-dash__locked pz-dash__locked--dialog"><?php echo Icons::svg( 'lock', 14 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Locked — on its way', 'pazhamei-core' ); ?></p>
			<?php endif; ?>
		</aside>
	</div>
</div>
