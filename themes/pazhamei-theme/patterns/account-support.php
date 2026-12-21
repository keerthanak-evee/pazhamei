<?php
/**
 * Title: Customer: Support
 * Slug: pazhamei/account-support
 * Categories: pazhamei-account
 * Description: /account/support. Contact the kitchen (details from Settings), common questions, then the message form and the customer's tickets.
 * Viewport Width: 1400
 *
 * @package pazhamei-theme
 */

$pz_cutoff = '<span data-pz="cutoff_time">8:00 PM</span>';
$pz_questions = array(
	'Can I skip one meal from a delivery?' => 'A skip moves the whole day’s delivery, every lunch in it, to the end of your plan. You can undo a skip until the cut-off.',
	'When can I change my lunch?'          => 'Changes for a day close at ' . $pz_cutoff . ' on the day before. Changes for Monday close on Sunday at the same time.',
	'Will I lose a lunch if I skip?'       => 'No. A skipped lunch moves to the end of your plan, so your plan runs a day longer.',
	'What if I have a food allergy?'       => 'Add it on your Profile. The kitchen sees your allergies and instructions with every order.',
);
?>
<!-- wp:paragraph {"className":"pz-account-intro"} -->
<p class="pz-account-intro">Get in touch with the Porur kitchen or find an answer below.</p>
<!-- /wp:paragraph -->

<!-- wp:columns {"className":"pz-support-cards","style":{"spacing":{"blockGap":{"left":"22px","top":"22px"}}}} -->
<div class="wp-block-columns pz-support-cards"><!-- wp:column -->
<div class="wp-block-column"><!-- wp:group {"className":"pz-card","layout":{"type":"default"}} -->
<div class="wp-block-group pz-card"><!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading">Contact the kitchen</h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"className":"pz-if-phone"} -->
<p class="pz-if-phone"><a data-pz="phone" href="tel:+919884210108">9884210108</a></p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p><a data-pz="support_email" href="mailto:support@pazhamei.com">support@pazhamei.com</a></p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"className":"pz-if-whatsapp"} -->
<p class="pz-if-whatsapp"><a data-pz="whatsapp" href="https://wa.me/">Open WhatsApp</a></p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"className":"pz-if-support_hours","fontSize":"small"} -->
<p class="pz-if-support_hours has-small-font-size">Support hours: <span data-pz="support_hours">8:00 AM to 6:00 PM</span></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:group {"className":"pz-card","layout":{"type":"default"}} -->
<div class="wp-block-group pz-card"><!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading">Common questions</h2>
<!-- /wp:heading -->
<?php $pz_first = true; foreach ( $pz_questions as $pz_question => $pz_answer ) : ?>

<!-- wp:details<?php echo $pz_first ? ' {"showContent":true}' : ''; ?> -->
<details class="wp-block-details"<?php echo $pz_first ? ' open' : ''; ?>><summary><?php echo esc_html( $pz_question ); ?></summary><!-- wp:paragraph -->
<p><?php echo $pz_answer; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup. ?></p>
<!-- /wp:paragraph --></details>
<!-- /wp:details -->
<?php $pz_first = false; endforeach; ?></div>
<!-- /wp:group --></div>
<!-- /wp:column --></div>
<!-- /wp:columns -->

<!-- wp:pz/support-tickets /-->
