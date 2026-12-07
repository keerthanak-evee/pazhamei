<?php
/**
 * SampleMenus: local-only sample meals, a template week and menus for
 * `wp pz seed --only=menus`.
 *
 * - Creates (once) realistic South Indian dishes as pz_meal posts marked
 *   _pz_sample, each with a plate slot, suitable meal types, nutrition and
 *   "contains" tags. Grain dishes get a storefront photo.
 * - Fills rotation week 1 of the weekly template, Monday to Saturday, for
 *   Veg, Non-Veg and Mixed.
 * - Rebuilds this week's and next week's menus from the template and
 *   publishes them, so the customer pages have something to show.
 * Older sample meals (one combined dish per day, before Phase 8a) are
 * trashed. Rerunning reuses the same meals.
 *
 * Every name and number here is sample data; the owner enters the real
 * meals and menus in wp-admin.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Cli;

use Pazhamei\Admin\MealPostType;
use Pazhamei\Clock;
use Pazhamei\Domain\Actor;
use Pazhamei\Domain\Dates;
use Pazhamei\Domain\MenuBoard;
use Pazhamei\Domain\MenuDrafts;
use Pazhamei\Domain\MenuRotation;
use Pazhamei\Install\MediaImporter;
use Pazhamei\Repositories\AllergenRepository;
use Pazhamei\Repositories\MenuRepository;
use Pazhamei\Services\Engine;
use Pazhamei\Services\MealCatalog;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sample meals, template and menus.
 */
final class SampleMenus {

	private const V   = array( 'VEG', 'MIXED' );
	private const N   = array( 'NONVEG', 'MIXED' );
	private const ALL = array( 'VEG', 'NONVEG', 'MIXED' );

