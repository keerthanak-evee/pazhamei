<?php
/**
 * MenuTemplatePage: "Pazhamei → Weekly menu" in wp-admin (the owner only).
 *
 * The template the drafts are made from: for each rotation week (1 to the
 * `menu_rotation_weeks` setting), Monday to Saturday × Veg / Non-Veg /
 * Mixed × the five plate slots. Each cell holds one meal; a cell only
 * offers meals in that slot that are marked suitable for that meal type.
 * "Copy week" copies a whole rotation week over another.
 *
 * Changing the template never changes menus that already exist; it is used
 * the next time drafts are generated.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Admin;

use Pazhamei\Domain\MealSlots;
use Pazhamei\Domain\MenuRotation;
use Pazhamei\Domain\Plans;
use Pazhamei\Domain\RuleViolation;
use Pazhamei\Repositories\MenuRepository;
use Pazhamei\Services\Engine;
use Pazhamei\Services\MealCatalog;
use Pazhamei\Services\MenuService;
use Throwable;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Weekly template screen.
 */
final class MenuTemplatePage {

	/** Page slug. */
	public const SLUG = 'pazhamei-menu-template';

	/** admin-post.php actions. */
	private const SAVE = 'pz_template_save';
	private const COPY = 'pz_template_copy';

	/** Weekday number => name. */
	private const WEEKDAYS = array(
		1 => 'Monday',
		2 => 'Tuesday',
		3 => 'Wednesday',
		4 => 'Thursday',
		5 => 'Friday',
		6 => 'Saturday',
	);

	/**
	 * Add the hooks.
	 */
	public static function register(): void {
		add_action( 'admin_menu', array( self::class, 'menu' ), 25 );
		add_action( 'admin_post_' . self::SAVE, array( self::class, 'save' ) );
		add_action( 'admin_post_' . self::COPY, array( self::class, 'copy' ) );
	}

	/**
	 * Submenu item.
	 */
	public static function menu(): void {
		if ( current_user_can( MenusPage::CAP ) ) {
			add_submenu_page( EnquiriesPage::SLUG, 'Weekly menu', 'Weekly menu', MenusPage::CAP, self::SLUG, array( self::class, 'render' ) );
		}
	}

	/**
	 * Save one rotation week.
	 */
	public static function save(): void {
		MenusPage::require_access();
		check_admin_referer( self::SAVE );
		$week = MenuRotation::clamp_weeks( AdminUi::post( 'week' ) );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput -- Nonce checked above; every value is cast to int below and checked by MenuService.
		$raw  = isset( $_POST['cell'] ) && is_array( $_POST['cell'] ) ? wp_unslash( $_POST['cell'] ) : array();
		$photos = array();
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput -- Nonce checked above; every value is cast to int and checked by MenuService.
		$raw_photos = isset( $_POST['photo'] ) && is_array( $_POST['photo'] ) ? wp_unslash( $_POST['photo'] ) : array();
		foreach ( (array) $raw_photos as $weekday => $types ) {
			foreach ( (array) $types as $type => $photo ) {
				$photos[ (int) $weekday ][ strtoupper( sanitize_key( (string) $type ) ) ] = absint( $photo );
			}
		}
		$grid = array();
		foreach ( (array) $raw as $weekday => $types ) {
			foreach ( (array) $types as $type => $slots ) {
				foreach ( (array) $slots as $slot => $meal ) {
					// Field names use lower-case meal types ("veg"); MenuService checks every value.
					$grid[ (int) $weekday ][ strtoupper( sanitize_key( (string) $type ) ) ][ sanitize_key( (string) $slot ) ] = absint( $meal );
				}
			}
		}
		try {
			$saved = Engine::live()->menus()->save_template_week( $week, $grid, AdminUi::actor(), $photos );
		} catch ( RuleViolation $violation ) {
			AdminUi::back( self::SLUG, array( 'week' => $week ), '', $violation->getMessage() . ' Nothing was saved.' );
		} catch ( Throwable $error ) {
			AdminUi::back( self::SLUG, array( 'week' => $week ), '', 'That did not work: ' . $error->getMessage() );
		}
		AdminUi::back( self::SLUG, array( 'week' => $week ), 'Week ' . $week . ' saved (' . $saved . ' dishes). New drafts will use it; existing menus are unchanged.' );
	}

	/**
	 * Copy one rotation week over another.
	 */
	public static function copy(): void {
		MenusPage::require_access();
		check_admin_referer( self::COPY );
		$from = (int) AdminUi::post( 'from' );
		$to   = (int) AdminUi::post( 'to' );
		try {
			$count = Engine::live()->menus()->copy_template_week( $from, $to, AdminUi::actor() );
		} catch ( RuleViolation $violation ) {
			AdminUi::back( self::SLUG, array( 'week' => $to ), '', $violation->getMessage() );
		}
		AdminUi::back( self::SLUG, array( 'week' => $to ), 'Copied week ' . $from . ' to week ' . $to . ' (' . $count . ' dishes). Week ' . $to . '’s old dishes were replaced.' );
	}

