/**
 * Logo strip (.ezh-marquee): copies the set of logos once so the strip scrolls endlessly, then switches the
 * scrolling on. The copy is hidden from screen readers. Does nothing inside the Elementor editor, where the single
 * set stays visible and wrapped so each logo can be edited.
 */
( function () {
	'use strict';

	if ( document.body.classList.contains( 'elementor-editor-active' ) ) {
		return;
	}

	document.querySelectorAll( '.ezh-marquee' ).forEach( function ( marquee ) {
		var track = marquee.querySelector( ':scope > .ezh-marquee__track' );
		var set = track ? track.querySelector( ':scope > .ezh-marquee__set' ) : null;
		if ( ! set || marquee.classList.contains( 'is-ready' ) ) {
			return;
		}

		var copy = set.cloneNode( true );
		copy.setAttribute( 'aria-hidden', 'true' );
		copy.querySelectorAll( 'img' ).forEach( function ( img ) {
			img.alt = '';
		} );
		track.appendChild( copy );

		marquee.setAttribute( 'role', 'group' );
		marquee.setAttribute( 'aria-label', 'Organisations we have worked with' );
		marquee.classList.add( 'is-ready' );
	} );
}() );
