<?php
/**
 * Testimonials: the Home testimonials section stays hidden while any quote is a placeholder.
 *
 * Owner decision (10 Dec 2026): hide the whole section automatically while
 * any testimonial still contains "[EDIT"; the owner puts real ones in on
 * production. The section is the group with the class "pz-testimonials"
 * (pattern home-testimonials). It is still visible in the editor.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Storefront;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Placeholder testimonials hidden.
 */
final class Testimonials {

	/** Class on the section's outer group. */
	public const CLASS_NAME = 'pz-testimonials';

	/**
	 * Add the hooks.
	 */
	public static function register(): void {
		add_filter( 'render_block_core/group', array( self::class, 'render_group' ), 10, 2 );
	}

	/**
	 * Drop the section's HTML while it holds a placeholder.
	 *
	 * @param string               $html  Group HTML.
	 * @param array<string, mixed> $block Parsed block.
	 */
	public static function render_group( $html, $block ) {
		$classes = (string) ( $block['attrs']['className'] ?? '' );
		return self::visible( $classes, (string) $html ) ? $html : '';
	}

	/**
	 * Should a group be shown? (Plain PHP, unit-tested.)
	 *
	 * @param string $classes The group's extra classes.
	 * @param string $html    Its HTML.
	 */
	public static function visible( string $classes, string $html ): bool {
		$marked = in_array( self::CLASS_NAME, preg_split( '/\s+/', trim( $classes ) ) ?: array(), true );
		// Older copies of the section have no class: a group holding testimonial quotes and
		// at most one heading is the section itself (a group wrapping a whole page has more).
		$older = ! $marked && false !== strpos( $html, 'is-style-pz-testimonial' ) && substr_count( $html, '<h2' ) <= 1;
		if ( ! $marked && ! $older ) {
			return true;
		}
		return false === strpos( $html, '[EDIT' );
	}
}
