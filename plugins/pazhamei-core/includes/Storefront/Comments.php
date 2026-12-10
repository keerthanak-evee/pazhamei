<?php
/**
 * Comments: no comments or pingbacks on pages and posts.
 *
 * The theme's templates have no Comments block, and the installer closes
 * comments for new pages (default_comment_status). This filter closes them
 * on existing pages and posts too without editing them, so Jetpack's own
 * comment form (WordPress.com) has nothing to show either.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Storefront;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Comments closed.
 */
final class Comments {

	/**
	 * Add the hooks.
	 */
	public static function register(): void {
		add_filter( 'comments_open', array( self::class, 'closed' ), 20, 2 );
		add_filter( 'pings_open', array( self::class, 'closed' ), 20, 2 );
	}

	/**
	 * Closed for pages and posts.
	 *
	 * @param bool $open    Open so far.
	 * @param int  $post_id Post.
	 */
	public static function closed( $open, $post_id ) {
		return in_array( get_post_type( (int) $post_id ), array( 'page', 'post' ), true ) ? false : $open;
	}
}
