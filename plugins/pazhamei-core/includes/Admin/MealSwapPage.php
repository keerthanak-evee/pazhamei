<?php
/**
 * MealSwapPage: "Pazhamei → Replace a meal" in wp-admin (the owner only).
 *
 * For a meal that can't be cooked (usually one just marked Unavailable):
 * 1. pick the meal: every future menu that uses it is listed, with a
 *    warning for published menus (customers can see them) and locked days
 *    (past the 8 pm cutoff; not ticked by default);
 * 2. pick a replacement in the same plate slot (only suitable meals are
 *    offered), tick the menus to change, and swap. Each change is logged.
 *
 * Rules: Domain\MealSwap. Action: Services\MenuService::swap().
 *
 * @package Pazhamei
 */

namespace Pazhamei\Admin;

use Pazhamei\Domain\Dates;
use Pazhamei\Domain\MealSlots;
use Pazhamei\Domain\MealSwap;
use Pazhamei\Domain\Plans;
use Pazhamei\Domain\RuleViolation;
use Pazhamei\Repositories\MenuRepository;
use Pazhamei\Services\Engine;
use Pazhamei\Services\MealCatalog;
use Throwable;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Unavailable-meal helper.
 */
final class MealSwapPage {

	/** Page slug. */
	public const SLUG = 'pazhamei-meal-swap';

	/** admin-post.php action. */
	private const SWAP = 'pz_meal_swap';

	/**
	 * Add the hooks.
	 */
	public static function register(): void {
		add_action( 'admin_menu', array( self::class, 'menu' ), 26 );
		add_action( 'admin_post_' . self::SWAP, array( self::class, 'swap' ) );
	}

	/**
	 * Submenu item.
	 */
	public static function menu(): void {
		if ( current_user_can( MenusPage::CAP ) ) {
			add_submenu_page( EnquiriesPage::SLUG, 'Replace a meal', 'Replace a meal', MenusPage::CAP, self::SLUG, array( self::class, 'render' ) );
		}
	}

	/**
	 * Do the swap.
	 */
	public static function swap(): void {
		MenusPage::require_access();
		check_admin_referer( self::SWAP );
		$meal        = (int) AdminUi::post( 'meal' );
		$replacement = (int) AdminUi::post( 'replacement' );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce checked above; cast to int.
		$menus = isset( $_POST['menus'] ) && is_array( $_POST['menus'] ) ? array_map( 'absint', wp_unslash( $_POST['menus'] ) ) : array();
		$back  = array(
			'meal'        => $meal,
			'replacement' => $replacement,
		);
		try {
			$changed = Engine::live()->menus()->swap( $meal, $replacement, $menus, AdminUi::actor() );
		} catch ( RuleViolation $violation ) {
			AdminUi::back( self::SLUG, $back, '', $violation->getMessage() );
		} catch ( Throwable $error ) {
			AdminUi::back( self::SLUG, $back, '', 'That did not work: ' . $error->getMessage() );
		}
		AdminUi::back( self::SLUG, array( 'meal' => $meal ), $changed . ' menu(s) changed. Published ones show the new dish to customers straight away.' );
	}

