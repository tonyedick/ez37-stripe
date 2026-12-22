<?php
/**
 * EZ37 redesign — build the FACILITATING LEARNING page (editable, native Elementor widgets). LOCAL DEVELOPMENT ONLY.
 *
 * Same content and look as bin/facilitating-local.php (left untouched). Headings, text, programme details, buttons and the form
 * are Elementor widgets, so an editor can change them. Page content defaults live in ezfl_data() in bin/lib/ezf-lib.php.
 *
 * Run after header-footer-local.php:
 *   ddev exec wp --path=/var/www/html/wordpress eval-file /var/www/html/bin/facilitating-editable-local.php
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit( "Run this with WP-CLI eval-file.\n" );
}
WP_CLI::error( 'Retired 21 Dec 2026: this page is now built by service-pages-local.php. The old design is kept as the private *-old-v2 page. (Remove this line to rebuild the old design.)' );
if ( ! class_exists( '\Elementor\Plugin' ) ) {
	WP_CLI::error( 'Elementor is not active.' );
}
if ( 'local' !== wp_get_environment_type() && false === strpos( home_url(), 'ddev.site' ) ) {
	WP_CLI::error( 'Refusing to run: this does not look like the local DDEV site.' );
}

require_once __DIR__ . '/lib/ezh-lib.php';
require_once __DIR__ . '/lib/ezn-lib.php';
require_once __DIR__ . '/lib/ezf-lib.php';

$slug = 'facilitating-learning-editable-v2';
$page = get_page_by_path( $slug, OBJECT, 'page' );
if ( ! $page ) {
	$new  = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'private', 'post_title' => 'Facilitating Learning (editable)', 'post_name' => $slug ), true );
	$page = is_wp_error( $new ) ? null : get_post( $new );
	if ( $page ) {
		update_post_meta( $page->ID, '_wp_page_template', 'elementor_header_footer' );
	}
}
if ( ! $page ) {
	WP_CLI::error( 'Could not create the page.' );
}

$d       = ezfl_data();
$img_sol = ezh_media_dir( 'solutions', '_ez37_solutions' );
$pdf     = ezfl_brochure_url();

$sections   = array();
$sections[] = ezn_section_bhero( 'Facilitating Learning', $img_sol['facilitation-training'] ?? '', 'Facilitating Learning', array( array( 'Solutions', ezh_url( 'solutions' ), true ), 'Facilitating Learning' ) );

$intro = array( ezn_heading( 'Facilitating Learning &ndash; Online &amp; In-Person', 'h2', 'ezfl-h2 ezn-t' ) );
foreach ( $d['intro'] as $p ) {
	$intro[] = ezn_text( '<p>' . $p . '</p>', 'ezfl-p ezn-t' );
}
$intro[]    = ezn_widget( 'html', array( 'html' => ezfl_pdf_html( $pdf ) ) );
$sections[] = ezn_section( 'ezfl-intro', array( ezn_con( $intro, 'ezfl-intro__in' ) ) );

$facts = array();
foreach ( $d['facts'] as $f ) {
	$facts[] = ezn_con(
		array(
			ezn_icon( $f[1], 'ezfl-fact__ico' ),
			ezn_heading( $f[2] . ':', 'div', 'ezfl-fact__k ezn-t' ),
			ezn_text( '<p>' . $f[3] . '</p>', 'ezfl-fact__v ezn-t' ),
		),
		'ezfl-fact',
		array( 'flex_direction' => 'row' )
	);
}
$sections[] = ezn_section(
	'ezfl-det',
	array(
		ezn_con(
			array(
				ezn_con(
					array_merge(
						array(
							ezn_heading( 'Programme', 'div', 'ezfl-eyebrow ezn-t' ),
							ezn_heading( 'Programme Details', 'h2', 'ezfl-h2 ezn-t' ),
							ezn_text( '<p>Practical, flexible and globally recognised training programme.</p>', 'ezfl-sub ezn-t' ),
						),
						$facts,
						array( ezn_con( array( ezn_button( 'Click to Enrol', '#enrol', 'ez37-btn', false, 'ezn-arrowbtn' ) ), 'ezfl-cta ezfl-cta--left' ) )
					),
					'ezfl-det__text'
				),
				ezn_con( array( ezn_image( $img_sol['facilitation-training'] ?? $d['photo'], 'Facilitated learning session on a video call', 'ezfl-det__img' ) ), 'ezfl-det__media' ),
			),
			'ezfl-det__grid',
			array( 'flex_direction' => 'row' )
		),
	)
);

$sections[] = ezfl_section_enrol();

ezn_save_page( $page->ID, $sections, 'facilitating' );

WP_CLI::success( 'Facilitating Learning (editable) built: ' . get_permalink( $page->ID ) );
