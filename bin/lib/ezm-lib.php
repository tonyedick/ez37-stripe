<?php
/**
 * Case study components: "About the programme" (category page) and "Measured impact" (before/after chart + score panels).
 * Each exists twice: ezm_html_*() for the normal pages and ezm_native_*() for the editable pages (native Elementor widgets).
 * Class names are shared, so one stylesheet (design/ez37-cases.css) styles both; design/ez37-native-cases.css bridges Elementor.
 * The chart dots are positioned from the numbers: CSS variables --b / --a on each row, --lo / --hi on the chart.
 * assets/mchart.js re-reads the numbers on the live editable page, so editing a number in Elementor moves its dots.
 */

function ezm_t( string $t ): string {
	return esc_html( html_entity_decode( $t, ENT_QUOTES, 'UTF-8' ) );
}

/** Axis range: a tidy multiple of ten below the lowest and above the highest score. */
function ezm_scale( array $chart ): array {
	if ( ! empty( $chart['dp'] ) ) { // scores out of 10 (decimals): axis hugs the data, e.g. 6 to 10
		$w = array();
		foreach ( $chart['rows'] as $r ) {
			$w[] = $r[1];
			$w[] = $r[2];
		}
		return array( (int) floor( min( $w ) - 1 ), (int) ceil( max( $w ) + 0.5 ) );
	}
	$v = ! empty( $chart['focus'] ) ? array( $chart['focus'][2], $chart['focus'][3] ) : array();
	foreach ( $chart['rows'] as $r ) {
		$v[] = $r[1];
		$v[] = $r[2];
	}
	return array( (int) ( floor( ( min( $v ) - 6 ) / 10 ) * 10 ), (int) ( ceil( ( max( $v ) + 4 ) / 10 ) * 10 ) );
}

/** A score with $dp decimals ("8.8"); $dp 0 gives a whole number. */
function ezm_num( $v, int $dp = 0 ): string {
	return number_format( (float) $v, $dp, '.', '' );
}

function ezm_delta( $before, $after, int $dp = 0 ): string {
	$d = round( $after - $before, $dp );
	return ( $d > 0 ? '+' : ( $d < 0 ? '&minus;' : '' ) ) . number_format( abs( $d ), $dp, '.', '' );
}

/* ------------------------------------------------------------------ About the programme */

function ezm_html_about( array $a ): string {
	$li = '';
	foreach ( $a['list'] as $t ) {
		$li .= '<li>' . wp_kses( $t, array() ) . '</li>';
	}
	$who = ! empty( $a['who'] ) ? '<p class="ezc-about__who"><b>' . wp_kses( $a['who_label'], array() ) . '</b>' . wp_kses( $a['who'], array() ) . '</p>' : '';
	$eye = ! empty( $a['eyebrow'] ) ? '<span class="ezpg-eyebrow">' . esc_html( $a['eyebrow'] ) . '</span>' : '';
	return '<div class="ezc-wrap"><div class="ezc-about__grid"><div class="ezc-about__main">' . $eye . '<h2>' . ( $a['title'] ?? 'About the <span class="ez37-hl">Programme</span>' ) . '</h2><p class="ezc-about__lead">' . wp_kses( $a['lead'], array() ) . '</p>'
		. $who . '</div>'
		. '<div class="ezc-about__card"><h3>' . esc_html( $a['list_in'] ) . '</h3><ul>' . $li . '</ul></div></div>' . ezg_html_principles( $a['principles'] ?? array() ) . '</div>';
}

function ezm_native_about( array $a ): array {
	return ezn_section(
		'ezc-about',
		array(
			ezn_con(
				array(
					ezn_con(
						array(
							ezn_con(
								array(
									...( ! empty( $a['eyebrow'] ) ? array( ezn_text( '<p>' . esc_html( $a['eyebrow'] ) . '</p>', 'ezpg-eyebrow' ) ) : array() ),
									ezn_heading( $a['title'] ?? 'About the <span class="ez37-hl">Programme</span>', 'h2' ),
									ezn_text( '<p>' . wp_kses( $a['lead'], array() ) . '</p>', 'ezc-about__lead ezn-t' ),
									...( ! empty( $a['who'] ) ? array( ezn_con(
										array(
											ezn_heading( wp_kses( $a['who_label'], array() ), 'div', 'ezc-about__wl ezn-t' ),
											ezn_text( '<p>' . wp_kses( $a['who'], array() ) . '</p>', 'ezc-about__wt ezn-t' ),
										),
										'ezc-about__who'
									) ) : array() ),
								),
								'ezc-about__main'
							),
							ezn_con(
								array(
									ezn_heading( esc_html( $a['list_in'] ), 'h3' ),
									ezn_text( '<ul>' . implode( '', array_map( static fn( $t ) => '<li>' . wp_kses( $t, array() ) . '</li>', $a['list'] ) ) . '</ul>', 'ezc-about__list' ),
								),
								'ezc-about__card'
							),
						),
						'ezc-about__grid',
						array( 'flex_direction' => 'row' )
					),
					...ezg_native_principles( $a['principles'] ?? array() ),
				),
				'ezc-wrap'
			),
		)
	);
}

