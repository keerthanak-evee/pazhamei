<?php
/**
 * AdminAction: the owner acting on a customer's behalf, with a reason.
 *
 * Two kinds:
 * - on behalf: skip, undo, pause or resume for a customer (a phone or WhatsApp
 *   request). The reason is optional but is logged when given.
 * - cutoff override: the same, past the 20:00 cutoff. A reason is required;
 *   without one the action is refused.
 *
 * The services check the cutoff themselves; this only says whether the admin
 * has asked to override it, and why.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Domain;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * An admin's reason, and whether they override the cutoff.
 */
final class AdminAction {

	public string $reason;
	public bool $overrides_cutoff;

	/**
	 * @param string $reason           Why.
	 * @param bool   $overrides_cutoff Act even after the cutoff.
	 * @throws RuleViolation When overriding the cutoff without a reason.
	 */
	private function __construct( string $reason, bool $overrides_cutoff ) {
		$this->reason           = trim( $reason );
		$this->overrides_cutoff = $overrides_cutoff;
		if ( $overrides_cutoff && '' === $this->reason ) {
			throw new RuleViolation( 'reason_required', 'Please give a reason for acting after the cutoff.' );
		}
	}

	/**
	 * An ordinary action for a customer.
	 *
	 * @param string $reason Optional note.
	 */
	public static function on_behalf( string $reason = '' ): self {
		return new self( $reason, false );
	}

	/**
	 * An action past the cutoff.
	 *
	 * @param string $reason Required.
	 * @throws RuleViolation When the reason is empty.
	 */
	public static function override_cutoff( string $reason ): self {
		return new self( $reason, true );
	}

	/**
	 * Text for the change log's reason column.
	 *
	 * @param string $what What was done, e.g. "Skip 2026-12-01".
	 * @param bool   $used True if the cutoff override was really needed.
	 */
	public function log_text( string $what, bool $used ): string {
		$text = $what;
		if ( $used ) {
			$text .= ' (cutoff override)';
		}
		return '' === $this->reason ? $text : $text . ': ' . $this->reason;
	}
}
