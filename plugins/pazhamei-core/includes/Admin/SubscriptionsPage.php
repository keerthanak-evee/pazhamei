<?php
/**
 * SubscriptionsPage: "Pazhamei → Subscriptions" in wp-admin (the owner only).
 *
 * - The list of every pack, with filters (status, meal type, plan, customer
 *   search) and a CSV export.
 * - A customer view (?customer=ID): their packs, the calendar (the same data
 *   as the customer's dashboard), profile and allergens, and the change log.
 * - Actions on the customer's behalf: skip, undo skip, pause (dated or
 *   open-ended), resume, credit a meal, change meal type, cancel a pack and
 *   allow another trial. Each one calls the same service the customer's
 *   buttons call, so no rule is repeated here. Skipping after the cutoff needs
 *   a reason. Every action is written to the change log with the admin's
 *   name (their user ID) and the reason.
 *
 * Forms post to admin-post.php with a nonce.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Admin;

use Pazhamei\Domain\AdminAction;
use Pazhamei\Domain\Dates;
use Pazhamei\Domain\Plans;
use Pazhamei\Domain\RuleViolation;
use Pazhamei\Repositories\SubscriptionRepository;
use Pazhamei\Services\DashboardView;
use Pazhamei\Services\Engine;
use Pazhamei\Services\HistoryView;
use Pazhamei\Storefront\Icons;
use Throwable;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Subscriptions screen.
 */
final class SubscriptionsPage {

	/** Page slug. */
	public const SLUG = 'pazhamei-subscriptions';

	/** admin-post.php action for every customer action. */
	private const ACTION = 'pz_sub_action';

	/**
	 * Add the hooks.
	 */
	public static function register(): void {
		add_action( 'admin_menu', array( self::class, 'menu' ), 21 );
		add_action( 'admin_post_' . self::ACTION, array( self::class, 'handle' ) );
	}

	/**
	 * Submenu item.
	 */
	public static function menu(): void {
		if ( AdminUi::allowed() ) {
			add_submenu_page( EnquiriesPage::SLUG, 'Subscriptions', 'Subscriptions', AdminUi::CAP, self::SLUG, array( self::class, 'render' ) );
		}
	}

	/* ---------- Actions ---------- */

