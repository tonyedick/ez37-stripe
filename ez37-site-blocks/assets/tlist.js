/**
 * Testimonials page: each industry row slides (arrows and dots are added here), and a whole person card is clickable.
 * Does nothing inside the Elementor editor, where the cards stay in a plain row so each can be edited.
 */
( function () {
	'use strict';

	if ( document.body.classList.contains( 'elementor-editor-active' ) ) {
		return;
	}

	var arrowL = '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 6l-6 6 6 6"/></svg>';
	var arrowR = '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>';

	document.querySelectorAll( '.ezt-car' ).forEach( function ( car ) {
		var wrap = car.closest( '.ezt-wrap' );
		var track = car.querySelector( '.ezt-track' );
		var dots = car.querySelector( '.ezt-dots' );
		var ctrl = wrap ? wrap.querySelector( '.ezt-ctrl' ) : null;
		if ( ! track || ! dots || ! ctrl || car.classList.contains( 'is-ready' ) ) {
			return;
		}
		car.classList.add( 'is-ready' );

		var cards = track.children;
		var pages = 1;

		var prev = document.createElement( 'button' );
		prev.type = 'button';
		prev.className = 'ezt-prev';
		prev.setAttribute( 'aria-label', 'Previous' );
		prev.innerHTML = arrowL;
		var next = document.createElement( 'button' );
		next.type = 'button';
		next.className = 'ezt-next';
		next.setAttribute( 'aria-label', 'Next' );
		next.innerHTML = arrowR;
		ctrl.appendChild( prev );
		ctrl.appendChild( next );

		function per() {
			var w = window.innerWidth;
			return w >= 1100 ? 4 : ( w >= 700 ? 2 : 1 );
		}
		function step() {
			return cards.length > 1 ? cards[ 1 ].offsetLeft - cards[ 0 ].offsetLeft : track.clientWidth;
		}
		function cur() {
			return Math.min( pages - 1, Math.round( Math.round( track.scrollLeft / step() ) / per() ) );
		}
		function go( i ) {
			i = Math.max( 0, Math.min( pages - 1, i ) );
			track.scrollTo( { left: i * per() * step(), behavior: 'smooth' } );
		}
		function update() {
			var c = cur();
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
				( function ( n ) {
					var b = document.createElement( 'button' );
					b.type = 'button';
					b.className = 'ezt-dot';
					b.setAttribute( 'aria-label', 'Show group ' + ( n + 1 ) );
					b.addEventListener( 'click', function () {
						go( n );
					} );
					dots.appendChild( b );
				}( i ) );
			}
			car.classList.toggle( 'is-single', pages < 2 );
			update();
		}

		prev.addEventListener( 'click', function () {
			go( cur() - 1 );
		} );
		next.addEventListener( 'click', function () {
			go( cur() + 1 );
		} );
		track.addEventListener( 'scroll', function () {
			window.requestAnimationFrame( update );
		}, { passive: true } );
		window.addEventListener( 'resize', build );
		build();
	} );

	// Whole card opens the person's page (or LinkedIn) like its own link does.
	document.querySelectorAll( '.ezt-card' ).forEach( function ( card ) {
		var link = card.querySelector( '.ezt-card__go a' );
		if ( ! link ) {
			return;
		}
		card.style.cursor = 'pointer';
		card.addEventListener( 'click', function ( e ) {
			if ( e.target.closest( 'a' ) ) {
				return;
			}
			if ( link.target === '_blank' ) {
				window.open( link.href, '_blank', 'noopener' );
			} else {
				window.location.href = link.href;
			}
		} );
	} );
}() );
