<?php
/**
 * Front-end output of the pz/plan-cards block.
 *
 * One cream card per plan (Trial, 6-day, 26-day) from Domain\Plans: name, chip,
 * summary, the "what's included" list (edited in Plans & Prices) and the actions.
 *
 * Two modes (the wrapper's data-mode):
 * - "enquire" (visitors): no prices. Enquire (to /contact/?plan=<plan>#contact)
 *   and "Choose this plan", which signs them in and brings them back to the
 *   order builder with the plan chosen.
 * - "buy" (signed-in customers): "from ₹<lowest>" (the cheapest meal type, from
 *   Plans & Prices) and "Choose this plan" to the order builder
 *   (/account/order/?plan=<plan>), where meal types and lunches a day are
 *   chosen. The Trial card says why it can't be bought when the switch is
 *   off or the customer has had one. With "Store open" off the button reads
 *   "Opening soon".
 *
 * Variables WordPress provides: $attributes, $content, $block.
 *
 * @package Pazhamei
 */

use Pazhamei\Domain\Money;
use Pazhamei\Domain\PlanCardMode;
use Pazhamei\Domain\Plans;
use Pazhamei\Domain\SiteInfo;
use Pazhamei\Domain\StoreGate;
use Pazhamei\Install\MediaImporter;
use Pazhamei\Services\PriceBook;
use Pazhamei\Settings;
use Pazhamei\Woo\OrderBuilder;
use Pazhamei\Woo\StoreGuard;
use Pazhamei\Woo\WooPriceStore;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pz_mode        = PlanCardMode::for_viewer( is_user_logged_in(), current_user_can( 'pz_customer' ), wp_is_serving_rest_request() );
$pz_customer    = PlanCardMode::shows_prices( $pz_mode ); // Prices only for signed-in customers (Domain\PlanCardMode, tested).
$pz_show_images = ! empty( $attributes['showImages'] );
$pz_can_buy     = StoreGuard::allows_current_user(); // "Store open" off: the button shows "Opening soon" (the server blocks checkout too).
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only decides whether to show a notice.
$pz_sent_away   = isset( $_GET[ StoreGuard::ARG ] ) && ! $pz_can_buy;
$pz_book        = $pz_customer ? new PriceBook( new WooPriceStore() ) : null;
$pz_trial_no    = $pz_customer ? OrderBuilder::trial_refusal( get_current_user_id() ) : null;
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'pz-plan-cards' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes this. ?> data-mode="<?php echo esc_attr( $pz_mode ); ?>">
	<?php if ( $pz_sent_away ) : ?>
		<p class="pz-plan-cards__soon" role="status"><?php echo esc_html( StoreGate::NOTICE ); ?></p>
	<?php endif; ?>
	<?php
	if ( $pz_customer && function_exists( 'woocommerce_output_all_notices' ) ) {
		woocommerce_output_all_notices();
	}
	?>
	<?php foreach ( Plans::all() as $pz_slug => $pz_plan ) : ?>
		<?php
		$pz_lowest  = null;
		$pz_refusal = '';
		if ( $pz_customer ) {
			foreach ( $pz_book->card_prices( $pz_plan['code'] ) as $pz_price ) {
				$pz_lowest = null === $pz_lowest ? (float) $pz_price['amount'] : min( $pz_lowest, (float) $pz_price['amount'] );
			}
			$pz_refusal = 'TRIAL' === $pz_plan['code'] ? (string) $pz_trial_no : '';
		}
		$pz_choose = $pz_customer
			? OrderBuilder::url( $pz_slug )
			: add_query_arg( 'redirect_to', rawurlencode( OrderBuilder::url( $pz_slug ) ), home_url( '/sign-in/' ) );
		$pz_lunches = 1 === $pz_plan['meals'] ? __( 'for 1 lunch', 'pazhamei-core' ) : sprintf( /* translators: %d: number of lunches. */ __( 'for %d lunches', 'pazhamei-core' ), $pz_plan['meals'] );
		?>
		<article class="pz-plan-card pz-hover-lift<?php echo '' !== $pz_refusal ? ' is-unavailable' : ''; ?>" data-plan="<?php echo esc_attr( $pz_slug ); ?>">
			<?php if ( $pz_show_images ) : ?>
				<?php $pz_image = MediaImporter::find( $pz_plan['image'] ); ?>
				<?php if ( $pz_image > 0 ) : ?>
					<?php echo wp_get_attachment_image( $pz_image, 'large', false, array( 'class' => 'pz-plan-card__image' ) ); ?>
				<?php endif; ?>
			<?php endif; ?>

			<div class="pz-plan-card__head">
				<h3 class="pz-plan-card__name"><?php echo esc_html( $pz_plan['name'] ); ?></h3>
				<p class="pz-plan-card__chip"><?php echo esc_html( $pz_plan['label'] ); ?></p>
			</div>

			<p class="pz-plan-card__summary"><?php echo esc_html( $pz_plan['summary'] ); ?></p>

			<ul class="pz-plan-card__includes">
				<?php foreach ( Settings::plan_includes( $pz_slug ) as $pz_item ) : ?>
					<li><?php echo esc_html( Plans::with_cutoff( $pz_item, SiteInfo::cutoff_label( (string) Settings::get( 'cutoff_time' ) ) ) ); ?></li>
				<?php endforeach; ?>
			</ul>

			<?php if ( $pz_customer && null !== $pz_lowest && '' === $pz_refusal ) : ?>
				<p class="pz-plan-card__price">
					<span class="pz-plan-card__from"><?php esc_html_e( 'from', 'pazhamei-core' ); ?></span>
					<span class="pz-plan-card__amount"><?php echo esc_html( Money::rupees( $pz_lowest ) ); ?></span>
					<span class="pz-plan-card__per"><?php echo esc_html( $pz_lunches ); ?></span>
				</p>
			<?php else : ?>
				<div class="pz-plan-card__price"></div>
			<?php endif; ?>

			<?php if ( '' !== $pz_refusal ) : ?>
				<p class="pz-plan-card__refusal"><?php echo esc_html( $pz_refusal ); ?></p>
			<?php endif; ?>

			<div class="pz-plan-card__actions wp-block-buttons">
				<?php if ( $pz_customer && ( ! $pz_can_buy || '' !== $pz_refusal || null === $pz_lowest ) ) : ?>
					<div class="wp-block-button">
						<span class="wp-block-button__link wp-element-button pz-plan-card__buy is-soon" aria-disabled="true">
							<?php echo esc_html( $pz_can_buy ? __( 'Not available', 'pazhamei-core' ) : __( 'Opening soon', 'pazhamei-core' ) ); ?>
						</span>
					</div>
				<?php elseif ( $pz_customer ) : ?>
					<div class="wp-block-button">
						<a class="wp-block-button__link wp-element-button pz-plan-card__buy" href="<?php echo esc_url( $pz_choose ); ?>">
							<?php esc_html_e( 'Choose this plan', 'pazhamei-core' ); ?>
							<span class="screen-reader-text"><?php echo esc_html( $pz_plan['name'] ); ?></span>
						</a>
					</div>
				<?php endif; ?>
				<div class="wp-block-button<?php echo $pz_customer ? ' is-style-outline' : ''; ?>">
					<a class="wp-block-button__link wp-element-button pz-plan-card__enquire" href="<?php echo esc_url( add_query_arg( 'plan', $pz_slug, home_url( '/contact/' ) ) . '#contact' ); ?>">
						<?php esc_html_e( 'Enquire', 'pazhamei-core' ); ?>
						<span class="screen-reader-text"><?php echo esc_html( sprintf( /* translators: %s: plan name. */ __( 'about %s', 'pazhamei-core' ), $pz_plan['name'] ) ); ?></span>
					</a>
				</div>
				<?php if ( ! $pz_customer ) : ?>
					<div class="wp-block-button is-style-outline">
						<a class="wp-block-button__link wp-element-button pz-plan-card__choose" href="<?php echo esc_url( $pz_choose ); ?>">
							<?php esc_html_e( 'Choose this plan', 'pazhamei-core' ); ?>
							<span class="screen-reader-text"><?php echo esc_html( $pz_plan['name'] ); ?></span>
						</a>
					</div>
				<?php endif; ?>
			</div>
		</article>
	<?php endforeach; ?>
</div>
