/**
 * Privacy Policy / Terms tabs (editable page). The two tab names are ordinary text widgets with the classes
 * ezl-tab--privacy and ezl-tab--terms. Clicking one shows its panel. Inside the Elementor editor, and without
 * JavaScript, both panels stay visible so they can always be read and edited.
 */
( function () {
	'use strict';

	if ( document.body.classList.contains( 'elementor-editor-active' ) ) {
		return;
	}

	document.querySelectorAll( '.ezl-doc--native' ).forEach( function ( doc ) {
		var tabs = doc.querySelectorAll( '.ezl-tab' );
		if ( ! tabs.length ) {
			return;
		}
		function keyOf( tab ) {
			return tab.classList.contains( 'ezl-tab--terms' ) ? 'terms' : 'privacy';
		}
		function show( key ) {
			doc.setAttribute( 'data-tab', key );
			tabs.forEach( function ( t ) {
				var on = keyOf( t ) === key;
				t.classList.toggle( 'is-active', on );
				t.setAttribute( 'aria-selected', on ? 'true' : 'false' );
			} );
		}
		tabs.forEach( function ( t ) {
			t.setAttribute( 'role', 'tab' );
			t.setAttribute( 'tabindex', '0' );
			t.addEventListener( 'click', function () { show( keyOf( t ) ); } );
			t.addEventListener( 'keydown', function ( e ) {
				if ( 'Enter' === e.key || ' ' === e.key ) {
					e.preventDefault();
					show( keyOf( t ) );
				}
			} );
		} );
		doc.classList.add( 'ezl-js' );
		show( 'privacy' );
	} );
}() );
