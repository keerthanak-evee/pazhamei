<?php
/**
 * Title: FAQ: Questions and the cut-off rule
 * Slug: pazhamei/page-faq
 * Categories: pazhamei-pages
 * Description: Centred title with kolam corners; the questions in three groups on a paper sheet; the cut-off rule in a wine panel beside them.
 * Viewport Width: 1400
 *
 * The owner's text from docs/content/about-us-and-faqs.pdf (pages 3–5), with the
 * owner's changes of 17 Dec 2026 (skip/pause, address, ordering for someone else,
 * allergen statement). Support email, phone, hours and the cut-off time come from
 * Pazhamei → Settings (data-pz markers, filled in by the plugin).
 *
 * @package pazhamei-theme
 */

$pz_email  = '<a data-pz="support_email" href="mailto:support@pazhamei.com">support@pazhamei.com</a>';
$pz_phone  = '<a data-pz="phone" href="tel:+919884210108">9884210108</a>';
$pz_cutoff = '<span data-pz="cutoff_time">8:00 PM</span>';

// Group heading => [ question => answer (inline HTML) ]. The first question starts open.
$pz_groups = array(
	'Meal subscriptions'          => array(
		'What is a PAZHAMEI meal subscription?'                     => 'It is a convenient way to enjoy freshly prepared lunch meals as part of your regular routine. Choose a plan that suits you and let us take care of the meal planning.',
		'Which plans are available?'                                => 'We offer one day, six day and 26 day meal plans. The available options and details will be shown on the website when you place your order.',
		'Where are meal subscriptions available?'                   => 'Meal subscription delivery is currently available in Chennai. Availability depends on whether your delivery PIN code is serviceable.',
		'Do you offer vegetarian and non vegetarian meals?'         => 'Yes. Vegetarian and non vegetarian choices are available, depending on the plan and menu.',
		'What non vegetarian options do you serve?'                 => 'Our non vegetarian menu may include chicken, egg and fish. We do not serve mutton or prawns.',
		'Can I check the menu before subscribing?'                  => 'Yes. Please check the latest menu on our website or contact our team if you would like help choosing a plan.',
		'Are the meals prepared fresh?'                             => 'Yes. Subscription meals are prepared fresh each day for the scheduled service.',
		'How do you plan your meals?'                               => 'We draw inspiration from traditional food practices and refer to ICMR NIN dietary guidance while planning our menus. This is a menu planning reference, not an ICMR NIN approval or certification.',
		'Can I customise my meal?'                                  => 'You can share your food preferences with us before placing your order. We will let you know what can be accommodated. Customisation depends on availability and may affect the price.',
		'Can I request less spice or ask you to leave out an ingredient?' => 'Please tell us your preference before ordering. We will confirm whether it can be accommodated. If you have a food allergy, contact us before placing an order so we can discuss the ingredients and preparation process.',
		'Can I skip or pause a meal?'                               => 'Yes. You can skip a day or pause your plan from your account until ' . $pz_cutoff . ' on the day before. The change shows in your account straight away. After the cut-off, the next day’s meal is already being prepared and can’t be changed. Skipped and paused days are added to the end of your plan, so you don’t lose any meals. You can undo a skip until the cut-off. A pause ends on the date you choose, or lasts until you resume it if you don’t choose one.',
		'Can I change my delivery address?'                         => 'Yes. Update your delivery address in your account. The change applies from the next day that isn’t locked. Delivery is available only to serviceable PIN codes.',
		'Which days are subscription meals delivered?'              => 'Our subscription meals are scheduled from Monday to Saturday.',
		'Can I order a subscription for someone else?'              => 'Yes. Set the delivery address and phone number in your account to the recipient’s details.',
		'How can I pay for my subscription?'                        => 'The payment options enabled on our website will be available at checkout.',
		'Can I cancel a confirmed subscription?'                    => 'Subscription orders are generally not cancellable once confirmed or commenced. Please read our <a href="/refund-policy/">Refund and Cancellation Policy</a> before placing your order. This does not affect rights available to customers under applicable law.',
	),
	'Packaged food products'      => array(
		'What kind of products does PAZHAMEI offer?'                => 'Our range includes ready to cook mixes, traditional snacks, millet based products, health mixes, traditional sweets, pickles and traditional podis. Product availability may vary.',
		'What inspires your packaged food range?'                   => 'We take inspiration from traditional food culture and family favourites, then look for thoughtful ways to make them convenient for today’s kitchens.',
		'What ingredients do you use?'                              => 'We focus on traditional ingredients and carefully selected raw materials. Please check each product page and package for its full ingredient list.',
		'Do your products contain preservatives or additives?'      => 'We aim to avoid unnecessary additives. Please refer to the individual product label for complete ingredient information.',
		'Are all your products vegetarian?'                         => 'Product types may vary. Please check the product description and package label for the vegetarian or non vegetarian status of each item.',
		'How can I check for allergens?'                            => 'Please read the ingredient and allergen information on the product page and packaging. If you have an allergy or dietary concern, contact us before ordering.',
		'What is the shelf life of your products?'                  => 'Shelf life differs from product to product. Please check the best before or use by information printed on the package.',
		'How should I store packaged products?'                     => 'Follow the storage instructions printed on the package. After opening, store and use the product as directed on its label.',
		'Do you provide preparation instructions?'                  => 'Where preparation is needed, instructions will be provided on the product packaging or product page.',
		'Where do you deliver packaged food?'                       => 'We deliver packaged food across India, subject to serviceable PIN codes.',
		'How long does dispatch and delivery take?'                 => 'Orders are generally dispatched within two to three working days. Delivery is generally expected within five working days, depending on the destination and courier service.',
		'Can I track my order?'                                     => 'If tracking is available for your order, the details will be shared using the contact information provided at checkout.',
		'What should I do if my package arrives damaged or incorrect?' => 'Please contact us as soon as possible at ' . $pz_email . '<span data-pz-if="phone"> or ' . $pz_phone . '</span>. Share your order details and photographs of the package or product, if possible. Our team will review the issue and respond in line with our policies and applicable law.',
		'Can I cancel or return a packaged food order?'             => 'Packaged food orders are generally not eligible for cancellation or change of mind returns once confirmed. This does not affect your rights if an order is not delivered, is incorrect, damaged, defective, unsafe or materially different from its description.',
		'Which payment methods do you accept?'                      => 'The payment methods enabled at checkout will be available for your order.',
	),
	'Orders and customer support' => array(
		'How can I contact PAZHAMEI?'                               => 'Email ' . $pz_email . '<span data-pz-if="phone"> or call or WhatsApp ' . $pz_phone . '</span>. If you are contacting us about an existing order, please include your order number.',
		'How are delivery charges calculated?'                      => 'Delivery charges depend on the delivery location. The applicable charge will be shown or shared with you before your order is confirmed.',
		'Do your foods contain allergens?'                          => 'Please read the ingredient and allergen information on each product page and package before ordering or consuming a product. Depending on the product and the preparation environment, food may contain or come into contact with common allergens such as peanuts, tree nuts, milk, gluten, soy and sesame. If you have a food allergy or dietary concern, please contact PAZHAMEI before placing your order. Please use the product label as the final source of product specific allergen information.',
		'Where can I read your website policies?'                   => 'You can find our <a href="/terms/">Terms and Conditions</a>, <a href="/privacy-policy/">Privacy Policy</a>, <a href="/refund-policy/">Refund and Cancellation Policy</a> and <a href="/delivery-policy/">Delivery Policy</a> on our website.',
	),
);
$pz_first = true;
?>
<!-- wp:group {"align":"full","className":"pz-kolam-corners pz-paper-section","style":{"spacing":{"padding":{"top":"var:preset|spacing|70","bottom":"var:preset|spacing|70"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull pz-kolam-corners pz-paper-section" style="padding-top:var(--wp--preset--spacing--70);padding-bottom:var(--wp--preset--spacing--70)"><!-- wp:group {"align":"wide","className":"pz-faq-intro pz-reveal","layout":{"type":"constrained"}} -->
<div class="wp-block-group alignwide pz-faq-intro pz-reveal"><!-- wp:paragraph {"align":"center","className":"pz-eyebrow"} -->
<p class="has-text-align-center pz-eyebrow">A few things you may like to know</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"textAlign":"center","level":1} -->
<h1 class="wp-block-heading has-text-align-center">Frequently Asked<br>Questions</h1>
<!-- /wp:heading -->

<!-- wp:paragraph {"align":"center"} -->
<p class="has-text-align-center">Here are answers to some common questions about our meal subscriptions and packaged food. If you need help with an order or would like to know more about a product, please get in touch with our team.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:columns {"align":"wide","style":{"spacing":{"blockGap":{"left":"clamp(18px, 3vw, 45px)"}}}} -->
<div class="wp-block-columns alignwide"><!-- wp:column {"width":"64%"} -->
<div class="wp-block-column" style="flex-basis:64%"><!-- wp:group {"className":"is-style-pz-faq-sheet","layout":{"type":"default"}} -->
<div class="wp-block-group is-style-pz-faq-sheet"><?php foreach ( $pz_groups as $pz_group => $pz_questions ) : ?><!-- wp:heading {"className":"pz-faq-group"} -->
<h2 class="wp-block-heading pz-faq-group"><?php echo esc_html( $pz_group ); ?></h2>
<!-- /wp:heading -->

<?php foreach ( $pz_questions as $pz_question => $pz_answer ) : ?><!-- wp:details<?php echo $pz_first ? ' {"showContent":true}' : ''; ?> -->
<details class="wp-block-details"<?php echo $pz_first ? ' open' : ''; ?>><summary><?php echo esc_html( $pz_question ); ?></summary><!-- wp:paragraph -->
<p><?php echo wp_kses_post( $pz_answer ); ?></p>
<!-- /wp:paragraph --></details>
<!-- /wp:details -->

<?php $pz_first = false; ?><?php endforeach; ?><?php endforeach; ?></div>
<!-- /wp:group -->

<!-- wp:group {"className":"pz-faq-contact","layout":{"type":"default"}} -->
<div class="wp-block-group pz-faq-contact"><!-- wp:paragraph {"className":"pz-eyebrow"} -->
<p class="pz-eyebrow">We would love to hear from you</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p><strong>PAZHAMEI</strong><br>Tradition Reimagined<br>Website: <a href="/">pazhamei.com</a><br>Email: <?php echo $pz_email; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup. ?><span data-pz-if="phone"><br>Phone and WhatsApp: <?php echo $pz_phone; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup. ?></span><br>Flat No. 2, Plot No. 1051, I Block, 35th Street, Anna Nagar, Chennai 600040</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group --></div>
<!-- /wp:column -->

<!-- wp:column {"width":"36%"} -->
<div class="wp-block-column" style="flex-basis:36%"><!-- wp:group {"className":"is-style-pz-cutoff-note pz-reveal","layout":{"type":"default"}} -->
<div class="wp-block-group is-style-pz-cutoff-note pz-reveal"><!-- wp:paragraph {"className":"pz-label"} -->
<p class="pz-label">The <?php echo $pz_cutoff; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup. ?> rule</p>
<!-- /wp:paragraph -->

<?php echo pz_theme_image_block( 'faq-clock' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside the helper. ?>

<!-- wp:heading -->
<h2 class="wp-block-heading">Tomorrow locks tonight.</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>You can skip a day or pause your plan from your account until <?php echo $pz_cutoff; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup. ?> on the day before. Monday’s lunch locks at <?php echo $pz_cutoff; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup. ?> on Sunday.</p>
<!-- /wp:paragraph -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="/contact/#contact">Talk to the kitchen</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons -->

<!-- wp:paragraph {"className":"pz-if-support_hours","fontSize":"small"} -->
<p class="pz-if-support_hours has-small-font-size">Support hours: <span data-pz="support_hours">8:00 AM to 6:00 PM</span></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:group -->
