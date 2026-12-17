<?php
/**
 * One-to-one case study components: journey cards, theme bars, success dimensions (cards + timeline).
 * Each exists twice: ezo_html_section() for the normal pages and ezo_native_section() for the editable pages (native Elementor widgets).
 * Class names are shared, so one stylesheet (design/ez37-oto.css) styles both.
 *
 * A section is [ 'eyebrow' => text (optional), 'button' => [label, url] (optional), 'title' => html, 'lead' => [paragraph html, ...], 'kind' => 'steps' | 'bars' | 'dims', 'data' => ..., 'callout' => [label, text] (optional) ]
 *   steps: [ [stage, title, text], ... ]                      (five journey cards)
 *   bars:  [ 'title' =>, 'sub' =>, 'rows' => [ [label, percent], ... ] ]
 *   dims:  [ 'cards' => [ [title, text], ... ], 'points' => [ label, ... ] ]
 * Bars of 50% or more are drawn in the strong colour, the rest in a lighter tint. The bar length comes from the number (--v).
 */

function ezo_kses( string $t ): string {
	return wp_kses( $t, array( 'strong' => array() ) );
}

function ezo_html_section( array $s ): string {
	$o = '<div class="ezc-wrap">' . ( ! empty( $s['eyebrow'] ) ? '<span class="ezpg-eyebrow">' . esc_html( $s['eyebrow'] ) . '</span>' : '' ) . '<h2>' . $s['title'] . '</h2>';
	foreach ( (array) ( $s['lead'] ?? array() ) as $p ) {
		$o .= '<p class="ezo-lead">' . ezo_kses( $p ) . '</p>';
	}
	$d = $s['data'];
	if ( 'steps' === $s['kind'] ) {
		$o .= '<div class="ezo-steps">';
		foreach ( $d as $n => $st ) {
			$o .= '<div class="ezo-step"><span class="ezg-step__n">' . ( $n + 1 ) . '</span>' . ( '' !== $st[0] ? '<span class="ezo-step__k">' . ezm_t( $st[0] ) . '</span>' : '' ) . '<h3>' . ezm_t( $st[1] ) . '</h3><p>' . ezm_t( $st[2] ) . '</p></div>';
		}
		$o .= '</div>';
	} elseif ( 'bars' === $s['kind'] ) {
		$o .= '<figure class="ezo-bars"><h3 class="ezo-bars__t">' . ezm_t( $d['title'] ) . '</h3><p class="ezo-bars__s">' . ezm_t( $d['sub'] ) . '</p>';
		foreach ( $d['rows'] as $r ) {
			$o .= '<div class="ezo-row' . ( $r[1] >= 50 ? ' is-top' : '' ) . '" style="--v:' . (int) $r[1] . '"><span class="ezo-row__l">' . ezm_t( $r[0] ) . '</span><span class="ezo-track"><i class="ezo-fill"></i></span><b class="ezo-row__v">' . (int) $r[1] . '%</b></div>';
		}
		$o .= '</figure>';
	} elseif ( 'dims' === $s['kind'] ) {
		$o .= '<div class="ezo-dims">';
		foreach ( $d['cards'] as $ci => $c ) {
			$o .= '<div class="ezo-dim"><i class="ezo-dim__dot">' . ( $ci + 1 ) . '</i><h3>' . ezm_t( $c[0] ) . '</h3><p>' . ezm_t( $c[1] ) . '</p></div>';
		}
		$o .= '</div><div class="ezo-time">';
		foreach ( $d['points'] as $p ) {
			$o .= '<span class="ezo-time__p"><i class="ezo-time__d"></i><b class="ezo-time__l">' . ezm_t( $p ) . '</b></span>';
		}
		$o .= '</div>';
	}
	if ( ! empty( $s['button'] ) ) {
		$o .= '<p class="ezo-cta"><a class="ez37-btn ez37-btn--lg" href="' . esc_url( $s['button'][1] ) . '">' . esc_html( $s['button'][0] ) . ' ' . ezh_i( 'arrow' ) . '</a></p>';
	}
	if ( ! empty( $s['callout'] ) ) {
		$o .= '<p class="ezc-about__who ezo-callout"><b>' . ezm_t( $s['callout'][0] ) . '</b>' . ezo_kses( $s['callout'][1] ) . '</p>';
	}
	return $o . '</div>';
}

