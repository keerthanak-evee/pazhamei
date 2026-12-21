<?php
/**
 * MenuRepository: SQL for the weekly template (wp_pz_menu_templates) and the
 * dated menus (wp_pz_menus, wp_pz_menu_items).
 *
 * - Template: one meal per cell (rotation week × weekday × meal type × slot).
 * - Dated menu: one row per date and meal type (draft or published), with
 *   one item per plate slot.
 * Rules live in Domain\MenuDrafts, Domain\MenuBoard and Domain\MealSwap;
 * Services\MenuService calls this class and writes the change log.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Repositories;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Menus in MySQL.
 */
final class MenuRepository {

	/* ---------- Weekly template ---------- */

	/**
	 * Every template cell, or one rotation week's cells.
	 *
	 * @param int $week Rotation week, or 0 for all.
	 * @return array<int, array<string, mixed>> rotation_week, weekday, meal_type, slot, meal_id.
	 */
	public static function template_cells( int $week = 0 ): array {
		$rows = Db::results(
			Db::wpdb()->prepare(
				'SELECT rotation_week, weekday, meal_type, slot, meal_id FROM %i WHERE (%d = 0 OR rotation_week = %d) ORDER BY rotation_week, weekday, meal_type, slot',
				Db::table( 'menu_templates' ),
				$week,
				$week
			)
		);
		return array_map(
			static fn( array $r ) => array(
				'rotation_week' => (int) $r['rotation_week'],
				'weekday'       => (int) $r['weekday'],
				'meal_type'     => (string) $r['meal_type'],
				'slot'          => (string) $r['slot'],
				'meal_id'       => (int) $r['meal_id'],
			),
			$rows
		);
	}

	/**
	 * Replace one rotation week's cells.
	 *
	 * @param int                              $week  Rotation week.
	 * @param array<int, array<string, mixed>> $cells weekday, meal_type, slot, meal_id.
	 */
	public static function replace_template_week( int $week, array $cells ): void {
		( new WpdbTransaction() )->run(
			static function () use ( $week, $cells ) {
				Db::query( Db::wpdb()->prepare( 'DELETE FROM %i WHERE rotation_week = %d', Db::table( 'menu_templates' ), $week ) );
				foreach ( $cells as $cell ) {
					Db::insert(
						Db::table( 'menu_templates' ),
						array(
							'rotation_week' => $week,
							'weekday'       => (int) $cell['weekday'],
							'meal_type'     => (string) $cell['meal_type'],
							'slot'          => (string) $cell['slot'],
							'meal_id'       => (int) $cell['meal_id'],
							'sort_order'    => 0,
						)
					);
				}
			}
		);
	}

	/**
	 * The template's lunch photos: rotation week => weekday => meal type => attachment ID.
	 *
	 * @return array<int, array<int, array<string, int>>>
	 */
	public static function template_photos(): array {
		$out = array();
		foreach ( Db::results( Db::wpdb()->prepare( 'SELECT rotation_week, weekday, meal_type, photo_id FROM %i', Db::table( 'menu_template_photos' ) ) ) as $r ) {
			$out[ (int) $r['rotation_week'] ][ (int) $r['weekday'] ][ (string) $r['meal_type'] ] = (int) $r['photo_id'];
		}
		return $out;
	}

	/**
	 * Replace one rotation week's lunch photos.
	 *
	 * @param int                                 $week   Rotation week.
	 * @param array<int, array<string, int>>      $photos weekday => meal type => attachment ID (0 = none).
	 */
	public static function replace_template_photos( int $week, array $photos ): void {
		( new WpdbTransaction() )->run(
			static function () use ( $week, $photos ) {
				Db::query( Db::wpdb()->prepare( 'DELETE FROM %i WHERE rotation_week = %d', Db::table( 'menu_template_photos' ), $week ) );
				foreach ( $photos as $weekday => $types ) {
					foreach ( $types as $type => $photo_id ) {
						if ( (int) $photo_id > 0 ) {
							Db::insert(
								Db::table( 'menu_template_photos' ),
								array(
									'rotation_week' => $week,
									'weekday'       => (int) $weekday,
									'meal_type'     => (string) $type,
									'photo_id'      => (int) $photo_id,
								)
							);
						}
					}
				}
			}
		);
	}

