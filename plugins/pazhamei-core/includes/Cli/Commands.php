<?php
/**
 * Commands: the `wp pz ...` WP-CLI commands.
 *
 *   wp pz install-pages   Create missing pages and menus (never overwrites).
 *   wp pz owner-text      Put the owner's text on About Us, FAQ or a policy page and mark it.
 *   wp pz seed            Create the three test users and print their passwords.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Cli;

use Pazhamei\Environment;
use Pazhamei\Install\MenuImporter;
use Pazhamei\Install\PageInstaller;
use WP_CLI;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Pazhamei setup commands.
 */
final class Commands {

	/** Test users created by `wp pz seed`: login => role. */
	private const TEST_USERS = array(
		'test_customer' => 'customer',
		'test_kitchen'  => 'pz_kitchen',
		'test_admin'    => 'pz_admin',
	);

	/**
	 * Create the site's pages and Navigation menus if they are missing.
	 *
	 * Existing pages and menus are never changed. Also sets Home as the
	 * front page and /sign-in as WooCommerce's My Account page.
	 *
	 * ## OPTIONS
	 *
	 * [--skip=<paths>]
	 * : Comma-separated page paths to leave exactly as they are this run
	 * (no starter-content refresh, template change, retiring or relinking),
	 * e.g. policy pages the owner has not reviewed yet.
	 *
	 * ## EXAMPLES
	 *
	 *     wp pz install-pages
	 *     wp pz install-pages --skip=terms,privacy-policy,refund-policy,delivery-policy
	 *
	 * @subcommand install-pages
	 *
	 * @param array<int, string>    $args       Unused.
	 * @param array<string, string> $assoc_args --skip.
	 */
	public function install_pages( array $args = array(), array $assoc_args = array() ): void {
		$skip   = PageInstaller::skip_paths( (string) ( $assoc_args['skip'] ?? '' ) );
		$report = ( new PageInstaller( $skip ) )->run();

		$counts = array();
		foreach ( $report as $line ) {
			$counts[ $line['type'] ] = ( $counts[ $line['type'] ] ?? 0 ) + 1;

			if ( 'warning' === $line['type'] ) {
				WP_CLI::warning( $line['text'] );
			} else {
				WP_CLI::log( str_pad( $line['type'], 8 ) . ' ' . $line['text'] );
			}
		}

		WP_CLI::success(
			sprintf(
				'%d created, %d already existed, %d settings updated, %d warnings.',
				$counts['created'] ?? 0,
				$counts['exists'] ?? 0,
				$counts['updated'] ?? 0,
				$counts['warning'] ?? 0
			)
		);
	}

	/**
	 * Import the real 12-week lunch menu (dishes, calories, a photo per day, the PDF).
	 *
	 * Fills rotation weeks 1 to 4 of the weekly menu, sets the rotation to 4
	 * weeks, and makes DRAFT menus for the next two weeks. Nothing is
	 * published. Dishes already in Meals (same name and plate slot) are
	 * reused, never duplicated. Safe to run again.
	 *
	 * ## OPTIONS
	 *
	 * --dir=<folder>
	 * : Folder with menu-data.json, photos/ and Pazhamei_12-Week_Lunch_Menu.pdf (design/menu-plan-page).
	 *
	 * [--start=<date>]
	 * : The Monday that starts rotation week 1 (Y-m-d). Default: the next Monday after today.
	 *
	 * [--dry-run]
	 * : Report what would happen and change nothing.
	 *
	 * ## EXAMPLES
	 *
	 *     wp pz import-menu --dir=design/menu-plan-page --dry-run
	 *     wp pz import-menu --dir=design/menu-plan-page
	 *
	 * @subcommand import-menu
	 *
	 * @param array<int, string>    $args       Unused.
	 * @param array<string, string> $assoc_args --dir, --start, --dry-run.
	 */
	public function import_menu( array $args = array(), array $assoc_args = array() ): void {
		$report = MenuImporter::run( (string) ( $assoc_args['dir'] ?? '' ), (string) ( $assoc_args['start'] ?? '' ), isset( $assoc_args['dry-run'] ) );
		$failed = false;
		foreach ( $report as $line ) {
			if ( 'warning' === $line['type'] ) {
				WP_CLI::warning( $line['text'] );
				$failed = true;
			} else {
				WP_CLI::log( str_pad( $line['type'], 8 ) . ' ' . $line['text'] );
			}
		}
		if ( $failed ) {
			WP_CLI::halt( 1 );
		}
		WP_CLI::success( 'Menu import finished.' );
	}
	/**
	 * Put the owner's text on a page and mark it as owner text.
	 *
	 * Writes the page's current text from the theme patterns or the policy
	 * text in the plugin (the same text `install-pages` would use), sets its
	 * template, and marks it `_pz_owner_text`, so `install-pages` never
	 * touches it again. WordPress keeps the old content as a revision.
	 * Without --apply it only reports what would change.
	 *
	 * Use this instead of `wp post update <id> <file>`: that strips one level
	 * of backslashes, which breaks escapes such as - in block attributes.
	 *
	 * ## OPTIONS
	 *
	 * <path>...
	 * : Page paths, e.g. about-us faq terms privacy-policy refund-policy delivery-policy.
	 *
	 * [--apply]
	 * : Save the change. Without it nothing is written.
	 *
	 * ## EXAMPLES
	 *
	 *     wp pz owner-text terms
	 *     wp pz owner-text terms --apply
	 *
	 * @subcommand owner-text
	 *
	 * @param array<int, string>    $args       Page paths.
	 * @param array<string, string> $assoc_args --apply.
	 */
	public function owner_text( array $args, array $assoc_args = array() ): void {
		$apply = isset( $assoc_args['apply'] );
		foreach ( PageInstaller::skip_paths( implode( ',', $args ) ) as $path ) {
			$page    = get_page_by_path( $path, OBJECT, 'page' );
			$content = PageInstaller::starter_for_path( $path );
			if ( ! $page || null === $content ) {
				WP_CLI::warning( "/{$path}/: no such page, or no text for it (is pazhamei-theme active?)." );
				continue;
			}
			$same = trim( str_replace( "\r\n", "\n", $page->post_content ) ) === trim( str_replace( "\r\n", "\n", $content ) );
			$line = sprintf( '/%s/ (ID %d): %s, %d → %d characters', $path, $page->ID, $same ? 'text already current' : 'text changes', strlen( $page->post_content ), strlen( $content ) );
			if ( ! $apply ) {
				WP_CLI::log( 'would   ' . $line );
				continue;
			}
			if ( ! $same ) {
				// wp_slash(): wp_update_post() strips one level of backslashes.
				$result = wp_update_post( wp_slash( array( 'ID' => $page->ID, 'post_content' => $content ) ), true );
				if ( is_wp_error( $result ) ) {
					WP_CLI::warning( "/{$path}/: " . $result->get_error_message() );
					continue;
				}
			}
			$template = PageInstaller::template_for_path( $path );
			if ( null !== $template && get_page_template_slug( $page->ID ) !== $template ) {
				update_post_meta( $page->ID, '_wp_page_template', '' === $template ? 'default' : $template );
			}
			update_post_meta( $page->ID, PageInstaller::OWNER_TEXT_META, 1 );
			WP_CLI::log( 'updated ' . $line . ', marked as owner text' );
		}
		WP_CLI::success( $apply ? 'Done.' : 'Nothing written (add --apply).' );
	}

