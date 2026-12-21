<?php
/**
 * ManageCoupons: the Coupons screen of /manage.
 *
 * List, create, edit and disable WooCommerce coupons (percent or rupees off
 * the meals, expiry, usage limits, which plans). The checkout already keeps a
 * coupon off the delivery charge (Domain\OrderRules); here a coupon can only
 * be one of the two meal-only kinds. A disabled coupon is a draft, which
 * WooCommerce no longer accepts. Every change is in the change log.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Services;

use Pazhamei\Clock;
use Pazhamei\Domain\Actor;
use Pazhamei\Domain\CouponInput;
use Pazhamei\Domain\Money;
use Pazhamei\Domain\Plans;
use Pazhamei\Domain\RuleViolation;
use Pazhamei\Woo\PlanProducts;
use WC_Coupon;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Coupon list and saves.
 */
final class ManageCoupons {

	/** Most coupons listed. */
	private const LIMIT = 200;

	/**
	 * The coupons, newest first.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function all(): array {
		$ids = get_posts(
			array(
				'post_type'      => 'shop_coupon',
				'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
				'posts_per_page' => self::LIMIT,
				'orderby'        => 'ID',
				'order'          => 'DESC',
				'fields'         => 'ids',
			)
		);
		return array_map( array( self::class, 'row' ), array_map( 'intval', $ids ) );
	}

	/**
	 * One coupon for the screen.
	 *
	 * @param int $id Coupon ID.
	 * @return array<string, mixed>
	 */
	public static function row( int $id ): array {
		$coupon  = new WC_Coupon( $id );
		$expires = $coupon->get_date_expires();
		$date    = $expires ? wp_date( 'Y-m-d', $expires->getTimestamp(), wp_timezone() ) : '';
		$codes   = array();
		foreach ( array_keys( Plans::all() ) as $slug ) {
			$plan = Plans::all()[ $slug ];
			if ( in_array( PlanProducts::find( $plan['code'] ), $coupon->get_product_ids(), true ) ) {
				$codes[] = $plan['code'];
			}
		}
		$percent = 'percent' === $coupon->get_discount_type();
		return array(
			'id'          => $id,
			'code'        => strtoupper( $coupon->get_code() ),
			'type'        => $percent ? 'percent' : 'fixed',
			'amount'      => (float) $coupon->get_amount(),
			'amountText'  => $percent ? rtrim( rtrim( number_format( (float) $coupon->get_amount(), 2, '.', '' ), '0' ), '.' ) . '% off meals' : Money::rupees( (float) $coupon->get_amount() ) . ' off meals',
			'expiry'      => $date,
			'expired'     => '' !== $date && $date < Clock::now()->format( 'Y-m-d' ),
			'used'        => (int) $coupon->get_usage_count(),
			'limit'       => (int) $coupon->get_usage_limit(),
			'perUser'     => (int) $coupon->get_usage_limit_per_user(),
			'plans'       => $codes,
			'planNames'   => $codes ? implode( ', ', array_map( static fn( string $c ): string => Plans::short_label( Plans::slug_for_code( $c ) ), $codes ) ) : 'All plans',
			'enabled'     => 'publish' === get_post_status( $id ),
		);
	}

	/**
	 * Create or edit a coupon.
	 *
	 * @param array<string, mixed> $in    Fields: id (0 = new), code, type, amount, expiry, usage_limit, per_user_limit, plans (list of plan codes).
	 * @param Actor                $actor The admin.
	 * @return string Confirmation.
	 * @throws RuleViolation When a field is wrong or the code is taken.
	 */
	public static function save( array $in, Actor $actor ): string {
		$today   = Engine::live()->today();
		$checked = CouponInput::check( $in, $today );
		if ( $checked['errors'] ) {
			throw new RuleViolation( 'invalid', 'Nothing was saved. ' . implode( ' ', array_values( $checked['errors'] ) ) );
		}
		$v  = $checked['values'];
		$id = (int) ( $in['id'] ?? 0 );

		$existing = (int) wc_get_coupon_id_by_code( $v['code'] );
		if ( $existing > 0 && $existing !== $id ) {
			throw new RuleViolation( 'code_taken', 'A coupon with the code ' . $v['code'] . ' already exists.' );
		}
		if ( $id > 0 && 'shop_coupon' !== get_post_type( $id ) ) {
			throw new RuleViolation( 'not_found', 'That coupon does not exist.' );
		}

		$before = $id > 0 ? self::row( $id ) : null;
		$coupon = new WC_Coupon( $id );
		$coupon->set_code( $v['code'] );
		$coupon->set_discount_type( 'percent' === $v['type'] ? 'percent' : 'fixed_cart' );
		$coupon->set_amount( (string) $v['amount'] );
		$coupon->set_date_expires( '' === $v['expiry'] ? null : ( new \DateTimeImmutable( $v['expiry'] . ' 23:59:59', wp_timezone() ) )->getTimestamp() );
		$coupon->set_usage_limit( $v['usage_limit'] );
		$coupon->set_usage_limit_per_user( $v['per_user_limit'] );
		$coupon->set_free_shipping( false );
		$coupon->set_exclude_sale_items( false );
		$products = array();
		foreach ( $v['plans'] as $code ) {
			$product = PlanProducts::find( $code );
			if ( $product > 0 ) {
				$products[] = $product;
			}
		}
		$coupon->set_product_ids( $products );
		if ( 0 === $id ) {
			$coupon->set_status( 'publish' );
		}
		$new_id = (int) $coupon->save();

		Engine::live()->log( 'coupon', $new_id, $id > 0 ? 'coupon_changed' : 'coupon_created', $before, self::row( $new_id ), $actor, $v['code'] );
		return 'Coupon ' . $v['code'] . ( $id > 0 ? ' saved.' : ' created.' );
	}

	/**
	 * Disable or enable a coupon.
	 *
	 * @param int   $id    Coupon ID.
	 * @param bool  $on    True to enable.
	 * @param Actor $actor The admin.
	 * @return string Confirmation.
	 * @throws RuleViolation When there is no such coupon.
	 */
	public static function set_enabled( int $id, bool $on, Actor $actor ): string {
		if ( $id <= 0 || 'shop_coupon' !== get_post_type( $id ) ) {
			throw new RuleViolation( 'not_found', 'That coupon does not exist.' );
		}
		$coupon = new WC_Coupon( $id );
		$coupon->set_status( $on ? 'publish' : 'draft' );
		$coupon->save();
		Engine::live()->log( 'coupon', $id, $on ? 'coupon_enabled' : 'coupon_disabled', array( 'enabled' => ! $on ), array( 'enabled' => $on ), $actor, strtoupper( $coupon->get_code() ) );
		return 'Coupon ' . strtoupper( $coupon->get_code() ) . ( $on ? ' is on.' : ' is disabled.' );
	}
}
