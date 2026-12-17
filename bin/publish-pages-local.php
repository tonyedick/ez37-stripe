<?php
/**
 * Publish every page built by the EZ37 scripts (the *-v2 and *-editable-v2 pages) that is still a draft,
 * pending or private. LOCAL DEVELOPMENT ONLY. Pages that are already published are left alone.
 *
 *   ddev exec wp --path=/var/www/html/wordpress eval-file /var/www/html/bin/publish-pages-local.php
 *   ddev exec wp --path=/var/www/html/wordpress eval-file /var/www/html/bin/publish-pages-local.php dry   (list only)
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit( "Run this with WP-CLI eval-file.\n" );
}
if ( 'local' !== wp_get_environment_type() && false === strpos( home_url(), 'ddev.site' ) ) {
	WP_CLI::error( 'Refusing to run: this does not look like the local DDEV site.' );
}
$a   = array_values( array_filter( (array) ( $args ?? array() ), static fn( $x ) => is_string( $x ) && '' !== $x && '--' !== $x ) );
$dry = in_array( 'dry', $a, true );

$posts = get_posts( array( 'post_type' => 'page', 'post_status' => array( 'draft', 'pending', 'private', 'future' ), 'numberposts' => -1, 'orderby' => 'name', 'order' => 'ASC' ) );
$done  = 0;
foreach ( $posts as $p ) {
	if ( ! preg_match( '/-v2$/', $p->post_name ) ) {
		continue; // only the pages these scripts build; never system or original pages
	}
	WP_CLI::line( sprintf( '%-8s -> publish  %s', $p->post_status, $p->post_name ) );
	if ( ! $dry ) {
		wp_update_post( array( 'ID' => $p->ID, 'post_status' => 'publish' ) );
		++$done;
	}
}
$all = get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids' ) );
WP_CLI::success( ( $dry ? 'Dry run: nothing changed. ' : "Published {$done} page(s). " ) . count( $all ) . ' pages are now live in total.' );
