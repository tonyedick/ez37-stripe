<?php
/**
 * EZ37 redesign: build the HR ADVISORY page (normal, v2). LOCAL DEVELOPMENT ONLY.
 * Content: bin/lib/ezhr-lib.php (shared with the editable page). Components reused: banner, overview band (Leadership),
 * "About" card (case studies), numbered cards (one-to-one case study), list + card layout (Fee and Enrolment).
 *
 *   ddev exec wp --path=/var/www/html/wordpress eval-file /var/www/html/bin/hr-advisory-local.php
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

$page = get_page_by_path( 'hr-advisory-v2', OBJECT, 'page' );
if ( ! $page ) {
	WP_CLI::error( 'Page hr-advisory-v2 not found. Run bin/header-footer-local.php first.' );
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

/* ---- Overview: text left, photo right ---- */
$o          = $d['overview'];
$sections[] = ezh_section(
	'ezl-band ezhr-band',
	'<div class="ezl-band__grid"><div class="ezl-band__text"><h2>' . $o['title'] . '</h2><p class="ezl-band__lead">' . $o['lead'] . '</p><p>' . $o['text'] . '</p></div>'
	. '<div class="ezl-band__media">' . ( $photo ? '<img class="ezl-band__img" src="' . esc_url( $photo ) . '" alt="' . esc_attr( $o['alt'] ) . '" loading="lazy">' : '' ) . '</div></div>'
);

/* ---- Background screening: lead + callout + card of offerings ---- */
$sections[] = ezh_section( 'ezc-about ezhr-plain ezhr-screen', ezm_html_about( $d['screening'] ) );

/* ---- Framework: five numbered cards + button ---- */
$f          = $d['framework'];
$f['button'] = array( $f['button'], $contact );
$sections[] = ezh_section( 'ezc-oto ezhr-plain', ezo_html_section( $f ) );

/* ---- Why EZ37: text + ticked list left, booking card right (same layout as Fee and Enrolment) ---- */
$w     = $d['why'];
$ticks = '';
foreach ( $w['points'] as $t ) {
	$ticks .= '<li>' . ezh_i( 'check' ) . '<span class="ezx-list__t">' . esc_html( html_entity_decode( $t ) ) . '</span></li>';
}
$sections[] = ezh_section(
	'ezpg-fee ezhr-plain',
	'<div class="ezpg-fee__grid"><div class="ezpg-fee__text"><h2>' . $w['title'] . '</h2><div class="ezpg-fee__block ezpg-rich"><p>' . $w['text'] . '</p><ul class="ezx-list">' . $ticks . '</ul></div></div>'
	. '<aside class="ezpg-fee__card" aria-label="Book a consultation"><span class="ezpg-fee__label">' . esc_html( $w['card'][0] ) . '</span><p class="ezl-note">' . esc_html( $w['card'][1] ) . '</p>'
	. '<a class="ez37-btn ez37-btn--lg" href="' . esc_url( $contact ) . '">' . esc_html( $w['card'][2] ) . ' ' . ezh_i( 'arrow' ) . '</a></aside></div>'
);

ezh_save_page( $page->ID, $sections, array( 'ez37-redesign.css', 'ez37-home.css', 'ez37-programme.css', 'ez37-bhero.css', 'ez37-leadership.css', 'ez37-components.css', 'ez37-pcert.css', 'ez37-cases.css', 'ez37-group.css', 'ez37-oto.css' ) );

WP_CLI::success( 'HR Advisory v2 built: ' . get_permalink( $page->ID ) );
