<?php
/**
 * EZ37 redesign: build the HR ADVISORY page (editable, native Elementor). LOCAL DEVELOPMENT ONLY.
 * Same content and components as bin/hr-advisory-local.php (content in bin/lib/ezhr-lib.php).
 * WARNING: re-running wipes manual Elementor edits on this page.
 *
 *   ddev exec wp --path=/var/www/html/wordpress eval-file /var/www/html/bin/hr-advisory-editable-local.php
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

$full = 'hr-advisory-editable-v2';
$page = get_page_by_path( $full, OBJECT, 'page' );
if ( ! $page ) {
	$id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'private', 'post_title' => 'HR Advisory (editable)', 'post_name' => $full ), true );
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

/* ---- Overview: text left, photo right ---- */
$o          = $d['overview'];
$sections[] = ezn_section(
	'ezl-band ezhr-band',
	array(
		ezn_con(
			array(
				ezn_con(
					array(
						ezn_heading( $o['title'], 'h2', 'ezn-t' ),
						ezn_text( '<p class="ezl-band__lead">' . $o['lead'] . '</p>', 'ezn-t' ),
						ezn_text( '<p>' . $o['text'] . '</p>', 'ezn-t' ),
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

/* ---- Background screening ---- */
$sections[] = ezhr_class( ezm_native_about( $d['screening'] ), 'ezhr-plain ezhr-screen' );

/* ---- Framework ---- */
$f           = $d['framework'];
$f['button'] = array( $f['button'], $contact );
$sections[]  = ezhr_class( ezo_native_section( $f ), 'ezhr-plain' );

/* ---- Why EZ37 ---- */
$w     = $d['why'];
$ticks = '';
foreach ( $w['points'] as $t ) {
	$ticks .= '<li>' . ezh_i( 'check' ) . '<span class="ezx-list__t">' . esc_html( html_entity_decode( $t ) ) . '</span></li>';
}
$sections[] = ezn_section(
	'ezpg-fee ezhr-plain',
	array(
		ezn_con(
			array(
				ezn_con(
					array(
						ezn_heading( $w['title'], 'h2' ),
						ezn_con( array( ezn_text( '<p>' . $w['text'] . '</p><ul class="ezx-list">' . $ticks . '</ul>', 'ezpg-rich' ) ), 'ezpg-fee__block' ),
					),
					'ezpg-fee__text'
				),
				ezn_con(
					array(
						ezn_text( '<p>' . esc_html( $w['card'][0] ) . '</p>', 'ezpg-fee__label' ),
						ezn_text( '<p class="ezl-note">' . esc_html( $w['card'][1] ) . '</p>', 'ezn-t' ),
						ezn_button( $w['card'][2] . ' →', $contact, 'ez37-btn', false, 'ez37-btn--lg ezpg-fee__btn' ),
					),
					'ezpg-fee__card'
				),
			),
			'ezpg-fee__grid',
			$row
		),
	)
);

ezn_save_page( $page->ID, $sections, 'hr' );

WP_CLI::success( 'HR Advisory (editable) built: ' . get_permalink( $page->ID ) );
