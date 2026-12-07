<?php
/**
 * Tests for MenuBoard: customers see published menus only, in plate order.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Tests;

use Pazhamei\Domain\MenuBoard;
use PHPUnit\Framework\TestCase;

/**
 * Publish visibility.
 */
final class MenuPublishTest extends TestCase {

	/**
	 * One menu item row as the repository returns it.
	 */
	private static function row( string $date, string $type, string $status, string $slot, int $meal ): array {
		return array(
			'menu_date' => $date,
			'meal_type' => $type,
			'status'    => $status,
			'slot'      => $slot,
			'meal_id'   => $meal,
		);
	}

	public function test_drafts_are_never_shown(): void {
		$rows = array(
			self::row( '2026-12-07', 'VEG', 'published', 'grain', 11 ),
			self::row( '2026-12-07', 'NONVEG', 'draft', 'grain', 21 ),
			self::row( '2026-12-08', 'VEG', 'draft', 'grain', 12 ),
		);
		$this->assertSame( array( '2026-12-07' => array( 'VEG' => array( 'grain' => 11 ) ) ), MenuBoard::visible( $rows ) );
	}

	public function test_unpublishing_hides_the_menu_again(): void {
		$published = array( self::row( '2026-12-07', 'VEG', 'published', 'grain', 11 ) );
		$this->assertNotEmpty( MenuBoard::visible( $published ) );

		$published[0]['status'] = 'draft';
		$this->assertSame( array(), MenuBoard::visible( $published ) );
	}

	public function test_items_come_in_plate_order(): void {
		$rows = array(
			self::row( '2026-12-07', 'VEG', 'published', 'finish', 15 ),
			self::row( '2026-12-07', 'VEG', 'published', 'grain', 11 ),
			self::row( '2026-12-07', 'VEG', 'published', 'gravy', 13 ),
		);
		$this->assertSame( array( 'grain', 'gravy', 'finish' ), array_keys( MenuBoard::visible( $rows )['2026-12-07']['VEG'] ) );
	}

	public function test_an_old_item_without_a_slot_still_shows_last(): void {
		$rows = array(
			self::row( '2026-12-07', 'VEG', 'published', '', 99 ),
			self::row( '2026-12-07', 'VEG', 'published', 'grain', 11 ),
		);
		$this->assertSame( array( 11, 99 ), array_values( MenuBoard::visible( $rows )['2026-12-07']['VEG'] ) );
	}
}
