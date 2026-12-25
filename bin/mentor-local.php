<?php
/**
 * EZ37 redesign — build the MENTOR COACHING page (normal, HTML widgets). LOCAL DEVELOPMENT ONLY.
 * Same pattern as the programme pages: banner, facts strip, ONE tab card, faculty slider, closing band.
 *
 *   ddev exec wp --path=/var/www/html/wordpress eval-file /var/www/html/bin/mentor-local.php
 *
 * Run header-footer-local.php first (it creates the page mentor-coaching-v2 and the header/footer).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit( "Run this with WP-CLI eval-file.\n" );
}
if ( ! class_exists( '\Elementor\Plugin' ) ) {
	WP_CLI::error( 'Elementor is not active.' );
}
if ( 'local' !== wp_get_environment_type() && false === strpos( home_url(), 'ddev.site' ) ) {
	WP_CLI::error( 'Refusing to run: this does not look like the local DDEV site.' );
}

$page = get_page_by_path( 'mentor-coaching-v2', OBJECT, 'page' );
if ( ! $page ) {
	WP_CLI::error( 'Page mentor-coaching-v2 not found. Run bin/header-footer-local.php first.' );
}

require_once __DIR__ . '/lib/ezh-lib.php';
require_once __DIR__ . '/lib/ezmc-lib.php';
$calendly = ezh_calendly_url(); // read by data/programmes.php
require __DIR__ . '/data/programmes.php'; // $tabs_html and the other shared helpers.

$d     = ezmc_data();
$sol   = ezh_media_dir( 'solutions', '_ez37_solutions' );
$coach = ezh_media_dir( 'coaches', '_ez37_coach' );
$enrol = esc_url( $d['enrol'] );

$p = array(
	'hero_eyebrow' => 'ICF-approved program',
	'title'        => 'Mentor Coaching',
	'lead'         => $d['lead'],
	'glance'       => array(
		array( 'Minimum reflective cycle', '3 months' ),
		array( 'Total mentoring hours', '10 hours' ),
		array( '1-on-1 and group mentoring', '3 + 7 hours' ),
		array( 'Mentor Coaching program', 'ICF-approved' ),
	),
);
$sections   = array();
$sections[] = ezh_section( 'ezbc-hero ezpg-hero2', ezpg_hero2_html( $p, $d['enrol'], '' ) );
$sections[] = ezh_section( 'ezpg-glance', ezpg_glance_html( $p, null ) );
$sections[] = ezh_section(
	'ezs-quote',
	'<div class="ezh-wrap"><figure class="ezs-quote__fig"><span class="ezs-quote__mark" aria-hidden="true">&ldquo;</span><blockquote>' . esc_html( $d['practice_q'] ) . '<span class="ezmc-q2">' . $d['practice_p'] . '</span></blockquote><figcaption>Mentor Coaching</figcaption></figure></div>'
);

/* How it works: the same look as the home page "From First Call To Real Change" (numbered circles on a line), plus the hours bar */
$steps = '';
foreach ( $d['stats'] as $st ) {
	$steps .= '<div class="ezmc-step"><div class="ezmc-step__dot"><b>' . esc_html( $st[0] ) . '</b><small>' . esc_html( $st[1] ) . '</small></div><div class="ezmc-step__text"><h3>' . esc_html( $st[2] ) . '</h3><p>' . esc_html( $st[3] ) . '</p></div></div>';
}
$sections[] = ezh_section(
	'ezmc-how',
	'<div class="ezmc-in"><div class="ezmc-head"><span class="ezmc-eyebrow">' . esc_html( $d['how_eyebrow'] ) . '</span><h2>' . $d['how_title'] . '</h2><p>' . $d['how_lead'] . '</p></div>'
	. '<div class="ezmc-tl">' . $steps . '</div></div>'
);

