<?php
/**
 * Tests for kitchen portal access: kitchen staff and admins may open
 * /kitchen, customers and visitors may not, and only the kitchen roles
 * carry pz_view_kitchen (which the kitchen blocks check). The retired
 * Production and Dispatch pages redirect to /kitchen/.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Tests;

use Pazhamei\Access\MovedPages;
use Pazhamei\Access\Portals;
use Pazhamei\Install\Roles;
use PHPUnit\Framework\TestCase;

/**
 * Kitchen access.
 */
final class KitchenAccessTest extends TestCase {

	public function test_kitchen_staff_and_admins_may_open_the_kitchen_portal(): void {
		$this->assertTrue( Portals::can_open( Portals::KITCHEN, array( 'pz_kitchen' ) ) );
		$this->assertTrue( Portals::can_open( Portals::KITCHEN, array( 'pz_admin' ) ) );
		$this->assertTrue( Portals::can_open( Portals::KITCHEN, array( 'administrator' ) ) );
	}

	public function test_customers_and_visitors_are_blocked(): void {
		$this->assertFalse( Portals::can_open( Portals::KITCHEN, array( 'customer' ) ) );
		$this->assertFalse( Portals::can_open( Portals::KITCHEN, array() ) );
		$this->assertTrue( Portals::requires_login( Portals::KITCHEN ) );
	}

	public function test_only_kitchen_roles_carry_the_view_capability(): void {
		$this->assertContains( 'pz_view_kitchen', Roles::KITCHEN_CAPS );
		$this->assertNotContains( 'pz_view_kitchen', Roles::CUSTOMER_CAPS );
		$this->assertContains( 'pz_view_kitchen', Roles::all_caps(), 'Admins get every pz_* capability' );
	}

	public function test_the_kitchen_landing_page_is_the_dashboard(): void {
		$this->assertSame( '/kitchen', rtrim( Portals::landing_path( array( 'pz_kitchen' ) ), '/' ) );
	}

	public function test_retired_kitchen_pages_redirect_to_the_dashboard(): void {
		$this->assertSame( '/kitchen/', MovedPages::target( '/kitchen/production/' ) );
		$this->assertSame( '/kitchen/', MovedPages::target( '/kitchen/dispatch' ) );
		$this->assertSame( '', MovedPages::target( '/kitchen/allergens/' ), 'The allergy list stays' );
	}
}
