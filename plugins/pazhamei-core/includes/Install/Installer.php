<?php
/**
 * Installer: sets up the plugin's data when it is activated or upgraded.
 *
 * It creates the roles, the `pz_settings` option and the wp_pz_* tables (with
 * dbDelta, which adds missing tables and columns without touching data).
 * Every schema change must bump PZ_VERSION: the check below then upgrades
 * any site on its next page load, without deactivating the plugin.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Install;

use Pazhamei\Clock;
use Pazhamei\Cron\Scheduler;
use Pazhamei\Repositories\AllergenRepository;
use Pazhamei\Repositories\Db;
use Pazhamei\Repositories\DeliveryAreaRepository;
use Pazhamei\Repositories\EnquiryRepository;
use Pazhamei\Repositories\SchemaRepository;
use Pazhamei\Repositories\Stores;
use Pazhamei\Repositories\SupportRepository;
use Pazhamei\Services\DeliveryAreaService;
use Pazhamei\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Activation, deactivation and version upgrades.
 */
final class Installer {

	/** Option that stores the version that was last installed. */
	public const VERSION_OPTION = 'pz_version';

	/**
	 * Run the upgrade check. Called from Plugin::boot(), which runs on plugins_loaded,
	 * so new tables exist before any other module needs them.
	 */
	public static function register(): void {
		self::maybe_upgrade();
	}

	/**
	 * Runs when the plugin is activated.
	 */
	public static function activate(): void {
		self::install();
	}

	/**
	 * Runs when the plugin is deactivated. Nothing is deleted here:
	 * roles and settings are only removed on uninstall (see uninstall.php).
	 */
	public static function deactivate(): void {
		Scheduler::unschedule_all(); // Re-created on the next page load after activation.
		flush_rewrite_rules();
	}

	/**
	 * Re-run the install steps if the code is newer than what was installed.
	 */
	public static function maybe_upgrade(): void {
		$installed = (string) get_option( self::VERSION_OPTION, '0' );

		if ( version_compare( $installed, PZ_VERSION, '<' ) ) {
			self::install();
		}
	}

	/**
	 * The install steps. Each step is safe to run again.
	 */
	private static function install(): void {
		Roles::install();
		self::install_tables();

		// add_option() does nothing if the option already exists, so saved settings are never overwritten.
		add_option( Settings::OPTION, Settings::defaults() );
		Settings::upgrade();

		// 0.9.0: the old "Served pincodes" setting becomes rows in Delivery areas (charge 0). Once only.
		DeliveryAreaService::migrate_setting();

		// Starter allergen list (Phase 4); existing rows are never changed.
		AllergenRepository::seed( Clock::now()->format( 'Y-m-d H:i:s' ) );

		update_option( self::VERSION_OPTION, PZ_VERSION );
	}

	/**
	 * Create or upgrade every wp_pz_* table. dbDelta compares each CREATE TABLE
	 * statement with the real table and only adds what is missing.
	 * Every table must be InnoDB (transactions and row locks need it).
	 */
	private static function install_tables(): void {
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		// 0.7.0: the weekly template holds one meal per cell (rotation week × weekday × meal type × slot).
		// The old key (weekday, meal type, meal) is dropped first; the table was never used before 0.7.0.
		SchemaRepository::drop_index_if_exists( Db::table( 'menu_templates' ), 'weekday_type_meal' );

		// 0.9.0: several lunches a day (rule 5, 21 Dec 2026). The schedule's unique key moves from
		// (customer, date) to (pack, date). The old unique index is dropped so dbDelta adds it back as
		// a plain index. No row changes: one row per customer per date is also one per pack per date.
		SchemaRepository::drop_unique_index( Db::table( 'schedule' ), 'customer_date' );

		dbDelta( EnquiryRepository::schema() );
		dbDelta( Stores::schemas() );
		dbDelta( SupportRepository::schemas() );
		dbDelta( DeliveryAreaRepository::schema() ); // 0.9.0: Delivery areas.

		SchemaRepository::convert_to_innodb();
	}
}