/* ------------------------------------------------------------------ Measured impact */

function ezm_html_impact( array $i ): string {
	$aside = ! empty( $i['aside'] ) ? ezg_html_blocks( array( isset( $i['aside']['quotes'] ) ? $i['aside'] : array( 'slider' => $i['aside'], 'one' => true ) ) ) : '';
	$out   = ( $aside ? '<div class="ezc-wrap ezc-wrap--split"><div class="ezc-split__main">' : '<div class="ezc-wrap">' ) . '<h2>Measured <span class="ez37-hl">Impact</span></h2><p class="ezc-outcome__lead">' . wp_kses( $i['lead'], array() ) . '</p>';
	if ( ! empty( $i['chart'] ) ) {
		$c = $i['chart'];
		list( $lo, $hi ) = ezm_scale( $c );
		$dp  = (int) ( $c['dp'] ?? 0 );
		$row = static function ( string $label, string $note, $b, $a, bool $focus ) use ( $dp ): string {
			return '<div class="ezm__row' . ( $focus ? ' ezm__row--focus' : '' ) . ( $a < $b ? ' is-fall' : '' ) . '" style="--b:' . ezm_num( $b, $dp ) . ';--a:' . ezm_num( $a, $dp ) . '">'
				. '<div class="ezm__label">' . ( $focus ? '<b>' . esc_html( $label ) . '</b><small>' . esc_html( $note ) . '</small>' : '<span>' . ezm_t( $label ) . '</span>' ) . '</div>'
				. '<div class="ezm__track"><i class="ezm__line"></i><i class="ezm__dot ezm__dot--b"></i><i class="ezm__dot ezm__dot--a"></i><span class="ezm__vb">' . ezm_num( $b, $dp ) . '</span><span class="ezm__va">' . ezm_num( $a, $dp ) . '</span></div>'
				. '<span class="ezm__ch">' . ezm_delta( $b, $a, $dp ) . '</span></div>';
		};
		$rows = ! empty( $c['focus'] ) ? $row( $c['focus'][0], $c['focus'][1], $c['focus'][2], $c['focus'][3], true ) : '';
		foreach ( $c['rows'] as $r ) {
			$rows .= $row( $r[0], '', $r[1], $r[2], false );
		}
		$out .= '<figure class="ezm ezm-chart' . ( $dp ? ' ezm-chart--s10' : '' ) . '" style="--lo:' . $lo . ';--hi:' . $hi . '" role="group" aria-label="' . esc_attr( ezm_t( $c['caption'] ) ) . '"><div class="ezm__head"><b class="ezm__title">' . esc_html( $c['title'] ) . '</b><span class="ezm__sub">' . esc_html( $c['subtitle'] ) . '</span></div>'
			. '<div class="ezm__legend"><span class="ezm__lgs"><span class="ezm__lg ezm__lg--b">Before</span><span class="ezm__lg ezm__lg--a">After</span></span><span class="ezm__lgc">Change</span></div>' . $rows
			. '<figcaption class="ezm__cap">' . esc_html( $c['caption'] ) . '</figcaption></figure>';
	}
	if ( ! empty( $i['recommend'] ) ) {
		$out .= '<p class="ezc-outcome__lead">' . wp_kses( $i['recommend'], array() ) . '</p>';
	}
	$panels = '';
	foreach ( $i['panels'] as $k => $p ) {
		$panels .= '<div class="ezm-panel' . ( 0 === $k ? ' ezm-panel--lead' : '' ) . '">' . ( ! empty( $p['label'] ) ? '<b class="ezm-panel__label">' . esc_html( $p['label'] ) . '</b>' : '' )
			. '<strong class="ezm-panel__n">' . esc_html( $p['value'] ) . '</strong><p>' . esc_html( $p['text'] ) . '</p>' . ( ! empty( $p['sub'] ) ? '<p class="ezm-panel__sub">' . esc_html( $p['sub'] ) . '</p>' : '' ) . '</div>';
	}
	$out .= '<p class="ezm-panels__cap">' . esc_html( $i['panels_title'] ) . '</p><div class="ezm-panels' . ( 2 === count( $i['panels'] ) ? ' ezm-panels--n2' : '' ) . '">' . $panels . '</div>';
	$out .= ezg_html_blocks( $i['after'] ?? array() );
	return $out . ( $aside ? '</div><aside class="ezc-split__side">' . $aside . '</aside></div>' : '</div>' );
}

