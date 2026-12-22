/**
 * Home hero: fades between photo slides and their text blocks (slide N with text N), adds the dots,
 * pauses on hover and stays still for visitors who prefer reduced motion.
 * Does nothing inside the Elementor editor, where every slide and text block stays visible for editing.
 */
( function () {
	'use strict';

	if ( document.body.classList.contains( 'elementor-editor-active' ) ) {
		return;
	}

	function init( stage ) {
		var slides = Array.prototype.slice.call( stage.querySelectorAll( '.ezs-hero__slides > .ezs-hero__slide' ) );
		var copies = Array.prototype.slice.call( stage.querySelectorAll( '.ezs-hero__copies > .ezs-hero__copy' ) );
		var n = copies.length; // the photo is fixed (one image); the text blocks drive the slides
		if ( n < 2 ) {
			return;
		}

		var box = document.createElement( 'div' );
		box.className = 'ezs-hero__dots';
		var dots = copies.map( function ( s, k ) {
			var b = document.createElement( 'button' );
			b.type = 'button';
			b.className = 'ezs-hero__dot';
			b.setAttribute( 'aria-label', 'Show slide ' + ( k + 1 ) );
			box.appendChild( b );
			return b;
		} );
		stage.appendChild( box );

		var current = Math.max( 0, copies.findIndex( function ( s ) { return s.classList.contains( 'is-on' ); } ) );
		var timer;
		var reduce = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

		function show( list, i ) {
			list.forEach( function ( el, k ) {
				el.classList.toggle( 'is-on', k === i );
			} );
		}

		function go( k ) {
			current = ( k + n ) % n;
			if ( slides.length > 1 ) {
				show( slides, current );
			}
			show( copies, current );
			show( dots, current );
		}

		function start() {
			clearInterval( timer );
			if ( ! reduce ) {
				timer = setInterval( function () {
					go( current + 1 );
				}, 6000 );
			}
		}

		dots.forEach( function ( d, k ) {
			d.addEventListener( 'click', function () {
				go( k );
				start();
			} );
		} );
		stage.addEventListener( 'mouseenter', function () {
			clearInterval( timer );
		} );
		stage.addEventListener( 'mouseleave', start );

		go( current );
		start();
	}

	document.querySelectorAll( '.ezs-hero__stage' ).forEach( init );
}() );
