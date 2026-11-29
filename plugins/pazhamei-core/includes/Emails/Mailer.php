<?php
/**
 * Mailer: sends one of our emails. The live one (WcMailer) uses WooCommerce's
 * email system; tests use a fake that only records what would be sent.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Emails;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sends our emails.
 */
interface Mailer {

	/**
	 * Send one email.
	 *
	 * @param string               $key  Email key from Messages::catalogue().
	 * @param string               $to   Recipient address.
	 * @param array<string, mixed> $data What the email is about.
	 * @return bool True if it was handed to the mail system.
	 */
	public function send( string $key, string $to, array $data ): bool;
}
