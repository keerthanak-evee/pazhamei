<?php
/**
 * MovedPagesMigration: the one-off changes for pages that moved (design update, Nov 2026).
 *
 * - /about-contact/ is renamed to /about-us/ ("About Us"); the page keeps its ID.
 * - /enquire/ is retired: moved to the Trash if nobody edited it. The enquiry
 *   form now lives on /contact/#contact (17 Dec 2026; before that on
 *   /about-us/#contact); pz/enquiry-form and its REST route stay.
 * - The Storefront menu becomes Home, Plans, Our story, Contact us (17 Dec 2026),
 *   only while it is still one of our earlier default menus.
 * - Old links in saved content (the Site Editor copies of the header and footer,
 *   menus, and pages someone edited) are pointed at the new addresses.
 *
 * Every step checks first, so running `wp pz install-pages` again changes nothing.
 * Access\MovedPages redirects the old addresses (301).
 *
 * @package Pazhamei
 */

namespace Pazhamei\Install;

use Pazhamei\Access\MovedPages;
use Pazhamei\Access\PortalMenus;
use Pazhamei\Access\Portals;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renames, retires and relinks moved storefront pages.
 */
final class MovedPagesMigration {

	/** Old footer label for the About page, from the theme's first footer. */
	private const OLD_FOOTER_LABEL = '>About &amp; contact</a>';

	/**
	 * Before the pages are installed: rename moved pages, so they keep their ID and content.
	 *
	 * @return array<int, array{type: string, text: string}> Report lines.
	 */
	public static function rename_pages(): array {
		$report = array();

		foreach ( PageList::RENAMED as $old_slug => list( $new_slug, $title ) ) {
			$old = get_page_by_path( $old_slug, OBJECT, 'page' );
			if ( ! $old ) {
				continue;
			}
			if ( get_page_by_path( $new_slug, OBJECT, 'page' ) ) {
				$report[] = self::line( 'warning', "Both /{$old_slug}/ and /{$new_slug}/ exist, so /{$old_slug}/ (ID {$old->ID}) was left alone. Its URL redirects to /{$new_slug}/." );
				continue;
			}

			$result = wp_update_post(
				array(
					'ID'         => $old->ID,
					'post_name'  => basename( $new_slug ), // A path like account/subscriptions keeps its parent page.
					'post_title' => $title,
				),
				true
			);
			$report[] = is_wp_error( $result )
				? self::line( 'warning', "Could not rename /{$old_slug}/: " . $result->get_error_message() )
				: self::line( 'updated', "Page /{$old_slug}/ (ID {$old->ID}) renamed to /{$new_slug}/ \"{$title}\"; the old URL redirects (301)" );
		}

		return $report;
	}

	/**
	 * After the pages and menus are installed: retire pages, fix the Storefront menu, relink old URLs.
	 *
	 * @param callable $is_untouched fn( \WP_Post $page ): bool, true if nobody edited the page's starter content.
	 * @param string[] $skip         Page paths to leave exactly as they are (`--skip`).
	 * @return array<int, array{type: string, text: string}> Report lines.
	 */
	public static function tidy_up( callable $is_untouched, array $skip = array() ): array {
		return array_merge(
			self::retire_pages( $is_untouched, $skip ),
			self::update_storefront_menu(),
			self::update_kitchen_menu(),
			self::update_customer_menu(),
			self::relink_saved_content( $is_untouched, $skip )
		);
	}

