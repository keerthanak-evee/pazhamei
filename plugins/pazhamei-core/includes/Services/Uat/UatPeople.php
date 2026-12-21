<?php
/**
 * UatPeople: the UAT test accounts made by `wp pz uat-data`.
 *
 * The owner's three logins (`uat_customer`, `uat_kitchen`, `uat_admin`) and the
 * other UAT customers. Every account carries the user meta `_pz_uat` = 1 and
 * a fake address in one of the UAT delivery areas. Passwords are random and
 * never shown: the owner sets them in wp-admin. `uat_customer` and
 * `uat_kitchen` may already exist (made earlier); they are kept as they are
 * and only tagged and given an address.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Services\Uat;

use Pazhamei\Repositories\AllergenRepository;
use Pazhamei\Services\Engine;
use RuntimeException;
use WP_User;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Creates and finds the UAT accounts.
 */
final class UatPeople {

	/** User meta that tags every UAT account. */
	public const META = '_pz_uat';

	/**
	 * The customers: key => login, first name, mobile, pincode, address line, landmark, diet, instructions, verified, registered (service days ago, 0 = today).
	 *
	 * @var array<string, array<string, mixed>>
	 */
	public const CUSTOMERS = array(
		'customer' => array( 'login' => 'uat_customer', 'name' => 'Customer', 'mobile' => '9000090001', 'pincode' => '600901', 'line' => 'No. 14, Lake View Road', 'landmark' => 'Opp. UAT Park', 'diet' => 'VEG', 'notes' => '', 'verified' => true, 'back' => 20 ),
		'meera'    => array( 'login' => 'uat_meera', 'name' => 'Meera', 'mobile' => '9000090002', 'pincode' => '600902', 'line' => 'Flat 3B, Sunrise Apartments, Race Course Road', 'landmark' => 'Near UAT Metro', 'diet' => 'VEG', 'notes' => 'Please ring the bell twice. No peanuts or dairy.', 'verified' => true, 'back' => 18 ),
		'ravi'     => array( 'login' => 'uat_ravi', 'name' => 'Ravi', 'mobile' => '9000090003', 'pincode' => '600903', 'line' => '22, Third Avenue', 'landmark' => 'Behind UAT School', 'diet' => 'NONVEG', 'notes' => '', 'verified' => true, 'back' => 12 ),
		'lakshmi'  => array( 'login' => 'uat_lakshmi', 'name' => 'Lakshmi', 'mobile' => '9000090004', 'pincode' => '600901', 'line' => '7, Temple Street', 'landmark' => 'Next to UAT Temple', 'diet' => 'VEG', 'notes' => 'Leave with the security guard.', 'verified' => true, 'back' => 13 ),
		'karthik'  => array( 'login' => 'uat_karthik', 'name' => 'Karthik', 'mobile' => '9000090005', 'pincode' => '600903', 'line' => '45, Garden Road', 'landmark' => 'Opp. UAT Bakery', 'diet' => 'VEG', 'notes' => '', 'verified' => true, 'back' => 2 ),
		'divya'    => array( 'login' => 'uat_divya', 'name' => 'Divya', 'mobile' => '9000090006', 'pincode' => '600902', 'line' => 'Door 9, Mill Road', 'landmark' => 'Near UAT Signal', 'diet' => 'VEG', 'notes' => '', 'verified' => true, 'back' => 5 ),
		'anand'    => array( 'login' => 'uat_anand', 'name' => 'Anand', 'mobile' => '9000090007', 'pincode' => '600902', 'line' => '18, Canal Bank Road', 'landmark' => 'Opp. UAT Hospital', 'diet' => 'NONVEG', 'notes' => '', 'verified' => true, 'back' => 3 ),
		'sneha'    => array( 'login' => 'uat_sneha', 'name' => 'Sneha', 'mobile' => '9000090008', 'pincode' => '600901', 'line' => '31, Market Street', 'landmark' => 'Above UAT Pharmacy', 'diet' => 'VEG', 'notes' => '', 'verified' => true, 'back' => 14 ),
		'bala'     => array( 'login' => 'uat_bala', 'name' => 'Bala', 'mobile' => '9000090009', 'pincode' => '600901', 'line' => '5, Railway Colony', 'landmark' => 'Near UAT Station', 'diet' => 'VEG', 'notes' => '', 'verified' => true, 'back' => 6 ),
		'priya'    => array( 'login' => 'uat_priya', 'name' => 'Priya', 'mobile' => '9000090010', 'pincode' => '600903', 'line' => '60, Park View', 'landmark' => '', 'diet' => '', 'notes' => '', 'verified' => false, 'back' => 0 ),
	);

	/**
	 * Allergies for some customers: key => allergen name => severity.
	 *
	 * @var array<string, array<string, string>>
	 */
	public const ALLERGIES = array(
		'meera'   => array( 'Peanuts' => 'severe', 'Milk' => 'moderate' ),
		'lakshmi' => array( 'Gluten / wheat' => 'mild' ),
	);

