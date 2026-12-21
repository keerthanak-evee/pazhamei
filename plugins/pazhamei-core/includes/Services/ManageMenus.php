<?php
/**
 * ManageMenus: the Menus screens of /manage.
 *
 * One entry point, run(), for every change on the Menus screen: generate
 * drafts, publish or unpublish a day or a week, edit a dated menu, save a
 * rotation week, copy a week, replace a meal, save a dish, and save the menu
 * settings (rotation weeks and start, Menu PDF, Serving sizes). The menu
 * rules stay in MenuService (and Domain\MenuRotation, MealSwap, MenuDrafts);
 * this class turns the form's flat fields into what that service takes, and
 * writes dishes and settings, which had no service before.
 *
 * It also finds the gaps to highlight (dishes with no allergens or calories,
 * dated menus whose photo is still a placeholder) and saves uploaded photos.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Services;

use Pazhamei\Admin\MealPostType;
use Pazhamei\Cron\JobStatus;
use Pazhamei\Cron\Scheduler;
use Pazhamei\Domain\Actor;
use Pazhamei\Domain\Dates;
use Pazhamei\Domain\MealInput;
use Pazhamei\Domain\MealSlots;
use Pazhamei\Domain\MenuRotation;
use Pazhamei\Domain\MenuSettingsInput;
use Pazhamei\Domain\Plans;
use Pazhamei\Domain\RuleViolation;
use Pazhamei\Install\MediaImporter;
use Pazhamei\Repositories\AllergenRepository;
use Pazhamei\Repositories\MenuRepository;
use Pazhamei\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Menu actions and gaps for the admin portal.
 */
final class ManageMenus {

	/** Every action name run() understands. */
	public const OPS = array( 'generate', 'publish', 'unpublish', 'save_day', 'save_template', 'copy_week', 'swap', 'save_meal', 'settings' );

	/** Largest photo or PDF accepted, in bytes. */
	public const MAX_UPLOAD = 8 * 1024 * 1024;

	/**
	 * Do one action and say what happened.
	 *
	 * @param string               $op    One of OPS.
	 * @param array<string, mixed> $in    The form's fields.
	 * @param Actor                $actor The admin.
	 * @return string Confirmation.
	 * @throws RuleViolation When the action is refused.
	 */
	public static function run( string $op, array $in, Actor $actor ): string {
		$engine = Engine::live();
		$menus  = $engine->menus();

		switch ( $op ) {
			case 'generate':
				$made = $menus->generate_drafts( $actor );
				JobStatus::record( Scheduler::DRAFTS_HOOK, true, $made . ' draft(s), by hand' );
				return 0 === $made ? 'Nothing new: every day of the next two weeks already has a menu, or the rotation is empty.' : $made . ' draft menu(s) made from the rotation. Check them, then publish.';

			case 'publish':
			case 'unpublish':
				$ids     = self::menu_ids( $in );
				$changed = 'publish' === $op ? $menus->publish( $ids, $actor ) : $menus->unpublish( $ids, $actor );
				return $changed . ' menu(s) ' . ( 'publish' === $op ? 'published: customers can see them.' : 'unpublished: customers see "Menu coming soon".' );

			case 'save_day':
				$date  = (string) ( $in['date'] ?? '' );
				$type  = (string) ( $in['meal_type'] ?? '' );
				$items = array();
				foreach ( array_keys( MealSlots::ALL ) as $slot ) {
					$items[ $slot ] = (int) ( $in[ 'slot_' . $slot ] ?? 0 );
				}
				$photo = array_key_exists( 'photo_id', $in ) ? (int) $in['photo_id'] : null;
				$id    = $menus->save_day( $date, $type, $items, $actor, $photo );
				if ( ! empty( $in['publish'] ) ) {
					$menus->publish( array( $id ), $actor );
				}
				return 'Saved the ' . strtolower( Plans::MEAL_TYPES[ $type ] ?? '' ) . ' menu for ' . Dates::weekday_name( $date ) . ' ' . Dates::display( $date ) . ( ! empty( $in['publish'] ) ? ' and published it.' : '.' );

			case 'save_template':
				$week = MenuRotation::clamp_weeks( $in['week'] ?? 1 );
				$grid = array();
				$pics = array();
				foreach ( range( 1, 6 ) as $weekday ) {
					foreach ( array_keys( Plans::MEAL_TYPES ) as $type ) {
						foreach ( array_keys( MealSlots::ALL ) as $slot ) {
							$grid[ $weekday ][ $type ][ $slot ] = (int) ( $in[ 'cell_' . $weekday . '_' . $type . '_' . $slot ] ?? 0 );
						}
						$pics[ $weekday ][ $type ] = (int) ( $in[ 'photo_' . $weekday . '_' . $type ] ?? 0 );
					}
				}
				$saved = $menus->save_template_week( $week, $grid, $actor, $pics );
				return 'Rotation week ' . $week . ' saved (' . $saved . ' dishes). New drafts will use it; existing menus are unchanged.';

			case 'copy_week':
				$from  = (int) ( $in['from'] ?? 0 );
				$to    = (int) ( $in['to'] ?? 0 );
				$count = $menus->copy_template_week( $from, $to, $actor );
				return 'Copied week ' . $from . ' to week ' . $to . ' (' . $count . ' dishes). Week ' . $to . '\'s old dishes were replaced.';

			case 'swap':
				$changed = $menus->swap( (int) ( $in['meal_id'] ?? 0 ), (int) ( $in['replacement_id'] ?? 0 ), array_map( 'intval', (array) ( $in['menus'] ?? array() ) ), $actor );
				return $changed . ' menu(s) changed. Published ones show the new dish to customers straight away.';

			case 'save_meal':
				return self::save_meal( $in, $actor );

			case 'settings':
				return self::save_settings( $in, $actor );
		}
		throw new RuleViolation( 'unknown_action', 'Unknown action.' );
	}

