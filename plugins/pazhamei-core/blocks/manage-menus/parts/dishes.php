<?php
/**
 * Dishes tab: the dishes library. Name, plate slot, meal types, calories and
 * macros, allergens, photo and an Unavailable switch. The list shows the gaps
 * (no allergens, no calories). ?dish=<id> fills the form for editing; ?slot=
 * filters the list. A dish is a `pz_meal` post (Services\ManageMenus::save_meal).
 *
 * Variables: $pz_base, $pz_gaps.
 *
 * @package Pazhamei
 */

use Pazhamei\Domain\MealInput;
use Pazhamei\Domain\MealSlots;
use Pazhamei\Domain\Plans;
use Pazhamei\Manage\ManageUi;
use Pazhamei\Repositories\AllergenRepository;
use Pazhamei\Services\MealCatalog;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only; the form goes through the REST route with a nonce.
$pz_edit_id = isset( $_GET['dish'] ) ? absint( wp_unslash( $_GET['dish'] ) ) : 0;
$pz_slot_f  = isset( $_GET['slot'] ) ? sanitize_key( wp_unslash( $_GET['slot'] ) ) : '';
// phpcs:enable
$pz_meals     = MealCatalog::all();
$pz_allergens = AllergenRepository::all();
$pz_missing   = array_column( $pz_gaps['dishes'], 'missing', 'id' );
$pz_dish      = $pz_meals[ $pz_edit_id ] ?? array(
	'id'          => 0,
	'name'        => '',
	'description' => '',
	'slot'        => '',
	'types'       => array(),
	'unavailable' => false,
	'image_id'    => 0,
	'kcal'        => 0,
	'protein'     => 0,
	'carbs'       => 0,
	'fat'         => 0,
	'fibre'       => 0,
	'contains'    => array(),
);
$pz_has = array_flip( (array) $pz_dish['contains'] ); // Allergen names the dish contains.

