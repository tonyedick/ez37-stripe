/**
 * Core-value tiles (.ezab-phil__val): make each tile reachable by keyboard so it flips on focus as well as on hover.
 */
( function () {
	'use strict';

	if ( document.body.classList.contains( 'elementor-editor-active' ) ) {
		return;
	}

	document.querySelectorAll( '.ezab-phil__val' ).forEach( function ( tile ) {
		tile.setAttribute( 'tabindex', '0' );
	} );
}() );
