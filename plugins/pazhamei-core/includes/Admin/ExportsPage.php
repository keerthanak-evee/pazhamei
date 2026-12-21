<?php
/**
 * ExportsPage: "Pazhamei → Exports" in wp-admin (the owner only).
 *
 * CSV downloads: daily orders for a chosen date (for the kitchen or the
 * delivery person), customers, enquiries and subscriptions. Each download is
 * streamed from admin-post.php before any HTML is printed, with the output
 * buffers cleared, a UTF-8 BOM and spreadsheet formulas neutralised
 * (Export\CsvWriter). The data is shaped by Export\Datasets.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Admin;

use Pazhamei\Domain\Dates;
use Pazhamei\Domain\Plans;
use Pazhamei\Export\CsvWriter;
use Pazhamei\Export\Datasets;
use Pazhamei\Repositories\EnquiryRepository;
use Pazhamei\Services\DashboardView;
use Pazhamei\Services\Engine;
use Pazhamei\Services\WelcomeView;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Exports screen and downloads.
 */
final class ExportsPage {

	/** Page slug. */
	public const SLUG = 'pazhamei-exports';

	/** admin-post.php action. */
	private const ACTION = 'pz_export';

	/**
	 * Add the hooks.
	 */
	public static function register(): void {
		add_action( 'admin_menu', array( self::class, 'menu' ), 25 );
		add_action( 'admin_post_' . self::ACTION, array( self::class, 'download' ) );
	}

	/**
	 * The "Pazhamei" top-level menu, with Exports as its only page (21 Dec 2026).
	 *
	 * Every other Pazhamei screen moved to /manage; the old ones are hidden pages
	 * (still reachable by address as a fallback). Exports stays until Reports is
	 * built in /manage.
	 */
	public static function menu(): void {
		if ( AdminUi::allowed() ) {
			add_menu_page( 'Pazhamei', 'Pazhamei', AdminUi::CAP, self::SLUG, array( self::class, 'render' ), 'dashicons-carrot', 56 );
			add_submenu_page( self::SLUG, 'Exports', 'Exports', AdminUi::CAP, self::SLUG, array( self::class, 'render' ) );
		}
	}

	/**
	 * A signed download link.
	 *
	 * @param string               $kind daily_orders, customers, enquiries or subscriptions.
	 * @param array<string, mixed> $args Extra arguments (date, filters).
	 */
	public static function download_url( string $kind, array $args = array() ): string {
		return wp_nonce_url( add_query_arg( array_merge( array_filter( $args, static fn( $v ) => '' !== $v ), array( 'action' => self::ACTION, 'kind' => $kind ) ), admin_url( 'admin-post.php' ) ), self::ACTION );
	}

	/**
	 * Stream a CSV. Runs before any output.
	 */
	public static function download(): void {
		AdminUi::require_access();
		check_admin_referer( self::ACTION );

		$kind = AdminUi::get( 'kind' );
		$day  = Dates::is_valid( AdminUi::get( 'date' ) ) ? AdminUi::get( 'date' ) : Engine::live()->today();

		switch ( $kind ) {
			case 'daily_orders':
				$orders = Engine::live()->stores->daily_orders->for_date( $day );
				CsvWriter::stream( 'daily-orders-' . $day . '.csv', Datasets::daily_order_columns(), Datasets::daily_orders( $orders, self::people( $orders ) ) );
				break;
			case 'customers':
				CsvWriter::stream( 'customers-' . Engine::live()->today() . '.csv', Datasets::customer_columns(), self::customer_rows() );
				break;
			case 'enquiries':
				CsvWriter::stream( 'enquiries-' . Engine::live()->today() . '.csv', Datasets::enquiry_columns(), EnquiryRepository::list( '', 100000, 0 ) );
				break;
			case 'subscriptions':
				CsvWriter::stream( 'subscriptions-' . Engine::live()->today() . '.csv', Datasets::subscription_columns(), self::subscription_rows() );
				break;
		}
		wp_die( esc_html__( 'Unknown export.', 'pazhamei-core' ), 400 );
	}

	/**
	 * Names and mobiles for the customers on some daily orders.
	 *
	 * @param array<int, array<string, mixed>> $orders Daily orders.
	 * @return array<int, array{name: string, mobile: string}>
	 */
	private static function people( array $orders ): array {
		$out      = array();
		$profiles = Engine::live()->stores->profiles;
		foreach ( $orders as $order ) {
			$id = (int) $order['customer_id'];
			if ( isset( $out[ $id ] ) ) {
				continue;
			}
			$profile   = $profiles->get( $id ) ?: array();
			$out[ $id ] = array(
				'name'   => AdminUi::name( $id ),
				'mobile' => (string) ( $profile['mobile'] ?? '' ),
			);
		}
		return $out;
	}

