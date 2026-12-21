<?php
/**
 * Front end of the pz/manage-rail block: the admin portal's left pane.
 *
 * Shown on every /manage page: the signed-in admin's initials, name and role,
 * then one link per screen (the current one is marked aria-current="page").
 * Plain links to normal pages; no script. On a phone the links become one row
 * you scroll sideways. The screens come from Manage\ManageUi::PAGES.
 *
 * Variables WordPress provides: $attributes, $content, $block.
 *
 * @package Pazhamei
 */

use Pazhamei\Manage\ManageUi;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( wp_is_serving_rest_request() ) {
	echo '<p>' . esc_html__( 'The admin left pane shows here.', 'pazhamei-core' ) . '</p>';
	return;
}
if ( ! ManageUi::allowed() ) {
	return;
}

$pz_user = wp_get_current_user();
$pz_name = trim( (string) $pz_user->display_name );
$pz_name = '' !== $pz_name ? $pz_name : (string) $pz_user->user_login;
$pz_init = '';
foreach ( array_slice( preg_split( '/\s+/u', $pz_name ) ?: array(), 0, 2 ) as $pz_word ) {
	$pz_init .= mb_strtoupper( mb_substr( $pz_word, 0, 1 ) );
}
$pz_role = in_array( 'administrator', (array) $pz_user->roles, true ) ? __( 'Owner', 'pazhamei-core' ) : __( 'Admin', 'pazhamei-core' );

// The page being shown: the longest rail link that starts its path marks it (a customer page stays under Customers).
$pz_here = trailingslashit( (string) wp_parse_url( (string) ( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_PATH ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Only the path is compared, never printed.
$pz_best = '';
foreach ( ManageUi::PAGES as $pz_item ) {
	$pz_path = trailingslashit( (string) wp_parse_url( home_url( $pz_item[0] ), PHP_URL_PATH ) );
	if ( 0 === strpos( $pz_here, $pz_path ) && strlen( $pz_path ) > strlen( $pz_best ) ) {
		$pz_best = $pz_path;
	}
}
?>
<aside <?php echo get_block_wrapper_attributes( array( 'class' => 'pz-rail' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes this. ?>>
	<div class="pz-rail__who">
		<span class="pz-rail__avatar" aria-hidden="true"><?php echo esc_html( $pz_init ); ?></span>
		<div>
			<strong><?php echo esc_html( $pz_name ); ?></strong>
			<small><?php echo esc_html( $pz_role ); ?></small>
		</div>
	</div>
	<nav class="pz-rail__nav" aria-label="<?php esc_attr_e( 'Admin', 'pazhamei-core' ); ?>">
		<?php foreach ( ManageUi::PAGES as $pz_item ) : ?>
			<?php $pz_path = trailingslashit( (string) wp_parse_url( home_url( $pz_item[0] ), PHP_URL_PATH ) ); ?>
			<a href="<?php echo esc_url( home_url( $pz_item[0] ) ); ?>"<?php echo $pz_path === $pz_best ? ' aria-current="page"' : ''; ?>>
				<?php echo ManageUi::icon( $pz_item[1] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?>
				<span><?php echo esc_html( $pz_item[2] ); ?></span>
			</a>
		<?php endforeach; ?>
	</nav>
</aside>
