<?php
/**
 * Dashboard part: the Kitchen story card.
 *
 * Content comes from Pazhamei → Settings (title, short text, link, picture).
 * Hidden while the title is empty.
 *
 * @package Pazhamei
 */

use Pazhamei\Settings;
use Pazhamei\Storefront\Icons;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pz_story_title = trim( (string) Settings::get( 'story_title' ) );
if ( '' === $pz_story_title ) {
	return;
}
$pz_story_text  = trim( (string) Settings::get( 'story_text' ) );
$pz_story_link  = trim( (string) Settings::get( 'story_link' ) );
$pz_story_image = (int) Settings::get( 'story_image_id' );
?>
<section class="pz-dash__story<?php echo $pz_story_image ? ' has-image' : ''; ?>" aria-label="<?php esc_attr_e( 'Kitchen stories', 'pazhamei-core' ); ?>">
	<div class="pz-dash__story-text">
		<p class="pz-dash__story-label"><?php echo Icons::svg( 'utensils', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Kitchen stories', 'pazhamei-core' ); ?></p>
		<h2><?php echo esc_html( $pz_story_title ); ?></h2>
		<?php if ( '' !== $pz_story_text ) : ?>
			<p><?php echo esc_html( $pz_story_text ); ?></p>
		<?php endif; ?>
		<?php if ( '' !== $pz_story_link ) : ?>
			<a class="pz-dash__link" href="<?php echo esc_url( $pz_story_link ); ?>"><?php esc_html_e( 'Read the story', 'pazhamei-core' ); ?><?php echo Icons::svg( 'arrow-right', 14 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?></a>
		<?php endif; ?>
	</div>
	<?php if ( $pz_story_image ) : ?>
		<?php echo wp_get_attachment_image( $pz_story_image, 'large', false, array( 'class' => 'pz-dash__story-image', 'alt' => '', 'loading' => 'lazy' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes this. ?>
	<?php endif; ?>
</section>
