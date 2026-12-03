/**
 * Coaching team: clicking a small faculty photo shows that coach in the large panel.
 * Photo N belongs to panel N (same order). Photos become keyboard-operable buttons.
 * Does nothing inside the Elementor editor, where every panel stays visible for editing.
 */
( function () {
	'use strict';

	if ( document.body.classList.contains( 'elementor-editor-active' ) ) {
		return;
	}

	document.querySelectorAll( '.ezh-team__grid' ).forEach( function ( grid ) {
		var card = grid.querySelector( '.ezh-coach' );
		var panels = Array.prototype.slice.call( grid.querySelectorAll( '.ezh-coach > .ezh-coach__panel' ) );
		var thumbs = Array.prototype.slice.call( grid.querySelectorAll( '.ezh-avatars > .ezh-thumb' ) );
		if ( ! card || panels.length < 2 || ! thumbs.length ) {
			return;
		}

		function show( i ) {
			panels.forEach( function ( p, k ) {
				p.classList.toggle( 'is-on', k === i );
			} );
			thumbs.forEach( function ( t, k ) {
				t.classList.toggle( 'is-active', k === i );
				t.setAttribute( 'aria-pressed', k === i ? 'true' : 'false' );
			} );
			if ( window.matchMedia( '(max-width:767px)' ).matches ) {
				card.scrollIntoView( { behavior: 'smooth', block: 'start' } );
			}
		}

		thumbs.forEach( function ( t, i ) {
			var name = t.querySelector( '.ezh-thumb__name' );
			t.setAttribute( 'role', 'button' );
			t.setAttribute( 'tabindex', '0' );
			t.setAttribute( 'aria-label', 'Show ' + ( name ? name.textContent.trim() : 'coach ' + ( i + 1 ) ) );
			t.addEventListener( 'click', function () { show( i ); } );
			t.addEventListener( 'keydown', function ( e ) {
				if ( e.key === 'Enter' || e.key === ' ' ) {
					e.preventDefault();
					show( i );
				}
			} );
		} );

		var start = Math.max( 0, panels.findIndex( function ( p ) { return p.classList.contains( 'is-on' ); } ) );
		panels.forEach( function ( p, k ) {
			p.classList.toggle( 'is-on', k === start );
		} );
		thumbs.forEach( function ( t, k ) {
			t.setAttribute( 'aria-pressed', k === start ? 'true' : 'false' );
		} );
	} );
}() );
