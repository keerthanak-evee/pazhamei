<?php
/**
 * Overview tab: contact, delivery address, food, reminders, verification, trial.
 *
 * Variables: $pz_p (profile data), $pz_c (customer ID).
 *
 * @package Pazhamei
 */

use Pazhamei\Manage\ManageUi;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pz_yes = static fn( bool $on ): string => $on ? 'On' : 'Off';
?>
<div class="pz-m-grid">
	<section class="pz-m-card">
		<h2><?php esc_html_e( 'Contact', 'pazhamei-core' ); ?></h2>
		<dl class="pz-m-dl">
			<dt><?php esc_html_e( 'Email', 'pazhamei-core' ); ?></dt><dd><?php echo esc_html( $pz_p['email'] ); ?></dd>
			<dt><?php esc_html_e( 'Mobile', 'pazhamei-core' ); ?></dt><dd><?php echo esc_html( '' !== $pz_p['mobile'] ? $pz_p['mobile'] : '—' ); ?></dd>
			<dt><?php esc_html_e( 'Joined', 'pazhamei-core' ); ?></dt><dd><?php echo esc_html( $pz_p['registered'] ); ?></dd>
			<dt><?php esc_html_e( 'Email check', 'pazhamei-core' ); ?></dt>
			<dd><?php echo ManageUi::chip( $pz_p['verified'] ? 'Verified' : 'Not verified', $pz_p['verified'] ? 'ok' : 'warn' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside. ?></dd>
		</dl>
		<?php if ( ! $pz_p['verified'] ) : ?>
			<div class="pz-m-acts">
				<?php echo ManageUi::action( 'mark_verified', $pz_c, __( 'Mark as verified', 'pazhamei-core' ), '', array( 'confirm' => __( 'Mark this account as verified without the email link?', 'pazhamei-core' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built and escaped in ManageUi. ?>
				<?php echo ManageUi::action( 'resend_link', $pz_c, __( 'Resend link', 'pazhamei-core' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built and escaped in ManageUi. ?>
			</div>
		<?php endif; ?>
	</section>

	<section class="pz-m-card">
		<h2><?php esc_html_e( 'Delivery address', 'pazhamei-core' ); ?></h2>
		<dl class="pz-m-dl">
			<dt><?php esc_html_e( 'Address', 'pazhamei-core' ); ?></dt><dd><?php echo esc_html( '' !== $pz_p['address'] ? $pz_p['address'] : '—' ); ?></dd>
			<dt><?php esc_html_e( 'Landmark', 'pazhamei-core' ); ?></dt><dd><?php echo esc_html( '' !== $pz_p['landmark'] ? $pz_p['landmark'] : '—' ); ?></dd>
			<dt><?php esc_html_e( 'Area', 'pazhamei-core' ); ?></dt><dd><?php echo esc_html( '' !== $pz_p['area'] ? $pz_p['area'] : __( 'Not in a delivery area', 'pazhamei-core' ) ); ?></dd>
		</dl>
	</section>

	<section class="pz-m-card">
		<h2><?php esc_html_e( 'Food and reminders', 'pazhamei-core' ); ?></h2>
		<dl class="pz-m-dl">
			<dt><?php esc_html_e( 'Food preference', 'pazhamei-core' ); ?></dt><dd><?php echo esc_html( '' !== $pz_p['diet'] ? $pz_p['diet'] : '—' ); ?></dd>
			<dt><?php esc_html_e( 'Allergies', 'pazhamei-core' ); ?></dt><dd><?php echo esc_html( $pz_p['allergens'] ? implode( ', ', $pz_p['allergens'] ) : __( 'None listed', 'pazhamei-core' ) ); ?></dd>
			<dt><?php esc_html_e( 'Instructions', 'pazhamei-core' ); ?></dt><dd><?php echo esc_html( '' !== $pz_p['notes'] ? $pz_p['notes'] : '—' ); ?></dd>
			<dt><?php esc_html_e( 'Evening reminder', 'pazhamei-core' ); ?></dt><dd><?php echo esc_html( $pz_yes( $pz_p['remindEve'] ) ); ?></dd>
			<dt><?php esc_html_e( 'Renewal reminder', 'pazhamei-core' ); ?></dt><dd><?php echo esc_html( $pz_yes( $pz_p['remindRen'] ) ); ?></dd>
		</dl>
	</section>

	<section class="pz-m-card">
		<h2><?php esc_html_e( 'Trial', 'pazhamei-core' ); ?></h2>
		<?php if ( $pz_p['trial'] ) : ?>
			<p><?php esc_html_e( 'This customer has had a trial. Allowing another one keeps the earlier claim on record and lets them buy a trial again.', 'pazhamei-core' ); ?></p>
			<div class="pz-m-acts">
				<?php echo ManageUi::action( 'allow_trial', $pz_c, __( 'Allow another trial', 'pazhamei-core' ), '', array( 'confirm' => __( 'Let this customer buy another trial?', 'pazhamei-core' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built and escaped in ManageUi. ?>
			</div>
		<?php else : ?>
			<p class="pz-m-empty"><?php esc_html_e( 'No trial used yet.', 'pazhamei-core' ); ?></p>
		<?php endif; ?>
	</section>
</div>
