<?php
/**
 * AdminUi: small helpers shared by the Phase 5 wp-admin screens.
 *
 * - who may use them (the pz_manage_subscriptions capability, which the
 *   administrator has) and the Actor written to the change log;
 * - forms that post to admin-post.php with a nonce;
 * - a redirect back with a short "done" or "refused" notice.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Admin;

use Pazhamei\Domain\Actor;
use Pazhamei\Services\ClientIp;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shared admin helpers.
 */
final class AdminUi {

	/** The capability every Phase 5 screen needs. */
	public const CAP = 'pz_manage_subscriptions';

	/**
	 * May the signed-in user use the owner's tools?
	 */
	public static function allowed(): bool {
		return current_user_can( self::CAP );
	}

	/**
	 * Stop anyone else. Call at the start of every screen and handler.
	 */
	public static function require_access(): void {
		if ( ! self::allowed() ) {
			wp_die( esc_html__( 'Only the owner can use this page.', 'pazhamei-core' ), 403 );
		}
	}

	/**
	 * The signed-in admin as an Actor for the change log.
	 */
	public static function actor(): Actor {
		return new Actor( get_current_user_id(), 'admin', ClientIp::from_server( $_SERVER ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Validated as an IP inside from_server().
	}

	/**
	 * A person's name for screens and logs; "System" for 0.
	 *
	 * @param int $user_id User ID.
	 */
	public static function name( int $user_id ): string {
		if ( $user_id <= 0 ) {
			return 'System';
		}
		$user = get_userdata( $user_id );
		return $user ? $user->display_name : '#' . $user_id;
	}

	/**
	 * URL of a Pazhamei admin page.
	 *
	 * @param string               $page Page slug.
	 * @param array<string, mixed> $args Extra query arguments.
	 */
	public static function url( string $page, array $args = array() ): string {
		return add_query_arg( array_merge( array( 'page' => $page ), $args ), admin_url( 'admin.php' ) );
	}

	/**
	 * Redirect back to a screen with a notice, and stop.
	 *
	 * @param string               $page  Page slug.
	 * @param array<string, mixed> $args  Query arguments to keep.
	 * @param string               $ok    Message when it worked ('' if not).
	 * @param string               $error Message when it was refused ('' if not).
	 */
	public static function back( string $page, array $args, string $ok, string $error = '' ): void {
		if ( '' !== $ok ) {
			$args['pz_ok'] = rawurlencode( substr( $ok, 0, 300 ) );
		}
		if ( '' !== $error ) {
			$args['pz_err'] = rawurlencode( substr( $error, 0, 300 ) );
		}
		wp_safe_redirect( self::url( $page, $args ) );
		exit;
	}

	/**
	 * Print the notice from the redirect, if any.
	 */
	public static function notices(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Only reads a message to show; nothing is changed.
		if ( ! empty( $_GET['pz_ok'] ) ) {
			echo '<div class="notice notice-success"><p>' . esc_html( rawurldecode( sanitize_text_field( wp_unslash( (string) $_GET['pz_ok'] ) ) ) ) . '</p></div>';
		}
		if ( ! empty( $_GET['pz_err'] ) ) {
			echo '<div class="notice notice-error"><p>' . esc_html( rawurldecode( sanitize_text_field( wp_unslash( (string) $_GET['pz_err'] ) ) ) ) . '</p></div>';
		}
		// phpcs:enable
	}

	/**
	 * Open a form that posts to admin-post.php with a nonce.
	 *
	 * @param string               $action admin-post action.
	 * @param array<string, mixed> $hidden Hidden fields.
	 * @param string               $class  CSS class.
	 */
	public static function form_open( string $action, array $hidden = array(), string $class = '' ): void {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"' . ( '' !== $class ? ' class="' . esc_attr( $class ) . '"' : '' ) . '>';
		echo '<input type="hidden" name="action" value="' . esc_attr( $action ) . '">';
		wp_nonce_field( $action );
		foreach ( $hidden as $name => $value ) {
			echo '<input type="hidden" name="' . esc_attr( (string) $name ) . '" value="' . esc_attr( (string) $value ) . '">';
		}
	}

	/**
	 * Read a trimmed text field from the posted form.
	 *
	 * @param string $key Field name.
	 */
	public static function post( string $key ): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Handlers call check_admin_referer() first.
		return isset( $_POST[ $key ] ) ? trim( sanitize_textarea_field( wp_unslash( (string) $_POST[ $key ] ) ) ) : '';
	}

	/**
	 * Read a trimmed query-string field.
	 *
	 * @param string $key Field name.
	 */
	public static function get( string $key ): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only filters.
		return isset( $_GET[ $key ] ) ? trim( sanitize_text_field( wp_unslash( (string) $_GET[ $key ] ) ) ) : '';
	}
}
