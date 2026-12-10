<?php
/**
 * Front-end output of the pz/diet-mark block: the veg / non-veg square-dot mark
 * (Storefront\Icons::diet_mark), with a hidden label for screen readers.
 *
 * Variables WordPress provides: $attributes, $content, $block.
 *
 * @package Pazhamei
 */

use Pazhamei\Storefront\Icons;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pz_mark = Icons::diet_mark( (string) ( $attributes['type'] ?? 'VEG' ), 18, true );
if ( '' === $pz_mark ) {
	return;
}
printf( '<div %s>%s</div>', get_block_wrapper_attributes( array( 'class' => 'pz-diet-mark-block' ) ), $pz_mark ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes the wrapper; the mark is fixed SVG.
