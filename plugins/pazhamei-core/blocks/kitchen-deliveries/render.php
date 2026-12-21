<?php
/**
 * Front-end output of the pz/kitchen-deliveries block (/kitchen/deliveries).
 *
 * Today's deliveries, one row per customer ("2 × Veg, 1 × Non-Veg"), with
 * Delivered / Not delivered buttons, a tick box on each row, "Select all"
 * (for the rows the filters show) and bulk buttons that ask for a
 * confirmation first. A mark can be undone for 15 minutes. The page is
 * built for a phone first.
 *
 * The list comes from Services\KitchenService::deliveries() and every
 * change goes through the REST routes in Rest\KitchenController; the server
 * decides what is allowed (view.js only shows its answer).
 *
 * Only kitchen staff and admins (pz_view_kitchen) see anything.
 *
 * Variables WordPress provides: $attributes, $content, $block.
 *
 * @package Pazhamei
 */

use Pazhamei\Domain\DeliveryBoard;
use Pazhamei\Domain\Dates;
use Pazhamei\Rest\KitchenController;
use Pazhamei\Rest\PortalState;
use Pazhamei\Services\Engine;
use Pazhamei\Storefront\Icons;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( wp_is_serving_rest_request() || ! current_user_can( 'pz_view_kitchen' ) ) {
	return;
}

$pz_today = Engine::live()->today();
$pz_board = KitchenController::board();

