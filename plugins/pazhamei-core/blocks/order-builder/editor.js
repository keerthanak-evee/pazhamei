/**
 * Editor view of the pz/order-builder block.
 *
 * The heading and intro are normal blocks inside this one, so the owner can
 * edit them. The builder itself is drawn by PHP on the page (render.php);
 * the editor shows a short note in its place. Plain JavaScript, no build step.
 */
( function ( wp ) {
	const el = wp.element.createElement;
	const { registerBlockType } = wp.blocks;
	const { useBlockProps, InnerBlocks } = wp.blockEditor;

	const TEMPLATE = [
		[ 'core/heading', { level: 1, content: 'Build your lunch plan' } ],
		[ 'core/paragraph', { content: 'Choose one plan length for everyone in your order.' } ],
	];

	registerBlockType( 'pz/order-builder', {
		edit: function Edit() {
			return el(
				'div',
				useBlockProps( { className: 'pz-order-builder-editor' } ),
				el( InnerBlocks, { template: TEMPLATE, templateLock: false } ),
				el(
					'p',
					{ style: { padding: '1rem', border: '1px dashed #ccc', borderRadius: '8px' } },
					'Plan lengths, meals per day, the order summary and the coupon appear here on the page, with prices for the signed-in customer.'
				)
			);
		},
		save: function () {
			return el( InnerBlocks.Content );
		},
	} );
} )( window.wp );
