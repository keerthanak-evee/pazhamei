<?php
/**
 * Replace a meal tab: when a dish can't be cooked, swap it for another dish in
 * the same plate slot on the menus that use it, from today on. Published and
 * locked menus are marked. Mark the dish Unavailable on the Dishes tab so new
 * drafts leave it out. Services\MenuService::swap checks the replacement.
 *
 * Variables: $pz_engine, $pz_base.
 *
 * @package Pazhamei
 */

use Pazhamei\Domain\Dates;
use Pazhamei\Domain\MealSlots;
use Pazhamei\Domain\MealSwap;
use Pazhamei\Domain\Plans;
use Pazhamei\Manage\ManageUi;
use Pazhamei\Repositories\MenuRepository;
use Pazhamei\Services\MealCatalog;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only picks which dish to show.
$pz_meal_id = isset( $_GET['meal'] ) ? absint( wp_unslash( $_GET['meal'] ) ) : 0;
$pz_meals   = MealCatalog::all();
$pz_meal    = $pz_meals[ $pz_meal_id ] ?? null;
?>
<section class="pz-m-card">
	<h2><?php esc_html_e( 'Replace a meal', 'pazhamei-core' ); ?></h2>
	<p class="pz-m-intro"><?php esc_html_e( 'When a dish can\'t be cooked, swap it for another dish in the same plate slot on the menus that use it. Mark the dish Unavailable on the Dishes tab so new drafts leave it out.', 'pazhamei-core' ); ?></p>
	<form class="pz-m-search" method="get" action="<?php echo esc_url( $pz_base ); ?>">
		<input type="hidden" name="tab" value="swap">
		<select name="meal" aria-label="<?php esc_attr_e( 'Meal to replace', 'pazhamei-core' ); ?>">
			<option value=""><?php esc_html_e( 'Choose the dish to replace', 'pazhamei-core' ); ?></option>
			<?php foreach ( $pz_meals as $pz_option ) : ?>
				<option value="<?php echo esc_attr( (string) $pz_option['id'] ); ?>" <?php selected( $pz_meal_id, $pz_option['id'] ); ?>><?php echo esc_html( $pz_option['name'] . ' (' . ( MealSlots::label( $pz_option['slot'] ) ?: 'no slot' ) . ')' . ( $pz_option['unavailable'] ? ' · unavailable' : '' ) ); ?></option>
			<?php endforeach; ?>
		</select>
		<button type="submit" class="pz-m-btn"><?php esc_html_e( 'Show the menus that use it', 'pazhamei-core' ); ?></button>
	</form>
</section>

<?php
if ( ! $pz_meal ) {
	return;
}
$pz_list = MealSwap::candidates( MenuRepository::uses_of_meal( $pz_meal_id, $pz_engine->today(), 0 ), $pz_engine->today(), $pz_engine->first_unlocked() );
if ( ! $pz_list ) {
	echo '<section class="pz-m-card"><p class="pz-m-empty">' . esc_html( sprintf( /* translators: %s: dish name */ __( 'No menu from today on uses %s. Nothing to replace.', 'pazhamei-core' ), $pz_meal['name'] ) ) . '</p></section>';
	return;
}
$pz_types   = array_unique( array_column( $pz_list, 'meal_type' ) );
$pz_choices = array_filter( $pz_meals, static fn( $m ) => $m['id'] !== $pz_meal_id && $m['slot'] === $pz_meal['slot'] && ! $m['unavailable'] && ! array_diff( $pz_types, $m['types'] ) );

$pz_options = '<option value="">' . esc_html__( 'Choose the replacement', 'pazhamei-core' ) . '</option>';
foreach ( $pz_choices as $pz_option ) {
	$pz_options .= '<option value="' . esc_attr( (string) $pz_option['id'] ) . '">' . esc_html( $pz_option['name'] ) . '</option>';
}
$pz_rows = '';
foreach ( $pz_list as $pz_row ) {
	$pz_warn = array();
	if ( $pz_row['published'] ) {
		$pz_warn[] = 'Published: customers can see this menu';
	}
	if ( $pz_row['locked'] ) {
		$pz_warn[] = 'Locked: past the cut-off, the kitchen\'s orders are fixed';
	}
	if ( '' !== $pz_row['skip'] ) {
		$pz_warn[] = $pz_row['skip'];
	}
	$pz_rows .= '<tr><td><input type="checkbox" name="menus[]" value="' . esc_attr( (string) $pz_row['menu_id'] ) . '"' . checked( $pz_row['ticked'], true, false ) . disabled( '' !== $pz_row['skip'], true, false ) . ' aria-label="' . esc_attr( 'Change ' . $pz_row['date'] ) . '"></td>'
		. '<td>' . esc_html( Dates::weekday_name( $pz_row['date'] ) . ' ' . Dates::display( $pz_row['date'] ) ) . '</td>'
		. '<td>' . esc_html( Plans::MEAL_TYPES[ $pz_row['meal_type'] ] ?? $pz_row['meal_type'] ) . '</td>'
		. '<td>' . ( $pz_warn ? esc_html( implode( ' · ', $pz_warn ) ) : esc_html__( 'Draft', 'pazhamei-core' ) ) . '</td></tr>';
}
$pz_form = '<input type="hidden" name="meal_id" value="' . esc_attr( (string) $pz_meal_id ) . '">'
	. ManageUi::field( 'replacement_id', sprintf( /* translators: %s: dish name */ __( 'Replace %s with', 'pazhamei-core' ), $pz_meal['name'] ), '<select name="replacement_id" required>' . $pz_options . '</select>' ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped here.
	. ( $pz_choices ? '' : '<small class="pz-m-hint">' . esc_html( sprintf( /* translators: 1: plate slot, 2: meal types */ __( 'No other available %1$s dish suits %2$s. Add one on the Dishes tab first.', 'pazhamei-core' ), strtolower( MealSlots::label( $pz_meal['slot'] ) ), implode( ', ', array_map( static fn( $t ) => Plans::MEAL_TYPES[ $t ], $pz_types ) ) ) ) . '</small>' )
	. '<div class="pz-m-scroll"><table class="pz-m-table"><thead><tr><th>' . esc_html__( 'Change', 'pazhamei-core' ) . '</th><th>' . esc_html__( 'Date', 'pazhamei-core' ) . '</th><th>' . esc_html__( 'Meal type', 'pazhamei-core' ) . '</th><th>' . esc_html__( 'Notes', 'pazhamei-core' ) . '</th></tr></thead><tbody>' . $pz_rows . '</tbody></table></div>';
?>
<section class="pz-m-card">
	<?php echo ManageUi::form( 'manage/menu', 'swap', $pz_form, __( 'Replace on the ticked menus', 'pazhamei-core' ), array( 'class' => 'pz-m-form--wide', 'confirm' => __( 'Replace this dish on the ticked menus? Published menus change for customers straight away.', 'pazhamei-core' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built and escaped above. ?>
</section>
