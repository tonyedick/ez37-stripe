<?php
/**
 * OLD DESIGN KEPT FOR ROLLBACK (21 Dec 2026): builds the private page 'coach-certification-old-v2' with the design that was replaced.
 * The live page keeps its slug and now carries the redesign. Add this page's slug to the header/footer script list (done) and run header-footer-local.php once to attach header/footer.
 *
 * EZ37 redesign: build the COACH CERTIFICATION landing page (v2, normal). LOCAL DEVELOPMENT ONLY.
 * Introduces Level 1 (PCCP) and Level 2 (ACCP) and links to their programme pages. Content: bin/lib/ezcc-lib.php.
 *
 *   ddev exec wp --path=/var/www/html/wordpress eval-file /var/www/html/bin/coach-certification-old-local.php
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

$page = get_page_by_path( 'coach-certification-old-v2', OBJECT, 'page' );
if ( ! $page ) {
	$id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'private', 'post_title' => 'Coach Certification (old design)', 'post_name' => 'coach-certification-old-v2' ), true );
	if ( is_wp_error( $id ) ) {
		WP_CLI::error( $id->get_error_message() );
	}
	update_post_meta( $id, '_wp_page_template', 'elementor_header_footer' );
	$page = get_post( $id );
}

require_once __DIR__ . '/lib/ezh-lib.php';
require_once __DIR__ . '/lib/ezcc-lib.php';

$d    = ezcc_data();
$abt  = ezh_media_dir( 'about', '_ez37_about' );
$acc  = ezh_media_dir( 'accreditation', '_ez37_acc' );
$hero = $abt['accp-conversation'] ?? '';

$sections   = array();
$sections[] = ezh_banner_hero( 'Coach Certification', $d['banner_lead'], array(), $hero, 'Coaches in conversation', array( array( 'Solutions', ezh_url( 'solutions' ) ), 'Coach Certification' ), true );
foreach ( ezcc_sections( $abt, $acc ) as $sec ) {
	$sections[] = ezh_section( $sec[0], $sec[1] );
}
ezh_save_page( $page->ID, $sections, array( 'ez37-redesign.css', 'ez37-home.css', 'ez37-programme.css', 'ez37-bhero.css', 'ez37-leadership.css', 'ez37-components.css', 'ez37-oto.css' ) );

WP_CLI::success( 'Coach Certification v2 built: ' . get_permalink( $page->ID ) );
