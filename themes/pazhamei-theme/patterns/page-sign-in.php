<?php
/**
 * Title: Sign in: Login, Register and Reset tabs
 * Slug: pazhamei/page-sign-in
 * Categories: pazhamei-pages
 * Description: The sign-in page from the prototype's login screen: a maroon welcome panel and a white card with the Login | Register | Reset tabs (/sign-in/?view=login|register|reset), plus the account pages for signed-in customers.
 * Viewport Width: 1400
 *
 * Blocks with the class pz-auth__only--<view> show only in that view (the
 * plugin leaves the others out of the page): one heading per tab, and the
 * panel is left out on the account pages. The tabs are the pz/auth-tabs block
 * and the forms the pz/account-form block (each prints only in its own view).
 * In the editor everything shows.
 *
 * @package pazhamei-theme
 */

$pz_art = pz_theme_image_block( 'cta-feast', 'pz-auth__art', '-' );
?>
<!-- wp:group {"align":"full","className":"pz-auth","style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|60","left":"var:preset|spacing|40","right":"var:preset|spacing|40"}}},"backgroundColor":"parchment","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull pz-auth has-parchment-background-color has-background" style="padding-top:var(--wp--preset--spacing--60);padding-right:var(--wp--preset--spacing--40);padding-bottom:var(--wp--preset--spacing--60);padding-left:var(--wp--preset--spacing--40)"><!-- wp:group {"className":"pz-auth__layout","layout":{"type":"default"}} -->
<div class="wp-block-group pz-auth__layout"><!-- wp:group {"className":"is-style-pz-auth-panel pz-auth__only--sign-in pz-auth__only--register pz-auth__only--lost-password","layout":{"type":"default"}} -->
<div class="wp-block-group is-style-pz-auth-panel pz-auth__only--sign-in pz-auth__only--register pz-auth__only--lost-password"><!-- wp:paragraph {"className":"pz-auth__tag"} -->
<p class="pz-auth__tag">Your lunch, on your terms</p>
<!-- /wp:paragraph -->

<!-- wp:group {"className":"pz-auth__welcome-text","layout":{"type":"default"}} -->
<div class="wp-block-group pz-auth__welcome-text"><!-- wp:heading {"className":"pz-auth__welcome"} -->
<h2 class="wp-block-heading pz-auth__welcome">Welcome back to better lunch days.</h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"className":"pz-auth__lede"} -->
<p class="pz-auth__lede">Plan your next lunch, check deliveries and stay in control of your subscription.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<?php echo $pz_art; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside the helper. ?></div>
<!-- /wp:group -->

<!-- wp:group {"className":"is-style-pz-auth-card","layout":{"type":"default"}} -->
<div class="wp-block-group is-style-pz-auth-card"><!-- wp:paragraph {"className":"pz-auth__label"} -->
<p class="pz-auth__label">Pazhamei account</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":1,"className":"pz-auth__only--sign-in"} -->
<h1 class="wp-block-heading pz-auth__only--sign-in">Sign in to continue</h1>
<!-- /wp:heading -->

<!-- wp:heading {"level":1,"className":"pz-auth__only--register"} -->
<h1 class="wp-block-heading pz-auth__only--register">Create an account</h1>
<!-- /wp:heading -->

<!-- wp:heading {"level":1,"className":"pz-auth__only--lost-password"} -->
<h1 class="wp-block-heading pz-auth__only--lost-password">Reset your password</h1>
<!-- /wp:heading -->

<!-- wp:heading {"level":1,"className":"pz-auth__only--account"} -->
<h1 class="wp-block-heading pz-auth__only--account">Your account</h1>
<!-- /wp:heading -->

<!-- wp:pz/auth-tabs /-->

<!-- wp:pz/account-form {"mode":"sign-in"} /-->

<!-- wp:pz/account-form {"mode":"register"} /-->

<!-- wp:pz/account-form {"mode":"lost-password"} /-->

<!-- wp:pz/account-form {"mode":"account"} /--></div>
<!-- /wp:group --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->
