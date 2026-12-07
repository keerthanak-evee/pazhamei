<?php
/**
 * MealCatalog: reads meals (the pz_meal posts) in one shape for every screen:
 * the customer menus, the weekly template, dated menus and the meal swap.
 *
 * A meal: id, name, description, slot, types (suitable meal types),
 * nutrition (kcal, protein, carbs, fat, fibre; 0 = not given), contains
 * (allergen names), unavailable, image_id.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Services;

use Pazhamei\Admin\MealPostType;
use Pazhamei\Domain\MealSlots;
use Pazhamei\Repositories\AllergenRepository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Meal lookups.
 */
final class MealCatalog {

	/** Nutrition key in the meal array => post meta key. */
	private const NUTRITION = array(
		'kcal'    => '_pz_kcal',
		'protein' => '_pz_protein_g',
		'carbs'   => '_pz_carbs_g',
		'fat'     => '_pz_fat_g',
		'fibre'   => '_pz_fibre_g',
	);

	/**
	 * Allergen names by ID, loaded once per request.
	 *
	 * @var array<int, string>|null
	 */
	private static ?array $allergens = null;

	/**
	 * Details of these meals (published ones only), keyed by ID.
	 *
	 * @param int[] $ids Meal post IDs.
	 * @return array<int, array<string, mixed>>
	 */
	public static function get( array $ids ): array {
		$ids = array_values( array_unique( array_filter( array_map( 'intval', $ids ) ) ) );
		if ( ! $ids ) {
			return array();
		}
		$posts = get_posts(
			array(
				'post_type'      => MealPostType::TYPE,
				'post_status'    => 'publish',
				'post__in'       => $ids,
				'posts_per_page' => count( $ids ),
				'orderby'        => 'post__in',
			)
		);
		$out = array();
		foreach ( $posts as $post ) {
			$out[ $post->ID ] = self::shape( $post );
		}
		return $out;
	}

	/**
	 * Every published meal, by slot and then name.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function all(): array {
		$posts = get_posts(
			array(
				'post_type'      => MealPostType::TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		);
		$out = array();
		foreach ( $posts as $post ) {
			$out[ $post->ID ] = self::shape( $post );
		}
		$order = array_flip( array_keys( MealSlots::ALL ) );
		uasort( $out, static fn( $a, $b ) => array( $order[ $a['slot'] ] ?? 9, $a['name'] ) <=> array( $order[ $b['slot'] ] ?? 9, $b['name'] ) );
		return $out;
	}

	/**
	 * IDs of meals marked Unavailable.
	 *
	 * @return int[]
	 */
	public static function unavailable_ids(): array {
		return array_map(
			'intval',
			get_posts(
				array(
					'post_type'      => MealPostType::TYPE,
					'post_status'    => 'any',
					'posts_per_page' => -1,
					'fields'         => 'ids',
					'meta_key'       => '_pz_unavailable', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Small admin-only list.
					'meta_value'     => '1', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
				)
			)
		);
	}

	/**
	 * One meal in the shared shape.
	 *
	 * @param \WP_Post $post Meal post.
	 * @return array<string, mixed>
	 */
	private static function shape( \WP_Post $post ): array {
		self::$allergens ??= AllergenRepository::all();

		$contains = array();
		foreach ( (array) get_post_meta( $post->ID, '_pz_contains', true ) as $id ) {
			if ( isset( self::$allergens[ (int) $id ] ) ) {
				$contains[] = self::$allergens[ (int) $id ];
			}
		}
		$meal = array(
			'id'          => $post->ID,
			'name'        => get_the_title( $post ),
			'description' => (string) $post->post_excerpt,
			'slot'        => (string) get_post_meta( $post->ID, '_pz_slot', true ),
			'types'       => array_values( array_map( 'strval', (array) get_post_meta( $post->ID, '_pz_meal_types', true ) ) ),
			'contains'    => $contains,
			'unavailable' => (bool) get_post_meta( $post->ID, '_pz_unavailable', true ),
			'image_id'    => (int) get_post_thumbnail_id( $post ),
		);
		foreach ( self::NUTRITION as $key => $meta ) {
			$meal[ $key ] = (int) get_post_meta( $post->ID, $meta, true );
		}
		return $meal;
	}
}