	/**
	 * The menus an action works on: one menu (menu_id) or a whole week (week = its Monday).
	 *
	 * @param array<string, mixed> $in The form's fields.
	 * @return int[]
	 * @throws RuleViolation When neither is given.
	 */
	private static function menu_ids( array $in ): array {
		if ( ! empty( $in['menu_id'] ) ) {
			return array( (int) $in['menu_id'] );
		}
		$monday = (string) ( $in['week'] ?? '' );
		if ( Dates::is_valid( $monday ) ) {
			return array_keys( MenuRepository::menus_between( $monday, Dates::add_days( $monday, 5 ) ) );
		}
		throw new RuleViolation( 'menu', 'Choose a menu or a week.' );
	}

	/**
	 * Create or edit a dish (a `pz_meal` post).
	 *
	 * @param array<string, mixed> $in    id (0 = new) and the MealInput fields, photo_id.
	 * @param Actor                $actor The admin.
	 * @return string Confirmation.
	 * @throws RuleViolation When a field is wrong or the dish does not exist.
	 */
	public static function save_meal( array $in, Actor $actor ): string {
		$checked = MealInput::check( $in, array_keys( AllergenRepository::all() ) );
		if ( $checked['errors'] ) {
			throw new RuleViolation( 'invalid', 'Nothing was saved. ' . implode( ' ', array_values( $checked['errors'] ) ) );
		}
		$v     = $checked['values'];
		$id    = (int) ( $in['id'] ?? 0 );
		$photo = (int) ( $in['photo_id'] ?? 0 );
		if ( $photo > 0 && ! wp_attachment_is_image( $photo ) ) {
			throw new RuleViolation( 'invalid', 'The photo must be an image.' );
		}
		if ( $id > 0 && MealPostType::TYPE !== get_post_type( $id ) ) {
			throw new RuleViolation( 'not_found', 'That dish does not exist.' );
		}

		$before = $id > 0 ? self::dish_snapshot( $id ) : null;
		$saved  = wp_insert_post(
			array(
				'ID'           => $id,
				'post_type'    => MealPostType::TYPE,
				'post_status'  => 'publish',
				'post_title'   => $v['name'],
				'post_excerpt' => $v['description'],
			),
			true
		);
		if ( is_wp_error( $saved ) ) {
			throw new RuleViolation( 'invalid', 'The dish could not be saved.' );
		}
		$id = (int) $saved;
		update_post_meta( $id, '_pz_slot', $v['slot'] );
		update_post_meta( $id, '_pz_meal_types', $v['meal_types'] );
		update_post_meta( $id, '_pz_contains', $v['contains'] );
		update_post_meta( $id, '_pz_unavailable', $v['unavailable'] ? 1 : 0 );
		foreach ( MealInput::NUTRITION as $field => $meta ) {
			if ( null === $v['nutrition'][ $field ] ) {
				delete_post_meta( $id, $meta );
			} else {
				update_post_meta( $id, $meta, $v['nutrition'][ $field ] );
			}
		}
		if ( $photo > 0 ) {
			set_post_thumbnail( $id, $photo );
		} else {
			delete_post_thumbnail( $id );
		}

		Engine::live()->log( 'meal', $id, null === $before ? 'meal_created' : 'meal_changed', $before, self::dish_snapshot( $id ), $actor, $v['name'] );
		return 'Dish "' . $v['name'] . '" ' . ( null === $before ? 'added.' : 'saved.' );
	}

