<?php
/**
 * Title: Plans: sample menu (Veg, Non-Veg and Mixed tabs)
 * Slug: pazhamei/page-plans-menu
 * Categories: pazhamei-pages
 * Description: A sample week as plain, editable tables (Day, Grain, Protein, Gravy, Vegetables, Finish, Calories), one per tab: Vegetarian, Non-Vegetarian, Mixed. Not the real weekly menu: customers see that in their account. No dates, no prices.
 * Viewport Width: 1400
 *
 * @package pazhamei-theme
 */

// Sample dishes (the owner edits them in the block editor). Columns: Day, Grain, Protein, Gravy, Vegetables, Finish, Calories.
$pz_tabs = array(
	'Vegetarian'     => array(
		'class' => 'pz-diet-veg',
		'rows'  => array(
			array( 'Monday', 'Ponni rice', 'Channa sundal', 'Drumstick sambar', 'Beans poriyal', 'Curd', '760 kcal' ),
			array( 'Tuesday', 'Little millet rice', 'Moong dal tadka', 'Keerai kootu', 'Carrot poriyal', 'Papaya slices', '680 kcal' ),
			array( 'Wednesday', 'Wheat chapati (2)', 'Paneer chettinad', 'Pepper rasam', 'Cabbage poriyal', 'Spiced buttermilk', '640 kcal' ),
			array( 'Thursday', 'Lemon rice', 'Channa sundal', 'Mor kuzhambu', 'Beetroot poriyal', 'Banana', '765 kcal' ),
			array( 'Friday', 'Matta red rice', 'Moong dal tadka', 'Vatha kuzhambu', 'Avial', 'Curd', '750 kcal' ),
			array( 'Saturday', 'Seeraga samba veg biryani', 'Paneer chettinad', 'Mor kuzhambu', 'Keerai poriyal', 'Semiya payasam', '940 kcal' ),
		),
	),
	'Non-Vegetarian' => array(
		'class' => 'pz-diet-nonveg',
		'rows'  => array(
			array( 'Monday', 'Ponni rice', 'Chicken chettinad', 'Pepper rasam', 'Beans poriyal', 'Curd', '760 kcal' ),
			array( 'Tuesday', 'Matta red rice', 'Meen varuval', 'Meen kuzhambu', 'Cabbage poriyal', 'Papaya slices', '810 kcal' ),
			array( 'Wednesday', 'Wheat chapati (2)', 'Egg roast', 'Pepper rasam', 'Keerai poriyal', 'Spiced buttermilk', '610 kcal' ),
			array( 'Thursday', 'Lemon rice', 'Chicken chettinad', 'Pepper rasam', 'Beetroot poriyal', 'Banana', '795 kcal' ),
			array( 'Friday', 'Matta red rice', 'Prawn thokku', 'Vatha kuzhambu', 'Avial', 'Curd', '790 kcal' ),
			array( 'Saturday', 'Chicken biryani', 'Egg roast', 'Pepper rasam', 'Keerai poriyal', 'Semiya payasam', '930 kcal' ),
		),
	),
	// Mixed: its own menu, vegetarian and non-vegetarian mains through the week (the local Mixed sample).
	'Mixed'          => array(
		'class' => 'pz-diet-mixed',
		'rows'  => array(
			array( 'Monday', 'Ponni rice', 'Egg roast', 'Drumstick sambar', 'Beans poriyal', 'Curd', '780 kcal' ),
			array( 'Tuesday', 'Little millet rice', 'Meen varuval', 'Keerai kootu', 'Carrot poriyal', 'Papaya slices', '740 kcal' ),
			array( 'Wednesday', 'Wheat chapati (2)', 'Paneer chettinad', 'Pepper rasam', 'Cabbage poriyal', 'Spiced buttermilk', '640 kcal' ),
			array( 'Thursday', 'Lemon rice', 'Chicken chettinad', 'Mor kuzhambu', 'Beetroot poriyal', 'Banana', '845 kcal' ),
			array( 'Friday', 'Matta red rice', 'Egg roast', 'Vatha kuzhambu', 'Avial', 'Curd', '780 kcal' ),
			array( 'Saturday', 'Seeraga samba veg biryani', 'Chicken chettinad', 'Mor kuzhambu', 'Keerai poriyal', 'Semiya payasam', '980 kcal' ),
		),
	),
);
$pz_columns = array( 'Day', 'Grain', 'Protein', 'Gravy', 'Vegetables', 'Finish', 'Calories' );
?>
<!-- wp:group {"anchor":"menu","align":"full","className":"pz-paper-section","style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|60"}}},"layout":{"type":"constrained"}} -->
<div id="menu" class="wp-block-group alignfull pz-paper-section" style="padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--60)"><!-- wp:heading {"textAlign":"center","align":"wide","className":"pz-section-title"} -->
<h2 class="wp-block-heading alignwide has-text-align-center pz-section-title">Select your dietary preference &amp; explore the menu</h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"align":"center"} -->
<p class="has-text-align-center"><span class="pz-stamp">Sample menu</span></p>
<!-- /wp:paragraph -->

<!-- wp:group {"align":"wide","className":"is-style-pz-tabs pz-reveal","layout":{"type":"default"}} -->
<div class="wp-block-group alignwide is-style-pz-tabs pz-reveal"><?php foreach ( $pz_tabs as $pz_label => $pz_tab ) : ?><!-- wp:group {"layout":{"type":"default"}} -->
<div class="wp-block-group"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading"><?php echo esc_html( $pz_label ); ?></h3>
<!-- /wp:heading -->

<!-- wp:table {"hasFixedLayout":false,"className":"is-style-pz-menu-table <?php echo esc_attr( $pz_tab['class'] ); ?>"} -->
<figure class="wp-block-table is-style-pz-menu-table <?php echo esc_attr( $pz_tab['class'] ); ?>"><table><thead><tr><?php foreach ( $pz_columns as $pz_column ) : ?><th><?php echo esc_html( $pz_column ); ?></th><?php endforeach; ?></tr></thead><tbody><?php foreach ( $pz_tab['rows'] as $pz_row ) : ?><tr><?php foreach ( $pz_row as $pz_cell ) : ?><td><?php echo esc_html( $pz_cell ); ?></td><?php endforeach; ?></tr><?php endforeach; ?></tbody></table><figcaption class="wp-element-caption"><?php echo esc_html( $pz_label ); ?> sample menu</figcaption></figure>
<!-- /wp:table --></div>
<!-- /wp:group --><?php endforeach; ?></div>
<!-- /wp:group --></div>
<!-- /wp:group -->
