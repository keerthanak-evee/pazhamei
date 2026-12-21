<?php
/**
 * The checkout as step 2 of 2, "Delivery & payment".
 *
 * @package Pazhamei
 */

namespace Pazhamei\Woo;

use Pazhamei\Domain\PlanHeading;
use Pazhamei\Domain\Money;
use Pazhamei\Domain\LunchMix;
use Pazhamei\Domain\Plans;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Dresses WooCommerce's block checkout as the order builder's second step:
 * - the steps bar (1 Your meals, done, links back; 2 Delivery & payment),
 *   a "Delivery & payment" heading and an "Edit order" link above the form;
 * - "Billing address" reads "Delivery address", and "Additional order
 *   information" reads "Start date" (WooCommerce's own words, swapped in the
 *   browser through the i18n filters, so nothing of WooCommerce is edited);
 * - each plan line in the summary says how many lunches it is.
 * The delivery charge is the fee line Woo\PlanCart adds; WooCommerce updates
 * it whenever the address changes. Looks only: the rules run in PlanCart,
 * CheckoutFields and Services\CheckoutCheck.
 */
final class CheckoutPage {

	/** WooCommerce text => our text, on the checkout. */
	private const WORDS = array(
		'Billing address'                                              => 'Delivery address',
		'Enter the billing address that matches your payment method.' => 'Where we deliver your lunches. Delivery is charged by area.',
		'Additional order information'                                 => 'Start date',
		'Place Order'                                                  => 'Pay and place order',
		'Add coupons'                                                  => 'Apply coupon',
		'Add a coupon'                                                 => 'Apply coupon',
	);

	/**
	 * Hooks.
	 */
	public static function register(): void {
		add_filter( 'render_block_woocommerce/checkout', array( self::class, 'steps' ), 20 );
		add_action( 'wp_enqueue_scripts', array( self::class, 'words' ), 20 );
		add_filter( 'woocommerce_get_item_data', array( self::class, 'item_data' ), 10, 2 );
		add_action( 'woocommerce_checkout_create_order_line_item', array( self::class, 'line_meta' ), 10, 3 );
	}

	/**
	 * Is this the checkout form (not the order-received page)?
	 */
	private static function on_checkout(): bool {
		return function_exists( 'is_checkout' ) && is_checkout() && ! is_wc_endpoint_url() && is_user_logged_in();
	}

	/**
	 * The steps bar, heading and Edit order link above the checkout block.
	 *
	 * @param string $html Checkout block HTML.
	 */
	public static function steps( $html ): string {
		if ( ! self::on_checkout() ) {
			return (string) $html;
		}
		$edit = OrderBuilder::url( Plans::slug_for_code( (string) ( PlanCart::cart_lines()[0]['plan_code'] ?? '' ) ) );
		ob_start();
		?>
		<div class="pz-checkout-head">
			<ol class="pz-steps" aria-label="<?php esc_attr_e( 'Order steps', 'pazhamei-core' ); ?>">
				<li class="pz-steps__step is-done"><a href="<?php echo esc_url( $edit ); ?>"><span class="pz-steps__num" aria-hidden="true">&#10003;</span><?php esc_html_e( 'Your meals', 'pazhamei-core' ); ?></a></li>
				<li class="pz-steps__step is-current" aria-current="step"><span class="pz-steps__num">2</span><?php esc_html_e( 'Delivery & payment', 'pazhamei-core' ); ?></li>
			</ol>
			<div class="pz-checkout-head__title">
				<h1><?php esc_html_e( 'Delivery & payment', 'pazhamei-core' ); ?></h1>
				<a class="pz-checkout-head__edit" href="<?php echo esc_url( $edit ); ?>"><?php esc_html_e( 'Edit order', 'pazhamei-core' ); ?></a>
			</div>
		</div>
		<?php
		return (string) ob_get_clean() . $html;
	}