wp_interactivity_state(
	'pz/kitchen-deliveries',
	PortalState::api() + array(
		'date'         => $pz_today,
		'canMark'      => current_user_can( 'pz_mark_delivery' ),
		'rows'         => $pz_board['rows'],
		'areas'        => $pz_board['areas'],
		'counts'       => $pz_board['counts'],
		'filterArea'   => '',
		'filterStatus' => '',
		'selectedIds'  => array(),
		'confirm'      => null,
		'lastIds'      => array(),
		'message'      => '',
		'busy'         => false,
		'statuses'     => DeliveryBoard::LABELS,
	)
);
?>
<section
	<?php echo get_block_wrapper_attributes( array( 'class' => 'pz-deliveries pz-portal-block' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes this. ?>
	data-wp-interactive="pz/kitchen-deliveries"
	data-wp-init="callbacks.start"
	aria-labelledby="pz-deliveries-title"
>
	<h2 id="pz-deliveries-title" class="pz-deliveries__title">
		<?php
		echo esc_html(
			sprintf(
				/* translators: %s: the date, e.g. "Tue 8 Dec 2026". */
				__( 'Deliveries for %s', 'pazhamei-core' ),
				Dates::weekday_name( $pz_today ) . ' ' . Dates::display( $pz_today )
			)
		);
		?>
	</h2>

	<ul class="pz-deliveries__counts" aria-label="<?php esc_attr_e( 'Progress', 'pazhamei-core' ); ?>">
		<li class="is-done"><strong data-wp-text="state.counts.done"><?php echo esc_html( (string) $pz_board['counts']['done'] ); ?></strong> <?php esc_html_e( 'Done', 'pazhamei-core' ); ?></li>
		<li class="is-remaining"><strong data-wp-text="state.counts.remaining"><?php echo esc_html( (string) $pz_board['counts']['remaining'] ); ?></strong> <?php esc_html_e( 'Remaining', 'pazhamei-core' ); ?></li>
		<li class="is-failed"><strong data-wp-text="state.counts.failed"><?php echo esc_html( (string) $pz_board['counts']['failed'] ); ?></strong> <?php esc_html_e( 'Not delivered', 'pazhamei-core' ); ?></li>
	</ul>
	<p class="pz-deliveries__unconfirmed" data-wp-bind--hidden="!state.counts.unconfirmed" hidden>
		<span data-wp-text="state.counts.unconfirmed"></span> <?php esc_html_e( 'closed without a mark (not confirmed by the kitchen)', 'pazhamei-core' ); ?>
	</p>

	<p class="pz-deliveries__message" role="status" data-wp-bind--hidden="!state.message" data-wp-text="state.message" hidden></p>

	<div class="pz-deliveries__filters">
		<label>
			<span><?php esc_html_e( 'Area', 'pazhamei-core' ); ?></span>
			<select data-wp-on--change="actions.setArea">
				<option value=""><?php esc_html_e( 'All areas', 'pazhamei-core' ); ?></option>
				<?php foreach ( $pz_board['areas'] as $pz_area ) : ?>
					<option value="<?php echo esc_attr( $pz_area ); ?>"><?php echo esc_html( $pz_area ); ?></option>
				<?php endforeach; ?>
			</select>
		</label>
		<label>
			<span><?php esc_html_e( 'Status', 'pazhamei-core' ); ?></span>
			<select data-wp-on--change="actions.setStatus">
				<option value=""><?php esc_html_e( 'All', 'pazhamei-core' ); ?></option>
				<option value="pending"><?php esc_html_e( 'Pending', 'pazhamei-core' ); ?></option>
				<option value="delivered"><?php esc_html_e( 'Delivered', 'pazhamei-core' ); ?></option>
				<option value="failed"><?php esc_html_e( 'Not delivered', 'pazhamei-core' ); ?></option>
				<option value="unconfirmed"><?php esc_html_e( 'Not confirmed', 'pazhamei-core' ); ?></option>
			</select>
		</label>
		<?php if ( current_user_can( 'pz_mark_delivery' ) ) : ?>
			<label class="pz-deliveries__all">
				<input type="checkbox" data-wp-bind--checked="state.allSelected" data-wp-on--change="actions.toggleAll">
				<span><?php esc_html_e( 'Select all', 'pazhamei-core' ); ?> <small data-wp-text="state.visibleCountText"></small></span>
			</label>
		<?php endif; ?>
	</div>

	<p class="pz-deliveries__none" data-wp-bind--hidden="state.visible.length" <?php echo $pz_board['rows'] ? 'hidden' : ''; ?>>
		<?php esc_html_e( 'No deliveries to show.', 'pazhamei-core' ); ?>
	</p>

	<ul class="pz-deliveries__list">
		<template data-wp-each--row="state.visible" data-wp-each-key="context.row.customerId">
			<li class="pz-delivery" data-wp-bind--data-status="context.row.status" data-wp-class--is-selected="context.row.selected">
				<label class="pz-delivery__pick" data-wp-bind--hidden="!state.canMark">
					<input type="checkbox" data-wp-bind--checked="context.row.selected" data-wp-on--change="actions.toggleRow">
					<span class="screen-reader-text"><?php esc_html_e( 'Select this customer', 'pazhamei-core' ); ?></span>
				</label>
				<div class="pz-delivery__body">
					<p class="pz-delivery__name">
						<strong data-wp-text="context.row.name"></strong>
						<span class="pz-delivery__allergy" data-wp-bind--hidden="!context.row.allergy"><?php esc_html_e( 'Allergy', 'pazhamei-core' ); ?></span>
					</p>
					<p class="pz-delivery__meta">
						<span data-wp-text="context.row.mealLabel"></span>
						<span class="pz-delivery__count" data-wp-text="state.mealsText"></span>
					</p>
					<p class="pz-delivery__area" data-wp-text="context.row.area"></p>
					<p class="pz-delivery__landmark" data-wp-bind--hidden="!context.row.landmark" data-wp-text="context.row.landmark" hidden></p>
					<p class="pz-delivery__status">
						<span class="pz-delivery__badge" data-wp-text="context.row.statusLabel"></span>
						<span class="pz-delivery__marked" data-wp-text="state.markedText"></span>
					</p>
				</div>
				<div class="pz-delivery__buttons" data-wp-bind--hidden="!state.canMark">
					<button type="button" class="pz-delivery__ok" data-wp-on--click="actions.markRowDelivered" data-wp-bind--hidden="!state.showDelivered" data-wp-bind--disabled="state.busy"><?php echo Icons::svg( 'check', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?> <?php esc_html_e( 'Delivered', 'pazhamei-core' ); ?></button>
					<button type="button" class="pz-delivery__no" data-wp-on--click="actions.markRowFailed" data-wp-bind--hidden="!state.showFailed" data-wp-bind--disabled="state.busy"><?php esc_html_e( 'Not delivered', 'pazhamei-core' ); ?></button>
					<button type="button" class="pz-delivery__undo" data-wp-on--click="actions.undoRow" data-wp-bind--hidden="!context.row.canUndo" data-wp-bind--disabled="state.busy"><?php esc_html_e( 'Undo', 'pazhamei-core' ); ?></button>
				</div>
			</li>
		</template>
	</ul>

	<div class="pz-deliveries__bar" data-wp-bind--hidden="!state.hasSelection" hidden>
		<p data-wp-text="state.selectionText"></p>
		<div>
			<button type="button" class="pz-delivery__ok" data-wp-on--click="actions.askDelivered" data-wp-bind--disabled="state.busy"><?php esc_html_e( 'Mark delivered', 'pazhamei-core' ); ?></button>
			<button type="button" class="pz-delivery__no" data-wp-on--click="actions.askFailed" data-wp-bind--disabled="state.busy"><?php esc_html_e( 'Mark not delivered', 'pazhamei-core' ); ?></button>
			<button type="button" class="pz-delivery__plain" data-wp-on--click="actions.clearSelection"><?php esc_html_e( 'Clear', 'pazhamei-core' ); ?></button>
		</div>
	</div>

	<div class="pz-deliveries__confirm" role="alertdialog" aria-labelledby="pz-deliveries-confirm-text" data-wp-bind--hidden="!state.confirm" hidden>
		<div>
			<p id="pz-deliveries-confirm-text" data-wp-text="state.confirmText"></p>
			<button type="button" class="pz-delivery__ok" data-wp-on--click="actions.confirmYes" data-wp-bind--disabled="state.busy"><?php esc_html_e( 'Yes, mark them', 'pazhamei-core' ); ?></button>
			<button type="button" class="pz-delivery__plain" data-wp-on--click="actions.confirmNo"><?php esc_html_e( 'Cancel', 'pazhamei-core' ); ?></button>
		</div>
	</div>

	<p class="pz-deliveries__undo" data-wp-bind--hidden="!state.canUndoLast" hidden>
		<button type="button" class="pz-delivery__undo" data-wp-on--click="actions.undoLast" data-wp-bind--disabled="state.busy"><?php esc_html_e( 'Undo the last change', 'pazhamei-core' ); ?></button>
		<small><?php esc_html_e( 'Possible for 15 minutes after it was marked.', 'pazhamei-core' ); ?></small>
	</p>

	<p class="pz-deliveries__note"><?php esc_html_e( 'Each row is one customer: marking it marks all their lunches today. Lunches nobody marks are closed at 23:30 as “Not confirmed by kitchen”.', 'pazhamei-core' ); ?></p>
	<noscript><p><?php esc_html_e( 'This page needs JavaScript to mark deliveries.', 'pazhamei-core' ); ?></p></noscript>
</section>
