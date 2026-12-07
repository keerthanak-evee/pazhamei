/**
 * Editor view of the pz/kitchen-allergies block. The list is live customer
 * data, so the editor shows a plain placeholder. Plain JavaScript.
 */
( function ( wp ) {
	const el = wp.element.createElement;
	wp.blocks.registerBlockType( 'pz/kitchen-allergies', {
		edit: function Edit() {
			return el( 'div', wp.blockEditor.useBlockProps( { className: 'pz-kitchen-placeholder' } ), 'Allergy list: today’s or tomorrow’s lunches whose customer has allergies or special instructions (live on the page).' );
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp );
