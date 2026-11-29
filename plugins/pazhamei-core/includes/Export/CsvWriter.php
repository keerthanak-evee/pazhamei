<?php
/**
 * CsvWriter: builds and streams the CSV exports.
 *
 * - The file starts with a UTF-8 BOM, so Excel shows ₹ and Tamil text correctly.
 * - Spreadsheet formulas are neutralised: a text cell that starts with
 *   = + - @ (or a tab or carriage return) gets a leading apostrophe, so a
 *   customer who typed "=HYPERLINK(...)" cannot run anything on the owner's
 *   computer. Number columns (prices, counts, IDs) are left as they are,
 *   but only when the value really is a number.
 * - stream() clears any output already started, sends the file headers and
 *   stops, so no HTML ever ends up inside the file.
 *
 * build() is plain PHP and unit-tested; stream() is the WordPress part.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Export;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CSV output.
 */
final class CsvWriter {

	/** UTF-8 byte order mark. */
	public const BOM = "\xEF\xBB\xBF";

	/** Column types. */
	public const TEXT   = 'text';
	public const NUMBER = 'number';

	/**
	 * Make a text cell safe to open in a spreadsheet.
	 *
	 * @param string $cell Text.
	 */
	public static function neutralise( string $cell ): string {
		if ( '' !== $cell && in_array( $cell[0], array( '=', '+', '-', '@', "\t", "\r" ), true ) ) {
			return "'" . $cell;
		}
		return $cell;
	}

	/**
	 * One cell, by column type.
	 *
	 * @param mixed  $value Value.
	 * @param string $type  TEXT or NUMBER.
	 */
	public static function cell( $value, string $type ): string {
		$text = null === $value ? '' : (string) $value;
		if ( self::NUMBER === $type && is_numeric( $text ) ) {
			return $text;
		}
		return self::neutralise( $text );
	}

	/**
	 * The whole file as a string.
	 *
	 * @param array<int, array{0: string, 1: string, 2: string}> $columns Each: array( key, header, type ).
	 * @param array<int, array<string, mixed>>                   $rows    Rows keyed by column key.
	 */
	public static function build( array $columns, array $rows ): string {
		$stream = fopen( 'php://memory', 'r+' );
		fputcsv( $stream, array_map( static fn( array $c ): string => $c[1], $columns ), ',', '"', '' );
		foreach ( $rows as $row ) {
			$line = array();
			foreach ( $columns as $column ) {
				$line[] = self::cell( $row[ $column[0] ] ?? '', $column[2] );
			}
			fputcsv( $stream, $line, ',', '"', '' );
		}
		rewind( $stream );
		$csv = (string) stream_get_contents( $stream );
		fclose( $stream );

		return self::BOM . $csv;
	}

	/**
	 * Send the file to the browser and stop. Call before any output.
	 *
	 * @param string                                             $filename File name, e.g. "daily-orders-2026-12-01.csv".
	 * @param array<int, array{0: string, 1: string, 2: string}> $columns  Columns.
	 * @param array<int, array<string, mixed>>                   $rows     Rows.
	 */
	public static function stream( string $filename, array $columns, array $rows ): void {
		$csv = self::build( $columns, $rows );

		while ( ob_get_level() > 0 ) {
			ob_end_clean(); // Nothing (a notice, a warning) may come before the file.
		}
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( $filename ) . '"' );
		header( 'Content-Length: ' . strlen( $csv ) );
		echo $csv; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- A CSV file, not HTML; text cells are neutralised in build().
		exit;
	}
}
