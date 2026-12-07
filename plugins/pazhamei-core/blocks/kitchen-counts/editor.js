/**
 * Editor view of the pz/kitchen-counts block. The numbers are live data for
 * kitchen staff, so the editor shows a plain placeholder. Plain JavaScript.
 */
( function ( wp ) {
	const el = wp.element.createElement;
	wp.blocks.registerBlockType( 'pz/kitchen-counts', {
		edit: function Edit() {
			return el( 'div', wp.blockEditor.useBlockProps( { className: 'pz-kitchen-placeholder' } ), 'Kitchen counts: Veg, Non-Veg and Mixed for today and tomorrow (live on the page).' );
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp );
