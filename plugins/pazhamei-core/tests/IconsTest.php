<?php
/**
 * Icons: Font Awesome Free as inline SVG, no text symbols left in the stylesheets.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Tests;

use Pazhamei\Storefront\Icons;
use PHPUnit\Framework\TestCase;

/**
 * Tests for Storefront\Icons and the icon CSS.
 */
final class IconsTest extends TestCase {

	/** The wp-content folder. */
	private static function root(): string {
		return dirname( __DIR__, 3 );
	}

	/**
	 * Theme and plugin stylesheets (not vendor or build output).
	 *
	 * @return string[]
	 */
	private static function stylesheets(): array {
		$files = array_merge(
			glob( self::root() . '/themes/pazhamei-theme/assets/css/*.css' ),
			glob( self::root() . '/plugins/pazhamei-core/assets/css/*.css' ),
			glob( self::root() . '/plugins/pazhamei-core/blocks/*/style.css' )
		);
		return array_values( array_filter( $files ) );
	}

	public function test_icon_file_keeps_the_font_awesome_licence(): void {
		$source = (string) file_get_contents( self::root() . '/plugins/pazhamei-core/includes/Storefront/Icons.php' );
		$this->assertStringContainsString( 'Font Awesome Free', $source );
		$this->assertStringContainsString( 'https://fontawesome.com/license/free', $source );
		$this->assertStringContainsString( 'CC BY 4.0', $source );
	}

	public function test_decorative_icons_are_hidden_from_screen_readers(): void {
		$svg = Icons::svg( 'phone', 22 );
		$this->assertStringStartsWith( '<svg class="pz-icon pz-icon--phone"', $svg );
		$this->assertStringContainsString( 'viewBox="0 0 512 512"', $svg );
		$this->assertStringContainsString( 'aria-hidden="true" focusable="false"', $svg );
		$this->assertStringContainsString( 'fill="currentColor"', $svg, 'Icons take the text colour' );
		$this->assertStringNotContainsString( 'role="img"', $svg );
	}

	public function test_labelled_icons_are_announced(): void {
		$svg = Icons::svg( 'lock', 12, '', 'Locked <now>' );
		$this->assertStringContainsString( 'role="img" aria-label="Locked &lt;now&gt;"', $svg );
		$this->assertStringNotContainsString( 'aria-hidden', $svg );
	}

	public function test_unknown_icon_is_empty(): void {
		$this->assertSame( '', Icons::svg( 'rocket' ) );
		$this->assertFalse( Icons::has( 'rocket' ) );
	}

	public function test_css_variables_exist_for_every_icon_the_stylesheets_use(): void {
		$css = Icons::css();
		foreach ( Icons::CSS_ICONS as $name ) {
			$this->assertTrue( Icons::has( $name ), $name );
			$this->assertStringContainsString( '--pz-fa-' . $name . ':url("data:image/svg+xml,', $css );
		}
		$this->assertStringNotContainsString( '"', str_replace( array( 'url("', '")' ), '', $css ), 'The SVG is URL-encoded, so no stray quotes' );

		foreach ( self::stylesheets() as $file ) {
			preg_match_all( '/var\(--pz-fa-([a-z-]+)\)/', (string) file_get_contents( $file ), $used );
			foreach ( $used[1] as $name ) {
				$this->assertContains( $name, Icons::CSS_ICONS, basename( $file ) . ' uses --pz-fa-' . $name );
			}
		}
	}

	public function test_no_text_symbols_are_drawn_as_icons_in_css(): void {
		foreach ( self::stylesheets() as $file ) {
			preg_match_all( '/content:\s*"([^"]+)"/u', (string) file_get_contents( $file ), $found );
			$this->assertSame( array(), $found[1], basename( $file ) . ' draws text in content:' );
		}
	}

	public function test_no_emoji_or_arrow_symbols_in_templates(): void {
		$files = array_merge(
			glob( self::root() . '/themes/pazhamei-theme/patterns/*.php' ),
			glob( self::root() . '/themes/pazhamei-theme/parts/*.html' ),
			glob( self::root() . '/plugins/pazhamei-core/blocks/*/render.php' )
		);
		foreach ( $files as $file ) {
			foreach ( explode( "\n", (string) file_get_contents( $file ) ) as $number => $line ) {
				$code = trim( $line );
				if ( preg_match( '#^(\*|//|/\*)#', $code ) ) {
					continue; // A comment.
				}
				// "Pazhamei → Settings" names a wp-admin menu in editor-only notes: words, not an icon.
				$code = (string) preg_replace( '/Pazhamei → Settings/u', '', $code );
				$this->assertDoesNotMatchRegularExpression(
					'/[\x{2190}-\x{21FF}\x{2300}-\x{23FF}\x{25A0}-\x{27BF}\x{2B00}-\x{2BFF}\x{1F300}-\x{1FAFF}]/u',
					$code,
					basename( dirname( $file ) ) . '/' . basename( $file ) . ':' . ( $number + 1 )
				);
			}
		}
	}
}
