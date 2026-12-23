<?php
/**
 * EZ37 redesign, 21 Dec 2026: builds the four service pages (normal): Coaching, Coaching Skills for Leaders and Managers,
 * Facilitation and Training, Assessments. Content: bin/lib/ezsv-lib.php. LOCAL DEVELOPMENT ONLY.
 * Run bin/preserve-old-pages-local.php FIRST (keeps the old designs as *-old-v2), then:
 *   ddev exec wp --path=/var/www/html/wordpress eval-file /var/www/html/bin/service-pages-local.php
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
require_once __DIR__ . '/lib/ezsv-lib.php';

$titles = array(
	'partnerships'             => 'Partnerships',
	'enrol-on-a-programme'     => 'Enrol on a programme',
	'about'                    => 'About',
	'testimonials'             => 'Testimonials',
	'alumni'                   => 'EZ Coaching Alumni',
	'peer-to-peer-coaching'    => 'EZ Peer to Peer Coaching',
	'case-studies'             => 'Results',
	'coaching'                 => 'Coaching',
	'coaching-skills-training' => 'Coaching Skills for Leaders and Managers',
	'facilitating-learning'    => 'Facilitation and Training',
	'assessments'              => 'Assessments',
);
foreach ( ezsv_pages() as $slug => $secs ) {
	$full = $slug . '-v2';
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
		$sections[] = ezh_section( $sec[0], $sec[1] );
	}
	ezh_save_page( $page->ID, $sections, array( 'ez37-redesign.css', 'ez37-home.css' ) );
	WP_CLI::log( $titles[ $slug ] . ' built: ' . get_permalink( $page->ID ) );
}
WP_CLI::success( 'Service pages built.' );