$pz_slot_opts = '<option value="">' . esc_html__( 'Choose', 'pazhamei-core' ) . '</option>';
foreach ( MealSlots::ALL as $pz_code => $pz_label ) {
	$pz_slot_opts .= '<option value="' . esc_attr( $pz_code ) . '"' . selected( $pz_dish['slot'], $pz_code, false ) . '>' . esc_html( $pz_label ) . '</option>';
}
$pz_types = '';
foreach ( Plans::MEAL_TYPES as $pz_code => $pz_label ) {
	$pz_types .= '<label class="pz-m-field"><span><input type="checkbox" name="meal_types[]" value="' . esc_attr( $pz_code ) . '"' . checked( in_array( $pz_code, $pz_dish['types'], true ), true, false ) . '> ' . esc_html( $pz_label ) . '</span></label>';
}
$pz_contains = '';
foreach ( $pz_allergens as $pz_id => $pz_name ) {
	$pz_contains .= '<label class="pz-m-field"><span><input type="checkbox" name="contains[]" value="' . esc_attr( (string) $pz_id ) . '"' . checked( isset( $pz_has[ $pz_name ] ), true, false ) . '> ' . esc_html( $pz_name ) . '</span></label>';
}
$pz_nutrition = '';
$pz_values    = array( 'kcal' => $pz_dish['kcal'], 'protein_g' => $pz_dish['protein'], 'carbs_g' => $pz_dish['carbs'], 'fat_g' => $pz_dish['fat'], 'fibre_g' => $pz_dish['fibre'] );
$pz_labels    = array( 'kcal' => 'Calories (kcal)', 'protein_g' => 'Protein (g)', 'carbs_g' => 'Carbs (g)', 'fat_g' => 'Fat (g)', 'fibre_g' => 'Fibre (g)' );
foreach ( array_keys( MealInput::NUTRITION ) as $pz_field ) {
	$pz_nutrition .= ManageUi::field( $pz_field, $pz_labels[ $pz_field ], '<input type="text" inputmode="numeric" name="' . esc_attr( $pz_field ) . '" value="' . esc_attr( $pz_values[ $pz_field ] > 0 ? (string) $pz_values[ $pz_field ] : '' ) . '">' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped here.
}
$pz_form = '<input type="hidden" name="id" value="' . esc_attr( (string) $pz_dish['id'] ) . '">'
	. ManageUi::field( 'name', __( 'Dish name', 'pazhamei-core' ), '<input type="text" name="name" maxlength="' . (int) MealInput::NAME_MAX . '" required value="' . esc_attr( $pz_dish['name'] ) . '">' ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped here.
	. ManageUi::field( 'description', __( 'Short description (optional)', 'pazhamei-core' ), '<input type="text" name="description" maxlength="' . (int) MealInput::DESCRIPTION_MAX . '" value="' . esc_attr( $pz_dish['description'] ) . '">' ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped here.
	. ManageUi::field( 'slot', __( 'Plate slot', 'pazhamei-core' ), '<select name="slot" required>' . $pz_slot_opts . '</select>' ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped here.
	. '<fieldset class="pz-m-field"><span>' . esc_html__( 'Suitable for', 'pazhamei-core' ) . '</span>' . $pz_types . '</fieldset>'
	. $pz_nutrition
	. '<small class="pz-m-hint">' . esc_html__( 'Nutrition is optional: leave a value empty to hide it from customers.', 'pazhamei-core' ) . '</small>'
	. '<fieldset class="pz-m-field"><span>' . esc_html__( 'Contains (shown to customers, for information only)', 'pazhamei-core' ) . '</span>' . $pz_contains . '</fieldset>'
	. '<div class="pz-m-field"><span>' . esc_html__( 'Photo', 'pazhamei-core' ) . '</span>' . ManageUi::photo( 'photo_id', (int) $pz_dish['image_id'] ) . '</div>' // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built and escaped in ManageUi.
	. '<label class="pz-m-field"><span><input type="checkbox" name="unavailable" value="1"' . checked( ! empty( $pz_dish['unavailable'] ), true, false ) . '> ' . esc_html__( 'Unavailable: this dish can\'t be cooked for now (new drafts leave it out)', 'pazhamei-core' ) . '</span></label>';

$pz_list = array_filter( $pz_meals, static fn( $m ) => '' === $pz_slot_f || $m['slot'] === $pz_slot_f );
?>
<section class="pz-m-card">
	<h2><?php echo esc_html( $pz_dish['id'] ? __( 'Edit dish', 'pazhamei-core' ) : __( 'Add a dish', 'pazhamei-core' ) ); ?></h2>
	<?php echo ManageUi::form( 'manage/menu', 'save_meal', $pz_form, $pz_dish['id'] ? __( 'Save dish', 'pazhamei-core' ) : __( 'Add dish', 'pazhamei-core' ), array( 'class' => 'pz-m-form--wide' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built and escaped above. ?>
	<?php if ( $pz_dish['id'] ) : ?>
		<p><a href="<?php echo esc_url( add_query_arg( 'tab', 'dishes', $pz_base ) ); ?>"><?php esc_html_e( 'Cancel editing', 'pazhamei-core' ); ?></a></p>
	<?php endif; ?>
</section>

<section class="pz-m-card">
	<h2><?php echo esc_html( sprintf( /* translators: %d: number of dishes */ __( 'Dishes (%d)', 'pazhamei-core' ), count( $pz_list ) ) ); ?></h2>
	<form class="pz-m-search" method="get" action="<?php echo esc_url( $pz_base ); ?>">
		<input type="hidden" name="tab" value="dishes">
		<select name="slot" aria-label="<?php esc_attr_e( 'Plate slot', 'pazhamei-core' ); ?>">
			<option value=""><?php esc_html_e( 'All plate slots', 'pazhamei-core' ); ?></option>
			<?php foreach ( MealSlots::ALL as $pz_code => $pz_label ) : ?>
				<option value="<?php echo esc_attr( $pz_code ); ?>" <?php selected( $pz_slot_f, $pz_code ); ?>><?php echo esc_html( $pz_label ); ?></option>
			<?php endforeach; ?>
		</select>
		<button type="submit" class="pz-m-btn"><?php esc_html_e( 'Filter', 'pazhamei-core' ); ?></button>
	</form>
	<?php if ( ! $pz_list ) : ?>
		<p class="pz-m-empty"><?php esc_html_e( 'No dishes yet.', 'pazhamei-core' ); ?></p>
	<?php else : ?>
		<div class="pz-m-scroll">
			<table class="pz-m-table">
				<thead><tr>
					<th><?php esc_html_e( 'Dish', 'pazhamei-core' ); ?></th>
					<th><?php esc_html_e( 'Slot', 'pazhamei-core' ); ?></th>
					<th><?php esc_html_e( 'Suits', 'pazhamei-core' ); ?></th>
					<th><?php esc_html_e( 'kcal', 'pazhamei-core' ); ?></th>
					<th><?php esc_html_e( 'Contains', 'pazhamei-core' ); ?></th>
					<th></th>
				</tr></thead>
				<tbody>
				<?php foreach ( $pz_list as $pz_m ) : ?>
					<tr>
						<td>
							<strong><?php echo esc_html( $pz_m['name'] ); ?></strong>
							<?php echo $pz_m['unavailable'] ? ManageUi::chip( 'Unavailable', 'bad' ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside. ?>
						</td>
						<td><?php echo esc_html( MealSlots::label( $pz_m['slot'] ) ?: '—' ); ?></td>
						<td><?php echo esc_html( $pz_m['types'] ? implode( ', ', array_map( static fn( $t ) => Plans::MEAL_TYPES[ $t ] ?? $t, $pz_m['types'] ) ) : '—' ); ?></td>
						<td><?php echo isset( $pz_missing[ $pz_m['id'] ] ) && in_array( 'calories', $pz_missing[ $pz_m['id'] ], true ) ? ManageUi::chip( 'Missing', 'warn' ) : esc_html( (string) $pz_m['kcal'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside. ?></td>
						<td><?php echo isset( $pz_missing[ $pz_m['id'] ] ) && in_array( 'allergens', $pz_missing[ $pz_m['id'] ], true ) ? ManageUi::chip( 'Missing', 'warn' ) : esc_html( implode( ', ', $pz_m['contains'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside. ?></td>
						<td><a href="<?php echo esc_url( add_query_arg( array( 'tab' => 'dishes', 'dish' => $pz_m['id'] ), $pz_base ) ); ?>"><?php esc_html_e( 'Edit', 'pazhamei-core' ); ?></a></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	<?php endif; ?>
</section>
