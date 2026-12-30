/**
 * The block in the editor: the settings, and the server's own HTML as the
 * preview. Plain JavaScript on WordPress's globals, no build step.
 */
( function ( wp ) {
	'use strict';

	const { createElement: el, Fragment } = wp.element;
	const { InspectorControls, useBlockProps } = wp.blockEditor;
	const { PanelBody, RadioControl, CheckboxControl, Disabled } = wp.components;
	const { __ } = wp.i18n;
	const ServerSideRender = wp.serverSideRender;
	const NAME = 'circleone/yrityshakemisto';

	function Edit( { attributes, setAttributes } ) {
		const { view, columns } = attributes;

		function toggle( column, shown ) {
			setAttributes( {
				columns: Object.keys( window.coyhColumns ).filter( ( key ) =>
					key === column ? shown : columns.includes( key )
				),
			} );
		}

		return el(
			Fragment,
			null,
			el(
				InspectorControls,
				null,
				el(
					PanelBody,
					{ title: __( 'Sisältö', 'circleone-yrityshakemisto' ) },
					el( RadioControl, {
						label: __( 'Näytä', 'circleone-yrityshakemisto' ),
						selected: view,
						options: [
							{ value: 'both', label: __( 'Palveluhaku ja yrityshaku', 'circleone-yrityshakemisto' ) },
							{ value: 'services', label: __( 'Vain palveluhaku', 'circleone-yrityshakemisto' ) },
							{ value: 'companies', label: __( 'Vain yrityshaku', 'circleone-yrityshakemisto' ) },
						],
						onChange: ( value ) => setAttributes( { view: value } ),
					} )
				),
				view !== 'services' &&
					el(
						PanelBody,
						{ title: __( 'Oletuksena näkyvät sarakkeet', 'circleone-yrityshakemisto' ) },
						Object.entries( window.coyhColumns ).map( ( [ key, label ] ) =>
							el( CheckboxControl, {
								key,
								label,
								checked: columns.includes( key ),
								onChange: ( shown ) => toggle( key, shown ),
								__nextHasNoMarginBottom: true,
							} )
						)
					)
			),
			el(
				'div',
				useBlockProps( { style: { maxHeight: '700px', overflow: 'auto' } } ),
				el( Disabled, null, el( ServerSideRender, { block: NAME, attributes } ) )
			)
		);
	}

	wp.blocks.registerBlockType( NAME, { edit: Edit, save: () => null } );
} )( window.wp );