	/**
	 * Rows for the customers export.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private static function customer_rows(): array {
		$engine = Engine::live();
		$rows   = array();
		foreach ( get_users( array( 'role' => 'customer', 'orderby' => 'ID', 'number' => 100000 ) ) as $user ) {
			$billing = new \WC_Customer( $user->ID );
			$profile = $engine->stores->profiles->get( $user->ID ) ?: array();
			$packs   = $engine->stores->subscriptions->for_customer( $user->ID );
			$current = null;
			foreach ( $engine->stores->subscriptions->for_customer( $user->ID, array( 'active', 'paused', 'queued' ) ) as $pack ) {
				$current = $current ?? $pack;
			}
			$rows[] = array(
				'id'             => $user->ID,
				'name'           => $user->display_name,
				'email'          => $user->user_email,
				'mobile'         => (string) ( $profile['mobile'] ?? '' ) ?: $billing->get_billing_phone(),
				'address'        => WelcomeView::address_line( $billing->get_billing_address_1(), $billing->get_billing_address_2(), $billing->get_billing_city(), '' ),
				'pincode'        => $billing->get_billing_postcode(),
				'registered'     => substr( (string) $user->user_registered, 0, 10 ),
				'packs'          => count( $packs ),
				'current_plan'   => $current ? DashboardView::pack( $current )['name'] : '',
				'current_status' => $current ? $current->status : '',
				'current_end'    => $current && $current->end_date ? $current->end_date : '',
			);
		}
		return $rows;
	}

	/**
	 * Rows for the subscriptions export (the same filters as the list).
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private static function subscription_rows(): array {
		$filters = array(
			'status'    => AdminUi::get( 'status' ),
			'meal_type' => AdminUi::get( 'meal_type' ),
			'plan_code' => AdminUi::get( 'plan_code' ),
			'q'         => AdminUi::get( 'q' ),
		);
		$rows    = array();
		foreach ( SubscriptionsPage::packs_for( $filters ) as $pack ) {
			$view   = DashboardView::pack( $pack );
			$rows[] = array(
				'id'          => $pack->id,
				'customer_id' => $pack->customer_id,
				'customer'    => AdminUi::name( $pack->customer_id ),
				'order_id'    => $pack->order_id,
				'plan'        => $view['name'] . ' · ' . $view['label'],
				'meal_type'   => Plans::MEAL_TYPES[ $pack->meal_type ] ?? $pack->meal_type,
				'start'       => $pack->start_date ?? '',
				'end'         => $pack->end_date ?? '',
				'used'        => $pack->consumed_meals,
				'total'       => $pack->total_meals,
				'status'      => $pack->status,
			);
		}
		return $rows;
	}

	/**
	 * Draw the screen.
	 */
	public static function render(): void {
		AdminUi::require_access();
		$today = Engine::live()->today();
		?>
		<div class="wrap">
			<h1>Exports</h1>
			<?php AdminUi::notices(); ?>
			<p>CSV files that open in Excel. They start with a byte-order mark so ₹ and Tamil text show correctly.</p>

			<h2>Daily orders</h2>
			<p>The lunches the kitchen cooks and the delivery person takes, for one date. Orders exist from the 20:00 lock the evening before.</p>
			<form method="get" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="<?php echo esc_attr( self::ACTION ); ?>">
				<input type="hidden" name="kind" value="daily_orders">
				<?php wp_nonce_field( self::ACTION ); ?>
				<label>Date <input type="date" name="date" value="<?php echo esc_attr( Dates::add_days( $today, 1 ) ); ?>"></label>
				<button class="button button-primary">Download</button>
			</form>

			<h2>Customers</h2>
			<p><a class="button" href="<?php echo esc_url( self::download_url( 'customers' ) ); ?>">Download customers</a></p>

			<h2>Enquiries</h2>
			<p><a class="button" href="<?php echo esc_url( self::download_url( 'enquiries' ) ); ?>">Download enquiries</a></p>

			<h2>Subscriptions</h2>
			<p><a class="button" href="<?php echo esc_url( self::download_url( 'subscriptions' ) ); ?>">Download all subscriptions</a> <span class="description">To export a filtered list, use "Export CSV" on the Subscriptions screen.</span></p>
		</div>
		<?php
	}
}