	/**
	 * Swap WooCommerce's checkout words for ours, before the checkout draws itself.
	 */
	public static function words(): void {
		if ( ! self::on_checkout() ) {
			return;
		}
		wp_enqueue_style( 'pz-order-builder-style' ); // The steps bar's styles (block pz/order-builder).
		$script = 'window.wp && wp.hooks && wp.hooks.addFilter("i18n.gettext_woocommerce","pazhamei/checkout-words",function(t,text){var w=' . wp_json_encode( self::WORDS ) . ';return Object.prototype.hasOwnProperty.call(w,text)?w[text]:t;});';
		wp_enqueue_script( 'wp-hooks' );
		wp_add_inline_script( 'wp-hooks', $script );

		$summary = self::summary();
		if ( $summary ) {
			wp_enqueue_style( 'pz-checkout-summary', PZ_CORE_URL . 'assets/css/checkout-summary.css', array(), PZ_VERSION );
			wp_enqueue_script( 'pz-checkout-summary', PZ_CORE_URL . 'assets/js/checkout-summary.js', array(), PZ_VERSION, true );
			wp_add_inline_script( 'pz-checkout-summary', 'window.pzCheckoutSummary=' . wp_json_encode( $summary ) . ';', 'before' );
		}
	}

	/**
	 * The plan and one row per meal type, for the checkout summary (assets/js/checkout-summary.js).
	 *
	 * @return array{plan: string, count: string, lines: array<int, array{name: string, each: string, total: string}>}|null
	 */
	public static function summary(): ?array {
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return null;
		}
		$rows    = array();
		$days    = 0;
		$per_day = 0;
		foreach ( WC()->cart->get_cart() as $item ) {
			$product = $item['data'] ?? null;
			if ( ! $product instanceof \WC_Product || '' === PlanProducts::plan_code( $product ) ) {
				continue;
			}
			$quantity = max( 1, (int) $item['quantity'] );
			$type     = PlanProducts::meal_type( $product );
			$days     = Plans::meals_for_code( PlanProducts::plan_code( $product ) );
			$per_day += $quantity;
			$rows[ $type ] = array(
				'name'  => LunchMix::SHORT[ $type ] ?? $type,
				'each'  => $quantity . ' × ' . Money::rupees( (float) $item['line_subtotal'] / $quantity ),
				'total' => Money::rupees( (float) $item['line_subtotal'] ),
			);
		}
		if ( ! $rows ) {
			return null;
		}
		$lines = array();
		foreach ( array_keys( LunchMix::SHORT ) as $type ) {
			if ( isset( $rows[ $type ] ) ) {
				$lines[] = $rows[ $type ];
			}
		}
		return array(
			'plan'  => PlanHeading::plan( $days ),
			'count' => PlanHeading::count( $per_day, $days ),
			'lines' => $lines,
		);
	}

	/**
	 * Keep "Lunches: 2 a day · 12 in all" on the order line (order view, emails, admin).
	 *
	 * @param \WC_Order_Item_Product $item   Order line.
	 * @param string                 $key    Cart item key.
	 * @param array<string, mixed>   $values Cart item.
	 */
	public static function line_meta( $item, $key, $values ): void {
		foreach ( self::item_data( array(), (array) $values ) as $row ) {
			$item->add_meta_data( $row['key'], $row['value'], true );
		}
	}

	/**
	 * "2 lunches a day · 12 lunches" under each plan line of the cart and checkout.
	 *
	 * @param array<int, array<string, string>> $data Item data.
	 * @param array<string, mixed>              $item Cart item.
	 * @return array<int, array<string, string>>
	 */
	public static function item_data( $data, $item ) {
		$product = $item['data'] ?? null;
		if ( ! $product instanceof \WC_Product ) {
			return $data;
		}
		$days = Plans::meals_for_code( PlanProducts::plan_code( $product ) );
		if ( $days <= 0 ) {
			return $data;
		}
		$quantity = max( 1, (int) ( $item['quantity'] ?? 1 ) );
		$total    = $quantity * $days;
		$data[]   = array(
			'key'   => __( 'Lunches', 'pazhamei-core' ),
			'value' => sprintf(
				/* translators: 1: lunches a day, 2: lunches in all. */
				__( '%1$s a day · %2$s in all', 'pazhamei-core' ),
				number_format_i18n( $quantity ),
				number_format_i18n( $total )
			),
		);
		return $data;
	}
}
