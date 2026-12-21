<?php
/**
 * Front end of the pz/manage-customers block: /manage/customers.
 *
 * Without ?c= it is the customer list with search (name, email, mobile,
 * pincode or number). With ?c=<id> it is one customer's page, with tabs
 * (?tab=overview|packs|orders|support|log). Everything is a plain link, so it
 * works without scripts; actions are forms that assets/js/manage.js sends to
 * POST /pz/v1/manage/customers/<id>/action.
 *
 * The parts live in parts/: list.php, profile.php and one file per tab.
 *
 * Variables WordPress provides: $attributes, $content, $block.
 *
 * @package Pazhamei
 */

use Pazhamei\Manage\ManageUi;
use Pazhamei\Services\Engine;
use Pazhamei\Services\ManageCustomers;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( wp_is_serving_rest_request() ) {
	echo '<p>' . esc_html__( 'The admin customer list and profile show here.', 'pazhamei-core' ) . '</p>';
	return;
}
if ( ! ManageUi::allowed() ) {
	return;
}

ManageUi::boot();
$pz_engine = Engine::live();
// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only screens; every change goes through the REST route with a nonce.
$pz_c   = isset( $_GET['c'] ) ? absint( wp_unslash( $_GET['c'] ) ) : 0;
$pz_q   = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';
$pz_pg  = isset( $_GET['pg'] ) ? max( 1, absint( wp_unslash( $_GET['pg'] ) ) ) : 1;
$pz_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'overview';
$pz_cm  = isset( $_GET['cm'] ) ? sanitize_text_field( wp_unslash( $_GET['cm'] ) ) : '';
$pz_cd  = isset( $_GET['cd'] ) ? sanitize_text_field( wp_unslash( $_GET['cd'] ) ) : '';
// phpcs:enable
$pz_base = home_url( '/manage/customers/' );
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'pz-m pz-m-customers pz-portal-block' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes this. ?>
	data-wp-interactive="pz/manage" data-wp-init="callbacks.start">
	<?php echo ManageUi::messages(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup. ?>
	<?php
	if ( $pz_c > 0 && ManageCustomers::is_customer( $pz_c ) ) {
		include __DIR__ . '/parts/profile.php';
	} elseif ( $pz_c > 0 ) {
		echo '<div class="pz-m-card"><p class="pz-m-empty">' . esc_html__( 'There is no customer with that number.', 'pazhamei-core' ) . '</p><p><a href="' . esc_url( $pz_base ) . '">' . esc_html__( 'Back to all customers', 'pazhamei-core' ) . '</a></p></div>';
	} else {
		include __DIR__ . '/parts/list.php';
	}
	?>
</div>
