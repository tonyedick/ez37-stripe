<?php
/**
 * Make the site's address (the root, /) show the new home page instead of the blog archive. LOCAL ONLY.
 * Uses the editable home page when link mode is "editable", otherwise the normal one.
 *   ddev exec wp --path=/var/www/html/wordpress eval-file /var/www/html/bin/set-front-page-local.php
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit( "Run this with WP-CLI eval-file.\n" );
}
if ( 'local' !== wp_get_environment_type() && false === strpos( home_url(), 'ddev.site' ) ) {
	WP_CLI::error( 'Refusing to run: this does not look like the local DDEV site.' );
}
$slug = 'editable' === get_option( 'ez37_link_mode', 'normal' ) ? 'home-editable-v2' : 'home-v2';
$page = get_page_by_path( $slug, OBJECT, 'page' );
if ( ! $page ) {
	WP_CLI::error( "Page {$slug} not found. Build it first." );
}
if ( 'publish' !== $page->post_status ) {
	wp_update_post( array( 'ID' => $page->ID, 'post_status' => 'publish' ) );
}
update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', $page->ID );
WP_CLI::success( "The site root now shows {$slug} (page {$page->ID})." );