	/**
	 * Draw the screen.
	 */
	public static function render(): void {
		MenusPage::require_access();
		$engine      = Engine::live();
		$meals       = MealCatalog::all();
		$meal_id     = (int) AdminUi::get( 'meal' );
		$replacement = (int) AdminUi::get( 'replacement' );
		$meal        = $meals[ $meal_id ] ?? null;
		?>
		<div class="wrap">
			<h1>Replace a meal</h1>
			<?php AdminUi::notices(); ?>
			<p>When a dish can’t be cooked, swap it for another dish in the same plate slot on the menus that use it. Mark the dish <strong>Unavailable</strong> on its Meals page so new drafts leave it out.</p>

			<form method="get" style="margin:16px 0">
				<input type="hidden" name="page" value="<?php echo esc_attr( self::SLUG ); ?>">
				<label for="pz-swap-meal"><strong>Meal to replace</strong></label>
				<select name="meal" id="pz-swap-meal">
					<option value="0">— Choose —</option>
					<?php foreach ( $meals as $option ) : ?>
						<option value="<?php echo esc_attr( (string) $option['id'] ); ?>"<?php selected( $meal_id, $option['id'] ); ?>><?php echo esc_html( $option['name'] . ' (' . ( MealSlots::label( $option['slot'] ) ?: 'no slot' ) . ')' . ( $option['unavailable'] ? ' · unavailable' : '' ) ); ?></option>
					<?php endforeach; ?>
				</select>
				<button class="button">Show the menus that use it</button>
			</form>

			<?php
			if ( ! $meal ) {
				echo '</div>';
				return;
			}
			$list = MealSwap::candidates( MenuRepository::uses_of_meal( $meal_id, $engine->today(), $replacement ), $engine->today(), $engine->first_unlocked() );
			if ( ! $list ) {
				echo '<p>No menu from today on uses <strong>' . esc_html( $meal['name'] ) . '</strong>. Nothing to replace.</p></div>';
				return;
			}
			$types   = array_unique( array_column( $list, 'meal_type' ) );
			$options = array_filter(
				$meals,
				static fn( $m ) => $m['id'] !== $meal_id && $m['slot'] === $meal['slot'] && ! $m['unavailable'] && ! array_diff( $types, $m['types'] )
			);
			?>
			<?php AdminUi::form_open( self::SWAP, array( 'meal' => $meal_id ) ); ?>
				<p>
					<label for="pz-swap-new"><strong>Replace <?php echo esc_html( $meal['name'] ); ?> with</strong></label>
					<select name="replacement" id="pz-swap-new" required>
						<option value="">— Choose —</option>
						<?php foreach ( $options as $option ) : ?>
							<option value="<?php echo esc_attr( (string) $option['id'] ); ?>"<?php selected( $replacement, $option['id'] ); ?>><?php echo esc_html( $option['name'] ); ?></option>
						<?php endforeach; ?>
					</select>
					<?php if ( ! $options ) : ?>
						<span class="description">No other available <?php echo esc_html( strtolower( MealSlots::label( $meal['slot'] ) ) ); ?> dish suits <?php echo esc_html( implode( ', ', array_map( static fn( $t ) => Plans::MEAL_TYPES[ $t ], $types ) ) ); ?>. Add one under Meals first.</span>
					<?php endif; ?>
				</p>
				<table class="widefat striped" style="max-width:900px">
					<thead><tr><th style="width:3em">Change</th><th>Date</th><th>Meal type</th><th>Warnings</th></tr></thead>
					<tbody>
						<?php foreach ( $list as $row ) : ?>
							<tr>
								<td><input type="checkbox" name="menus[]" value="<?php echo esc_attr( (string) $row['menu_id'] ); ?>" <?php checked( $row['ticked'] ); ?> <?php disabled( '' !== $row['skip'] ); ?> aria-label="<?php echo esc_attr( 'Change ' . $row['date'] . ' ' . $row['meal_type'] ); ?>"></td>
								<td><?php echo esc_html( Dates::weekday_name( $row['date'] ) . ' ' . Dates::display( $row['date'] ) ); ?></td>
								<td><?php echo esc_html( Plans::MEAL_TYPES[ $row['meal_type'] ] ?? $row['meal_type'] ); ?></td>
								<td>
									<?php
									$warnings = array();
									if ( $row['published'] ) {
										$warnings[] = 'Published: customers can see this menu';
									}
									if ( $row['locked'] ) {
										$warnings[] = 'Locked: past the 8 pm cutoff, the kitchen’s orders are fixed';
									}
									if ( '' !== $row['skip'] ) {
										$warnings[] = $row['skip'];
									}
									echo $warnings ? '<strong style="color:#996800">' . esc_html( implode( ' · ', $warnings ) ) . '</strong>' : '<span class="description">Draft</span>';
									?>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
				<p><button class="button button-primary"<?php disabled( ! $options ); ?>>Replace on the ticked menus</button></p>
			</form>
		</div>
		<?php
	}
}
