<?php
/**
 * EZ37 redesign, 23 Dec 2026: builds the new ENROLMENT FORM page (/enrolment-form/). LOCAL DEVELOPMENT ONLY.
 *
 * One page for every programme that is "request first" (PCCP, ACCP): /enrolment-form/?offering=pccp&paying=self
 *   - navy hero ("I am paying for myself" shows when ?paying=self), the form from the plugin ([ez37_checkout]), pale "Questions before you enrol?" band.
 *   - The form only REQUESTS a place. Nothing is charged: EZ37 checks the entry requirements, confirms the place, then sends the payment link.
 * The form itself (fields, groups, conditional referral questions) comes from ez37-payments/config/offerings.php.
 *
 *   ddev exec wp --path=/var/www/html/wordpress eval-file /var/www/html/bin/enrolment-form-local.php
 * Then re-run bin/header-footer-local.php (so the page gets the header and footer) and bin/enrol-local.php.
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

$slug = 'enrolment-form';
$page = get_page_by_path( $slug, OBJECT, 'page' );
if ( ! $page ) {
	$id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Enrolment form', 'post_name' => $slug ), true );
	if ( is_wp_error( $id ) ) {
		WP_CLI::error( $id->get_error_message() );
	}
	update_post_meta( $id, '_wp_page_template', 'elementor_header_footer' );
	$page = get_post( $id );
}
wp_update_post( array( 'ID' => $page->ID, 'post_title' => 'Enrolment form', 'post_status' => 'publish' ) );

$hero = ezn_section(
	'ezbc-hero ezbc-hero--plain',
	ezn_h2n( '<span class="ezs-navflat" hidden></span><div class="ezbc-wrap ezbc-hero__grid"><div class="ezbc-hero__text"><p class="ezbc-eyebrow" id="ezef-eyebrow" hidden></p><h1>Enrolment form</h1><p>We will check your details and confirm your place before you pay.</p></div></div>'
	. '<script>(function(){var e=document.getElementById("ezef-eyebrow");if(!e)return;if(new URLSearchParams(location.search).get("paying")==="self"){e.textContent="I am paying for myself";e.hidden=false;}})();</script>' )
);

$form = array(
	'id'       => substr( md5( 'ezef-form' ), 0, 7 ),
	'elType'   => 'container',
	'isInner'  => false,
	'settings' => array( 'content_width' => 'full', 'flex_direction' => 'column', 'css_classes' => 'ezef' ),
	'elements' => array(
		array(
			'id'         => substr( md5( 'ezef-sc' ), 0, 7 ),
			'elType'     => 'widget',
			'widgetType' => 'shortcode',
			'settings'   => array( 'shortcode' => '[ez37_checkout]', '_css_classes' => 'ezbc-wrap', '_element_id' => 'ezen-form' ),
			'elements'   => array(),
		),
	),
);

$help = ezn_section(
	'ezpg-help',
	ezn_h2n( '<div class="ezpg-inner"><div class="ezpg-help__in"><p>Questions before you enrol?</p><a class="ez37-btn" href="' . esc_url( ezh_calendly_url() ) . '" target="_blank" rel="noopener">Book a free one-hour call</a></div></div>' )
);

ezh_save_page( $page->ID, array( $hero, $form, $help ), array( 'ez37-redesign.css', 'ez37-home.css' ) );
WP_CLI::success( '/enrolment-form/ built (id ' . $page->ID . '): ' . get_permalink( $page->ID ) . '?offering=pccp&paying=self' );
