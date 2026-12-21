<?php
/**
 * PageList: every page the site needs, and the four Navigation menus.
 *
 * Used by `wp pz install-pages`. To add a page in a later phase, add a row
 * here and run the command again; existing pages are never touched.
 *
 * Each page row: slug, title, parent slug ('' for top level), portal, the
 * phase of the build plan that fills it with real content, and the page
 * template ('' for the theme's default page template).
 *
 * Pages that moved are listed in RENAMED and RETIRED; AccessMovedPages
 * redirects their old addresses.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Install;

use Pazhamei\Access\Portals;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Static list of pages and menus.
 */
final class PageList {

	/** Phase names from docs/build-plan.md, used in the starter text. */
	private const PHASE_STOREFRONT = 'Phase 1 (Storefront)';
	private const PHASE_CUSTOMER   = 'Phase 4 (Customer portal)';
	private const PHASE_KITCHEN    = 'Phase 7 (Kitchen portal)';
	private const PHASE_ADMIN      = 'Phase 8 (Admin portal)';

	/** Full-width storefront pages whose first section carries the title (theme template). */
	private const LANDING_TEMPLATE = 'page-landing';

	/** Customer pages with the left-hand account menu (theme template). */
	private const ACCOUNT_TEMPLATE = 'page-account';

	/** The Dashboard: the same left menu, and the greeting is its own title (21 Dec 2026). */
	private const DASHBOARD_TEMPLATE = 'page-account-home';

	/** Template of the admin portal pages: left pane with the /manage menu. */
	private const MANAGE_TEMPLATE = 'page-manage';

	/** Renamed pages: old slug => array( new slug, new title ). The installer renames them once. */
	public const RENAMED = array(
		'about-contact' => array( 'about-us', 'About Us' ),
		'account/history' => array( 'account/subscriptions', 'Subscriptions' ), // 21 Dec 2026: Subscriptions; the payments part moved to /account/payments.
	);

	/** Pages no longer needed: the installer moves them to the Trash if nobody edited them. */
	public const RETIRED = array( 'enquire', 'kitchen/production', 'kitchen/dispatch', 'register', 'account/plans', 'manage/meals' ); // account/plans: now a section of /account/meals (21 Dec 2026). register: now the Register tab of /sign-in (10 Dec 2026).

