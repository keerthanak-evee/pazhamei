/**
 * Editor view of the pz/site-contact block: a server preview, and a "Show" choice in the sidebar.
 * The block is drawn by PHP (render.php). Plain JavaScript, no build step.
 */
( function ( wp ) {
	const el = wp.element.createElement;
	const { registerBlockType } = wp.blocks;
	const { useBlockProps, InspectorControls } = wp.blockEditor;
	const { PanelBody, SelectControl } = wp.components;
	const ServerSideRender = wp.serverSideRender;
	const OPTIONS = [ { label: 'Contact lines (phone, WhatsApp, email)', value: 'contact' }, { label: 'Social icons', value: 'social' }, { label: 'FSSAI licence', value: 'fssai' } ];

	registerBlockType( 'pz/site-contact', {
		edit: function Edit( props ) {
			const controls = OPTIONS.length
				? el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: 'Settings' },
						el( SelectControl, {
							label: 'Show',
							value: props.attributes.part,
							options: OPTIONS,
							onChange: function ( value ) {
								props.setAttributes( { part: value } );
							},
						} )
					)
				)
				: null;
			return el( 'div', useBlockProps(), controls, el( ServerSideRender, { block: 'pz/site-contact', attributes: props.attributes } ) );
		},
		// Dynamic block: nothing is saved in the post content.
		save: function () {
			return null;
		},
	} );
} )( window.wp );
