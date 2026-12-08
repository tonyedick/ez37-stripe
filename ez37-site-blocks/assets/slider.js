/**
 * Faculty slider (.ezpg-slider): the previous/next button widgets scroll the track (.ezpg-slider__track) one view at a time.
 * The track is a row of ordinary Elementor containers, so editors can add, remove or reorder people.
 * Does nothing inside the Elementor editor, where the track stays freely scrollable.
 */
( function () {
	'use strict';

	if ( document.body.classList.contains( 'elementor-editor-active' ) ) {
		return;
	}

	document.querySelectorAll( '.ezpg-slider' ).forEach( function ( wrap ) {
		var track = wrap.querySelector( '.ezpg-slider__track' );
		var prev = wrap.querySelector( '.ezpg-slider__btn--prev' );
		var next = wrap.querySelector( '.ezpg-slider__btn--next' );
		if ( ! track || ! prev || ! next ) {
			return;
		}
		track.setAttribute( 'role', 'region' );
		track.setAttribute( 'aria-label', 'Faculty members' );
		track.tabIndex = 0;

		function update() {
			var max = track.scrollWidth - track.clientWidth - 2;
			prev.classList.toggle( 'is-disabled', track.scrollLeft <= 2 );
			next.classList.toggle( 'is-disabled', track.scrollLeft >= max );
		}

		[ [ prev, -1, 'Previous faculty members' ], [ next, 1, 'Next faculty members' ] ].forEach( function ( b ) {
			var link = b[ 0 ].querySelector( 'a' ) || b[ 0 ];
			link.setAttribute( 'aria-label', b[ 2 ] );
			b[ 0 ].addEventListener( 'click', function ( e ) {
				e.preventDefault();
				track.scrollBy( { left: b[ 1 ] * track.clientWidth, behavior: 'smooth' } );
			} );
		} );
		track.addEventListener( 'scroll', update, { passive: true } );
		window.addEventListener( 'resize', update );
		update();
	} );
}() );
