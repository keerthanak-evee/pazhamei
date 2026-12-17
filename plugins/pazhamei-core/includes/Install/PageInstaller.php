<?php
/**
 * PageInstaller: creates the site's pages and Navigation menus.
 *
 * Run through `wp pz install-pages`. It is safe to run many times:
 * - A page that already exists (same path) is never edited, with two narrow exceptions
 *   (see tidy_existing_page()): a missing author is set, and placeholder text that is
 *   still exactly as an older installer wrote it is refreshed.
 * - New pages are owned by the first administrator.
 * - A menu that already exists is never changed, except for links to pages that
 *   moved (see MovedPagesMigration).
 * - Pages that moved are renamed or retired once (MovedPagesMigration).
 * - Site settings (front page, WooCommerce My Account page) are set every run.
 *
 * Every step adds a line to the report, which the WP-CLI command prints.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Install;

use Pazhamei\Access\PagePortal;
use Pazhamei\Access\PortalMenus;
use Pazhamei\Access\Portals;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Creates pages, menus and the related site settings.
 */
final class PageInstaller {

	/** Template used by customer, kitchen and admin pages. */
	private const PORTAL_TEMPLATE = 'page-portal';

	/** Page meta: fingerprint of the starter content this installer last wrote (see tidy_existing_page()). */
	private const STARTER_HASH_META = '_pz_starter_hash';

	/**
	 * Page meta: 1 = the page holds the owner's own text (About Us, FAQ and the four
	 * policies, 17 Dec 2026). The installer never touches such a page, as if it were
	 * always named in `--skip`. Set by `wp pz owner-text <path>`.
	 */
	public const OWNER_TEXT_META = '_pz_owner_text';

	/**
	 * Lines describing what happened: array( 'type' => 'created|exists|updated|warning', 'text' => '...' ).
	 *
	 * @var array<int, array{type: string, text: string}>
	 */
	private array $report = array();

	/**
	 * Paths of pages to leave exactly as they are this run (`--skip`), e.g. 'terms'.
	 *
	 * @var string[]
	 */
	private array $skip;

	/**
	 * @param string[] $skip Page paths to leave alone (see skip_paths()).
	 */
	public function __construct( array $skip = array() ) {
		$this->skip = $skip;
	}

	/**
	 * Turn the `--skip` text into page paths: "/terms/, privacy-policy" → ['terms', 'privacy-policy'].
	 *
	 * @param string $list Comma-separated page paths.
	 * @return string[]
	 */
	public static function skip_paths( string $list ): array {
		$paths = array();
		foreach ( explode( ',', $list ) as $path ) {
			$path = strtolower( trim( trim( $path ), '/' ) );
			if ( '' !== $path && ! in_array( $path, $paths, true ) ) {
				$paths[] = $path;
			}
		}
		return $paths;
	}

	/**
	 * Paths of the pages marked as owner text.
	 *
	 * @return string[]
	 */
	public static function owner_text_paths(): array {
		$paths = array();
		foreach ( PageList::pages() as $page ) {
			$path     = self::path( $page );
			$existing = get_page_by_path( $path, OBJECT, 'page' );
			if ( $existing && get_post_meta( $existing->ID, self::OWNER_TEXT_META, true ) ) {
				$paths[] = $path;
			}
		}
		return $paths;
	}

	/**
	 * The starter content the installer has for a page path (theme patterns or
	 * policy text), or null when the path is not one of our pages. Read-only.
	 *
	 * @param string $path Page path, e.g. 'terms'.
	 */
	public static function starter_for_path( string $path ): ?string {
		foreach ( PageList::pages() as $page ) {
			if ( self::path( $page ) === $path ) {
				return self::starter_content( $page );
			}
		}
		return null;
	}

	/**
	 * The page template the installer gives a page path ('' = the default), or null.
	 *
	 * @param string $path Page path.
	 */
	public static function template_for_path( string $path ): ?string {
		foreach ( PageList::pages() as $page ) {
			if ( self::path( $page ) === $path ) {
				return (string) $page['template'];
			}
		}
		return null;
	}

