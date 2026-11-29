<?php
/**
 * Title: Customer: Meals
 * Slug: pazhamei/account-meals
 * Categories: pazhamei-account
 * Description: /account/meals. Hero, the three meal-type cards and the weekly menu table (this week and next week), with your meal type marked.
 * Viewport Width: 1400
 *
 * @package pazhamei-theme
 */

?>
<!-- wp:group {"align":"full","className":"pz-page-hero","style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|50"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull pz-page-hero" style="padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--50)"><!-- wp:columns {"verticalAlignment":"center","align":"wide","style":{"spacing":{"blockGap":{"left":"8%"}}}} -->
<div class="wp-block-columns alignwide are-vertically-aligned-center"><!-- wp:column {"verticalAlignment":"center","width":"56%","className":"pz-reveal"} -->
<div class="wp-block-column is-vertically-aligned-center pz-reveal" style="flex-basis:56%"><!-- wp:heading {"level":1} -->
<h1 class="wp-block-heading">Our rotating<br><em>lunch menu</em></h1>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Monday to Saturday lunches from Guindy. See the dishes in each box, with calories and allergens, for this week and the next.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"center","width":"44%"} -->
<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:44%"><?php echo pz_theme_image_block( 'hero-lunch', 'is-style-pz-arch' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside the helper. ?></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","style":{"spacing":{"padding":{"top":"var:preset|spacing|40","bottom":"var:preset|spacing|70"}}},"layout":{"type":"constrained","contentSize":"1200px"}} -->
<div class="wp-block-group alignfull" style="padding-top:var(--wp--preset--spacing--40);padding-bottom:var(--wp--preset--spacing--70)"><!-- wp:pz/menu-week /--></div>
<!-- /wp:group -->