	/**
	 * Dishes: key => [slot, name, description, types, kcal, protein, carbs, fat, fibre, contains, photo key].
	 */
	private const DISHES = array(
		// Grain.
		'ponni'       => array( 'grain', 'Ponni rice', 'Steamed Ponni boiled rice.', self::ALL, 260, 5, 57, 1, 1, array(), 'cooking-ponni-rice' ),
		'millet'      => array( 'grain', 'Little millet rice', 'Samai, cooked soft like rice.', self::ALL, 230, 6, 46, 2, 5, array(), 'cooking-millet-rice' ),
		'redrice'     => array( 'grain', 'Matta red rice', 'Kerala red rice, nutty and filling.', self::ALL, 250, 6, 52, 1, 3, array(), 'cooking-red-rice' ),
		'chapati'     => array( 'grain', 'Wheat chapati (2)', 'Soft phulka-style chapatis.', self::ALL, 240, 7, 44, 4, 6, array( 'Gluten / wheat' ), 'cooking-chapati' ),
		'lemonrice'   => array( 'grain', 'Lemon rice', 'Tempered with groundnut and curry leaves.', self::ALL, 300, 6, 52, 8, 2, array( 'Peanut', 'Mustard' ), 'cooking-flavoured-rice' ),
		'vegbiryani'  => array( 'grain', 'Seeraga samba veg biryani', 'Short-grain biryani with ghee and cashew.', self::V, 360, 8, 58, 11, 3, array( 'Milk', 'Tree nuts' ), 'cooking-biryani' ),
		'chxbiryani'  => array( 'grain', 'Chicken biryani', 'Seeraga samba rice with chicken pieces.', self::N, 420, 22, 52, 14, 2, array( 'Milk' ), 'cooking-biryani' ),
		// Protein.
		'paneer'      => array( 'protein', 'Paneer chettinad', 'Cottage cheese in a pepper-fennel masala.', self::V, 220, 14, 8, 15, 2, array( 'Milk' ), '' ),
		'sundal'      => array( 'protein', 'Channa sundal', 'Chickpeas with coconut and mustard.', self::V, 180, 9, 26, 5, 7, array( 'Mustard' ), '' ),
		'moongdal'    => array( 'protein', 'Moong dal tadka', 'Yellow lentils with ghee and cumin.', self::V, 170, 10, 22, 5, 5, array( 'Milk' ), '' ),
		'eggroast'    => array( 'protein', 'Egg roast', 'Two eggs in a slow-cooked onion masala.', self::N, 200, 13, 7, 13, 2, array( 'Egg' ), '' ),
		'chxchettinad' => array( 'protein', 'Chicken chettinad', 'Chicken in roasted chettinad spices.', self::N, 260, 26, 6, 15, 2, array(), '' ),
		'fishfry'     => array( 'protein', 'Meen varuval', 'Pan-fried seer fish.', self::N, 230, 24, 4, 13, 1, array( 'Fish' ), '' ),
		'prawn'       => array( 'protein', 'Prawn thokku', 'Prawns in a thick tomato-onion masala.', array( 'NONVEG' ), 210, 22, 6, 11, 2, array( 'Shellfish' ), '' ),
		// Gravy.
		'sambar'      => array( 'gravy', 'Drumstick sambar', 'Toor dal and tamarind with drumstick.', self::ALL, 140, 7, 20, 4, 5, array(), '' ),
		'keeraikootu' => array( 'gravy', 'Keerai kootu', 'Spinach and moong dal with coconut.', self::ALL, 130, 7, 15, 5, 5, array(), '' ),
		'morkuzhambu' => array( 'gravy', 'Mor kuzhambu', 'Spiced buttermilk gravy with ash gourd.', self::ALL, 110, 4, 9, 6, 2, array( 'Milk' ), '' ),
		'vatha'       => array( 'gravy', 'Vatha kuzhambu', 'Tangy tamarind gravy with sundakkai.', self::ALL, 120, 2, 12, 7, 3, array( 'Sesame' ), '' ),
		'rasam'       => array( 'gravy', 'Pepper rasam', 'Thin tomato-pepper soup.', self::ALL, 60, 2, 9, 2, 1, array(), '' ),
		'meenkuzhambu' => array( 'gravy', 'Meen kuzhambu', 'Fish in a tamarind and chilli gravy.', self::N, 190, 16, 8, 10, 2, array( 'Fish' ), '' ),
		// Vegetables.
		'beans'       => array( 'vegetables', 'Beans poriyal', 'Beans with coconut and mustard.', self::ALL, 90, 3, 10, 4, 4, array( 'Mustard' ), '' ),
		'cabbage'     => array( 'vegetables', 'Cabbage poriyal', 'Cabbage and peas, lightly spiced.', self::ALL, 80, 3, 10, 3, 4, array(), '' ),
		'beetroot'    => array( 'vegetables', 'Beetroot poriyal', 'Grated beetroot with coconut.', self::ALL, 85, 2, 13, 3, 4, array(), '' ),
		'carrot'      => array( 'vegetables', 'Carrot poriyal', 'Carrot with moong dal and coconut.', self::ALL, 90, 3, 12, 3, 4, array(), '' ),
		'avial'       => array( 'vegetables', 'Avial', 'Mixed vegetables in coconut and curd.', self::ALL, 120, 3, 11, 7, 4, array( 'Milk' ), '' ),
		'keeraiporiyal' => array( 'vegetables', 'Keerai poriyal', 'Amaranth greens with garlic.', self::ALL, 70, 4, 7, 3, 5, array(), '' ),
		// Finish.
		'curd'        => array( 'finish', 'Curd', 'A cup of fresh curd.', self::ALL, 90, 5, 6, 5, 0, array( 'Milk' ), '' ),
		'papaya'      => array( 'finish', 'Papaya slices', 'Seasonal fruit.', self::ALL, 60, 1, 15, 0, 3, array(), '' ),
		'buttermilk'  => array( 'finish', 'Spiced buttermilk', 'Neer mor with ginger and curry leaves.', self::ALL, 40, 2, 4, 2, 0, array( 'Milk' ), '' ),
		'banana'      => array( 'finish', 'Banana', 'One poovan banana.', self::ALL, 90, 1, 23, 0, 3, array(), '' ),
		'payasam'     => array( 'finish', 'Semiya payasam', 'Vermicelli kheer, Saturdays.', self::ALL, 180, 4, 28, 6, 1, array( 'Milk', 'Tree nuts', 'Gluten / wheat' ), '' ),
	);

