<?php
/**
 * ManageContentController: REST routes of the Enquiries, Support and Settings
 * screens in /manage.
 *
 *   POST /wp-json/pz/v1/manage/enquiries         { id, status, notes }
 *   GET  /wp-json/pz/v1/manage/enquiries/export  { text } (CSV, rate-limited)
 *   POST /wp-json/pz/v1/manage/support           { op: reply | status, ticket, ... }
 *   POST /wp-json/pz/v1/manage/settings          { op: operations | contact | sharing | holiday_add | holiday_remove, ... }
 *
 * Every route needs a "wp_rest" nonce AND a capability: pz_manage_customers
 * for enquiries and support, pz_manage_settings for settings. The services
 * check the values and write the change log.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Rest;

use Pazhamei\Domain\RuleViolation;
use Pazhamei\Services\ManageEnquiries;
use Pazhamei\Services\ManageSettings;
use Pazhamei\Services\ManageSupport;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Enquiries, support and settings routes.
 */
final class ManageContentController {

	/**
	 * Register on rest_api_init.
	 */
	public static function register(): void {
		add_action( 'rest_api_init', array( self::class, 'routes' ) );
	}

	/**
	 * Route table.
	 */
	public static function routes(): void {
		$route = static function ( string $path, string $callback, string $cap, string $method = WP_REST_Server::CREATABLE ): void {
			register_rest_route(
				Guard::NAMESPACE,
				$path,
				array(
					'methods'             => $method,
					'callback'            => array( self::class, $callback ),
					'permission_callback' => Guard::needs( $cap ),
				)
			);
		};
		$route( '/manage/enquiries', 'enquiries', 'pz_manage_customers' );
		$route( '/manage/enquiries/export', 'enquiries_export', 'pz_manage_customers', WP_REST_Server::READABLE );
		$route( '/manage/support', 'support', 'pz_manage_customers' );
		$route( '/manage/settings', 'settings', 'pz_manage_settings' );
	}

	/**
	 * Save an enquiry's status and notes.
	 *
	 * @param WP_REST_Request $request Request.
	 */
	public static function enquiries( WP_REST_Request $request ): WP_REST_Response {
		return Guard::reply(
			static function () use ( $request ) {
				$in = (array) $request->get_json_params();
				return array( 'message' => ManageEnquiries::save( (int) ( $in['id'] ?? 0 ), sanitize_key( (string) ( $in['status'] ?? '' ) ), sanitize_textarea_field( (string) ( $in['notes'] ?? '' ) ), Guard::actor() ) );
			}
		);
	}

	/**
	 * The enquiries as CSV text (rate-limited).
	 */
	public static function enquiries_export(): WP_REST_Response {
		return Guard::reply( static fn() => array( 'text' => ManageEnquiries::export( get_current_user_id() ) ) );
	}

	/**
	 * Reply to a ticket or change its status.
	 *
	 * @param WP_REST_Request $request Request.
	 */
	public static function support( WP_REST_Request $request ): WP_REST_Response {
		return Guard::reply(
			static function () use ( $request ) {
				$in     = (array) $request->get_json_params();
				$ticket = (int) ( $in['ticket'] ?? 0 );
				switch ( (string) ( $in['op'] ?? '' ) ) {
					case 'reply':
						return array( 'message' => ManageSupport::reply( $ticket, sanitize_textarea_field( (string) ( $in['body'] ?? '' ) ), ! empty( $in['close'] ), Guard::actor() ) );
					case 'status':
						return array( 'message' => ManageSupport::set_status( $ticket, sanitize_key( (string) ( $in['status'] ?? '' ) ), Guard::actor() ) );
				}
				throw new RuleViolation( 'unknown_action', 'Unknown action.' );
			}
		);
	}

	/**
	 * Save a settings group or change holidays.
	 *
	 * @param WP_REST_Request $request Request.
	 */
	public static function settings( WP_REST_Request $request ): WP_REST_Response {
		return Guard::reply(
			static function () use ( $request ) {
				$in    = (array) $request->get_json_params();
				$op    = (string) ( $in['op'] ?? '' );
				$actor = Guard::actor();
				if ( in_array( $op, ManageSettings::GROUPS, true ) ) {
					return array( 'message' => ManageSettings::save( $op, $in, $actor ) );
				}
				if ( 'holiday_add' === $op ) {
					return array( 'message' => ManageSettings::add_holiday( sanitize_text_field( (string) ( $in['date'] ?? '' ) ), (string) ( $in['label'] ?? '' ), ! empty( $in['confirm_locked'] ), $actor ) );
				}
				if ( 'holiday_remove' === $op ) {
					return array( 'message' => ManageSettings::remove_holiday( sanitize_text_field( (string) ( $in['date'] ?? '' ) ), $actor ) );
				}
				throw new RuleViolation( 'unknown_action', 'Unknown action.' );
			}
		);
	}
}