	/**
	 * Lunch photos of the dated menus (any status): date => meal type => attachment ID.
	 *
	 * @param string $from 'Y-m-d'.
	 * @param string $to   'Y-m-d'.
	 * @return array<string, array<string, int>>
	 */
	public static function menu_photos( string $from, string $to ): array {
		$out = array();
		foreach ( Db::results( Db::wpdb()->prepare( 'SELECT menu_date, meal_type, photo_id FROM %i WHERE photo_id > 0 AND menu_date BETWEEN %s AND %s', Db::table( 'menus' ), $from, $to ) ) as $r ) {
			$out[ (string) $r['menu_date'] ][ (string) $r['meal_type'] ] = (int) $r['photo_id'];
		}
		return $out;
	}

	/**
	 * Set a dated menu's lunch photo (0 = none).
	 *
	 * @param int    $menu_id  Menu ID.
	 * @param int    $photo_id Attachment ID.
	 * @param string $now      'Y-m-d H:i:s'.
	 */
	public static function set_photo( int $menu_id, int $photo_id, string $now ): void {
		Db::query( Db::wpdb()->prepare( 'UPDATE %i SET photo_id = %d, updated_at = %s WHERE id = %d', Db::table( 'menus' ), $photo_id, $now, $menu_id ) );
	}

	/* ---------- Dated menus ---------- */

	/**
	 * Menus between two dates: id, menu_date, meal_type, status, version, published_at, items (slot => meal ID).
	 *
	 * @param string $from 'Y-m-d'.
	 * @param string $to   'Y-m-d'.
	 * @return array<int, array<string, mixed>> Keyed by menu ID.
	 */
	public static function menus_between( string $from, string $to ): array {
		$menus = Db::results(
			Db::wpdb()->prepare(
				'SELECT id, menu_date, meal_type, status, version, published_at, photo_id FROM %i WHERE menu_date BETWEEN %s AND %s ORDER BY menu_date, meal_type',
				Db::table( 'menus' ),
				$from,
				$to
			)
		);
		$out = array();
		foreach ( $menus as $m ) {
			$out[ (int) $m['id'] ] = array(
				'id'           => (int) $m['id'],
				'menu_date'    => (string) $m['menu_date'],
				'meal_type'    => (string) $m['meal_type'],
				'status'       => (string) $m['status'],
				'version'      => (int) $m['version'],
				'published_at' => $m['published_at'],
				'photo_id'     => (int) $m['photo_id'],
				'items'        => array(),
			);
		}
		if ( $out ) {
			$ids   = array_keys( $out );
			$items = Db::results(
				Db::wpdb()->prepare(
					'SELECT menu_id, slot, meal_id FROM %i WHERE menu_id IN (' . Db::placeholders( $ids, '%d' ) . ') ORDER BY sort_order, id', // phpcs:ignore WordPress.DB.PreparedSQLPlaceholders -- Placeholders built by Db::placeholders().
					array_merge( array( Db::table( 'menu_items' ) ), $ids )
				)
			);
			foreach ( $items as $item ) {
				$slot = '' !== (string) $item['slot'] ? (string) $item['slot'] : 'other-' . (int) $item['meal_id'];
				$out[ (int) $item['menu_id'] ]['items'][ $slot ] = (int) $item['meal_id'];
			}
		}
		return $out;
	}

	/**
	 * Flat rows for Domain\MenuBoard: menu_date, meal_type, status, slot, meal_id.
	 *
	 * @param string $from 'Y-m-d'.
	 * @param string $to   'Y-m-d'.
	 * @return array<int, array<string, mixed>>
	 */
	public static function item_rows( string $from, string $to ): array {
		return Db::results(
			Db::wpdb()->prepare(
				'SELECT m.menu_date, m.meal_type, m.status, i.slot, i.meal_id FROM %i m JOIN %i i ON i.menu_id = m.id
				WHERE m.menu_date BETWEEN %s AND %s ORDER BY m.menu_date, m.meal_type, i.sort_order, i.id',
				Db::table( 'menus' ),
				Db::table( 'menu_items' ),
				$from,
				$to
			)
		);
	}

	/**
	 * One menu by date and meal type, or null.
	 *
	 * @param string $date      'Y-m-d'.
	 * @param string $meal_type VEG, NONVEG or MIXED.
	 * @return array<string, mixed>|null
	 */
	public static function find( string $date, string $meal_type ): ?array {
		foreach ( self::menus_between( $date, $date ) as $menu ) {
			if ( $menu['meal_type'] === $meal_type ) {
				return $menu;
			}
		}
		return null;
	}

