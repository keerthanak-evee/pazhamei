/**
 * Editor view of the pz/diet-mark block: a server preview, and a "Meal type" choice in the sidebar.
 * The block is drawn by PHP (render.php). Plain JavaScript, no build step.
 */
( function ( wp ) {
	const el = wp.element.createElement;
	const { registerBlockType } = wp.blocks;
	const { useBlockProps, InspectorControls } = wp.blockEditor;
	const { PanelBody, SelectControl } = wp.components;
	const ServerSideRender = wp.serverSideRender;
	const OPTIONS = [ { label: 'Vegetarian', value: 'VEG' }, { label: 'Non-vegetarian', value: 'NONVEG' }, { label: 'Mixed (both marks)', value: 'MIXED' } ];

	registerBlockType( 'pz/diet-mark', {
		edit: function Edit( props ) {
			const controls = OPTIONS.length
				? el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: 'Settings' },
						el( SelectControl, {
							label: 'Meal type',
							value: props.attributes.type,
							options: OPTIONS,
							onChange: function ( value ) {
								props.setAttributes( { type: value } );
							},
						} )
					)
				)
				: null;
			return el( 'div', useBlockProps(), controls, el( ServerSideRender, { block: 'pz/diet-mark', attributes: props.attributes } ) );
		},
		// Dynamic block: nothing is saved in the post content.
		save: function () {
			return null;
		},
	} );
} )( window.wp );
