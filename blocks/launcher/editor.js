/**
 * Editor side of the "Accessibility button" block: a preview of the button and a field for its text. The front
 * end renders it in PHP (Front::render_block()).
 *
 * @param {Object} wp The WordPress script globals (wp.i18n, wp.blocks...).
 * @package
 * @copyright 2026 Adam Jenkins <adam@wisecat.net>
 * @license   GPL-3.0-or-later
 */
( function ( wp ) {
	const { registerBlockType } = wp.blocks;
	const { useBlockProps, InspectorControls } = wp.blockEditor;
	const { PanelBody, TextControl } = wp.components;
	const { createElement: el, Fragment } = wp.element;
	const { __ } = wp.i18n;

	registerBlockType( 'jalt-accessibility/launcher', {
		edit: function Edit( { attributes, setAttributes } ) {
			const label =
				attributes.label ||
				__( 'Accessibility settings', 'jalt-accessibility' );
			return el(
				Fragment,
				null,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Button', 'jalt-accessibility' ) },
						el( TextControl, {
							label: __( 'Button text', 'jalt-accessibility' ),
							help: __(
								'Leave empty for "Accessibility settings".',
								'jalt-accessibility'
							),
							value: attributes.label,
							onChange: ( value ) =>
								setAttributes( { label: value } ),
							__nextHasNoMarginBottom: true,
						} )
					)
				),
				el(
					'div',
					useBlockProps(),
					el(
						'button',
						{
							type: 'button',
							className: 'ja11y-trigger wp-element-button',
							disabled: true,
						},
						label
					)
				)
			);
		},
		save: () => null,
	} );
} )( window.wp );
