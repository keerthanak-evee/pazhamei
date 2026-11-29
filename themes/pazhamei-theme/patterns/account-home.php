<?php
/**
 * Title: Customer: Home
 * Slug: pazhamei/account-home
 * Categories: pazhamei-account
 * Description: /account. Hero with a heading, buttons that change with the customer's pack, and the tiffin in its arch with four tier labels; three note cards; and the "Your delivery & subscription" fold-out.
 * Viewport Width: 1400
 *
 * @package pazhamei-theme
 */

$pz_notes = array(
	array( 'pz-note--green', 'The weekly rotation', 'Follow the Monday-to-Saturday menu for your Veg, Non-Veg or Mixed plan.' ),
	array( 'pz-note--gold', 'Macro-calibrated portions', 'See the calories, protein, carbs and fibre alongside each lunch in your menu.' ),
	array( 'pz-note--cream', 'The 8 pm cutoff', 'Skip or pause tomorrow’s lunch by 8 pm IST. Your plan extends by one service day.' ),
);
$pz_tiers = array(
	array( 'Tier 1', 'Seeraga Samba rice' ),
	array( 'Tier 2', 'Pepper chicken or paneer' ),
	array( 'Tier 3', 'Keerai &amp; kuzhambu' ),
	array( 'Tier 4', 'Curd &amp; pickled pineapple' ),
);
?>
<!-- wp:group {"align":"full","className":"pz-home","style":{"spacing":{"padding":{"top":"var:preset|spacing|50","bottom":"var:preset|spacing|50"}}},"layout":{"type":"constrained","contentSize":"1200px","wideSize":"1200px"}} -->
<div class="wp-block-group alignfull pz-home" style="padding-top:var(--wp--preset--spacing--50);padding-bottom:var(--wp--preset--spacing--50)"><!-- wp:group {"align":"wide","className":"pz-home__feature","layout":{"type":"default"}} -->
<div class="wp-block-group alignwide pz-home__feature"><!-- wp:group {"className":"pz-home__intro","layout":{"type":"default"}} -->
<div class="wp-block-group pz-home__intro"><!-- wp:paragraph {"className":"pz-home__eyebrow"} -->
<p class="pz-home__eyebrow">Guindy Kitchen · Chennai Delivery</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":1,"className":"pz-home__title"} -->
<h1 class="wp-block-heading pz-home__title">Ancient Tamil grains.<br>Engineered for modern performance.</h1>
<!-- /wp:heading -->

<!-- wp:paragraph {"className":"pz-home__lead"} -->
<p class="pz-home__lead">Heirloom rice, freshly ground spices and a measured portion of protein. Cooked each morning in Guindy for your lunch break.</p>
<!-- /wp:paragraph -->

<!-- wp:pz/customer-welcome /-->

<!-- wp:list {"className":"pz-home__highlights"} -->
<ul class="wp-block-list pz-home__highlights"><!-- wp:list-item -->
<li>Mon–Sat lunches</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>3 meal types</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>Macros per meal</li>
<!-- /wp:list-item --></ul>
<!-- /wp:list --></div>
<!-- /wp:group -->

<!-- wp:group {"className":"pz-tiffin","layout":{"type":"default"}} -->
<div class="wp-block-group pz-tiffin"><!-- wp:group {"className":"pz-tiffin__arch","layout":{"type":"default"}} -->
<div class="wp-block-group pz-tiffin__arch"><?php echo pz_theme_image_block( 'member-tiffin' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside the helper. ?></div>
<!-- /wp:group -->

<!-- wp:group {"className":"pz-tiffin__labels","layout":{"type":"default"}} -->
<div class="wp-block-group pz-tiffin__labels"><?php foreach ( $pz_tiers as $pz_tier ) : ?><!-- wp:group {"className":"pz-tier","layout":{"type":"default"}} -->
<div class="wp-block-group pz-tier"><!-- wp:paragraph {"className":"pz-tier__name"} -->
<p class="pz-tier__name"><?php echo esc_html( $pz_tier[0] ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"className":"pz-tier__dish"} -->
<p class="pz-tier__dish"><?php echo wp_kses( $pz_tier[1], array() ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<?php endforeach; ?></div>
<!-- /wp:group --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->

<!-- wp:group {"align":"wide","className":"pz-home__notes","layout":{"type":"default"}} -->
<div class="wp-block-group alignwide pz-home__notes"><?php foreach ( $pz_notes as $pz_note ) : ?><!-- wp:group {"className":"pz-note <?php echo esc_attr( $pz_note[0] ); ?>","layout":{"type":"default"}} -->
<div class="wp-block-group pz-note <?php echo esc_attr( $pz_note[0] ); ?>"><!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading"><?php echo esc_html( $pz_note[1] ); ?></h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p><?php echo esc_html( $pz_note[2] ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<?php endforeach; ?></div>
<!-- /wp:group -->

<!-- wp:pz/customer-delivery {"align":"wide"} /--></div>
<!-- /wp:group -->