	/**
	 * All pages, parents listed before their children.
	 *
	 * @return array<int, array{slug: string, title: string, parent: string, portal: string, phase: string, template: string}>
	 */
	public static function pages(): array {
		$s = Portals::STOREFRONT;
		$c = Portals::CUSTOMER;
		$k = Portals::KITCHEN;
		$a = Portals::ADMIN;

		return array(
			// Storefront: top-level pages, open to everyone.
			self::row( 'home', 'Home', '', $s, self::PHASE_STOREFRONT ),
			self::row( 'sign-in', 'Sign in', '', $s, self::PHASE_STOREFRONT, self::LANDING_TEMPLATE ), // WooCommerce My Account page; tabs Login (with Resend link), Register, Reset (?view=login|register|reset), and the account view.
			self::row( 'plans', 'Plans', '', $s, self::PHASE_STOREFRONT, self::LANDING_TEMPLATE ),
			self::row( 'about-us', 'About Us', '', $s, self::PHASE_STOREFRONT, self::LANDING_TEMPLATE ), // Was /about-contact. "Our story" in the menu: the owner's text only.
			self::row( 'contact', 'Contact', '', $s, self::PHASE_STOREFRONT, self::LANDING_TEMPLATE ), // Contact details and the enquiry form (#contact), 17 Dec 2026.
			self::row( 'faq', 'FAQ', '', $s, self::PHASE_STOREFRONT, self::LANDING_TEMPLATE ),
			self::row( 'terms', 'Terms & Conditions', '', $s, self::PHASE_STOREFRONT ),
			self::row( 'privacy-policy', 'Privacy Policy', '', $s, self::PHASE_STOREFRONT ),
			self::row( 'refund-policy', 'Refund & Cancellation Policy', '', $s, self::PHASE_STOREFRONT ),
			self::row( 'delivery-policy', 'Delivery Policy', '', $s, self::PHASE_STOREFRONT ),

			// Customer portal: /account/...
			self::row( 'account', 'My account', '', $c, self::PHASE_CUSTOMER, self::LANDING_TEMPLATE ),
			self::row( 'meals', 'Meals', 'account', $c, self::PHASE_CUSTOMER, self::LANDING_TEMPLATE ),
			self::row( 'dashboard', 'Dashboard', 'account', $c, self::PHASE_CUSTOMER, self::DASHBOARD_TEMPLATE ),
			self::row( 'profile', 'Profile', 'account', $c, self::PHASE_CUSTOMER, self::ACCOUNT_TEMPLATE ),
			self::row( 'support', 'Support', 'account', $c, self::PHASE_CUSTOMER, self::ACCOUNT_TEMPLATE ),
			self::row( 'subscriptions', 'Subscriptions', 'account', $c, self::PHASE_CUSTOMER, self::ACCOUNT_TEMPLATE ), // Was History (21 Dec 2026).
			self::row( 'payments', 'Payments & invoices', 'account', $c, self::PHASE_CUSTOMER, self::ACCOUNT_TEMPLATE ), // Orders and printable receipts (21 Dec 2026).
			self::row( 'calendar', 'Lunch calendar', 'account', $c, self::PHASE_CUSTOMER, self::ACCOUNT_TEMPLATE ), // Month view with Skip / Undo (21 Dec 2026).
			self::row( 'order', 'Build your order', 'account', $c, self::PHASE_CUSTOMER, self::LANDING_TEMPLATE ), // Order builder, step 1 of 2 (21 Dec 2026); not in the menu: plan cards link here.

			// Kitchen portal: /kitchen/...
			self::row( 'kitchen', 'Kitchen dashboard', '', $k, self::PHASE_KITCHEN, self::LANDING_TEMPLATE ),
			self::row( 'allergens', 'Allergens & Instructions', 'kitchen', $k, self::PHASE_KITCHEN, self::LANDING_TEMPLATE ),
			self::row( 'deliveries', 'Deliveries', 'kitchen', $k, self::PHASE_KITCHEN, self::LANDING_TEMPLATE ), // Mark delivered / not delivered (21 Dec 2026).
			// Production sheet and Packing & Dispatch: not needed (owner decision, Phase 7); see RETIRED.

			// Admin portal: /manage/...
			self::row( 'manage', 'Dashboard', '', $a, self::PHASE_ADMIN, self::MANAGE_TEMPLATE ),
			self::row( 'menu', 'Menus', 'manage', $a, self::PHASE_ADMIN, self::MANAGE_TEMPLATE ),
			self::row( 'customers', 'Customers', 'manage', $a, self::PHASE_ADMIN, self::MANAGE_TEMPLATE ),
			self::row( 'enquiries', 'Enquiries', 'manage', $a, self::PHASE_ADMIN, self::MANAGE_TEMPLATE ),
			self::row( 'support', 'Support', 'manage', $a, self::PHASE_ADMIN, self::MANAGE_TEMPLATE ),
			self::row( 'subscriptions', 'Packs', 'manage', $a, self::PHASE_ADMIN, self::MANAGE_TEMPLATE ),
			self::row( 'order-list', 'Orders', 'manage', $a, self::PHASE_ADMIN, self::MANAGE_TEMPLATE ),
			self::row( 'plans', 'Plans', 'manage', $a, self::PHASE_ADMIN, self::MANAGE_TEMPLATE ),
			self::row( 'coupons', 'Coupons', 'manage', $a, self::PHASE_ADMIN, self::MANAGE_TEMPLATE ),
			self::row( 'areas', 'Delivery areas', 'manage', $a, self::PHASE_ADMIN, self::MANAGE_TEMPLATE ),
			self::row( 'deliveries', 'Deliveries', 'manage', $a, self::PHASE_ADMIN, self::MANAGE_TEMPLATE ),
			self::row( 'users', 'Users & Roles', 'manage', $a, self::PHASE_ADMIN ),
			self::row( 'settings', 'Settings', 'manage', $a, self::PHASE_ADMIN, self::MANAGE_TEMPLATE ),
		);
	}

	/**
	 * Menu items for each portal's Navigation menu: label => page path.
	 * Sign in / Sign out are not menu items: the pz/portal-nav block adds them.
	 *
	 * @return array<string, array<string, string>>
	 */
	public static function menus(): array {
		return array(
			Portals::STOREFRONT => array(
				// Owner, 17 Dec 2026 (second round): four links; the menu section is reached from Plans.
				'Home'       => 'home',
				'Plans'      => 'plans',
				'Our story'  => 'about-us',
				'Contact us' => 'contact',
			),
			Portals::CUSTOMER   => array(
				'Home'      => 'account',
				'Meals'     => 'account/meals',
				'Plans'     => 'account/meals#plans', // A part of the Meals page (21 Dec 2026).
				'Dashboard' => 'account/dashboard',
				'Support'   => 'account/support',
			),
			Portals::KITCHEN    => array(
				'Dashboard' => 'kitchen',
				'Allergies' => 'kitchen/allergens',
				'Deliveries' => 'kitchen/deliveries',
			),
			Portals::ADMIN      => array(
				'Dashboard'     => 'manage',
				'Menu & Meals'  => 'manage/menu',
				'Customers'     => 'manage/customers',
				'Enquiries'     => 'manage/enquiries',
				'Subscriptions' => 'manage/subscriptions',
				'Users & Roles' => 'manage/users',
				'Settings'      => 'manage/settings',
			),
		);
	}

	/**
	 * Build one page row.
	 *
	 * @param string $slug   Page slug.
	 * @param string $title  Page title.
	 * @param string $parent Parent page slug, '' for top level.
	 * @param string $portal Portal name.
	 * @param string $phase    Build-plan phase that fills the page.
	 * @param string $template Page template slug, '' for the default.
	 * @return array{slug: string, title: string, parent: string, portal: string, phase: string, template: string}
	 */
	private static function row( string $slug, string $title, string $parent, string $portal, string $phase, string $template = '' ): array {
		return compact( 'slug', 'title', 'parent', 'portal', 'phase', 'template' );
	}
}
