/**
 * Programme tabs (.ezpt): switches between tab containers and their panels, matched by order.
 * Tabs and panels are ordinary Elementor containers, so editors can edit and duplicate them.
 * Does nothing inside the Elementor editor, where every panel stays visible for editing.
 */
( function () {
	'use strict';

	if ( document.body.classList.contains( 'elementor-editor-active' ) ) {
		return;
	}

	function init( root ) {
		var strip = root.querySelector( ':scope > .ezpt__tabs' );
		var tabs = strip ? Array.prototype.slice.call( strip.querySelectorAll( ':scope > .ezpt__tab' ) ) : [];
		var holder = root.querySelector( ':scope > .ezpt__panels' );
		var panels = holder ? Array.prototype.slice.call( holder.querySelectorAll( ':scope > .ezpt__panel' ) ) : [];
		if ( ! tabs.length || tabs.length !== panels.length ) {
			return;
		}

		strip.setAttribute( 'role', 'tablist' );

		function select( index, focus ) {
			tabs.forEach( function ( tab, i ) {
				var on = i === index;
				tab.classList.toggle( 'is-on', on );
				tab.setAttribute( 'aria-selected', on ? 'true' : 'false' );
				tab.tabIndex = on ? 0 : -1;
				panels[ i ].classList.toggle( 'is-on', on );
				panels[ i ].hidden = ! on;
			} );
			if ( focus ) {
				tabs[ index ].focus();
			}
			var tab = tabs[ index ];
			if ( strip.scrollTo && strip.scrollWidth > strip.clientWidth ) {
				strip.scrollTo( { left: tab.offsetLeft - ( strip.clientWidth - tab.offsetWidth ) / 2, behavior: 'smooth' } );
			}
		}

		tabs.forEach( function ( tab, i ) {
			tab.setAttribute( 'role', 'tab' );
			panels[ i ].setAttribute( 'role', 'tabpanel' );
			tab.addEventListener( 'click', function () {
				select( i, false );
				if ( panels[ i ].id && window.history && history.replaceState ) {
					history.replaceState( null, '', '#' + panels[ i ].id );
				}
			} );
			tab.addEventListener( 'keydown', function ( e ) {
				if ( 'Enter' === e.key || ' ' === e.key ) {
					e.preventDefault();
					select( i, false );
				} else if ( 'ArrowRight' === e.key || 'ArrowDown' === e.key ) {
					e.preventDefault();
					select( ( i + 1 ) % tabs.length, true );
				} else if ( 'ArrowLeft' === e.key || 'ArrowUp' === e.key ) {
					e.preventDefault();
					select( ( i - 1 + tabs.length ) % tabs.length, true );
				}
			} );
		} );

		var first = Math.max( 0, tabs.findIndex( function ( t ) { return t.classList.contains( 'is-on' ); } ) );
		select( first, false );

		// A panel with an ID can be opened from a link (e.g. the Partnerships menu: page#operational-partnerships).
		function fromHash( scroll ) {
			var id = window.location.hash.replace( '#', '' );
			var at = id ? panels.findIndex( function ( p ) { return p.id === id; } ) : -1;
			if ( at >= 0 ) {
				select( at, false );
				if ( scroll ) {
					root.scrollIntoView( { block: 'start' } );
				}
			}
		}
		fromHash( true );
		window.addEventListener( 'hashchange', function () { fromHash( true ); } );
	}

	document.querySelectorAll( '.ezpt' ).forEach( init );
}() );
