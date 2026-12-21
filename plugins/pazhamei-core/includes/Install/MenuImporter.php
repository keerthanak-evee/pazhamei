<?php
/**
 * MenuImporter: loads the owner's real 12-week lunch menu (from the prototype
 * design/menu-plan-page) into the weekly menu template. Run by
 * `wp pz import-menu --dir=<folder>`.
 *
 * The folder holds menu-data.json (rotation week x weekday x meal type x the
 * five tray compartments, dish names and calories exactly as written in the
 * prototype), photos/<type>-w<week>-d<day>.webp (each day's tray) and the
 * 12-week PDF. The import:
 * - creates each dish once as a Meal (never a duplicate: a dish already in
 *   Meals with the same name and plate slot is reused, its calories set to the
 *   prototype's value and the meal types it is used for added);
 * - fills template weeks 1 to 4 with those dishes and each day's photo;
 * - puts the PDF in the Media Library and in Settings (Menu PDF);
 * - sets the rotation to 4 weeks, week 1 starting on the given Monday;
 * - makes DRAFT menus for the next two weeks. It never publishes anything.
 * Safe to run again: nothing is duplicated.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Install;

use Pazhamei\Admin\MealPostType;
use Pazhamei\Domain\Actor;
use Pazhamei\Domain\Dates;
use Pazhamei\Domain\Plans;
use Pazhamei\Services\Engine;
use Pazhamei\Services\MenuService;
use Pazhamei\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Imports the real menu.
 */
final class MenuImporter {

	/** Media key of the 12-week PDF. */
	public const PDF_KEY = 'menu-pdf-12-week';

