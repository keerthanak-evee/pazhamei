<?php
/**
 * PolicyContent: the owner's text for the four policy pages.
 *
 * Terms & Conditions, Privacy Policy, Refund & Cancellation and Delivery,
 * word for word from docs/content/website-policies.pdf (17 Dec 2026), with
 * the owner's changes from docs/prompts/content-pages.md and
 * content-pages-answers.md:
 * - the skip/pause sentences describe the app (from the account, until the
 *   cut-off, days added to the end of the plan);
 * - the support email, phone, cut-off time and Maps link come from
 *   Pazhamei → Settings (data-pz markers, filled by Storefront\SiteText);
 * - the legal entity line, the allergy, retention and provider wording in the
 *   Privacy Policy, and a Grievance officer section that shows only when the
 *   three grievance settings are filled.
 *
 * The pages are marked as owner text (`wp pz owner-text`), so the installer
 * never overwrites them; this file is the text a new site starts with.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Install;

use Pazhamei\Install\BlockMarkup as B;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Policy page text.
 */
final class PolicyContent {

	/** The date on every policy. */
	private const EFFECTIVE = 'Effective date: 17 December 2026';

	/** Registered office (also the Delivery Policy's address box). */
	public const REGISTERED_OFFICE = 'Flat No. 2, Plot No. 1051, I Block, 35th Street, Anna Nagar, Chennai 600040';

	/**
	 * Content for a policy page path, or null.
	 *
	 * @param string $path Page path.
	 */
	public static function for_path( string $path ): ?string {
		switch ( $path ) {
			case 'terms':
				return self::terms();
			case 'privacy-policy':
				return self::privacy();
			case 'refund-policy':
				return self::refund();
			case 'delivery-policy':
				return self::delivery();
			default:
				return null;
		}
	}

	/**
	 * The support email link.
	 */
	public static function email(): string {
		return '<a data-pz="support_email" href="mailto:support@pazhamei.com">support@pazhamei.com</a>';
	}

	/**
	 * The phone link, shown only while the Phone setting is filled.
	 *
	 * @param string $before Words before the number, e.g. " or ".
	 */
	public static function phone( string $before = ' or ' ): string {
		return '<span data-pz-if="phone">' . $before . '<a data-pz="phone" href="tel:+919884210108">9884210108</a></span>';
	}

	/**
	 * The cut-off time from the cutoff_time setting.
	 */
	public static function cutoff(): string {
		return '<span data-pz="cutoff_time">8:00 PM</span>';
	}

	/**
	 * "pazhamei.com is operated by ..." (owner, 17 Dec 2026).
	 */
	private static function who(): string {
		return 'pazhamei.com is operated by PAZHAMEI PRIVATE LIMITED, a private limited company with its registered office at ' . self::REGISTERED_OFFICE . '.';
	}

	/**
	 * The Grievance officer section: left out of the page until all three settings are filled.
	 */
	private static function grievance(): string {
		return B::group(
			'pz-if-grievance',
			array(
				B::heading( 'Grievance officer' ),
				B::paragraph( 'Name: <span data-pz="grievance_name">(from Settings)</span><br>Designation: <span data-pz="grievance_designation">(from Settings)</span><br>Email: <a data-pz="grievance_email" href="mailto:support@pazhamei.com">(from Settings)</a>' ),
			)
		);
	}

