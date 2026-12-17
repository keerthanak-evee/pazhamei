<?php
/**
 * Title: About Us: Hero
 * Slug: pazhamei/page-about-hero
 * Categories: pazhamei-pages
 * Description: "About us" label, the big title and the owner's opening paragraphs on the left; a tall arch photo on the right.
 * Viewport Width: 1400
 *
 * Text: docs/content/about-us-and-faqs.pdf, page 1 (owner, 17 Dec 2026).
 *
 * @package pazhamei-theme
 */

?>
<!-- wp:group {"align":"full","className":"pz-page-hero","style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|60"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull pz-page-hero" style="padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--60)"><!-- wp:columns {"verticalAlignment":"center","align":"wide","style":{"spacing":{"blockGap":{"left":"8%"}}}} -->
<div class="wp-block-columns alignwide are-vertically-aligned-center"><!-- wp:column {"verticalAlignment":"center","width":"58%","className":"pz-reveal"} -->
<div class="wp-block-column is-vertically-aligned-center pz-reveal" style="flex-basis:58%"><!-- wp:paragraph {"className":"pz-eyebrow"} -->
<p class="pz-eyebrow">About us</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":1} -->
<h1 class="wp-block-heading">A little of yesterday,<br><em>made meaningful for today.</em></h1>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Some flavours stay with us long after a meal is over. The aroma of a familiar dish, the sound of a busy kitchen and the comfort of food made with care can take us straight back home. These are the little things that make food more than something we eat. They are part of our memories.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>Life today moves quickly. We order in, eat out, try new cuisines and enjoy the convenience that comes with it. There is nothing wrong with that. But every now and then, many of us find ourselves missing the simple comfort of home cooked food. The kind of food that feels familiar, satisfying and close to our roots.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>That feeling is where PAZHAMEI begins. We wanted to bring the heart of traditional food into everyday life in a way that works for the way people live today. Not by asking people to slow everything down, but by making room for tradition in their busy routines.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"center","width":"42%"} -->
<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:42%"><?php echo pz_theme_image_block( 'about-vessels', 'is-style-pz-arch pz-arch-tall' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside the helper. ?></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:group -->
