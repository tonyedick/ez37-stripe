<?php
/**
 * EZ37 redesign — build the PRIVACY POLICY page (v2). LOCAL DEVELOPMENT ONLY.
 *
 * The wording below is the client's policy text, dated 26 May 2022, kept as supplied. Edit the $sections array to change it.
 *
 *   ddev exec wp --path=/var/www/html/wordpress eval-file /var/www/html/bin/privacy-local.php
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

$page = get_page_by_path( 'privacy-policy-v2', OBJECT, 'page' );
if ( ! $page ) {
	WP_CLI::error( 'privacy-policy-v2 not found. Run bin/header-footer-local.php first.' );
}

require __DIR__ . '/data/privacy.php';

// Tabs use hidden radio buttons, so they work without JavaScript and by keyboard (arrow keys move between tabs).
$body  = '<div class="ezl-doc__inner ezl-tabs">';
$body .= '<input type="radio" name="ezl-tab" id="ezl-tab-privacy" class="ezl-tabs__in" checked>';
$body .= '<input type="radio" name="ezl-tab" id="ezl-tab-terms" class="ezl-tabs__in">';
$body .= '<div class="ezl-tabs__bar"><label for="ezl-tab-privacy">Privacy Policy</label><label for="ezl-tab-terms">Terms &amp; Conditions</label></div>';
$body .= '<div class="ezl-tabs__panel ezl-tabs__panel--privacy">' . $build_doc( 'Dated 26 May 2022', $sections_txt ) . '</div>';
$body .= '<div class="ezl-tabs__panel ezl-tabs__panel--terms">' . $terms_html . '</div>';
$body .= '</div>';

$imgs       = ezh_media_dir( 'about', '_ez37_about' );
$bg         = $imgs['who-we-are'] ?? ( $imgs['hero-workshop'] ?? '' ); // same banner photo as Contact Us / About, so the hero matches the other pages
$sections   = array();
$sections[] = ezh_banner_hero( 'Privacy Policy', 'How EZ37 Solutions collects, uses and protects your personal data.', array(), $bg, 'EZ37 team in conversation', 'Privacy Policy', true );
$sections[] = ezh_section( 'ezl-doc', $body );

ezh_save_page( $page->ID, $sections, array( 'ez37-redesign.css', 'ez37-home.css', 'ez37-programme.css', 'ez37-bhero.css', 'ez37-components.css', 'ez37-legal.css' ) );

WP_CLI::success( 'Privacy Policy built: ' . get_permalink( $page->ID ) );
