<?php
/**
 * Plans: the three packs Pazhamei sells and the three meal types (business rule 2).
 *
 * One place for plan names, meal counts and what each pack includes, so the
 * plan cards, the enquiry form and (later) the subscription engine all agree.
 * No prices here: prices live in WooCommerce and are shown to customers only.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Domain;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Plan and meal type catalogue.
 */
final class Plans {

	/** Value used in forms and URLs (?plan=trial). */
	public const TRIAL = 'trial';
	public const D6    = '6-day';
	public const D26   = '26-day';

	/** Extra enquiry choice for visitors who haven't decided. */
	public const NOT_SURE = 'not-sure';

	/**
	 * Engine safety ceiling on lunches a day in one order line. The limit
	 * customers meet is the admin setting max_lunches_per_order (default 5,
	 * at most this), checked by Domain\OrderRules.
	 */
	public const MAX_QUANTITY = 10;

	/** Meal types, fixed at purchase. Stored in upper case, as in the data model. */
	public const MEAL_TYPES = array(
		'VEG'    => 'Vegetarian',
		'NONVEG' => 'Non-vegetarian',
		'MIXED'  => 'Mixed',
	);

	/** Name and short text overrides saved by the admin: plan code => array( name, summary ). */
	private static array $overrides = array();

	/**
	 * Use the admin's own plan names and short texts (Settings `plan_texts`) in place of the starting ones.
	 * Only the name and the summary can change; anything else in the list is ignored.
	 *
	 * @param array<string, array{name?: string, summary?: string}> $by_code Plan code => texts.
	 */
	public static function override( array $by_code ): void {
		self::$overrides = array();
		foreach ( $by_code as $code => $texts ) {
			if ( is_array( $texts ) ) {
				self::$overrides[ (string) $code ] = array_intersect_key( array_map( 'strval', $texts ), array_flip( array( 'name', 'summary' ) ) );
			}
		}
	}

	/**
	 * The packs, in display order, with the admin's names and short texts applied.
	 *
	 * @return array<string, array{code: string, meals: int, name: string, label: string, summary: string, includes: string[], image: string}>
	 */
	public static function all(): array {
		$plans = self::defaults();
		foreach ( $plans as $slug => $plan ) {
			foreach ( self::$overrides[ $plan['code'] ] ?? array() as $key => $text ) {
				if ( '' !== trim( $text ) ) {
					$plans[ $slug ][ $key ] = trim( $text );
				}
			}
		}
		return $plans;
	}

	/**
	 * The starting packs (before the admin's own names and short texts).
	 * The packs, in display order. Keyed by the URL value.
	 *
	 * @return array<string, array{code: string, meals: int, name: string, label: string, summary: string, includes: string[], image: string}>
	 */
	private static function defaults(): array {
		return array(
			self::TRIAL => array(
				'code'     => 'TRIAL',
				'meals'    => 1,
				'name'     => 'The Tasting Experience',
				'label'    => '1-day plan',
				'summary'  => 'Try a single Tamil lunch before settling into a routine.',
				'includes' => array(
					'One lunch on a service day you choose',
					'Veg, Non-Veg or Mixed',
				),
				'image'    => 'plan-tasting',
			),
			self::D6    => array(
				'code'     => 'D6',
				'meals'    => 6,
				'name'     => 'The Weekly Table',
				'label'    => '6-day plan',
				'summary'  => 'Six lunches for a Monday-to-Saturday working week.',
				'includes' => array(
					'Skip or pause by {cutoff} the day before',
					'Veg, Non-Veg or Mixed',
				),
				'image'    => 'plan-weekly',
			),
			self::D26   => array(
				'code'     => 'D26',
				'meals'    => 26,
				'name'     => 'The Monthly Tradition',
				'label'    => '26-day plan',
				'summary'  => 'A month of Tamil lunches for your everyday routine.',
				'includes' => array(
					'Flexible skips and pauses, with no limit',
					'Veg, Non-Veg or Mixed',
				),
				'image'    => 'plan-monthly',
			),
		);
	}

