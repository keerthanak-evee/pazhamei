<?php
/**
 * HolidaysPage: "Pazhamei → Holidays" in wp-admin (the owner only).
 *
 * Add or remove kitchen-closed dates. Before saving, "Preview" shows the
 * impact ("N customers affected, end dates move by one service day"). Saving
 * runs reflow for every affected customer (HolidayService) and sends the
 * holiday email. A date that is already locked needs a warning and a ticked
 * confirmation, because its lunches are already with the kitchen.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Admin;

use Pazhamei\Domain\Dates;
use Pazhamei\Domain\RuleViolation;
use Pazhamei\Services\Engine;
use Pazhamei\Services\HolidayImpact;
use Throwable;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Holidays screen.
 */
final class HolidaysPage {

	/** Page slug. */
	public const SLUG = 'pazhamei-holidays';

	/** admin-post.php actions. */
	private const ADD    = 'pz_holiday_add';
	private const REMOVE = 'pz_holiday_remove';

	/**
	 * Add the hooks.
	 */
	public static function register(): void {
		add_action( 'admin_menu', array( self::class, 'menu' ), 23 );
		add_action( 'admin_post_' . self::ADD, array( self::class, 'add' ) );
		add_action( 'admin_post_' . self::REMOVE, array( self::class, 'remove' ) );
	}

	/**
	 * Submenu item.
	 */
	public static function menu(): void {
		if ( AdminUi::allowed() ) {
			add_submenu_page( EnquiriesPage::SLUG, 'Holidays', 'Holidays', AdminUi::CAP, self::SLUG, array( self::class, 'render' ) );
		}
	}

	/**
	 * Save a holiday.
	 */
	public static function add(): void {
		AdminUi::require_access();
		check_admin_referer( self::ADD );

		$date  = AdminUi::post( 'date' );
		$label = AdminUi::post( 'label' );
		try {
			Engine::live()->holidays()->add( $date, $label, AdminUi::actor(), '' !== AdminUi::post( 'confirm_locked' ) );
		} catch ( RuleViolation $violation ) {
			AdminUi::back( self::SLUG, array( 'date' => $date, 'label' => $label ), '', $violation->getMessage() );
		} catch ( Throwable $error ) {
			AdminUi::back( self::SLUG, array(), '', 'That did not work: ' . $error->getMessage() );
		}
		AdminUi::back( self::SLUG, array(), 'Holiday saved for ' . Dates::display( $date ) . '. End dates were recalculated and customers are being emailed.' );
	}

	/**
	 * Remove a holiday.
	 */
	public static function remove(): void {
		AdminUi::require_access();
		check_admin_referer( self::REMOVE );

		$date = AdminUi::post( 'date' );
		try {
			Engine::live()->holidays()->remove( $date, AdminUi::actor() );
		} catch ( RuleViolation $violation ) {
			AdminUi::back( self::SLUG, array(), '', $violation->getMessage() );
		}
		AdminUi::back( self::SLUG, array(), 'Holiday removed for ' . Dates::display( $date ) . '.' );
	}

	/**
	 * Draw the screen.
	 */
	public static function render(): void {
		AdminUi::require_access();
		$engine  = Engine::live();
		$date    = AdminUi::get( 'date' );
		$label   = AdminUi::get( 'label' );
		$preview = '' !== AdminUi::get( 'preview' ) && '' !== $date ? HolidayImpact::preview( $engine, $date ) : null;
		$upcoming = $engine->stores->holidays->list_from( $engine->today() );
		?>
		<div class="wrap">
			<h1>Holidays</h1>
			<?php AdminUi::notices(); ?>
			<p>Days the kitchen is closed (Sundays are always closed). Adding a holiday moves every affected customer's end date by one service day and emails them.</p>

			<form method="get" style="margin:12px 0">
				<input type="hidden" name="page" value="<?php echo esc_attr( self::SLUG ); ?>">
				<input type="hidden" name="preview" value="1">
				<label>Date <input type="date" name="date" value="<?php echo esc_attr( $date ); ?>" required></label>
				<label>Name <input type="text" name="label" value="<?php echo esc_attr( $label ); ?>" placeholder="e.g. Pongal" size="24"></label>
				<button class="button">Preview the impact</button>
			</form>

			<?php if ( $preview ) : ?>
				<div class="notice notice-info inline"><p>
					<?php if ( ! $preview['valid'] ) : ?>
						<strong><?php echo esc_html( $preview['error'] ); ?></strong>
					<?php else : ?>
						<strong><?php echo esc_html( Dates::weekday_name( $date ) . ' ' . Dates::display( $date ) ); ?>:</strong> <?php echo esc_html( $preview['message'] ); ?>
						<?php if ( $preview['sunday'] ) : ?><br>This is a Sunday: the kitchen is closed anyway, so nobody is affected.<?php endif; ?>
						<?php if ( $preview['already_holiday'] ) : ?><br>This date is already a holiday.<?php endif; ?>
					<?php endif; ?>
				</p></div>

				<?php if ( $preview['valid'] && ! $preview['already_holiday'] && ! $preview['sunday'] ) : ?>
					<?php AdminUi::form_open( self::ADD, array( 'date' => $date, 'label' => $label ) ); ?>
						<?php if ( $preview['locked'] ) : ?>
							<div class="notice notice-warning inline"><p><strong>This date is already locked.</strong> Its lunches are with the kitchen. Saving cancels those lunches and their kitchen orders, gives the meals back and moves every end date.
							<br><label><input type="checkbox" name="confirm_locked" value="1" required> I understand: cancel the locked lunches for this date.</label></p></div>
						<?php endif; ?>
						<button class="button button-primary">Save the holiday</button>
					</form>
				<?php endif; ?>
			<?php endif; ?>

			<h2>Upcoming holidays</h2>
			<table class="widefat striped" style="max-width:640px">
				<thead><tr><th>Date</th><th>Name</th><th></th></tr></thead>
				<tbody>
				<?php foreach ( $upcoming as $holiday ) : ?>
					<tr>
						<td><?php echo esc_html( Dates::weekday_name( $holiday['holiday_date'] ) . ' ' . Dates::display( $holiday['holiday_date'] ) ); ?></td>
						<td><?php echo esc_html( $holiday['label'] ); ?></td>
						<td>
							<?php if ( $engine->is_locked( $holiday['holiday_date'] ) ) : ?>
								<small>Locked: can't be removed</small>
							<?php else : ?>
								<?php AdminUi::form_open( self::REMOVE, array( 'date' => $holiday['holiday_date'] ) ); ?><button class="button">Remove</button></form>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
				<?php if ( ! $upcoming ) : ?>
					<tr><td colspan="3">No upcoming holidays.</td></tr>
				<?php endif; ?>
				</tbody>
			</table>
		</div>
		<?php
	}
}
