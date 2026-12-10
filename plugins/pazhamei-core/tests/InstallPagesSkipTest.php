<?php
/**
 * Tests for `wp pz install-pages --skip`: turning the option text into page paths.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Tests;

use Pazhamei\Install\PageInstaller;
use PHPUnit\Framework\TestCase;

/**
 * The pages named in --skip are left exactly as they are; this checks how the names are read.
 */
final class InstallPagesSkipTest extends TestCase {

	public function test_reads_comma_separated_paths(): void {
		$this->assertSame(
			array( 'terms', 'privacy-policy', 'refund-policy', 'delivery-policy' ),
			PageInstaller::skip_paths( 'terms,privacy-policy,refund-policy,delivery-policy' )
		);
	}

	public function test_trims_spaces_slashes_and_case(): void {
		$this->assertSame(
			array( 'terms', 'kitchen/allergens' ),
			PageInstaller::skip_paths( ' /Terms/ , kitchen/allergens/ ' )
		);
	}

	public function test_drops_empty_entries_and_duplicates(): void {
		$this->assertSame( array( 'terms' ), PageInstaller::skip_paths( 'terms,,TERMS, ,/' ) );
	}

	public function test_nothing_to_skip_by_default(): void {
		$this->assertSame( array(), PageInstaller::skip_paths( '' ) );
	}
}
