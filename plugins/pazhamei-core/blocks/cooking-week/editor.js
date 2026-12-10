/**
 * Editor view of the pz/cooking-week block. The day cards inside it are normal
 * blocks you can edit (they show while no menu is published); a sidebar choice
 * picks which meal type's dishes show once a menu is published.
 * Plain JavaScript, no build step.
 */
( function ( wp ) {
	const el = wp.element.createElement;
	const { registerBlockType } = wp.blocks;
	const { useBlockProps, useInnerBlocksProps, InnerBlocks, InspectorControls } = wp.blockEditor;
	const { PanelBody, SelectControl } = wp.components;

	registerBlockType( 'pz/cooking-week', {
		edit: function Edit( props ) {
			const blockProps = useBlockProps( { className: 'pz-cooking-week' } );
			const innerProps = useInnerBlocksProps( blockProps );
			return el(
				wp.element.Fragment,
				null,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: 'Published menu' },
						el( SelectControl, {
							label: 'Show the dishes of',
							value: props.attributes.mealType,
							options: [
								{ label: 'Vegetarian', value: 'VEG' },
								{ label: 'Non-vegetarian', value: 'NONVEG' },
								{ label: 'Mixed', value: 'MIXED' },
							],
							help: 'While no menu is published, the cards below show instead.',
							onChange: function ( value ) {
								props.setAttributes( { mealType: value } );
							},
						} )
					)
				),
				el( 'div', innerProps )
			);
		},
		// The cards inside are saved; the block adds the live menu when the page is drawn.
		save: function () {
			return el( InnerBlocks.Content );
		},
	} );
} )( window.wp );
