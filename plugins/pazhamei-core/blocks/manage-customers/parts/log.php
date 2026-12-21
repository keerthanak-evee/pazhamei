<?php
/**
 * Change log tab: who did what to this customer, their packs and their days, newest first.
 *
 * Variables: $pz_p (profile data).
 *
 * @package Pazhamei
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<section class="pz-m-card">
	<h2><?php esc_html_e( 'Change log', 'pazhamei-core' ); ?></h2>
	<?php if ( ! $pz_p['log'] ) : ?>
		<p class="pz-m-empty"><?php esc_html_e( 'Nothing logged yet.', 'pazhamei-core' ); ?></p>
	<?php else : ?>
		<div class="pz-m-scroll">
			<table class="pz-m-table">
				<thead><tr>
					<th><?php esc_html_e( 'When', 'pazhamei-core' ); ?></th>
					<th><?php esc_html_e( 'Who', 'pazhamei-core' ); ?></th>
					<th><?php esc_html_e( 'What', 'pazhamei-core' ); ?></th>
					<th><?php esc_html_e( 'Reason', 'pazhamei-core' ); ?></th>
				</tr></thead>
				<tbody>
				<?php foreach ( $pz_p['log'] as $pz_row ) : ?>
					<tr>
						<td><?php echo esc_html( $pz_row['when'] ); ?></td>
						<td><?php echo esc_html( $pz_row['who'] ); ?></td>
						<td><?php echo esc_html( $pz_row['action'] ); ?></td>
						<td><?php echo esc_html( '' !== $pz_row['reason'] ? $pz_row['reason'] : '—' ); ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	<?php endif; ?>
</section>
