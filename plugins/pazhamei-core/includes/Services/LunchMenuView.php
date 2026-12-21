<?php
/**
 * LunchMenuView: the data behind the Lunch menu on the signed-in Meals page.
 *
 * Reads the published menus (never drafts), the meals' names and calories,
 * and finds each day's lunch photo: the photo saved on that date's menu, else
 * the photo of the same rotation week, weekday and meal type in the weekly
 * menu, else the sample tray (a placeholder imported under the media key
 * "menu-tray"). Domain\LunchMenu does the arranging.
 *
 * Signed-in customers only: the block checks that before it calls this.
 * Never reads prices.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Services;

use Pazhamei\Domain\Dates;
use Pazhamei\Domain\LunchMenu;
use Pazhamei\Domain\MenuBoard;
use Pazhamei\Domain\MenuRotation;
use Pazhamei\Domain\MenuWeek;
use Pazhamei\Install\MediaImporter;
use Pazhamei\Repositories\MenuRepository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Lunch menu weeks with photo addresses.
 */
final class LunchMenuView {

	/** Media key of the sample tray photo. */
	public const TRAY_KEY = 'menu-tray';

	/**
	 * The weeks, ready for the page: every day has its photo address.
	 *
	 * @param string $today 'Y-m-d' (IST).
	 * @return array<int, array<string, mixed>>
	 */
	public static function weeks( string $today ): array {
		$first = MenuWeek::dates( $today, 0 )[0];
		$last  = Dates::add_days( $first, 7 * LunchMenu::MAX_WEEKS + 6 );
		$menus = MenuBoard::visible( MenuRepository::item_rows( $first, $last ) );
		if ( ! $menus ) {
			return array();
		}

		$ids = array();
		foreach ( $menus as $by_type ) {
			foreach ( $by_type as $items ) {
				$ids = array_merge( $ids, array_values( $items ) );
			}
		}
		$meals = MealCatalog::get( $ids );

		$own      = MenuRepository::menu_photos( $first, $last );
		$template = MenuRepository::template_photos();
		$rotation = MenuService::rotation_weeks();
		$anchor   = MenuService::rotation_anchor();
		$photos   = array();
		foreach ( $menus as $date => $by_type ) {
			foreach ( array_keys( $by_type ) as $type ) {
				$photos[ $date ][ $type ] = (int) ( $own[ $date ][ $type ] ?? 0 )
					?: (int) ( $template[ MenuRotation::week_for( (string) $date, $anchor, $rotation ) ][ Dates::weekday( (string) $date ) ][ $type ] ?? 0 );
			}
		}

		$tray  = self::tray_url();
		$weeks = LunchMenu::weeks( $today, $menus, $meals, $photos );
		foreach ( $weeks as $w => $week ) {
			foreach ( $week['types'] as $type => $days ) {
				foreach ( $days as $d => $day ) {
					$weeks[ $w ]['types'][ $type ][ $d ]['photo']       = self::photo_url( (int) $day['photoId'], 'large', $tray );
					$weeks[ $w ]['types'][ $type ][ $d ]['photoThumb']  = self::photo_url( (int) $day['photoId'], 'medium_large', $tray );
					$weeks[ $w ]['types'][ $type ][ $d ]['isSample']    = (int) $day['photoId'] <= 0;
					unset( $weeks[ $w ]['types'][ $type ][ $d ]['photoId'] );
				}
			}
		}
		return $weeks;
	}

	/**
	 * Address of the sample tray photo ('' if it has not been imported).
	 */
	public static function tray_url(): string {
		$id = MediaImporter::find( self::TRAY_KEY );
		return $id > 0 ? (string) wp_get_attachment_image_url( $id, 'large' ) : '';
	}

	/**
	 * Address of a lunch photo, or the fallback.
	 *
	 * @param int    $id       Attachment ID (0 = none).
	 * @param string $size     Image size name.
	 * @param string $fallback Address to use when there is no photo.
	 */
	private static function photo_url( int $id, string $size, string $fallback ): string {
		if ( $id > 0 && wp_attachment_is_image( $id ) ) {
			$url = wp_get_attachment_image_url( $id, $size );
			if ( $url ) {
				return (string) $url;
			}
		}
		return $fallback;
	}

	/**
	 * The meal types as the page's tabs: code => short label.
	 *
	 * @return array<string, string>
	 */
	public static function tabs(): array {
		return array(
			'VEG'    => 'Veg',
			'NONVEG' => 'Non-Veg',
			'MIXED'  => 'Mixed',
		);
	}
}
