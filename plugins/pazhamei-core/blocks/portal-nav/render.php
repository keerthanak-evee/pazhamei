<?php
/**
 * Front-end output of the pz/portal-nav block.
 *
 * 1. The Navigation menu for the current page's portal (Storefront if none).
 * 2. Account links: Sign in when logged out; otherwise My account / Kitchen /
 *    Manage (whichever the user may open) and Sign out.
 *
 * Variables WordPress provides: $attributes, $content, $block.
 *
 * @package Pazhamei
 */

use Pazhamei\Access\PagePortal;
use Pazhamei\Access\PortalMenus;
use Pazhamei\Access\Portals;
use Pazhamei\Domain\SiteInfo;
use Pazhamei\Settings;
use Pazhamei\Storefront\Icons;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pz_menu_id = PortalMenus::id_for( PagePortal::current() );

// Build the account links.
$pz_links = array();
if ( is_user_logged_in() ) {
	foreach ( Portals::account_links( (array) wp_get_current_user()->roles ) as $pz_link ) {
		$pz_links[] = array(
			'label' => $pz_link['label'],
			'url'   => home_url( $pz_link['path'] ),
			'style' => 'outline',
		);
	}
	$pz_links[] = array(
		'label' => __( 'Sign out', 'pazhamei-core' ),
		'url'   => wp_logout_url( home_url( '/' ) ),
		'style' => 'fill',
	);
}

// Tap-to-call on phones, on storefront pages only, when a phone number is set.
$pz_tel = Portals::STOREFRONT === PagePortal::current() ? SiteInfo::tel_href( Settings::site( 'phone' ) ) : '';
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'pz-portal-nav' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes this. ?>>
	<?php
	if ( $pz_menu_id > 0 ) {
		// Let core render the menu, so it gets the mobile overlay and editor support for free.
		$pz_nav = do_blocks( '<!-- wp:navigation {"ref":' . (int) $pz_menu_id . ',"overlayMenu":"mobile","overlayBackgroundColor":"cream","overlayTextColor":"maroon","layout":{"type":"flex","justifyContent":"right"}} /-->' );

		// The phone menu's open and close buttons use our Font Awesome icons (bars, xmark) in
		// place of core's. The buttons keep core's aria-labels ("Open menu", "Close menu").
		foreach ( array(
			'open'  => Icons::svg( 'bars', 22 ),
			'close' => Icons::svg( 'close', 22 ),
		) as $pz_which => $pz_icon ) {
			$pz_nav = (string) preg_replace(
				'#(<button\b[^>]*\bwp-block-navigation__responsive-container-' . $pz_which . '\b[^>]*>)\s*<svg\b.*?</svg>#s',
				'$1' . $pz_icon,
				$pz_nav,
				1
			);
		}
		echo $pz_nav; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core block output and our fixed SVGs.
	}
	?>
	<?php if ( '' !== $pz_tel ) : ?>
		<a class="pz-portal-nav__call" href="<?php echo esc_url( $pz_tel, array( 'tel' ) ); ?>" aria-label="<?php esc_attr_e( 'Call the kitchen', 'pazhamei-core' ); ?>"><?php echo Icons::svg( 'phone', 22 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?></a>
	<?php endif; ?>
	<div class="pz-portal-nav__account wp-block-buttons">
		<?php if ( ! is_user_logged_in() ) : ?>
			<div class="wp-block-button pz-portal-nav__auth">
				<a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( home_url( '/sign-in/' ) ); ?>"><?php esc_html_e( 'Sign in', 'pazhamei-core' ); ?></a>
			</div>
		<?php endif; ?>
		<?php foreach ( $pz_links as $pz_link ) : ?>
			<div class="wp-block-button pz-portal-nav__wide<?php echo 'outline' === $pz_link['style'] ? ' is-style-outline' : ''; ?>">
				<a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( $pz_link['url'] ); ?>"><?php echo esc_html( $pz_link['label'] ); ?></a>
			</div>
		<?php endforeach; ?>
	</div>
	<?php if ( $pz_links ) : ?>
		<?php // Phones: the same links behind one round account button, so they never cover the logo. ?>
		<details class="pz-portal-nav__menu">
			<summary class="pz-portal-nav__menu-button">
				<svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true" focusable="false"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-8 8-8s8 3.6 8 8"/></svg>
				<span class="screen-reader-text"><?php esc_html_e( 'Your account', 'pazhamei-core' ); ?></span>
			</summary>
			<ul class="pz-portal-nav__menu-list">
				<?php foreach ( $pz_links as $pz_link ) : ?>
					<li><a href="<?php echo esc_url( $pz_link['url'] ); ?>"><?php echo esc_html( $pz_link['label'] ); ?></a></li>
				<?php endforeach; ?>
			</ul>
		</details>
	<?php endif; ?>
</div>