function ezm_native_impact( array $i ): array {
	$kids = array(
		ezn_heading( 'Measured <span class="ez37-hl">Impact</span>', 'h2' ),
		ezn_text( '<p>' . wp_kses( $i['lead'], array() ) . '</p>', 'ezc-outcome__lead ezn-t' ),
	);
	if ( ! empty( $i['chart'] ) ) {
		$c = $i['chart'];
		list( $lo, $hi ) = ezm_scale( $c );
		$dp  = (int) ( $c['dp'] ?? 0 );
		$row = static function ( string $label, string $note, $b, $a, bool $focus ) use ( $dp ): array {
			$lab = array( ezn_heading( $focus ? esc_html( $label ) : ezm_t( $label ), 'div', 'ezm__lt ezn-t' ) );
			if ( $focus ) {
				$lab[] = ezn_text( '<p>' . esc_html( $note ) . '</p>', 'ezm__note ezn-t' );
			}
			return ezn_con(
				array(
					ezn_con( $lab, 'ezm__label' ),
					ezn_con(
						array(
							ezn_con( array(), 'ezm__line' ),
							ezn_con( array(), 'ezm__dot ezm__dot--b' ),
							ezn_con( array(), 'ezm__dot ezm__dot--a' ),
							ezn_text( '<p>' . ezm_num( $b, $dp ) . '</p>', 'ezm__vb ezn-t' ),
							ezn_text( '<p>' . ezm_num( $a, $dp ) . '</p>', 'ezm__va ezn-t' ),
						),
						'ezm__track'
					),
					ezn_text( '<p>' . ezm_delta( $b, $a, $dp ) . '</p>', 'ezm__ch ezn-t' ),
				),
				'ezm__row' . ( $focus ? ' ezm__row--focus' : '' ) . ( $a < $b ? ' is-fall' : '' ),
				array( 'custom_css' => 'selector{--b:' . ezm_num( $b, $dp ) . ';--a:' . ezm_num( $a, $dp ) . ';}' )
			);
		};
		$rows = array(
			ezn_heading( esc_html( $c['title'] ), 'h3', 'ezm__title ezn-t' ),
			ezn_text( '<p>' . esc_html( $c['subtitle'] ) . '</p>', 'ezm__sub ezn-t' ),
			ezn_con(
				array(
					ezn_con( array( ezn_text( '<p>Before</p>', 'ezm__lg ezm__lg--b ezn-t' ), ezn_text( '<p>After</p>', 'ezm__lg ezm__lg--a ezn-t' ) ), 'ezm__lgs', array( 'flex_direction' => 'row' ) ),
					ezn_text( '<p>Change</p>', 'ezm__lgc ezn-t' ),
				),
				'ezm__legend'
			),
		);
		if ( ! empty( $c['focus'] ) ) {
			$rows[] = $row( $c['focus'][0], $c['focus'][1], $c['focus'][2], $c['focus'][3], true );
		}
		foreach ( $c['rows'] as $r ) {
			$rows[] = $row( $r[0], '', $r[1], $r[2], false );
		}
		$rows[] = ezn_text( '<p>' . esc_html( $c['caption'] ) . '</p>', 'ezm__cap ezn-t' );
		$kids[] = ezn_con( $rows, 'ezm ezm-chart' . ( $dp ? ' ezm-chart--s10' : '' ), array( 'custom_css' => 'selector{--lo:' . $lo . ';--hi:' . $hi . ';}' ) );
	}
	if ( ! empty( $i['recommend'] ) ) {
		$kids[] = ezn_text( '<p>' . wp_kses( $i['recommend'], array() ) . '</p>', 'ezc-outcome__lead ezn-t' );
	}

	$panels = array();
	foreach ( $i['panels'] as $k => $p ) {
		$pk = array();
		if ( ! empty( $p['label'] ) ) {
			$pk[] = ezn_heading( esc_html( $p['label'] ), 'div', 'ezm-panel__label ezn-t' );
		}
		$pk[] = ezn_heading( esc_html( $p['value'] ), 'div', 'ezm-panel__n ezn-t' );
		$pk[] = ezn_text( '<p>' . esc_html( $p['text'] ) . '</p>', 'ezm-panel__t ezn-t' );
		if ( ! empty( $p['sub'] ) ) {
			$pk[] = ezn_text( '<p>' . esc_html( $p['sub'] ) . '</p>', 'ezm-panel__sub ezn-t' );
		}
		$panels[] = ezn_con( $pk, 'ezm-panel' . ( 0 === $k ? ' ezm-panel--lead' : '' ) );
	}
	$kids[] = ezn_text( '<p>' . esc_html( $i['panels_title'] ) . '</p>', 'ezm-panels__cap ezn-t' );
	$kids[] = ezn_con( $panels, 'ezm-panels' . ( 2 === count( $i['panels'] ) ? ' ezm-panels--n2' : '' ), array( 'flex_direction' => 'row' ) );
	foreach ( ezg_native_blocks( $i['after'] ?? array() ) as $b ) {
		$kids[] = $b;
	}

	$tint = ! empty( $i['tint'] ) ? ' ezc-journey--tint' : '';
	if ( ! empty( $i['aside'] ) ) {
		// Desktop: everything on the left, the testimonial slider fixed (sticky) on the right.
		$side = ezg_native_blocks( array( isset( $i['aside']['quotes'] ) ? $i['aside'] : array( 'slider' => $i['aside'], 'one' => true ) ) );
		return ezn_section(
			'ezc-impact' . $tint,
			array(
				ezn_con(
					array( ezn_con( $kids, 'ezc-split__main' ), ezn_con( $side, 'ezc-split__side' ) ),
					'ezc-wrap ezc-wrap--split',
					array( 'flex_direction' => 'row' )
				),
			)
		);
	}

	return ezn_section( 'ezc-impact' . $tint, array( ezn_con( $kids, 'ezc-wrap' ) ) );
}


