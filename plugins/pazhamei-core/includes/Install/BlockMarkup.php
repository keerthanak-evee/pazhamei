<?php
/**
 * BlockMarkup: writes core block markup for the page installer.
 *
 * Pages are stored as block markup (the HTML with <!-- wp:... --> comments that
 * the block editor saves). These helpers write that markup exactly as the
 * editor would, so the installed pages open without "invalid block" warnings.
 *
 * Text passed in is written by us (not by visitors). Plain-text arguments are
 * escaped; arguments named $html may contain simple inline tags like <a> and <strong>.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Install;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Small builders for core blocks.
 */
final class BlockMarkup {

	/**
	 * Heading block.
	 *
	 * @param string $text  Heading text.
	 * @param int    $level 2 to 4.
	 */
	public static function heading( string $text, int $level = 2 ): string {
		$attrs = 2 === $level ? '' : ' {"level":' . $level . '}';
		return "<!-- wp:heading{$attrs} -->\n<h{$level} class=\"wp-block-heading\">" . esc_html( $text ) . "</h{$level}>\n<!-- /wp:heading -->";
	}

	/**
	 * Paragraph block.
	 *
	 * @param string $html Paragraph content (inline HTML allowed).
	 */
	public static function paragraph( string $html ): string {
		return "<!-- wp:paragraph -->\n<p>" . wp_kses_post( $html ) . "</p>\n<!-- /wp:paragraph -->";
	}

	/**
	 * The yellow "DRAFT – review before launch" note at the top of a page.
	 *
	 * @param string $text Note text.
	 */
	public static function draft_note( string $text = 'DRAFT – review before launch' ): string {
		return "<!-- wp:paragraph {\"style\":{\"typography\":{\"fontWeight\":\"700\"}},\"backgroundColor\":\"turmeric-light\"} -->\n"
			. '<p class="has-turmeric-light-background-color has-background" style="font-weight:700">' . esc_html( $text ) . "</p>\n<!-- /wp:paragraph -->";
	}

	/**
	 * Small grey line, e.g. "Effective date: 17 December 2026".
	 *
	 * @param string $html Inline HTML.
	 */
	public static function small( string $html ): string {
		return "<!-- wp:paragraph {\"className\":\"pz-effective-date\",\"fontSize\":\"small\"} -->\n<p class=\"pz-effective-date has-small-font-size\">" . wp_kses_post( $html ) . "</p>\n<!-- /wp:paragraph -->";
	}

	/**
	 * A bold note in a cream box (the closing line of each policy).
	 *
	 * @param string $html Inline HTML.
	 */
	public static function note( string $html ): string {
		return "<!-- wp:paragraph {\"className\":\"pz-policy-note\",\"style\":{\"typography\":{\"fontWeight\":\"700\"}},\"backgroundColor\":\"cream\",\"textColor\":\"maroon\"} -->\n"
			. '<p class="pz-policy-note has-maroon-color has-cream-background-color has-text-color has-background" style="font-weight:700">' . wp_kses_post( $html ) . "</p>\n<!-- /wp:paragraph -->";
	}

	/**
	 * A group of blocks with a class, e.g. "pz-if-grievance" (left out of the page while that setting is empty).
	 *
	 * @param string   $class_name Class name.
	 * @param string[] $blocks     Inner block markup.
	 */
	public static function group( string $class_name, array $blocks ): string {
		return "<!-- wp:group {\"className\":\"" . esc_attr( $class_name ) . "\",\"layout\":{\"type\":\"constrained\"}} -->\n<div class=\"wp-block-group " . esc_attr( $class_name ) . "\">"
			. implode( "\n\n", $blocks ) . "</div>\n<!-- /wp:group -->";
	}

	/**
	 * Bulleted list block.
	 *
	 * @param string[] $items Items (inline HTML allowed).
	 */
	public static function list( array $items ): string {
		$out = "<!-- wp:list -->\n<ul class=\"wp-block-list\">";
		foreach ( $items as $item ) {
			$out .= "<!-- wp:list-item -->\n<li>" . wp_kses_post( $item ) . "</li>\n<!-- /wp:list-item -->";
		}
		return $out . "</ul>\n<!-- /wp:list -->";
	}

	/**
	 * Details block (one FAQ question).
	 *
	 * @param string $question Summary line.
	 * @param string $html     Answer (inline HTML allowed).
	 */
	public static function details( string $question, string $html ): string {
		return "<!-- wp:details -->\n<details class=\"wp-block-details\"><summary>" . esc_html( $question ) . '</summary>'
			. self::paragraph( $html ) . "</details>\n<!-- /wp:details -->";
	}

	/**
	 * A block that renders on the server, with no attributes (for example pz/plan-cards).
	 *
	 * @param string $name Block name.
	 * @param string $json Attributes as JSON, or ''.
	 */
	public static function dynamic( string $name, string $json = '' ): string {
		return "<!-- wp:{$name}" . ( '' !== $json ? ' ' . $json : '' ) . ' /-->';
	}

	/**
	 * Join blocks with blank lines, as the editor does.
	 *
	 * @param string[] $blocks Block markup.
	 */
	public static function join( array $blocks ): string {
		return implode( "\n\n", $blocks ) . "\n";
	}
}
