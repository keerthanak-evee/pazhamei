<?php
/**
 * ManualPackPage: "Pazhamei → Create a pack" in wp-admin (the owner only).
 *
 * For offline payments (UPI to the owner's number, cash) and for trials the
 * owner grants. Pick a customer, plan, meal type and start date, and write a
 * payment note. Saving builds a WooCommerce order with the "Offline payment"
 * method and marks it paid (Woo\ManualOrder), so the normal activation runs
 * and creates the pack. A trial left at ₹0 is a granted trial.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Admin;

use Pazhamei\Domain\Plans;
use Pazhamei\Domain\RuleViolation;
use Pazhamei\Services\Engine;
use Pazhamei\Woo\ManualOrder;
use Throwable;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Manual pack screen.
 */
final class ManualPackPage {

	/** Page slug. */
	public const SLUG = 'pazhamei-manual-pack';

	/** admin-post.php action. */
	private const ACTION = 'pz_manual_pack';

	/**
	 * Add the hooks.
	 */
	public static function register(): void {
		add_action( 'admin_menu', array( self::class, 'menu' ), 22 );
		add_action( 'admin_post_' . self::ACTION, array( self::class, 'save' ) );
	}

	/**
	 * Submenu item.
	 */
	public static function menu(): void {
		if ( AdminUi::allowed() ) {
			add_submenu_page( EnquiriesPage::SLUG, 'Create a pack', 'Create a pack', AdminUi::CAP, self::SLUG, array( self::class, 'render' ) );
		}
	}

	/**
	 * Create the order and the pack, then go to the customer.
	 */
	public static function save(): void {
		AdminUi::require_access();
		check_admin_referer( self::ACTION );

		$customer = (int) AdminUi::post( 'customer_id' );
		$plan     = AdminUi::post( 'plan_code' );
		$amount   = AdminUi::post( 'amount' );
		$note     = AdminUi::post( 'note' );
		$back     = array( 'customer' => $customer );

		try {
			if ( '' === $note ) {
				throw new RuleViolation( 'note_required', 'Please write a payment note, for example the UPI reference or "cash, 29 Nov".' );
			}
			if ( '' !== $amount && ( ! is_numeric( $amount ) || (float) $amount < 0 ) ) {
				throw new RuleViolation( 'bad_amount', 'The amount must be a number, 0 or more.' );
			}
			$price = '' !== $amount ? (float) $amount : ( 'TRIAL' === $plan ? 0.0 : null ); // A trial left blank is a granted trial.

			$order = ManualOrder::create( get_current_user_id(), $customer, $plan, AdminUi::post( 'meal_type' ), AdminUi::post( 'start_date' ), $note, $price );
			$packs = Engine::live()->stores->subscriptions->for_order( $order->get_id() );
			if ( ! $packs ) {
				AdminUi::back( self::SLUG, array(), '', 'The order was recorded (#' . $order->get_id() . ') but no pack was created. See the order notes.' );
			}
			AdminUi::back( SubscriptionsPage::SLUG, $back, sprintf( 'Pack #%d created from order #%d.', $packs[0]->id, $order->get_id() ) );
		} catch ( RuleViolation $violation ) {
			AdminUi::back( self::SLUG, array(), '', $violation->getMessage() );
		} catch ( Throwable $error ) {
			AdminUi::back( self::SLUG, array(), '', 'That did not work: ' . $error->getMessage() );
		}
	}

	/**
	 * Draw the form.
	 */
	public static function render(): void {
		AdminUi::require_access();
		?>
		<div class="wrap">
			<h1>Create a pack</h1>
			<?php AdminUi::notices(); ?>
			<p>Use this when a customer paid you directly (UPI to your number, cash), or when you grant a trial. It records a paid order with the "Offline payment" method and creates the pack the normal way.</p>
			<?php AdminUi::form_open( self::ACTION ); ?>
				<table class="form-table"><tbody>
					<tr><th><label for="pz-customer">Customer</label></th><td>
						<?php
						wp_dropdown_users(
							array(
								'role'             => 'customer',
								'name'             => 'customer_id',
								'id'               => 'pz-customer',
								'show_option_none' => 'Choose a customer',
								'orderby'          => 'display_name',
							)
						);
						?>
					</td></tr>
					<tr><th><label for="pz-plan">Plan</label></th><td>
						<select name="plan_code" id="pz-plan">
							<option value="D6">6-day</option>
							<option value="D26">26-day</option>
							<option value="TRIAL">Trial (granted)</option>
						</select>
					</td></tr>
					<tr><th><label for="pz-meal">Meal type</label></th><td>
						<select name="meal_type" id="pz-meal">
							<?php foreach ( Plans::MEAL_TYPES as $code => $label ) : ?>
								<option value="<?php echo esc_attr( $code ); ?>"><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</td></tr>
					<tr><th><label for="pz-start">Start date</label></th><td><input type="date" name="start_date" id="pz-start"> <span class="description">Monday to Saturday. Leave empty for the first available day.</span></td></tr>
					<tr><th><label for="pz-amount">Amount received (₹)</label></th><td><input type="text" name="amount" id="pz-amount" size="10"> <span class="description">Empty = the plan's price. A trial left empty is ₹0.</span></td></tr>
					<tr><th><label for="pz-note">Payment note</label></th><td><input type="text" name="note" id="pz-note" size="50" required> <span class="description">For example "UPI ref 4829, 29 Nov" or "Cash".</span></td></tr>
				</tbody></table>
				<?php submit_button( 'Create the pack' ); ?>
			</form>
		</div>
		<?php
	}
}
