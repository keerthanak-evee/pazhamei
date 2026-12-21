<?php
/**
 * Packs and calendar tab: each pack with its actions, pause and resume, and the
 * customer's month calendar with skip and undo for the chosen day.
 *
 * Variables: $pz_engine, $pz_p, $pz_c, $pz_base, $pz_cm, $pz_cd.
 *
 * @package Pazhamei
 */

use Pazhamei\Domain\Dates;
use Pazhamei\Domain\PackStatus;
use Pazhamei\Domain\Plans;
use Pazhamei\Manage\ManageUi;
use Pazhamei\Services\CalendarView;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pz_dash   = $pz_p['dash'];
$pz_chip   = array(
	'active'    => 'ok',
	'paused'    => 'warn',
	'queued'    => 'warn',
	'completed' => 'mute',
	'cancelled' => 'bad',
	'refunded'  => 'bad',
);
$pz_month  = CalendarView::month( $pz_engine, $pz_c, $pz_cm );
$pz_today  = $pz_engine->today();
$pz_chosen = Dates::is_valid( $pz_cd ) && substr( $pz_cd, 0, 7 ) === $pz_month['month'] ? $pz_cd : ( substr( $pz_today, 0, 7 ) === $pz_month['month'] ? $pz_today : $pz_month['first'] );
$pz_link   = static function ( string $month, string $day = '' ) use ( $pz_base, $pz_c ): string {
	return esc_url( add_query_arg( array_filter( array( 'c' => $pz_c, 'tab' => 'packs', 'cm' => $month, 'cd' => $day ) ), $pz_base ) . '#pz-calendar' );
};
$pz_names  = array(
	'scheduled' => __( 'Scheduled', 'pazhamei-core' ),
	'locked'    => __( 'Locked', 'pazhamei-core' ),
	'skipped'   => __( 'Skipped / paused', 'pazhamei-core' ),
	'delivered' => __( 'Delivered', 'pazhamei-core' ),
	'failed'    => __( 'Not delivered', 'pazhamei-core' ),
	'off'       => __( 'Kitchen closed', 'pazhamei-core' ),
	'none'      => __( 'No lunch', 'pazhamei-core' ),
);
// The chosen day's detail, when it is today or later (the calendar list starts today).
$pz_day = null;
foreach ( $pz_dash['days'] as $pz_entry ) {
	if ( $pz_entry['date'] === $pz_chosen ) {
		$pz_day = $pz_entry;
		break;
	}
}
$pz_state = 'none';
foreach ( $pz_month['weeks'] as $pz_week ) {
	foreach ( $pz_week as $pz_cell ) {
		if ( is_array( $pz_cell ) && $pz_cell['date'] === $pz_chosen ) {
			$pz_state = $pz_cell['state'];
		}
	}
}
?>
<section class="pz-m-card">
	<h2><?php esc_html_e( 'Packs', 'pazhamei-core' ); ?></h2>
	<p class="pz-m-intro"><?php esc_html_e( 'One pack per meal type in an order. Every action asks for a reason and is saved in the change log.', 'pazhamei-core' ); ?></p>
	<?php if ( ! $pz_p['packs'] ) : ?>
		<p class="pz-m-empty"><?php esc_html_e( 'No packs yet.', 'pazhamei-core' ); ?></p>
	<?php endif; ?>
	<?php foreach ( $pz_p['packs'] as $pz_pack ) : ?>
		<?php
		$pz_open = in_array( $pz_pack['status'], PackStatus::OPEN, true );
		$pz_more = $pz_open || PackStatus::COMPLETED === $pz_pack['status'];
		?>
		<article class="pz-m-card" style="margin-bottom:12px">
			<div class="pz-m-head" style="margin-bottom:8px">
				<h3 style="margin:0"><?php echo esc_html( '#' . $pz_pack['id'] . ' · ' . $pz_pack['name'] . ' · ' . $pz_pack['mealType'] ); ?></h3>
				<?php echo ManageUi::chip( $pz_pack['statusLabel'], $pz_chip[ $pz_pack['status'] ] ?? 'mute' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside. ?>
			</div>
			<dl class="pz-m-dl">
				<dt><?php esc_html_e( 'Order', 'pazhamei-core' ); ?></dt><dd><?php echo esc_html( $pz_pack['orderId'] ? '#' . $pz_pack['orderId'] : '—' ); ?></dd>
				<dt><?php esc_html_e( 'Dates', 'pazhamei-core' ); ?></dt><dd><?php echo esc_html( $pz_pack['start'] . ' to ' . $pz_pack['end'] ); ?><?php echo $pz_pack['endRevised'] ? '<br><small>' . esc_html( 'was ' . $pz_pack['originalEnd'] ) . '</small>' : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside. ?></dd>
				<dt><?php esc_html_e( 'Lunches', 'pazhamei-core' ); ?></dt><dd><?php echo esc_html( $pz_pack['eaten'] . ' of ' . $pz_pack['total'] . ' used' ); ?></dd>
			</dl>
			<?php if ( $pz_more ) : ?>
				<div class="pz-m-acts">
					<?php echo ManageUi::action( 'credit', $pz_c, __( 'Credit a day', 'pazhamei-core' ), '<input type="hidden" name="pack_id" value="' . esc_attr( (string) $pz_pack['id'] ) . '">', array( 'confirm' => __( 'Add one meal to this pack? Use it after a failed delivery.', 'pazhamei-core' ), 'hint' => __( 'Adds one meal at the end of the pack (for a failed delivery handled offline).', 'pazhamei-core' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built and escaped in ManageUi. ?>
					<?php
					echo ManageUi::action( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built and escaped in ManageUi.
						'extend',
						$pz_c,
						__( 'Add days', 'pazhamei-core' ),
						'<input type="hidden" name="pack_id" value="' . esc_attr( (string) $pz_pack['id'] ) . '">' . ManageUi::field( 'days', __( 'How many days', 'pazhamei-core' ), '<input type="number" name="days" min="1" max="30" value="1" required>' ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup.
						array( 'hint' => __( 'Adds that many service days after the last meal. The end date moves by itself.', 'pazhamei-core' ) )
					);
					?>
					<?php if ( $pz_open ) : ?>
						<?php
						$pz_options = '';
						foreach ( Plans::MEAL_TYPES as $pz_code => $pz_label ) {
							$pz_options .= '<option value="' . esc_attr( $pz_code ) . '">' . esc_html( $pz_label ) . '</option>';
						}
						echo ManageUi::action( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built and escaped in ManageUi.
							'meal_type',
							$pz_c,
							__( 'Change meal type', 'pazhamei-core' ),
							'<input type="hidden" name="pack_id" value="' . esc_attr( (string) $pz_pack['id'] ) . '">' . ManageUi::field( 'meal_type', __( 'New meal type', 'pazhamei-core' ), '<select name="meal_type">' . $pz_options . '</select>' ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup.
							array( 'hint' => __( 'Unlocked days only; locked days keep the old type.', 'pazhamei-core' ) )
						);
						echo ManageUi::action( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built and escaped in ManageUi.
							'cancel',
							$pz_c,
							__( 'Cancel pack', 'pazhamei-core' ),
							'<input type="hidden" name="pack_id" value="' . esc_attr( (string) $pz_pack['id'] ) . '">',
							array(
								'class'   => 'pz-m-act--danger',
								'confirm' => __( 'Cancel this pack? Locked days are still delivered. You must refund the customer yourself.', 'pazhamei-core' ),
								'hint'    => __( 'Does not refund anything: refund the customer yourself.', 'pazhamei-core' ),
							)
						);
						?>
					<?php endif; ?>
				</div>
			<?php endif; ?>
		</article>
	<?php endforeach; ?>
</section>

<section class="pz-m-card">
	<h2><?php esc_html_e( 'Pause and resume', 'pazhamei-core' ); ?></h2>
	<?php if ( $pz_dash['pause'] ) : ?>
		<p><?php echo esc_html( $pz_dash['pause']['text'] ); ?></p>
		<div class="pz-m-acts"><?php echo ManageUi::action( 'resume', $pz_c, __( 'Resume', 'pazhamei-core' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built and escaped in ManageUi. ?></div>
	<?php elseif ( $pz_dash['canPause'] ) : ?>
		<p class="pz-m-intro"><?php esc_html_e( 'Pause from an unlocked date: until a chosen last day, or until someone resumes. Paused days move to the end of the plan.', 'pazhamei-core' ); ?></p>
		<div class="pz-m-acts">
			<?php
			echo ManageUi::action( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built and escaped in ManageUi.
				'pause',
				$pz_c,
				__( 'Pause', 'pazhamei-core' ),
				ManageUi::field( 'start_date', __( 'First paused day', 'pazhamei-core' ), '<input type="date" name="start_date" min="' . esc_attr( $pz_today ) . '" required>' ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup.
				. ManageUi::field( 'end_date', __( 'Last paused day (leave empty to pause until resumed)', 'pazhamei-core' ), '<input type="date" name="end_date" min="' . esc_attr( $pz_today ) . '">' ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup.
				. '<label class="pz-m-field"><span><input type="checkbox" name="open_ended" value="1"> ' . esc_html__( 'Until resumed (ignore the last day)', 'pazhamei-core' ) . '</span></label>'
			);
			?>
		</div>
	<?php else : ?>
		<p class="pz-m-empty"><?php esc_html_e( 'There is no current pack to pause.', 'pazhamei-core' ); ?></p>
	<?php endif; ?>
</section>

<section class="pz-m-card" id="pz-calendar">
	<h2><?php esc_html_e( 'Calendar', 'pazhamei-core' ); ?></h2>
	<p class="pz-m-intro"><?php echo esc_html( $pz_dash['cutoff']['text'] . '. Skipping or undoing is for the customer’s whole day. Skipping a locked day overrides the cut-off and cancels its kitchen order.' ); ?></p>
	<div class="pz-lcal__layout">
		<div class="pz-lcal__month">
			<div class="pz-lcal__nav">
				<?php if ( '' !== $pz_month['prev'] ) : ?>
					<a href="<?php echo $pz_link( $pz_month['prev'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the closure. ?>" aria-label="<?php esc_attr_e( 'Previous month', 'pazhamei-core' ); ?>"><?php echo ManageUi::icon( 'angle-left', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?></a>
				<?php else : ?>
					<span class="pz-lcal__nav-off"></span>
				<?php endif; ?>
				<h3 id="pz-m-cal-title"><?php echo esc_html( $pz_month['label'] ); ?></h3>
				<?php if ( '' !== $pz_month['next'] ) : ?>
					<a href="<?php echo $pz_link( $pz_month['next'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the closure. ?>" aria-label="<?php esc_attr_e( 'Next month', 'pazhamei-core' ); ?>"><?php echo ManageUi::icon( 'angle-right', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?></a>
				<?php else : ?>
					<span class="pz-lcal__nav-off"></span>
				<?php endif; ?>
			</div>
			<div class="pz-lcal__grid" role="grid" aria-labelledby="pz-m-cal-title">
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
		</div>

		<aside class="pz-m-card" style="margin:0" aria-live="polite">
			<h3><?php echo esc_html( Dates::weekday_name( $pz_chosen ) . ' ' . Dates::display( $pz_chosen ) ); ?></h3>
			<p><?php echo ManageUi::chip( $pz_day ? $pz_day['label'] : $pz_names[ $pz_state ], 'skipped' === $pz_state ? 'warn' : ( 'failed' === $pz_state ? 'bad' : ( 'scheduled' === $pz_state || 'delivered' === $pz_state ? 'ok' : 'mute' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside. ?>
				<?php echo $pz_day && '' !== $pz_day['mealType'] ? esc_html( $pz_day['mealType'] ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped here. ?></p>
			<?php if ( $pz_day && in_array( $pz_day['kind'], array( 'scheduled', 'locked' ), true ) ) : ?>
				<div class="pz-m-acts">
					<?php
					echo ManageUi::action( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built and escaped in ManageUi.
						'skip',
						$pz_c,
						$pz_day['locked'] ? __( 'Skip (override cut-off)', 'pazhamei-core' ) : __( 'Skip this day', 'pazhamei-core' ),
						'<input type="hidden" name="date" value="' . esc_attr( $pz_chosen ) . '">',
						array( 'hint' => $pz_day['locked'] ? __( 'This day is locked. Skipping cancels its kitchen order and gives the meal back to the pack.', 'pazhamei-core' ) : __( 'The meal moves to the end of the plan.', 'pazhamei-core' ) )
					);
					?>
				</div>
			<?php elseif ( $pz_day && $pz_day['canUndo'] ) : ?>
				<div class="pz-m-acts"><?php echo ManageUi::action( 'undo', $pz_c, __( 'Undo skip', 'pazhamei-core' ), '<input type="hidden" name="date" value="' . esc_attr( $pz_chosen ) . '">' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built and escaped in ManageUi. ?></div>
			<?php elseif ( ! $pz_day ) : ?>
				<p class="pz-m-empty"><?php esc_html_e( 'Past days can’t be changed here.', 'pazhamei-core' ); ?></p>
			<?php endif; ?>
		</aside>
	</div>
</section>