	/**
	 * Kitchen menu (Phase 7): Dashboard and Allergies only. Links to the
	 * retired Production sheet and Dispatch pages are removed, and the
	 * allergens link is labelled "Allergies". Other links are kept.
	 *
	 * @return array<int, array{type: string, text: string}>
	 */
	private static function update_kitchen_menu(): array {
		$menu_id = PortalMenus::find( Portals::KITCHEN );
		if ( $menu_id <= 0 ) {
			return array();
		}
		$menu    = get_post( $menu_id );
		$blocks  = parse_blocks( (string) $menu->post_content );
		$kept    = array();
		$changed = false;
		$has_deliveries = false;

		foreach ( $blocks as $block ) {
			if ( 'core/navigation-link' === $block['blockName'] ) {
				$path = trim( (string) wp_parse_url( (string) ( $block['attrs']['url'] ?? '' ), PHP_URL_PATH ), '/' );
				$has_deliveries = $has_deliveries || 'kitchen/deliveries' === $path;
				if ( in_array( $path, array( 'kitchen/production', 'kitchen/dispatch' ), true ) ) {
					$changed = true;
					continue;
				}
				if ( 'kitchen/allergens' === $path && 'Allergies' !== ( $block['attrs']['label'] ?? '' ) ) {
					$block['attrs']['label'] = 'Allergies';
					$changed                 = true;
				}
			}
			$kept[] = $block;
		}

		// Deliveries (21 Dec 2026): a link after Allergies, once the page exists.
		$page = get_page_by_path( 'kitchen/deliveries', OBJECT, 'page' );
		if ( ! $has_deliveries && $page ) {
			$link = parse_blocks( PageInstaller::menu_content( array( 'Deliveries' => 'kitchen/deliveries' ) ) );
			$out  = array();
			$put  = false;
			foreach ( $kept as $block ) {
				$out[] = $block;
				if ( ! $put && 'core/navigation-link' === $block['blockName'] && 'kitchen/allergens' === trim( (string) wp_parse_url( (string) ( $block['attrs']['url'] ?? '' ), PHP_URL_PATH ), '/' ) ) {
					$out = array_merge( $out, $link );
					$put = true;
				}
			}
			$kept    = $put ? $out : array_merge( $kept, $link );
			$changed = true;
		}
		if ( ! $changed ) {
			return array();
		}

		wp_update_post(
			array(
				'ID'           => $menu_id,
				'post_content' => wp_slash( serialize_blocks( $kept ) ),
			)
		);
		return array( self::line( 'updated', "Kitchen menu (ID {$menu_id}): Dashboard, Allergies, Deliveries" ) );
	}

	/**
	 * Customer menu (21 Dec 2026): "Plans" points at the plans section of the
	 * Meals page, /account/meals/#plans, as a custom link (the old page link
	 * pointed at /account/plans, which is retired). Other links are kept.
	 *
	 * @return array<int, array{type: string, text: string}>
	 */
	private static function update_customer_menu(): array {
		$menu_id = PortalMenus::find( Portals::CUSTOMER );
		if ( $menu_id <= 0 ) {
			return array();
		}
		$menu    = get_post( $menu_id );
		$blocks  = parse_blocks( (string) $menu->post_content );
		$changed = false;

		foreach ( $blocks as $i => $block ) {
			if ( 'core/navigation-link' !== $block['blockName'] ) {
				continue;
			}
			$path = trim( (string) wp_parse_url( (string) ( $block['attrs']['url'] ?? '' ), PHP_URL_PATH ), '/' );
			if ( 'account/plans' === $path ) {
				$blocks[ $i ]['attrs'] = array(
					'label' => (string) ( $block['attrs']['label'] ?? 'Plans' ),
					'url'   => home_url( '/account/meals/#plans' ),
					'kind'  => 'custom',
				);
				$changed               = true;
			}
		}
		if ( ! $changed ) {
			return array();
		}

		wp_update_post(
			array(
				'ID'           => $menu_id,
				'post_content' => wp_slash( serialize_blocks( $blocks ) ),
			)
		);
		return array( self::line( 'updated', "Customer menu (ID {$menu_id}): Plans now links to /account/meals/#plans" ) );
	}

	/**
	 * Move retired pages to the Trash (recoverable), unless someone edited them.
	 *
	 * @param callable $is_untouched See tidy_up().
	 * @param string[] $skip         See tidy_up().
	 * @return array<int, array{type: string, text: string}>
	 */
	private static function retire_pages( callable $is_untouched, array $skip ): array {
		$report = array();

		foreach ( PageList::RETIRED as $slug ) {
			$page = get_page_by_path( $slug, OBJECT, 'page' );
			if ( ! $page || 'trash' === $page->post_status || in_array( $slug, $skip, true ) ) {
				continue;
			}
			if ( ! $is_untouched( $page ) ) {
				$report[] = self::line( 'warning', "Page /{$slug}/ (ID {$page->ID}) has been edited, so it was left alone. Trash it by hand; its URL already redirects." );
				continue;
			}

			wp_trash_post( $page->ID );
			$report[] = self::line( 'updated', "Page /{$slug}/ (ID {$page->ID}) moved to Trash; its URL redirects (301)" );
		}

		return $report;
	}

