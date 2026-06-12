( function ( blocks, element, serverSideRender, i18n ) {
	var el = element.createElement;

	blocks.registerBlockType( 'wp-loc-mc/currency-switcher', {
		title: i18n.__( 'Currency Switcher', 'wp-loc-mc' ),
		icon: 'money-alt',
		category: 'widgets',
		attributes: {
			template: { type: 'string', default: 'dropdown' },
		},
		edit: function ( props ) {
			return el( 'div', {},
				el( serverSideRender, {
					block: 'wp-loc-mc/currency-switcher',
					attributes: props.attributes,
				} )
			);
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp.blocks, window.wp.element, window.wp.serverSideRender, window.wp.i18n );
