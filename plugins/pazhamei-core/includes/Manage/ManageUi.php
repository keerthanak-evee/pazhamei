<?php
/**
 * ManageUi: small helpers shared by the admin portal (/manage) blocks.
 *
 * The left-pane items, the "is this person allowed here" check, the opening of
 * the Interactivity API wrapper (with the shared error and confirmation
 * lines), and the one-line action form every screen uses: a reason box that
 * is always required, any extra fields, and a button. Forms are plain HTML;
 * assets/js/manage.js sends them to the REST route.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Manage;

use Pazhamei\Rest\PortalState;
use Pazhamei\Storefront\Icons;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shared pieces of the admin portal screens.
 */
final class ManageUi {

	/**
	 * The pages in the left pane: path, icon, label. A page is added here once its screen exists.
	 *
	 * @var array<int, array{0: string, 1: string, 2: string}>
	 */
	public const PAGES = array(
		array( '/manage/', 'grid', 'Dashboard' ),
		array( '/manage/deliveries/', 'truck', 'Deliveries' ),
		array( '/manage/customers/', 'user', 'Customers' ),
		array( '/manage/enquiries/', 'mail', 'Enquiries' ),
		array( '/manage/support/', 'headset', 'Support' ),
		array( '/manage/subscriptions/', 'utensils', 'Packs' ),
		array( '/manage/order-list/', 'receipt', 'Orders' ),
		array( '/manage/menu/', 'sun', 'Menus' ),
		array( '/manage/plans/', 'calendar', 'Plans' ),
		array( '/manage/coupons/', 'diamond', 'Coupons' ),
		array( '/manage/areas/', 'location', 'Delivery areas' ),
		array( '/manage/settings/', 'bars', 'Settings' ),
	);

	/**
	 * Can the signed-in person use the admin portal? (pz_admin or administrator, by capability.)
	 */
	public static function allowed(): bool {
		return is_user_logged_in() && current_user_can( 'pz_manage_subscriptions' ) && current_user_can( 'pz_manage_customers' );
	}