	/**
	 * Draw the screen.
	 */
	public static function render(): void {
		MenusPage::require_access();
		$weeks = MenuService::rotation_weeks();
		$week  = min( $weeks, MenuRotation::clamp_weeks( AdminUi::get( 'week' ) ?: 1 ) );
		$meals = MealCatalog::all();
		$photos = MenuRepository::template_photos()[ $week ] ?? array();
		$cells  = array();
		foreach ( MenuRepository::template_cells( $week ) as $cell ) {
			$cells[ $cell['weekday'] ][ $cell['meal_type'] ][ $cell['slot'] ] = $cell['meal_id'];
		}
		?>
		<div class="wrap">
			<h1>Weekly menu</h1>
			<?php AdminUi::notices(); ?>
			<p>
				The dishes for each day, used when <a href="<?php echo esc_url( AdminUi::url( MenusPage::SLUG ) ); ?>">drafts are generated</a>.
				The menu rotates over <strong><?php echo esc_html( (string) $weeks ); ?> week<?php echo 1 === $weeks ? '' : 's'; ?></strong>
				(change it in <a href="<?php echo esc_url( AdminUi::url( SettingsPage::SLUG ) ); ?>">Settings</a>).
				The lunch photo is the filled tray for that day; it is copied into the drafts made from this week (change it later on a single date under Menus), and shown on dates whose menu has no photo of its own.
				Each box only lists dishes in that plate slot that are marked suitable for that meal type; add or change dishes under <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=' . MealPostType::TYPE ) ); ?>">Meals</a>.
			</p>

			<?php if ( $weeks > 1 ) : ?>
				<nav class="nav-tab-wrapper">
					<?php for ( $w = 1; $w <= $weeks; $w++ ) : ?>
						<a class="nav-tab<?php echo $w === $week ? ' nav-tab-active' : ''; ?>" href="<?php echo esc_url( AdminUi::url( self::SLUG, array( 'week' => $w ) ) ); ?>">Week <?php echo esc_html( (string) $w ); ?></a>
					<?php endfor; ?>
				</nav>
				<?php AdminUi::form_open( self::COPY, array(), 'pz-copy-week' ); ?>
					<p style="margin:12px 0">
						<label>Copy week <select name="from"><?php for ( $w = 1; $w <= $weeks; $w++ ) : ?><option value="<?php echo esc_attr( (string) $w ); ?>"<?php selected( $w, $week ); ?>><?php echo esc_html( (string) $w ); ?></option><?php endfor; ?></select></label>
						<label>to week <select name="to"><?php for ( $w = 1; $w <= $weeks; $w++ ) : ?><option value="<?php echo esc_attr( (string) $w ); ?>"<?php selected( $w, $week === $weeks ? 1 : $week + 1 ); ?>><?php echo esc_html( (string) $w ); ?></option><?php endfor; ?></select></label>
						<button class="button" onclick="return confirm('Replace every dish in the target week?');">Copy week</button>
					</p>
				</form>
			<?php endif; ?>

			<?php AdminUi::form_open( self::SAVE, array( 'week' => $week ) ); ?>
				<?php foreach ( Plans::MEAL_TYPES as $code => $label ) : ?>
					<h2><?php echo esc_html( $label ); ?><?php echo $weeks > 1 ? esc_html( ' · week ' . $week ) : ''; ?></h2>
					<div style="overflow-x:auto">
						<table class="widefat striped" style="min-width:900px">
							<thead><tr><th style="width:8em">Day</th>
								<?php foreach ( MealSlots::ALL as $slot_label ) : ?><th><?php echo esc_html( $slot_label ); ?></th><?php endforeach; ?>
								<th>Lunch photo</th>
							</tr></thead>
							<tbody>
								<?php foreach ( self::WEEKDAYS as $weekday => $day_name ) : ?>
									<tr>
										<th scope="row"><?php echo esc_html( $day_name ); ?></th>
										<?php foreach ( array_keys( MealSlots::ALL ) as $slot ) : ?>
											<td>
												<?php
												$field = 'cell[' . $weekday . '][' . strtolower( $code ) . '][' . $slot . ']';
												MenusPage::meal_select( $field, 'pz-' . $weekday . '-' . strtolower( $code ) . '-' . $slot, $meals, $slot, $code, (int) ( $cells[ $weekday ][ $code ][ $slot ] ?? 0 ) );
												?>
											</td>
										<?php endforeach; ?>
										<td><?php AdminUi::photo_field( 'photo[' . $weekday . '][' . strtolower( $code ) . ']', (int) ( $photos[ $weekday ][ $code ] ?? 0 ), 56 ); ?></td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>
				<?php endforeach; ?>
				<p><button class="button button-primary button-large">Save week <?php echo esc_html( (string) $week ); ?></button></p>
			</form>
		</div>
		<?php
	}
}
