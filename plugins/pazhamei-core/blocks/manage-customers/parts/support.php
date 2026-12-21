<?php
/**
 * Support tab: the customer's support tickets (read only for now; replying moves to /manage in a later step).
 *
 * Variables: $pz_p (profile data).
 *
 * @package Pazhamei
 */

use Pazhamei\Manage\ManageUi;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<section class="pz-m-card">
	<h2><?php esc_html_e( 'Support messages', 'pazhamei-core' ); ?></h2>
	<?php if ( ! $pz_p['tickets'] ) : ?>
		<p class="pz-m-empty"><?php esc_html_e( 'This customer has not written to support.', 'pazhamei-core' ); ?></p>
	<?php endif; ?>
	<?php foreach ( $pz_p['tickets'] as $pz_ticket ) : ?>
		<article class="pz-m-card" style="margin-bottom:12px">
			<div class="pz-m-head" style="margin-bottom:8px">
				<h3 style="margin:0"><?php echo esc_html( '#' . $pz_ticket['id'] . ' · ' . $pz_ticket['topic'] ); ?></h3>
				<?php echo ManageUi::chip( $pz_ticket['statusLabel'], 'closed' === $pz_ticket['status'] ? 'mute' : ( 'answered' === $pz_ticket['status'] ? 'ok' : 'warn' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside. ?>
				<span class="pz-m-sub" style="margin:0"><?php echo esc_html( $pz_ticket['created'] . ( '' !== $pz_ticket['about'] ? ' · about ' . $pz_ticket['about'] : '' ) ); ?></span>
			</div>
			<?php foreach ( $pz_ticket['messages'] as $pz_msg ) : ?>
				<p style="margin:0 0 8px"><strong><?php echo esc_html( $pz_msg['mine'] ? __( 'Customer', 'pazhamei-core' ) : __( 'Pazhamei', 'pazhamei-core' ) ); ?></strong> <small><?php echo esc_html( $pz_msg['when'] ); ?></small><br><?php echo nl2br( esc_html( $pz_msg['body'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped, then line breaks added. ?></p>
			<?php endforeach; ?>
		</article>
	<?php endforeach; ?>
</section>