	/**
	 * Make or find every account.
	 *
	 * @param Engine               $engine Engine (for the profile rows).
	 * @param array<string, int>   $dates  Registration moments: key => unix time (UTC) for each customer key.
	 * @return array<string, int> Key => user ID, including 'kitchen' and 'admin'.
	 */
	public static function create( Engine $engine, array $dates ): array {
		$ids = array();
		foreach ( self::CUSTOMERS as $key => $c ) {
			$ids[ $key ] = self::customer( $engine, $c, (int) ( $dates[ $key ] ?? time() ) );
		}

		$kitchen = get_user_by( 'login', 'uat_kitchen' );
		if ( ! $kitchen ) {
			$id      = self::insert( 'uat_kitchen', 'uat.kitchen@example.test', 'UAT Kitchen', 'UAT', 'Kitchen', 'pz_kitchen', time() );
			$kitchen = get_userdata( $id );
		}
		update_user_meta( $kitchen->ID, self::META, 1 );
		$ids['kitchen'] = (int) $kitchen->ID;

		$admin = get_user_by( 'login', 'uat_admin' );
		if ( ! $admin ) {
			$id    = self::insert( 'uat_admin', 'uat.admin@example.test', 'UAT Admin', 'UAT', 'Admin', 'pz_admin', time() );
			$admin = get_userdata( $id );
		}
		update_user_meta( $admin->ID, self::META, 1 );
		$ids['admin'] = (int) $admin->ID;
		return $ids;
	}

	/**
	 * One customer: the account (new, or the existing one), billing address, profile, allergies.
	 *
	 * @param Engine               $engine     Engine.
	 * @param array<string, mixed> $c          Definition from CUSTOMERS.
	 * @param int                  $registered Registration time (unix, UTC).
	 */
	private static function customer( Engine $engine, array $c, int $registered ): int {
		$login = (string) $c['login'];
		$user  = get_user_by( 'login', $login );
		if ( $user ) {
			$id = (int) $user->ID;
		} else {
			$id = self::insert( $login, 'uat.' . substr( $login, 4 ) . '@example.test', 'UAT ' . $c['name'], 'UAT', (string) $c['name'], 'customer', $registered );
		}
		update_user_meta( $id, self::META, 1 );
		update_user_meta( $id, '_pz_email_verified', ! empty( $c['verified'] ) ? '1' : '0' );

		$email   = (string) get_userdata( $id )->user_email;
		$billing = array(
			'billing_first_name' => 'UAT',
			'billing_last_name'  => (string) $c['name'],
			'billing_address_1'  => (string) $c['line'],
			'billing_address_2'  => (string) $c['landmark'], // The Landmark field.
			'billing_city'       => 'Chennai',
			'billing_state'      => 'TN',
			'billing_postcode'   => (string) $c['pincode'],
			'billing_country'    => 'IN',
			'billing_phone'      => (string) $c['mobile'],
			'billing_email'      => $email,
		);
		foreach ( $billing as $meta_key => $value ) {
			update_user_meta( $id, $meta_key, $value );
		}

		$now = $engine->stamp();
		$engine->stores->profiles->ensure( $id, $now );
		$engine->stores->profiles->update(
			$id,
			array(
				'mobile'             => (string) $c['mobile'],
				'pincode'            => (string) $c['pincode'],
				'dietary_preference' => (string) $c['diet'],
				'instructions'       => (string) $c['notes'],
				'updated_at'         => $now,
			)
		);

		$key = array_search( $c, self::CUSTOMERS, true );
		$mine = array();
		$all  = array_flip( AllergenRepository::all() );
		foreach ( self::ALLERGIES[ $key ] ?? array() as $name => $severity ) {
			if ( isset( $all[ $name ] ) ) {
				$mine[ (int) $all[ $name ] ] = $severity;
			}
		}
		AllergenRepository::replace_for_customer( $id, $mine, $now );
		return $id;
	}

	/**
	 * Insert a new WordPress user with a random password nobody sees.
	 *
	 * @param string $login      Login.
	 * @param string $email      Email (@example.test).
	 * @param string $display    Display name.
	 * @param string $first      First name.
	 * @param string $last       Last name.
	 * @param string $role       Role.
	 * @param int    $registered Registration time (unix, UTC).
	 * @throws RuntimeException When WordPress refuses.
	 */
	private static function insert( string $login, string $email, string $display, string $first, string $last, string $role, int $registered ): int {
		$id = wp_insert_user(
			array(
				'user_login'      => $login,
				'user_email'      => $email,
				'user_pass'       => wp_generate_password( 32, true, true ),
				'display_name'    => $display,
				'first_name'      => $first,
				'last_name'       => $last,
				'role'            => $role,
				'user_registered' => gmdate( 'Y-m-d H:i:s', $registered ),
			)
		);
		if ( is_wp_error( $id ) ) {
			throw new RuntimeException( 'Could not create ' . $login . ': ' . $id->get_error_message() );
		}
		return (int) $id;
	}

	/**
	 * Every user tagged as UAT.
	 *
	 * @return WP_User[]
	 */
	public static function tagged(): array {
		return get_users(
			array(
				'meta_key'   => self::META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- A small dev-only lookup.
				'meta_value' => '1', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
				'number'     => 500,
			)
		);
	}
}
