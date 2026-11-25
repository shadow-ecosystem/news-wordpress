( function ( wp ) {
	'use strict';

	var el = wp.element.createElement;
	var registerBlockType = wp.blocks.registerBlockType;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var ServerSideRender = wp.serverSideRender && ( wp.serverSideRender.default || wp.serverSideRender );

	registerBlockType( 'theme/widget-a', {
		title: 'WIDGET A',
		icon: 'layout',
		category: 'widgets',
		edit: function () {
			var blockProps = useBlockProps();
			var content = ServerSideRender
				? el( ServerSideRender, { block: 'theme/widget-a' } )
				: el( 'div', { className: 'theme-widget theme-widget-a' }, el( 'p', null, 'WIDGET A placeholder text.' ) );

			return el( 'div', blockProps, content );
		},
		save: function () {
			return null;
		},
	} );
}( window.wp ) );
