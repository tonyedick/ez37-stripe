/**
 * Accordions (.ezn-acc): click a question to open its answer. One row is open at a time.
 * Each row is .ezn-acc__item holding .ezn-acc__q (the question) and .ezn-acc__a (the answer).
 * Does nothing inside the Elementor editor, where every answer stays open for editing.
 */
( function () {
	'use strict';

	if ( document.body.classList.contains( 'elementor-editor-active' ) ) {
		return;
	}

	document.querySelectorAll( '.ezn-acc' ).forEach( function ( acc ) {
		var items = Array.prototype.slice.call( acc.querySelectorAll( ':scope > .ezn-acc__item' ) );

		function set( item, open ) {
			item.classList.toggle( 'is-open', open );
			var q = item.querySelector( ':scope > .ezn-acc__q' );
			if ( q ) {
				q.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
			}
		}

		items.forEach( function ( item ) {
			var q = item.querySelector( ':scope > .ezn-acc__q' );
			if ( ! q ) {
				return;
			}
			q.setAttribute( 'role', 'button' );
			q.setAttribute( 'tabindex', '0' );
			set( item, item.classList.contains( 'is-open' ) );
			function toggle() {
				var open = ! item.classList.contains( 'is-open' );
				items.forEach( function ( other ) {
					set( other, other === item ? open : false );
				} );
			}
			q.addEventListener( 'click', toggle );
			q.addEventListener( 'keydown', function ( e ) {
				if ( e.key === 'Enter' || e.key === ' ' ) {
					e.preventDefault();
					toggle();
				}
			} );
		} );
	} );
}() );
