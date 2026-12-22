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
require_once __DIR__ . '/lib/ezbc-lib.php';

$full = 'business-management-consulting-editable-v2';
$page = get_page_by_path( $full, OBJECT, 'page' );
if ( ! $page ) {
	$id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'private', 'post_title' => 'Business and Management Consulting (editable)', 'post_name' => $full ), true );
	if ( is_wp_error( $id ) ) {
		WP_CLI::error( $id->get_error_message() );
	}
	update_post_meta( $id, '_wp_page_template', 'elementor_header_footer' );
	$page = get_post( $id );
}

wp_update_post( array( 'ID' => $page->ID, 'post_title' => 'Business and Management Consulting (editable)' ) );

$sections = array();
foreach ( ezbc_sections() as $sec ) {
	$sections[] = ezn_section( $sec[0], array( ezn_widget( 'html', array( 'html' => $sec[1] ) ) ) );
}
ezn_save_page( $page->ID, $sections, 'hr' );

WP_CLI::success( 'HR Advisory (editable) built: ' . get_permalink( $page->ID ) );