/* ------------------------------------------------------------------ Group coaching blocks (shared by the normal and editable pages) */

/** Four principle cards under "About group coaching": [ [heading, text], ... ]. */
function ezg_html_principles( array $cards ): string {
	if ( ! $cards ) {
		return '';
	}
	$h = '';
	foreach ( $cards as $c ) {
		$h .= '<div class="ezg-pcard"><h3>' . esc_html( $c[0] ) . '</h3><p>' . esc_html( $c[1] ) . '</p></div>';
	}
	return '<div class="ezg-principles">' . $h . '</div>';
}

function ezg_native_principles( array $cards ): array {
	if ( ! $cards ) {
		return array();
	}
	$k = array();
	foreach ( $cards as $c ) {
		$k[] = ezn_con( array( ezn_heading( esc_html( $c[0] ), 'h3', 'ezg-pcard__h ezn-t' ), ezn_text( '<p>' . esc_html( $c[1] ) . '</p>', 'ezg-pcard__p ezn-t' ) ), 'ezg-pcard' );
	}
	// A "Read more" button (assets/readmore.js) shows or hides the cards; they stay visible in the editor and without JavaScript.
	return array(
		ezn_con(
			array(
				ezn_heading( 'Read more &darr;', 'div', 'ezg-more__btn ezn-t', '#' ),
				ezn_con( $k, 'ezg-principles', array( 'flex_direction' => 'row' ) ),
			),
			'ezg-more'
		),
	);
}

