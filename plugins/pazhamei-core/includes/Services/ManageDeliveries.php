<?php
/**
 * ManageDeliveries: the Deliveries screen of /manage.
 *
 * The kitchen's Deliveries list for any date (same KitchenService, so the
 * statuses agree: Delivered, Not delivered, Pending, Unconfirmed), with the
 * admin's own follow-up note for each customer-day, for handling a problem
 * offline. Marking deliveries stays a kitchen job; the admin only reads the
 * list and writes notes. Notes are in the change log.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Services;

use Pazhamei\Domain\Actor;
use Pazhamei\Domain\Dates;
use Pazhamei\Domain\RuleViolation;
use Pazhamei\Repositories\DeliveryNoteRepository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Deliveries and follow-up notes for the admin portal.
 */
final class ManageDeliveries {

	/** Longest follow-up note. */
	public const NOTE_MAX = 500;

	/**
	 * The list for a date, each row with its note.
	 *
	 * @param Engine $engine Engine.
	 * @param string $date   Y-m-d.
	 * @return array<string, mixed> KitchenService::deliveries() plus 'note' on each row.
	 */
	public static function board( Engine $engine, string $date ): array {
		$board = $engine->kitchen()->deliveries( $date, array( self::class, 'user_name' ) );
		$notes = ( new DeliveryNoteRepository() )->for_date( $date );
		foreach ( $board['rows'] as $i => $row ) {
			$board['rows'][ $i ]['note'] = $notes[ (int) $row['customerId'] ] ?? '';
		}
		return $board;
	}

	/**
	 * What needs the admin's attention in the last week, each row with its note.
	 *
	 * @param Engine $engine Engine.
	 * @return array<int, array<string, mixed>>
	 */
	public static function follow_up( Engine $engine ): array {
		$rows = $engine->kitchen()->follow_up( array( self::class, 'user_name' ), 7 );
		$repo = new DeliveryNoteRepository();
		$byday = array();
		foreach ( $rows as $i => $row ) {
			$byday[ $row['date'] ] ??= $repo->for_date( $row['date'] );
			$rows[ $i ]['note'] = $byday[ $row['date'] ][ (int) $row['customerId'] ] ?? '';
		}
		return $rows;
	}

	/**
	 * Save (or clear) the note for a customer and day.
	 *
	 * @param int    $customer_id Customer.
	 * @param string $date        Y-m-d.
	 * @param string $note        The note ('' removes it).
	 * @param Actor  $actor       The admin.
	 * @return string Confirmation.
	 * @throws RuleViolation For a bad date, a long note or a customer who is not a customer account.
	 */
	public static function save_note( int $customer_id, string $date, string $note, Actor $actor ): string {
		if ( ! Dates::is_valid( $date ) ) {
			throw new RuleViolation( 'bad_date', 'Please choose a valid date.' );
		}
		if ( ! ManageCustomers::is_customer( $customer_id ) ) {
			throw new RuleViolation( 'not_found', 'That customer does not exist.' );
		}
		$note = trim( (string) preg_replace( '/\s+/u', ' ', $note ) );
		if ( mb_strlen( $note ) > self::NOTE_MAX ) {
			throw new RuleViolation( 'note_long', 'Keep the note under ' . self::NOTE_MAX . ' characters.' );
		}
		$repo = new DeliveryNoteRepository();
		$old  = $repo->get( $customer_id, $date );
		$repo->save( $customer_id, $date, $note, $actor->id, Engine::live()->stamp() );
		Engine::live()->log( 'delivery_note', $customer_id, 'note_saved', array( 'date' => $date, 'note' => $old ), array( 'date' => $date, 'note' => $note ), $actor, Dates::display( $date ) );
		return '' === $note ? 'Note removed.' : 'Note saved.';
	}

	/**
	 * Display name for a user ID.
	 *
	 * @param int $user_id User.
	 */
	public static function user_name( int $user_id ): string {
		$user = get_userdata( $user_id );
		return $user ? $user->display_name : '';
	}
}
