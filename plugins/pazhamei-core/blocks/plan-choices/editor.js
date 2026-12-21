/**
 * Editor view of the pz/plan-choices block (a server preview).
 *
 * The block is rendered by PHP (render.php), so in the editor we simply ask
 * the server for a preview. The page title is editable in the sidebar.
 * Plain JavaScript, no build step needed.
 */
( function ( wp ) {
	const el = wp.element.createElement;
	const { registerBlockType } = wp.blocks;
	const { useBlockProps, InspectorControls } = wp.blockEditor;
	const { PanelBody, TextControl } = wp.components;
	const ServerSideRender = wp.serverSideRender;

	registerBlockType( 'pz/plan-choices', {
		edit: function Edit( props ) {
			return el(
				'div',
				useBlockProps(),
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: 'Heading' },
						el( TextControl, {
							label: 'Title',
							value: props.attributes.title,
							onChange: function ( title ) {
								props.setAttributes( { title: title } );
							},
						} )
					)
				),
				el( ServerSideRender, { block: 'pz/plan-choices', attributes: props.attributes } )
			);
		},
		// Dynamic block: nothing is saved in the post content.
		save: function () {
			return null;
		},
	} );
} )( window.wp );
