<?php
/**
 * EZ37 redesign: build the ASSESSMENTS page (editable, native Elementor). LOCAL DEVELOPMENT ONLY.
 * Same content/components as bin/assessments-local.php. WARNING: re-running wipes manual Elementor edits on this page.
 *
 *   ddev exec wp --path=/var/www/html/wordpress eval-file /var/www/html/bin/assessments-editable-local.php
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
require_once __DIR__ . '/lib/ezm-lib.php';
require_once __DIR__ . '/lib/ezo-lib.php';
require_once __DIR__ . '/lib/ezhr-lib.php';
require_once __DIR__ . '/lib/ezas-lib.php';

$full = 'assessments-editable-v2';
$page = get_page_by_path( $full, OBJECT, 'page' );
if ( ! $page ) {
	$id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'private', 'post_title' => 'Assessments (editable)', 'post_name' => $full ), true );
	if ( is_wp_error( $id ) ) {
		WP_CLI::error( $id->get_error_message() );
	}
	update_post_meta( $id, '_wp_page_template', 'elementor_header_footer' );
	$page = get_post( $id );
}

$d       = ezas_data();
$contact = ezh_url( 'contact-us' );
$sol     = ezh_media_dir( 'solutions', '_ez37_solutions' );
$row     = array( 'flex_direction' => 'row' );

$bold = static function ( string $t ): string {
	$p = strpos( $t, ':' );
	return false === $p ? esc_html( $t ) : '<strong>' . esc_html( substr( $t, 0, $p + 1 ) ) . '</strong>' . esc_html( substr( $t, $p + 1 ) );
};
$ticks = static function ( array $items ) use ( $bold ): string {
	$o = '<ul class="ezx-list">';
	foreach ( $items as $t ) {
		$o .= '<li>' . ezh_i( 'check' ) . '<span class="ezx-list__t">' . $bold( $t ) . '</span></li>';
	}
	return $o . '</ul>';
};

$sections   = array();
$sections[] = ezn_section_bhero( 'Assessments', $sol['assessments-hero'] ?? ( $sol['solutions-hero'] ?? '' ), 'Colleagues reviewing an assessment report together', array( array( 'Solutions', ezh_url( 'solutions-editable' ) ), 'Assessments' ), $d['banner_lead'] );
$sections[] = ezhr_class( ezhr_class( ezo_native_section( $d['intro'] ), 'ezas-two' ), 'ezhr-plain' );

$left = array();
foreach ( array( '360', 'disc', 'wave', 'mercer' ) as $k ) {
	$b     = $d[ $k ];
	$paras = '';
	foreach ( (array) ( $b['text'] ?? array( $b['lead'] ?? '' ) ) as $t ) {
		$paras .= '<p>' . str_replace( '%CONTACT%', esc_url( $contact ), $t ) . '</p>';
	}
	$kids   = array();
	if ( 'disc' !== $k && 'mercer' !== $k ) { // Development / Selection shown once per group
		$kids[] = ezn_text( '<p>' . esc_html( $b['eyebrow'] ) . '</p>', 'ezpg-eyebrow' );
	}
	$kids[] = ezn_heading( $b['title'], 'h2', 'ezn-t' );
	$kids[] = ezn_text( $paras, 'ezpg-rich' );
	$left[] = ezn_con(
		$kids,
		'ezpg-fee__block ezas-block'
	);
}
$card = ezn_con(
	array(
		ezn_heading( esc_html( $d['360']['list_in'] ), 'h3', 'ezn-t' ),
		ezn_text( $ticks( $d['360']['list'] ), 'ezpg-rich' ),
		ezn_con( array(), 'ezas-card__sep' ),
		ezn_heading( esc_html( $d['mercer']['list_in'] ), 'h3', 'ezn-t' ),
		ezn_text( $ticks( $d['mercer']['list'] ), 'ezpg-rich' ),
	),
	'ezpg-fee__card ezas-card'
);
$left[] = ezn_button( $d['cta'] . ' →', $contact, 'ez37-btn', false, 'ez37-btn--lg ezas-btn' ); // button sits at the end of the left column
$sections[] = ezn_section( 'ezpg-fee ezhr-plain ezas-fee', array( ezn_con( array( ezn_con( $left, 'ezpg-fee__text' ), $card ), 'ezpg-fee__grid', $row ) ) );

ezn_save_page( $page->ID, $sections, 'hr' );
WP_CLI::success( 'Assessments (editable) built: ' . get_permalink( $page->ID ) );