	/**
	 * Is this page path one that already has a screen? (Alerts link only to built pages.)
	 *
	 * @param string $path Site path, e.g. '/manage/deliveries/'.
	 */
	public static function is_built( string $path ): bool {
		foreach ( self::PAGES as $page ) {
			if ( $page[0] === $path ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Give the page its Interactivity state (address and nonce for the REST calls).
	 * Call once at the top of each /manage block.
	 */
	public static function boot(): void {
		wp_interactivity_state( 'pz/manage', PortalState::api() );
	}

	/**
	 * The error and confirmation lines every screen shows at the top.
	 */
	public static function messages(): string {
		return '<p class="pz-m-flash" role="status" data-wp-bind--hidden="!state.flash" data-wp-text="state.flash" hidden></p>'
			. '<p class="pz-m-error" role="alert" data-wp-bind--hidden="!state.error" data-wp-text="state.error" hidden></p>';
	}

	/**
	 * One action form inside a closed <details>: the reason box (always required),
	 * extra fields, and the button. Nothing is sent until the admin presses the button.
	 *
	 * @param string $op       Action name (see Services\ManageActions).
	 * @param int    $customer Customer ID.
	 * @param string $label    Button and summary text.
	 * @param string $fields   Extra fields as HTML already escaped by the caller.
	 * @param array  $options  confirm (browser confirmation text), class (extra CSS class), hint (small text).
	 * @return string HTML.
	 */
	public static function action( string $op, int $customer, string $label, string $fields = '', array $options = array() ): string {
		$confirm = (string) ( $options['confirm'] ?? '' );
		$class   = 'pz-m-act' . ( ! empty( $options['class'] ) ? ' ' . $options['class'] : '' );
		$html    = '<details class="' . esc_attr( $class ) . '"><summary>' . esc_html( $label ) . '</summary>';
		$html   .= '<form class="pz-m-form" data-customer="' . esc_attr( (string) $customer ) . '" data-op="' . esc_attr( $op ) . '"'
			. ( '' !== $confirm ? ' data-confirm="' . esc_attr( $confirm ) . '"' : '' )
			. ' data-wp-on--submit="actions.submit">';
		$html   .= $fields;
		if ( ! empty( $options['hint'] ) ) {
			$html .= '<small class="pz-m-hint">' . esc_html( (string) $options['hint'] ) . '</small>';
		}
		$html   .= '<label class="pz-m-field"><span>' . esc_html__( 'Reason (saved in the change log)', 'pazhamei-core' ) . '</span>'
			. '<input type="text" name="reason" required minlength="3" maxlength="255" autocomplete="off"></label>';
		$html   .= '<button type="submit" class="pz-m-btn" data-wp-bind--disabled="state.busy">' . esc_html( $label ) . '</button>';
		$html   .= '</form></details>';
		return $html;
	}

	/**
	 * A form sent to a /manage REST route (not tied to one customer).
	 *
	 * @param string $endpoint Route under /pz/v1/, e.g. 'manage/plans'.
	 * @param string $op       Action name the route understands.
	 * @param string $fields   Fields as HTML already escaped by the caller.
	 * @param string $button   Button text.
	 * @param array  $options  confirm (browser confirmation text), class (extra CSS class).
	 * @return string HTML.
	 */
	public static function form( string $endpoint, string $op, string $fields, string $button, array $options = array() ): string {
		$confirm = (string) ( $options['confirm'] ?? '' );
		return '<form class="pz-m-form ' . esc_attr( (string) ( $options['class'] ?? '' ) ) . '" data-endpoint="' . esc_attr( $endpoint ) . '" data-op="' . esc_attr( $op ) . '"'
			. ( '' !== $confirm ? ' data-confirm="' . esc_attr( $confirm ) . '"' : '' )
			. ' data-wp-on--submit="actions.submit">' . $fields
			. '<button type="submit" class="pz-m-btn" data-wp-bind--disabled="state.busy">' . esc_html( $button ) . '</button></form>';
	}

	/**
	 * A button that downloads a CSV from a route answering { text }.
	 *
	 * @param string $endpoint Route under /pz/v1/.
	 * @param string $filename File name offered to the browser.
	 * @param string $label    Button text.
	 * @return string HTML.
	 */
	public static function download( string $endpoint, string $filename, string $label ): string {
		return '<button type="button" class="pz-m-link-btn" data-endpoint="' . esc_attr( $endpoint ) . '" data-filename="' . esc_attr( $filename ) . '" data-wp-on--click="actions.download" data-wp-bind--disabled="state.busy">' . esc_html( $label ) . '</button>';
	}

	/**
	 * A small labelled field for an action form.
	 *
	 * @param string $name  Field name.
	 * @param string $label Label text.
	 * @param string $input The input element HTML (escaped by the caller).
	 */
	public static function field( string $name, string $label, string $input ): string {
		return '<label class="pz-m-field"><span>' . esc_html( $label ) . '</span>' . $input . '</label>';
	}

	/**
	 * A photo or PDF picker: a hidden field with the attachment ID, a preview, and a button that
	 * uploads the chosen file through POST /pz/v1/manage/media (assets/js/manage.js).
	 *
	 * @param string $name    Field name that carries the attachment ID.
	 * @param int    $id      Current attachment ID (0 = none).
	 * @param string $kind    'image' or 'pdf'.
	 * @param string $label   Text on the choose button.
	 * @return string HTML.
	 */
	public static function photo( string $name, int $id, string $kind = 'image', string $label = '' ): string {
		$view = '';
		if ( $id > 0 && 'pdf' === $kind ) {
			$view = esc_html( basename( (string) get_attached_file( $id ) ) );
		} elseif ( $id > 0 ) {
			$url  = wp_get_attachment_image_url( $id, 'thumbnail' );
			$view = $url ? '<img src="' . esc_url( $url ) . '" alt="">' : '';
		}
		$label = '' !== $label ? $label : ( 'pdf' === $kind ? __( 'Choose PDF', 'pazhamei-core' ) : __( 'Choose photo', 'pazhamei-core' ) );
		return '<div class="pz-m-photo" data-kind="' . esc_attr( $kind ) . '"><input type="hidden" name="' . esc_attr( $name ) . '" value="' . esc_attr( (string) $id ) . '">'
			. '<span class="pz-m-photo__view">' . $view . '</span>'
			. '<label class="pz-m-link-btn">' . esc_html( $label ) . '<input type="file" accept="' . esc_attr( 'pdf' === $kind ? 'application/pdf' : 'image/jpeg,image/png,image/webp' ) . '" data-wp-on--change="actions.upload"></label> '
			. '<button type="button" class="pz-m-link-btn" data-wp-on--click="actions.clearPhoto">' . esc_html__( 'Remove', 'pazhamei-core' ) . '</button></div>';
	}

	/**
	 * A select of the dishes that fit a plate slot and meal type (a dish already chosen stays listed).
	 *
	 * @param string                           $name     Field name.
	 * @param array<int, array<string, mixed>> $meals    All dishes (Services\MealCatalog::all()).
	 * @param string                           $slot     Plate slot.
	 * @param string                           $type     Meal type.
	 * @param int                              $selected Chosen dish ID.
	 * @return string HTML.
	 */
	public static function meal_select( string $name, array $meals, string $slot, string $type, int $selected ): string {
		$html = '<select name="' . esc_attr( $name ) . '" aria-label="' . esc_attr( $name ) . '"><option value="0">' . esc_html__( 'None', 'pazhamei-core' ) . '</option>';
		foreach ( $meals as $meal ) {
			$fits = $meal['slot'] === $slot && in_array( $type, $meal['types'], true );
			if ( ! $fits && $meal['id'] !== $selected ) {
				continue;
			}
			$note  = $meal['unavailable'] ? ' (unavailable)' : ( $fits ? '' : ' (does not fit: change it)' );
			$html .= '<option value="' . esc_attr( (string) $meal['id'] ) . '"' . selected( $selected, $meal['id'], false ) . '>' . esc_html( $meal['name'] . $note ) . '</option>';
		}
		return $html . '</select>';
	}

	/**
	 * A coloured status chip.
	 *
	 * @param string $text  Text.
	 * @param string $level ok, warn, bad or mute.
	 */
	public static function chip( string $text, string $level = 'mute' ): string {
		return '<span class="pz-m-chip pz-m-chip--' . esc_attr( $level ) . '">' . esc_html( $text ) . '</span>';
	}

	/**
	 * An inline icon (fixed SVG from our own list).
	 *
	 * @param string $name Icon name.
	 * @param int    $size Pixels.
	 */
	public static function icon( string $name, int $size = 18 ): string {
		return Icons::svg( $name, $size );
	}

	/**
	 * ₹ with Indian digit grouping (₹1,23,456).
	 *
	 * @param float $amount Amount in rupees.
	 */
	public static function money( float $amount ): string {
		return \Pazhamei\Domain\Money::rupees( $amount );
	}
}