	/**
	 * The Storefront menu's earlier default link sets (labels in order). A menu that is
	 * exactly one of these was never edited by hand, so it may be replaced.
	 */
	public const OLD_STOREFRONT_MENUS = array(
		array( 'Home', 'Plans', 'About Us', 'FAQ' ),                          // Before 17 Dec 2026.
		array( 'Home', 'The menu', 'Lunch plans', 'Our story', 'Contact' ), // 17 Dec 2026, first round.
	);

	/**
	 * Should a Storefront menu with these link labels be replaced by the current one?
	 * Only when it is one of our earlier defaults (plain PHP, unit-tested).
	 *
	 * @param string[] $labels The menu's link labels, in order.
	 */
	public static function storefront_menu_is_old( array $labels ): bool {
		return in_array( array_values( $labels ), self::OLD_STOREFRONT_MENUS, true );
	}

	/**
	 * Storefront menu (owner, 17 Dec 2026): Home, Plans, Our story, Contact us
	 * (PageList::menus()). Only a menu that is still one of our earlier defaults is
	 * replaced, so the owner's own edits in the Site Editor stay.
	 *
	 * @return array<int, array{type: string, text: string}>
	 */
	private static function update_storefront_menu(): array {
		$menu_id = PortalMenus::find( Portals::STOREFRONT );
		if ( $menu_id <= 0 || ! get_page_by_path( 'contact', OBJECT, 'page' ) ) {
			return array();
		}

		$menu   = get_post( $menu_id );
		$labels = array();
		foreach ( parse_blocks( (string) $menu->post_content ) as $block ) {
			if ( in_array( $block['blockName'], array( 'core/navigation-link', 'core/navigation-submenu' ), true ) ) {
				$labels[] = trim( wp_strip_all_tags( (string) ( $block['attrs']['label'] ?? '' ) ) );
			}
		}
		if ( ! self::storefront_menu_is_old( $labels ) ) {
			return array(); // Already current, or edited by hand.
		}

		$items   = PageList::menus()[ Portals::STOREFRONT ];
		$content = PageInstaller::menu_content( $items );
		// wp_update_post() strips backslashes, which would break escapes in block attributes.
		wp_update_post( wp_slash( array( 'ID' => $menu_id, 'post_content' => $content ) ) );
		return array( self::line( 'updated', "Menu 'Storefront' (ID {$menu_id}): now " . implode( ', ', array_keys( $items ) ) . ' (the old links were replaced; a revision keeps them)' ) );
	}

	/**
	 * Point old links at the new addresses in saved content: Site Editor copies of
	 * template parts, Navigation menus, and pages. Only the links change.
	 *
	 * @param callable $is_untouched See tidy_up(). An untouched page keeps counting as untouched.
	 * @param string[] $skip         See tidy_up(): these pages are not relinked.
	 * @return array<int, array{type: string, text: string}>
	 */
	private static function relink_saved_content( callable $is_untouched, array $skip ): array {
		$report = array();
		$posts  = get_posts(
			array(
				'post_type'   => array( 'wp_template_part', 'wp_template', 'wp_navigation', 'page' ),
				'post_status' => array( 'publish', 'draft', 'private', 'future' ),
				'numberposts' => -1,
			)
		);

		foreach ( $posts as $post ) {
			if ( 'page' === $post->post_type && in_array( get_page_uri( $post ), $skip, true ) ) {
				continue;
			}
			$content = MovedPages::rewrite_links( (string) $post->post_content, home_url() );
			if ( in_array( $post->post_type, array( 'wp_template_part', 'wp_template' ), true ) ) {
				$content = str_replace( self::OLD_FOOTER_LABEL, '>About Us</a>', $content );
			}
			if ( $content === $post->post_content ) {
				continue;
			}

			$untouched = 'page' === $post->post_type && $is_untouched( $post );
			wp_update_post( wp_slash( array( 'ID' => $post->ID, 'post_content' => $content ) ) );
			if ( $untouched ) {
				PageInstaller::remember_starter( $post->ID, $content );
			}
			$report[] = self::line( 'updated', "Links to moved pages updated in {$post->post_type} '{$post->post_name}' (ID {$post->ID}); nothing else changed" );
		}

		return $report;
	}

	/**
	 * One report line.
	 *
	 * @param string $type created | exists | updated | warning.
	 * @param string $text Message.
	 * @return array{type: string, text: string}
	 */
	private static function line( string $type, string $text ): array {
		return array(
			'type' => $type,
			'text' => $text,
		);
	}
}
