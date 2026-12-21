<?php
/**
 * ManageSettings: the Settings screen of /manage.
 *
 * Three groups, each saved on its own so one form never overwrites another's
 * values: operations (cut-off time, Store open, Auto-mark delivered, reminder
 * numbers), contact details (phone, WhatsApp, support email and hours,
 * delivery window, social links, FSSAI, grievance officer, Google Maps link)
 * and sharing and story (link-preview description and image, the Kitchen
 * story card). Holidays are added and removed here too, through the same
 * HolidayService the wp-admin screen used. Every save is written to the
 * change log with the old and new values.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Services;

use Pazhamei\Domain\Actor;
use Pazhamei\Domain\OperationsInput;
use Pazhamei\Domain\RuleViolation;
use Pazhamei\Domain\SiteInfo;
use Pazhamei\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings saves for the admin portal.
 */
final class ManageSettings {

	/** The groups save() understands. */
	public const GROUPS = array( 'operations', 'contact', 'sharing' );

	/** Contact keys where typed text that SiteInfo cannot use is an error (empty hides the item). */
	private const CONTACT_CHECKED = array( 'support_email', 'phone', 'whatsapp', 'support_hours', 'fssai', 'instagram_url', 'facebook_url', 'maps_url', 'grievance_name', 'grievance_designation', 'grievance_email' );

	/**
	 * Check and save one group.
	 *
	 * @param string               $group One of GROUPS.
	 * @param array<string, mixed> $in    The form's fields.
	 * @param Actor                $actor The admin.
	 * @return string Confirmation.
	 * @throws RuleViolation When a value is wrong (nothing is saved).
	 */
	public static function save( string $group, array $in, Actor $actor ): string {
		switch ( $group ) {
			case 'operations':
				$values = self::operations( $in );
				break;
			case 'contact':
				$values = self::contact( $in );
				break;
			case 'sharing':
				$values = self::sharing( $in );
				break;
			default:
				throw new RuleViolation( 'unknown_action', 'Unknown action.' );
		}
		$before = array();
		foreach ( array_keys( $values ) as $key ) {
			$before[ $key ] = Settings::get( $key );
		}
		foreach ( $values as $key => $value ) {
			Settings::set( $key, $value );
		}
		Engine::live()->log( 'setting', 0, 'settings_' . $group . '_saved', $before, $values, $actor, ucfirst( $group ) . ' settings' );
		return 'Saved.' . ( 'operations' === $group && ( $before['store_open'] ?? null ) !== $values['store_open'] ? ' Store is now ' . ( $values['store_open'] ? 'open: customers can buy plans.' : 'closed.' ) : '' );
	}

	/**
	 * The operating settings.
	 *
	 * @param array<string, mixed> $in Fields.
	 * @return array<string, mixed>
	 * @throws RuleViolation When invalid.
	 */
	private static function operations( array $in ): array {
		$checked = OperationsInput::check( $in );
		if ( $checked['errors'] ) {
			throw new RuleViolation( 'invalid', 'Nothing was saved. ' . implode( ' ', array_values( $checked['errors'] ) ) );
		}
		return $checked['values'];
	}

	/**
	 * The contact details, cleaned and checked by SiteInfo.
	 *
	 * @param array<string, mixed> $in Fields.
	 * @return array<string, string>
	 * @throws RuleViolation When a value cannot be used.
	 */
	private static function contact( array $in ): array {
		$typed = array();
		foreach ( SiteInfo::KEYS as $key ) {
			if ( 'share_description' !== $key ) {
				$typed[ $key ] = sanitize_text_field( (string) ( $in[ $key ] ?? '' ) );
			}
		}
		$typed['support_email']    = sanitize_email( $typed['support_email'] );
		$typed['grievance_email']  = sanitize_email( $typed['grievance_email'] );
		foreach ( array( 'instagram_url', 'facebook_url', 'maps_url' ) as $key ) {
			$typed[ $key ] = esc_url_raw( $typed[ $key ], array( 'https', 'http' ) );
		}
		$clean = SiteInfo::from( $typed );
		foreach ( self::CONTACT_CHECKED as $key ) {
			$bad = 'support_email' === $key
				? '' !== $typed[ $key ] && strtolower( $typed[ $key ] ) !== $clean[ $key ] // A bad support email would silently become the default.
				: '' !== $typed[ $key ] && '' === $clean[ $key ];
			if ( $bad ) {
				throw new RuleViolation( 'invalid', 'Nothing was saved. "' . $typed[ $key ] . '" doesn\'t look right. Phone numbers need 10 digits (or +91 and 10 digits); WhatsApp takes a number or a https://wa.me/... link; other links must start with https://; emails must be valid; text at most 100 characters.' );
			}
		}
		return $typed; // What was typed is stored; an empty box shows the built-in default or hides the item (SiteInfo).
	}

	/**
	 * Link-preview description and image, and the Kitchen story card.
	 *
	 * @param array<string, mixed> $in Fields.
	 * @return array<string, mixed>
	 * @throws RuleViolation When an image is not an image.
	 */
	private static function sharing( array $in ): array {
		$share = absint( $in['share_image_id'] ?? 0 );
		$story = absint( $in['story_image_id'] ?? 0 );
		if ( ( $share && ! wp_attachment_is_image( $share ) ) || ( $story && ! wp_attachment_is_image( $story ) ) ) {
			throw new RuleViolation( 'invalid', 'Nothing was saved. The pictures must be images.' );
		}
		return array(
			'share_description' => mb_substr( sanitize_text_field( (string) ( $in['share_description'] ?? '' ) ), 0, 300 ),
			'share_image_id'    => $share,
			'story_title'       => mb_substr( sanitize_text_field( (string) ( $in['story_title'] ?? '' ) ), 0, 80 ),
			'story_text'        => mb_substr( sanitize_text_field( (string) ( $in['story_text'] ?? '' ) ), 0, 160 ),
			'story_link'        => esc_url_raw( (string) ( $in['story_link'] ?? '' ), array( 'https', 'http' ) ),
			'story_image_id'    => $story,
		);
	}

	/**
	 * Add a holiday (end dates move and customers are emailed).
	 *
	 * @param string $date           Y-m-d.
	 * @param string $label          Name.
	 * @param bool   $confirm_locked The admin confirmed that a locked day will be cancelled.
	 * @param Actor  $actor          The admin.
	 * @return string Confirmation.
	 * @throws RuleViolation When refused.
	 */
	public static function add_holiday( string $date, string $label, bool $confirm_locked, Actor $actor ): string {
		Engine::live()->holidays()->add( $date, sanitize_text_field( $label ), $actor, $confirm_locked );
		return 'Holiday saved. End dates were recalculated and customers are being emailed.';
	}

	/**
	 * Remove a holiday.
	 *
	 * @param string $date  Y-m-d.
	 * @param Actor  $actor The admin.
	 * @return string Confirmation.
	 * @throws RuleViolation When refused.
	 */
	public static function remove_holiday( string $date, Actor $actor ): string {
		Engine::live()->holidays()->remove( $date, $actor );
		return 'Holiday removed.';
	}
}
