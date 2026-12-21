<?php
/**
 * Front-end output of the pz/plan-choices block (/account/meals, section 2: "Choose your plan").
 *
 * Three cards as in the owner's prototype: 1 day (The Tasting Experience),
 * 6 days (The Weekly Table, the dark featured card) and 26 days (The Monthly
 * Tradition). Names and short texts come from Domain\Plans, prices from Plans &
 * Prices (the Veg price, "from", with the price per lunch). When the trial is
 * not available to this customer (switch off, or they already had one) the
 * card says so and offers "Ask about trial" (the enquiry popup). Each Choose
 * button opens the order builder with that plan selected.
 *
 * "Check delivery area" opens the pincode checker in a pop-up; the button is
 * hidden while the delivery areas list is empty.
 *
 * Signed-in customers only. Variables WordPress provides: $attributes, $content, $block.
 *
 * @package Pazhamei
 */

use Pazhamei\Domain\Money;
use Pazhamei\Domain\OrderRules;
use Pazhamei\Domain\Pincodes;
use Pazhamei\Domain\Plans;
use Pazhamei\Domain\SiteInfo;
use Pazhamei\Install\MediaImporter;
use Pazhamei\Rest\PortalState;
use Pazhamei\Services\DeliveryAreaService;
use Pazhamei\Services\LunchMenuView;
use Pazhamei\Services\PriceBook;
use Pazhamei\Settings;
use Pazhamei\Storefront\Icons;
use Pazhamei\Woo\OrderBuilder;
use Pazhamei\Woo\StoreGuard;
use Pazhamei\Woo\WooPriceStore;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( wp_is_serving_rest_request() ) {
	echo '<p>' . esc_html__( 'The plan cards show here.', 'pazhamei-core' ) . '</p>';
	return;
}
if ( ! PortalState::is_customer() ) {
	return;
}