	/**
	 * The WooCommerce product title for a plan: "<name> – <label>", e.g.
	 * "The Weekly Table – 6-day plan (6 lunches)". Uses the admin's own name
	 * when one is set. Carts, checkout, emails and receipts show this title.
	 *
	 * @param string $slug Plan URL value, e.g. '6-day'.
	 */
	public static function product_title( string $slug ): string {
		$plan = self::all()[ $slug ] ?? null;
		return null === $plan ? '' : $plan['name'] . ' – ' . self::short_label( $slug );
	}

	/**
	 * Every title the plan products should have now: plan code => the product's
	 * title and each variation's title ("<product title> - <option>").
	 *
	 * @param array<string, string> $options Meal type code => option label on the product (e.g. 'VEG' => 'Veg').
	 * @return array<string, array{product: string, variations: array<string, string>}>
	 */
	public static function product_titles( array $options ): array {
		$out = array();
		foreach ( self::all() as $slug => $plan ) {
			$title = self::product_title( $slug );
			$out[ $plan['code'] ] = array( 'product' => $title, 'variations' => array() );
			foreach ( $options as $code => $label ) {
				$out[ $plan['code'] ]['variations'][ $code ] = $title . ' - ' . $label;
			}
		}
		return $out;
	}

	/**
	 * Short name for drop-downs, e.g. "26-day plan (26 lunches)" or "Trial (1 lunch)".
	 *
	 * @param string $slug Plan value, e.g. '26-day'.
	 */
	public static function short_label( string $slug ): string {
		$plan = self::all()[ $slug ] ?? null;
		if ( null === $plan ) {
			return '';
		}

		$lunches = 1 === $plan['meals'] ? '1 lunch' : $plan['meals'] . ' lunches';
		$name    = self::TRIAL === $slug ? 'Trial' : $slug . ' plan';

		return "{$name} ({$lunches})";
	}

	/**
	 * Is this a plan value the enquiry form accepts (including "not sure")?
	 *
	 * @param string $value Submitted value.
	 */
	public static function is_enquiry_choice( string $value ): bool {
		return self::NOT_SURE === $value || array_key_exists( $value, self::all() );
	}

	/**
	 * Meals in a pack, by plan code (TRIAL 1, D6 6, D26 26); 0 if unknown.
	 *
	 * @param string $code Plan code as stored on the pack.
	 */
	public static function meals_for_code( string $code ): int {
		foreach ( self::all() as $plan ) {
			if ( $plan['code'] === $code ) {
				return $plan['meals'];
			}
		}
		return 0;
	}

	/**
	 * URL value for a plan code, e.g. 'D6' => '6-day'; '' if unknown.
	 *
	 * @param string $code Plan code.
	 */
	public static function slug_for_code( string $code ): string {
		foreach ( self::all() as $slug => $plan ) {
			if ( $plan['code'] === $code ) {
				return $slug;
			}
		}
		return '';
	}

	/**
	 * Is this a known meal type code (VEG, NONVEG, MIXED)?
	 *
	 * @param string $value Submitted value.
	 */
	public static function is_meal_type( string $value ): bool {
		return array_key_exists( $value, self::MEAL_TYPES );
	}

	/**
	 * A plan card's "what's included" line with the cut-off time from Settings.
	 * Lines write it as {cutoff}; an old typed "8 pm" (also "8pm", "8:00 pm",
	 * "8 p.m.") is replaced too, so the card always follows the cutoff_time setting.
	 *
	 * @param string $line  The line.
	 * @param string $label The cut-off time for people, e.g. "8:00 PM" (SiteInfo::cutoff_label).
	 */
	public static function with_cutoff( string $line, string $label ): string {
		$line = str_replace( '{cutoff}', $label, $line );
		return (string) preg_replace( '/\b8(?::00)?\s?(?:pm|p\.m\.)(?![a-z])/i', $label, $line );
	}
}
