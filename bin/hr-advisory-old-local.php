<?php
/**
 * OLD DESIGN KEPT FOR ROLLBACK (21 Dec 2026): builds the private page 'hr-advisory-old-v2' with the design that was replaced.
 * The live page keeps its slug and now carries the redesign. Add this page's slug to the header/footer script list (done) and run header-footer-local.php once to attach header/footer.
 *
 * EZ37 redesign: build the HR ADVISORY page (normal, v2). LOCAL DEVELOPMENT ONLY.
 * Content: bin/lib/ezhr-lib.php (shared with the editable page). Components reused: banner, overview band (Leadership),
 * "About" card (case studies), numbered cards (one-to-one case study), list + card layout (Fee and Enrolment).
 *
 *   ddev exec wp --path=/var/www/html/wordpress eval-file /var/www/html/bin/hr-advisory-old-local.php
 *
 * Run header-footer-local.php first (it creates the private page and the menu links).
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

$page = get_page_by_path( 'hr-advisory-old-v2', OBJECT, 'page' );
if ( ! $page ) {
	$id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'private', 'post_title' => 'HR Advisory (old design)', 'post_name' => 'hr-advisory-old-v2' ), true );
	if ( is_wp_error( $id ) ) {
		WP_CLI::error( $id->get_error_message() );
	}
	update_post_meta( $id, '_wp_page_template', 'elementor_header_footer' );
	$page = get_post( $id );
}

require_once __DIR__ . '/lib/ezh-lib.php';
require_once __DIR__ . '/lib/ezm-lib.php';
require_once __DIR__ . '/lib/ezo-lib.php';
require_once __DIR__ . '/lib/ezhr-lib.php';

$d       = ezhr_data();
$contact = ezh_url( 'contact-us' );
$sol     = ezh_media_dir( 'solutions', '_ez37_solutions' );
$hero    = $sol['assessment-services'] ?? '';
$photo   = $sol['business-consulting'] ?? '';

$sections   = array();
$sections[] = ezh_banner_hero( 'HR Advisory', $d['banner_lead'], array(), $hero, 'Colleagues in a meeting', array( array( 'Solutions', ezh_url( 'solutions' ) ), 'HR Advisory' ), true );

/* ---- Sub nav: four tabs; the existing HR Advisory content is the first one ---- */
$sections[] = ezh_section( 'ezhr-tabsbar', ezhr_tabs_html() );

/* ---- Overview: text left, photo right ---- */
$o          = $d['overview'];
$sections[] = ezh_section(
	'ezl-band ezhr-band ezhr-p-hr',
	'<div class="ezl-band__grid"><div class="ezl-band__text"><h2>' . $o['title'] . '</h2><p class="ezl-band__lead">' . $o['lead'] . '</p><p>' . $o['text'] . '</p><a class="ez37-btn" href="' . esc_url( ezh_calendly_url() ) . '" target="_blank" rel="noopener">Book a Consultation</a></div>'
	. '<div class="ezl-band__media">' . ( $photo ? '<img class="ezl-band__img" src="' . esc_url( $photo ) . '" alt="' . esc_attr( $o['alt'] ) . '" loading="lazy">' : '' ) . '</div></div>'
);

/* ---- Hire With Confidence + Why EZ37 in one band: text left (lead, data note, why), offerings in the sticky right card ---- */
$sc    = $d['screening'];
$w     = $d['why'];
$ticks = '';
foreach ( $w['points'] as $t ) {
	$ticks .= '<li>' . ezh_i( 'check' ) . '<span class="ezx-list__t">' . esc_html( html_entity_decode( $t ) ) . '</span></li>';
}
$offers = '';
foreach ( $sc['list'] as $t ) {
	$offers .= '<li>' . ezh_i( 'check' ) . '<span class="ezx-list__t">' . wp_kses( $t, array() ) . '</span></li>';
}
$sections[] = ezh_section(
	'ezpg-fee ezhr-plain ezhr-screen ezhr-combined ezhr-p-hr',
	'<div class="ezpg-fee__grid"><div class="ezpg-fee__text"><h2>' . $sc['title'] . '</h2><p class="ezc-about__lead">' . wp_kses( $sc['lead'], array() ) . '</p>'
	. '<p class="ezc-about__who"><b>' . wp_kses( $sc['who_label'], array() ) . '</b>' . wp_kses( $sc['who'], array() ) . '</p>'
	. '<h2 class="ezhr-why-h">' . $w['title'] . '</h2><div class="ezpg-fee__block ezpg-rich"><p>' . $w['text'] . '</p><ul class="ezx-list">' . $ticks . '</ul></div></div>'
	. '<aside class="ezpg-fee__card" aria-label="Our offerings"><span class="ezpg-fee__label">' . esc_html( $sc['list_in'] ) . '</span><ul class="ezx-list">' . $offers . '</ul>'
	. '</aside></div>'
);

/* ---- Framework: five numbered cards + button ---- */
$f          = $d['framework'];
$f['button'] = array( $f['button'], $contact );
$sections[] = ezh_section( 'ezc-oto ezhr-plain ezhr-p-hr', ezo_html_section( $f ) );


/* ---- The other three tabs: Design Thinking and Storytelling from the brochure, Public Sector Solutions from the client's text ---- */
foreach ( array_keys( array_slice( ezhr_tabs(), 1, null, true ) ) as $k ) {
	foreach ( ezhr_tab_sections( $k, $sol ) as $sec ) {
		$sections[] = ezh_section( $sec[0], $sec[1] );
	}
}
ezh_save_page( $page->ID, $sections, array( 'ez37-redesign.css', 'ez37-home.css', 'ez37-programme.css', 'ez37-bhero.css', 'ez37-leadership.css', 'ez37-components.css', 'ez37-pcert.css', 'ez37-cases.css', 'ez37-group.css', 'ez37-oto.css' ) );

WP_CLI::success( 'HR Advisory v2 built: ' . get_permalink( $page->ID ) );