	/**
	 * Template week 1: weekday => meal type => [grain, protein, gravy, vegetables, finish] dish keys.
	 */
	private const WEEK = array(
		1 => array(
			'VEG'    => array( 'ponni', 'sundal', 'sambar', 'beans', 'curd' ),
			'NONVEG' => array( 'ponni', 'chxchettinad', 'rasam', 'beans', 'curd' ),
			'MIXED'  => array( 'ponni', 'eggroast', 'sambar', 'beans', 'curd' ),
		),
		2 => array(
			'VEG'    => array( 'millet', 'moongdal', 'keeraikootu', 'carrot', 'papaya' ),
			'NONVEG' => array( 'redrice', 'fishfry', 'meenkuzhambu', 'cabbage', 'papaya' ),
			'MIXED'  => array( 'millet', 'fishfry', 'keeraikootu', 'carrot', 'papaya' ),
		),
		3 => array(
			'VEG'    => array( 'chapati', 'paneer', 'rasam', 'cabbage', 'buttermilk' ),
			'NONVEG' => array( 'chapati', 'eggroast', 'rasam', 'keeraiporiyal', 'buttermilk' ),
			'MIXED'  => array( 'chapati', 'paneer', 'rasam', 'cabbage', 'buttermilk' ),
		),
		4 => array(
			'VEG'    => array( 'lemonrice', 'sundal', 'morkuzhambu', 'beetroot', 'banana' ),
			'NONVEG' => array( 'lemonrice', 'chxchettinad', 'rasam', 'beetroot', 'banana' ),
			'MIXED'  => array( 'lemonrice', 'chxchettinad', 'morkuzhambu', 'beetroot', 'banana' ),
		),
		5 => array(
			'VEG'    => array( 'redrice', 'moongdal', 'vatha', 'avial', 'curd' ),
			'NONVEG' => array( 'redrice', 'prawn', 'vatha', 'avial', 'curd' ),
			'MIXED'  => array( 'redrice', 'eggroast', 'vatha', 'avial', 'curd' ),
		),
		6 => array(
			'VEG'    => array( 'vegbiryani', 'paneer', 'morkuzhambu', 'keeraiporiyal', 'payasam' ),
			'NONVEG' => array( 'chxbiryani', 'eggroast', 'rasam', 'keeraiporiyal', 'payasam' ),
			'MIXED'  => array( 'vegbiryani', 'chxchettinad', 'morkuzhambu', 'keeraiporiyal', 'payasam' ),
		),
	);

