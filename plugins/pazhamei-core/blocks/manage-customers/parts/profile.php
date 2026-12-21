<?php
/**
 * One customer's page: header and tabs (part of pz/manage-customers).
 *
 * Variables from render.php: $pz_engine, $pz_c, $pz_tab, $pz_cm, $pz_cd, $pz_base.
 * Sets $pz_p (the profile data from Services\ManageCustomers) for the tab files.
 *
 * @package Pazhamei
 */

use Pazhamei\Manage\ManageUi;
use Pazhamei\Services\ManageCustomers;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pz_p    = ManageCustomers::profile( $pz_engine, $pz_c );
$pz_tabs = array(
	'overview' => __( 'Overview', 'pazhamei-core' ),
	'packs'    => __( 'Packs and calendar', 'pazhamei-core' ),
	'orders'   => __( 'Orders', 'pazhamei-core' ),
	'support'  => __( 'Support', 'pazhamei-core' ),
	'log'      => __( 'Change log', 'pazhamei-core' ),
);
if ( ! isset( $pz_tabs[ $pz_tab ] ) ) {
	$pz_tab = 'overview';
}
?>
<p><a href="<?php echo esc_url( $pz_base ); ?>"><?php esc_html_e( 'Back to all customers', 'pazhamei-core' ); ?></a></p>
<div class="pz-m-head">
	<h2><?php echo esc_html( $pz_p['name'] ); ?></h2>
	<span class="pz-m-sub" style="margin:0"><?php echo esc_html( '#' . $pz_p['id'] ); ?></span>
	<?php echo ManageUi::chip( $pz_p['verified'] ? 'Verified' : 'Not verified', $pz_p['verified'] ? 'ok' : 'warn' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside. ?>
</div>

<ul class="pz-m-tabs" aria-label="<?php esc_attr_e( 'Customer sections', 'pazhamei-core' ); ?>">
	<?php foreach ( $pz_tabs as $pz_key => $pz_label ) : ?>
		<li><a href="<?php echo esc_url( add_query_arg( array( 'c' => $pz_c, 'tab' => $pz_key ), $pz_base ) ); ?>"<?php echo $pz_key === $pz_tab ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $pz_label ); ?></a></li>
	<?php endforeach; ?>
</ul>

<?php include __DIR__ . '/' . $pz_tab . '.php'; ?>