	/**
	 * Run every step and return the report.
	 *
	 * @return array<int, array{type: string, text: string}>
	 */
	public function run(): array {
		$this->skip = array_values( array_unique( array_merge( $this->skip, self::owner_text_paths() ) ) );
		$this->ensure_pretty_permalinks();
		$this->report = array_merge( $this->report, MediaImporter::run() ); // Photos first: the Home content uses them.
		$this->prepare_privacy_page();
		$this->report = array_merge( $this->report, MovedPagesMigration::rename_pages() ); // Before install_pages(), so /about-us/ keeps the old page.
		$this->install_pages();
		$this->link_privacy_page();
		$this->install_menus();
		$this->report = array_merge( $this->report, MovedPagesMigration::tidy_up( array( self::class, 'is_untouched' ), $this->skip ) );
		$this->set_front_page();
		$this->set_woocommerce_account_page();
		$this->report = array_merge( $this->report, WooAccountSettings::apply() ); // Registration on, guest checkout off.
		$this->report = array_merge( $this->report, FooterMigration::run() ); // Site Editor footer: delivery time and contact from Settings.
		$this->set_site_logo();
		$this->import_logo_emblem();
		$this->import_site_icon();

		return $this->report;
	}

	/**
	 * Create every missing page from PageList::pages().
	 */
	private function install_pages(): void {
		foreach ( PageList::pages() as $page ) {
			$path     = self::path( $page );
			$existing = get_page_by_path( $path, OBJECT, 'page' );

			if ( $existing && in_array( $path, $this->skip, true ) ) {
				$why = get_post_meta( $existing->ID, self::OWNER_TEXT_META, true ) ? 'owner text' : '--skip';
				$this->note( 'exists', "Page /{$path}/ (ID {$existing->ID}) left as it is ({$why})" );
				continue;
			}
			if ( $existing ) {
				$this->note( 'exists', "Page /{$path}/ (ID {$existing->ID})" );
				$this->tidy_existing_page( $existing, $page, $path );
				if ( 'publish' !== $existing->post_status ) {
					$this->note( 'warning', "Page /{$path}/ is '{$existing->post_status}', not published. Publish it in the editor when ready." );
				}
				continue;
			}

			$parent_id = 0;
			if ( '' !== $page['parent'] ) {
				$parent    = get_page_by_path( $page['parent'], OBJECT, 'page' );
				$parent_id = $parent ? (int) $parent->ID : 0;
			}

			$is_portal = Portals::requires_login( $page['portal'] );

			$new_page = array(
				'post_type'     => 'page',
				'post_status'   => 'publish',
				'post_author'   => self::first_admin_id(),
				'post_title'    => $page['title'],
				'post_name'     => $page['slug'],
				'post_parent'   => $parent_id,
				'post_content'  => self::starter_content( $page ),
				'page_template' => '' !== $page['template'] ? $page['template'] : ( $is_portal ? self::PORTAL_TEMPLATE : '' ),
				'meta_input'    => array(
					PagePortal::META_KEY    => $page['portal'],
					self::STARTER_HASH_META => self::fingerprint( self::starter_content( $page ) ),
				),
			);

			// wp_slash(): wp_insert_post() strips one level of backslashes, which would break
			// escapes like \u002d (an escaped "-") in block attributes.
			$page_id = wp_insert_post( wp_slash( $new_page ), true );

			if ( is_wp_error( $page_id ) ) {
				$this->note( 'warning', "Could not create /{$path}/: " . $page_id->get_error_message() );
				continue;
			}

			$this->note( 'created', "Page /{$path}/ (ID {$page_id}, portal: {$page['portal']})" );
		}
	}

