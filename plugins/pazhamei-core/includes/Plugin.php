<?php
/**
 * Plugin: the starting point that switches on every module.
 *
 * Each module has a static register() method that adds its WordPress hooks.
 * Adding a new module later means adding one line to boot().
 *
 * @package Pazhamei
 */

namespace Pazhamei;

use Pazhamei\Access\AdminLockdown;
use Pazhamei\Admin\EnquiriesPage;
use Pazhamei\Admin\MealPostType;
use Pazhamei\Admin\MealSwapPage;
use Pazhamei\Admin\MenusPage;
use Pazhamei\Admin\MenuTemplatePage;
use Pazhamei\Admin\SupportPage;
use Pazhamei\Admin\ExportsPage;
use Pazhamei\Emails\Boot as EmailBoot;
use Pazhamei\Admin\DeliveriesPage;
use Pazhamei\Admin\DeliveryAreasPage;
use Pazhamei\Admin\HolidaysPage;
use Pazhamei\Admin\ManualPackPage;
use Pazhamei\Admin\PlansPricesPage;
use Pazhamei\Admin\SettingsPage;
use Pazhamei\Admin\SubscriptionsPage;
use Pazhamei\Access\LoginRedirect;
use Pazhamei\Access\MovedPages;
use Pazhamei\Access\PortalGuard;
use Pazhamei\Access\PortalMeta;
use Pazhamei\Cron\Scheduler;
use Pazhamei\Install\Installer;
use Pazhamei\Rest\AdminController;
use Pazhamei\Rest\CheckoutController;
use Pazhamei\Rest\OrderController;
use Pazhamei\Rest\ProfileController;
use Pazhamei\Rest\SupportController;
use Pazhamei\Rest\EnquiryController;
use Pazhamei\Rest\KitchenController;
use Pazhamei\Rest\ManageController;
use Pazhamei\Rest\ManageContentController;
use Pazhamei\Rest\ManageMenuController;
use Pazhamei\Rest\ManageSettingsController;
use Pazhamei\Rest\ScheduleController;
use Pazhamei\Woo\AccountForms;
use Pazhamei\Woo\SignUp;
use Pazhamei\Storefront\SiteText;
use Pazhamei\Woo\BuyLink;
use Pazhamei\Woo\CheckoutPage;
use Pazhamei\Woo\OrderDisplay;
use Pazhamei\Woo\PriceFormat;
use Pazhamei\Woo\StoreGuard;
use Pazhamei\Woo\CheckoutFields;
use Pazhamei\Woo\PlanCart;
use Pazhamei\Woo\HidePrices;
use Pazhamei\Woo\ManualOrder;
use Pazhamei\Woo\OrderHooks;
use Pazhamei\Woo\OrderReceived;
use Pazhamei\Woo\PlanProducts;
use Pazhamei\Woo\ShopRedirects;
use Pazhamei\Woo\TestPay;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Boots all modules. Called on `plugins_loaded`.
 */
final class Plugin {

