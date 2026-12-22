<?php
/**
 * OLD DESIGN KEPT FOR ROLLBACK (21 Dec 2026): builds the private page 'hr-advisory-old-editable-v2' with the design that was replaced.
 * The live page keeps its slug and now carries the redesign. Add this page's slug to the header/footer script list (done) and run header-footer-local.php once to attach header/footer.
 *
 * EZ37 redesign: build the HR ADVISORY page (editable, native Elementor). LOCAL DEVELOPMENT ONLY.
 * Same content and components as bin/hr-advisory-local.php (content in bin/lib/ezhr-lib.php).
 * WARNING: re-running wipes manual Elementor edits on this page.
 *
 *   ddev exec wp --path=/var/www/html/wordpress eval-file /var/www/html/bin/hr-advisory-old-editable-local.php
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

require_once __DIR__ . '/lib/ezh-lib.php';
require_once __DIR__ . '/lib/ezn-lib.php';
require_once __DIR__ . '/lib/ezm-lib.php';
require_once __DIR__ . '/lib/ezo-lib.php';
require_once __DIR__ . '/lib/ezhr-lib.php';

$full = 'hr-advisory-old-editable-v2';
$page = get_page_by_path( $full, OBJECT, 'page' );
if ( ! $page ) {
	$id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'private', 'post_title' => 'HR Advisory (old design, editable)', 'post_name' => $full ), true );
	if ( is_wp_error( $id ) ) {
		WP_CLI::error( $id->get_error_message() );
	}
	update_post_meta( $id, '_wp_page_template', 'elementor_header_footer' );
	$page = get_post( $id );
}

$d       = ezhr_data();
$contact = ezh_url( 'contact-us' );
$sol     = ezh_media_dir( 'solutions', '_ez37_solutions' );
$hero    = $sol['assessment-services'] ?? '';
$photo   = $sol['business-consulting'] ?? '';
$row     = array( 'flex_direction' => 'row' );

$sections   = array();
$sections[] = ezn_section_bhero( 'HR Advisory', $hero, 'Colleagues in a meeting', array( array( 'Solutions', ezh_url( 'solutions-editable' ) ), 'HR Advisory' ), $d['banner_lead'] );

/* ---- Sub nav: four tabs; the existing HR Advisory content is the first one ---- */
$sections[] = ezn_section( 'ezhr-tabsbar', array( ezn_widget( 'html', array( 'html' => ezhr_tabs_html() ) ) ) );

/* ---- Overview: text left, photo right ---- */
$o          = $d['overview'];
$sections[] = ezn_section(
	'ezl-band ezhr-band ezhr-p-hr',
	array(
		ezn_con(
			array(
				ezn_con(
					array(
						ezn_heading( $o['title'], 'h2', 'ezn-t' ),
						ezn_text( '<p class="ezl-band__lead">' . $o['lead'] . '</p>', 'ezn-t' ),
						ezn_text( '<p>' . $o['text'] . '</p>', 'ezn-t' ),
						ezn_button( 'Book a Consultation', ezh_calendly_url(), 'ez37-btn', true ),
					),
					'ezl-band__text'
				),
				ezn_con( $photo ? array( ezn_image( $photo, $o['alt'] ) ) : array(), 'ezl-band__media' ),
			),
			'ezl-band__grid',
			$row
		),
	)
);

/* ---- Hire With Confidence + Why EZ37 in one band ---- */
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
$sections[] = ezn_section(
	'ezpg-fee ezhr-plain ezhr-screen ezhr-combined ezhr-p-hr',
	array(
		ezn_con(
			array(
				ezn_con(
					array(
						ezn_heading( $sc['title'], 'h2' ),
						ezn_text( '<p>' . wp_kses( $sc['lead'], array() ) . '</p>', 'ezc-about__lead ezn-t' ),
						ezn_con(
							array(
								ezn_heading( wp_kses( $sc['who_label'], array() ), 'div', 'ezc-about__wl ezn-t' ),
								ezn_text( '<p>' . wp_kses( $sc['who'], array() ) . '</p>', 'ezc-about__wt ezn-t' ),
							),
							'ezc-about__who'
						),
						ezn_heading( $w['title'], 'h2', 'ezhr-why-h' ),
						ezn_con( array( ezn_text( '<p>' . $w['text'] . '</p><ul class="ezx-list">' . $ticks . '</ul>', 'ezpg-rich' ) ), 'ezpg-fee__block' ),
					),
					'ezpg-fee__text'
				),
				ezn_con(
					array(
						ezn_text( '<p>' . esc_html( $sc['list_in'] ) . '</p>', 'ezpg-fee__label' ),
						ezn_text( '<ul class="ezx-list">' . $offers . '</ul>', 'ezpg-rich' ),
					),
					'ezpg-fee__card'
				),
			),
			'ezpg-fee__grid',
			$row
		),
	)
);

/* ---- Framework ---- */
$f           = $d['framework'];
$f['button'] = array( $f['button'], $contact );
$sections[]  = ezhr_class( ezo_native_section( $f ), 'ezhr-plain ezhr-p-hr' );


/* ---- The other three tabs: Design Thinking and Storytelling from the brochure, Public Sector Solutions from the client's text (HTML widgets) ---- */
foreach ( array_keys( array_slice( ezhr_tabs(), 1, null, true ) ) as $k ) {
	foreach ( ezhr_tab_sections( $k, $sol ) as $sec ) {
		$sections[] = ezn_section( $sec[0], array( ezn_widget( 'html', array( 'html' => $sec[1] ) ) ) );
	}
}
ezn_save_page( $page->ID, $sections, 'hr' );

WP_CLI::success( 'HR Advisory (editable) built: ' . get_permalink( $page->ID ) );
