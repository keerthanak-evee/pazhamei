<?php
/**
 * ManageEnquiries: the Enquiries screen of /manage.
 *
 * The enquiries from the storefront form: a list with a status filter and a
 * search (name, mobile, email, pincode, area, message), one page at a time,
 * a status and staff notes for each, and a CSV export (rate-limited, see
 * ExportLimit). Every change to a status or a note is in the change log.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Services;

use Pazhamei\Domain\Actor;
use Pazhamei\Domain\EnquiryStatus;
use Pazhamei\Domain\RuleViolation;
use Pazhamei\Export\CsvWriter;
use Pazhamei\Export\Datasets;
use Pazhamei\Repositories\EnquiryRepository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Enquiries for the admin portal.
 */
final class ManageEnquiries {

	/** Enquiries per page. */
	public const PER_PAGE = 20;

	/** Longest staff note. */
	public const NOTES_MAX = 1000;

	/** Most rows in one CSV export. */
	public const EXPORT_MAX = 20000;

	/**
	 * One page of enquiries.
	 *
	 * @param string $status Status, or '' for all.
	 * @param string $text   Search text, or ''.
	 * @param int    $page   Page from 1.
	 * @return array{rows: array<int, array<string, string|null>>, total: int, pages: int}
	 */
	public static function page( string $status, string $text, int $page ): array {
		$status = EnquiryStatus::is_valid( $status ) ? $status : '';
		$total  = EnquiryRepository::count_search( $status, $text );
		return array(
			'rows'  => EnquiryRepository::search( $status, $text, self::PER_PAGE, ( max( 1, $page ) - 1 ) * self::PER_PAGE ),
			'total' => $total,
			'pages' => max( 1, (int) ceil( $total / self::PER_PAGE ) ),
		);
	}

	/**
	 * Change an enquiry's status and notes.
	 *
	 * @param int    $id     Enquiry ID.
	 * @param string $status new, contacted, converted or closed.
	 * @param string $notes  Staff notes ('' clears them).
	 * @param Actor  $actor  The admin.
	 * @return string Confirmation.
	 * @throws RuleViolation For a bad status, a long note or a missing enquiry.
	 */
	public static function save( int $id, string $status, string $notes, Actor $actor ): string {
		if ( ! EnquiryStatus::is_valid( $status ) ) {
			throw new RuleViolation( 'invalid', 'Choose a status.' );
		}
		$notes = trim( preg_replace( '/[ \t]+/', ' ', str_replace( "\r", '', $notes ) ) ?? '' );
		if ( mb_strlen( $notes ) > self::NOTES_MAX ) {
			throw new RuleViolation( 'invalid', 'Keep the notes under ' . self::NOTES_MAX . ' characters.' );
		}
		$before = EnquiryRepository::find( $id );
		if ( ! $before ) {
			throw new RuleViolation( 'not_found', 'That enquiry does not exist.' );
		}
		EnquiryRepository::update( $id, $status, $notes );
		Engine::live()->log( 'enquiry', $id, 'enquiry_updated', array( 'status' => $before['status'], 'notes' => (string) $before['notes'] ), array( 'status' => $status, 'notes' => $notes ), $actor, (string) $before['name'] );
		return 'Enquiry #' . $id . ' saved.';
	}

	/**
	 * Every enquiry as CSV text, if this admin has not exported too often.
	 *
	 * @param int $user_id The admin.
	 * @throws RuleViolation When over the hourly limit.
	 */
	public static function export( int $user_id ): string {
		ExportLimit::take( $user_id );
		return CsvWriter::build( Datasets::enquiry_columns(), EnquiryRepository::search( '', '', self::EXPORT_MAX, 0 ) );
	}
}