	/**
	 * The fields of a dish for the change log.
	 *
	 * @param int $id Dish.
	 * @return array<string, mixed>
	 */
	private static function dish_snapshot( int $id ): array {
		$out = array(
			'name'        => get_the_title( $id ),
			'slot'        => (string) get_post_meta( $id, '_pz_slot', true ),
			'types'       => (array) get_post_meta( $id, '_pz_meal_types', true ),
			'contains'    => (array) get_post_meta( $id, '_pz_contains', true ),
			'unavailable' => (bool) get_post_meta( $id, '_pz_unavailable', true ),
			'photo'       => (int) get_post_thumbnail_id( $id ),
		);
		foreach ( MealInput::NUTRITION as $field => $meta ) {
			$out[ $field ] = (string) get_post_meta( $id, $meta, true );
		}
		return $out;
	}

	/**
	 * Save the rotation weeks and start, the Menu PDF and the Serving sizes text.
	 *
	 * @param array<string, mixed> $in    weeks, anchor, serving_sizes, menu_pdf_id.
	 * @param Actor                $actor The admin.
	 * @return string Confirmation.
	 * @throws RuleViolation When a field is wrong.
	 */
	public static function save_settings( array $in, Actor $actor ): string {
		$checked = MenuSettingsInput::check( $in );
		$pdf     = (int) ( $in['menu_pdf_id'] ?? 0 );
		if ( $pdf > 0 && 'application/pdf' !== get_post_mime_type( $pdf ) ) {
			$checked['errors']['menu_pdf_id'] = 'The Menu PDF must be a PDF file.';
		}
		if ( $checked['errors'] ) {
			throw new RuleViolation( 'invalid', 'Nothing was saved. ' . implode( ' ', array_values( $checked['errors'] ) ) );
		}
		$before = array(
			'weeks'         => MenuService::rotation_weeks(),
			'anchor'        => MenuService::rotation_anchor(),
			'menu_pdf_id'   => (int) Settings::get( 'menu_pdf_id' ),
			'serving_sizes' => (string) Settings::get( 'serving_sizes' ),
		);
		Settings::set( 'menu_rotation_weeks', $checked['weeks'] );
		Settings::set( 'menu_rotation_anchor', $checked['anchor'] );
		Settings::set( 'serving_sizes', $checked['serving_sizes'] );
		Settings::set( 'menu_pdf_id', $pdf );
		Engine::live()->log( 'setting', 0, 'menu_settings_saved', $before, array( 'weeks' => $checked['weeks'], 'anchor' => $checked['anchor'], 'menu_pdf_id' => $pdf, 'serving_sizes' => $checked['serving_sizes'] ), $actor, 'Menu settings' );
		return 'Menu settings saved.';
	}

