<?php
/**
 * Rotation tab: the menu settings (weeks in the rotation, which date starts
 * week 1, the Menu PDF, the Serving sizes text) and the rotation template for
 * one week (?week=N): 6 days x 3 meal types x 5 plate slots, plus the day's
 * template Lunch photo. Saving a week replaces all of its dishes; existing
 * dated menus are not changed.
 *
 * Variables: $pz_base.
 *
 * @package Pazhamei
 */

use Pazhamei\Domain\MealSlots;
use Pazhamei\Domain\MenuRotation;
use Pazhamei\Domain\Plans;
use Pazhamei\Manage\ManageUi;
use Pazhamei\Repositories\MenuRepository;
use Pazhamei\Services\MealCatalog;
use Pazhamei\Services\MenuService;
use Pazhamei\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pz_weeks = MenuService::rotation_weeks();
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only picks which week to show.
$pz_week   = min( $pz_weeks, MenuRotation::clamp_weeks( isset( $_GET['week'] ) ? absint( wp_unslash( $_GET['week'] ) ) : 1 ) );
$pz_meals  = MealCatalog::all();
$pz_photos = MenuRepository::template_photos()[ $pz_week ] ?? array();
$pz_cells  = array();
foreach ( MenuRepository::template_cells( $pz_week ) as $pz_cell ) {
	$pz_cells[ $pz_cell['weekday'] ][ $pz_cell['meal_type'] ][ $pz_cell['slot'] ] = $pz_cell['meal_id'];
}
$pz_days = array( 1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday' );

$pz_week_opts = '';
for ( $pz_w = MenuRotation::MIN_WEEKS; $pz_w <= MenuRotation::MAX_WEEKS; $pz_w++ ) {
	$pz_week_opts .= '<option value="' . $pz_w . '"' . selected( $pz_weeks, $pz_w, false ) . '>' . esc_html( 1 === $pz_w ? '1 week (the same menu every week)' : $pz_w . ' weeks' ) . '</option>';
}
$pz_settings = ManageUi::field( 'weeks', __( 'Weeks in the rotation', 'pazhamei-core' ), '<select name="weeks">' . $pz_week_opts . '</select>' ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped here.
	. ManageUi::field( 'anchor', __( 'Week 1 starts on (a Monday is clearest)', 'pazhamei-core' ), '<input type="date" name="anchor" required value="' . esc_attr( MenuService::rotation_anchor() ) . '">' ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped here.
	. '<div class="pz-m-field"><span>' . esc_html__( 'Menu PDF (the "All weeks" download on the Meals page)', 'pazhamei-core' ) . '</span>' . ManageUi::photo( 'menu_pdf_id', (int) Settings::get( 'menu_pdf_id' ), 'pdf' ) . '</div>' // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built and escaped in ManageUi.
	. ManageUi::field( 'serving_sizes', __( 'Serving sizes text (shown on the Meals page; empty hides it)', 'pazhamei-core' ), '<textarea name="serving_sizes" rows="3" maxlength="' . (int) \Pazhamei\Domain\MenuSettingsInput::SERVING_MAX . '">' . esc_textarea( (string) Settings::get( 'serving_sizes' ) ) . '</textarea>' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped here.
?>
<section class="pz-m-card">
	<h2><?php esc_html_e( 'Menu settings', 'pazhamei-core' ); ?></h2>
	<?php echo ManageUi::form( 'manage/menu', 'settings', $pz_settings, __( 'Save menu settings', 'pazhamei-core' ), array( 'class' => 'pz-m-form--wide' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built and escaped above. ?>
</section>

<section class="pz-m-card">
	<h2><?php echo esc_html( sprintf( /* translators: 1: week, 2: weeks */ __( 'Rotation: week %1$d of %2$d', 'pazhamei-core' ), $pz_week, $pz_weeks ) ); ?></h2>
	<p class="pz-m-intro"><?php esc_html_e( 'The dishes for each day, used when drafts are generated. The lunch photo is the filled tray for that day, copied into the drafts and shown on dates whose menu has no photo of its own. A box lists only dishes for that plate slot and meal type; add dishes on the Dishes tab.', 'pazhamei-core' ); ?></p>

	<?php if ( $pz_weeks > 1 ) : ?>
		<ul class="pz-m-tabs" aria-label="<?php esc_attr_e( 'Rotation weeks', 'pazhamei-core' ); ?>">
			<?php for ( $pz_w = 1; $pz_w <= $pz_weeks; $pz_w++ ) : ?>
				<li><a href="<?php echo esc_url( add_query_arg( array( 'tab' => 'rotation', 'week' => $pz_w ), $pz_base ) ); ?>"<?php echo $pz_w === $pz_week ? ' aria-current="page"' : ''; ?>><?php echo esc_html( 'Week ' . $pz_w ); ?></a></li>
			<?php endfor; ?>
		</ul>
		<?php
		$pz_options = static function ( int $selected ) use ( $pz_weeks ): string {
			$html = '';
			for ( $w = 1; $w <= $pz_weeks; $w++ ) {
				$html .= '<option value="' . $w . '"' . selected( $selected, $w, false ) . '>' . $w . '</option>';
			}
			return $html;
		};
		$pz_copy = ManageUi::field( 'from', __( 'Copy week', 'pazhamei-core' ), '<select name="from">' . $pz_options( $pz_week ) . '</select>' ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped here.
			. ManageUi::field( 'to', __( 'to week', 'pazhamei-core' ), '<select name="to">' . $pz_options( $pz_week === $pz_weeks ? 1 : $pz_week + 1 ) . '</select>' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped here.
		echo ManageUi::form( 'manage/menu', 'copy_week', $pz_copy, __( 'Copy week', 'pazhamei-core' ), array( 'class' => 'pz-m-form--wide', 'confirm' => __( 'Replace every dish in the target week?', 'pazhamei-core' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built and escaped above.
		?>
	<?php endif; ?>

	<?php
	$pz_grid = '<input type="hidden" name="week" value="' . esc_attr( (string) $pz_week ) . '">';
	foreach ( Plans::MEAL_TYPES as $pz_code => $pz_label ) {
		$pz_grid .= '<h3>' . esc_html( $pz_label ) . '</h3><div class="pz-m-scroll"><table class="pz-m-table pz-m-grid-table"><thead><tr><th>' . esc_html__( 'Day', 'pazhamei-core' ) . '</th>';
		foreach ( MealSlots::ALL as $pz_slot_label ) {
			$pz_grid .= '<th>' . esc_html( $pz_slot_label ) . '</th>';
		}
		$pz_grid .= '<th>' . esc_html__( 'Lunch photo', 'pazhamei-core' ) . '</th></tr></thead><tbody>';
		foreach ( $pz_days as $pz_weekday => $pz_day_name ) {
			$pz_grid .= '<tr><th scope="row" style="text-transform:none;letter-spacing:0">' . esc_html( $pz_day_name ) . '</th>';
			foreach ( array_keys( MealSlots::ALL ) as $pz_slot ) {
				$pz_grid .= '<td>' . ManageUi::meal_select( 'cell_' . $pz_weekday . '_' . $pz_code . '_' . $pz_slot, $pz_meals, $pz_slot, $pz_code, (int) ( $pz_cells[ $pz_weekday ][ $pz_code ][ $pz_slot ] ?? 0 ) ) . '</td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built and escaped in ManageUi.
			}
			$pz_grid .= '<td>' . ManageUi::photo( 'photo_' . $pz_weekday . '_' . $pz_code, (int) ( $pz_photos[ $pz_weekday ][ $pz_code ] ?? 0 ) ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built and escaped in ManageUi.
		}
		$pz_grid .= '</tbody></table></div>';
	}
	echo ManageUi::form( 'manage/menu', 'save_template', $pz_grid, sprintf( /* translators: %d: week */ __( 'Save week %d', 'pazhamei-core' ), $pz_week ), array( 'class' => 'pz-m-form--wide' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built and escaped above.
	?>
</section>
