<?php
/**
 * ManagePlans: the Plans screen of /manage (prices, names, texts, trial, order rules).
 *
 * Checks every part first and saves nothing unless all of it is valid. Prices
 * go to the WooCommerce plan products (PriceBook), the rest to the settings.
 * Every save is written to the change log with the old and new values.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Services;

use Pazhamei\Domain\Actor;
use Pazhamei\Domain\PlanSettingsInput;
use Pazhamei\Domain\Plans;
use Pazhamei\Domain\PriceGrid;
use Pazhamei\Domain\RuleViolation;
use Pazhamei\Settings;
use Pazhamei\Woo\PlanProducts;
use Pazhamei\Woo\WooPriceStore;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Saves the Plans screen.
 */
final class ManagePlans {

	/**
	 * The price book on WooCommerce.
	 */
	public static function book(): PriceBook {
		return new PriceBook( new WooPriceStore() );
	}

	/**
	 * Check and save.
	 *
	 * @param array<string, mixed> $in    Flat fields: price_<CODE>_<TYPE>, includes_<CODE>, name_<CODE>, summary_<CODE>, trial_enabled, max_lunches, start_max_days.
	 * @param Actor                $actor The admin.
	 * @return string Confirmation.
	 * @throws RuleViolation With every problem listed when something is wrong (nothing is saved).
	 */
	public static function save( array $in, Actor $actor ): string {
		$prices   = array();
		$includes = array();
		$names    = array();
		$sums     = array();
		foreach ( PriceGrid::PLANS as $code ) {
			foreach ( array_keys( Plans::MEAL_TYPES ) as $type ) {
				$prices[ $code ][ $type ] = (string) ( $in[ 'price_' . $code . '_' . $type ] ?? '' );
			}
			$includes[ $code ] = (string) ( $in[ 'includes_' . $code ] ?? '' );
			$names[ $code ]    = (string) ( $in[ 'name_' . $code ] ?? '' );
			$sums[ $code ]     = (string) ( $in[ 'summary_' . $code ] ?? '' );
		}

		$errors = PriceGrid::check_prices( $prices )['errors'];
		$lines  = array();
		foreach ( PriceGrid::PLANS as $code ) {
			$checked = PriceGrid::check_includes( sanitize_textarea_field( $includes[ $code ] ) );
			if ( null !== $checked['error'] ) {
				$errors[ 'includes.' . $code ] = $checked['error'];
			}
			$lines[ $code ] = $checked['lines'];
		}
		$rest   = PlanSettingsInput::check(
			array(
				'name'           => $names,
				'summary'        => $sums,
				'max_lunches'    => (string) ( $in['max_lunches'] ?? '' ),
				'start_max_days' => (string) ( $in['start_max_days'] ?? '' ),
			)
		);
		$errors = array_merge( $errors, $rest['errors'] );
		if ( ! $errors ) {
			$errors = self::book()->save( $prices );
		}
		if ( $errors ) {
			throw new RuleViolation( 'invalid', 'Nothing was saved. ' . implode( ' ', array_unique( array_values( $errors ) ) ) );
		}

		$before = array(
			'prices'         => self::book()->grid(),
			'texts'          => array_map( static fn( array $p ): array => array( 'name' => $p['name'], 'summary' => $p['summary'] ), array_column( Plans::all(), null, 'code' ) ),
			'trial'          => (bool) Settings::get( 'trial_enabled' ),
			'max_lunches'    => Settings::max_lunches(),
			'start_max_days' => Settings::start_max_days(),
		);
		Settings::set( 'trial_enabled', ! empty( $in['trial_enabled'] ) );
		Settings::set( 'plan_includes', $lines );
		Settings::set( 'plan_texts', $rest['texts'] );
		Settings::set( 'max_lunches_per_order', $rest['max_lunches'] );
		Settings::set( 'start_max_days', $rest['start_max_days'] );
		Plans::override( $rest['texts'] );
		$retitled = PlanProducts::sync_titles(); // Carts, checkout, emails and receipts read the product title; old orders keep theirs.

		$after = array(
			'prices'         => self::book()->grid(),
			'texts'          => $rest['texts'],
			'trial'          => ! empty( $in['trial_enabled'] ),
			'max_lunches'    => $rest['max_lunches'],
			'start_max_days' => $rest['start_max_days'],
		);
		Engine::live()->log( 'setting', 0, 'plans_saved', $before, $after, $actor, 'Plans, prices and order rules' );
		return 'Plans, prices and order rules saved.' . ( $retitled > 0 ? ' The plan names are updated in the cart, checkout, emails and receipts of new orders.' : '' );
	}
}