	/**
	 * Terms & Conditions.
	 */
	private static function terms(): string {
		return B::join(
			array(
				B::small( self::EFFECTIVE ),
				B::paragraph( self::who() ),
				B::paragraph( 'Welcome to PAZHAMEI. By visiting our website or placing an order, you agree to the following terms.' ),
				B::heading( 'Orders and payments' ),
				B::paragraph( 'Please check your order, delivery address and contact number before completing payment. Product prices, applicable taxes and delivery charges will be displayed at checkout. Orders are subject to product availability and confirmation.' ),
				B::heading( 'Products and meals' ),
				B::paragraph( 'Product descriptions, ingredients, quantities and prices will be shown on the relevant product page. Food photographs are for illustration; actual appearance may vary slightly. Menus and ingredients may change due to seasonal availability.' ),
				B::heading( 'Meal subscriptions' ),
				B::paragraph( 'PAZHAMEI plans may be offered for 1 day, 6 days or 26 days, as displayed on the website. The selected plan page will show its meal schedule, inclusions and price. Subscription meals are available in Chennai and are scheduled Monday to Saturday.' ),
				B::heading( 'Skipping or pausing a subscription' ),
				B::paragraph( 'You can skip a scheduled meal or pause your subscription from your PAZHAMEI account until ' . self::cutoff() . ' on the previous day. Changes made before the cut-off take effect immediately and are shown in your account. After the cut-off, the next day’s meal is already being prepared and can’t be changed. Skipped and paused days are added to the end of your plan.' ),
				B::heading( 'Food safety' ),
				B::paragraph( 'Please review the ingredient and allergen information shown for a product or meal. Follow the storage and consumption instructions provided with the food. Contact PAZHAMEI promptly if an order arrives damaged or appears unsafe.' ),
				B::heading( 'Website content' ),
				B::paragraph( 'The PAZHAMEI name, logo, photographs, text and other brand content may not be copied, reproduced or used commercially without permission.' ),
				B::heading( 'Contact and applicable law' ),
				B::paragraph( 'For questions or complaints, contact ' . self::email() . self::phone() . '. These terms are subject to the laws of India and applicable consumer-protection rights.' ),
				B::note( 'Nothing in these Terms limits any consumer right or remedy that cannot legally be excluded.' ),
				self::grievance(),
			)
		);
	}

	/**
	 * Privacy Policy.
	 */
	private static function privacy(): string {
		return B::join(
			array(
				B::small( self::EFFECTIVE ),
				B::paragraph( self::who() ),
				B::paragraph( 'PAZHAMEI respects your privacy. This policy explains how we use the information you share with us.' ),
				B::heading( 'Information we collect' ),
				B::paragraph( 'We may collect your name, phone number, email address, delivery address, order details, subscription preferences and messages sent to our team. We may receive payment status and transaction references from our payment provider.' ),
				B::paragraph( 'If you tell us about allergies or dietary needs, we use them only to prepare your meals and share them only with our kitchen team.' ),
				B::heading( 'How we use your information' ),
				B::paragraph( 'We use your information to confirm and deliver orders, manage subscriptions, process payments, respond to questions, send important order updates and improve our website and services.' ),
				B::heading( 'Sharing information' ),
				B::paragraph( 'We may share the information needed with service providers who help us operate the website, process payments, deliver orders or provide customer support. We may also share information where required by law. PAZHAMEI does not sell your personal information.' ),
				B::paragraph( 'Our service providers are:' ),
				B::list(
					array(
						'Payment processing by Razorpay (we don’t store card details).',
						'Website hosting by WordPress.com (Automattic).',
						'Emails sent through our hosting provider’s mail service and our email provider (Titan).',
					)
				),
				B::heading( 'Cookies and security' ),
				B::paragraph( 'Our website may use essential cookies to support features such as login and the shopping cart. We take reasonable steps to protect personal information, but no online service can guarantee complete security.' ),
				B::heading( 'How long we keep information' ),
				B::paragraph( 'We retain personal information only for as long as it is reasonably necessary for the purposes described in this Privacy Policy, including processing orders, managing subscriptions, customer support, accounting, tax and legal compliance, and resolving disputes. When information is no longer required for these purposes, we take reasonable steps to delete it or securely anonymise it, unless retention is required by law.' ),
				B::heading( 'Your choices' ),
				B::paragraph( 'You may contact us at ' . self::email() . ' to request correction of your information or ask about deletion, subject to information we are required to retain by law. You may also ask to stop receiving promotional messages.' ),
				B::heading( 'Contact' ),
				B::paragraph( 'For privacy-related questions, contact ' . self::email() . self::phone() . '.' ),
				self::grievance(),
			)
		);
	}

