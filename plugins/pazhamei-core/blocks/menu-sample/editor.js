/**
 * Editor view of the pz/menu-sample block: a server preview of the table,
 * and a "Meal type" choice in the sidebar. Plain JavaScript, no build step.
 */
( function ( wp ) {
	const el = wp.element.createElement;
	const { registerBlockType } = wp.blocks;
	const { useBlockProps, InspectorControls } = wp.blockEditor;
	const { PanelBody, SelectControl } = wp.components;
	const ServerSideRender = wp.serverSideRender;

	registerBlockType( 'pz/menu-sample', {
		edit: function Edit( props ) {
			return el(
				'div',
				useBlockProps(),
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: 'Menu' },
						el( SelectControl, {
							label: 'Meal type',
							value: props.attributes.mealType,
							options: [
								{ label: 'Vegetarian', value: 'VEG' },
								{ label: 'Non-vegetarian', value: 'NONVEG' },
								{ label: 'Mixed', value: 'MIXED' },
							],
							onChange: function ( value ) {
								props.setAttributes( { mealType: value } );
							},
						} )
					)
				),
				el( ServerSideRender, { block: 'pz/menu-sample', attributes: props.attributes } )
			);
		},
		// Dynamic block: nothing is saved in the post content.
		save: function () {
			return null;
		},
	} );
} )( window.wp );
