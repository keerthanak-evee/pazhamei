<?php
/**
 * ManageSettingsController: REST routes of the admin portal screens that are
 * not about one customer (Plans, Coupons, Delivery areas, Deliveries notes).
 *
 *   POST /wp-json/pz/v1/manage/plans          prices, names, texts, trial, order rules
 *   POST /wp-json/pz/v1/manage/coupons        { op: save | enable | disable, ... }
 *   POST /wp-json/pz/v1/manage/areas          { op: save | on | off | import, ... }
 *   GET  /wp-json/pz/v1/manage/areas/export   { text } (CSV, rate-limited)
 *   POST /wp-json/pz/v1/manage/delivery-note  { customer_id, date, note }
 *
 * Every route needs a "wp_rest" nonce AND a capability: pz_manage_settings
 * for plans, coupons and areas, pz_manage_subscriptions for delivery notes.
 * The services check the values and write the change log.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Rest;

use Pazhamei\Domain\RuleViolation;
use Pazhamei\Services\ManageAreas;
use Pazhamei\Services\ManageCoupons;
use Pazhamei\Services\ManageDeliveries;
use Pazhamei\Services\ManagePlans;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings-style admin routes.
 */
final class ManageSettingsController {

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
		$post = static function ( string $path, string $callback, string $cap ): void {
			register_rest_route(
				Guard::NAMESPACE,
				$path,
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( self::class, $callback ),
					'permission_callback' => Guard::needs( $cap ),
				)
			);
		};
		$post( '/manage/plans', 'plans', 'pz_manage_settings' );
		$post( '/manage/coupons', 'coupons', 'pz_manage_settings' );
		$post( '/manage/areas', 'areas', 'pz_manage_settings' );
		$post( '/manage/delivery-note', 'delivery_note', 'pz_manage_subscriptions' );
		register_rest_route(
			Guard::NAMESPACE,
			'/manage/areas/export',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( self::class, 'areas_export' ),
				'permission_callback' => Guard::needs( 'pz_manage_settings' ),
			)
		);
	}

	/**
	 * Save the Plans screen.
	 *
	 * @param WP_REST_Request $request Request.
	 */
	public static function plans( WP_REST_Request $request ): WP_REST_Response {
		return Guard::reply( static fn() => array( 'message' => ManagePlans::save( (array) $request->get_json_params(), Guard::actor() ) ) );
	}

	/**
	 * Create, edit, enable or disable a coupon.
	 *
	 * @param WP_REST_Request $request Request.
	 */
	public static function coupons( WP_REST_Request $request ): WP_REST_Response {
		return Guard::reply(
			static function () use ( $request ) {
				$in = (array) $request->get_json_params();
				$id = (int) ( $in['id'] ?? 0 );
				switch ( (string) ( $in['op'] ?? '' ) ) {
					case 'save':
						return array( 'message' => ManageCoupons::save( $in, Guard::actor() ) );
					case 'enable':
						return array( 'message' => ManageCoupons::set_enabled( $id, true, Guard::actor() ) );
					case 'disable':
						return array( 'message' => ManageCoupons::set_enabled( $id, false, Guard::actor() ) );
				}
				throw new RuleViolation( 'unknown_action', 'Unknown action.' );
			}
		);
	}

	/**
	 * Add or change an area, turn one off or on, or import a CSV.
	 *
	 * @param WP_REST_Request $request Request.
	 */
	public static function areas( WP_REST_Request $request ): WP_REST_Response {
		return Guard::reply(
			static function () use ( $request ) {
				$in    = (array) $request->get_json_params();
				$actor = Guard::actor();
				switch ( (string) ( $in['op'] ?? '' ) ) {
					case 'save':
						return array( 'message' => ManageAreas::save( $in, $actor ) );
					case 'on':
					case 'off':
						return array( 'message' => ManageAreas::set_active( sanitize_text_field( (string) ( $in['pincode'] ?? '' ) ), 'on' === $in['op'], $actor ) );
					case 'import':
						return array( 'message' => ManageAreas::import( (string) ( $in['csv'] ?? '' ), $actor ) );
				}
				throw new RuleViolation( 'unknown_action', 'Unknown action.' );
			}
		);
	}

	/**
	 * The areas as CSV text (rate-limited).
	 */
	public static function areas_export(): WP_REST_Response {
		return Guard::reply( static fn() => array( 'text' => ManageAreas::export( get_current_user_id() ) ) );
	}

	/**
	 * Save a delivery follow-up note.
	 *
	 * @param WP_REST_Request $request Request.
	 */
	public static function delivery_note( WP_REST_Request $request ): WP_REST_Response {
		return Guard::reply(
			static function () use ( $request ) {
				$in = (array) $request->get_json_params();
				return array( 'message' => ManageDeliveries::save_note( (int) ( $in['customer_id'] ?? 0 ), sanitize_text_field( (string) ( $in['date'] ?? '' ) ), sanitize_textarea_field( (string) ( $in['note'] ?? '' ) ), Guard::actor() ) );
			}
		);
	}
}
