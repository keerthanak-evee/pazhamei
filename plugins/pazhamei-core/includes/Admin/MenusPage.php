<?php
/**
 * MenusPage: "Pazhamei → Menus" in wp-admin (the owner only).
 *
 * Dated menus for this week and the next weeks:
 * - "Generate drafts" makes drafts for the next 2 weeks from the weekly
 *   template (the Saturday 10:00 job does the same). Existing menus are
 *   never overwritten.
 * - Each day and meal type shows its dishes and status (Draft / Published);
 *   "Edit" opens that menu's five plate slots.
 * - Publish or unpublish one menu, or a whole week. Customers see published
 *   menus only.
 * - The latest menu changes from the change log.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Admin;

use Pazhamei\Cron\JobStatus;
use Pazhamei\Cron\Scheduler;
use Pazhamei\Domain\Dates;
use Pazhamei\Domain\MealSlots;
use Pazhamei\Domain\MenuBoard;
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
 * Dated menus screen.
 */
final class MenusPage {

	/** Page slug. */
	public const SLUG = 'pazhamei-menus';

	/** Capability: administrators have every pz_* capability. */
	public const CAP = 'pz_manage_menu';

	/** admin-post.php actions. */
	private const GENERATE = 'pz_menus_generate';
	private const SAVE     = 'pz_menus_save_day';
	private const STATUS   = 'pz_menus_status';

	/** Weeks shown: this week and the next three. */
	private const WEEKS_SHOWN = 4;

	/**
	 * Add the hooks.
	 */
	public static function register(): void {
		add_action( 'admin_menu', array( self::class, 'menu' ), 24 );
		add_action( 'admin_post_' . self::GENERATE, array( self::class, 'generate' ) );
		add_action( 'admin_post_' . self::SAVE, array( self::class, 'save_day' ) );
		add_action( 'admin_post_' . self::STATUS, array( self::class, 'set_status' ) );
	}

	/**
	 * Submenu item.
	 */
	public static function menu(): void {
		if ( current_user_can( self::CAP ) ) {
			add_submenu_page( EnquiriesPage::SLUG, 'Menus', 'Menus', self::CAP, self::SLUG, array( self::class, 'render' ) );
		}
	}

