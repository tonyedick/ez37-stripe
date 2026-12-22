<?php
/**
 * EZ37 redesign — build the TESTIMONIALS (editable) page. LOCAL DEVELOPMENT ONLY.
 *
 * Same content and look as bin/testimonials-local.php (left untouched), but every block is made of native Elementor
 * widgets so a content officer can edit text, photos, icons and links in Elementor.
 *
 * Run from the project root (after header-footer-local.php):
 *   ddev exec wp --path=/var/www/html/wordpress eval-file /var/www/html/bin/testimonials-editable-local.php
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit( "Run this with WP-CLI eval-file.\n" );
}
WP_CLI::error( 'Retired 22 Dec 2026: the Testimonials list is now built by service-pages-editable-local.php (old design kept as testimonials-old-editable-v2). Interview pages: testimonial-interviews-editable-local.php. (Remove this line to rebuild the old design.)' );
if ( ! class_exists( '\Elementor\Plugin' ) ) {
	WP_CLI::error( 'Elementor is not active.' );
}
if ( 'local' !== wp_get_environment_type() && false === strpos( home_url(), 'ddev.site' ) ) {
	WP_CLI::error( 'Refusing to run: this does not look like the local DDEV site.' );
}

require_once __DIR__ . '/lib/ezh-lib.php';
require_once __DIR__ . '/lib/ezn-lib.php';
require __DIR__ . '/data/testimonials.php';

$page = get_page_by_path( 'testimonials-editable-v2', OBJECT, 'page' );
if ( ! $page ) {
	$new = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'private', 'post_title' => 'Testimonials (editable)', 'post_name' => 'testimonials-editable-v2' ) );
	if ( is_wp_error( $new ) || ! $new ) {
		WP_CLI::error( 'Could not create the page testimonials-editable-v2.' );
	}
	update_post_meta( $new, '_wp_page_template', 'elementor_header_footer' );
	$page = get_post( $new );
}

// Section-by-section review: banner, intro, then one row per industry, then the closing strip. Raise as each part is approved.
$show = 99;

$photos    = ezh_media_dir( 'testimonials', '_ez37_testi' );
$img_sol   = ezh_media_dir( 'solutions', '_ez37_solutions' );
$big       = $img_sol['solutions-hero'] ?? '';
$photo_for = static function ( string $slug ) use ( $photos ): string {
	return $photos[ 'tp-' . $slug ] ?? ( $photos[ $slug ] ?? '' );
};
$initials  = static function ( string $name ): string {
	$name  = trim( preg_replace( '/^(Dr|Mr|Mrs|Ms|Prof)\.?\s+/i', '', $name ) );
	$parts = preg_split( '/\s+/', $name );
	return mb_strtoupper( mb_substr( $parts[0], 0, 1 ) . ( count( $parts ) > 1 ? mb_substr( end( $parts ), 0, 1 ) : '' ) );
};
$full_name = static fn( array $t ): string => html_entity_decode( $t[0] ) . ( $t[1] ? ', ' . $t[1] : '' );

$sections   = array();
$sections[] = ezn_section_bhero( 'What People Say About Us', $big, 'Smiling EZ37 clients and business professionals', 'Testimonials' );

$chips = array();
foreach ( $ez37_testi_cats as $ck => $cl ) {
	$chips[] = array( $ck, $cl );
}
$sections[] = ezn_section_testi_intro( 'Professional Coach <span class="ez37-hl">Certification Programme (PCCP)</span>', $chips );

$i = 0;
foreach ( $ez37_testi_cats as $ck => $cl ) {
	$people = array();
	foreach ( $ez37_testi_people as $slug => $t ) {
		if ( $t[4] !== $ck ) {
			continue;
		}
		$ext      = in_array( $slug, $ez37_testi_nopage, true ) && ! empty( $ez37_testi_links[ $slug ]['linkedin'] );
		$people[] = array(
			$full_name( $t ),
			$t[2],
			$t[3],
			$photo_for( $slug ),
			$initials( html_entity_decode( $t[0] ) ),
			$ext ? $ez37_testi_links[ $slug ]['linkedin'] : ezh_url( 'testimonial-' . $slug . '-editable' ),
			$ext ? 'View LinkedIn profile' : 'Read interview',
			$ext,
		);
	}
	if ( ! $people ) {
		continue;
	}
	$sections[] = ezn_section_testi_cat( $ck, $cl, $people, 1 === $i % 2 );
	++$i;
}

$sections[] = ezn_section_testi_cta( 'Ready to write <span class="ez37-hl">your own story?</span>', 'Start your coaching journey with EZ37 Solutions.', 'Get Started', ezh_url( 'contact-us' ) );

$sections = array_slice( $sections, 0, $show );
ezn_save_page( $page->ID, $sections, 'testimonials' );

WP_CLI::success( 'Testimonials (editable) built with ' . count( $sections ) . ' section(s): ' . get_permalink( $page->ID ) );