	/**
	 * One menu by ID, or null.
	 *
	 * @param int $id Menu ID.
	 * @return array<string, mixed>|null
	 */
	public static function find_by_id( int $id ): ?array {
		$date = Db::value( Db::wpdb()->prepare( 'SELECT menu_date FROM %i WHERE id = %d', Db::table( 'menus' ), $id ) );
		if ( null === $date ) {
			return null;
		}
		return self::menus_between( (string) $date, (string) $date )[ $id ] ?? null;
	}

	/**
	 * Create a menu with its items. Returns the new ID, or 0 if that date and
	 * meal type already has a menu (UNIQUE date_type).
	 *
	 * @param string             $date      'Y-m-d'.
	 * @param string             $meal_type VEG, NONVEG or MIXED.
	 * @param string             $status    draft or published.
	 * @param array<string, int> $items     Slot => meal ID.
	 * @param string             $now       'Y-m-d H:i:s'.
	 * @param int                $user_id   Who (for published_by).
	 * @param int                $photo_id  Lunch photo (attachment ID, 0 = none).
	 */
	public static function create( string $date, string $meal_type, string $status, array $items, string $now, int $user_id, int $photo_id = 0 ): int {
		return (int) ( new WpdbTransaction() )->run(
			static function () use ( $date, $meal_type, $status, $items, $now, $user_id, $photo_id ) {
				$published = 'published' === $status;
				try {
					$id = Db::insert(
						Db::table( 'menus' ),
						array(
							'menu_date'    => $date,
							'meal_type'    => $meal_type,
							'status'       => $status,
							'version'      => 1,
							'published_by' => $published ? $user_id : null,
							'published_at' => $published ? $now : null,
							'photo_id'     => $photo_id,
							'created_at'   => $now,
							'updated_at'   => $now,
						)
					);
				} catch ( DuplicateKey $exists ) {
					unset( $exists );
					return 0; // That date and meal type already has a menu: never overwritten.
				}
				self::write_items( $id, $items );
				return $id;
			}
		);
	}

	/**
	 * Replace a menu's items and bump its version.
	 *
	 * @param int                $menu_id Menu ID.
	 * @param array<string, int> $items   Slot => meal ID.
	 * @param string             $now     'Y-m-d H:i:s'.
	 */
	public static function replace_items( int $menu_id, array $items, string $now ): void {
		( new WpdbTransaction() )->run(
			static function () use ( $menu_id, $items, $now ) {
				Db::query( Db::wpdb()->prepare( 'DELETE FROM %i WHERE menu_id = %d', Db::table( 'menu_items' ), $menu_id ) );
				self::write_items( $menu_id, $items );
				Db::query( Db::wpdb()->prepare( 'UPDATE %i SET version = version + 1, updated_at = %s WHERE id = %d', Db::table( 'menus' ), $now, $menu_id ) );
			}
		);
	}

	/**
	 * Publish or unpublish menus.
	 *
	 * @param int[]  $menu_ids Menu IDs.
	 * @param string $status   draft or published.
	 * @param int    $user_id  Who.
	 * @param string $now      'Y-m-d H:i:s'.
	 * @return int Menus changed.
	 */
	public static function set_status( array $menu_ids, string $status, int $user_id, string $now ): int {
		$menu_ids = array_values( array_filter( array_map( 'intval', $menu_ids ) ) );
		if ( ! $menu_ids ) {
			return 0;
		}
		$published = 'published' === $status;
		return (int) Db::query(
			Db::wpdb()->prepare(
				'UPDATE %i SET status = %s, published_by = ' . ( $published ? '%d' : 'NULL' ) . ', published_at = ' . ( $published ? '%s' : 'NULL' ) . ', updated_at = %s
				WHERE status <> %s AND id IN (' . Db::placeholders( $menu_ids, '%d' ) . ')', // phpcs:ignore WordPress.DB.PreparedSQLPlaceholders -- Fixed fragments and Db::placeholders().
				array_merge(
					array( Db::table( 'menus' ), $status ),
					$published ? array( $user_id, $now ) : array(),
					array( $now, $status ),
					$menu_ids
				)
			)
		);
	}

