<?php
/**
 * FooterMigration: brings a footer saved in the Site Editor up to date.
 *
 * The owner's footer was saved in the Site Editor (a wp_template_part post),
 * so changes to the theme's parts/footer.html don't reach it. Run by
 * `wp pz install-pages`, this replaces only the exact texts we wrote
 * ourselves (feedback fixes, 10 Dec 2026):
 * - "Lunch delivery · Mon–Sat, noon–1 pm" → the delivery window from Settings;
 * - the "Phone: … Email: …" paragraph (with the old pazhameifuelmeals.in or
 *   pazhamei.in address) → the pz/site-contact blocks (phone, WhatsApp,
 *   support email, social icons, FSSAI line, all from Settings).
 * Anything else the owner wrote stays as it is. If an old address or the
 * old delivery time is still in the footer afterwards (because it was
 * edited by hand), the report says so, for a manual change in the Site Editor.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Install;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Site Editor footer update.
 */
final class FooterMigration {

	/** The new delivery line. */
	public const NEW_DELIVERY = '<p>Porur, Chennai<br>Lunch delivery · Mon–Sat, <span data-pz="delivery_window">by 11:30 AM</span></p>';

	/** The footer's copyright line (owner, 17 Dec 2026). */
	public const COPYRIGHT = '© 2026 PAZHAMEI PRIVATE LIMITED';

	/** The blocks that replace the old Phone / Email paragraph. */
	public const NEW_CONTACT = "<!-- wp:pz/site-contact {\"part\":\"contact\"} /-->\n\n<!-- wp:pz/site-contact {\"part\":\"social\",\"style\":{\"spacing\":{\"margin\":{\"top\":\"var:preset|spacing|30\"}}}} /-->\n\n<!-- wp:pz/site-contact {\"part\":\"fssai\",\"style\":{\"spacing\":{\"margin\":{\"top\":\"var:preset|spacing|30\"}}}} /-->";

	/** The old text wordmark at the top of the footer's first column. */
	public const OLD_WORDMARK = '<!-- wp:paragraph {"style":{"typography":{"letterSpacing":"0.08em","fontWeight":"700"}},"textColor":"kora","fontSize":"large","fontFamily":"brand"} -->'
		. "\n" . '<p class="has-kora-color has-text-color has-brand-font-family has-large-font-size" style="font-weight:700;letter-spacing:0.08em">PAZHAMEI</p>'
		. "\n" . '<!-- /wp:paragraph -->';

	/** The full logo (the site logo) that replaces it: the header shows only the emblem (17 Dec 2026). */
	public const FOOTER_LOGO = '<!-- wp:site-logo {"width":120,"shouldSyncIcon":false,"className":"pz-footer-logo"} /-->';

	/** Texts that must not be left in the footer. */
	public const OLD_TEXTS = array( 'pazhameifuelmeals', 'pazhamei.in', 'noon–1 pm', 'noon to 1 pm', 'Guindy' );

	/**
	 * Update a footer's content (plain PHP, unit-tested).
	 *
	 * @param string $content Footer block markup.
	 * @return string Updated markup (unchanged when nothing matched).
	 */
	public static function update( string $content ): string {
		$content = str_replace( '<p>Guindy, Chennai<br>Lunch delivery · Mon–Sat, noon–1 pm</p>', self::NEW_DELIVERY, $content );

		// Content pages (17 Dec 2026): the kitchen is in Porur; "Our story" and "Contact"
		// links; the legal entity in the copyright line. Only our own exact texts change.
		$content = str_replace(
			array(
				'<p>Guindy, Chennai<br>Lunch delivery · Mon–Sat, <span data-pz="delivery_window">12:00–1:00 pm</span></p>',
				'<li><a href="/about-us/">About Us</a></li>',
				'<li><a href="/about-us/#contact">Enquire</a></li>',
				'<li><a href="/contact/#contact">Enquire</a></li>',
				'<p class="alignwide">© 2026 Pazhamei. All rights reserved.</p>',
				// Second round: the footer links match the header menu (Plans, Contact us).
				'<li><a href="/plans">Meal plans</a></li>',
				'<li><a href="/contact/">Contact</a></li>',
			),
			array(
				self::NEW_DELIVERY,
				'<li><a href="/about-us/">Our story</a></li>',
				'<li><a href="/contact/">Contact</a></li>',
				'<li><a href="/contact/">Contact</a></li>',
				'<p class="alignwide">' . self::COPYRIGHT . '</p>',
				'<li><a href="/plans">Plans</a></li>',
				'<li><a href="/contact/">Contact us</a></li>',
			),
			$content
		);

		// UI fixes (17 Dec 2026): the full logo replaces the text wordmark.
		$content = str_replace( self::OLD_WORDMARK, self::FOOTER_LOGO, $content );

		$old_contact = '#<!-- wp:paragraph -->\s*<p>Phone: <a href="tel:\+919840972110">\+91 98409 72110</a><br>Email: <a href="mailto:[a-z.@]+">[a-z.@]+</a></p>\s*<!-- /wp:paragraph -->#u';
		return (string) preg_replace( $old_contact, self::NEW_CONTACT, $content );
	}

	/**
	 * Old texts still in a footer.
	 *
	 * @param string $content Footer markup.
	 * @return string[]
	 */
	public static function leftovers( string $content ): array {
		return array_values( array_filter( self::OLD_TEXTS, static fn( string $text ): bool => false !== strpos( $content, $text ) ) );
	}

	/**
	 * Update every saved footer template part.
	 *
	 * @return array<int, array{type: string, text: string}> Report lines.
	 */
	public static function run(): array {
		$report = array();
		$parts  = get_posts(
			array(
				'post_type'   => 'wp_template_part',
				'post_status' => array( 'publish', 'draft', 'private' ),
				'name'        => 'footer',
				'numberposts' => -1,
			)
		);
		foreach ( $parts as $part ) {
			$content = self::update( (string) $part->post_content );
			if ( $content !== $part->post_content ) {
				wp_update_post( wp_slash( array( 'ID' => $part->ID, 'post_content' => $content ) ) );
				$report[] = array(
					'type' => 'updated',
					'text' => "Site Editor footer (ID {$part->ID}): brought up to date with the theme footer (logo, links, delivery time and contact details from Pazhamei → Settings); nothing else changed",
				);
			}
			$left = self::leftovers( $content );
			if ( $left ) {
				$report[] = array(
					'type' => 'warning',
					'text' => "Site Editor footer (ID {$part->ID}) still contains: " . implode( ', ', $left ) . '. It was edited by hand, so change it in Appearance → Editor → Patterns → Footer.',
				);
			}
		}
		return $report;
	}
}
