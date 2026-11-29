<?php
/**
 * SentLogStore: which emails have been sent (wp_pz_email_log).
 *
 * One row per event, customer and reference (a date, a pack or a holiday),
 * UNIQUE, so a rerun job or a repeated event cannot send the same email twice.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Repositories\Contracts;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Storage for the sent-email log.
 */
interface SentLogStore {

	/**
	 * Claim the right to send an email: true the first time, false if it was already sent (or claimed).
	 *
	 * @param string $event       Event key, e.g. 'pack_activated'.
	 * @param int    $customer_id Customer (0 for an email to the admin).
	 * @param string $ref         What it is about: a date, a pack ID, a holiday date.
	 * @param string $now         'Y-m-d H:i:s' IST.
	 */
	public function claim( string $event, int $customer_id, string $ref, string $now ): bool;

	/**
	 * Give the claim back (the send failed), so a later run may try again.
	 *
	 * @param string $event       Event key.
	 * @param int    $customer_id Customer.
	 * @param string $ref         Reference.
	 */
	public function release( string $event, int $customer_id, string $ref ): void;
}
