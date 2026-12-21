<?php
/**
 * Settings: reads the single `pz_settings` option that holds all business settings.
 *
 * The admin portal's Settings page (Phase 8) will edit these values.
 * Code should always read settings through Settings::get() so that missing
 * keys fall back to the defaults below.
 *
 * @package Pazhamei
 */

namespace Pazhamei;

use Pazhamei\Domain\EngineConfig;
use Pazhamei\Domain\Plans;
use Pazhamei\Domain\SiteInfo;
use Pazhamei\Services\DeliveryAreaService;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Default values and a simple getter for `pz_settings`.
 */
final class Settings {

	/** Name of the option in wp_options. */
	public const OPTION = 'pz_settings';

	/** Keys that older versions stored and are no longer used. */
	private const RETIRED = array(
		'max_pause_days', // Owner decision (Phase 3): pauses have no time limit.
		'trial_price',    // Owner decision (Phase 4): the Trial variation prices are the only trial price.
	);

	/**
	 * Default settings, created on activation.
	 *
	 * @return array<string, mixed>
	 */
	public static function defaults(): array {
		return array(
			'cutoff_time'         => '20:00', // IST, on the calendar day before the meal (business rule 3).
			'trial_enabled'       => false,   // Trial pack is sold only when this is on (rule 10).
			'auto_mark_delivered' => true,    // At 23:30, unmarked locked days close as unconfirmed (rule 15).
			'service_days'        => array( 'mon', 'tue', 'wed', 'thu', 'fri', 'sat' ), // Sunday is always off (rule 1).
			'delivery_pincodes'   => array(), // Before 0.9.0: served pincodes. Moved into Delivery areas (wp_pz_delivery_areas) by the installer; kept empty.
			'plan_includes'       => array(), // Plan code => "what's included" lines, edited in Plans & Prices. Empty = the text in Domain\Plans.
			'plan_texts'          => array(), // 21 Dec 2026: plan code => array( name, summary ) the admin typed in /manage/plans. Empty = the names in Domain\Plans.
			'max_lunches_per_order' => 5,   // 21 Dec 2026: lunches a day in one order (1 to Plans::MAX_QUANTITY), any mix of types.
			'start_max_days'      => 30,      // 21 Dec 2026: the latest start date, in days from today (rule 4).
			'store_open'          => false,   // Phase 2: OFF until go-live. While off, only administrators can reach the cart and checkout.
			'renewal_reminder_meals' => 2,   // Phase 6: "N meals left" renewal reminder is sent when a pack reaches this many meals left.
			'paused_first_days'   => 14,      // Phase 6: first "paused a while" reminder after this many days paused.
			'paused_repeat_days'  => 30,      // Phase 6: then again every this many days.
			'menu_rotation_weeks' => 1,       // Phase 8a: template weeks in the menu rotation, 1 to 4 (Domain\MenuRotation).
			'menu_rotation_anchor' => '2026-11-30', // Phase 8a: a day in rotation week 1 (a Monday is clearest).
			// Feedback fixes (10 Dec 2026): public contact details. Empty = hidden (Domain\SiteInfo).
			'delivery_window'     => SiteInfo::DEFAULT_WINDOW, // Shown in the hero, footer, About Us and emails.
			'support_email'       => SiteInfo::DEFAULT_EMAIL,  // Footer, emails, From and Reply-To.
			'phone'               => '',  // Footer and the tap-to-call icon in the phone header.
			'whatsapp'            => '',  // Footer and the floating WhatsApp button: a number (e.g. 919884210108) or a wa.me chat link.
			'whatsapp_message'    => SiteInfo::WHATSAPP_MESSAGE, // Typed into every WhatsApp chat our links open (17 Dec 2026).
			// Content pages (17 Dec 2026). Empty = hidden.
			'support_hours'       => '',  // e.g. "8:00 AM to 6:00 PM": About Us and the FAQ.
			'maps_url'            => '',  // Google Maps link to the registered office.
			'grievance_name'        => '', // Grievance officer: the section on Terms and Privacy
			'grievance_designation' => '', // shows only when all three are filled.
			'grievance_email'       => '',
			'fssai'               => '',  // "FSSAI Lic. No. ..." in the footer.
			'instagram_url'       => '',
			'facebook_url'        => '',
			'share_image_id'      => 0,   // Media Library ID for link previews. 0 = the Home hero photo.
			'serving_sizes'       => '',  // 21 Dec 2026: text of the "Serving sizes" popover on the Meals page. Empty = hidden.
			'menu_pdf_id'         => 0,   // Media Library ID of the "All weeks (PDF)" menu on the Meals page. 0 = hidden.
			'story_title'         => '',  // 21 Dec 2026: the Kitchen stories card on the customer Dashboard. Empty title = card hidden.
			'story_text'          => '',  // A line or two under the title.
			'story_link'          => '',  // https:// address of "Read the story". Empty = no link.
			'story_image_id'      => 0,   // Media Library ID of the card picture. 0 = no picture.
			'share_description'   => '',  // Link-preview description. Empty = SiteInfo::DEFAULT_DESCRIPTION.
		);
	}

