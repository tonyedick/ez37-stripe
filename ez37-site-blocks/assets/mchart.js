/**
 * Case study before/after chart (.ezm-chart): positions the dots from the numbers in the row (Before / After text),
 * recalculates the Change column and the axis range. So editing a score in Elementor moves its dots on the live page.
 * Does nothing inside the Elementor editor (the chart keeps the positions saved with the page).
 */
( function () {
	'use strict';

	if ( document.body.classList.contains( 'elementor-editor-active' ) ) {
		return;
	}

	function num( el ) {
		return el ? parseFloat( el.textContent.replace( /[^0-9.\-]/g, '' ) ) : NaN;
	}

	function setText( el, text ) {
		var p = el.querySelector( 'p' ) || el.querySelector( '.elementor-widget-container' ) || el;
		p.textContent = text;
	}

	document.querySelectorAll( '.ezm-chart' ).forEach( function ( root ) {
		var vals = [];
		root.querySelectorAll( '.ezm__row' ).forEach( function ( row ) {
			var b = num( row.querySelector( '.ezm__vb' ) );
			var a = num( row.querySelector( '.ezm__va' ) );
			if ( isNaN( b ) || isNaN( a ) ) {
				return;
			}
			row.style.setProperty( '--b', b );
			row.style.setProperty( '--a', a );
			row.classList.toggle( 'is-fall', a < b );
			vals.push( b, a );
			var ch = row.querySelector( '.ezm__ch' );
			if ( ch ) {
				var d = Math.round( ( a - b ) * 10 ) / 10;
				setText( ch, ( d > 0 ? '+' : ( d < 0 ? '−' : '' ) ) + ( root.classList.contains( 'ezm-chart--s10' ) ? Math.abs( d ).toFixed( 1 ) : Math.abs( d ) ) );
			}
		} );
		if ( vals.length ) {
			if ( root.classList.contains( 'ezm-chart--s10' ) ) { // scores out of 10: axis hugs the data
				root.style.setProperty( '--lo', Math.floor( Math.min.apply( null, vals ) - 1 ) );
				root.style.setProperty( '--hi', Math.ceil( Math.max.apply( null, vals ) + 0.5 ) );
			} else {
				root.style.setProperty( '--lo', Math.floor( ( Math.min.apply( null, vals ) - 6 ) / 10 ) * 10 );
				root.style.setProperty( '--hi', Math.ceil( ( Math.max.apply( null, vals ) + 4 ) / 10 ) * 10 );
			}
		}
	} );
}() );
