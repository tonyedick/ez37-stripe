<?php
/**
 * EZ37 redesign: build the COACH CERTIFICATION landing page (v2, normal). LOCAL DEVELOPMENT ONLY.
 * Introduces Level 1 (PCCP) and Level 2 (ACCP) and links to their programme pages. Content: bin/lib/ezcc2-lib.php (redesign 21 Dec 2026; the previous design is bin/coach-certification-old-local.php).
 *
 *   ddev exec wp --path=/var/www/html/wordpress eval-file /var/www/html/bin/coach-certification-local.php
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

$page = get_page_by_path( 'coach-certification-v2', OBJECT, 'page' );
if ( ! $page ) {
	WP_CLI::error( 'Page coach-certification-v2 not found. Run bin/header-footer-local.php first.' );
}

require_once __DIR__ . '/lib/ezh-lib.php';
require_once __DIR__ . '/lib/ezcc2-lib.php';

$sections = array();
foreach ( ezcc2_sections() as $sec ) {
	$sections[] = ezh_section( $sec[0], $sec[1] );
}
ezh_save_page( $page->ID, $sections, array( 'ez37-redesign.css', 'ez37-home.css' ) );

WP_CLI::success( 'Coach Certification v2 built: ' . get_permalink( $page->ID ) );