/** Blocks that follow the score panels: ['p' => text] | ['commitments' => [lead, cards[[heading, items[]]]]] | ['quotes' => [label, items[[text, who]]]]. */
function ezg_html_blocks( array $blocks ): string {
	$o  = '';
	$kt = array( 'strong' => array() );
	$pair = 0; // 1 = a 'pair' text block was opened; the next slider closes the two-column wrapper.
	foreach ( $blocks as $b ) {
		if ( isset( $b['p'] ) ) {
			if ( ! empty( $b['pair'] ) ) {
				$o .= '<div class="ezg-pair"><div class="ezg-pair__text">';
				$pair = 1;
			}
			$o .= ( ! empty( $b['title'] ) ? '<h3 class="ezg-bh ezg-start">' . esc_html( $b['title'] ) . '</h3><p class="ezg-bl">' : '<p class="ezg-bl ezg-start">' ) . wp_kses( $b['p'], $kt ) . '</p>';
			if ( $pair ) {
				$o .= '</div><div class="ezg-pair__media">';
			}
		} elseif ( isset( $b['commitments'] ) ) {
			$c  = $b['commitments'];
			$o .= '<h3 class="ezg-bh ezg-start">' . esc_html( $c['title'] ) . '</h3><p class="ezg-bl">' . wp_kses( $c['lead'], $kt ) . '</p><div class="ezg-commit">';
			foreach ( $c['cards'] as $card ) {
				$o .= '<div class="ezg-commit__card"><h4>' . esc_html( $card[0] ) . '</h4><ul>' . implode( '', array_map( static fn( $t ) => '<li>' . esc_html( $t ) . '</li>', $card[1] ) ) . '</ul></div>';
			}
			$o .= '</div>';
		} elseif ( isset( $b['shifts'] ) ) {
			$o .= '<div class="ezo-shifts">';
			foreach ( $b['shifts'] as $sh ) {
				$o .= '<div class="ezo-shift"><span class="ezo-shift__k">From</span><p class="ezo-shift__f">' . ezm_t( $sh[0] ) . '</p><span class="ezo-shift__k ezo-shift__k--to">To</span><p class="ezo-shift__t">' . ezm_t( $sh[1] ) . '</p></div>';
			}
			$o .= '</div>';
		} elseif ( isset( $b['slider'] ) ) {
			// Testimonial slider, same cards and arrows/dots as the homepage "Proven results" (2 per view, 1 on phones).
			static $n = 0;
			$q  = $b['slider'];
			$id = 'ezs-tcar-cs' . ( ++$n );
			$o .= '<h3 class="ezg-bh ezg-start">' . esc_html( $q['label'] ) . '</h3><div class="ezs-tcar' . ( $pair || ! empty( $b['one'] ) ? ' ezs-tcar--one' : '' ) . '" id="' . $id . '"><div class="ezs-tcar__track">';
			foreach ( $q['items'] as $it ) {
				$o .= '<div class="ezh-quote"><div class="q">&ldquo;</div><p>' . ezm_t( $it[0] ) . '</p><div class="ezh-person"><div><b>' . ezm_t( $it[1] ) . '</b><span>' . ezm_t( $it[2] ) . '</span></div></div></div>';
			}
			$arrow = static fn( string $d ): string => '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' . $d . '"/></svg>';
			$o .= '</div><div class="ezs-tcar__nav"><button type="button" class="ezs-tcar__prev" aria-label="Previous testimonials">' . $arrow( 'M15 6l-6 6 6 6' ) . '</button><div class="ezs-tcar__dots"></div><button type="button" class="ezs-tcar__next" aria-label="Next testimonials">' . $arrow( 'M9 6l6 6-6 6' ) . '</button></div><script>' . ezh_tcar_js( $id ) . '</script></div>' . ( $pair ? '</div></div>' : '' );
			$pair = 0;
		} elseif ( isset( $b['quotes'] ) ) {
			$q  = $b['quotes'];
			$o .= '<h3 class="ezg-bh ezg-start">' . esc_html( $q['label'] ) . '</h3><div class="ezg-quotes' . ( ! empty( $q['compact'] ) ? ' ezg-quotes--sm' : '' ) . '">';
			foreach ( $q['items'] as $it ) {
				$o .= '<blockquote class="ezg-quote"><p>&ldquo;' . esc_html( $it[0] ) . '&rdquo;</p><cite>' . esc_html( $it[1] ) . '</cite></blockquote>';
			}
			$o .= '</div>';
		}
	}
	return $o;
}

