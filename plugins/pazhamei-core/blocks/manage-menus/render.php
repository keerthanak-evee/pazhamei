<?php
/**
 * Front end of the pz/manage-menus block: /manage/menu.
 *
 * Four tabs (?tab=): dated menus (the default), rotation, dishes and
 * "replace a meal". A strip at the top counts the gaps (dishes without
 * allergens or calories, dated menus whose photo is still a placeholder).
 * Everything changes through POST /pz/v1/manage/menu and /manage/media; the
 * menu rules live in Services\MenuService.
 *
 * The parts live in parts/: menus.php, rotation.php, dishes.php, swap.php.
 *
 * Variables WordPress provides: $attributes, $content, $block.
 *
 * @package Pazhamei
 */

use Pazhamei\Manage\ManageUi;
use Pazhamei\Services\Engine;
use Pazhamei\Services\ManageMenus;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( wp_is_serving_rest_request() ) {
	echo '<p>' . esc_html__( 'The admin Menus screen shows here.', 'pazhamei-core' ) . '</p>';
	return;
}
if ( ! ManageUi::allowed() || ! current_user_can( 'pz_manage_menu' ) ) {
	return;
}

ManageUi::boot();
$pz_engine = Engine::live();
$pz_base   = home_url( '/manage/menu/' );
// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only screens; every change goes through the REST routes with a nonce.
$pz_tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'menus';
$pz_tabs = array(
	'menus'    => __( 'Dated menus', 'pazhamei-core' ),
	'rotation' => __( 'Rotation', 'pazhamei-core' ),
	'dishes'   => __( 'Dishes', 'pazhamei-core' ),
	'swap'     => __( 'Replace a meal', 'pazhamei-core' ),
);
if ( ! isset( $pz_tabs[ $pz_tab ] ) ) {
	$pz_tab = 'menus';
}
// phpcs:enable
$pz_gaps = ManageMenus::gaps( $pz_engine );
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'pz-m pz-m-menus pz-portal-block' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes this. ?>
	data-wp-interactive="pz/manage" data-wp-init="callbacks.start">
	<?php echo ManageUi::messages(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup. ?>

	<?php if ( $pz_gaps['dishes'] || $pz_gaps['days'] ) : ?>
		<ul class="pz-m-alerts" aria-label="<?php esc_attr_e( 'Gaps', 'pazhamei-core' ); ?>">
			<?php if ( $pz_gaps['dishes'] ) : ?>
				<li class="is-warn"><a href="<?php echo esc_url( add_query_arg( 'tab', 'dishes', $pz_base ) ); ?>"><?php echo esc_html( sprintf( /* translators: %d: number of dishes */ _n( '%d dish has no allergens or no calories', '%d dishes have no allergens or no calories', count( $pz_gaps['dishes'] ), 'pazhamei-core' ), count( $pz_gaps['dishes'] ) ) ); ?></a></li>
			<?php endif; ?>
			<?php if ( $pz_gaps['days'] ) : ?>
				<li class="is-warn"><a href="<?php echo esc_url( $pz_base ); ?>"><?php echo esc_html( sprintf( /* translators: %d: number of menus */ _n( '%d menu in the next two weeks still has a placeholder photo', '%d menus in the next two weeks still have a placeholder photo', count( $pz_gaps['days'] ), 'pazhamei-core' ), count( $pz_gaps['days'] ) ) ); ?></a></li>
			<?php endif; ?>
		</ul>
	<?php endif; ?>

	<ul class="pz-m-tabs" aria-label="<?php esc_attr_e( 'Menu sections', 'pazhamei-core' ); ?>">
		<?php foreach ( $pz_tabs as $pz_key => $pz_label ) : ?>
			<li><a href="<?php echo esc_url( 'menus' === $pz_key ? $pz_base : add_query_arg( 'tab', $pz_key, $pz_base ) ); ?>"<?php echo $pz_key === $pz_tab ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $pz_label ); ?></a></li>
		<?php endforeach; ?>
	</ul>

	<?php include __DIR__ . '/parts/' . $pz_tab . '.php'; ?>
</div>
