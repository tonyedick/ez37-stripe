<?php
/**
 * Pack the pages built locally into one upload file for Site updates on the staging site. LOCAL ONLY.
 * Normally run through bin/make-site-update-local.sh. With page slugs after the script name, only those pages are packed:
 *   ddev exec wp --path=/var/www/html/wordpress eval-file /var/www/html/bin/export-pages-local.php about contact
 * With no slugs, every page built by the scripts (flagged _ez37_editable_page, or built with Elementor and with no "_old" in its address) is packed.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit( "Run this with WP-CLI eval-file.\n" );
}
if ( 'local' !== wp_get_environment_type() && false === strpos( home_url(), 'ddev.site' ) ) {
	WP_CLI::error( 'Refusing to run: this does not look like the local DDEV site.' );
}
$only  = isset( $args ) && is_array( $args ) ? array_map( 'sanitize_title', $args ) : array();
$pages = get_posts( array( 'post_type' => 'page', 'post_status' => array( 'publish', 'draft', 'private' ), 'numberposts' => -1, 'orderby' => 'ID', 'order' => 'ASC' ) );
$keys  = array( '_elementor_data', '_elementor_page_settings', '_elementor_edit_mode', '_elementor_template_type', '_elementor_version', '_wp_page_template', '_ez37_editable_page', '_ez37_extra_css' );
$out   = array();
foreach ( $pages as $p ) {
	if ( $only ) {
		if ( ! in_array( $p->post_name, $only, true ) ) {
			continue;
		}
	} elseif ( false !== strpos( $p->post_name, '_old' ) || false !== strpos( $p->post_name, '-old' ) || ! metadata_exists( 'post', $p->ID, '_elementor_data' ) ) {
		continue;
	}
	$meta = array();
	foreach ( $keys as $k ) {
		if ( metadata_exists( 'post', $p->ID, $k ) ) {
			$meta[ $k ] = get_post_meta( $p->ID, $k, true );
		}
	}
	$out[] = array( 'id' => $p->ID, 'slug' => $p->post_name, 'title' => $p->post_title, 'status' => $p->post_status, 'content' => $p->post_content, 'meta' => $meta );
}
if ( ! $out ) {
	WP_CLI::error( 'No pages matched.' );
}
$dir = '/var/www/html/build/site-update';
wp_mkdir_p( $dir );
$file = $dir . '/ez37-pages-' . gmdate( 'Ymd-His' ) . '.json';
file_put_contents( $file, wp_json_encode( array( 'format' => 1, 'made' => gmdate( 'c' ), 'pages' => $out ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) );
WP_CLI::success( count( $out ) . ' pages packed into build/site-update/' . basename( $file ) . ' (' . round( filesize( $file ) / 1024 ) . ' KB).' );
foreach ( $out as $o ) {
	WP_CLI::log( '  ' . $o['slug'] );
}
