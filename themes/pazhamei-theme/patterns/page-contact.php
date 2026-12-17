<?php
/**
 * Title: Contact: Talk to our kitchen
 * Slug: pazhamei/page-contact
 * Categories: pazhamei-pages
 * Description: Contact details on the left (each row hidden while its setting is empty), the grievance officer when set, and the enquiry form in a card on the right. Anchor #contact.
 * Viewport Width: 1400
 *
 * Owner decision (17 Dec 2026): /contact/ holds the contact details and the
 * full enquiry form (moved from About Us). Every value comes from Pazhamei →
 * Settings: blocks with the class pz-if-<setting> are left out while that
 * setting is empty, so nothing shows a placeholder. The kitchen street address
 * and map are never published; only the area (Porur) and the registered office.
 *
 * @package pazhamei-theme
 */

$pz_cutoff = '<span data-pz="cutoff_time">8:00 PM</span>';

// Rows: [ setting that must be filled ('' = always shown), label, value (inline HTML), Font Awesome icon (drawn by CSS: pz-row-fa-<icon>) ].
$pz_rows = array(
	array( 'phone', 'Call', '<a data-pz="phone" href="tel:+919884210108">9884210108</a>', 'phone' ),
	array( 'whatsapp', 'WhatsApp', '<a data-pz="whatsapp" href="https://wa.me/">Chat with PAZHAMEI</a>', 'whatsapp' ),
	array( '', 'Email', '<a data-pz="support_email" href="mailto:support@pazhamei.com">support@pazhamei.com</a>', 'mail' ),
	array( 'support_hours', 'Support hours', '<span data-pz="support_hours">8:00 AM to 6:00 PM</span>', 'clock' ),
	array( '', 'Lunch delivery', 'Monday to Saturday, <span data-pz="delivery_window">by 11:30 AM</span>. Closed on Sundays and kitchen holidays.', 'truck' ),
	array( '', 'Changes for tomorrow', 'Until ' . $pz_cutoff . ' the day before (Sunday ' . $pz_cutoff . ' for Monday’s lunch)', 'calendar' ),
	array( '', 'Kitchen', 'Porur, Chennai', 'utensils' ),
	array( '', 'Registered office', 'PAZHAMEI PRIVATE LIMITED<br>Flat No. 2, Plot No. 1051, I Block, 35th Street, Anna Nagar, Chennai 600040<span data-pz-if="maps_url"><br><a data-pz="maps_url" href="https://www.google.com/maps">View PAZHAMEI location on Google Maps</a></span>', 'building' ),
	array( 'social', 'Follow us', '<a data-pz="instagram_url" href="https://www.instagram.com/">Instagram</a><span data-pz-if="facebook_url"> · <a data-pz="facebook_url" href="https://www.facebook.com/">Facebook</a></span>', 'share' ),
);
?>
<!-- wp:group {"anchor":"contact","align":"full","className":"pz-contact pz-paper-section","style":{"spacing":{"padding":{"top":"var:preset|spacing|70","bottom":"var:preset|spacing|70"}}},"layout":{"type":"constrained"}} -->
<div id="contact" class="wp-block-group alignfull pz-contact pz-paper-section" style="padding-top:var(--wp--preset--spacing--70);padding-bottom:var(--wp--preset--spacing--70)"><!-- wp:columns {"align":"wide","style":{"spacing":{"blockGap":{"left":"clamp(24px, 6vw, 92px)"}}}} -->
<div class="wp-block-columns alignwide"><!-- wp:column {"className":"pz-reveal"} -->
<div class="wp-block-column pz-reveal"><!-- wp:heading {"level":1,"className":"pz-contact-title"} -->
<h1 class="wp-block-heading pz-contact-title">Talk to <em>our kitchen.</em></h1>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Planning lunch for one desk or a whole office? Ask us about meal plans, ingredients or delivery in Chennai.</p>
<!-- /wp:paragraph -->

<?php echo pz_theme_image_block( 'contact-spices', 'is-style-pz-leaf-corner pz-contact-photo' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside the helper. ?>

<!-- wp:group {"className":"pz-contact-rows","layout":{"type":"default"}} -->
<div class="wp-block-group pz-contact-rows"><?php foreach ( $pz_rows as $pz_row ) : ?><?php $pz_class = trim( 'pz-contact-row pz-row-fa-' . $pz_row[3] . ( '' !== $pz_row[0] ? ' pz-if-' . $pz_row[0] : '' ) ); ?><!-- wp:paragraph {"className":"<?php echo esc_attr( $pz_class ); ?>"} -->
<p class="<?php echo esc_attr( $pz_class ); ?>"><strong><?php echo esc_html( $pz_row[1] ); ?></strong><span><?php echo wp_kses_post( $pz_row[2] ); ?></span></p>
<!-- /wp:paragraph -->

<?php endforeach; ?></div>
<!-- /wp:group -->

<!-- wp:group {"className":"pz-if-grievance pz-contact-grievance","layout":{"type":"default"}} -->
<div class="wp-block-group pz-if-grievance pz-contact-grievance"><!-- wp:heading {"level":2,"fontSize":"large"} -->
<h2 class="wp-block-heading has-large-font-size">Grievance officer</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p><span data-pz="grievance_name">(from Settings)</span>, <span data-pz="grievance_designation">(from Settings)</span><br><a data-pz="grievance_email" href="mailto:support@pazhamei.com">(from Settings)</a></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:group {"className":"is-style-pz-enquiry-sheet","layout":{"type":"default"}} -->
<div class="wp-block-group is-style-pz-enquiry-sheet"><!-- wp:heading -->
<h2 class="wp-block-heading">Your enquiry</h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"fontSize":"small"} -->
<p class="has-small-font-size">Tell us a little about you and the plan you’re interested in. We’ll call you within one working day to answer your questions and share prices.</p>
<!-- /wp:paragraph -->

<!-- wp:pz/enquiry-form /-->

<!-- wp:paragraph {"fontSize":"small"} -->
<p class="has-small-font-size">We use these details only to reply to your enquiry. See our <a href="/privacy-policy/">privacy policy</a>.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:group -->