	/**
	 * Refund & Cancellation Policy.
	 */
	private static function refund(): string {
		return B::join(
			array(
				B::small( self::EFFECTIVE ),
				B::paragraph( 'Please review your order carefully before payment. This policy applies to PAZHAMEI packaged food products and meal subscriptions.' ),
				B::heading( 'Order cancellation' ),
				B::paragraph( 'As a general policy, orders cannot be cancelled once payment is completed and the order has been confirmed. For fresh meals, preparation may begin shortly after confirmation. Please contact PAZHAMEI immediately if you notice an error in your order.' ),
				B::heading( 'Meal subscriptions' ),
				B::paragraph( 'You can skip or pause a scheduled meal from your account until ' . self::cutoff() . ' on the previous day. Skipped and paused days are added to the end of your plan. A skip or pause request is not the same as cancelling the full subscription. Subscription payments are not ordinarily refundable once the subscription is confirmed or commenced.' ),
				B::heading( 'Packaged food orders' ),
				B::paragraph( 'Packaged food orders are not ordinarily eligible for cancellation or change-of-mind refunds once confirmed. Please check the product details, quantity and delivery address before placing your order.' ),
				B::heading( 'Problems with an order' ),
				B::paragraph( 'If an order is not delivered, is incorrect, damaged, defective, unsafe or materially different from its description, please contact ' . self::email() . self::phone() . ' promptly with your order details. PAZHAMEI will review the issue and provide an appropriate resolution in accordance with applicable law.' ),
				B::heading( 'Approved refunds' ),
				B::paragraph( 'Where a refund is approved, PAZHAMEI aims to initiate it within 7–10 working days. The time taken for the amount to appear in your account may depend on your bank or payment provider.' ),
				B::note( 'This policy does not remove any refund, replacement or other remedy that customers are entitled to under applicable law.' ),
			)
		);
	}

	/**
	 * Delivery Policy.
	 */
	private static function delivery(): string {
		return B::join(
			array(
				B::small( self::EFFECTIVE ),
				B::paragraph( 'PAZHAMEI aims to deliver your meals and products safely and reliably.' ),
				B::heading( 'Delivery coverage' ),
				B::paragraph( '<strong>Packaged food:</strong> Delivery is available across India, subject to serviceable PIN codes.<br><strong>Meal subscriptions:</strong> Subscription meal delivery is currently available in Chennai only.' ),
				B::heading( 'Dispatch and delivery days' ),
				B::paragraph( '<strong>Packaged food:</strong> Orders may be dispatched on all seven days of the week. Actual delivery time depends on the destination and courier service.<br><strong>Meal subscriptions:</strong> Meals are scheduled Monday to Saturday.' ),
				B::heading( 'Delivery charges' ),
				B::paragraph( 'Delivery charges are additional and depend on the delivery location. The applicable charge will be shown or communicated before the order is confirmed.' ),
				B::heading( 'Receiving your order' ),
				B::paragraph( 'Please provide a complete and accurate delivery address, PIN code and active phone number. Ensure someone is available to receive the order. Follow the storage and consumption instructions supplied with your food.' ),
				B::heading( 'Delays or failed delivery' ),
				B::paragraph( 'Delivery may be delayed due to weather, traffic, courier operations or other unexpected circumstances. If we are unable to deliver your order, we will contact you to discuss the next steps. If delivery cannot be completed because the address or contact details provided are incorrect, please contact our support team.' ),
				B::heading( 'Subscription delivery changes' ),
				B::paragraph( 'You can skip or pause a delivery from your account until ' . self::cutoff() . ' on the previous day. After the cut-off, the next day’s meal is already being prepared and can’t be changed. Skipped and paused days are added to the end of your plan.' ),
				B::heading( 'Delivery support' ),
				B::paragraph( 'For delivery-related questions, contact ' . self::email() . self::phone() . '.' ),
				B::note( 'PAZHAMEI<br>Flat No. 2, Plot No. 1051, I Block, 35th Street,<br>Anna Nagar, Chennai – 600040<br>' . self::email() . self::phone( ' | ' ) . '<span data-pz-if="maps_url"><br><a data-pz="maps_url" href="https://www.google.com/maps">Google Maps location</a></span>' ),
			)
		);
	}
}