	/**
	 * Create the sample data. Local only (the seed command checks).
	 *
	 * @return array{meals: int, cells: int, menus: int, from: string, to: string}
	 */
	public static function run(): array {
		$now = Clock::now()->format( 'Y-m-d H:i:s' );
		AllergenRepository::seed( $now );
		$allergen_ids = array_flip( AllergenRepository::all() ); // Name => ID.

		self::trash_old_samples();

		$ids = array();
		foreach ( self::DISHES as $key => $dish ) {
			$ids[ $key ] = self::meal( $key, $dish, $allergen_ids );
		}

		// Template week 1.
		$slots = array( 'grain', 'protein', 'gravy', 'vegetables', 'finish' );
		$cells = array();
		foreach ( self::WEEK as $weekday => $types ) {
			foreach ( $types as $type => $keys ) {
				foreach ( $keys as $i => $key ) {
					$cells[] = array(
						'weekday'   => $weekday,
						'meal_type' => $type,
						'slot'      => $slots[ $i ],
						'meal_id'   => $ids[ $key ],
					);
				}
			}
		}
		MenuRepository::replace_template_week( 1, $cells );

		// This week and next week: rebuilt from the template and published.
		$engine = Engine::live();
		$monday = MenuRotation::monday( $engine->today() );
		$dates  = array();
		for ( $i = 0; $i < 14; $i++ ) {
			$date = Dates::add_days( $monday, $i );
			if ( 7 !== Dates::weekday( $date ) ) {
				$dates[] = $date;
			}
		}
		MenuRepository::delete_between( $dates[0], end( $dates ) );
		$template = array_map( static fn( $c ) => $c + array( 'rotation_week' => 1 ), $cells );
		$menu_ids = array();
		foreach ( MenuDrafts::plan( $dates, $template, array(), $dates[0], 1, MealCatalog::unavailable_ids() ) as $menu ) {
			$menu_ids[] = MenuRepository::create( $menu['date'], $menu['meal_type'], MenuBoard::DRAFT, $menu['items'], $now, 0 );
		}
		$engine->menus()->publish( $menu_ids, Actor::cli( get_current_user_id() ) );

		return array(
			'meals' => count( $ids ),
			'cells' => count( $cells ),
			'menus' => count( $menu_ids ),
			'from'  => $dates[0],
			'to'    => end( $dates ),
		);
	}

	/**
	 * Trash sample meals from before Phase 8a (keys like "VEG-0").
	 */
	private static function trash_old_samples(): void {
		$old = get_posts(
			array(
				'post_type'      => MealPostType::TYPE,
				'post_status'    => 'any',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'meta_key'       => '_pz_sample', // phpcs:ignore WordPress.DB.SlowDBQuery -- Local sample data only.
				'meta_value'     => '^(VEG|NONVEG|MIXED)-[0-9]+$', // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_compare'   => 'REGEXP',
			)
		);
		foreach ( $old as $id ) {
			wp_trash_post( (int) $id );
		}
	}

	/**
	 * Find or create one sample meal and set its details.
	 *
	 * @param string             $key          Stable key.
	 * @param array<int, mixed>  $dish         Dish row.
	 * @param array<string, int> $allergen_ids Allergen name => ID.
	 */
	private static function meal( string $key, array $dish, array $allergen_ids ): int {
		$found = get_posts(
			array(
				'post_type'      => MealPostType::TYPE,
				'post_status'    => 'any',
				'meta_key'       => '_pz_sample', // phpcs:ignore WordPress.DB.SlowDBQuery -- Local sample data only.
				'meta_value'     => 'dish-' . $key, // phpcs:ignore WordPress.DB.SlowDBQuery
				'fields'         => 'ids',
				'posts_per_page' => 1,
			)
		);
		$id = $found ? (int) $found[0] : (int) wp_insert_post(
			array(
				'post_type'    => MealPostType::TYPE,
				'post_status'  => 'publish',
				'post_title'   => $dish[1],
				'post_excerpt' => $dish[2],
				'post_author'  => 0,
			)
		);
		update_post_meta( $id, '_pz_sample', 'dish-' . $key );
		update_post_meta( $id, '_pz_slot', $dish[0] );
		update_post_meta( $id, '_pz_meal_types', $dish[3] );
		$nutrition = array( '_pz_kcal', '_pz_protein_g', '_pz_carbs_g', '_pz_fat_g', '_pz_fibre_g' );
		foreach ( $nutrition as $i => $meta ) {
			update_post_meta( $id, $meta, (int) $dish[ 4 + $i ] );
		}
		$contains = array();
		foreach ( $dish[9] as $name ) {
			if ( isset( $allergen_ids[ $name ] ) ) {
				$contains[] = $allergen_ids[ $name ];
			}
		}
		update_post_meta( $id, '_pz_contains', $contains );
		update_post_meta( $id, '_pz_unavailable', 0 );
		if ( '' !== $dish[10] ) {
			$photo = MediaImporter::find( (string) $dish[10] );
			if ( $photo > 0 ) {
				set_post_thumbnail( $id, $photo );
			}
		}
		return $id;
	}
}
