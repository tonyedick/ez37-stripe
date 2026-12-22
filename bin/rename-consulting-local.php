<?php
/**
 * LOCAL ONLY, run once: renames the HR Advisory pages to the Business and Management Consulting slug.
 *   ddev exec wp --path=/var/www/html/wordpress eval-file /var/www/html/bin/rename-consulting-local.php
 * Then run header-footer-local.php, hr-advisory-local.php, hr-advisory-editable-local.php, home-local.php and home-editable-local.php.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit( "Run this with WP-CLI eval-file.\n" );
}
if ( 'local' !== wp_get_environment_type() && false === strpos( home_url(), 'ddev.site' ) ) {
	WP_CLI::error( 'Refusing to run: this does not look like the local DDEV site.' );
}
$map = array(
	'hr-advisory-v2'          => array( 'business-management-consulting-v2', 'Business and Management Consulting' ),
	'hr-advisory-editable-v2' => array( 'business-management-consulting-editable-v2', 'Business and Management Consulting (editable)' ),
);
foreach ( $map as $old => $new ) {
	$p = get_page_by_path( $old, OBJECT, 'page' );
	if ( ! $p ) {
		WP_CLI::log( "Skipped {$old}: not found (already renamed?)." );
		continue;
	}
	wp_update_post( array( 'ID' => $p->ID, 'post_name' => $new[0], 'post_title' => $new[1] ) );
	WP_CLI::log( "Renamed {$old} to {$new[0]} (page {$p->ID}): " . get_permalink( $p->ID ) );
}
WP_CLI::success( 'Done.' );
