<?php
/**
 * Title: Customer: Meals
 * Slug: pazhamei/account-meals
 * Categories: pazhamei-account
 * Description: /account/meals. The Lunch menu (tabs, weeks, day card), "Choose your plan" (#plans) and the "Ask the Porur kitchen" banner. General information only; nothing personal.
 * Viewport Width: 1400
 *
 * @package pazhamei-theme
 */

?>
<!-- wp:group {"align":"full","className":"pz-meals-page","style":{"spacing":{"padding":{"top":"var:preset|spacing|40","bottom":"var:preset|spacing|70"}}},"layout":{"type":"constrained","contentSize":"1340px"}} -->
<div class="wp-block-group alignfull pz-meals-page" style="padding-top:var(--wp--preset--spacing--40);padding-bottom:var(--wp--preset--spacing--70)"><!-- wp:pz/lunch-menu /-->

<!-- wp:pz/plan-choices {"style":{"spacing":{"margin":{"top":"var:preset|spacing|60"}}}} /-->

<!-- wp:group {"className":"pz-ask","style":{"spacing":{"margin":{"top":"var:preset|spacing|60"}}},"layout":{"type":"default"}} -->
<div class="wp-block-group pz-ask" style="margin-top:var(--wp--preset--spacing--60)"><!-- wp:group {"className":"pz-ask__inner","layout":{"type":"flex","flexWrap":"wrap","justifyContent":"space-between","verticalAlignment":"center"}} -->
<div class="wp-block-group pz-ask__inner"><!-- wp:group {"layout":{"type":"default"}} -->
<div class="wp-block-group"><!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading">Ask the Porur kitchen</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Check delivery, ingredients or allergies before ordering.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:group {"className":"pz-ask__actions","layout":{"type":"flex","flexWrap":"wrap","verticalAlignment":"center"}} -->
<div class="wp-block-group pz-ask__actions"><!-- wp:paragraph {"className":"pz-if-phone pz-ask__phone"} -->
<p class="pz-if-phone pz-ask__phone"><a data-pz="phone" href="tel:+919884210108">9884210108</a></p>
<!-- /wp:paragraph -->

<!-- wp:buttons {"className":"pz-if-whatsapp"} -->
<div class="wp-block-buttons pz-if-whatsapp"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" data-pz="whatsapp" href="https://wa.me/" target="_blank" rel="noopener">WhatsApp</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->

<?php echo pz_theme_image_block( 'menu-banner', 'pz-ask__art', '-' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside the helper. ?></div>
<!-- /wp:group --></div>
<!-- /wp:group -->
