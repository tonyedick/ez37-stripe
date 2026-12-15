<?php
/**
 * Switch which design the site's links point at.
 *   editable : menu, footer, buttons and in-page links go to the *-editable-v2 pages (client review)
 *   normal   : links go to the *-v2 pages (default)
 * Run:  ddev exec wp --path=/var/www/html/wordpress eval-file /var/www/html/bin/link-mode-local.php editable
 * Then re-run header-footer-local.php and the page scripts (see docs) so the links regenerate.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit( "Run this with WP-CLI eval-file.\n" );
}
$a    = array_values( array_filter( (array) ( $args ?? array() ), static fn( $x ) => is_string( $x ) && '' !== $x && '--' !== $x ) );
$mode = (string) ( $a[0] ?? '' );
if ( ! in_array( $mode, array( 'editable', 'normal' ), true ) ) {
	WP_CLI::log( 'Current link mode: ' . get_option( 'ez37_link_mode', 'normal' ) . '. Usage: ... link-mode-local.php editable|normal' );
	return;
}
update_option( 'ez37_link_mode', $mode );
WP_CLI::success( "Link mode set to {$mode}. Now re-run header-footer-local.php and the page scripts." );