	/**
	 * Read one setting, falling back to its default.
	 *
	 * @param string $key Setting name, e.g. 'cutoff_time'.
	 * @return mixed
	 */
	public static function get( string $key ) {
		$saved    = get_option( self::OPTION, array() );
		$settings = array_merge( self::defaults(), is_array( $saved ) ? $saved : array() );

		return $settings[ $key ] ?? null;
	}

	/**
	 * Add new keys with their defaults and drop retired ones. Saved values
	 * are never changed. Called by the installer on upgrade.
	 */
	public static function upgrade(): void {
		$saved = get_option( self::OPTION, array() );
		$saved = is_array( $saved ) ? $saved : array();

		$merged = array_merge( self::defaults(), $saved );
		foreach ( self::RETIRED as $key ) {
			unset( $merged[ $key ] );
		}

		if ( $merged !== $saved ) {
			update_option( self::OPTION, $merged );
		}
	}

	/**
	 * The "what's included" lines for a plan: the owner's text from Plans & Prices,
	 * or the starting text in Domain\Plans.
	 *
	 * @param string $slug Plan URL value, e.g. '6-day'.
	 * @return string[]
	 */
	public static function plan_includes( string $slug ): array {
		$plan  = Plans::all()[ $slug ] ?? null;
		$saved = (array) self::get( 'plan_includes' );
		if ( null === $plan ) {
			return array();
		}
		$lines = $saved[ $plan['code'] ] ?? null;
		return is_array( $lines ) && $lines ? array_map( 'strval', $lines ) : $plan['includes'];
	}

	/**
	 * Save one setting (used by the wp-admin screens).
	 *
	 * @param string $key   Setting name.
	 * @param mixed  $value New value.
	 */
	public static function set( string $key, $value ): void {
		$saved         = get_option( self::OPTION, array() );
		$saved         = is_array( $saved ) ? $saved : array();
		$saved[ $key ] = $value;
		update_option( self::OPTION, $saved );
	}

	/**
	 * The public contact details and delivery window, cleaned (Domain\SiteInfo).
	 *
	 * @param string $key One of SiteInfo::KEYS.
	 */
	public static function site( string $key ): string {
		$raw = array();
		foreach ( SiteInfo::KEYS as $name ) {
			$raw[ $name ] = self::get( $name );
		}
		return SiteInfo::from( $raw )[ $key ] ?? '';
	}

	/**
	 * Lunches a day allowed in one order (setting, kept between 1 and the engine ceiling).
	 */
	public static function max_lunches(): int {
		return max( 1, min( Plans::MAX_QUANTITY, (int) self::get( 'max_lunches_per_order' ) ) );
	}

	/**
	 * Latest start date, in days from today (setting, 1 to 90).
	 */
	public static function start_max_days(): int {
		return max( 1, min( 90, (int) self::get( 'start_max_days' ) ) );
	}

	/**
	 * The settings the subscription engine needs.
	 */
	public static function engine_config(): EngineConfig {
		$config                 = new EngineConfig(
			(string) self::get( 'cutoff_time' ),
			(bool) self::get( 'auto_mark_delivered' ),
			(bool) self::get( 'trial_enabled' ),
			wp_timezone(),
			DeliveryAreaService::served_pincodes() // Active pincodes in Delivery areas (0.9.0).
		);
		$config->max_lunches    = self::max_lunches();
		$config->start_max_days = self::start_max_days();
		return $config;
	}
}