	/**
	 * Menus from a date on that use a meal, with whether they already have another meal too.
	 *
	 * @param int    $meal_id        Meal being replaced.
	 * @param string $from           'Y-m-d'.
	 * @param int    $replacement_id The replacement (0 if not chosen yet).
	 * @return array<int, array<string, mixed>> menu_id, menu_date, meal_type, status, slot, has_replacement.
	 */
	public static function uses_of_meal( int $meal_id, string $from, int $replacement_id = 0 ): array {
		$rows = Db::results(
			Db::wpdb()->prepare(
				'SELECT m.id AS menu_id, m.menu_date, m.meal_type, m.status, i.slot,
					EXISTS (SELECT 1 FROM %i r WHERE r.menu_id = m.id AND r.meal_id = %d) AS has_replacement
				FROM %i m JOIN %i i ON i.menu_id = m.id
				WHERE i.meal_id = %d AND m.menu_date >= %s ORDER BY m.menu_date, m.meal_type',
				Db::table( 'menu_items' ),
				$replacement_id,
				Db::table( 'menus' ),
				Db::table( 'menu_items' ),
				$meal_id,
				$from
			)
		);
		return array_map(
			static fn( array $r ) => array(
				'menu_id'         => (int) $r['menu_id'],
				'menu_date'       => (string) $r['menu_date'],
				'meal_type'       => (string) $r['meal_type'],
				'status'          => (string) $r['status'],
				'slot'            => (string) $r['slot'],
				'has_replacement' => $replacement_id > 0 && (bool) $r['has_replacement'],
			),
			$rows
		);
	}

	/**
	 * Swap one meal for another on a menu and bump its version.
	 *
	 * @param int    $menu_id        Menu ID.
	 * @param int    $meal_id        Old meal.
	 * @param int    $replacement_id New meal.
	 * @param string $now            'Y-m-d H:i:s'.
	 * @return bool True if an item changed.
	 */
	public static function swap_item( int $menu_id, int $meal_id, int $replacement_id, string $now ): bool {
		$changed = (int) Db::query( Db::wpdb()->prepare( 'UPDATE IGNORE %i SET meal_id = %d WHERE menu_id = %d AND meal_id = %d', Db::table( 'menu_items' ), $replacement_id, $menu_id, $meal_id ) );
		if ( $changed > 0 ) {
			Db::query( Db::wpdb()->prepare( 'UPDATE %i SET version = version + 1, updated_at = %s WHERE id = %d', Db::table( 'menus' ), $now, $menu_id ) );
		}
		return $changed > 0;
	}

	/**
	 * Delete menus with their items (local sample data only).
	 *
	 * @param string $from 'Y-m-d'.
	 * @param string $to   'Y-m-d'.
	 */
	public static function delete_between( string $from, string $to ): void {
		$ids = array_keys( self::menus_between( $from, $to ) );
		if ( ! $ids ) {
			return;
		}
		Db::query( Db::wpdb()->prepare( 'DELETE FROM %i WHERE menu_id IN (' . Db::placeholders( $ids, '%d' ) . ')', array_merge( array( Db::table( 'menu_items' ) ), $ids ) ) ); // phpcs:ignore WordPress.DB.PreparedSQLPlaceholders -- Db::placeholders().
		Db::query( Db::wpdb()->prepare( 'DELETE FROM %i WHERE id IN (' . Db::placeholders( $ids, '%d' ) . ')', array_merge( array( Db::table( 'menus' ) ), $ids ) ) ); // phpcs:ignore WordPress.DB.PreparedSQLPlaceholders -- Db::placeholders().
	}

	/**
	 * Insert items in plate order.
	 *
	 * @param int                $menu_id Menu ID.
	 * @param array<string, int> $items   Slot => meal ID.
	 */
	private static function write_items( int $menu_id, array $items ): void {
		$i = 0;
		foreach ( $items as $slot => $meal_id ) {
			Db::query(
				Db::wpdb()->prepare(
					'INSERT IGNORE INTO %i (menu_id, meal_id, slot, sort_order) VALUES (%d, %d, %s, %d)',
					Db::table( 'menu_items' ),
					$menu_id,
					(int) $meal_id,
					str_starts_with( (string) $slot, 'other-' ) ? '' : (string) $slot,
					$i++
				)
			);
		}
	}
}
