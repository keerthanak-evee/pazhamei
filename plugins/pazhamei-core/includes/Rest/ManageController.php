<?php
/**
 * ManageController: REST routes of the admin portal (/manage).
 *
 *   POST /wp-json/pz/v1/manage/customers/<id>/action   { op, reason, ... }
 *
 * One route carries every action on a customer's packs and days (see
 * Services\ManageActions for the list) plus "Mark as verified" and "Resend
 * link". Each request needs a "wp_rest" nonce AND the capabilities
 * pz_manage_subscriptions and pz_manage_customers (the page guard alone is
 * never enough). The customer in the address must really be a customer
 * account, so staff accounts can't be reached through this route, and every
 * action needs a reason, which the change log keeps.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Rest;

use Pazhamei\Domain\ManageReason;
use Pazhamei\Domain\RuleViolation;
use Pazhamei\Services\EmailVerificationService;
use Pazhamei\Services\Engine;
use Pazhamei\Services\ManageActions;
use Pazhamei\Services\ManageCustomers;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin portal routes.
 */
final class ManageController {

	/** Actions that need WordPress (not the engine): the account's email check. */
	public const ACCOUNT_OPS = array( 'mark_verified', 'resend_link' );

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
		register_rest_route(
			Guard::NAMESPACE,
			'/manage/customers/(?P<id>\d+)/action',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( self::class, 'action' ),
				'permission_callback' => array( self::class, 'allowed' ),
				'args'                => array(
					'op'         => array(
						'type'     => 'string',
						'required' => true,
						'enum'     => array_merge( ManageActions::OPS, self::ACCOUNT_OPS ),
					),
					'reason'     => array( 'type' => 'string', 'default' => '', 'sanitize_callback' => 'sanitize_text_field' ),
					'pack_id'    => array( 'type' => 'integer', 'default' => 0, 'sanitize_callback' => 'absint' ),
					'date'       => array( 'type' => 'string', 'default' => '', 'sanitize_callback' => 'sanitize_text_field' ),
					'start_date' => array( 'type' => 'string', 'default' => '', 'sanitize_callback' => 'sanitize_text_field' ),
					'end_date'   => array( 'type' => 'string', 'default' => '', 'sanitize_callback' => 'sanitize_text_field' ),
					'open_ended' => array( 'type' => 'boolean', 'default' => false ),
					'days'       => array( 'type' => 'integer', 'default' => 0, 'sanitize_callback' => 'absint' ),
					'meal_type'  => array( 'type' => 'string', 'default' => '', 'sanitize_callback' => 'sanitize_text_field' ),
				),
			)
		);
	}

	/**
	 * Nonce plus both admin capabilities.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return true|WP_Error
	 */
	public static function allowed( WP_REST_Request $request ) {
		$first = Guard::needs( 'pz_manage_subscriptions' )( $request );
		if ( true !== $first ) {
			return $first;
		}
		return Guard::needs( 'pz_manage_customers' )( $request );
	}

	/**
	 * Run one action for a customer.
	 *
	 * @param WP_REST_Request $request Request.
	 */
	public static function action( WP_REST_Request $request ): WP_REST_Response {
		return Guard::reply(
			static function () use ( $request ) {
				$id = (int) $request['id'];
				if ( ! ManageCustomers::is_customer( $id ) ) {
					throw new RuleViolation( 'not_found', 'That customer does not exist.' );
				}
				$op    = (string) $request['op'];
				$actor = Guard::actor();
				if ( in_array( $op, self::ACCOUNT_OPS, true ) ) {
					return array( 'message' => self::account_op( $op, $id, (string) $request['reason'], $actor ) );
				}
				return array( 'message' => ManageActions::run( Engine::live(), $op, $id, $request->get_params(), $actor ) );
			}
		);
	}

	/**
	 * "Mark as verified" and "Resend link", with the audit entry.
	 *
	 * @param string                $op     mark_verified or resend_link.
	 * @param int                   $id     Customer.
	 * @param string                $reason Why.
	 * @param \Pazhamei\Domain\Actor $actor  The admin.
	 * @throws RuleViolation When the account is already verified or the email did not go out.
	 */
	private static function account_op( string $op, int $id, string $reason, $actor ): string {
		$reason = ManageReason::need( $reason );
		if ( EmailVerificationService::is_verified( $id ) ) {
			throw new RuleViolation( 'already_verified', 'This account is already verified.' );
		}
		$engine = Engine::live();
		if ( 'mark_verified' === $op ) {
			EmailVerificationService::mark_verified( $id );
			$engine->log( 'customer', $id, 'email_verified_by_admin', array( 'verified' => false ), array( 'verified' => true ), $actor, $reason );
			return 'Marked as verified. The customer can sign in and check out now.';
		}
		if ( ! EmailVerificationService::send( $id ) ) {
			throw new RuleViolation( 'send_failed', 'The email could not be sent. Check the Email log.' );
		}
		$engine->log( 'customer', $id, 'verification_link_resent', null, null, $actor, $reason );
		return 'A new confirmation link was sent to the customer.';
	}
}
