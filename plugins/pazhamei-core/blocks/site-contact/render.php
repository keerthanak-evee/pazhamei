<?php
/**
 * Front-end output of the pz/site-contact block (the footer's contact details).
 *
 * Parts (attribute "part"):
 *   contact  Phone, WhatsApp and email lines, each a link.
 *   social   Instagram and Facebook icons (open in a new tab, with aria-labels).
 *   fssai    "FSSAI Lic. No. …".
 * Values come from Pazhamei → Settings (Domain\SiteInfo). An empty setting
 * hides its item; a part with nothing to show prints nothing.
 *
 * Variables WordPress provides: $attributes, $content, $block.
 *
 * @package Pazhamei
 */

use Pazhamei\Domain\SiteInfo;
use Pazhamei\Settings;
use Pazhamei\Storefront\Icons;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pz_part = in_array( $attributes['part'] ?? '', array( 'contact', 'social', 'fssai' ), true ) ? $attributes['part'] : 'contact';
$pz_rows = array(); // Each: icon, visible text, href, aria-label (or ''), new tab.

if ( 'contact' === $pz_part ) {
	$pz_phone = Settings::site( 'phone' );
	$pz_wa    = Settings::site( 'whatsapp' );
	$pz_email = Settings::site( 'support_email' );
	if ( '' !== $pz_phone ) {
		/* translators: %s: phone number. */
		$pz_rows[] = array( 'phone', $pz_phone, SiteInfo::tel_href( $pz_phone ), sprintf( __( 'Call the kitchen on %s', 'pazhamei-core' ), $pz_phone ), false );
	}
	if ( '' !== $pz_wa ) {
		// A chat link shows "Chat with PAZHAMEI"; a number shows the number.
		$pz_wa_label = SiteInfo::is_whatsapp_link( $pz_wa )
			? __( 'Chat with PAZHAMEI on WhatsApp (opens in a new tab)', 'pazhamei-core' )
			/* translators: %s: WhatsApp number. */
			: sprintf( __( 'WhatsApp the kitchen on %s (opens in a new tab)', 'pazhamei-core' ), $pz_wa );
		$pz_rows[]   = array( 'whatsapp', SiteInfo::whatsapp_label( $pz_wa ), SiteInfo::whatsapp_href( $pz_wa ), $pz_wa_label, true );
	}
	$pz_rows[] = array( 'mail', $pz_email, 'mailto:' . $pz_email, '', false );
} elseif ( 'social' === $pz_part ) {
	$pz_ig = Settings::site( 'instagram_url' );
	$pz_fb = Settings::site( 'facebook_url' );
	if ( '' !== $pz_ig ) {
		$pz_rows[] = array( 'instagram', '', $pz_ig, __( 'Pazhamei on Instagram (opens in a new tab)', 'pazhamei-core' ), true );
	}
	if ( '' !== $pz_fb ) {
		$pz_rows[] = array( 'facebook', '', $pz_fb, __( 'Pazhamei on Facebook (opens in a new tab)', 'pazhamei-core' ), true );
	}
} else {
	$pz_line = SiteInfo::fssai_line( Settings::site( 'fssai' ) );
	if ( '' !== $pz_line ) {
		printf( '<p %s>%s</p>', get_block_wrapper_attributes( array( 'class' => 'pz-site-contact pz-site-contact--fssai' ) ), esc_html( $pz_line ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes the wrapper attributes.
	}
	return;
}

if ( ! $pz_rows ) {
	return;
}
?>
<ul <?php echo get_block_wrapper_attributes( array( 'class' => 'pz-site-contact pz-site-contact--' . $pz_part ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes this. ?>>
	<?php foreach ( $pz_rows as list( $pz_icon, $pz_text, $pz_href, $pz_label, $pz_new_tab ) ) : ?>
		<li>
			<a href="<?php echo esc_url( $pz_href, array( 'https', 'http', 'tel', 'mailto' ) ); ?>"<?php echo '' !== $pz_label ? ' aria-label="' . esc_attr( $pz_label ) . '"' : ''; ?><?php echo $pz_new_tab ? ' target="_blank" rel="noopener"' : ''; ?>>
				<?php echo Icons::svg( $pz_icon, 'social' === $pz_part ? 22 : 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?>
				<?php if ( '' !== $pz_text ) : ?>
					<span><?php echo esc_html( $pz_text ); ?></span>
				<?php endif; ?>
			</a>
		</li>
	<?php endforeach; ?>
</ul>
