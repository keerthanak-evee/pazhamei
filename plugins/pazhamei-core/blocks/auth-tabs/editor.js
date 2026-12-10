/**
 * Editor view of the pz/auth-tabs block: a server preview (Login selected).
 * No settings: the tabs and their addresses are fixed.
 * Plain JavaScript, no build step needed.
 */
( function ( wp ) {
	const el = wp.element.createElement;
	const { registerBlockType } = wp.blocks;
	const { useBlockProps } = wp.blockEditor;
	const ServerSideRender = wp.serverSideRender;

	registerBlockType( 'pz/auth-tabs', {
		edit: function Edit() {
			return el( 'div', useBlockProps(), el( ServerSideRender, { block: 'pz/auth-tabs' } ) );
		},
		// Dynamic block: nothing is saved in the post content.
		save: function () {
			return null;
		},
	} );
} )( window.wp );
