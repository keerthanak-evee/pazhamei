<?php
/**
 * Front end of the pz/manage-plans block: /manage/plans.
 *
 * One form for everything about the plans: the price of each plan for each
 * meal type (saved on the WooCommerce plan products), each plan's name, short
 * text and "what's included" lines, the trial switch, the most lunches a day
 * in one order and the latest start date. Nothing is saved unless every field
 * is valid; the server (Services\ManagePlans) checks and logs it.
 *
 * Variables WordPress provides: $attributes, $content, $block.
 *
 * @package Pazhamei
 */

use Pazhamei\Domain\Plans;
use Pazhamei\Domain\PlanSettingsInput;
use Pazhamei\Domain\PriceGrid;
use Pazhamei\Manage\ManageUi;
use Pazhamei\Services\ManagePlans;
use Pazhamei\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( wp_is_serving_rest_request() ) {
	echo '<p>' . esc_html__( 'The admin Plans screen shows here.', 'pazhamei-core' ) . '</p>';
	return;
}
if ( ! ManageUi::allowed() || ! current_user_can( 'pz_manage_settings' ) ) {
	return;
}

ManageUi::boot();
$pz_grid = ManagePlans::book()->grid();
$pz_plain = static function ( ?float $amount ): string {
	if ( null === $amount ) {
		return '';
	}
	return floor( $amount ) === $amount ? (string) (int) $amount : number_format( $amount, 2, '.', '' );
};

// The form is built as HTML in pieces so every value is escaped where it is written.
$pz_fields = '<h3>' . esc_html__( 'Prices (₹ for the whole pack)', 'pazhamei-core' ) . '</h3><div class="pz-m-scroll"><table class="pz-m-table"><thead><tr><th>' . esc_html__( 'Plan', 'pazhamei-core' ) . '</th>';
foreach ( Plans::MEAL_TYPES as $pz_label ) {
	$pz_fields .= '<th>' . esc_html( $pz_label ) . '</th>';
}
$pz_fields .= '</tr></thead><tbody>';
foreach ( Plans::all() as $pz_slug => $pz_plan ) {
	$pz_fields .= '<tr><th scope="row">' . esc_html( Plans::short_label( $pz_slug ) ) . '</th>';
	foreach ( array_keys( Plans::MEAL_TYPES ) as $pz_type ) {
		$pz_name_attr = 'price_' . $pz_plan['code'] . '_' . $pz_type;
		$pz_fields   .= '<td><input type="text" inputmode="decimal" size="8" name="' . esc_attr( $pz_name_attr ) . '" aria-label="' . esc_attr( Plans::short_label( $pz_slug ) . ', ' . Plans::MEAL_TYPES[ $pz_type ] ) . '" value="' . esc_attr( $pz_plain( $pz_grid[ $pz_plan['code'] ][ $pz_type ] ?? null ) ) . '" required></td>';
	}
	$pz_fields .= '</tr>';
}
$pz_fields .= '</tbody></table></div><small class="pz-m-hint">' . esc_html__( 'The Trial row is the trial price (0 is a free trial). The 6-day and 26-day prices must be more than 0.', 'pazhamei-core' ) . '</small>';

foreach ( Plans::all() as $pz_slug => $pz_plan ) {
	$pz_fields .= '<h3>' . esc_html( Plans::short_label( $pz_slug ) ) . '</h3>'
		. ManageUi::field( 'name_' . $pz_plan['code'], __( 'Plan name', 'pazhamei-core' ), '<input type="text" name="name_' . esc_attr( $pz_plan['code'] ) . '" maxlength="' . (int) PlanSettingsInput::NAME_MAX . '" value="' . esc_attr( $pz_plan['name'] ) . '" required>' ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped here.
		. ManageUi::field( 'summary_' . $pz_plan['code'], __( 'Short text', 'pazhamei-core' ), '<input type="text" name="summary_' . esc_attr( $pz_plan['code'] ) . '" maxlength="' . (int) PlanSettingsInput::SUMMARY_MAX . '" value="' . esc_attr( $pz_plan['summary'] ) . '" required>' ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped here.
		. ManageUi::field( 'includes_' . $pz_plan['code'], __( 'What is included (one point per line)', 'pazhamei-core' ), '<textarea name="includes_' . esc_attr( $pz_plan['code'] ) . '" rows="4">' . esc_textarea( implode( "\n", Settings::plan_includes( $pz_slug ) ) ) . '</textarea>' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped here.
}
$pz_fields .= '<small class="pz-m-hint">' . esc_html( sprintf( /* translators: %d: max lines */ __( 'Up to %d lines per plan. Write {cutoff} for the cut-off time from Settings.', 'pazhamei-core' ), PriceGrid::MAX_LINES ) ) . '</small>';

$pz_fields .= '<h3>' . esc_html__( 'Order rules', 'pazhamei-core' ) . '</h3>'
	. '<label class="pz-m-field"><span><input type="checkbox" name="trial_enabled" value="1"' . checked( (bool) Settings::get( 'trial_enabled' ), true, false ) . '> ' . esc_html__( 'Sell the trial (once per customer)', 'pazhamei-core' ) . '</span></label>'
	. ManageUi::field( 'max_lunches', __( 'Most lunches a day in one order', 'pazhamei-core' ), '<input type="number" name="max_lunches" min="1" max="' . (int) Plans::MAX_QUANTITY . '" value="' . esc_attr( (string) Settings::max_lunches() ) . '" required>' ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped here.
	. ManageUi::field( 'start_max_days', __( 'Latest start date (days from today)', 'pazhamei-core' ), '<input type="number" name="start_max_days" min="1" max="' . (int) PlanSettingsInput::START_MAX . '" value="' . esc_attr( (string) Settings::start_max_days() ) . '" required>' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped here.
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'pz-m pz-m-plans pz-portal-block' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes this. ?>
	data-wp-interactive="pz/manage" data-wp-init="callbacks.start">
	<?php echo ManageUi::messages(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup. ?>
	<p class="pz-m-intro"><?php esc_html_e( 'Prices are saved on the WooCommerce plan products, so the plan cards and the checkout always agree. Visitors who are not signed in never see prices. Changing a name here changes it on the site; the names already printed on old orders stay as they were.', 'pazhamei-core' ); ?></p>
	<section class="pz-m-card">
		<?php echo ManageUi::form( 'manage/plans', 'save', $pz_fields, __( 'Save plans and prices', 'pazhamei-core' ), array( 'class' => 'pz-m-form--wide' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built and escaped above. ?>
	</section>
</div>