function ezg_native_blocks( array $blocks ): array {
	$o  = array();
	$kt = array( 'strong' => array() );
	$pair_left = null; // Left-column widgets of a 'pair' block, waiting for the slider.
	foreach ( $blocks as $b ) {
		if ( isset( $b['p'] ) ) {
			$left = array();
			if ( ! empty( $b['title'] ) ) {
				$left[] = ezn_heading( esc_html( $b['title'] ), 'h3', 'ezg-bh ezg-start ezn-t' );
			}
			$left[] = ezn_text( '<p>' . wp_kses( $b['p'], $kt ) . '</p>', 'ezg-bl ezn-t' . ( empty( $b['title'] ) ? ' ezg-start' : '' ) );
			if ( ! empty( $b['pair'] ) ) {
				$pair_left = $left;
			} else {
				foreach ( $left as $w ) {
					$o[] = $w;
				}
			}
		} elseif ( isset( $b['commitments'] ) ) {
			$c     = $b['commitments'];
			$o[]   = ezn_heading( esc_html( $c['title'] ), 'h3', 'ezg-bh ezg-start ezn-t' );
			$o[]   = ezn_text( '<p>' . wp_kses( $c['lead'], $kt ) . '</p>', 'ezg-bl ezn-t' );
			$cards = array();
			foreach ( $c['cards'] as $card ) {
				$cards[] = ezn_con(
					array(
						ezn_heading( esc_html( $card[0] ), 'h4', 'ezg-commit__h ezn-t' ),
						ezn_text( '<ul>' . implode( '', array_map( static fn( $t ) => '<li>' . esc_html( $t ) . '</li>', $card[1] ) ) . '</ul>', 'ezg-commit__list' ),
					),
					'ezg-commit__card'
				);
			}
			$o[] = ezn_con( $cards, 'ezg-commit', array( 'flex_direction' => 'row' ) );
		} elseif ( isset( $b['shifts'] ) ) {
			$cards = array();
			foreach ( $b['shifts'] as $sh ) {
				$cards[] = ezn_con(
					array(
						ezn_heading( 'From', 'div', 'ezo-shift__k ezn-t' ),
						ezn_text( '<p>' . ezm_t( $sh[0] ) . '</p>', 'ezo-shift__f ezn-t' ),
						ezn_heading( 'To', 'div', 'ezo-shift__k ezo-shift__k--to ezn-t' ),
						ezn_text( '<p>' . ezm_t( $sh[1] ) . '</p>', 'ezo-shift__t ezn-t' ),
					),
					'ezo-shift'
				);
			}
			$o[] = ezn_con( $cards, 'ezo-shifts', array( 'flex_direction' => 'row' ) );
		} elseif ( isset( $b['slider'] ) ) {
			// Same cards as the homepage "Proven results"; assets/tcar.js adds the arrows and dots on the live page.
			$q     = $b['slider'];
			$cards = array();
			foreach ( $q['items'] as $it ) {
				$cards[] = ezn_con(
					array(
						ezn_heading( '&ldquo;', 'div', 'q ezn-t' ),
						ezn_text( '<p>' . ezm_t( $it[0] ) . '</p>', 'ezn-quote-text' ),
						ezn_con( array( ezn_text( '<p><b>' . ezm_t( $it[1] ) . '</b><span>' . ezm_t( $it[2] ) . '</span></p>', 'ezn-person-text' ) ), 'ezh-person', array( 'flex_direction' => 'row' ) ),
					),
					'ezh-quote'
				);
			}
			$head = ezn_heading( esc_html( $q['label'] ), 'h3', 'ezg-bh ezg-start ezn-t' );
			$car  = ezn_con( array( ezn_con( $cards, 'ezs-tcar__track', array( 'flex_direction' => 'row' ) ) ), 'ezs-tcar' . ( $pair_left || ! empty( $b['one'] ) ? ' ezs-tcar--one' : '' ) );
			if ( $pair_left ) {
				$o[]       = ezn_con(
					array(
						ezn_con( $pair_left, 'ezg-pair__text' ),
						ezn_con( array( $head, $car ), 'ezg-pair__media' ),
					),
					'ezg-pair',
					array( 'flex_direction' => 'row' )
				);
				$pair_left = null;
			} else {
				$o[] = $head;
				$o[] = $car;
			}
		} elseif ( isset( $b['quotes'] ) ) {
			$q   = $b['quotes'];
			$o[] = ezn_heading( esc_html( $q['label'] ), 'h3', 'ezg-bh ezg-start ezn-t' );
			$qs  = array();
			foreach ( $q['items'] as $it ) {
				$qs[] = ezn_con(
					array(
						ezn_text( '<p>&ldquo;' . esc_html( $it[0] ) . '&rdquo;</p>', 'ezg-quote__t' ),
						ezn_heading( esc_html( $it[1] ), 'div', 'ezg-quote__who ezn-t' ),
					),
					'ezg-quote'
				);
			}
			$o[] = ezn_con( $qs, 'ezg-quotes' . ( ! empty( $q['compact'] ) ? ' ezg-quotes--sm' : '' ), array( 'flex_direction' => 'row' ) );
		}
	}
	return $o;
}

