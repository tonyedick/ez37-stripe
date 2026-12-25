<?php
/**
 * EZ37 redesign — build the PRIVACY POLICY (editable) page. LOCAL DEVELOPMENT ONLY.
 *
 * Same wording as bin/privacy-local.php (shared in bin/data/privacy.php), with the Solutions-style navy hero, and every
 * heading, paragraph and list made of native Elementor widgets. The two tab names are native text widgets too.
 *
 * Run from the project root (after header-footer-local.php):
 *   ddev exec wp --path=/var/www/html/wordpress eval-file /var/www/html/bin/privacy-editable-local.php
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

$page = get_page_by_path( 'privacy-policy-editable-v2', OBJECT, 'page' );
if ( ! $page ) {
	$new = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'private', 'post_title' => 'Privacy Policy (editable)', 'post_name' => 'privacy-policy-editable-v2' ) );
	if ( is_wp_error( $new ) || ! $new ) {
		WP_CLI::error( 'Could not create the page privacy-policy-editable-v2.' );
	}
	$page = get_post( $new );
}

require_once __DIR__ . '/lib/ezh-lib.php';
require_once __DIR__ . '/lib/ezn-lib.php';
require __DIR__ . '/data/privacy.php';

$hero = ezn_section(
	'ezbc-hero ezbc-hero--plain',
	ezn_h2n( '<span class="ezs-navflat" hidden></span><div class="ezbc-wrap ezbc-hero__grid"><div class="ezbc-hero__text"><p class="ezbc-eyebrow">Legal</p><h1>Privacy Policy</h1><p>How EZ37 Solutions collects, uses and protects your personal data.</p></div></div>' )
);

// Tabs: two native text widgets (edit the words in Elementor). assets/legaltabs.js switches the panels.
$tabs = ezn_con(
	array(
		ezn_text( '<p>Privacy Policy</p>', 'ezl-tab ezl-tab--privacy is-active' ),
		ezn_text( '<p>Terms &amp; Conditions</p>', 'ezl-tab ezl-tab--terms' ),
	),
	'ezl-tabs__bar'
);

$doc = ezn_con(
	array(
		$tabs,
		ezn_con( ezn_h2n( $build_doc( 'Dated 26 May 2022', $sections_txt ) ), 'ezl-pane ezl-pane--privacy' ),
		ezn_con( ezn_h2n( $terms_html ), 'ezl-pane ezl-pane--terms' ),
	),
	'ezh-sec ezl-doc ezl-doc--native'
);

ezn_save_page( $page->ID, array( $hero, $doc ), 'privacy' );

WP_CLI::success( 'Privacy Policy (editable) built: ' . get_permalink( $page->ID ) );