	/**
	 * Stop anyone but the owner.
	 */
	public static function require_access(): void {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'Only the owner can use this page.', 'pazhamei-core' ), 403 );
		}
	}

	/**
	 * "Generate drafts" button.
	 */
	public static function generate(): void {
		self::require_access();
		check_admin_referer( self::GENERATE );
		try {
			$made = Engine::live()->menus()->generate_drafts( AdminUi::actor() );
			JobStatus::record( Scheduler::DRAFTS_HOOK, true, $made . ' draft(s), by hand' );
		} catch ( Throwable $error ) {
			AdminUi::back( self::SLUG, array(), '', 'That did not work: ' . $error->getMessage() );
		}
		AdminUi::back( self::SLUG, array(), 0 === $made ? 'Nothing new: every day of the next two weeks already has a menu, or the weekly template is empty.' : $made . ' draft menu(s) made from the weekly template. Check them, then publish.' );
	}

	/**
	 * Save one day's menu.
	 */
	public static function save_day(): void {
		self::require_access();
		check_admin_referer( self::SAVE );
		$date  = AdminUi::post( 'date' );
		$type  = AdminUi::post( 'meal_type' );
		$items = array();
		foreach ( array_keys( MealSlots::ALL ) as $slot ) {
			$items[ $slot ] = (int) AdminUi::post( 'slot_' . $slot );
		}
		$photo = (int) AdminUi::post( 'lunch_photo' ); // 0 = no photo.
		$back = array(
			'date' => $date,
			'type' => $type,
		);
		try {
			$id = Engine::live()->menus()->save_day( $date, $type, $items, AdminUi::actor(), $photo );
			if ( '' !== AdminUi::post( 'publish' ) ) {
				Engine::live()->menus()->publish( array( $id ), AdminUi::actor() );
			}
		} catch ( RuleViolation $violation ) {
			AdminUi::back( self::SLUG, $back, '', $violation->getMessage() );
		} catch ( Throwable $error ) {
			AdminUi::back( self::SLUG, $back, '', 'That did not work: ' . $error->getMessage() );
		}
		AdminUi::back( self::SLUG, array( 'week' => MenuRotation::monday( $date ) ), 'Saved the ' . strtolower( Plans::MEAL_TYPES[ $type ] ?? '' ) . ' menu for ' . Dates::weekday_name( $date ) . ' ' . Dates::display( $date ) . ( '' !== AdminUi::post( 'publish' ) ? ' and published it.' : '.' ) );
	}

	/**
	 * Publish or unpublish one menu or a week.
	 */
	public static function set_status(): void {
		self::require_access();
		check_admin_referer( self::STATUS );
		$publish = 'publish' === AdminUi::post( 'to' );
		$monday  = AdminUi::post( 'week' );
		$ids     = array();
		if ( '' !== AdminUi::post( 'menu_id' ) ) {
			$ids[] = (int) AdminUi::post( 'menu_id' );
		} elseif ( Dates::is_valid( $monday ) ) {
			$ids = array_keys( MenuRepository::menus_between( $monday, Dates::add_days( $monday, 5 ) ) );
		}
		$menus   = Engine::live()->menus();
		$changed = $publish ? $menus->publish( $ids, AdminUi::actor() ) : $menus->unpublish( $ids, AdminUi::actor() );
		AdminUi::back( self::SLUG, Dates::is_valid( $monday ) ? array( 'week' => $monday ) : array(), $changed . ' menu(s) ' . ( $publish ? 'published: customers can see them.' : 'unpublished: customers see “Menu coming soon”.' ) );
	}

	/**
	 * Draw the screen.
	 */
	public static function render(): void {
		self::require_access();
		$date = AdminUi::get( 'date' );
		$type = AdminUi::get( 'type' );
		if ( Dates::is_valid( $date ) && Plans::is_meal_type( $type ) ) {
			self::render_edit( $date, $type );
			return;
		}

		$engine = Engine::live();
		$first  = MenuRotation::monday( $engine->today() );
		$last   = Dates::add_days( $first, 7 * self::WEEKS_SHOWN - 1 );
		$menus  = MenuRepository::menus_between( $first, $last );
		$by_day = array();
		$ids    = array();
		foreach ( $menus as $menu ) {
			$by_day[ $menu['menu_date'] ][ $menu['meal_type'] ] = $menu;
			$ids = array_merge( $ids, array_values( $menu['items'] ) );
		}
		$meals   = MealCatalog::get( $ids );
		$weeks   = MenuService::rotation_weeks();
		$anchor  = MenuService::rotation_anchor();
		$job     = JobStatus::all()[ Scheduler::DRAFTS_HOOK ] ?? null;
		$focus   = AdminUi::get( 'week' );
		?>
		<div class="wrap pz-admin-menus">
			<h1>Menus</h1>
			<?php AdminUi::notices(); ?>
			<p>Customers see <strong>published</strong> menus only, on the Meals page and the Plans page. A day without a published menu shows “Menu coming soon”.</p>

			<div style="display:flex;flex-wrap:wrap;gap:12px;align-items:center;margin:12px 0 20px">
				<?php AdminUi::form_open( self::GENERATE ); ?>
					<button class="button button-primary">Generate drafts for the next 2 weeks</button>
				</form>
				<span class="description">
					From the <a href="<?php echo esc_url( AdminUi::url( MenuTemplatePage::SLUG ) ); ?>">weekly menu</a>. Days that already have a menu are left alone.
					The same runs every Saturday at 10:00 IST<?php echo $job ? esc_html( ' (last run ' . wp_date( 'D j M, H:i', strtotime( (string) $job['at'] . ' Asia/Kolkata' ) ) . ')' ) : ''; ?>.
				</span>
			</div>

			<?php for ( $w = 0; $w < self::WEEKS_SHOWN; $w++ ) : ?>
				<?php
				$monday = Dates::add_days( $first, 7 * $w );
				$label  = 0 === $w ? 'This week' : ( 1 === $w ? 'Next week' : 'Week of ' . Dates::display( $monday ) );
				?>
				<h2 id="<?php echo esc_attr( 'week-' . $monday ); ?>" style="margin-top:28px<?php echo $focus === $monday ? ';scroll-margin-top:40px' : ''; ?>">
					<?php echo esc_html( $label . ': ' . Dates::display( $monday ) . ' – ' . Dates::display( Dates::add_days( $monday, 5 ) ) ); ?>
					<?php if ( $weeks > 1 ) : ?>
						<span class="description">(rotation week <?php echo esc_html( (string) MenuRotation::week_for( $monday, $anchor, $weeks ) ); ?> of <?php echo esc_html( (string) $weeks ); ?>)</span>
					<?php endif; ?>
				</h2>
				<p>
					<?php self::status_button( 'publish', 'Publish this week', array( 'week' => $monday ), 'button' ); ?>
					<?php self::status_button( 'draft', 'Unpublish this week', array( 'week' => $monday ), 'button-link' ); ?>
				</p>
				<table class="widefat striped" style="max-width:1200px">
					<thead><tr><th style="width:9em">Day</th>
						<?php foreach ( Plans::MEAL_TYPES as $label_type ) : ?><th><?php echo esc_html( $label_type ); ?></th><?php endforeach; ?>
					</tr></thead>
					<tbody>
						<?php for ( $d = 0; $d < 6; $d++ ) : ?>
							<?php $day = Dates::add_days( $monday, $d ); ?>
							<tr>
								<th scope="row">
									<strong><?php echo esc_html( Dates::weekday_name( $day ) ); ?></strong> <?php echo esc_html( Dates::display( $day ) ); ?>
									<?php if ( $engine->is_locked( $day ) ) : ?><br><span class="description">Locked (past 8 pm cutoff)</span><?php endif; ?>
									<?php if ( ! $engine->calendar()->is_service_day( $day ) ) : ?><br><span class="description">Holiday</span><?php endif; ?>
								</th>
								<?php foreach ( array_keys( Plans::MEAL_TYPES ) as $code ) : ?>
									<?php $menu = $by_day[ $day ][ $code ] ?? null; ?>
									<td>
										<?php if ( $menu ) : ?>
											<?php echo MenuBoard::PUBLISHED === $menu['status'] ? '<span style="color:#00701a;font-weight:600">Published</span>' : '<span style="color:#996800;font-weight:600">Draft</span>'; ?>
											<ul style="margin:4px 0">
												<?php foreach ( MenuBoard::in_plate_order( $menu['items'] ) as $meal_id ) : ?>
													<li><?php echo esc_html( $meals[ $meal_id ]['name'] ?? '#' . $meal_id . ' (missing)' ); ?><?php echo ! empty( $meals[ $meal_id ]['unavailable'] ) ? ' <strong style="color:#b32d2e">(unavailable)</strong>' : ''; ?></li>
												<?php endforeach; ?>
											</ul>
											<a href="<?php echo esc_url( AdminUi::url( self::SLUG, array( 'date' => $day, 'type' => $code ) ) ); ?>">Edit</a> ·
											<?php self::status_button( MenuBoard::PUBLISHED === $menu['status'] ? 'draft' : 'publish', MenuBoard::PUBLISHED === $menu['status'] ? 'Unpublish' : 'Publish', array( 'menu_id' => $menu['id'], 'week' => $monday ), 'button-link' ); ?>
										<?php else : ?>
											<span class="description">No menu</span> · <a href="<?php echo esc_url( AdminUi::url( self::SLUG, array( 'date' => $day, 'type' => $code ) ) ); ?>">Add</a>
										<?php endif; ?>
									</td>
								<?php endforeach; ?>
							</tr>
						<?php endfor; ?>
					</tbody>
				</table>
			<?php endfor; ?>

			<h2 style="margin-top:32px">Latest menu changes</h2>
			<?php self::render_history( $engine ); ?>
		</div>
		<?php
	}

	/**
	 * Edit one date's menu for a meal type.
	 *
	 * @param string $date 'Y-m-d'.
	 * @param string $type Meal type.
	 */
	private static function render_edit( string $date, string $type ): void {
		$engine = Engine::live();
		$menu   = MenuRepository::find( $date, $type );
		$meals  = MealCatalog::all();
		?>
		<div class="wrap">
			<h1><?php echo esc_html( Plans::MEAL_TYPES[ $type ] . ' menu · ' . Dates::weekday_name( $date ) . ' ' . Dates::display( $date ) ); ?></h1>
			<?php AdminUi::notices(); ?>
			<p><a href="<?php echo esc_url( AdminUi::url( self::SLUG ) ); ?>">← All menus</a></p>
			<p>
				Status: <strong><?php echo esc_html( $menu ? ( MenuBoard::PUBLISHED === $menu['status'] ? 'Published (customers see it)' : 'Draft (customers don’t see it)' ) : 'No menu yet' ); ?></strong>
			</p>
			<?php if ( $engine->is_locked( $date ) ) : ?>
				<div class="notice notice-warning inline"><p>This day is past its 8 pm cutoff: the kitchen’s orders are fixed. Changing the menu only changes what customers read.</p></div>
			<?php endif; ?>
			<?php AdminUi::form_open( self::SAVE, array( 'date' => $date, 'meal_type' => $type ) ); ?>
				<table class="form-table" role="presentation">
					<?php foreach ( MealSlots::ALL as $slot => $label ) : ?>
						<tr>
							<th scope="row"><label for="<?php echo esc_attr( 'pz-slot-' . $slot ); ?>"><?php echo esc_html( $label ); ?></label></th>
							<td><?php self::meal_select( 'slot_' . $slot, 'pz-slot-' . $slot, $meals, $slot, $type, (int) ( $menu['items'][ $slot ] ?? 0 ) ); ?></td>
						</tr>
					<?php endforeach; ?>
					<tr>
						<th scope="row">Lunch photo</th>
						<td>
							<?php AdminUi::photo_field( 'lunch_photo', (int) ( $menu['photo_id'] ?? 0 ), 96 ); ?>
							<p class="description">The photo of this day’s filled tray, shown to customers on the Meals page. Empty = the photo from the weekly menu, then a sample tray.</p>
						</td>
					</tr>
				</table>
				<p>
					<button class="button button-primary">Save</button>
					<?php if ( ! $menu || MenuBoard::PUBLISHED !== $menu['status'] ) : ?>
						<button class="button" name="publish" value="1">Save and publish</button>
					<?php endif; ?>
				</p>
			</form>
		</div>
		<?php
	}

	/**
	 * A select of the meals that fit a slot and meal type.
	 *
	 * @param string                           $name     Field name.
	 * @param string                           $id       Field ID.
	 * @param array<int, array<string, mixed>> $meals    All meals.
	 * @param string                           $slot     Slot.
	 * @param string                           $type     Meal type.
	 * @param int                              $selected Chosen meal ID.
	 */
	public static function meal_select( string $name, string $id, array $meals, string $slot, string $type, int $selected ): void {
		echo '<select name="' . esc_attr( $name ) . '" id="' . esc_attr( $id ) . '">';
		echo '<option value="0">— None —</option>';
		foreach ( $meals as $meal ) {
			$fits = $meal['slot'] === $slot && in_array( $type, $meal['types'], true );
			if ( ! $fits && $meal['id'] !== $selected ) {
				continue;
			}
			$note = $meal['unavailable'] ? ' (unavailable)' : ( $fits ? '' : ' (does not fit: change it)' );
			echo '<option value="' . esc_attr( (string) $meal['id'] ) . '"' . selected( $selected, $meal['id'], false ) . '>' . esc_html( $meal['name'] . $note ) . '</option>';
		}
		echo '</select>';
	}

	/**
	 * A small publish/unpublish form button.
	 *
	 * @param string               $to     'publish' or 'draft'.
	 * @param string               $label  Button text.
	 * @param array<string, mixed> $hidden Hidden fields.
	 * @param string               $class  Button class.
	 */
	private static function status_button( string $to, string $label, array $hidden, string $class ): void {
		AdminUi::form_open( self::STATUS, array_merge( array( 'to' => $to ), $hidden ), 'pz-inline-form' );
		echo '<button class="button ' . esc_attr( $class ) . '" style="vertical-align:baseline">' . esc_html( $label ) . '</button></form>';
		echo '<style>.pz-inline-form{display:inline}</style>';
	}

	/**
	 * The latest menu and template changes from the change log.
	 *
	 * @param Engine $engine Engine.
	 */
	private static function render_history( Engine $engine ): void {
		$rows = array_slice(
			array_values(
				array_filter(
					$engine->stores->change_log->latest( 300 ),
					static fn( $r ) => in_array( $r['entity_type'] ?? '', array( 'menu', 'menu_template' ), true )
				)
			),
			0,
			15
		);
		if ( ! $rows ) {
			echo '<p class="description">No menu changes yet.</p>';
			return;
		}
		echo '<table class="widefat striped" style="max-width:1200px"><thead><tr><th>When</th><th>What</th><th>Details</th><th>Who</th></tr></thead><tbody>';
		foreach ( $rows as $row ) {
			$new = json_decode( (string) ( $row['new_json'] ?? '' ), true );
			$bit = is_array( $new ) ? implode( ', ', array_filter( array( $new['date'] ?? '', Plans::MEAL_TYPES[ $new['meal_type'] ?? '' ] ?? '', isset( $new['cells'] ) ? $new['cells'] . ' cells' : '' ) ) ) : '';
			echo '<tr><td>' . esc_html( wp_date( 'D j M, H:i', strtotime( (string) $row['created_at'] . ' Asia/Kolkata' ) ) ) . '</td><td>' . esc_html( str_replace( '_', ' ', (string) $row['action'] ) ) . ' #' . esc_html( (string) $row['entity_id'] ) . '</td><td>' . esc_html( $bit ) . '</td><td>' . esc_html( AdminUi::name( (int) $row['actor_id'] ) ) . '</td></tr>';
		}
		echo '</tbody></table>';
	}
}
