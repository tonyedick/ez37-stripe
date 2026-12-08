/**
 * "Read more / Read less" (.ezg-more): a text link (same style as the homepage "Read more" links) shows or hides the block that follows it.
 * Without JavaScript, and inside the Elementor editor, everything stays visible so it can always be read and edited.
 */
( function () {
	'use strict';

	if ( document.body.classList.contains( 'elementor-editor-active' ) ) {
		return;
	}

	document.querySelectorAll( '.ezg-more' ).forEach( function ( box ) {
		var wrap = box.querySelector( '.ezg-more__btn' );
		if ( ! wrap ) {
			return;
		}
		var btn = wrap.querySelector( 'a, button' ) || wrap;
		var label = btn;
		var more = label.textContent.trim() || 'Read more \u2193';
		var less = 'Read less \u2191';

		box.classList.add( 'ezg-js' );
		btn.setAttribute( 'role', 'button' );
		btn.setAttribute( 'aria-expanded', 'false' );

		btn.addEventListener( 'click', function ( e ) {
			e.preventDefault();
			var open = box.classList.toggle( 'is-open' );
			btn.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
			label.textContent = open ? less : more;
		} );
	} );
}() );
