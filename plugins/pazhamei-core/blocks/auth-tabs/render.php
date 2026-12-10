<?php
/**
 * Front-end output of the pz/auth-tabs block: Login | Register | Reset.
 *
 * Plain links to /sign-in/?view=login|register|reset (Domain\AuthView), so
 * each tab can be linked to and works without JavaScript. The current tab
 * has aria-current="page". Nothing is shown on the account view (signed in).
 *
 * Variables WordPress provides: $attributes, $content, $block.
 *
 * @package Pazhamei
 */

use Pazhamei\Domain\AuthView;
use Pazhamei\Woo\AccountForms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pz_view = wp_is_serving_rest_request() ? AuthView::SIGN_IN : AccountForms::view(); // Editor preview: Login.
if ( AuthView::ACCOUNT === $pz_view ) {
	return;
}
?>
<nav <?php echo get_block_wrapper_attributes( array( 'class' => 'pz-auth-tabs' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes this. ?> aria-label="<?php esc_attr_e( 'Account', 'pazhamei-core' ); ?>">
	<?php foreach ( AuthView::tabs( $pz_view, AccountForms::page_url() ) as $pz_tab ) : ?>
		<a class="pz-auth-tabs__tab<?php echo $pz_tab['current'] ? ' is-current' : ''; ?>" href="<?php echo esc_url( $pz_tab['url'] ); ?>"<?php echo $pz_tab['current'] ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $pz_tab['label'] ); ?></a>
	<?php endforeach; ?>
</nav>