	/**
	 * Run one action for a customer, then return to their page with a notice.
	 */
	public static function handle(): void {
		AdminUi::require_access();
		check_admin_referer( self::ACTION );

		$customer_id = (int) AdminUi::post( 'customer_id' );
		$op          = AdminUi::post( 'op' );
		$reason      = AdminUi::post( 'reason' );
		$engine      = Engine::live();
		$actor       = AdminUi::actor();
		$args        = array( 'customer' => $customer_id );

		try {
			$message = self::run( $engine, $op, $customer_id, $reason, $actor );
		} catch ( RuleViolation $violation ) {
			AdminUi::back( self::SLUG, $args, '', $violation->getMessage() );
		} catch ( Throwable $error ) {
			error_log( 'Pazhamei admin action ' . $op . ' failed: ' . $error->getMessage() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			AdminUi::back( self::SLUG, $args, '', 'That did not work: ' . $error->getMessage() );
		}
		AdminUi::back( self::SLUG, $args, $message );
	}

	/**
	 * Do the action.
	 *
	 * @param Engine                  $engine      Engine.
	 * @param string                  $op          skip, undo, pause, resume, credit, meal_type, cancel or allow_trial.
	 * @param int                     $customer_id Customer.
	 * @param string                  $reason      The owner's reason.
	 * @param \Pazhamei\Domain\Actor  $actor       The admin.
	 * @return string Message to show.
	 * @throws RuleViolation When refused.
	 */
	private static function run( Engine $engine, string $op, int $customer_id, string $reason, $actor ): string {
		$date    = AdminUi::post( 'date' );
		$pack_id = (int) AdminUi::post( 'pack_id' );

		switch ( $op ) {
			case 'skip':
				// A locked day is a cutoff override: it needs a reason. An unlocked day just logs the note.
				$action = $engine->is_locked( $date ) ? AdminAction::override_cutoff( $reason ) : AdminAction::on_behalf( $reason );
				$engine->skips()->skip( $customer_id, $date, $actor, $action );
				return 'Skipped ' . Dates::display( $date ) . ( $action->overrides_cutoff ? ' (cutoff override; its kitchen order is cancelled).' : '.' );

			case 'undo':
				$engine->skips()->undo( $customer_id, $date, $actor, AdminAction::on_behalf( $reason ) );
				return 'Skip undone for ' . Dates::display( $date ) . '.';

			case 'pause':
				$end = '' !== AdminUi::post( 'open_ended' ) ? null : ( '' !== AdminUi::post( 'end_date' ) ? AdminUi::post( 'end_date' ) : null );
				$engine->pauses()->pause( $customer_id, AdminUi::post( 'start_date' ), $end, $actor, $reason );
				return null === $end ? 'Paused until resumed.' : 'Paused until ' . Dates::display( $end ) . '.';

			case 'resume':
				$engine->pauses()->resume( $customer_id, $actor, $reason );
				return 'Resumed.';

			case 'credit':
				$engine->packs()->credit_meal( $pack_id, $actor, $reason );
				return 'One meal credited to pack #' . $pack_id . '.';

			case 'meal_type':
				$engine->packs()->change_meal_type( $pack_id, AdminUi::post( 'meal_type' ), $actor );
				return 'Meal type changed for the unlocked days of pack #' . $pack_id . '.';

			case 'cancel':
				$engine->packs()->cancel( $pack_id, 'cancelled', $actor, $reason );
				return 'Pack #' . $pack_id . ' cancelled. Refund the customer yourself: the site does not refund anything.';

			case 'allow_trial':
				$engine->trial_admin()->allow_another( $customer_id, $actor, $reason );
				return 'This customer can now buy a trial again.';
		}
		throw new RuleViolation( 'unknown', 'Unknown action.' );
	}

	/* ---------- Screens ---------- */

	/**
	 * Draw the list or the customer view.
	 */
	public static function render(): void {
		AdminUi::require_access();
		echo '<div class="wrap"><h1>Subscriptions</h1>';
		AdminUi::notices();

		$customer = (int) AdminUi::get( 'customer' );
		if ( $customer > 0 && get_userdata( $customer ) ) {
			self::render_customer( $customer );
		} else {
			self::render_list();
		}
		echo '</div>';
	}

	/**
	 * Customer IDs matching a search text (name, email, login, phone or ID).
	 *
	 * @param string $text Search text.
	 * @return int[]
	 */
	private static function customer_ids_for( string $text ): array {
		$ids   = array();
		$query = new \WP_User_Query(
			array(
				'search'         => '*' . $text . '*',
				'search_columns' => array( 'user_login', 'user_email', 'display_name' ),
				'fields'         => 'ID',
				'number'         => 200,
			)
		);
		$ids   = array_map( 'intval', (array) $query->get_results() );
		$meta  = new \WP_User_Query(
			array(
				'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- A small owner-only search.
					array(
						'key'     => 'billing_phone',
						'value'   => $text,
						'compare' => 'LIKE',
					),
				),
				'fields'     => 'ID',
				'number'     => 200,
			)
		);
		$ids   = array_merge( $ids, array_map( 'intval', (array) $meta->get_results() ) );
		if ( ctype_digit( $text ) ) {
			$ids[] = (int) $text;
		}
		return array_values( array_unique( $ids ) );
	}

	/**
	 * The filters as read from the query string.
	 *
	 * @return array<string, string>
	 */
	private static function filters(): array {
		return array(
			'status'    => AdminUi::get( 'status' ),
			'meal_type' => AdminUi::get( 'meal_type' ),
			'plan_code' => AdminUi::get( 'plan_code' ),
			'q'         => AdminUi::get( 'q' ),
		);
	}

