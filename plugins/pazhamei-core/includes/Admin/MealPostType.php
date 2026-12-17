<?php
/**
 * MealPostType: the "pz_meal" post type, one post per dish on the menu.
 *
 * A meal has a title, a photo (featured image) and a short description
 * (excerpt), plus these post meta values, edited in the "Meal details" box:
 *   _pz_slot         plate slot: grain, protein, gravy, vegetables, finish
 *   _pz_meal_types   suitable meal types: VEG, NONVEG, MIXED (array)
 *   _pz_kcal, _pz_protein_g, _pz_carbs_g, _pz_fat_g, _pz_fibre_g  nutrition (all optional)
 *   _pz_contains     "contains" allergen IDs, from the allergen list (array);
 *                    shown to customers for information only
 *   _pz_unavailable  1 when the meal can't be cooked for now
 *
 * Menus (wp_pz_menus / wp_pz_menu_items) and the weekly template point at
 * these posts. Not public; only administrators see it in wp-admin
 * (Pazhamei → Meals). Its REST route (/wp/v2/pz_meal) answers only menu
 * managers: public pages never show the real menus or the dish list.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Admin;

use Pazhamei\Domain\MealSlots;
use Pazhamei\Domain\Plans;
use Pazhamei\Repositories\AllergenRepository;
use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Meal post type.
 */
final class MealPostType {

	/** Post type name. */
	public const TYPE = 'pz_meal';

	/** Nutrition meta key => label. */
	public const NUTRITION = array(
		'_pz_kcal'      => 'Calories (kcal)',
		'_pz_protein_g' => 'Protein (g)',
		'_pz_carbs_g'   => 'Carbs (g)',
		'_pz_fat_g'     => 'Fat (g)',
		'_pz_fibre_g'   => 'Fibre (g)',
	);

	/** Nonce for the meta box. */
	private const NONCE = 'pz_meal_details';

	/**
	 * Add the hooks.
	 */
	public static function register(): void {
		add_action( 'init', array( self::class, 'register_type' ) );
		add_action( 'add_meta_boxes_' . self::TYPE, array( self::class, 'add_box' ) );
		add_action( 'save_post_' . self::TYPE, array( self::class, 'save' ), 10, 2 );
		add_filter( 'manage_' . self::TYPE . '_posts_columns', array( self::class, 'columns' ) );
		add_action( 'manage_' . self::TYPE . '_posts_custom_column', array( self::class, 'column' ), 10, 2 );
		add_filter( 'rest_pre_dispatch', array( self::class, 'guard_rest' ), 10, 3 );
	}

	/**
	 * Whether a REST route belongs to the meals list (/wp/v2/pz_meal...).
	 *
	 * @param string $route Request route.
	 * @return bool
	 */
	public static function is_meal_route( string $route ): bool {
		return 1 === preg_match( '#^/wp/v2/' . self::TYPE . '(/|$)#', $route );
	}

	/**
	 * Refuse the meals REST route to anyone who can't manage menus, so
	 * visitors never get the dish list (owner, 17 Dec 2026).
	 *
	 * @param mixed            $result  Earlier result (null to carry on).
	 * @param \WP_REST_Server  $server  Server.
	 * @param \WP_REST_Request $request Request.
	 * @return mixed
	 */
	public static function guard_rest( $result, $server, $request ) {
		if ( null !== $result || ! self::is_meal_route( (string) $request->get_route() ) ) {
			return $result;
		}
		if ( current_user_can( MenusPage::CAP ) || current_user_can( 'manage_options' ) ) {
			return $result;
		}
		return new \WP_Error( 'rest_forbidden', __( 'Sorry, you are not allowed to do that.', 'pazhamei-core' ), array( 'status' => rest_authorization_required_code() ) );
	}

