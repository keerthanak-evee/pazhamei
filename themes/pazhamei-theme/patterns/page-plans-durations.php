<?php
/**
 * Title: Plans: Choose your subscription duration
 * Slug: pazhamei/page-plans-durations
 * Categories: pazhamei-pages
 * Description: Wine band with the pincode checker (hidden while Served pincodes is empty) and the pz/plan-cards block (Trial, 6-day, 26-day). Visitors see Enquire and no prices.
 * Viewport Width: 1400
 *
 * @package pazhamei-theme
 */

?>
<!-- wp:group {"align":"full","className":"pz-plans-band","style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|60"}}},"backgroundColor":"hero-maroon","layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull pz-plans-band has-hero-maroon-background-color has-background" style="padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--60)"><!-- wp:heading {"textAlign":"center","align":"wide","className":"pz-section-title","textColor":"cream"} -->
<h2 class="wp-block-heading alignwide has-text-align-center pz-section-title has-cream-color has-text-color">Choose your subscription duration</h2>
<!-- /wp:heading -->

<!-- wp:pz/pincode-check {"className":"pz-pincode-check--band","style":{"spacing":{"margin":{"bottom":"var:preset|spacing|50"}}}} /-->

<!-- wp:pz/plan-cards {"align":"wide","className":"pz-reveal-stagger"} /-->

<!-- wp:paragraph {"align":"center","fontSize":"small"} -->
<p class="has-text-align-center has-small-font-size">Prices are shown once you sign in. Skip or pause by <span data-pz="cutoff_time">8:00 PM</span> the day before, and the days move to the end of your plan. <a href="/faq/">Read the kitchen rules</a></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->