	/**
	 * Two small fixes on a page that already exists. Edited pages are never touched:
	 * - No author (made by an older version of this command): set the first administrator.
	 * - Content still exactly as an older version of this installer wrote it: replace it
	 *   with the current starter content.
	 *
	 * @param \WP_Post                                                                          $existing The page.
	 * @param array{slug: string, title: string, parent: string, portal: string, phase: string, template: string} $page     Page row.
	 * @param string                                                                            $path     Page path, for the report.
	 */
	private function tidy_existing_page( \WP_Post $existing, array $page, string $path ): void {
		$changes = array();

		if ( 0 === (int) $existing->post_author && self::first_admin_id() > 0 ) {
			$changes['post_author'] = self::first_admin_id();
		}

		$current = self::normalise( $existing->post_content );
		$fresh   = self::starter_content( $page );
		$stored  = (string) get_post_meta( $existing->ID, self::STARTER_HASH_META, true );

		// Pages built from theme patterns: if the patterns can't be found (another theme is
		// active, or WordPress still has an old pattern list cached), never fall back to the
		// placeholder: leave the page as it is.
		if ( StorefrontContent::uses_patterns( $path ) && null === StorefrontContent::for_path( $path ) ) {
			$this->note( 'warning', "Page /{$path}/: the theme's patterns were not found, so its content was left alone. Check that pazhamei-theme is active; after adding a pattern file, bump the theme version (style.css) so WordPress reads the pattern list again." );
			$fresh = null;
		}

		$is_starter = false;
		if ( null === $fresh ) {
			$is_starter = false; // Nothing to compare with.
		} elseif ( self::normalise( $fresh ) === $current ) {
			// Already up to date: just remember the fingerprint, so a later version can refresh it.
			$is_starter = true;
			if ( $stored !== self::fingerprint( $fresh ) ) {
				update_post_meta( $existing->ID, self::STARTER_HASH_META, self::fingerprint( $fresh ) );
			}
		} elseif ( ContentFingerprint::matches( $stored, $existing->post_content ) ) {
			// Still exactly what an older installer wrote (nobody edited it): refresh it.
			// Also true for pages an older installer saved with stripped \u002d escapes.
			$changes['post_content'] = $fresh;
		} else {
			foreach ( self::old_starter_contents( $page ) as $old ) {
				if ( self::normalise( $old ) === $current ) {
					$changes['post_content'] = $fresh;
					break;
				}
			}
		}

		// The page template goes with the starter content (e.g. the full-width storefront pages).
		// Pages someone edited keep whatever template they have.
		if ( ( $is_starter || isset( $changes['post_content'] ) ) && '' !== $page['template']
			&& get_page_template_slug( $existing ) !== $page['template'] ) {
			$changes['page_template'] = $page['template'];
		}

		if ( ! $changes ) {
			return;
		}

		$result = wp_update_post( wp_slash( array( 'ID' => $existing->ID ) + $changes ), true );

		if ( is_wp_error( $result ) ) {
			$this->note( 'warning', "Could not update /{$path}/: " . $result->get_error_message() );
			return;
		}
		if ( isset( $changes['post_content'] ) ) {
			update_post_meta( $existing->ID, self::STARTER_HASH_META, self::fingerprint( $changes['post_content'] ) );
		}

		$what = array();
		if ( isset( $changes['post_author'] ) ) {
			$what[] = 'author set to the first administrator';
		}
		if ( isset( $changes['post_content'] ) ) {
			$what[] = 'starter content refreshed (it was never edited)';
		}
		if ( isset( $changes['page_template'] ) ) {
			$what[] = "template set to '{$changes['page_template']}'";
		}
		$this->note( 'updated', "Page /{$path}/: " . implode( ', ', $what ) );
	}

	/**
	 * ID of the first administrator (lowest user ID), or 0 if there is none.
	 */
	private static function first_admin_id(): int {
		$ids = get_users(
			array(
				'role'    => 'administrator',
				'orderby' => 'ID',
				'order'   => 'ASC',
				'number'  => 1,
				'fields'  => 'ID',
			)
		);

		return $ids ? (int) $ids[0] : 0;
	}

	/**
	 * True if the page still holds exactly the content this installer last wrote (nobody edited it).
	 *
	 * @param \WP_Post $page The page.
	 */
	public static function is_untouched( \WP_Post $page ): bool {
		$stored = (string) get_post_meta( $page->ID, self::STARTER_HASH_META, true );

		return ContentFingerprint::matches( $stored, $page->post_content );
	}

	/**
	 * Remember new content as the installer's own, so the page still counts as untouched.
	 *
	 * @param int    $page_id Page ID.
	 * @param string $content The content now saved.
	 */
	public static function remember_starter( int $page_id, string $content ): void {
		update_post_meta( $page_id, self::STARTER_HASH_META, self::fingerprint( $content ) );
	}

	/**
	 * Fingerprint of page content, used to tell whether anyone has edited it since the installer wrote it.
	 *
	 * @param string $content Post content.
	 */
	private static function fingerprint( string $content ): string {
		return ContentFingerprint::of( $content );
	}