	/**
	 * Register the post type and its meta.
	 */
	public static function register_type(): void {
		register_post_type(
			self::TYPE,
			array(
				'labels'          => array(
					'name'          => __( 'Meals', 'pazhamei-core' ),
					'singular_name' => __( 'Meal', 'pazhamei-core' ),
					'add_new_item'  => __( 'Add meal', 'pazhamei-core' ),
					'edit_item'     => __( 'Edit meal', 'pazhamei-core' ),
					'excerpt'       => __( 'Short description', 'pazhamei-core' ),
				),
				'public'          => false,
				'show_ui'         => true,
				'show_in_menu'    => EnquiriesPage::SLUG,
				'show_in_rest'    => true,
				'supports'        => array( 'title', 'excerpt', 'thumbnail' ),
				'capability_type' => 'post',
				'map_meta_cap'    => true,
				'capabilities'    => array( 'create_posts' => 'manage_options' ),
			)
		);

		$admin_only = static fn() => current_user_can( 'manage_options' );
		foreach ( self::NUTRITION as $key => $label ) {
			register_post_meta(
				self::TYPE,
				$key,
				array(
					'type'              => 'integer',
					'description'       => $label,
					'single'            => true,
					'show_in_rest'      => true,
					'sanitize_callback' => 'absint',
					'auth_callback'     => $admin_only,
				)
			);
		}
		register_post_meta(
			self::TYPE,
			'_pz_slot',
			array(
				'type'              => 'string',
				'single'            => true,
				'show_in_rest'      => true,
				'sanitize_callback' => static fn( $v ) => MealSlots::is_slot( (string) $v ) ? (string) $v : '',
				'auth_callback'     => $admin_only,
			)
		);
		register_post_meta(
			self::TYPE,
			'_pz_unavailable',
			array(
				'type'          => 'boolean',
				'single'        => true,
				'show_in_rest'  => true,
				'auth_callback' => $admin_only,
			)
		);
		foreach ( array( '_pz_meal_types' => 'string', '_pz_contains' => 'integer' ) as $key => $item_type ) {
			register_post_meta(
				self::TYPE,
				$key,
				array(
					'type'          => 'array',
					'single'        => true,
					'show_in_rest'  => array( 'schema' => array( 'items' => array( 'type' => $item_type ) ) ),
					'auth_callback' => $admin_only,
				)
			);
		}
	}

	/**
	 * The "Meal details" box.
	 */
	public static function add_box(): void {
		add_meta_box( 'pz-meal-details', __( 'Meal details', 'pazhamei-core' ), array( self::class, 'render_box' ), self::TYPE, 'normal', 'high' );
	}

