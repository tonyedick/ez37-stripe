<?php
/**
 * EZ37 redesign: build the ASSESSMENTS page (editable, native Elementor). LOCAL DEVELOPMENT ONLY.
 * Same content/components as bin/assessments-local.php. WARNING: re-running wipes manual Elementor edits on this page.
 *
 *   ddev exec wp --path=/var/www/html/wordpress eval-file /var/www/html/bin/assessments-editable-local.php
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
require_once __DIR__ . '/lib/ezas-lib.php';

$full = 'assessments-editable-v2';
$page = get_page_by_path( $full, OBJECT, 'page' );
if ( ! $page ) {
	$id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'private', 'post_title' => 'Assessments (editable)', 'post_name' => $full ), true );
	if ( is_wp_error( $id ) ) {
		WP_CLI::error( $id->get_error_message() );
	}
	update_post_meta( $id, '_wp_page_template', 'elementor_header_footer' );
	$page = get_post( $id );
}

$d       = ezas_data();
$contact = ezh_url( 'contact-us' );
$sol     = ezh_media_dir( 'solutions', '_ez37_solutions' );
$row     = array( 'flex_direction' => 'row' );

$band = static function ( array $b, string $img, string $alt, bool $flip ) use ( $contact, $row ): array {
	$kids = array(
		ezn_text( '<p>' . esc_html( $b['eyebrow'] ) . '</p>', 'ezpg-eyebrow' ),
		ezn_heading( $b['title'], 'h2', 'ezn-t' ),
	);
	foreach ( $b['text'] as $t ) {
		$kids[] = ezn_text( '<p>' . str_replace( '%CONTACT%', esc_url( $contact ), $t ) . '</p>', 'ezn-t' );
	}
	$text  = ezn_con( $kids, 'ezl-band__text' );
	$media = ezn_con( $img ? array( ezn_image( $img, $alt ) ) : array(), 'ezl-band__media' );
	return ezn_section( 'ezl-band ezhr-band' . ( $flip ? ' is-flip' : '' ), array( ezn_con( $flip ? array( $media, $text ) : array( $text, $media ), 'ezl-band__grid', $row ) ) );
};

$sections   = array();
$sections[] = ezn_section_bhero( 'Assessments', $sol['solutions-hero'] ?? '', 'Colleagues in a meeting', array( array( 'Solutions', ezh_url( 'solutions-editable' ) ), 'Assessments' ), $d['banner_lead'] );
$sections[] = ezhr_class( ezhr_class( ezo_native_section( $d['intro'] ), 'ezas-two' ), 'ezhr-plain' );
$sections[] = ezhr_class( ezm_native_about( $d['360'] ), 'ezhr-plain' );
$sections[] = $band( $d['disc'], $sol['coaching-skills-leaders'] ?? '', 'Leaders in a coaching conversation', true );
$sections[] = $band( $d['wave'], $sol['assessment-services'] ?? '', 'People around a meeting table', false );
$sections[] = ezhr_class( ezm_native_about( $d['mercer'] ), 'ezhr-plain' );
$sections[] = ezn_section( 'ezas-cta', array( ezn_con( array( ezn_button( $d['cta'] . ' →', $contact, 'ez37-btn', false, 'ez37-btn--lg ezo-cta' ) ), 'ezc-wrap' ) ) );

ezn_save_page( $page->ID, $sections, 'hr' );
WP_CLI::success( 'Assessments (editable) built: ' . get_permalink( $page->ID ) );
