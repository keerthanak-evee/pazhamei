<?php
/**
 * EnquiryPopup: the enquiry form in a popup on storefront pages.
 *
 * Owner decision (10 Dec 2026): every "Enquire" button opens a popup on the
 * same page with the plan pre-selected, instead of sending people to About Us.
 *
 * - The popup is a native <dialog> printed once after the footer, holding the
 *   short form (pz/enquiry-form, variant "popup"): same REST handler,
 *   honeypot, rate limit and enquiries table as the About Us form.
 * - assets/js/enquiry-popup.js opens it for links to /contact/…#contact
 *   (Domain\EnquiryLink), for ?enquire=<plan> on any page, and for the
 *   pincode checker ("leave your details"). Without JavaScript those links
 *   simply go to the About Us form, as before.
 * - Not printed on Contact itself (its own form is on the page), on the
 *   cart and checkout, or on portal pages, except the signed-in Meals page
 *   (/account/meals: "Ask about trial" and the delivery-area check).
 *
 * @package Pazhamei
 */

namespace Pazhamei\Storefront;

use Pazhamei\Access\PagePortal;
use Pazhamei\Access\Portals;
use Pazhamei\Domain\EnquiryLink;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The enquiry popup.
 */
final class EnquiryPopup {

	/** The dialog's id. */
	public const ID = 'pz-enquiry-popup';

	/**
	 * Add the hooks.
	 */
	public static function register(): void {
		add_filter( 'render_block_core/template-part', array( self::class, 'after_footer' ), 10, 2 );
	}

	/**
	 * Is this a page that gets the popup?
	 */
	public static function wanted(): bool {
		if ( is_admin() || wp_is_serving_rest_request() ) {
			return false;
		}
		$portal = PagePortal::current();
		if ( Portals::CUSTOMER === $portal ) {
			return is_page( 'account/meals' ); // Customers: only the Meals page ("Ask about trial", the delivery-area check), 21 Dec 2026.
		}
		if ( Portals::STOREFRONT !== $portal ) {
			return false;
		}
		if ( is_page( 'contact' ) || is_page( 'sign-in' ) || is_page( 'register' ) ) {
			return false;
		}
		if ( function_exists( 'is_checkout' ) && ( is_checkout() || is_cart() ) ) {
			return false;
		}
		return true;
	}

	/**
	 * Print the popup right after the footer template part.
	 *
	 * @param string               $html  Template part HTML.
	 * @param array<string, mixed> $block Parsed block.
	 */
	public static function after_footer( $html, $block ) {
		if ( 'footer' !== ( $block['attrs']['slug'] ?? '' ) || ! self::wanted() ) {
			return $html;
		}
		return $html . self::markup();
	}

	/**
	 * The dialog with the short form inside.
	 */
	public static function markup(): string {
		wp_enqueue_script_module( 'pz-enquiry-popup', PZ_CORE_URL . 'assets/js/enquiry-popup.js', array(), PZ_VERSION );
		wp_enqueue_style( 'pz-storefront' );

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only pre-selects a plan.
		$open = isset( $_GET[ EnquiryLink::ARG ] ) ? EnquiryLink::plan( sanitize_key( wp_unslash( $_GET[ EnquiryLink::ARG ] ) ) ) : '';
		$form = render_block(
			array(
				'blockName'    => 'pz/enquiry-form',
				'attrs'        => array( 'variant' => 'popup' ),
				'innerBlocks'  => array(),
				'innerHTML'    => '',
				'innerContent' => array(),
			)
		);

		ob_start();
		?>
		<dialog class="pz-enquiry-popup" id="<?php echo esc_attr( self::ID ); ?>" aria-labelledby="pz-enquiry-popup-title" aria-describedby="pz-enquiry-popup-intro"<?php echo isset( $_GET[ EnquiryLink::ARG ] ) ? ' data-open-on-load="' . esc_attr( '' !== $open ? $open : '1' ) . '"' : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>>
			<div class="pz-enquiry-popup__inner">
				<button type="button" class="pz-enquiry-popup__close" data-pz-close aria-label="<?php esc_attr_e( 'Close the enquiry form', 'pazhamei-core' ); ?>"><?php echo Icons::svg( 'close', 22 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?></button>
				<h2 class="pz-enquiry-popup__title" id="pz-enquiry-popup-title"><?php esc_html_e( 'Enquire about a plan', 'pazhamei-core' ); ?></h2>
				<p class="pz-enquiry-popup__intro" id="pz-enquiry-popup-intro"><?php esc_html_e( 'Leave your details and the kitchen will call you back to help you choose.', 'pazhamei-core' ); ?></p>
				<?php echo $form; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Block output, escaped in render.php. ?>
			</div>
		</dialog>
		<?php
		return (string) ob_get_clean();
	}
}