	/**
	 * Draw the box.
	 *
	 * @param WP_Post $post Meal.
	 */
	public static function render_box( WP_Post $post ): void {
		wp_nonce_field( self::NONCE, self::NONCE );
		$slot     = (string) get_post_meta( $post->ID, '_pz_slot', true );
		$types    = (array) get_post_meta( $post->ID, '_pz_meal_types', true );
		$contains = array_map( 'intval', (array) get_post_meta( $post->ID, '_pz_contains', true ) );
		?>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="pz-slot"><?php esc_html_e( 'Plate slot', 'pazhamei-core' ); ?></label></th>
				<td>
					<select name="pz_slot" id="pz-slot">
						<option value=""><?php esc_html_e( '— Choose —', 'pazhamei-core' ); ?></option>
						<?php foreach ( MealSlots::ALL as $code => $label ) : ?>
							<option value="<?php echo esc_attr( $code ); ?>" <?php selected( $slot, $code ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Suitable for', 'pazhamei-core' ); ?></th>
				<td>
					<?php foreach ( Plans::MEAL_TYPES as $code => $label ) : ?>
						<label style="margin-right:1.5em"><input type="checkbox" name="pz_meal_types[]" value="<?php echo esc_attr( $code ); ?>" <?php checked( in_array( $code, $types, true ) ); ?>> <?php echo esc_html( $label ); ?></label>
					<?php endforeach; ?>
					<p class="description"><?php esc_html_e( 'The weekly template only offers this meal for the meal types ticked here.', 'pazhamei-core' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Nutrition', 'pazhamei-core' ); ?></th>
				<td>
					<?php foreach ( self::NUTRITION as $key => $label ) : ?>
						<?php $value = get_post_meta( $post->ID, $key, true ); ?>
						<label style="display:inline-block;margin:0 1.5em .5em 0"><?php echo esc_html( $label ); ?><br>
							<input type="number" min="0" step="1" class="small-text" name="<?php echo esc_attr( 'pz' . $key ); ?>" value="<?php echo esc_attr( '' === $value ? '' : (string) (int) $value ); ?>">
						</label>
					<?php endforeach; ?>
					<p class="description"><?php esc_html_e( 'All optional. Leave a value empty to hide it from customers.', 'pazhamei-core' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Contains', 'pazhamei-core' ); ?></th>
				<td>
					<?php foreach ( AllergenRepository::all() as $id => $name ) : ?>
						<label style="display:inline-block;margin:0 1.5em .4em 0"><input type="checkbox" name="pz_contains[]" value="<?php echo esc_attr( (string) $id ); ?>" <?php checked( in_array( $id, $contains, true ) ); ?>> <?php echo esc_html( $name ); ?></label>
					<?php endforeach; ?>
					<p class="description"><?php esc_html_e( 'Shown to customers on the menu, for information only.', 'pazhamei-core' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Unavailable', 'pazhamei-core' ); ?></th>
				<td>
					<label><input type="checkbox" name="pz_unavailable" value="1" <?php checked( (bool) get_post_meta( $post->ID, '_pz_unavailable', true ) ); ?>> <?php esc_html_e( 'This meal can’t be cooked for now', 'pazhamei-core' ); ?></label>
					<p class="description">
						<?php esc_html_e( 'New drafts leave it out.', 'pazhamei-core' ); ?>
						<a href="<?php echo esc_url( AdminUi::url( MealSwapPage::SLUG, array( 'meal' => $post->ID ) ) ); ?>"><?php esc_html_e( 'Replace it on future menus', 'pazhamei-core' ); ?></a>
					</p>
				</td>
			</tr>
		</table>
		<?php
	}

	/**
	 * Save the box.
	 *
	 * @param int     $post_id Meal ID.
	 * @param WP_Post $post    Meal.
	 */
	public static function save( int $post_id, WP_Post $post ): void {
		if ( ! isset( $_POST[ self::NONCE ] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( (string) $_POST[ self::NONCE ] ) ), self::NONCE ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) || self::TYPE !== $post->post_type ) {
			return;
		}

		$slot = sanitize_key( wp_unslash( (string) ( $_POST['pz_slot'] ?? '' ) ) );
		update_post_meta( $post_id, '_pz_slot', MealSlots::is_slot( $slot ) ? $slot : '' );

		$types = array_map( 'sanitize_key', (array) wp_unslash( $_POST['pz_meal_types'] ?? array() ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Sanitised by sanitize_key, then checked against the list.
		$types = array_values( array_intersect( array_keys( Plans::MEAL_TYPES ), array_map( 'strtoupper', $types ) ) );
		update_post_meta( $post_id, '_pz_meal_types', $types );

		foreach ( array_keys( self::NUTRITION ) as $key ) {
			$raw = isset( $_POST[ 'pz' . $key ] ) ? trim( sanitize_text_field( wp_unslash( (string) $_POST[ 'pz' . $key ] ) ) ) : '';
			if ( '' === $raw ) {
				delete_post_meta( $post_id, $key );
			} else {
				update_post_meta( $post_id, $key, absint( $raw ) );
			}
		}

		$known    = array_keys( AllergenRepository::all() );
		$contains = array_values( array_intersect( $known, array_map( 'absint', (array) wp_unslash( $_POST['pz_contains'] ?? array() ) ) ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- absint, then checked against the list.
		update_post_meta( $post_id, '_pz_contains', $contains );

		update_post_meta( $post_id, '_pz_unavailable', empty( $_POST['pz_unavailable'] ) ? 0 : 1 );
	}

	/**
	 * List columns: slot, types, unavailable.
	 *
	 * @param array<string, string> $columns Columns.
	 * @return array<string, string>
	 */
	public static function columns( array $columns ): array {
		$date = $columns['date'] ?? null;
		unset( $columns['date'] );
		$columns['pz_slot']   = __( 'Slot', 'pazhamei-core' );
		$columns['pz_types']  = __( 'Suitable for', 'pazhamei-core' );
		$columns['pz_status'] = __( 'Available', 'pazhamei-core' );
		if ( null !== $date ) {
			$columns['date'] = $date;
		}
		return $columns;
	}

	/**
	 * Print a list column.
	 *
	 * @param string $column  Column key.
	 * @param int    $post_id Meal ID.
	 */
	public static function column( string $column, int $post_id ): void {
		if ( 'pz_slot' === $column ) {
			echo esc_html( MealSlots::label( (string) get_post_meta( $post_id, '_pz_slot', true ) ) ?: '—' );
		} elseif ( 'pz_types' === $column ) {
			$labels = array_map( static fn( $t ) => Plans::MEAL_TYPES[ $t ] ?? $t, (array) get_post_meta( $post_id, '_pz_meal_types', true ) );
			echo esc_html( $labels ? implode( ', ', $labels ) : '—' );
		} elseif ( 'pz_status' === $column ) {
			echo get_post_meta( $post_id, '_pz_unavailable', true ) ? '<strong style="color:#b32d2e">' . esc_html__( 'Unavailable', 'pazhamei-core' ) . '</strong>' : esc_html__( 'Yes', 'pazhamei-core' );
		}
	}
}
