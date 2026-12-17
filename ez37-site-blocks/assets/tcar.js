/**
 * Testimonials row (.ezs-tcar): builds the previous/next arrows and dots and slides the cards sideways
 * (two per view on desktop, one on phones). Does nothing inside the Elementor editor, where all cards stay
 * visible in a wrapped grid so each can be edited.
 */
( function () {
	'use strict';

	if ( document.body.classList.contains( 'elementor-editor-active' ) ) {
		return;
	}

	var L = '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 6l-6 6 6 6"/></svg>';
	var R = '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>';

	function init( root ) {
		var track = root.querySelector( ':scope > .ezs-tcar__track' );
		if ( ! track || root.classList.contains( 'is-ready' ) ) {
			return;
		}
		var cards = track.children;
		var nav = document.createElement( 'div' );
		nav.className = 'ezs-tcar__nav';
		nav.innerHTML = '<button type="button" class="ezs-tcar__prev" aria-label="Previous testimonials">' + L + '</button><div class="ezs-tcar__dots"></div><button type="button" class="ezs-tcar__next" aria-label="Next testimonials">' + R + '</button>';
		root.appendChild( nav );
		root.classList.add( 'is-ready' );

		var prev = nav.querySelector( '.ezs-tcar__prev' );
		var next = nav.querySelector( '.ezs-tcar__next' );
		var dots = nav.querySelector( '.ezs-tcar__dots' );
		var pages = 1;

		function per() {
			return window.matchMedia( '(min-width:768px)' ).matches && ! root.classList.contains( 'ezs-tcar--one' ) ? 2 : 1;
		}
		function cur() {
			var w = track.clientWidth;
			return w ? Math.round( track.scrollLeft / w ) : 0;
		}
		function go( i ) {
			track.scrollTo( { left: i * track.clientWidth, behavior: 'smooth' } );
		}
		function update() {
			var c = Math.min( cur(), pages - 1 );
			Array.prototype.forEach.call( dots.children, function ( d, k ) {
				d.classList.toggle( 'is-on', k === c );
			} );
			prev.disabled = c <= 0;
			next.disabled = c >= pages - 1;
		}
		function build() {
			pages = Math.max( 1, Math.ceil( cards.length / per() ) );
			dots.innerHTML = '';
			for ( var i = 0; i < pages; i++ ) {
				( function ( i ) {
					var b = document.createElement( 'button' );
					b.type = 'button';
					b.className = 'ezs-tcar__dot';
					b.setAttribute( 'aria-label', 'Show testimonials ' + ( i + 1 ) );
					b.addEventListener( 'click', function () { go( i ); } );
					dots.appendChild( b );
				}( i ) );
			}
			root.classList.toggle( 'is-single', pages < 2 );
			update();
		}

		prev.addEventListener( 'click', function () { go( cur() - 1 ); } );
		next.addEventListener( 'click', function () { go( cur() + 1 ); } );
		track.addEventListener( 'scroll', function () { window.requestAnimationFrame( update ); }, { passive: true } );
		window.addEventListener( 'resize', build );
		build();
	}

	document.querySelectorAll( '.ezs-tcar' ).forEach( init );
}() );
