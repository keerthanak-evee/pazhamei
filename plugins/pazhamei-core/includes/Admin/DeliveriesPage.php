<?php
/**
 * DeliveriesPage: "Pazhamei → Deliveries" in wp-admin (the owner only), and
 * a small box on the WordPress dashboard.
 *
 * What the owner should look at, to settle OFFLINE (nothing is credited,
 * refunded or extended automatically):
 *   - Not delivered: the kitchen marked the day Not delivered;
 *   - Not confirmed by kitchen: nobody marked it by 23:30, so it was closed
 *     as "unconfirmed" (it counts as served; the customer was not told "Delivered");
 *   - Pending: still unmarked (today after 18:00, and any earlier day left open).
 * It looks back a week. Read-only.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Admin;

use Pazhamei\Domain\DeliveryBoard;
use Pazhamei\Services\Engine;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Deliveries to follow up.
 */
final class DeliveriesPage {

	/** Page slug. */
	public const SLUG = 'pazhamei-deliveries';

	/**
	 * Add the hooks.
	 */
	public static function register(): void {
		add_action( 'admin_menu', array( self::class, 'menu' ), 23 );
		add_action( 'wp_dashboard_setup', array( self::class, 'widget' ) );
	}

	/**
	 * Submenu item.
	 */
	public static function menu(): void {
		if ( AdminUi::allowed() ) {
			add_submenu_page( EnquiriesPage::SLUG, 'Deliveries', 'Deliveries', AdminUi::CAP, self::SLUG, array( self::class, 'render' ) );
		}
	}

	/**
	 * The WordPress dashboard box.
	 */
	public static function widget(): void {
		if ( AdminUi::allowed() ) {
			wp_add_dashboard_widget( 'pz_deliveries', 'Pazhamei: deliveries to follow up', array( self::class, 'render_widget' ) );
		}
	}

	/**
	 * Follow-up rows of the last week.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private static function rows(): array {
		return Engine::live()->kitchen()->follow_up( array( AdminUi::class, 'name' ) );
	}

	/**
	 * The dashboard box: counts and a link.
	 */
	public static function render_widget(): void {
		$by = array_count_values( array_column( self::rows(), 'status' ) );
		?>
		<ul>
			<li><strong><?php echo esc_html( (string) ( $by[ DeliveryBoard::FAILED ] ?? 0 ) ); ?></strong> not delivered</li>
			<li><strong><?php echo esc_html( (string) ( $by[ DeliveryBoard::UNCONFIRMED ] ?? 0 ) ); ?></strong> not confirmed by kitchen</li>
			<li><strong><?php echo esc_html( (string) ( $by[ DeliveryBoard::PENDING ] ?? 0 ) ); ?></strong> still pending</li>
		</ul>
		<p><a href="<?php echo esc_url( AdminUi::url( self::SLUG ) ); ?>">Open the list</a></p>
		<?php
	}

	/**
	 * Draw the screen.
	 */
	public static function render(): void {
		AdminUi::require_access();
		$rows = self::rows();
		?>
		<div class="wrap">
			<h1>Deliveries to follow up</h1>
			<p>The last 7 days. Settle these with the customer offline: nothing is credited, refunded or extended automatically.
			“Not confirmed by kitchen” lunches were closed at 23:30 because nobody marked them; they count as served.
			“Pending” shows for today from 18:00 and for any earlier day left open.</p>
			<?php if ( ! $rows ) : ?>
				<p><strong>Nothing to follow up.</strong></p>
			<?php else : ?>
				<table class="widefat striped">
					<thead><tr><th>Day</th><th>Customer</th><th>Area</th><th>Lunches</th><th>Status</th><th>Marked</th></tr></thead>
					<tbody>
					<?php foreach ( $rows as $row ) : ?>
						<tr>
							<td><?php echo esc_html( $row['dateLabel'] ); ?></td>
							<td><?php echo esc_html( $row['name'] ); ?> <small>(#<?php echo esc_html( (string) $row['customerId'] ); ?>)</small></td>
							<td><?php echo esc_html( '' !== $row['area'] ? $row['area'] : '—' ); ?></td>
							<td><?php echo esc_html( $row['mealLabel'] ); ?></td>
							<td><strong><?php echo esc_html( $row['statusLabel'] ); ?></strong></td>
							<td><?php echo esc_html( trim( $row['markedAt'] . ( '' !== $row['markedBy'] ? ' · ' . $row['markedBy'] : '' ) ) ?: '—' ); ?></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>
		<?php
	}
}