$pz_title    = '' !== trim( (string) ( $attributes['title'] ?? '' ) ) ? (string) $attributes['title'] : __( 'Choose your plan', 'pazhamei-core' );
$pz_book     = new PriceBook( new WooPriceStore() );
$pz_trial_no = OrderBuilder::trial_refusal( get_current_user_id() );
$pz_can_buy  = StoreGuard::allows_current_user();
$pz_checker  = Pincodes::checker_visible( DeliveryAreaService::served_pincodes() );
$pz_cutoff   = SiteInfo::cutoff_label( (string) Settings::get( 'cutoff_time' ) );
$pz_icons    = array( 'TRIAL' => 'utensils', 'D6' => 'calendar', 'D26' => 'calendar' );
?>
<section
	<?php echo get_block_wrapper_attributes( array( 'class' => 'pz-plans', 'id' => 'plans' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes this. ?>
	data-wp-interactive="pz/plan-choices"
	aria-labelledby="pz-plans-title"
>
	<div class="pz-plans__intro">
		<div>
			<h2 id="pz-plans-title"><?php echo esc_html( $pz_title ); ?></h2>
			<p>
				<?php
				echo esc_html(
					sprintf(
						/* translators: %s: delivery window, e.g. "by 11:30 AM". */
						__( 'Lunch from Porur, delivered Monday to Saturday %s.', 'pazhamei-core' ),
						Settings::site( 'delivery_window' )
					)
				);
				?>
			</p>
		</div>
		<?php if ( $pz_checker ) : ?>
			<button type="button" class="pz-plans__pin" data-wp-on--click="actions.open">
				<?php echo Icons::svg( 'location', 14 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?>
				<?php esc_html_e( 'Check delivery area', 'pazhamei-core' ); ?>
			</button>
		<?php endif; ?>
	</div>

	<div class="pz-plans__cards">
		<?php foreach ( Plans::all() as $pz_slug => $pz_plan ) : ?>
			<?php
			$pz_is_trial = 'TRIAL' === $pz_plan['code'];
			$pz_amount   = null;
			$pz_type     = 'VEG';
			if ( ! $pz_is_trial || null === $pz_trial_no ) {
				$pz_prices = $pz_book->card_prices( $pz_plan['code'] );
				if ( isset( $pz_prices['VEG'] ) ) {
					$pz_amount = (float) $pz_prices['VEG']['amount'];
				} elseif ( $pz_prices ) { // No Veg price: show the lowest one, named.
					$pz_type   = (string) array_key_first( $pz_prices );
					$pz_amount = (float) $pz_prices[ $pz_type ]['amount'];
					foreach ( $pz_prices as $pz_code => $pz_price ) {
						if ( (float) $pz_price['amount'] < $pz_amount ) {
							$pz_type   = $pz_code;
							$pz_amount = (float) $pz_price['amount'];
						}
					}
				}
			}
			$pz_days  = 1 === $pz_plan['meals'] ? __( '1 day', 'pazhamei-core' ) : sprintf( /* translators: %d: number of days. */ __( '%d days', 'pazhamei-core' ), $pz_plan['meals'] );
			$pz_class = 'TRIAL' === $pz_plan['code'] ? 'pz-plans__card--trial' : ( 'D6' === $pz_plan['code'] ? 'pz-plans__card--featured' : 'pz-plans__card--monthly' );
			$pz_badge = 'D26' === $pz_plan['code'] ? MediaImporter::find( 'menu-plan-badge' ) : 0;
			?>
			<article class="pz-plans__card <?php echo esc_attr( $pz_class ); ?>" data-plan="<?php echo esc_attr( $pz_slug ); ?>">
				<?php if ( $pz_badge > 0 ) : ?>
					<?php echo wp_get_attachment_image( $pz_badge, 'thumbnail', false, array( 'class' => 'pz-plans__badge', 'alt' => '', 'loading' => 'lazy' ) ); ?>
				<?php endif; ?>
				<p class="pz-plans__duration"><?php echo Icons::svg( $pz_icons[ $pz_plan['code'] ], 15 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?> <?php echo esc_html( $pz_days ); ?></p>
				<h3><?php echo esc_html( $pz_plan['name'] ); ?></h3>
				<p class="pz-plans__text"><?php echo esc_html( $pz_plan['summary'] ); ?></p>

				<div class="pz-plans__price">
					<?php if ( $pz_is_trial && null !== $pz_trial_no ) : ?>
						<span><?php esc_html_e( 'Trial currently unavailable', 'pazhamei-core' ); ?></span>
					<?php elseif ( null !== $pz_amount ) : ?>
						<?php if ( ! $pz_is_trial ) : ?><span class="pz-plans__from"><?php esc_html_e( 'from', 'pazhamei-core' ); ?></span><?php endif; ?>
						<strong><?php echo esc_html( $pz_amount > 0 ? Money::rupees( $pz_amount ) : __( 'Free', 'pazhamei-core' ) ); ?></strong>
						<span>
							<?php
							echo esc_html(
								( LunchMenuView::tabs()[ $pz_type ] ?? $pz_type ) . ' · ' . (
									$pz_is_trial
										? __( '1 lunch', 'pazhamei-core' )
										/* translators: %s: price of one lunch, e.g. ₹150. */
										: sprintf( __( '%s per lunch', 'pazhamei-core' ), Money::rupees( OrderRules::per_lunch( $pz_amount, $pz_plan['meals'] ) ) )
								)
							);
							?>
						</span>
					<?php endif; ?>
				</div>

				<?php if ( $pz_is_trial && null !== $pz_trial_no ) : ?>
					<a class="pz-plans__btn pz-plans__btn--outline" href="<?php echo esc_url( add_query_arg( 'plan', $pz_slug, home_url( '/contact/' ) ) . '#contact' ); ?>">
						<?php esc_html_e( 'Ask about trial', 'pazhamei-core' ); ?>
					</a>
				<?php elseif ( ! $pz_can_buy || null === $pz_amount ) : ?>
					<span class="pz-plans__btn pz-plans__btn--off" aria-disabled="true"><?php echo esc_html( $pz_can_buy ? __( 'Not available', 'pazhamei-core' ) : __( 'Opening soon', 'pazhamei-core' ) ); ?></span>
				<?php else : ?>
					<a class="pz-plans__btn<?php echo 'D6' === $pz_plan['code'] ? ' pz-plans__btn--honey' : ''; ?>" href="<?php echo esc_url( OrderBuilder::url( $pz_slug ) ); ?>">
						<?php
						/* translators: %s: plan length, e.g. "6 days". */
						echo esc_html( sprintf( __( 'Choose %s', 'pazhamei-core' ), $pz_days ) );
						?>
						<?php echo Icons::svg( 'arrow-right', 14 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?>
					</a>
				<?php endif; ?>
			</article>
		<?php endforeach; ?>
	</div>

	<p class="pz-plans__fine">
		<?php
		echo esc_html(
			sprintf(
				/* translators: %s: cut-off time, e.g. "8:00 PM". */
				__( 'Prices before delivery charges. Skip or pause by %s the evening before delivery.', 'pazhamei-core' ),
				$pz_cutoff
			)
		);
		?>
	</p>

	<?php if ( $pz_checker ) : ?>
		<dialog class="pz-plans__dialog" data-wp-on--click="actions.backdrop" aria-label="<?php esc_attr_e( 'Check delivery area', 'pazhamei-core' ); ?>">
			<button type="button" class="pz-plans__close" data-wp-on--click="actions.close" aria-label="<?php esc_attr_e( 'Close', 'pazhamei-core' ); ?>"><?php echo Icons::svg( 'close', 14 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?></button>
			<?php echo do_blocks( '<!-- wp:pz/pincode-check /-->' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Block output. ?>
		</dialog>
	<?php endif; ?>
</section>
