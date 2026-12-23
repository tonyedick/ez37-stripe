<?php
/**
 * LOCAL ONLY. Keeps the current design of the service pages as private "-old" copies BEFORE they are rebuilt (21 Dec 2026).
 * Copies title, content and all Elementor data of:
 *   assessments, facilitating-learning, coaching-skills-training, about (normal and editable) into <slug>-old-v2 / <slug>-old-editable-v2.
 * Run it BEFORE service-pages-local.php / service-pages-editable-local.php. Safe to run again: a copy that already holds data is never overwritten.
 *
 *   ddev exec wp --path=/var/www/html/wordpress eval-file /var/www/html/bin/preserve-old-pages-local.php
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit( "Run this with WP-CLI eval-file.\n" );
}
if ( 'local' !== wp_get_environment_type() && false === strpos( home_url(), 'ddev.site' ) ) {
	WP_CLI::error( 'Refusing to run: this does not look like the local DDEV site.' );
}
$slugs = array( 'assessments', 'facilitating-learning', 'coaching-skills-training', 'about', 'testimonials', 'peer-to-peer-coaching', 'partnerships', 'contact-us', 'pccp', 'accp', 'solutions', 'home', 'coach-certification', 'mcs' );
foreach ( $slugs as $slug ) {
	foreach ( array( '', '-editable' ) as $mode ) {
		$src_slug = $slug . $mode . '-v2';
		$dst_slug = $slug . '-old' . $mode . '-v2';
		$src      = get_page_by_path( $src_slug, OBJECT, 'page' );
		if ( ! $src ) {
			WP_CLI::log( "Skipped {$src_slug}: not found." );
			continue;
		}
		$dst = get_page_by_path( $dst_slug, OBJECT, 'page' );
		if ( $dst && '' !== (string) get_post_meta( $dst->ID, '_elementor_data', true ) ) {
			WP_CLI::log( "Kept existing {$dst_slug} (already holds a copy)." );
			continue;
		}
		$arr = array(
			'post_type'    => 'page',
			'post_status'  => 'private',
			'post_title'   => $src->post_title . ' (old design)',
			'post_name'    => $dst_slug,
			'post_content' => $src->post_content,
		);
		if ( $dst ) {
			$arr['ID'] = $dst->ID;
			$id        = wp_update_post( $arr, true );
		} else {
			$id = wp_insert_post( $arr, true );
		}
		if ( is_wp_error( $id ) ) {
			WP_CLI::warning( "{$dst_slug}: " . $id->get_error_message() );
			continue;
		}
		foreach ( get_post_meta( $src->ID ) as $k => $vals ) {
			if ( in_array( $k, array( '_edit_lock', '_edit_last', '_wp_old_slug' ), true ) ) {
				continue;
			}
			delete_post_meta( $id, $k );
			foreach ( $vals as $v ) {
				add_post_meta( $id, $k, wp_slash( maybe_unserialize( $v ) ) );
			}
		}
		WP_CLI::log( "Copied {$src_slug} to {$dst_slug} (page {$id})." );
	}
}
if ( class_exists( '\Elementor\Plugin' ) ) {
	\Elementor\Plugin::$instance->files_manager->clear_cache();
}
WP_CLI::success( 'Old designs preserved. Now run header-footer-local.php (attaches header/footer), then the service-pages scripts.' );
