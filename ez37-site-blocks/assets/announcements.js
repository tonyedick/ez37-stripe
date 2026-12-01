/**
 * Announcement bar: live countdown and automatic hiding of expired messages.
 * (Covers cached pages, where the server cannot remove an expired item.)
 */
( function () {
	'use strict';

	var SELECTOR = '.ez37-ticker[data-ez37-ann]';

	if ( ! document.querySelector( SELECTOR ) ) {
		return;
	}

	function pad( n ) {
		return n < 10 ? '0' + n : String( n );
	}

	function tick() {
		var now = Date.now();

		document.querySelectorAll( SELECTOR + ' .ez37-ticker__item' ).forEach( function ( item ) {
			var hideAt = parseInt( item.getAttribute( 'data-hide-at' ) || '0', 10 );
			if ( hideAt && now >= hideAt ) {
				item.remove();
				return;
			}

			var cd = item.querySelector( '.ez37-cd' );
			if ( ! cd ) {
				return;
			}
			var end = Date.parse( cd.getAttribute( 'data-end' ) );
			if ( isNaN( end ) ) {
				return;
			}
			var s = Math.max( 0, Math.floor( ( end - now ) / 1000 ) );
			var days = Math.floor( s / 86400 );
			cd.textContent = ( days > 0 ? days + 'd ' : '' ) +
				pad( Math.floor( ( s % 86400 ) / 3600 ) ) + ':' +
				pad( Math.floor( ( s % 3600 ) / 60 ) ) + ':' +
				pad( s % 60 );
		} );

		document.querySelectorAll( SELECTOR ).forEach( function ( bar ) {
			if ( ! bar.querySelector( '.ez37-ticker__item' ) ) {
				bar.remove();
			}
		} );
	}

	tick();
	setInterval( tick, 1000 );
}() );