/**
 * Journey section: optional "roles" panel (heading, sub, columns) then the three-step journey.
 * $j = [ 'roles' => [title, sub, cols[[heading, items[]]]], 'journey' => [title, steps[[title, text]], note] ]
 */
function ezg_html_journey( array $j ): string {
	$o = '<div class="ezc-wrap">';
	if ( ! empty( $j['roles'] ) ) {
		$r  = $j['roles'];
		$o .= '<div class="ezg-roles"><h3 class="ezg-h">' . esc_html( $r[0] ) . '</h3><p class="ezg-sub">' . esc_html( $r[1] ) . '</p><div class="ezg-cols">';
		foreach ( $r[2] as $col ) {
			$o .= '<div class="ezg-col"><h4>' . esc_html( $col[0] ) . '</h4><ul>' . implode( '', array_map( static fn( $t ) => '<li>' . esc_html( $t ) . '</li>', $col[1] ) ) . '</ul></div>';
		}
		$o .= '</div></div>';
	}
	$jy = $j['journey'];
	$o .= '<h2>' . $jy[0] . '</h2><div class="ezg-steps">';
	foreach ( $jy[1] as $n => $st ) {
		$o .= '<div class="ezg-step"><div class="ezg-step__head"><span class="ezg-step__n">' . ( $n + 1 ) . '</span><h3>' . esc_html( $st[0] ) . '</h3></div><p>' . esc_html( $st[1] ) . '</p></div>';
	}
	return $o . '</div><p class="ezg-note">' . esc_html( $jy[2] ) . '</p></div>';
}

function ezg_native_journey( array $j ): array {
	$kids = array();
	if ( ! empty( $j['roles'] ) ) {
		$r    = $j['roles'];
		$cols = array();
		foreach ( $r[2] as $col ) {
			$cols[] = ezn_con(
				array(
					ezn_heading( esc_html( $col[0] ), 'h4', 'ezg-col__h ezn-t' ),
					ezn_text( '<ul>' . implode( '', array_map( static fn( $t ) => '<li>' . esc_html( $t ) . '</li>', $col[1] ) ) . '</ul>', 'ezg-col__list' ),
				),
				'ezg-col'
			);
		}
		$kids[] = ezn_con(
			array(
				ezn_heading( esc_html( $r[0] ), 'h3', 'ezg-h ezn-t' ),
				ezn_text( '<p>' . esc_html( $r[1] ) . '</p>', 'ezg-sub ezn-t' ),
				ezn_con( $cols, 'ezg-cols', array( 'flex_direction' => 'row' ) ),
			),
			'ezg-roles'
		);
	}
	$jy    = $j['journey'];
	$steps = array();
	foreach ( $jy[1] as $n => $st ) {
		$steps[] = ezn_con(
			array(
				ezn_con( array( ezn_text( '<p>' . ( $n + 1 ) . '</p>', 'ezg-step__n ezn-t' ), ezn_heading( esc_html( $st[0] ), 'h3', 'ezg-step__t ezn-t' ) ), 'ezg-step__head', array( 'flex_direction' => 'row' ) ),
				ezn_text( '<p>' . esc_html( $st[1] ) . '</p>', 'ezg-step__p ezn-t' ),
			),
			'ezg-step'
		);
	}
	$kids[] = ezn_heading( $jy[0], 'h2' );
	$kids[] = ezn_con( $steps, 'ezg-steps', array( 'flex_direction' => 'row' ) );
	$kids[] = ezn_text( '<p>' . esc_html( $jy[2] ) . '</p>', 'ezg-note ezn-t' );
	return ezn_section( 'ezc-journey', array( ezn_con( $kids, 'ezc-wrap' ) ) );
}