	/**
	 * Register hooks for every module.
	 */
	public static function boot(): void {
		Installer::register();     // Upgrades roles, settings and tables when PZ_VERSION changes.
		PortalMeta::register();    // The `_pz_portal` page setting and its sidebar dropdown.
		Domain\Plans::override( (array) Settings::get( 'plan_texts' ) ); // The admin's own plan names and short texts (/manage/plans).
		PortalGuard::register();   // Blocks portal pages for the wrong users.
		LoginRedirect::register(); // Sends each role to its landing page after sign-in.
		AccountForms::register();  // Register fields, phone sign-in, sign-in page views.
		SignUp::register();        // /register, email verification links, Resend link, unverified can't sign in.
		SiteText::register(); // Settings values (delivery window, support email) filled into page text.
		Storefront\MenuTable::register();       // Sample menu tables: phone labels and veg/non-veg marks.
		Storefront\EnquiryPopup::register();    // Enquire buttons open a popup with the plan pre-selected; ?enquire=<plan>.
		Storefront\FloatingContact::register(); // WhatsApp button on storefront pages; storefront stylesheet.
		Storefront\Icons::register();          // Font Awesome Free icons as CSS variables (inline, no library or CDN).
		Storefront\ShareTags::register();       // Link-preview title, description and image (through Jetpack when it prints them).
		Storefront\Comments::register();        // Comments and pingbacks closed on pages and posts.
		Storefront\Testimonials::register();    // Home testimonials hidden while a quote still says "[EDIT".
		AdminLockdown::register(); // Only administrators get wp-admin and the admin bar.
		ShopRedirects::register(); // /my-account, shop, product and cart pages go to our pages.
		MovedPages::register();    // /about-contact → /about-us, /enquire → /contact (301).
		OrderReceived::register(); // "Go to my dashboard" button after payment.
		HidePrices::register();    // No prices for visitors who are not signed in.
		EnquiryController::register(); // REST routes for the storefront enquiry form.
		EnquiriesPage::register();     // wp-admin: Pazhamei > Enquiries (administrators only).
		PlansPricesPage::register();   // wp-admin: Pazhamei > Plans and Prices (administrators only).
		SubscriptionsPage::register(); // wp-admin: Pazhamei > Subscriptions (the owner's actions for customers).
		ManualPackPage::register();    // wp-admin: Pazhamei > Create a pack (offline payments, granted trials).
		HolidaysPage::register();      // wp-admin: Pazhamei > Holidays (with an impact preview).
		DeliveryAreasPage::register(); // wp-admin: Pazhamei > Delivery areas (pincodes, charge per day; CSV).
		DeliveriesPage::register();    // wp-admin: Pazhamei > Deliveries (not delivered, not confirmed, pending) and a dashboard box.
		SettingsPage::register();      // wp-admin: Pazhamei > Settings (cutoff, pincodes, jobs, Run lock now).
		ExportsPage::register();       // wp-admin: Pazhamei > Exports (CSV downloads).
		MealPostType::register();      // The pz_meal post type (menus point at meals) with its Meal details box.
		MenusPage::register();         // wp-admin: Pazhamei > Menus (dated menus: generate, edit, publish).
		MenuTemplatePage::register();  // wp-admin: Pazhamei > Weekly menu (the rotation template).
		MealSwapPage::register();      // wp-admin: Pazhamei > Replace a meal (unavailable meals).
		SupportPage::register();       // wp-admin: Pazhamei > Support (ticket replies).

		// Subscription engine (Phase 3).
		PlanProducts::register();       // The trial switch on the plan products.
		CheckoutFields::register();     // Start date field and plan rules at checkout.
		PlanCart::register();           // Order rules in the cart, the delivery fee, the order's delivery snapshot.
		OrderHooks::register();         // Paid order → pack; cancelled/refunded order → pack cancelled.
		StoreGuard::register();         // "Store open" off: cart and checkout closed to everyone but administrators.
		BuyLink::register();          // Old Buy links open the order builder.
		CheckoutPage::register();     // Checkout as step 2: steps bar, Delivery address, lunches per line.
		PriceFormat::register();      // Whole rupees, Indian grouping: ₹1,23,456.
		OrderDisplay::register();     // Paid orders for customers: Delivery address, "Veg / 2 × ₹900" lines.
		EmailBoot::register();          // Phase 6: email guard, WooCommerce email classes, event and job emails.
		ManualOrder::register();       // Offline payment: never at checkout, only for orders the owner records.
		TestPay::register();           // Local only: "Pazhamei Test Pay" marks orders paid, for testing.
		Scheduler::register();          // 20:00 lock, 23:30 close day, 00:10 pack status.
		ScheduleController::register(); // Customer REST routes: schedule, skip, pause, resume.
		CheckoutController::register(); // REST: start dates for the checkout date picker.
		OrderController::register(); // REST: the order builder keeps the cart in step (/account/order/).
		ProfileController::register();  // REST: the customer Profile page and password change.
		SupportController::register();  // REST: customer support tickets.
		AdminController::register();    // Admin REST routes: holidays, credit, cancel, meal type.
		KitchenController::register();  // REST: the kitchen Deliveries page (mark delivered, undo).
		ManageController::register();   // REST: the admin portal (/manage) actions on a customer.
		ManageSettingsController::register(); // REST: admin portal plans, coupons, delivery areas and delivery notes.
		ManageMenuController::register();      // REST: admin portal menus (dishes, rotation, dated menus, photos).
		ManageContentController::register();   // REST: admin portal enquiries, support and settings.
		Emails\FailureLog::register();   // Remembers failed sends for the admin Dashboard alert.

		add_action( 'init', array( self::class, 'register_blocks' ) );

		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			\WP_CLI::add_command( 'pz', Cli\Commands::class );
			Cli\EngineCommands::register();
		}
	}

	/**
	 * Register every block that has a block.json inside blocks/.
	 */
	public static function register_blocks(): void {
		// One Interactivity API store shared by the dashboard blocks (pz/subscription-summary, pz/schedule-calendar).
		wp_register_script_module( 'pz-dashboard', PZ_CORE_URL . 'assets/js/dashboard.js', array( '@wordpress/interactivity' ), PZ_VERSION );
		// The admin portal (/manage): one store for the action forms, one stylesheet.
		wp_register_script_module( 'pz-manage', PZ_CORE_URL . 'assets/js/manage.js', array( '@wordpress/interactivity' ), PZ_VERSION );
		wp_register_style( 'pz-manage', PZ_CORE_URL . 'assets/css/manage.css', array( 'pz-portal' ), PZ_VERSION );
		// Stable handles for stylesheets /manage borrows from the customer blocks (block handles can get number suffixes).
		wp_register_style( 'pz-rail', PZ_CORE_URL . 'blocks/account-rail/style.css', array( 'pz-portal' ), PZ_VERSION );
		wp_register_style( 'pz-lcal', PZ_CORE_URL . 'blocks/lunch-calendar/style.css', array( 'pz-dashboard' ), PZ_VERSION );
		wp_register_style( 'pz-pay', PZ_CORE_URL . 'blocks/payments/style.css', array( 'pz-dashboard' ), PZ_VERSION );
		// Buttons, alerts and fields shared by the customer portal blocks (each lists "pz-portal" in its block.json).
		wp_register_style( 'pz-portal', PZ_CORE_URL . 'assets/css/portal.css', array(), PZ_VERSION );
		// The Dashboard cards (My plan, popup, buttons), also used on the Subscriptions page.
		wp_register_style( 'pz-dashboard', PZ_CORE_URL . 'blocks/dashboard-home/style.css', array( 'pz-portal' ), PZ_VERSION );
		// Enquiry popup, WhatsApp button, veg / non-veg marks and footer contact (Storefront\*).
		wp_register_style( 'pz-storefront', PZ_CORE_URL . 'assets/css/storefront.css', array(), PZ_VERSION );

		$block_folders = glob( PZ_CORE_DIR . 'blocks/*', GLOB_ONLYDIR );

		foreach ( (array) $block_folders as $folder ) {
			if ( file_exists( $folder . '/block.json' ) ) {
				register_block_type( $folder );
			}
		}
	}
}