/* Faculty slider (left) beside the sticky "Choose your path" card (right): same layout as Fee and Enrolment on the programme pages */
$fac = '';
foreach ( $d['faculty'] as $f ) {
	$fac .= '<article class="ezpg-person">' . ( ! empty( $coach[ $f[0] ] ) ? '<img src="' . esc_url( $coach[ $f[0] ] ) . '" alt="' . esc_attr( $f[1] ) . '" loading="lazy">' : '' ) . '<h3>' . esc_html( $f[1] ) . '</h3><p>' . esc_html( $f[2] ) . '</p></article>';
}
$paths = '';
foreach ( ezmc_paths( $d ) as $w ) {
	$paths .= '<div class="ezmc-path"><span class="ezmc-way__letter">' . esc_html( $w[0] ) . '</span><div class="ezmc-path__body"><small>' . esc_html( $w[1] ) . '</small><h3>' . esc_html( $w[2] ) . '</h3><p>' . $w[3] . '</p></div></div>';
}
$sections[] = ezh_section(
	'ezpg-fee ezmc-fee',
	'<div class="ezpg-fee__grid"><div class="ezpg-fee__text"><div class="ezpg-fee__block ezmc-overview"><div class="ezmc-ov"><div class="ezmc-ov__text"><h3>' . $d['title'] . '</h3><p>' . $d['intro'] . '</p></div><div class="ezmc-ov__visual">' . ezmc_svg_orbit() . '</div></div></div>' . ezmc_chart_html( $d['breakdown'] ) . '<span class="ezpg-eyebrow">' . esc_html( $d['fac_eyebrow'] ) . '</span><div class="ezpg-slider" data-ezpg-slider><div class="ezpg-slider__head"><h2>' . $d['fac_title'] . '</h2>'
	. '<div class="ezpg-slider__nav"><button type="button" class="ezpg-slider__btn ezpg-slider__btn--prev" aria-label="Previous faculty members" data-dir="-1">' . ezh_i( 'arrow' ) . '</button><button type="button" class="ezpg-slider__btn" aria-label="Next faculty members" data-dir="1">' . ezh_i( 'arrow' ) . '</button></div></div>'
	. '<div class="ezpg-slider__track" role="region" aria-label="Faculty members" tabindex="0">' . $fac . '</div>'
	. '<script>(function(){document.querySelectorAll("[data-ezpg-slider]").forEach(function(w){var t=w.querySelector(".ezpg-slider__track"),b=w.querySelectorAll(".ezpg-slider__btn");function upd(){var m=t.scrollWidth-t.clientWidth-2;b[0].disabled=t.scrollLeft<=2;b[1].disabled=t.scrollLeft>=m;}b.forEach(function(x){x.addEventListener("click",function(){t.scrollBy({left:parseInt(x.dataset.dir,10)*t.clientWidth,behavior:"smooth"});});});t.addEventListener("scroll",upd,{passive:true});window.addEventListener("resize",upd);upd();});})();</script></div></div>'
	. '<aside class="ezpg-fee__card" aria-label="Choose your path"><span class="ezpg-fee__label">' . esc_html( $d['ways_eyebrow'] ) . '</span>' . $paths
	. '</aside></div>'
);

/* Closing band: same as the MCS page (help band) */
$sections[] = ezh_section( 'ezpg-help', '<div class="ezpg-inner"><div class="ezpg-help__in"><p>Ready To Refine Your Craft?</p><a class="ez37-btn" href="' . esc_url( $d['enrol'] ) . '">Enrol Now</a></div></div>' );

$comp_js = file_exists( dirname( __DIR__ ) . '/design/ez37-components.js' ) ? (string) file_get_contents( dirname( __DIR__ ) . '/design/ez37-components.js' ) : '';
if ( '' === $comp_js ) {
	WP_CLI::warning( 'design/ez37-components.js not found; the tabs will not switch.' );
}
$last = count( $sections ) - 1;
$sections[ $last ]['elements'][0]['settings']['html'] .= '<script>' . $comp_js . '</script>';

ezh_save_page( $page->ID, $sections, array( 'ez37-redesign.css', 'ez37-home.css', 'ez37-programme.css', 'ez37-bhero.css', 'ez37-leadership.css', 'ez37-components.css', 'ez37-pcert.css', 'ez37-quote.css', 'ez37-mentor.css' ) );

WP_CLI::success( 'Mentor Coaching built: ' . get_permalink( $page->ID ) );