	/**
	 * Create the test users and the sample menus (local sites only).
	 *
	 * Users: test_customer, test_kitchen and test_admin. Each gets a new
	 * random password, printed here only; running it again resets them.
	 *
	 * Menus: sample meals (pz_meal posts marked _pz_sample) with ingredients
	 * and allergens, and published Veg / Non-Veg / Mixed menus for this week
	 * and next week, so /account/meals can be tested. Safe to rerun.
	 *
	 * ## OPTIONS
	 *
	 * [--only=<what>]
	 * : Seed only "users" or only "menus". Default: both.
	 *
	 * ## EXAMPLES
	 *
	 *     wp pz seed
	 *     wp pz seed --only=menus
	 *
	 * @param array<int, string>    $args       Positional arguments (none).
	 * @param array<string, string> $assoc_args Options.
	 */
	public function seed( array $args = array(), array $assoc_args = array() ): void {
		if ( ! Environment::allows_dev_tools( wp_get_environment_type() ) ) {
			WP_CLI::error( 'wp pz seed runs only on local sites (environment type "local"), never on staging or production.' );
		}

		$only = (string) ( $assoc_args['only'] ?? '' );
		if ( '' === $only || 'menus' === $only ) {
			$report = SampleMenus::run();
			WP_CLI::success( sprintf( 'Sample menus: %d meals, %d template cells (week 1), %d menus published (%s to %s).', $report['meals'], $report['cells'], $report['menus'], $report['from'], $report['to'] ) );
		}
		if ( 'menus' === $only ) {
			return;
		}

		$rows = array();

		foreach ( self::TEST_USERS as $login => $role ) {
			$password = wp_generate_password( 20, false ); // Letters and digits only: easy to copy.
			$user     = get_user_by( 'login', $login );

			if ( $user ) {
				wp_set_password( $password, $user->ID );
				$user->set_role( $role );
				$action = 'password reset';
			} else {
				$user_id = wp_insert_user(
					array(
						'user_login'   => $login,
						'user_pass'    => $password,
						'user_email'   => $login . '@pazhamei.test',
						'display_name' => ucwords( str_replace( '_', ' ', $login ) ),
						'role'         => $role,
					)
				);
				if ( is_wp_error( $user_id ) ) {
					WP_CLI::warning( "Could not create {$login}: " . $user_id->get_error_message() );
					continue;
				}
				$action = 'created';
			}

			$rows[] = array(
				'user'     => $login,
				'role'     => $role,
				'action'   => $action,
				'password' => $password,
			);
		}

		// Printed to the terminal only; never written to a file.
		WP_CLI\Utils\format_items( 'table', $rows, array( 'user', 'role', 'action', 'password' ) );
		WP_CLI::success( 'Test users ready. Copy the passwords now: they are not stored anywhere else.' );
	}
}
