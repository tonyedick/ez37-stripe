<?php
/**
 * OLD DESIGN KEPT FOR ROLLBACK (21 Dec 2026): builds the private page 'coach-certification-old-editable-v2' with the design that was replaced.
 * The live page keeps its slug and now carries the redesign. Add this page's slug to the header/footer script list (done) and run header-footer-local.php once to attach header/footer.
 *
 * EZ37 redesign: build the COACH CERTIFICATION landing page (editable, native banner + HTML blocks). LOCAL DEVELOPMENT ONLY.
 * Same content as bin/coach-certification-local.php (content in bin/lib/ezcc-lib.php).
 * WARNING: re-running wipes manual Elementor edits on this page.
 *
 *   ddev exec wp --path=/var/www/html/wordpress eval-file /var/www/html/bin/coach-certification-old-editable-local.php
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit( "Run this with WP-CLI eval-file.\n" );
}
if ( ! class_exists( '\Elementor\Plugin' ) ) {
	WP_CLI::error( 'Elementor is not active.' );
}
if ( 'local' !== wp_get_environment_type() && false === strpos( home_url(), 'ddev.site' ) ) {
	WP_CLI::error( 'Refusing to run: this does not look like the local DDEV site.' );
}

require_once __DIR__ . '/lib/ezh-lib.php';
require_once __DIR__ . '/lib/ezn-lib.php';
require_once __DIR__ . '/lib/ezcc-lib.php';

$full = 'coach-certification-old-editable-v2';
$page = get_page_by_path( $full, OBJECT, 'page' );
if ( ! $page ) {
	$id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'private', 'post_title' => 'Coach Certification (old design, editable)', 'post_name' => $full ), true );
	if ( is_wp_error( $id ) ) {
		WP_CLI::error( $id->get_error_message() );
	}
	update_post_meta( $id, '_wp_page_template', 'elementor_header_footer' );
	$page = get_post( $id );
}

$d    = ezcc_data();
$abt  = ezh_media_dir( 'about', '_ez37_about' );
$acc  = ezh_media_dir( 'accreditation', '_ez37_acc' );
$hero = $abt['accp-conversation'] ?? '';

$sections   = array();
$sections[] = ezn_section_bhero( 'Coach Certification', $hero, 'Coaches in conversation', array( array( 'Solutions', ezh_url( 'solutions-editable' ) ), 'Coach Certification' ), $d['banner_lead'] );
foreach ( ezcc_sections( $abt, $acc ) as $sec ) {
	$sections[] = ezn_section( $sec[0], array( ezn_widget( 'html', array( 'html' => $sec[1] ) ) ) );
}
ezn_save_page( $page->ID, $sections, 'hr' );

WP_CLI::success( 'Coach Certification (editable) built: ' . get_permalink( $page->ID ) );
