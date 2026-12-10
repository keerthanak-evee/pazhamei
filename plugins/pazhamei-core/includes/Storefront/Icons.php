<?php
/**
 * Icons: small inline SVG icons, written by hand (no icon font, no CDN).
 *
 * Every icon is decorative (aria-hidden, not focusable): the link or text next
 * to it carries the meaning (aria-label or visible words). They take the
 * colour of the text around them (currentColor), except the veg / non-veg
 * marks, which use the standard Indian food-label colours.
 *
 * Plain PHP, unit-tested.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Storefront;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Inline SVG icons.
 */
final class Icons {

	/** Veg mark colour (green). */
	public const VEG = '#1a7f37';

	/** Non-veg mark colour (brown). */
	public const NONVEG = '#7b3f00';

	/** Shapes inside a 24×24 box, drawn with currentColor. */
	private const PATHS = array(
		'phone'     => '<path fill="currentColor" d="M6.6 10.8a15.1 15.1 0 0 0 6.6 6.6l2.2-2.2a1 1 0 0 1 1-.25 11.4 11.4 0 0 0 3.6.57 1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1c0 1.25.2 2.45.57 3.57a1 1 0 0 1-.25 1z"/>',
		'whatsapp'  => '<path fill="currentColor" d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm0 18.2a8.2 8.2 0 0 1-4.2-1.15l-.3-.18-3 .78.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2zm4.5-6.1c-.25-.12-1.47-.72-1.7-.8s-.4-.12-.56.12-.64.8-.79.97-.29.18-.54.06a6.7 6.7 0 0 1-3.3-2.9c-.25-.43.25-.4.71-1.33a.45.45 0 0 0-.02-.42c-.06-.12-.56-1.34-.76-1.84s-.4-.42-.56-.43h-.48a.92.92 0 0 0-.66.31 2.8 2.8 0 0 0-.87 2.07 4.85 4.85 0 0 0 1.02 2.58 11.1 11.1 0 0 0 4.25 3.75c1.58.68 2.2.74 2.99.62a2.55 2.55 0 0 0 1.68-1.18 2.08 2.08 0 0 0 .14-1.18c-.06-.1-.22-.17-.47-.29z"/>',
		'instagram' => '<path fill="none" stroke="currentColor" stroke-width="2" d="M7 3h10a4 4 0 0 1 4 4v10a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4V7a4 4 0 0 1 4-4z"/><circle cx="12" cy="12" r="4" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="17.5" cy="6.5" r="1.2" fill="currentColor"/>',
		'facebook'  => '<path fill="currentColor" d="M13.5 21v-7.5h2.5l.4-3h-2.9V8.6c0-.86.25-1.45 1.5-1.45h1.5V4.5a20 20 0 0 0-2.2-.12c-2.2 0-3.7 1.34-3.7 3.8v2.3H8.1v3h2.5V21z"/>',
		'mail'      => '<path fill="none" stroke="currentColor" stroke-width="2" d="M3 6h18v12H3z"/><path fill="none" stroke="currentColor" stroke-width="2" d="m3 7 9 6 9-6"/>',
		'close'     => '<path fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" d="M6 6l12 12M18 6 6 18"/>',
	);

	/**
	 * A decorative icon.
	 *
	 * @param string $name  One of the PATHS keys.
	 * @param int    $size  Width and height in pixels.
	 * @param string $class Extra class.
	 */
	public static function svg( string $name, int $size = 20, string $class = '' ): string {
		$paths = self::PATHS[ $name ] ?? '';
		if ( '' === $paths ) {
			return '';
		}
		return '<svg class="pz-icon pz-icon--' . $name . ( '' !== $class ? ' ' . htmlspecialchars( $class, ENT_QUOTES ) : '' ) . '" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . $paths . '</svg>';
	}

	/**
	 * The veg / non-veg mark: a square outline with a dot inside (the standard food label).
	 * Mixed shows both marks. With $label, a screen reader hears "Vegetarian" etc.
	 *
	 * @param string $type  VEG, NONVEG or MIXED (any case; "non-veg" works too).
	 * @param int    $size  Size of one mark in pixels.
	 * @param bool   $label Add a hidden text label for screen readers.
	 */
	public static function diet_mark( string $type, int $size = 16, bool $label = false ): string {
		$type = strtoupper( str_replace( array( '-', ' ', '_' ), '', $type ) );
		$one  = static function ( string $color ) use ( $size ): string {
			return '<svg class="pz-diet-mark__icon" width="' . $size . '" height="' . $size . '" viewBox="0 0 16 16" aria-hidden="true" focusable="false"><rect x="1" y="1" width="14" height="14" rx="1.5" fill="#fff" stroke="' . $color . '" stroke-width="1.6"/><circle cx="8" cy="8" r="3.6" fill="' . $color . '"/></svg>';
		};
		switch ( $type ) {
			case 'VEG':
				$icons = $one( self::VEG );
				$text  = 'Vegetarian';
				break;
			case 'NONVEG':
				$icons = $one( self::NONVEG );
				$text  = 'Non-vegetarian';
				break;
			case 'MIXED':
				$icons = $one( self::VEG ) . $one( self::NONVEG );
				$text  = 'Vegetarian and non-vegetarian';
				break;
			default:
				return '';
		}
		$sr = $label ? '<span class="screen-reader-text">' . $text . '</span>' : '';
		return '<span class="pz-diet-mark pz-diet-mark--' . strtolower( $type ) . '">' . $icons . $sr . '</span>';
	}
}
