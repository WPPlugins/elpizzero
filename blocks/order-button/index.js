/**
 * Editor side of the block. The website prints it from PHP. No build step: this file is the source.
 */
( function ( blocks, blockEditor, components, element, i18n ) {
	'use strict';

	var el = element.createElement;
	var __ = i18n.__;

	function preview( label ) {
		return el(
			'span',
			{ key: label, className: 'elpizzero-button', style: { backgroundColor: '#b4451f', color: '#ffffff' } },
			label
		);
	}

	blocks.registerBlockType( 'elpizzero/order-button', {
		edit: function ( props ) {
			var action = props.attributes.action;
			var text = props.attributes.text;
			var labels = [];
			if ( 'reserve' !== action ) {
				labels.push( ( 'both' !== action && text ) || __( 'Order', 'elpizzero' ) );
			}
			if ( 'order' !== action ) {
				labels.push( ( 'both' !== action && text ) || __( 'Book a table', 'elpizzero' ) );
			}
			return el(
				'div',
				blockEditor.useBlockProps(),
				el(
					blockEditor.InspectorControls,
					null,
					el(
						components.PanelBody,
						{ title: __( 'Button', 'elpizzero' ) },
						el( components.SelectControl, {
							label: __( 'What it does', 'elpizzero' ),
							value: action,
							options: [
								{ value: 'order', label: __( 'Order', 'elpizzero' ) },
								{ value: 'reserve', label: __( 'Book a table', 'elpizzero' ) },
								{ value: 'both', label: __( 'Both buttons', 'elpizzero' ) }
							],
							onChange: function ( value ) {
								props.setAttributes( { action: value } );
							}
						} ),
						'both' !== action && el( components.TextControl, {
							label: __( 'Text', 'elpizzero' ),
							help: __( 'Leave it empty to use the text in “Menu and orders”.', 'elpizzero' ),
							value: text,
							onChange: function ( value ) {
								props.setAttributes( { text: value.slice( 0, 40 ) } );
							}
						} ),
						el( 'p', null, __( 'Color and menu are in “Menu and orders”, in the WordPress sidebar.', 'elpizzero' ) )
					)
				),
				el( 'span', { className: 'elpizzero-buttons' }, labels.map( preview ) )
			);
		},
		save: function () {
			return null;
		}
	} );
}( window.wp.blocks, window.wp.blockEditor, window.wp.components, window.wp.element, window.wp.i18n ) );
