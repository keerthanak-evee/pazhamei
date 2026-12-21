<?php
/**
 * Front end of the pz/manage-enquiries block: /manage/enquiries.
 *
 * The enquiries from the storefront form, newest first: a status filter with
 * counts, a search (name, mobile, email, pincode, area, message), paging, a
 * status and notes for each, tap-to-call, and a CSV export (rate-limited).
 * Built for a phone first: one card per enquiry.
 *
 * Variables WordPress provides: $attributes, $content, $block.
 *
 * @package Pazhamei
 */

use Pazhamei\Domain\Dates;
use Pazhamei\Domain\EnquiryStatus;
use Pazhamei\Domain\Plans;
use Pazhamei\Manage\ManageUi;
use Pazhamei\Repositories\EnquiryRepository;
use Pazhamei\Services\ManageEnquiries;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( wp_is_serving_rest_request() ) {
	echo '<p>' . esc_html__( 'The admin Enquiries screen shows here.', 'pazhamei-core' ) . '</p>';
	return;
}
if ( ! ManageUi::allowed() ) {
	return;
}

ManageUi::boot();
$pz_base = home_url( '/manage/enquiries/' );
// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only filters; saving goes through the REST route with a nonce.
$pz_status = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '';
$pz_status = EnquiryStatus::is_valid( $pz_status ) ? $pz_status : '';
$pz_q      = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';
$pz_pg     = isset( $_GET['pg'] ) ? max( 1, absint( wp_unslash( $_GET['pg'] ) ) ) : 1;
// phpcs:enable
$pz_list   = ManageEnquiries::page( $pz_status, $pz_q, $pz_pg );
$pz_counts = EnquiryRepository::count_by_status();
$pz_chip   = array( 'new' => 'warn', 'contacted' => 'mute', 'converted' => 'ok', 'closed' => 'mute' );
$pz_link   = static function ( array $args ) use ( $pz_base, $pz_status, $pz_q ): string {
	return esc_url( add_query_arg( array_filter( array_merge( array( 'status' => $pz_status, 'q' => $pz_q ), $args ) ), $pz_base ) );
};
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'pz-m pz-m-enquiries pz-portal-block' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes this. ?>
	data-wp-interactive="pz/manage" data-wp-init="callbacks.start">
	<?php echo ManageUi::messages(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup. ?>

	<ul class="pz-m-tabs" aria-label="<?php esc_attr_e( 'Status', 'pazhamei-core' ); ?>">
		<li><a href="<?php echo $pz_link( array( 'status' => '', 'pg' => '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the closure. ?>"<?php echo '' === $pz_status ? ' aria-current="page"' : ''; ?>><?php echo esc_html( 'All (' . array_sum( $pz_counts ) . ')' ); ?></a></li>
		<?php foreach ( EnquiryStatus::ALL as $pz_key => $pz_label ) : ?>
			<li><a href="<?php echo $pz_link( array( 'status' => $pz_key, 'pg' => '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the closure. ?>"<?php echo $pz_key === $pz_status ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $pz_label . ' (' . ( $pz_counts[ $pz_key ] ?? 0 ) . ')' ); ?></a></li>
		<?php endforeach; ?>
	</ul>

	<form class="pz-m-search" method="get" action="<?php echo esc_url( $pz_base ); ?>" role="search">
		<input type="hidden" name="status" value="<?php echo esc_attr( $pz_status ); ?>">
		<input type="search" name="q" value="<?php echo esc_attr( $pz_q ); ?>" placeholder="<?php esc_attr_e( 'Search name, mobile, email, pincode or message', 'pazhamei-core' ); ?>" aria-label="<?php esc_attr_e( 'Search enquiries', 'pazhamei-core' ); ?>">
		<button type="submit" class="pz-m-btn"><?php esc_html_e( 'Search', 'pazhamei-core' ); ?></button>
		<?php echo ManageUi::download( 'manage/enquiries/export', 'pazhamei-enquiries.csv', __( 'Export CSV', 'pazhamei-core' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built and escaped in ManageUi. ?>
	</form>
	<p class="pz-m-sub"><?php echo esc_html( sprintf( /* translators: %d: number of enquiries */ _n( '%d enquiry', '%d enquiries', $pz_list['total'], 'pazhamei-core' ), $pz_list['total'] ) ); ?></p>

	<?php if ( ! $pz_list['rows'] ) : ?>
		<div class="pz-m-card"><p class="pz-m-empty"><?php esc_html_e( 'No enquiries match.', 'pazhamei-core' ); ?></p></div>
	<?php endif; ?>

	<ul class="pz-m-people">
		<?php foreach ( $pz_list['rows'] as $pz_row ) : ?>
			<?php
			$pz_id    = (int) $pz_row['id'];
			$pz_plan  = Plans::short_label( (string) $pz_row['plan_interest'] );
			$pz_meal  = Plans::MEAL_TYPES[ (string) $pz_row['meal_type'] ] ?? '';
			$pz_when  = substr( (string) $pz_row['created_at'], 0, 10 );
			$pz_start = (string) $pz_row['preferred_start'];
			$pz_form  = '<input type="hidden" name="id" value="' . esc_attr( (string) $pz_id ) . '">';
			$pz_opts  = '';
			foreach ( EnquiryStatus::ALL as $pz_key => $pz_label ) {
				$pz_opts .= '<option value="' . esc_attr( $pz_key ) . '"' . selected( $pz_row['status'], $pz_key, false ) . '>' . esc_html( $pz_label ) . '</option>';
			}
			$pz_form .= ManageUi::field( 'status', __( 'Status', 'pazhamei-core' ), '<select name="status">' . $pz_opts . '</select>' ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped here.
				. ManageUi::field( 'notes', __( 'Notes', 'pazhamei-core' ), '<textarea name="notes" rows="3" maxlength="' . (int) ManageEnquiries::NOTES_MAX . '">' . esc_textarea( (string) $pz_row['notes'] ) . '</textarea>' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped here.
			?>
			<li class="pz-m-person">
				<div>
					<strong><?php echo esc_html( (string) $pz_row['name'] ); ?></strong>
					<?php echo ManageUi::chip( EnquiryStatus::ALL[ $pz_row['status'] ] ?? (string) $pz_row['status'], $pz_chip[ $pz_row['status'] ] ?? 'mute' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside. ?>
					<small><?php echo esc_html( Dates::display( $pz_when ) . ' · #' . $pz_id ); ?></small>
					<small><a href="<?php echo esc_url( 'tel:+91' . $pz_row['mobile'] ); ?>"><?php echo esc_html( (string) $pz_row['mobile'] ); ?></a><?php echo '' !== $pz_row['email'] ? ' · <a href="' . esc_url( 'mailto:' . $pz_row['email'] ) . '">' . esc_html( (string) $pz_row['email'] ) . '</a>' : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped here. ?></small>
				</div>
				<div>
					<?php echo esc_html( '' !== $pz_plan ? $pz_plan : 'Plan not sure yet' ); ?>
					<small><?php echo esc_html( ( '' !== $pz_meal ? $pz_meal : 'Meal type not sure' ) . ( Dates::is_valid( $pz_start ) ? ' · start ' . Dates::display( $pz_start ) : '' ) ); ?></small>
					<small><?php echo esc_html( (string) $pz_row['pincode'] . ( '' !== $pz_row['area'] ? ' · ' . $pz_row['area'] : '' ) ); ?></small>
				</div>
				<div>
					<?php if ( '' !== $pz_row['message'] ) : ?><p style="margin:0 0 6px"><?php echo nl2br( esc_html( (string) $pz_row['message'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped, then line breaks added. ?></p><?php endif; ?>
					<?php if ( '' !== (string) $pz_row['notes'] ) : ?><p class="pz-m-note"><strong><?php esc_html_e( 'Notes:', 'pazhamei-core' ); ?></strong> <?php echo esc_html( (string) $pz_row['notes'] ); ?></p><?php endif; ?>
					<details class="pz-m-act"><summary><?php esc_html_e( 'Status and notes', 'pazhamei-core' ); ?></summary>
						<?php echo ManageUi::form( 'manage/enquiries', 'save', $pz_form, __( 'Save', 'pazhamei-core' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built and escaped above. ?>
					</details>
				</div>
			</li>
		<?php endforeach; ?>
	</ul>

	<?php if ( $pz_list['pages'] > 1 ) : ?>
		<nav class="pz-m-pager" aria-label="<?php esc_attr_e( 'Pages', 'pazhamei-core' ); ?>">
			<?php if ( $pz_pg > 1 ) : ?><a class="pz-m-link-btn" href="<?php echo $pz_link( array( 'pg' => $pz_pg - 1 > 1 ? $pz_pg - 1 : '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the closure. ?>"><?php esc_html_e( 'Newer', 'pazhamei-core' ); ?></a><?php else : ?><span></span><?php endif; ?>
			<span><?php echo esc_html( sprintf( /* translators: 1: page, 2: pages */ __( 'Page %1$d of %2$d', 'pazhamei-core' ), $pz_pg, $pz_list['pages'] ) ); ?></span>
			<?php if ( $pz_pg < $pz_list['pages'] ) : ?><a class="pz-m-link-btn" href="<?php echo $pz_link( array( 'pg' => $pz_pg + 1 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the closure. ?>"><?php esc_html_e( 'Older', 'pazhamei-core' ); ?></a><?php else : ?><span></span><?php endif; ?>
		</nav>
	<?php endif; ?>
</div>
