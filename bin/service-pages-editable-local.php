<?php
/**
 * EZ37 redesign, 21 Dec 2026: builds the four service pages (editable). Same content as service-pages-local.php (bin/lib/ezsv-lib.php).
 * Run bin/preserve-old-pages-local.php FIRST. Rebuilding wipes manual Elementor edits on these pages.
 *   ddev exec wp --path=/var/www/html/wordpress eval-file /var/www/html/bin/service-pages-editable-local.php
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
require_once __DIR__ . '/lib/ezsv-lib.php';

$titles = array(
	'partnerships'             => 'Partnerships (editable)',
	'enrol-on-a-programme'     => 'Enrol on a programme (editable)',
	'about'                    => 'About (editable)',
	'testimonials'             => 'Testimonials (editable)',
	'alumni'                   => 'EZ Coaching Alumni (editable)',
	'peer-to-peer-coaching'    => 'EZ Peer to Peer Coaching (editable)',
	'case-studies'             => 'Results (editable)',
	'coaching'                 => 'Coaching (editable)',
	'coaching-skills-training' => 'Coaching Skills for Leaders and Managers (editable)',
	'facilitating-learning'    => 'Facilitation and Training (editable)',
	'assessments'              => 'Assessments (editable)',
);
foreach ( ezsv_pages() as $slug => $secs ) {
	$full = $slug . '-editable-v2';
	$page = get_page_by_path( $full, OBJECT, 'page' );
	if ( ! $page ) {
		$id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'private', 'post_title' => $titles[ $slug ], 'post_name' => $full ), true );
		if ( is_wp_error( $id ) ) {
			WP_CLI::error( $id->get_error_message() );
		}
		update_post_meta( $id, '_wp_page_template', 'elementor_header_footer' );
		$page = get_post( $id );
	}
	wp_update_post( array( 'ID' => $page->ID, 'post_title' => $titles[ $slug ] ) );
	$sections = array();
	foreach ( $secs as $sec ) {
		// Alumni: the Credential Accelerator split (text left, picture right) is built natively so the picture is an editable Image widget.
		if ( 'alumni' === $slug && false !== strpos( $sec[1], 'class="ezcap"' ) ) {
			$alum = ezh_media_dir( 'alumni', '_ez37_alumni' );
			$txt  = preg_replace( '#<div class="ezcap__img">.*$#s', '', $sec[1] );
			$txt  = preg_replace( '#^<div class="ezcap"[^>]*><div class="ezcap__text">#', '', $txt );
			$txt  = preg_replace( '#</div>\s*$#', '', $txt );
			$left = ezn_con( ezn_h2n( $txt ), 'ezcap__text' );
			// Placeholder box like the hero's: colour block with "Photo"; add a picture to the Image widget inside and it covers the box.
			$ph   = ezn_con( array( ezn_text( '<p>Photo</p>', 'ezcap__phtext' ), ezn_image( '', 'Photo to be added', 'ezcap__phimg' ) ), 'ezbc-ph ezcap__ph' );
			$img  = ezn_con( array( $ph ), 'ezcap__img' );
			$sections[] = ezn_section( $sec[0], array( ezn_con( array( $left, $img ), 'ezcap', array( 'flex_direction' => 'row' ) ) ) );
			continue;
		}
		$sections[] = ezn_section( $sec[0], ezn_h2n( $sec[1] ) );
	}
	ezn_save_page( $page->ID, $sections, 'hr' );
	WP_CLI::log( $titles[ $slug ] . ' built: ' . get_permalink( $page->ID ) );
}
WP_CLI::success( 'Editable service pages built.' );
