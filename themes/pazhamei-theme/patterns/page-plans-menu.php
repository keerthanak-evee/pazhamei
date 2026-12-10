<?php
/**
 * Title: Plans: This week's menu (Veg, Non-Veg, Mixed tabs)
 * Slug: pazhamei/page-plans-menu
 * Categories: pazhamei-pages
 * Description: Three meal types as tabs, each showing the published menu for the week (pz/menu-sample block: Day, Grain, Protein, Gravy, Vegetables, Finish). "Menu coming soon" until a menu is published. No prices.
 * Viewport Width: 1400
 *
 * @package pazhamei-theme
 */

$pz_tabs = array(
	'Vegetarian'     => 'VEG',
	'Non-Vegetarian' => 'NONVEG',
	'Mixed'          => 'MIXED',
);
?>
<!-- wp:group {"anchor":"menu","align":"full","className":"pz-paper-section","style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|60"}}},"layout":{"type":"constrained"}} -->
<div id="menu" class="wp-block-group alignfull pz-paper-section" style="padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--60)"><!-- wp:heading {"textAlign":"center","align":"wide","className":"pz-section-title"} -->
<h2 class="wp-block-heading alignwide has-text-align-center pz-section-title">Select your dietary preference &amp; explore the menu</h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"align":"center"} -->
<p class="has-text-align-center"><span class="pz-stamp">This week’s menu</span></p>
<!-- /wp:paragraph -->

<!-- wp:group {"align":"wide","className":"is-style-pz-tabs pz-reveal","layout":{"type":"default"}} -->
<div class="wp-block-group alignwide is-style-pz-tabs pz-reveal"><?php foreach ( $pz_tabs as $pz_label => $pz_code ) : ?><!-- wp:group {"layout":{"type":"default"}} -->
<div class="wp-block-group"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading"><?php echo esc_html( $pz_label ); ?></h3>
<!-- /wp:heading -->

<!-- wp:pz/menu-sample {"mealType":"<?php echo esc_attr( $pz_code ); ?>"} /--></div>
<!-- /wp:group --><?php endforeach; ?></div>
<!-- /wp:group --></div>
<!-- /wp:group -->
