<?php
/**
 * Title: Kitchen: Dashboard
 * Slug: pazhamei/kitchen-dashboard
 * Categories: pazhamei-kitchen
 * Description: /kitchen. A dark kitchen band with the page title, then today's and tomorrow's Veg / Non-Veg / Mixed counts (pz/kitchen-counts).
 * Viewport Width: 1400
 *
 * @package pazhamei-theme
 */

?>
<!-- wp:group {"align":"full","className":"pz-kitchen-band","style":{"spacing":{"padding":{"top":"var:preset|spacing|50","bottom":"var:preset|spacing|50"}}},"backgroundColor":"espresso","textColor":"kora","layout":{"type":"constrained","contentSize":"1200px"}} -->
<div class="wp-block-group alignfull pz-kitchen-band has-kora-color has-espresso-background-color has-text-color has-background" style="padding-top:var(--wp--preset--spacing--50);padding-bottom:var(--wp--preset--spacing--50)"><!-- wp:paragraph {"className":"pz-stamp"} -->
<p class="pz-stamp">Guindy kitchen</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":1,"textColor":"kora"} -->
<h1 class="wp-block-heading has-kora-color has-text-color">Today and tomorrow</h1>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>How many Veg, Non-Veg and Mixed lunches to make. Tomorrow’s numbers are final after the 8 pm lock.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","style":{"spacing":{"padding":{"top":"var:preset|spacing|50","bottom":"var:preset|spacing|70"}}},"layout":{"type":"constrained","contentSize":"1200px"}} -->
<div class="wp-block-group alignfull" style="padding-top:var(--wp--preset--spacing--50);padding-bottom:var(--wp--preset--spacing--70)"><!-- wp:pz/kitchen-counts /--></div>
<!-- /wp:group -->
