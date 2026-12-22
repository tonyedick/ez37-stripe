<?php
/**
 * EZ37 redesign: build the BUSINESS AND MANAGEMENT CONSULTING page (slug business-management-consulting-v2) (normal, v2). LOCAL DEVELOPMENT ONLY.
 * Content: bin/lib/ezbc-lib.php (shared with the editable page). Old HR Advisory tabs build is in git history.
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

$page = get_page_by_path( 'business-management-consulting-v2', OBJECT, 'page' );
if ( ! $page ) {
	WP_CLI::error( 'Page business-management-consulting-v2 not found. Run bin/header-footer-local.php first.' );
}

require_once __DIR__ . '/lib/ezh-lib.php';
require_once __DIR__ . '/lib/ezbc-lib.php';

wp_update_post( array( 'ID' => $page->ID, 'post_title' => 'Business and Management Consulting' ) );

$sections = array();
foreach ( ezbc_sections() as $sec ) {
	$sections[] = ezh_section( $sec[0], $sec[1] );
}
ezh_save_page( $page->ID, $sections, array( 'ez37-redesign.css', 'ez37-home.css' ) );

WP_CLI::success( 'Business and Management Consulting (business-management-consulting-v2) built: ' . get_permalink( $page->ID ) );
