/**
 * Editor view of the pz/pincode-check block: a server preview.
 * The block is drawn by PHP (render.php). Plain JavaScript, no build step.
 */
( function ( wp ) {
	const el = wp.element.createElement;
	const { registerBlockType } = wp.blocks;
	const { useBlockProps } = wp.blockEditor;
	const ServerSideRender = wp.serverSideRender;

	registerBlockType( 'pz/pincode-check', {
		edit: function Edit() {
			return el( 'div', useBlockProps(), el( ServerSideRender, { block: 'pz/pincode-check' } ) );
		},
		// Dynamic block: nothing is saved in the post content.
		save: function () {
			return null;
		},
	} );
} )( window.wp );
