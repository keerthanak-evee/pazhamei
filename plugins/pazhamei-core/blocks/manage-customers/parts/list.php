<?php
/**
 * The customer list (part of pz/manage-customers).
 *
 * Variables from render.php: $pz_engine, $pz_q, $pz_pg, $pz_base.
 *
 * @package Pazhamei
 */

use Pazhamei\Manage\ManageUi;
use Pazhamei\Services\ManageCustomers;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pz_list = ManageCustomers::list( $pz_engine, $pz_q, $pz_pg );
$pz_page = static function ( int $page ) use ( $pz_base, $pz_q ): string {
	return esc_url( add_query_arg( array_filter( array( 'q' => $pz_q, 'pg' => $page > 1 ? $page : null ) ), $pz_base ) );
};
?>
<p class="pz-m-intro"><?php esc_html_e( 'Find a customer by name, email, mobile, pincode or customer number.', 'pazhamei-core' ); ?></p>
<form class="pz-m-search" method="get" action="<?php echo esc_url( $pz_base ); ?>" role="search">
	<input type="search" name="q" value="<?php echo esc_attr( $pz_q ); ?>" placeholder="<?php esc_attr_e( 'Search customers', 'pazhamei-core' ); ?>" aria-label="<?php esc_attr_e( 'Search customers', 'pazhamei-core' ); ?>">
	<button type="submit" class="pz-m-btn"><?php esc_html_e( 'Search', 'pazhamei-core' ); ?></button>
	<?php if ( '' !== $pz_q ) : ?>
		<a class="pz-m-link-btn" href="<?php echo esc_url( $pz_base ); ?>"><?php esc_html_e( 'Clear', 'pazhamei-core' ); ?></a>
	<?php endif; ?>
</form>

<p class="pz-m-sub"><?php echo esc_html( sprintf( /* translators: %d: number of customers */ _n( '%d customer', '%d customers', $pz_list['total'], 'pazhamei-core' ), $pz_list['total'] ) ); ?></p>

<?php if ( ! $pz_list['rows'] ) : ?>
	<div class="pz-m-card"><p class="pz-m-empty"><?php esc_html_e( 'No customers match.', 'pazhamei-core' ); ?></p></div>
<?php else : ?>
	<ul class="pz-m-people">
		<?php foreach ( $pz_list['rows'] as $pz_row ) : ?>
			<li class="pz-m-person">
				<div>
					<strong><a href="<?php echo esc_url( add_query_arg( 'c', $pz_row['id'], $pz_base ) ); ?>"><?php echo esc_html( $pz_row['name'] ); ?></a></strong>
					<?php echo ManageUi::chip( $pz_row['verified'] ? 'Verified' : 'Not verified', $pz_row['verified'] ? 'ok' : 'warn' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside. ?>
					<small><?php echo esc_html( '#' . $pz_row['id'] . ' · ' . $pz_row['email'] ); ?></small>
				</div>
				<div>
					<?php echo esc_html( '' !== $pz_row['mobile'] ? $pz_row['mobile'] : '—' ); ?>
					<small><?php echo esc_html( trim( $pz_row['pincode'] . ( '' !== $pz_row['area'] ? ' · ' . $pz_row['area'] : '' ) ) ?: '—' ); ?></small>
				</div>
				<div>
					<?php echo esc_html( '' !== $pz_row['plan'] ? $pz_row['plan'] : $pz_row['planNote'] ); ?>
					<small><?php echo esc_html( '' !== $pz_row['plan'] ? $pz_row['planNote'] . ( $pz_row['queued'] ? ' · ' . $pz_row['queued'] . ' queued' : '' ) : '' ); ?></small>
				</div>
			</li>
		<?php endforeach; ?>
	</ul>

	<?php if ( $pz_list['pages'] > 1 ) : ?>
		<nav class="pz-m-pager" aria-label="<?php esc_attr_e( 'Pages', 'pazhamei-core' ); ?>">
			<?php if ( $pz_pg > 1 ) : ?>
				<a class="pz-m-link-btn" href="<?php echo $pz_page( $pz_pg - 1 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the closure. ?>"><?php esc_html_e( 'Newer', 'pazhamei-core' ); ?></a>
			<?php else : ?>
				<span></span>
			<?php endif; ?>
			<span><?php echo esc_html( sprintf( /* translators: 1: page, 2: pages */ __( 'Page %1$d of %2$d', 'pazhamei-core' ), $pz_pg, $pz_list['pages'] ) ); ?></span>
			<?php if ( $pz_pg < $pz_list['pages'] ) : ?>
				<a class="pz-m-link-btn" href="<?php echo $pz_page( $pz_pg + 1 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the closure. ?>"><?php esc_html_e( 'Older', 'pazhamei-core' ); ?></a>
			<?php else : ?>
				<span></span>
			<?php endif; ?>
		</nav>
	<?php endif; ?>
<?php endif; ?>
