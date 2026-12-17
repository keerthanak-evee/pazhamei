<?php
/**
 * Title: Header: emblem and name
 * Slug: pazhamei/header-brand
 * Categories: header
 * Inserter: no
 * Description: The "P" emblem (transparent) beside the PAZHAMEI wordmark, for the cream header. The full logo is in the footer.
 *
 * @package pazhamei-theme
 */

// The emblem from the Media Library (imported by `wp pz install-pages`), or the theme's copy until then.
$pz_emblem     = pz_theme_image( 'logo-emblem', 'full' );
$pz_emblem_url = '' !== $pz_emblem['url'] ? $pz_emblem['url'] : get_theme_file_uri( 'assets/images/logo-emblem.png' );
$pz_emblem_id  = (int) $pz_emblem['id'];
$pz_image_attr = array(
	'width'           => '44px',
	'height'          => '44px',
	'sizeSlug'        => 'full',
	'linkDestination' => 'custom',
	'className'       => 'pz-header-emblem',
);
if ( $pz_emblem_id > 0 ) {
	$pz_image_attr = array( 'id' => $pz_emblem_id ) + $pz_image_attr;
}
?>
<!-- wp:group {"className":"pz-header-brand","style":{"spacing":{"blockGap":"0.6rem"}},"layout":{"type":"flex","flexWrap":"nowrap"}} -->
<div class="wp-block-group pz-header-brand"><!-- wp:image <?php echo wp_json_encode( $pz_image_attr, JSON_UNESCAPED_SLASHES ); ?> -->
<figure class="wp-block-image size-full is-resized pz-header-emblem"><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><img src="<?php echo esc_url( $pz_emblem_url ); ?>" alt="<?php echo esc_attr__( 'PAZHAMEI home', 'pazhamei-theme' ); ?>"<?php echo $pz_emblem_id > 0 ? ' class="wp-image-' . (int) $pz_emblem_id . '"' : ''; ?> style="width:44px;height:44px"/></a></figure>
<!-- /wp:image -->

<!-- wp:site-title {"level":0} /--></div>
<!-- /wp:group -->
