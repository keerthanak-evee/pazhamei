<?php
/**
 * LunchMenuView: the data behind the Lunch menu on the signed-in Meals page.
 *
 * Reads the weekly menu TEMPLATE (the rotation weeks), not the dated menus, so
 * the page always shows the rotation and never a date, whether or not any menu
 * is published. Each day's photo is the template's Lunch photo, else the
 * sample tray (a placeholder imported under the media key "menu-tray"). A
 * photo is marked illustrative while it is a placeholder or one of the
 * imported composites (it has a media key); a photo the owner uploads in the
 * Media Library has none.
 *
 * Signed-in customers only: the block checks that before it calls this.
 * Never reads prices.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Services;

use Pazhamei\Domain\LunchMenu;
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
	 * The rotation weeks, ready for the page: every day has its photo address.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function weeks(): array {
		$cells = MenuRepository::template_cells();
		$ids   = array_values( array_filter( array_map( static fn( array $c ): int => (int) $c['meal_id'], $cells ) ) );
		if ( ! $ids ) {
			return array();
		}
		$photos = MenuRepository::template_photos();
		$weeks  = LunchMenu::weeks( $cells, MealCatalog::get( $ids ), $photos );
		$tray   = self::tray_url();
		foreach ( $weeks as $w => $week ) {
			foreach ( $week['types'] as $type => $days ) {
				foreach ( $days as $d => $day ) {
					$id = (int) $day['photoId'];
					$weeks[ $w ]['types'][ $type ][ $d ]['photo']        = self::photo_url( $id, 'large', $tray );
					$weeks[ $w ]['types'][ $type ][ $d ]['photoThumb']   = self::photo_url( $id, 'medium_large', $tray );
					$weeks[ $w ]['types'][ $type ][ $d ]['illustrative'] = $id <= 0 || '' !== (string) get_post_meta( $id, MediaImporter::META_KEY, true );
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
