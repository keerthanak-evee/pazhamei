<?php
/**
 * UatCommands: `wp pz uat-data`, the UAT test data for staging.
 *
 * Makes realistic accounts and history so the owner can test every screen
 * (customer, kitchen, /manage), and removes exactly that data again. It
 * refuses to run on production. See Services\Uat\UatData and UatRemover.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Cli;

use Pazhamei\Services\Uat\UatData;
use Pazhamei\Services\Uat\UatRemover;
use Throwable;
use WP_CLI;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The uat-data command.
 */
final class UatCommands {

	/**
	 * Register the command.
	 */
	public static function register(): void {
		WP_CLI::add_command( 'pz uat-data', array( new self(), 'uat_data' ) );
	}

	/**
	 * Make or remove the UAT test data. Staging and local only; refuses on production.
	 *
	 * Every record is tagged. Running it twice changes nothing. `--remove` deletes only
	 * tagged data and keeps the three login accounts (their data is cleared).
	 *
	 * ## OPTIONS
	 *
	 * [--remove]
	 * : Delete the UAT data.
	 *
	 * [--refresh]
	 * : Delete it, then make it again (dates move to today).
	 *
	 * [--dry-run]
	 * : Check and describe only; change nothing.
	 *
	 * [--allow-others]
	 * : Local only: allow packs of non-UAT customers to exist (the nightly jobs this command runs would change them too).
	 *
	 * @param array<int, string>   $args       Positional arguments.
	 * @param array<string, mixed> $assoc_args Flags.
	 */
	public function uat_data( array $args, array $assoc_args ): void {
		unset( $args );
		$dry = isset( $assoc_args['dry-run'] );
		try {
			if ( isset( $assoc_args['remove'] ) || isset( $assoc_args['refresh'] ) ) {
				foreach ( UatRemover::run( $dry ) as $line ) {
					WP_CLI::log( $line );
				}
			}
			if ( ! isset( $assoc_args['remove'] ) ) {
				foreach ( UatData::run( $dry, isset( $assoc_args['allow-others'] ) ) as $line ) {
					WP_CLI::log( $line );
				}
			}
		} catch ( Throwable $error ) {
			WP_CLI::error( $error->getMessage() );
		}
		WP_CLI::success( $dry ? 'Dry run finished.' : 'Done.' );
	}
}