function ezo_native_section( array $s ): array {
	$kids = array();
	if ( ! empty( $s['eyebrow'] ) ) {
		$kids[] = ezn_text( '<p>' . esc_html( $s['eyebrow'] ) . '</p>', 'ezpg-eyebrow' );
	}
	$kids[] = ezn_heading( $s['title'], 'h2' );
	foreach ( (array) ( $s['lead'] ?? array() ) as $p ) {
		$kids[] = ezn_text( '<p>' . ezo_kses( $p ) . '</p>', 'ezo-lead ezn-t' );
	}
	$d = $s['data'];
	if ( 'steps' === $s['kind'] ) {
		$cards = array();
		foreach ( $d as $n => $st ) {
			$cards[] = ezn_con(
				array(
					ezn_text( '<p>' . ( $n + 1 ) . '</p>', 'ezg-step__n ezn-t' ),
					...( '' !== $st[0] ? array( ezn_heading( ezm_t( $st[0] ), 'div', 'ezo-step__k ezn-t' ) ) : array() ),
					ezn_heading( ezm_t( $st[1] ), 'h3', 'ezo-step__t ezn-t' ),
					ezn_text( '<p>' . ezm_t( $st[2] ) . '</p>', 'ezo-step__p ezn-t' ),
				),
				'ezo-step'
			);
		}
		$kids[] = ezn_con( $cards, 'ezo-steps', array( 'flex_direction' => 'row' ) );
	} elseif ( 'bars' === $s['kind'] ) {
		$rows = array(
			ezn_heading( ezm_t( $d['title'] ), 'h3', 'ezo-bars__t ezn-t' ),
			ezn_text( '<p>' . ezm_t( $d['sub'] ) . '</p>', 'ezo-bars__s ezn-t' ),
		);
		foreach ( $d['rows'] as $r ) {
			$rows[] = ezn_con(
				array(
					ezn_text( '<p>' . ezm_t( $r[0] ) . '</p>', 'ezo-row__l ezn-t' ),
					ezn_con( array( ezn_con( array(), 'ezo-fill' ) ), 'ezo-track' ),
					ezn_text( '<p>' . (int) $r[1] . '%</p>', 'ezo-row__v ezn-t' ),
				),
				'ezo-row' . ( $r[1] >= 50 ? ' is-top' : '' ),
				array( 'flex_direction' => 'row', 'custom_css' => 'selector{--v:' . (int) $r[1] . ';}' )
			);
		}
		$kids[] = ezn_con( $rows, 'ezo-bars' );
	} elseif ( 'dims' === $s['kind'] ) {
		$cards = array();
		foreach ( $d['cards'] as $ci => $c ) {
			$cards[] = ezn_con(
				array(
					ezn_con( array( ezn_heading( (string) ( $ci + 1 ), 'div', 'ezo-dim__n ezn-t' ) ), 'ezo-dim__dot' ),
					ezn_heading( ezm_t( $c[0] ), 'h3', 'ezo-dim__t ezn-t' ),
					ezn_text( '<p>' . ezm_t( $c[1] ) . '</p>', 'ezo-dim__p ezn-t' ),
				),
				'ezo-dim'
			);
		}
		$kids[] = ezn_con( $cards, 'ezo-dims', array( 'flex_direction' => 'row' ) );
		$pts    = array();
		foreach ( $d['points'] as $p ) {
			$pts[] = ezn_con( array( ezn_con( array(), 'ezo-time__d' ), ezn_heading( ezm_t( $p ), 'div', 'ezo-time__l ezn-t' ) ), 'ezo-time__p' );
		}
		$kids[] = ezn_con( $pts, 'ezo-time', array( 'flex_direction' => 'row' ) );
	}
	if ( ! empty( $s['button'] ) ) {
		$kids[] = ezn_button( $s['button'][0] . ' →', $s['button'][1], 'ez37-btn', false, 'ez37-btn--lg ezo-cta' );
	}
	if ( ! empty( $s['callout'] ) ) {
		$kids[] = ezn_con(
			array(
				ezn_heading( ezm_t( $s['callout'][0] ), 'div', 'ezc-about__wl ezn-t' ),
				ezn_text( '<p>' . ezo_kses( $s['callout'][1] ) . '</p>', 'ezc-about__wt ezn-t' ),
			),
			'ezc-about__who ezo-callout'
		);
	}
	return ezn_section( 'ezc-oto', array( ezn_con( $kids, 'ezc-wrap' ) ) );
}
