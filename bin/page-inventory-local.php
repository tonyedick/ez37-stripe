<?php
/**
 * EZ37 redesign: list EVERY page on the local site so nothing is missed in review. LOCAL DEVELOPMENT ONLY. Read-only.
 * Prints a grouped table with counts and writes docs/page-inventory.csv (with a blank "reviewed" column to tick off).
 *
 *   ddev exec wp --path=/var/www/html/wordpress eval-file /var/www/html/bin/page-inventory-local.php
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit( "Run this with WP-CLI eval-file.\n" );
}
if ( 'local' !== wp_get_environment_type() && false === strpos( home_url(), 'ddev.site' ) ) {
	WP_CLI::error( 'Refusing to run: this does not look like the local DDEV site.' );
}
$posts = get_posts( array( 'post_type' => 'page', 'post_status' => array( 'publish', 'private', 'draft', 'pending', 'future' ), 'numberposts' => -1, 'orderby' => 'name', 'order' => 'ASC' ) );
$rows  = array();
foreach ( $posts as $p ) {
	$slug = $p->post_name;
	if ( preg_match( '/-editable-v2$|-editable$/', $slug ) ) {
		$kind = 'Editable (native Elementor)';
	} elseif ( preg_match( '/-v2$/', $slug ) ) {
		$kind = 'Redesign (v2)';
	} else {
		$kind = 'Other / system / original';
	}
	$built = get_post_meta( $p->ID, '_elementor_edit_mode', true ) ? 'Elementor' : 'No Elementor';
	$rows[] = array( $kind, $slug, $p->post_title, $p->post_status, $built, get_permalink( $p ), '' );
}
usort( $rows, static fn( $a, $b ) => array( $a[0], $a[1] ) <=> array( $b[0], $b[1] ) );
$counts = array();
foreach ( $rows as $r ) {
	$counts[ $r[0] ] = ( $counts[ $r[0] ] ?? 0 ) + 1;
}
$last = '';
foreach ( $rows as $r ) {
	if ( $r[0] !== $last ) {
		WP_CLI::line( "\n== {$r[0]} ({$counts[$r[0]]}) ==" );
		$last = $r[0];
	}
	WP_CLI::line( sprintf( '%-60s %-8s %s', $r[1], $r[3], $r[4] ) );
}
WP_CLI::line( "\nTOTAL pages: " . count( $rows ) );
foreach ( $counts as $k => $n ) {
	WP_CLI::line( "  $k: $n" );
}
$fh = fopen( dirname( __DIR__ ) . '/docs/page-inventory.csv', 'w' );
if ( $fh ) {
	fputcsv( $fh, array( 'kind', 'slug', 'title', 'status', 'builder', 'url', 'reviewed' ) );
	foreach ( $rows as $r ) {
		fputcsv( $fh, $r );
	}
	fclose( $fh );
	WP_CLI::success( 'Wrote docs/page-inventory.csv' );
}
