<?php
/**
 * The sample menu tables on the Plans page are plain core Table blocks with
 * the "Menu table" style. When such a table is shown, this adds:
 * - data-label on every cell (the column's heading), so on phones each day
 *   becomes a small card of "Grain  Ponni rice" lines;
 * - the veg or non-veg mark in front of the caption, for tables with the
 *   class pz-diet-veg, pz-diet-nonveg or pz-diet-mixed (both marks).
 * The owner edits the tables freely; nothing here reads menu data.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Storefront;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Phone labels and diet marks for "Menu table" tables.
 */
final class MenuTable {

	/** The block style that marks a menu table. */
	const STYLE = 'is-style-pz-menu-table';

	/**
	 * Hook in.
	 */
	public static function register(): void {
		add_filter( 'render_block_core/table', array( self::class, 'render' ), 10, 2 );
	}

	/**
	 * Filter a rendered core/table block.
	 *
	 * @param string $html  Rendered block.
	 * @param array  $block Block data.
	 * @return string
	 */
	public static function render( $html, $block ): string {
		$class = (string) ( $block['attrs']['className'] ?? '' );
		if ( false === strpos( $class, self::STYLE ) ) {
			return (string) $html;
		}
		$html = self::label_cells( (string) $html );
		foreach ( array( 'pz-diet-veg' => 'VEG', 'pz-diet-nonveg' => 'NONVEG', 'pz-diet-mixed' => 'MIXED' ) as $diet_class => $type ) {
			if ( preg_match( '/(^|\s)' . $diet_class . '(\s|$)/', $class ) ) {
				$html = self::add_mark( $html, $type );
			}
		}
		return $html;
	}

	/**
	 * Copy each column's heading onto its body cells as data-label.
	 *
	 * @param string $html Table HTML.
	 * @return string
	 */
	public static function label_cells( string $html ): string {
		if ( ! preg_match( '#<thead>(.*?)</thead>#s', $html, $head ) ) {
			return $html;
		}
		preg_match_all( '#<th[^>]*>(.*?)</th>#s', $head[1], $th );
		$labels = array();
		foreach ( $th[1] as $cell ) {
			$labels[] = trim( html_entity_decode( strip_tags( $cell ), ENT_QUOTES, 'UTF-8' ) );
		}
		if ( ! $labels ) {
			return $html;
		}

		// Each body row: number its cells and add the matching heading.
		return (string) preg_replace_callback(
			'#<tbody>(.*?)</tbody>#s',
			static function ( array $body ) use ( $labels ): string {
				$rows = preg_replace_callback(
					'#<tr>(.*?)</tr>#s',
					static function ( array $row ) use ( $labels ): string {
						$column = 0;
						$cells  = preg_replace_callback(
							'#<td(?![^>]*data-label)#',
							static function () use ( $labels, &$column ): string {
								$label = $labels[ $column ] ?? '';
								++$column;
								return '' === $label ? '<td' : '<td data-label="' . htmlspecialchars( $label, ENT_QUOTES, 'UTF-8' ) . '"';
							},
							$row[1]
						);
						return '<tr>' . $cells . '</tr>';
					},
					$body[1]
				);
				return '<tbody>' . $rows . '</tbody>';
			},
			$html
		);
	}

	/**
	 * Put the veg or non-veg mark at the start of the caption.
	 *
	 * @param string $html Table HTML.
	 * @param string $type VEG or NONVEG.
	 * @return string
	 */
	public static function add_mark( string $html, string $type ): string {
		$mark = Icons::diet_mark( $type, 14 );
		if ( '' === $mark || false !== strpos( $html, 'pz-diet-mark' ) ) {
			return $html;
		}
		return (string) preg_replace_callback( '#<figcaption[^>]*>#', static fn( array $m ): string => $m[0] . $mark . ' ', $html, 1 );
	}
}