	/**
	 * Make two pieces of content comparable: same line endings, no outer whitespace.
	 *
	 * @param string $content Post content.
	 */
	private static function normalise( string $content ): string {
		return ContentFingerprint::normalise( $content );
	}

	/**
	 * Create every missing Navigation menu from PageList::menus().
	 */
	private function install_menus(): void {
		foreach ( PageList::menus() as $portal => $items ) {
			$title    = PortalMenus::TITLES[ $portal ];
			$existing = PortalMenus::find( $portal );

			if ( $existing > 0 ) {
				PortalMenus::save( $portal, $existing ); // Remember it, in case it was found by title.
				$this->note( 'exists', "Menu '{$title}' (ID {$existing})" );
				continue;
			}

			$menu_id = wp_insert_post(
				array(
					'post_type'    => 'wp_navigation',
					'post_status'  => 'publish',
					'post_title'   => $title,
					// wp_insert_post() strips backslashes, which would break escapes like & (&) in block attributes.
					'post_content' => wp_slash( self::menu_content( $items ) ),
				),
				true
			);

			if ( is_wp_error( $menu_id ) ) {
				$this->note( 'warning', "Could not create menu '{$title}': " . $menu_id->get_error_message() );
				continue;
			}

			PortalMenus::save( $portal, (int) $menu_id );
			$this->note( 'created', "Menu '{$title}' (ID {$menu_id}) with " . count( $items ) . ' links' );
		}
	}

	/**
	 * Make the Home page the site's front page.
	 */
	private function set_front_page(): void {
		$home = get_page_by_path( 'home', OBJECT, 'page' );
		if ( ! $home ) {
			$this->note( 'warning', 'No /home/ page, so the front page was not set.' );
			return;
		}

		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', (int) $home->ID );
		$this->note( 'updated', "Front page set to Home (ID {$home->ID})" );
	}

	/**
	 * Point WooCommerce's My Account page at /sign-in, so its sign-in form lives there.
	 */
	private function set_woocommerce_account_page(): void {
		$sign_in = get_page_by_path( 'sign-in', OBJECT, 'page' );
		if ( ! $sign_in ) {
			$this->note( 'warning', 'No /sign-in/ page, so the WooCommerce My Account page was not set.' );
			return;
		}

		update_option( 'woocommerce_myaccount_page_id', (int) $sign_in->ID );
		$this->note( 'updated', "WooCommerce My Account page set to Sign in (ID {$sign_in->ID})" );

		$this->retire_old_account_page();

		// WooCommerce endpoints (/sign-in/orders/, /checkout/order-received/...) are rewrite
		// rules built from its page settings, so rebuild them now that the pages exist.
		flush_rewrite_rules();
	}

	/**
	 * WooCommerce creates its own /my-account/ page. We use /sign-in/ instead, so move the
	 * old page to the Trash (recoverable), but only if nobody has edited it. /my-account/
	 * links are redirected to /sign-in/ by Woo\ShopRedirects.
	 */
	private function retire_old_account_page(): void {
		$old = get_page_by_path( 'my-account', OBJECT, 'page' );
		if ( ! $old || 'trash' === $old->post_status ) {
			return;
		}

		// WooCommerce's untouched page holds only its My Account shortcode or block.
		$content      = trim( wp_strip_all_tags( preg_replace( '/<!--.*?-->/s', '', $old->post_content ) ) );
		$is_untouched = in_array( $content, array( '', '[woocommerce_my_account]' ), true );

		if ( ! $is_untouched ) {
			$this->note( 'warning', "Page /my-account/ (ID {$old->ID}) has been edited, so it was left alone. Trash it by hand; its URL already redirects to /sign-in/." );
			return;
		}

		wp_trash_post( $old->ID );
		$this->note( 'updated', "Old WooCommerce page /my-account/ (ID {$old->ID}) moved to Trash; its URL redirects to /sign-in/" );
	}

	/**
	 * Portal URLs like /account/dashboard need "pretty" permalinks.
	 */
	private function ensure_pretty_permalinks(): void {
		if ( '' !== (string) get_option( 'permalink_structure' ) ) {
			return;
		}

		global $wp_rewrite;
		$wp_rewrite->set_permalink_structure( '/%postname%/' );
		flush_rewrite_rules();
		$this->note( 'updated', 'Permalinks set to /%postname%/' );
	}

