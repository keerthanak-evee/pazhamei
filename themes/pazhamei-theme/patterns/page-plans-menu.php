<?php
/**
 * Title: Plans: sample menu (Veg, Non-Veg and Mixed tabs)
 * Slug: pazhamei/page-plans-menu
 * Categories: pazhamei-pages
 * Description: Week 1 of the real menu as plain, editable tables (Day, Carbs, Protein, Gravy, Vegetables, Fruit / probiotic, Calories), one per tab: Vegetarian, Non-Vegetarian, Mixed. No dates, no prices; customers see every published week in their account.
 * Viewport Width: 1400
 *
 * @package pazhamei-theme
 */

// Week 1 of the real menu (design/menu-plan-page/menu-data.json), dishes and calories as written. The owner edits them in the block editor.
// Columns: Day, Carbs, Protein, Gravy, Vegetables, Fruit / probiotic, Calories.
$pz_tabs = array(
	'Vegetarian' => array(
		'class' => 'pz-diet-veg',
		'rows'  => array(
			array( 'Monday', 'Jeera Rice', 'Konda Kadalai Sundal', 'Soya Varutharacha Curry', 'Yellow Pumpkin Poriyal', 'Papaya', '680 kcal' ),
			array( 'Tuesday', 'Seeraga Samba Soya Biryani', 'Kadala Paruppu Cutlet', 'Watery Vegetable Kurma', 'Carrot & Cucumber Salad', 'Curd & Cucumber', '705 kcal' ),
			array( 'Wednesday', 'Red Rice', 'Mochai Sundal', 'Poondu Milagai Kuzhambu', 'Cauliflower Ghee Poriyal', 'Apple', '595 kcal' ),
			array( 'Thursday', 'Chapathi', 'Paneer Chettinad, Dry', 'Madurai Vegetable Salna', 'Carrot Salad', 'Curd & Cucumber', '655 kcal' ),
			array( 'Friday', 'Millet Rice', 'Paneer Bhurji', 'Mor Kuzhambu', 'Murungai Keerai Poriyal', 'Watermelon', '645 kcal' ),
			array( 'Saturday', 'Ponni White Rice', 'Rajma Masala', 'Kerala Theeyal', 'Cucumber Salad', 'Pickled Pineapple', '545 kcal' ),
		),
	),
	'Non-Vegetarian' => array(
		'class' => 'pz-diet-nonveg',
		'rows'  => array(
			array( 'Monday', 'Basmati – Jeera Rice', 'Chicken Tikka', 'Vegetable Kurma', 'Yellow Pumpkin Poriyal', 'Papaya', '675 kcal' ),
			array( 'Tuesday', 'Chapathi', 'Egg Chettinad', 'Vegetable Salna', 'Carrot Salad', 'Curd & Cucumber', '555 kcal' ),
			array( 'Wednesday', 'Seeraga Samba Chicken Biryani', 'Fish Fry', 'Vegetable Kurma', 'Beetroot & Carrot Salad', 'Curd & Cucumber', '785 kcal' ),
			array( 'Thursday', 'Red Rice', 'Egg Podimas', 'Poondu Milagu Kuzhambu', 'Cauliflower & Green Peas Poriyal', 'Apple', '625 kcal' ),
			array( 'Friday', 'Millet Rice', 'Chicken Pepper Masala', 'Moru Curry', 'Murungai Keerai Poriyal', 'Pineapple', '625 kcal' ),
			array( 'Saturday', 'Ponni White Rice', 'Fish Lemon Garlic', 'Kerala Theeyal', 'Cucumber & Tomato Salad', 'Pickled Pineapple', '570 kcal' ),
		),
	),
	'Mixed' => array(
		'class' => 'pz-diet-mixed',
		'rows'  => array(
			array( 'Monday', 'Jeera Rice', 'Chicken Tikka', 'Soya Varutharacha Curry', 'Yellow Pumpkin Poriyal', 'Papaya', '695 kcal' ),
			array( 'Tuesday', 'Seeraga Samba Soya Biryani', 'Paneer Chettinad, Dry', 'Watery Vegetable Kurma', 'Carrot & Cucumber Salad', 'Curd & Cucumber', '750 kcal' ),
			array( 'Wednesday', 'Red Rice', 'Egg Podimas', 'Poondu Milagai Kuzhambu', 'Cauliflower Ghee Poriyal', 'Apple', '625 kcal' ),
			array( 'Thursday', 'Chapathi', 'Konda Kadalai Sundal', 'Madurai Vegetable Salna', 'Carrot Salad', 'Curd & Cucumber', '570 kcal' ),
			array( 'Friday', 'Millet Rice', 'Fish Fry', 'Mor Kuzhambu', 'Murungai Keerai Poriyal', 'Watermelon', '625 kcal' ),
			array( 'Saturday', 'Ponni White Rice', 'Soya Chunks Pepper Fry', 'Kerala Theeyal', 'Cucumber Salad', 'Pickled Pineapple', '580 kcal' ),
		),
	),
);
$pz_columns = array( 'Day', 'Carbs', 'Protein', 'Gravy', 'Vegetables', 'Fruit / probiotic', 'Calories' );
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