	/**
	 * What is missing: dishes with no allergens or no calories, and dated menus in
	 * the next two weeks whose lunch photo is still a placeholder.
	 *
	 * @param Engine $engine Engine.
	 * @return array{dishes: array<int, array{id: int, name: string, missing: string[]}>, days: array<int, array{menu_id: int, date: string, meal_type: string}>}
	 */
	public static function gaps( Engine $engine ): array {
		$dishes = array();
		foreach ( MealCatalog::all() as $meal ) {
			$missing = array();
			if ( ! $meal['contains'] ) {
				$missing[] = 'allergens';
			}
			if ( $meal['kcal'] <= 0 ) {
				$missing[] = 'calories';
			}
			if ( $missing ) {
				$dishes[] = array( 'id' => $meal['id'], 'name' => $meal['name'], 'missing' => $missing );
			}
		}

		$first     = MenuRotation::monday( $engine->today() );
		$templates = MenuRepository::template_photos();
		$weeks     = MenuService::rotation_weeks();
		$anchor    = MenuService::rotation_anchor();
		$days      = array();
		foreach ( MenuRepository::menus_between( $first, Dates::add_days( $first, 13 ) ) as $menu ) {
			$photo = (int) $menu['photo_id'];
			if ( $photo <= 0 ) {
				$week  = MenuRotation::week_for( $menu['menu_date'], $anchor, $weeks );
				$photo = (int) ( $templates[ $week ][ Dates::weekday( $menu['menu_date'] ) ][ $menu['meal_type'] ] ?? 0 );
			}
			if ( ! self::is_real_photo( $photo ) ) {
				$days[] = array( 'menu_id' => (int) $menu['id'], 'date' => $menu['menu_date'], 'meal_type' => $menu['meal_type'] );
			}
		}
		return array( 'dishes' => $dishes, 'days' => $days );
	}

	/**
	 * Is this a real photo? No photo, and the imported sample or composite pictures, are not.
	 *
	 * @param int $photo_id Attachment ID (0 = none).
	 */
	public static function is_real_photo( int $photo_id ): bool {
		return $photo_id > 0 && '' === (string) get_post_meta( $photo_id, MediaImporter::META_KEY, true );
	}

	/**
	 * Save an uploaded photo or PDF in the Media Library.
	 *
	 * @param array<string, mixed> $file The $_FILES entry named "file".
	 * @param string               $kind 'image' (JPG, PNG or WebP) or 'pdf'.
	 * @return array{id: int, url: string, name: string}
	 * @throws RuleViolation When the file is missing, too big or the wrong type.
	 */
	public static function upload( array $file, string $kind ): array {
		if ( empty( $file['tmp_name'] ) || UPLOAD_ERR_OK !== (int) ( $file['error'] ?? UPLOAD_ERR_NO_FILE ) || ! is_uploaded_file( (string) $file['tmp_name'] ) ) {
			throw new RuleViolation( 'upload', 'The file did not upload. Please try again.' );
		}
		if ( (int) $file['size'] > self::MAX_UPLOAD ) {
			throw new RuleViolation( 'upload', 'That file is too big (at most 8 MB).' );
		}
		$mimes = 'pdf' === $kind
			? array( 'pdf' => 'application/pdf' )
			: array( 'jpg|jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp' );
		$check = wp_check_filetype_and_ext( (string) $file['tmp_name'], (string) $file['name'], $mimes );
		if ( empty( $check['type'] ) || ! in_array( $check['type'], $mimes, true ) ) {
			throw new RuleViolation( 'upload', 'pdf' === $kind ? 'Please choose a PDF file.' : 'Please choose a JPG, PNG or WebP picture.' );
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		$id = media_handle_upload( 'file', 0, array(), array( 'test_form' => false, 'mimes' => $mimes ) );
		if ( is_wp_error( $id ) ) {
			throw new RuleViolation( 'upload', 'The file could not be saved: ' . $id->get_error_message() );
		}
		return array(
			'id'   => (int) $id,
			'url'  => 'pdf' === $kind ? (string) wp_get_attachment_url( (int) $id ) : (string) wp_get_attachment_image_url( (int) $id, 'thumbnail' ),
			'name' => basename( (string) get_attached_file( (int) $id ) ),
		);
	}
}