	/**
	 * Packs for the filters (used by the list and the CSV export).
	 *
	 * @param array<string, string> $filters Filters.
	 * @return \Pazhamei\Domain\Pack[]
	 */
	public static function packs_for( array $filters ): array {
		$search = array(
			'status'    => $filters['status'] ?? '',
			'meal_type' => $filters['meal_type'] ?? '',
			'plan_code' => $filters['plan_code'] ?? '',
		);
		if ( '' !== ( $filters['q'] ?? '' ) ) {
			$search['customer_ids'] = self::customer_ids_for( $filters['q'] );
		}
		return SubscriptionRepository::search( $search );
	}

	/**
	 * The list of packs.
	 */
	private static function render_list(): void {
		$filters = self::filters();
		$packs   = self::packs_for( $filters );
		$labels  = array(
			'active'    => 'Active',
			'paused'    => 'Paused',
			'queued'    => 'Queued',
			'completed' => 'Completed',
			'cancelled' => 'Cancelled',
			'refunded'  => 'Refunded',
		);
		?>
		<form method="get" class="pz-filters" style="margin:12px 0">
			<input type="hidden" name="page" value="<?php echo esc_attr( self::SLUG ); ?>">
			<select name="status"><option value="">All statuses</option>
				<?php foreach ( $labels as $code => $label ) : ?>
					<option value="<?php echo esc_attr( $code ); ?>" <?php selected( $filters['status'], $code ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
			<select name="meal_type"><option value="">All meal types</option>
				<?php foreach ( Plans::MEAL_TYPES as $code => $label ) : ?>
					<option value="<?php echo esc_attr( $code ); ?>" <?php selected( $filters['meal_type'], $code ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
			<select name="plan_code"><option value="">All plans</option>
				<?php foreach ( array( 'TRIAL' => 'Trial', 'D6' => '6-day', 'D26' => '26-day' ) as $code => $label ) : ?>
					<option value="<?php echo esc_attr( $code ); ?>" <?php selected( $filters['plan_code'], $code ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
			<input type="search" name="q" value="<?php echo esc_attr( $filters['q'] ); ?>" placeholder="Customer name, email, phone or ID">
			<button class="button">Filter</button>
			<a class="button" href="<?php echo esc_url( ExportsPage::download_url( 'subscriptions', $filters ) ); ?>">Export CSV</a>
			<a class="button button-primary" href="<?php echo esc_url( AdminUi::url( ManualPackPage::SLUG ) ); ?>">Create a pack manually</a>
		</form>
		<p><?php echo esc_html( sprintf( '%d packs', count( $packs ) ) ); ?></p>
		<table class="widefat striped">
			<thead><tr><th>Pack</th><th>Customer</th><th>Plan</th><th>Meal type</th><th>Start</th><th>End</th><th>Meals</th><th>Status</th><th></th></tr></thead>
			<tbody>
			<?php foreach ( $packs as $pack ) : ?>
				<?php $view = DashboardView::pack( $pack ); ?>
				<tr>
					<td>#<?php echo esc_html( (string) $pack->id ); ?></td>
					<td><a href="<?php echo esc_url( AdminUi::url( self::SLUG, array( 'customer' => $pack->customer_id ) ) ); ?>"><?php echo esc_html( AdminUi::name( $pack->customer_id ) ); ?></a></td>
					<td><?php echo esc_html( $view['name'] ); ?></td>
					<td><?php echo esc_html( $view['mealType'] ); ?></td>
					<td><?php echo esc_html( $view['start'] ); ?></td>
					<td><?php echo esc_html( $view['end'] ); ?></td>
					<td><?php echo esc_html( $pack->consumed_meals . ' / ' . $pack->total_meals ); ?></td>
					<td><?php echo esc_html( $view['statusLabel'] ); ?></td>
					<td><a href="<?php echo esc_url( AdminUi::url( self::SLUG, array( 'customer' => $pack->customer_id ) ) ); ?>">Open</a></td>
				</tr>
			<?php endforeach; ?>
			<?php if ( ! $packs ) : ?>
				<tr><td colspan="9">No packs match.</td></tr>
			<?php endif; ?>
			</tbody>
		</table>
		<?php
	}

	/**
	 * One small action form (a button, plus a reason box when asked).
	 *
	 * @param string               $op      Action.
	 * @param int                  $customer Customer.
	 * @param string               $label   Button label.
	 * @param array<string, mixed> $hidden  Extra hidden fields.
	 * @param bool                 $reason  Show a reason box.
	 * @param bool                 $require Make the reason required.
	 * @param string               $confirm Browser confirmation text ('' for none).
	 */
	private static function mini_form( string $op, int $customer, string $label, array $hidden = array(), bool $reason = true, bool $require = false, string $confirm = '' ): void {
		AdminUi::form_open( self::ACTION, array_merge( array( 'op' => $op, 'customer_id' => $customer ), $hidden ), 'pz-mini' );
		echo '<span style="display:inline-flex;gap:4px;align-items:center;flex-wrap:wrap">';
		if ( $reason ) {
			echo '<input type="text" name="reason" placeholder="' . esc_attr( $require ? 'Reason (required)' : 'Reason (optional)' ) . '"' . ( $require ? ' required' : '' ) . ' size="22">';
		}
		echo '<button class="button"' . ( '' !== $confirm ? ' onclick="return confirm(' . esc_attr( wp_json_encode( $confirm ) ) . ')"' : '' ) . '>' . esc_html( $label ) . '</button>';
		echo '</span></form>';
	}

	/**
	 * The customer view.
	 *
	 * @param int $customer_id Customer.
	 */
	private static function render_customer( int $customer_id ): void {
		$engine  = Engine::live();
		$user    = get_userdata( $customer_id );
		$profile = $engine->stores->profiles->get( $customer_id ) ?: array();
		$view    = DashboardView::build( $engine, $customer_id );
		$packs   = HistoryView::packs( $engine, $customer_id );
		$billing = new \WC_Customer( $customer_id );
		$trial   = $engine->stores->subscriptions->has_plan( $customer_id, 'TRIAL' ) || $engine->stores->trial_claims->exists_for_customer( $customer_id );
		?>
		<p><a href="<?php echo esc_url( AdminUi::url( self::SLUG ) ); ?>">← All subscriptions</a></p>
		<h2><?php echo esc_html( $user->display_name ); ?> <small>#<?php echo esc_html( (string) $customer_id ); ?></small></h2>
		<table class="widefat" style="max-width:820px"><tbody>
			<tr><th>Email</th><td><?php echo esc_html( $user->user_email ); ?></td></tr>
			<tr><th>Mobile</th><td><?php echo esc_html( (string) ( $profile['mobile'] ?? '' ) ?: $billing->get_billing_phone() ); ?></td></tr>
			<tr><th>Delivery address</th><td><?php echo esc_html( \Pazhamei\Services\WelcomeView::address_line( $billing->get_billing_address_1(), $billing->get_billing_address_2(), $billing->get_billing_city(), $billing->get_billing_postcode() ) ); ?></td></tr>
			<tr><th>Dietary preference</th><td><?php echo esc_html( (string) ( Plans::MEAL_TYPES[ $profile['dietary_preference'] ?? '' ] ?? '—' ) ); ?></td></tr>
			<tr><th>Allergens</th><td>
				<?php
				$allergens = array();
				foreach ( $engine->stores->profiles->allergens( $customer_id ) as $row ) {
					$allergens[] = ( $row['name'] ?? '' ) . ( ! empty( $row['severity'] ) ? ' (' . $row['severity'] . ')' : '' );
				}
				echo esc_html( $allergens ? implode( ', ', $allergens ) : 'None listed' );
				?>
			</td></tr>
			<tr><th>Instructions</th><td><?php echo esc_html( (string) ( $profile['instructions'] ?? '' ) ?: '—' ); ?></td></tr>
			<tr><th>Reminders</th><td><?php echo esc_html( 'Evening reminder: ' . ( ! empty( $profile['remind_tomorrow'] ) ? 'on' : 'off' ) . ' · Renewal reminder: ' . ( ! isset( $profile['remind_renewal'] ) || ! empty( $profile['remind_renewal'] ) ? 'on' : 'off' ) ); ?></td></tr>
			<tr><td colspan="2"><a href="<?php echo esc_url( get_edit_user_link( $customer_id ) ); ?>">Edit the account in WordPress</a></td></tr>
		</tbody></table>

		<h2>Packs</h2>
		<table class="widefat striped">
			<thead><tr><th>Pack</th><th>Plan</th><th>Meal type</th><th>Dates</th><th>Used</th><th>Status</th><th>Actions</th></tr></thead>
			<tbody>
			<?php foreach ( $packs as $pack ) : ?>
				<tr>
					<td>#<?php echo esc_html( (string) $pack['id'] ); ?><br><small>Order <?php echo esc_html( (string) $pack['orderId'] ); ?></small></td>
					<td><?php echo esc_html( $pack['name'] . ' · ' . $pack['label'] ); ?></td>
					<td><?php echo esc_html( $pack['mealType'] ); ?></td>
					<td><?php echo esc_html( $pack['start'] . ' → ' . $pack['end'] ); ?><?php echo $pack['endRevised'] ? '<br><small>was ' . esc_html( $pack['originalEnd'] ) . '</small>' : ''; ?></td>
					<td><?php echo esc_html( $pack['eaten'] . ' / ' . $pack['total'] ); ?></td>
					<td><?php echo esc_html( $pack['statusLabel'] ); ?></td>
					<td>
						<?php if ( in_array( $pack['status'], array( 'active', 'paused', 'queued' ), true ) ) : ?>
							<?php self::mini_form( 'credit', $customer_id, 'Credit one meal', array( 'pack_id' => $pack['id'] ), true, false, 'Add one meal to this pack? Use it for a failed delivery.' ); ?>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin:4px 0">
								<input type="hidden" name="action" value="<?php echo esc_attr( self::ACTION ); ?>">
								<?php wp_nonce_field( self::ACTION ); ?>
								<input type="hidden" name="op" value="meal_type"><input type="hidden" name="customer_id" value="<?php echo esc_attr( (string) $customer_id ); ?>"><input type="hidden" name="pack_id" value="<?php echo esc_attr( (string) $pack['id'] ); ?>">
								<select name="meal_type">
									<?php foreach ( Plans::MEAL_TYPES as $code => $label ) : ?>
										<option value="<?php echo esc_attr( $code ); ?>"><?php echo esc_html( $label ); ?></option>
									<?php endforeach; ?>
								</select>
								<button class="button">Change meal type</button> <small>(unlocked days only)</small>
							</form>
							<?php self::mini_form( 'cancel', $customer_id, 'Cancel pack', array( 'pack_id' => $pack['id'] ), true, false, 'Cancel this pack? Locked days are still delivered. You must refund the customer yourself.' ); ?>
							<small>Cancelling does not refund. Refund the customer yourself.</small>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
			<?php if ( ! $packs ) : ?>
				<tr><td colspan="7">No packs.</td></tr>
			<?php endif; ?>
			</tbody>
		</table>

		<h2>Pause and resume</h2>
		<?php if ( $view['pause'] ) : ?>
			<p><?php echo esc_html( $view['pause']['text'] ); ?></p>
			<?php self::mini_form( 'resume', $customer_id, 'Resume', array(), true ); ?>
		<?php else : ?>
			<?php AdminUi::form_open( self::ACTION, array( 'op' => 'pause', 'customer_id' => $customer_id ) ); ?>
				Start <input type="date" name="start_date" required>
				Last paused day <input type="date" name="end_date">
				<label><input type="checkbox" name="open_ended" value="1"> until resumed</label>
				<input type="text" name="reason" placeholder="Reason (optional)" size="22">
				<button class="button">Pause</button>
			</form>
		<?php endif; ?>

		<h2>Calendar</h2>
		<p><small>Today is <?php echo esc_html( Dates::display( $view['today'] ) ); ?>. <?php echo esc_html( $view['cutoff']['text'] ); ?>. Skipping a locked day needs a reason; its kitchen order is cancelled.</small></p>
		<table class="widefat striped">
			<thead><tr><th>Day</th><th>Status</th><th>Meal type</th><th>Action</th></tr></thead>
			<tbody>
			<?php foreach ( $view['days'] as $day ) : ?>
				<?php if ( 'none' === $day['kind'] ) { continue; } ?>
				<tr>
					<td><?php echo esc_html( $day['display'] ); ?></td>
					<td><?php echo $day['locked'] ? Icons::svg( 'lock', 12, '', __( 'Locked', 'pazhamei-core' ) ) . ' ' : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG, label escaped inside. ?><?php echo esc_html( $day['label'] ); ?></td>
					<td><?php echo esc_html( $day['mealType'] ); ?></td>
					<td>
						<?php if ( in_array( $day['kind'], array( 'scheduled', 'locked' ), true ) ) : ?>
							<?php self::mini_form( 'skip', $customer_id, $day['locked'] ? 'Skip (override cutoff)' : 'Skip', array( 'date' => $day['date'] ), true, (bool) $day['locked'] ); ?>
						<?php elseif ( $day['canUndo'] ) : ?>
							<?php self::mini_form( 'undo', $customer_id, 'Undo skip', array( 'date' => $day['date'] ) ); ?>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>

		<h2>Trial</h2>
		<?php if ( $trial ) : ?>
			<p>This customer has had a trial. Allowing another one keeps the earlier claim on record and lets them buy a trial again.</p>
			<?php self::mini_form( 'allow_trial', $customer_id, 'Allow another trial', array(), true, true, 'Let this customer buy another trial?' ); ?>
		<?php else : ?>
			<p>No trial used yet.</p>
		<?php endif; ?>

		<h2>Change log</h2>
		<?php self::render_log( $engine, $customer_id, $packs ); ?>
		<?php
	}

	/**
	 * The change log for the customer, their packs and their days. Newest first.
	 *
	 * @param Engine                           $engine      Engine.
	 * @param int                              $customer_id Customer.
	 * @param array<int, array<string, mixed>> $packs       Packs from HistoryView.
	 */
	private static function render_log( Engine $engine, int $customer_id, array $packs ): void {
		$log   = $engine->stores->change_log;
		$rows  = $log->for_entity( 'customer', $customer_id );
		foreach ( $packs as $pack ) {
			$rows = array_merge( $rows, $log->for_entity( 'subscription', (int) $pack['id'] ) );
		}
		foreach ( $engine->stores->schedule->for_customer( $customer_id ) as $day ) {
			$rows = array_merge( $rows, $log->for_entity( 'schedule', $day->id ) );
		}
		usort( $rows, static fn( array $a, array $b ): int => (int) $b['id'] <=> (int) $a['id'] );
		$rows = array_slice( $rows, 0, 150 );
		?>
		<table class="widefat striped">
			<thead><tr><th>When</th><th>Who</th><th>What</th><th>Reason</th></tr></thead>
			<tbody>
			<?php foreach ( $rows as $row ) : ?>
				<tr>
					<td><?php echo esc_html( (string) $row['created_at'] ); ?></td>
					<td><?php echo esc_html( AdminUi::name( (int) $row['actor_id'] ) . ' (' . $row['actor_role'] . ')' ); ?></td>
					<td><?php echo esc_html( (string) $row['action'] ); ?></td>
					<td><?php echo esc_html( (string) $row['reason'] ); ?></td>
				</tr>
			<?php endforeach; ?>
			<?php if ( ! $rows ) : ?>
				<tr><td colspan="4">Nothing logged yet.</td></tr>
			<?php endif; ?>
			</tbody>
		</table>
		<?php
	}
}
