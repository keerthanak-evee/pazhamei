<?php
/**
 * Front-end output of the pz/account-rail block: the customer's left-hand
 * menu on the dashboard, profile, history and support pages.
 *
 * Plain links to normal pages. The page you are on is marked
 * aria-current="page". On a phone the menu folds behind a button, which the
 * Interactivity API opens and closes (view.js).
 *
 * Variables WordPress provides: $attributes, $content, $block.
 *
 * @package Pazhamei
 */

use Pazhamei\Storefront\Icons;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// The menu: label => path. "Payments & invoices" is the second card on the history page.
$pz_rail_items = array(
	array(
		'label' => __( 'Overview & calendar', 'pazhamei-core' ),
		'path'  => '/account/dashboard/',
	),
	array(
		'label' => __( 'My profile', 'pazhamei-core' ),
		'path'  => '/account/profile/',
	),
	array(
		'label' => __( 'My subscriptions', 'pazhamei-core' ),
		'path'  => '/account/history/',
	),
	array(
		'label' => __( 'Payments & invoices', 'pazhamei-core' ),
		'path'  => '/account/history/',
		'hash'  => '#pz-history-payments',
	),
	array(
		'label' => __( 'Help & support', 'pazhamei-core' ),
		'path'  => '/account/support/',
	),
);

// The path of the page being shown, to mark its menu item.
$pz_rail_here = trailingslashit( (string) wp_parse_url( (string) ( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_PATH ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Only the path is compared, never printed.
?>
<aside <?php echo get_block_wrapper_attributes( array( 'class' => 'pz-rail' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes this. ?>
	data-wp-interactive="pz/account-rail"
	<?php echo wp_kses_data( wp_interactivity_data_wp_context( array( 'open' => false ) ) ); ?>>
	<p class="pz-rail__heading"><?php esc_html_e( 'Your account', 'pazhamei-core' ); ?></p>
	<button type="button" class="pz-rail__toggle" aria-controls="pz-rail-menu" aria-expanded="false"
		data-wp-on--click="actions.toggle" data-wp-bind--aria-expanded="context.open">
		<?php esc_html_e( 'Account menu', 'pazhamei-core' ); ?> <?php echo Icons::svg( 'bars', 14 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?>
	</button>
	<div class="pz-rail__menu" id="pz-rail-menu" data-wp-class--is-open="context.open">
		<nav aria-label="<?php esc_attr_e( 'Account navigation', 'pazhamei-core' ); ?>">
			<?php foreach ( $pz_rail_items as $pz_rail_item ) : ?>
				<?php
				$pz_rail_current = ! isset( $pz_rail_item['hash'] ) && trailingslashit( (string) wp_parse_url( home_url( $pz_rail_item['path'] ), PHP_URL_PATH ) ) === $pz_rail_here;
				?>
				<a href="<?php echo esc_url( home_url( $pz_rail_item['path'] ) . ( $pz_rail_item['hash'] ?? '' ) ); ?>"<?php echo $pz_rail_current ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $pz_rail_item['label'] ); ?></a>
			<?php endforeach; ?>
		</nav>
		<div class="pz-rail__shortcuts">
			<p class="pz-rail__heading"><?php esc_html_e( 'Quick links', 'pazhamei-core' ); ?></p>
			<a href="<?php echo esc_url( home_url( '/account/meals/' ) ); ?>"><?php esc_html_e( 'Browse meals', 'pazhamei-core' ); ?> <?php echo Icons::svg( 'arrow-right', 12 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?></a>
			<a href="<?php echo esc_url( home_url( '/account/meals/#plans' ) ); ?>"><?php esc_html_e( 'Buy a plan', 'pazhamei-core' ); ?> <?php echo Icons::svg( 'arrow-right', 12 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?></a>
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Public website', 'pazhamei-core' ); ?> <?php echo Icons::svg( 'arrow-right', 12, 'pz-icon--turned' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?></a>
		</div>
	</div>
</aside>
