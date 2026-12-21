<?php
/**
 * Front end of the pz/account-rail block: the customer's left pane, shown on
 * every page of the customer area (Dashboard, Profile, Subscriptions,
 * Payments & invoices, Support, Lunch calendar).
 *
 * The signed-in customer's initials, name and email at the top, the page
 * links (the current one is marked aria-current="page"), "Quick access" and
 * a decorative drawing. Plain links to normal pages; no script. On a phone
 * the links become one row you scroll sideways, above the page.
 *
 * Variables WordPress provides: $attributes, $content, $block.
 *
 * @package Pazhamei
 */

use Pazhamei\Storefront\Icons;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( wp_is_serving_rest_request() ) {
	echo '<p>' . esc_html__( 'The customer’s left pane shows here.', 'pazhamei-core' ) . '</p>';
	return;
}

$pz_user = wp_get_current_user();
$pz_name = trim( (string) $pz_user->display_name );
$pz_name = '' !== $pz_name ? $pz_name : (string) $pz_user->user_login;
$pz_init = '';
foreach ( array_slice( preg_split( '/\s+/u', $pz_name ) ?: array(), 0, 2 ) as $pz_word ) {
	$pz_init .= mb_strtoupper( mb_substr( $pz_word, 0, 1 ) );
}

// The pages: path, icon, label. "Quick access" comes second.
$pz_rail_pages = array(
	array( '/account/dashboard/', 'grid', __( 'Dashboard', 'pazhamei-core' ) ),
	array( '/account/profile/', 'user', __( 'Profile', 'pazhamei-core' ) ),
	array( '/account/subscriptions/', 'utensils', __( 'Subscriptions', 'pazhamei-core' ) ),
	array( '/account/payments/', 'receipt', __( 'Payments & invoices', 'pazhamei-core' ) ),
	array( '/account/support/', 'headset', __( 'Support', 'pazhamei-core' ) ),
);
$pz_rail_quick = array(
	array( '/account/calendar/', 'calendar-days', __( 'Lunch calendar', 'pazhamei-core' ) ),
);

// The path of the page being shown, to mark its link.
$pz_rail_here = trailingslashit( (string) wp_parse_url( (string) ( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_PATH ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Only the path is compared, never printed.

$pz_rail_link = static function ( array $item ) use ( $pz_rail_here ): string {
	$current = trailingslashit( (string) wp_parse_url( home_url( $item[0] ), PHP_URL_PATH ) ) === $pz_rail_here;
	return '<a href="' . esc_url( home_url( $item[0] ) ) . '"' . ( $current ? ' aria-current="page"' : '' ) . '>'
		. Icons::svg( $item[1], 18 ) . '<span>' . esc_html( $item[2] ) . '</span></a>';
};
?>
<aside <?php echo get_block_wrapper_attributes( array( 'class' => 'pz-rail' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes this. ?>>
	<div class="pz-rail__who">
		<span class="pz-rail__avatar" aria-hidden="true"><?php echo esc_html( $pz_init ); ?></span>
		<div>
			<strong><?php echo esc_html( $pz_name ); ?></strong>
			<small><?php echo esc_html( (string) $pz_user->user_email ); ?></small>
		</div>
	</div>
	<nav class="pz-rail__nav" aria-label="<?php esc_attr_e( 'Account', 'pazhamei-core' ); ?>">
		<?php foreach ( $pz_rail_pages as $pz_rail_item ) : ?>
			<?php echo $pz_rail_link( $pz_rail_item ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts and fixed SVG. ?>
		<?php endforeach; ?>
	</nav>
	<nav class="pz-rail__quick" aria-label="<?php esc_attr_e( 'Quick access', 'pazhamei-core' ); ?>">
		<p class="pz-rail__heading"><?php esc_html_e( 'Quick access', 'pazhamei-core' ); ?></p>
		<?php foreach ( $pz_rail_quick as $pz_rail_item ) : ?>
			<?php echo $pz_rail_link( $pz_rail_item ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts and fixed SVG. ?>
		<?php endforeach; ?>
	</nav>
	<div class="pz-rail__scenery" aria-hidden="true" style="background-image:url('<?php echo esc_url( get_theme_file_uri( 'assets/images/dashboard/scenery.webp' ) ); ?>')"></div>
</aside>
