<?php
/**
 * Publishes every private redesign page (slug ending -v2) so links work for logged-out visitors on the LOCAL site.
 * Skips the *-old-* rollback copies (they stay private). LOCAL DEVELOPMENT ONLY. Safe to run again.
 *   ddev exec wp --path=/var/www/html/wordpress eval-file /var/www/html/bin/publish-pages-local.php
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit( "Run this with WP-CLI eval-file.\n" );
}
if ( false === strpos( home_url(), 'ddev.site' ) ) {
	WP_CLI::error( 'Refusing to run: this does not look like the local DDEV site.' );
}
$n = 0;
foreach ( get_posts( array( 'post_type' => 'page', 'post_status' => 'private', 'posts_per_page' => -1 ) ) as $p ) {
	if ( '-v2' !== substr( $p->post_name, -3 ) || false !== strpos( $p->post_name, '-old' ) ) {
		continue;
	}
	wp_update_post( array( 'ID' => $p->ID, 'post_status' => 'publish' ) );
	WP_CLI::log( 'Published: ' . $p->post_name );
	++$n;
}
WP_CLI::success( "Published {$n} page(s)." );
