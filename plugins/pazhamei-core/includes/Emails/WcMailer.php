<?php
/**
 * WcMailer: sends our emails through WooCommerce's email system.
 *
 * Every send goes through wp_mail(), so the global MailGuard covers it.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Emails;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The live Mailer.
 */
final class WcMailer implements Mailer {

	/** {@inheritDoc} */
	public function send( string $key, string $to, array $data ): bool {
		if ( ! function_exists( 'WC' ) ) {
			return false;
		}
		$emails = WC()->mailer()->get_emails();
		$email  = $emails[ PazhameiEmail::PREFIX . $key ] ?? null;
		return $email instanceof PazhameiEmail ? $email->deliver( $to, $data ) : false;
	}
}
