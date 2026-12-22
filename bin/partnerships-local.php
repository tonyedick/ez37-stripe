<?php
/**
 * EZ37 redesign — build the PARTNERSHIPS page (v2): Industry / Operational tabs. LOCAL DEVELOPMENT ONLY.
 * The mega menu links open it with #industry-partnerships or #operational-partnerships (pure CSS, no JavaScript).
 * Wording: bin/data/partners.php. Optional logos: design/partners/.
 *
 *   ddev exec wp --path=/var/www/html/wordpress eval-file /var/www/html/bin/partnerships-local.php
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
require __DIR__ . '/data/partners.php';

$page = get_page_by_path( 'partnerships-v2', OBJECT, 'page' );
if ( ! $page ) {
	WP_CLI::error( 'partnerships-v2 not found. Run bin/header-footer-local.php first.' );
}

$img_sol = ezh_media_dir( 'solutions', '_ez37_solutions' );
$big     = $img_sol['solutions-hero'] ?? '';
$logos   = glob( dirname( __DIR__ ) . '/design/partners/*.{png,jpg}', GLOB_BRACE ) ? ezh_media_dir( 'partners', '_ez37_partners' ) : array();

$keys   = array_keys( $ez37_partner_tabs );
$anchor = '';
$bar    = '';
$panels = '';
foreach ( $ez37_partner_tabs as $key => $tab ) {
	$short   = strtok( $key, '-' ); // industry | operational
	$anchor .= '<span class="ezp-anchor" id="' . esc_attr( $key ) . '"></span>';
	$bar    .= '<a class="ezp-tab ezp-tab--' . esc_attr( $short ) . '" href="#' . esc_attr( $key ) . '">' . esc_html( $tab['label'] ) . '</a>';
	$items   = '';
	foreach ( $tab['items'] as $it ) {
		$items .= '<li class="ezp-item"><a class="ezp-item__name" href="' . esc_url( $it[1] ) . '" target="_blank" rel="noopener">' . esc_html( $it[0] ) . '</a><p class="ezp-item__desc">' . esc_html( $it[2] ) . '</p></li>';
	}
	$lg = '';
	foreach ( $tab['logos'] as $l ) {
		$lg .= '<div class="ezp-logo">' . ( ! empty( $logos[ $l[1] ] ) ? '<img src="' . esc_url( $logos[ $l[1] ] ) . '" alt="' . esc_attr( $l[0] ) . '" loading="lazy">' : esc_html( $l[0] ) ) . '</div>';
	}
	$panels .= '<div class="ezp-panel ezp-panel--' . esc_attr( $short ) . '"><h2>' . $tab['h2'] . '</h2><p class="ezp-lead">' . esc_html( $tab['intro'] ) . '</p><ul class="ezp-list">' . $items . '</ul>' . ( $lg ? '<div class="ezp-logos">' . $lg . '</div>' : '' ) . '</div>';
}

$body = '<div class="ezp__inner ezp-tabs">' . $anchor . '<div class="ezp-tabs__bar">' . $bar . '</div>' . $panels . '</div>';

$sections   = array();
$sections[] = ezh_banner_hero( 'Partnerships', $ez37_partner_lead, array(), $big, 'Smiling EZ37 clients and business professionals', 'Partnerships', true );
$sections[] = ezh_section( 'ezp', $body );

ezh_save_page( $page->ID, $sections, array( 'ez37-redesign.css', 'ez37-home.css', 'ez37-programme.css', 'ez37-bhero.css', 'ez37-components.css', 'ez37-partners.css' ) );

WP_CLI::success( 'Partnerships built: ' . get_permalink( $page->ID ) );
