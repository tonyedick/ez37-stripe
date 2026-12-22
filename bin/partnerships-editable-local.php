<?php
/**
 * EZ37 redesign — build the PARTNERSHIPS (editable) page. LOCAL DEVELOPMENT ONLY.
 * Same content and look as bin/partnerships-local.php (left untouched), made of native Elementor widgets.
 * Two tabs (Industry / Operational); each partner is a small container (name link + description) that can be duplicated.
 * The tab containers have IDs industry-partnerships / operational-partnerships so menu links can open them.
 *
 *   ddev exec wp --path=/var/www/html/wordpress eval-file /var/www/html/bin/partnerships-editable-local.php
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

WP_CLI::error( 'Retired 22 Dec 2026: the Partnerships page is now built by service-pages(-editable)-local.php (old design kept as partnerships-old-v2).' );
require_once __DIR__ . '/lib/ezh-lib.php';
require_once __DIR__ . '/lib/ezn-lib.php';
require __DIR__ . '/data/partners.php';

$page = get_page_by_path( 'partnerships-editable-v2', OBJECT, 'page' );
if ( ! $page ) {
	$new = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'private', 'post_title' => 'Partnerships (editable)', 'post_name' => 'partnerships-editable-v2' ) );
	if ( is_wp_error( $new ) || ! $new ) {
		WP_CLI::error( 'Could not create the page partnerships-editable-v2.' );
	}
	update_post_meta( $new, '_wp_page_template', 'elementor_header_footer' );
	$page = get_post( $new );
}

$img_sol = ezh_media_dir( 'solutions', '_ez37_solutions' );
$big     = $img_sol['solutions-hero'] ?? '';
$logos   = glob( dirname( __DIR__ ) . '/design/partners/*.{png,jpg}', GLOB_BRACE ) ? ezh_media_dir( 'partners', '_ez37_partners' ) : array();

$tabs   = array();
$panels = array();
$first  = true;
foreach ( $ez37_partner_tabs as $key => $tab ) {
	$on     = $first ? ' is-on' : '';
	$tabs[] = ezn_con( array( ezn_heading( '<b>' . esc_html( $tab['label'] ) . '</b>', 'div' ) ), 'ezpt__tab' . $on );

	$kids   = array(
		ezn_heading( $tab['h2'], 'h2', 'ezp-h ezn-t' ),
		ezn_text( '<p>' . esc_html( $tab['intro'] ) . '</p>', 'ezp-lead ezn-t' ),
	);
	foreach ( $tab['items'] as $it ) {
		$name = ezn_heading( $it[0], 'div', 'ezp-item__name ezn-t', $it[1] );
		$name['settings']['link']['is_external'] = 'on';
		$kids[] = ezn_con( array( $name, ezn_text( '<p>' . esc_html( $it[2] ) . '</p>', 'ezp-item__desc ezn-t' ) ), 'ezp-item' );
	}
	if ( $tab['logos'] ) {
		$lg = array();
		foreach ( $tab['logos'] as $l ) {
			$lg[] = ezn_con( array( ! empty( $logos[ $l[1] ] ) ? ezn_image( $logos[ $l[1] ], $l[0] ) : ezn_heading( $l[0], 'div', 'ezp-logo__name ezn-t' ) ), 'ezp-logo' );
		}
		$kids[] = ezn_con( $lg, 'ezp-logos', array( 'flex_direction' => 'row' ) );
	}
	$panels[] = ezn_con( $kids, 'ezpt__panel ezp-panel' . $on, array( '_element_id' => $key ) );
	$first    = false;
}

$sections   = array();
$sections[] = ezn_section_bhero( 'Partnerships', $big, 'Smiling EZ37 clients and business professionals', 'Partnerships', $ez37_partner_lead );
$sections[] = ezn_section(
	'ezp-sec',
	array(
		ezn_con(
			array(
				ezn_con(
					array(
						ezn_con( $tabs, 'ezpt__tabs', array( 'flex_direction' => 'row' ) ),
						ezn_con( $panels, 'ezpt__panels' ),
					),
					'ezpt ezp-tabs'
				),
			),
			'ezp-wrap'
		),
	)
);

ezn_save_page( $page->ID, $sections, 'partners' );

WP_CLI::success( 'Partnerships (editable) built: ' . get_permalink( $page->ID ) );