	/**
	 * Run the import.
	 *
	 * @param string $dir    Folder with menu-data.json, photos/ and the PDF.
	 * @param string $anchor Monday that starts rotation week 1 ('' = the next Monday after today).
	 * @param bool   $dry    True to report what would happen and change nothing.
	 * @return array<int, array{type: string, text: string}> Report lines (created | updated | exists | warning | info).
	 */
	public static function run( string $dir, string $anchor = '', bool $dry = false ): array {
		$report = array();
		$file   = rtrim( $dir, '/\\' ) . '/menu-data.json';
		$data   = is_readable( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null;
		if ( ! is_array( $data ) || empty( $data['days'] ) ) {
			return array( self::line( 'warning', "No readable menu-data.json in {$dir}." ) );
		}
		$engine = Engine::live();
		if ( '' === $anchor ) {
			$anchor = Dates::add_days( \Pazhamei\Domain\MenuRotation::monday( $engine->today() ), 7 );
		}
		if ( ! Dates::is_valid( $anchor ) || 1 !== Dates::weekday( $anchor ) ) {
			return array( self::line( 'warning', "The rotation start {$anchor} must be a Monday (Y-m-d)." ) );
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		// 1. Dishes: one Meal per plate slot + name, with every meal type it is used for.
		$types = array();
		$kcal  = array();
		foreach ( $data['days'] as $day ) {
			foreach ( $day['dishes'] as $dish ) {
				$key           = self::key( (string) $dish['slot'], (string) $dish['name'] );
				$types[ $key ][ (string) $day['type'] ] = true;
				$kcal[ $key ]  = (int) $dish['kcal'];
			}
		}
		$existing = self::existing_meals();
		$meal_ids = array();
		$made     = 0;
		$reused   = 0;
		$changed  = 0;
		foreach ( $data['days'] as $day ) {
			foreach ( $day['dishes'] as $dish ) {
				$key = self::key( (string) $dish['slot'], (string) $dish['name'] );
				if ( isset( $meal_ids[ $key ] ) ) {
					continue;
				}
				if ( isset( $existing[ $key ] ) ) {
					$id = $existing[ $key ];
					++$reused;
					$have = array_map( 'strval', (array) get_post_meta( $id, '_pz_meal_types', true ) );
					$want = array_values( array_unique( array_merge( $have, array_keys( $types[ $key ] ) ) ) );
					if ( ! $dry && ( $want !== $have || (int) get_post_meta( $id, '_pz_kcal', true ) !== $kcal[ $key ] ) ) {
						update_post_meta( $id, '_pz_meal_types', $want );
						update_post_meta( $id, '_pz_kcal', $kcal[ $key ] );
						++$changed;
					}
				} else {
					++$made;
					$id = 0;
					if ( ! $dry ) {
						$id = (int) wp_insert_post(
							array(
								'post_type'   => MealPostType::TYPE,
								'post_status' => 'publish',
								'post_title'  => (string) $dish['name'],
							)
						);
						update_post_meta( $id, '_pz_slot', (string) $dish['slot'] );
						update_post_meta( $id, '_pz_meal_types', array_keys( $types[ $key ] ) );
						update_post_meta( $id, '_pz_kcal', $kcal[ $key ] );
						update_post_meta( $id, '_pz_source', 'prototype-menu-2026-12' );
					}
				}
				$meal_ids[ $key ] = $id;
			}
		}
		$report[] = self::line( 'created', "Dishes: {$made} created, {$reused} already in Meals ({$changed} of those updated with calories or meal types)." );

		// 2. Photos: one per template day and meal type.
		$photos   = array();
		$imported = 0;
		$kept     = 0;
		$missing  = array();
		foreach ( $data['days'] as $day ) {
			$name = strtolower( (string) $day['type'] );
			$path = rtrim( $dir, '/\\' ) . "/photos/{$name}-w{$day['week']}-d{$day['weekday']}.webp";
			$key  = "lunch-{$name}-w{$day['week']}-d{$day['weekday']}";
			$id   = MediaImporter::find( $key );
			if ( $id > 0 ) {
				++$kept;
			} elseif ( ! file_exists( $path ) ) {
				$missing[] = $key;
			} elseif ( ! $dry ) {
				$alt = sprintf( '%s lunch, week %d, %s: %s', Plans::MEAL_TYPES[ $day['type'] ] ?? $day['type'], $day['week'], self::day_name( (int) $day['weekday'] ), implode( ', ', array_column( $day['dishes'], 'name' ) ) );
				$id  = MediaImporter::import( $key, $path, $alt );
				if ( is_wp_error( $id ) ) {
					$report[] = self::line( 'warning', "Photo {$key}: " . $id->get_error_message() );
					$id       = 0;
				} else {
					++$imported;
				}
			} else {
				++$imported;
			}
			if ( $id > 0 ) {
				$photos[ (int) $day['week'] ][ (int) $day['weekday'] ][ (string) $day['type'] ] = (int) $id;
			}
		}
		$report[] = self::line( 'created', "Photos: {$imported} imported, {$kept} already in the Media Library." );
		foreach ( $missing as $key ) {
			$report[] = self::line( 'warning', "No photo file for {$key}." );
		}

		// 3. PDF.
		$pdf = MediaImporter::find( self::PDF_KEY );
		if ( $pdf <= 0 ) {
			$source = rtrim( $dir, '/\\' ) . '/Pazhamei_12-Week_Lunch_Menu.pdf';
			if ( ! file_exists( $source ) ) {
				$report[] = self::line( 'warning', 'The 12-week PDF is not in the folder; Menu PDF left as it was.' );
			} elseif ( ! $dry ) {
				$temp = wp_tempnam( 'pazhamei-menu-pdf' );
				copy( $source, $temp );
				$pdf = media_handle_sideload( array( 'name' => 'Pazhamei_12-Week_Lunch_Menu.pdf', 'tmp_name' => $temp ), 0, 'Pazhamei 12-week lunch menu' );
				if ( is_wp_error( $pdf ) ) {
					$report[] = self::line( 'warning', 'PDF: ' . $pdf->get_error_message() );
					$pdf      = 0;
				} else {
					update_post_meta( (int) $pdf, MediaImporter::META_KEY, self::PDF_KEY );
				}
			}
		}
		if ( $pdf > 0 && ! $dry ) {
			Settings::set( 'menu_pdf_id', (int) $pdf );
		}
		$report[] = self::line( 'updated', 'Menu PDF setting: ' . ( $pdf > 0 ? "attachment {$pdf}" : ( $dry ? 'would be set' : 'not set' ) ) . '.' );

		if ( $dry ) {
			return array_merge( $report, array( self::line( 'info', "Dry run: nothing changed. Rotation would be 4 weeks, week 1 starting {$anchor}." ) ) );
		}

		// 4. Weekly menu template, weeks 1 to 4.
		$service = $engine->menus();
		$actor   = Actor::cli( get_current_user_id() );
		$grid    = array();
		foreach ( $data['days'] as $day ) {
			foreach ( $day['dishes'] as $dish ) {
				$grid[ (int) $day['week'] ][ (int) $day['weekday'] ][ (string) $day['type'] ][ (string) $dish['slot'] ] = $meal_ids[ self::key( (string) $dish['slot'], (string) $dish['name'] ) ];
			}
		}
		$cells = 0;
		foreach ( $grid as $week => $week_grid ) {
			$cells += $service->save_template_week( (int) $week, $week_grid, $actor, $photos[ $week ] ?? array() );
		}
		$report[] = self::line( 'updated', "Weekly menu: {$cells} dishes placed in rotation weeks 1 to 4 (anything that was in those weeks is replaced)." );

		// 5. Rotation and drafts.
		Settings::set( 'menu_rotation_weeks', 4 );
		Settings::set( 'menu_rotation_anchor', $anchor );
		$drafts   = $service->generate_drafts( $actor );
		$report[] = self::line( 'updated', "Rotation: 4 weeks, week 1 starts {$anchor}. {$drafts} draft menus made for the next two weeks; none published." );

		return $report;
	}

	/**
	 * Existing meals: "slot|name" => post ID.
	 *
	 * @return array<string, int>
	 */
	private static function existing_meals(): array {
		$out = array();
		foreach ( get_posts( array( 'post_type' => MealPostType::TYPE, 'post_status' => array( 'publish', 'draft', 'private' ), 'posts_per_page' => -1 ) ) as $post ) {
			$out[ self::key( (string) get_post_meta( $post->ID, '_pz_slot', true ), $post->post_title ) ] = (int) $post->ID;
		}
		return $out;
	}

	/**
	 * Identity of a dish: plate slot and name (case and spacing ignored).
	 *
	 * @param string $slot Plate slot.
	 * @param string $name Dish name.
	 */
	private static function key( string $slot, string $name ): string {
		return $slot . '|' . strtolower( trim( preg_replace( '/\s+/', ' ', $name ) ?? '' ) );
	}

	/**
	 * Weekday name from 1 (Monday) to 6.
	 *
	 * @param int $weekday 1 to 6.
	 */
	private static function day_name( int $weekday ): string {
		return array( 1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday' )[ $weekday ] ?? '';
	}

	/**
	 * One report line.
	 *
	 * @param string $type created | updated | exists | warning | info.
	 * @param string $text Message.
	 * @return array{type: string, text: string}
	 */
	private static function line( string $type, string $text ): array {
		return array(
			'type' => $type,
			'text' => $text,
		);
	}
}