	/**
	 * Use the theme's logo as the site logo, if no logo is set yet.
	 */
	private function set_site_logo(): void {
		if ( (int) get_option( 'site_logo' ) > 0 ) {
			return;
		}

		$source = get_theme_file_path( 'assets/images/logo.jpg' );
		if ( ! file_exists( $source ) ) {
			return;
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		// media_handle_sideload() moves the file, so give it a temporary copy.
		$temp = wp_tempnam( 'pazhamei-logo.jpg' );
		copy( $source, $temp );

		$logo_id = media_handle_sideload(
			array(
				'name'     => 'pazhamei-logo.jpg',
				'tmp_name' => $temp,
			),
			0,
			'Pazhamei logo'
		);

		if ( is_wp_error( $logo_id ) ) {
			wp_delete_file( $temp );
			$this->note( 'warning', 'Could not import the logo: ' . $logo_id->get_error_message() );
			return;
		}

		update_option( 'site_logo', (int) $logo_id );
		$this->note( 'created', "Site logo imported from the theme (attachment ID {$logo_id})" );
	}

	/**
	 * Put the header emblem (the "P" mark on a transparent background) in the Media Library once.
	 *
	 * The theme ships it as assets/images/logo-emblem.png, cut from the full logo;
	 * the full logo (the site logo) stays as it is and is used in the footer.
	 * Tagged with the `_pz_media_key` meta `logo-emblem`, which the header pattern looks up.
	 */
	private function import_logo_emblem(): void {
		if ( MediaImporter::find( 'logo-emblem' ) > 0 ) {
			return;
		}

		$source = get_theme_file_path( 'assets/images/logo-emblem.png' );
		if ( ! file_exists( $source ) ) {
			return;
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		// media_handle_sideload() moves the file, so give it a temporary copy.
		$temp = wp_tempnam( 'pazhamei-emblem.png' );
		copy( $source, $temp );

		$emblem_id = media_handle_sideload(
			array(
				'name'     => 'pazhamei-emblem.png',
				'tmp_name' => $temp,
			),
			0,
			'Pazhamei emblem (transparent)'
		);

		if ( is_wp_error( $emblem_id ) ) {
			wp_delete_file( $temp );
			$this->note( 'warning', 'Could not import the logo emblem: ' . $emblem_id->get_error_message() );
			return;
		}

		update_post_meta( (int) $emblem_id, MediaImporter::META_KEY, 'logo-emblem' );
		update_post_meta( (int) $emblem_id, '_wp_attachment_image_alt', '' );
		$this->note( 'created', "Logo emblem (transparent) imported from the theme (attachment ID {$emblem_id})" );
	}

	/**
	 * The site icon (browser tab, bookmarks, phone home screen): the "P" emblem,
	 * 512x512 with a transparent background, from the theme. Imported once
	 * (_pz_media_key site-icon) and set only while the site has no icon, so an
	 * icon the owner picks in Settings > General is never replaced.
	 */
	private function import_site_icon(): void {
		$icon_id = MediaImporter::find( 'site-icon' );
		if ( 0 === $icon_id ) {
			$source = get_theme_file_path( 'assets/images/site-icon.png' );
			if ( ! file_exists( $source ) ) {
				return;
			}
			require_once ABSPATH . 'wp-admin/includes/file.php';
			require_once ABSPATH . 'wp-admin/includes/media.php';
			require_once ABSPATH . 'wp-admin/includes/image.php';

			// Also make WordPress's exact site icon sizes (32, 180, 192, 270 px).
			require_once ABSPATH . 'wp-admin/includes/class-wp-site-icon.php';
			$sizes = array( new \WP_Site_Icon(), 'additional_sizes' );
			add_filter( 'intermediate_image_sizes_advanced', $sizes );

			// media_handle_sideload() moves the file, so give it a temporary copy.
			$temp    = wp_tempnam( 'pazhamei-site-icon.png' );
			copy( $source, $temp );
			$created = media_handle_sideload(
				array(
					'name'     => 'pazhamei-site-icon.png',
					'tmp_name' => $temp,
				),
				0,
				'Pazhamei site icon'
			);
			remove_filter( 'intermediate_image_sizes_advanced', $sizes );
			if ( is_wp_error( $created ) ) {
				wp_delete_file( $temp );
				$this->note( 'warning', 'Could not import the site icon: ' . $created->get_error_message() );
				return;
			}
			$icon_id = (int) $created;
			update_post_meta( $icon_id, MediaImporter::META_KEY, 'site-icon' );
			update_post_meta( $icon_id, '_wp_attachment_context', 'site-icon' );
			$this->note( 'created', "Site icon imported from the theme (attachment ID {$icon_id})" );
		}

		if ( ! (int) get_option( 'site_icon' ) ) {
			update_option( 'site_icon', $icon_id );
			$this->note( 'updated', "Site icon set to the P emblem (attachment ID {$icon_id})" );
		}
	}

	/**
	 * WordPress makes its own draft Privacy Policy page (the one in Settings > Privacy).
	 * Use that page rather than making a second one: give it the slug `privacy-policy`,
	 * the storefront portal, our draft text (only if it still has WordPress's sample
	 * text), and publish it.
	 */
	private function prepare_privacy_page(): void {
		$page = get_post( (int) get_option( 'wp_page_for_privacy_policy' ) );
		if ( ! $page || 'page' !== $page->post_type || 'trash' === $page->post_status ) {
			return; // No WordPress privacy page: install_pages() creates /privacy-policy/ and link_privacy_page() links it.
		}

		$changes = array();

		if ( 'privacy-policy' !== $page->post_name || 0 !== (int) $page->post_parent ) {
			$taken = get_page_by_path( 'privacy-policy', OBJECT, 'page' );
			if ( $taken && (int) $taken->ID !== (int) $page->ID ) {
				$this->note( 'warning', "The WordPress privacy page (ID {$page->ID}) can't take /privacy-policy/: page ID {$taken->ID} already uses it. Choose one in Settings > Privacy and delete the other." );
				return;
			}
			$changes['post_name']   = 'privacy-policy';
			$changes['post_parent'] = 0;
		}

		// WordPress's sample text always contains "Suggested text:". Replace only that.
		if ( str_contains( $page->post_content, 'Suggested text:' ) ) {
			$changes['post_content'] = (string) PolicyContent::for_path( 'privacy-policy' );
		}

		if ( 'publish' !== $page->post_status ) {
			$changes['post_status'] = 'publish';
		}
		if ( 0 === (int) $page->post_author && self::first_admin_id() > 0 ) {
			$changes['post_author'] = self::first_admin_id();
		}

		update_post_meta( $page->ID, PagePortal::META_KEY, Portals::STOREFRONT );

		if ( $changes ) {
			$result = wp_update_post( wp_slash( array( 'ID' => $page->ID ) + $changes ), true );
			if ( is_wp_error( $result ) ) {
				$this->note( 'warning', 'Could not update the privacy page: ' . $result->get_error_message() );
				return;
			}
			$this->note( 'updated', "Privacy page (ID {$page->ID}): " . implode( ', ', array_keys( $changes ) ) . ' updated' );
		}
	}

	/**
	 * Make sure Settings > Privacy points at /privacy-policy/, and warn about duplicates.
	 */
	private function link_privacy_page(): void {
		$page = get_page_by_path( 'privacy-policy', OBJECT, 'page' );
		if ( $page && (int) get_option( 'wp_page_for_privacy_policy' ) !== (int) $page->ID ) {
			update_option( 'wp_page_for_privacy_policy', (int) $page->ID );
			$this->note( 'updated', "Settings > Privacy now points at /privacy-policy/ (ID {$page->ID})" );
		}

		foreach ( array( 'privacy-policy-2', 'privacy-policy-3' ) as $duplicate ) {
			$extra = get_page_by_path( $duplicate, OBJECT, 'page' );
			if ( $extra && 'trash' !== $extra->post_status ) {
				$this->note( 'warning', "Duplicate privacy page /{$duplicate}/ (ID {$extra->ID}). Delete it in the editor." );
			}
		}
	}

	/**
	 * Starter block content for a new page. Storefront pages get real content
	 * (StorefrontContent); the others get one paragraph saying which phase fills them.
	 * No heading: the page templates already show the page title.
	 *
	 * @param array{slug: string, title: string, parent: string, portal: string, phase: string, template: string} $page Page row.
	 */
	private static function starter_content( array $page ): string {
		return StorefrontContent::for_path( self::path( $page ) ) ?? self::placeholder( $page, $page['phase'], false );
	}

	/**
	 * Starter content written by older versions of this installer. A page whose content
	 * still matches one of these exactly has never been edited, so it may be refreshed.
	 *
	 * @param array{slug: string, title: string, parent: string, portal: string, phase: string, template: string} $page Page row.
	 * @return string[]
	 */
	private static function old_starter_contents( array $page ): array {
		// Version 0.1.0: a heading with the title, and the phase numbers of the old PDF plan.
		$old_phases = array(
			Portals::STOREFRONT => 'Phase 1 (Storefront)',
			Portals::CUSTOMER   => 'Phase 3 (Customer portal)',
			Portals::KITCHEN    => 'Phase 6 (Kitchen portal)',
			Portals::ADMIN      => 'Phase 7 (Admin portal)',
		);

		return array(
			self::placeholder( $page, $old_phases[ $page['portal'] ], true ),
			// Version 0.1.x (Phase 0): one placeholder paragraph, replaced by real content in Phase 1.
			self::placeholder( $page, $page['phase'], false ),
		);
	}

	/**
	 * Build placeholder block content.
	 *
	 * @param array{slug: string, title: string} $page         Page row.
	 * @param string                             $phase        Phase name, e.g. 'Phase 4 (Customer portal)'.
	 * @param bool                               $with_heading Add a heading with the title (old versions only).
	 */
	private static function placeholder( array $page, string $phase, bool $with_heading ): string {
		$content = '';

		if ( $with_heading ) {
			$content .= "<!-- wp:heading {\"level\":2} -->\n";
			$content .= '<h2 class="wp-block-heading">' . esc_html( $page['title'] ) . "</h2>\n";
			$content .= "<!-- /wp:heading -->\n\n";
		}

		$content .= "<!-- wp:paragraph -->\n";
		$content .= '<p>' . esc_html( "This page is a placeholder. Its content is built in {$phase}." ) . "</p>\n";
		$content .= "<!-- /wp:paragraph -->\n";

		// The sign-in page needs a working form now, for testing the portals.
		if ( 'sign-in' === $page['slug'] ) {
			$content .= "\n<!-- wp:shortcode -->\n[woocommerce_my_account]\n<!-- /wp:shortcode -->\n";
		}

		return $content;
	}

	/**
	 * Block content for a Navigation menu: one navigation-link block per page.
	 *
	 * @param array<string, string> $items Label => page path.
	 */
	public static function menu_content( array $items ): string {
		$blocks = array();

		foreach ( $items as $label => $path ) {
			list( $page_path, $fragment ) = array_pad( explode( '#', $path, 2 ), 2, '' );
			$page                         = get_page_by_path( $page_path, OBJECT, 'page' );
			if ( ! $page ) {
				continue;
			}

			// A link to a part of a page (e.g. /plans/#menu) is a custom link.
			$attrs = '' === $fragment
				? array(
					'label' => $label,
					'type'  => 'page',
					'id'    => (int) $page->ID,
					'url'   => get_permalink( $page ),
					'kind'  => 'post-type',
				)
				: array(
					'label' => $label,
					'url'   => get_permalink( $page ) . '#' . $fragment,
					'kind'  => 'custom',
				);

			$blocks[] = serialize_block(
				array(
					'blockName'    => 'core/navigation-link',
					'attrs'        => $attrs,
					'innerBlocks'  => array(),
					'innerHTML'    => '',
					'innerContent' => array(),
				)
			);
		}

		return implode( "\n", $blocks );
	}

	/**
	 * Full path of a page row, e.g. 'account/dashboard'.
	 *
	 * @param array{slug: string, parent: string} $page Page row.
	 */
	private static function path( array $page ): string {
		return '' === $page['parent'] ? $page['slug'] : $page['parent'] . '/' . $page['slug'];
	}

	/**
	 * Add a line to the report.
	 *
	 * @param string $type created | exists | updated | warning.
	 * @param string $text Message.
	 */
	private function note( string $type, string $text ): void {
		$this->report[] = array(
			'type' => $type,
			'text' => $text,
		);
	}
}
