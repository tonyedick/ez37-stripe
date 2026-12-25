<?php
/**
 * EZ37 redesign, 24 Dec 2026: the three pages a customer sees after enrolling or paying, in the NEW design
 * (plain navy hero, square corners, like /enrolment-form/ and the programme pages). LOCAL DEVELOPMENT ONLY.
 *
 *   /enrolment-received/  [ez37_enrolment_received]  request sent, check your email
 *   /payment-complete/    [ez37_payment_status]      payment confirmed (or being confirmed)
 *   /payment-cancelled/   [ez37_payment_cancelled]   left Stripe without paying
 *
 * The same three pages serve every programme: the programme name, fee and wording inside the white card come from the
 * payment plugin. Replaces the pages bin/enrol-local.php used to build (that script still builds /checkout/ for the other programmes).
 *
 *   ddev exec wp --path=/var/www/html/wordpress eval-file /var/www/html/bin/enrol-status-pages-local.php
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

$tick = '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>';
$pay  = array( 1 => 'Your details', 2 => 'Payment', 3 => 'Confirmation' );

$defs = array(
	'enrolment-received' => array(
		'title'     => 'Enrolment received',
		'eyebrow'   => 'Step 2 of 3',
		'lead'      => 'We have emailed you the next steps.',
		'step'      => 2,
		'steps'     => array( 1 => 'Your details', 2 => 'We confirm your place', 3 => 'Payment' ),
		'shortcode' => '[ez37_enrolment_received]',
	),
	'payment-complete'   => array(
		'title'     => 'Thank you',
		'eyebrow'   => 'Step 3 of 3',
		'lead'      => 'Your receipt and programme material arrive by email.',
		'step'      => 3,
		'steps'     => $pay,
		'shortcode' => '[ez37_payment_status]',
	),
	'payment-cancelled'  => array(
		'title'     => 'Payment not completed',
		'eyebrow'   => 'Step 2 of 3',
		'lead'      => 'No payment was taken.',
		'step'      => 2,
		'steps'     => $pay,
		'shortcode' => '[ez37_payment_cancelled]',
	),
);

foreach ( $defs as $slug => $d ) {
	$page = get_page_by_path( $slug, OBJECT, 'page' );
	if ( ! $page && 'enrolment-received' === $slug ) {
		$new  = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Enrolment received', 'post_name' => $slug ) );
		$page = $new && ! is_wp_error( $new ) ? get_post( $new ) : null;
	}
	if ( ! $page ) {
		WP_CLI::warning( "Page /$slug/ not found. Run bin/pages-local.php first." );
		continue;
	}
	update_post_meta( $page->ID, '_wp_page_template', 'elementor_header_footer' );

	$steps = '<ol class="ezen-steps" aria-label="Progress">';
	foreach ( $d['steps'] as $n => $label ) {
		$state  = $n < $d['step'] ? ' is-done' : ( $n === $d['step'] ? ' is-current' : '' );
		$steps .= '<li class="ezen-steps__item' . $state . '"><span class="ezen-steps__dot">' . ( $n < $d['step'] ? $tick : $n ) . '</span><b>' . esc_html( $label ) . '</b></li>';
	}
	$steps .= '</ol>';

	$hero = ezn_section(
		'ezbc-hero ezbc-hero--plain',
		ezn_h2n( '<span class="ezs-navflat" hidden></span><div class="ezbc-wrap ezbc-hero__grid"><div class="ezbc-hero__text"><p class="ezbc-eyebrow">' . esc_html( $d['eyebrow'] ) . '</p><h1>' . esc_html( $d['title'] ) . '</h1><p>' . esc_html( $d['lead'] ) . '</p></div></div>' )
	);

	$body = array(
		'id'       => substr( md5( 'ezst-body-' . $slug ), 0, 7 ),
		'elType'   => 'container',
		'isInner'  => false,
		'settings' => array( 'content_width' => 'full', 'flex_direction' => 'column', 'css_classes' => 'ezst' ),
		'elements' => array(
			ezn_con( ezn_h2n( $steps ), 'ezbc-wrap' ),
			array(
				'id'         => substr( md5( 'ezst-sc-' . $slug ), 0, 7 ),
				'elType'     => 'widget',
				'widgetType' => 'shortcode',
				'settings'   => array( 'shortcode' => $d['shortcode'], '_css_classes' => 'ezbc-wrap' ),
				'elements'   => array(),
			),
		),
	);

	$help = ezn_section(
		'ezpg-help',
		ezn_h2n( '<div class="ezpg-inner"><div class="ezpg-help__in"><p>Questions about your enrolment?</p><a class="ez37-btn" href="' . esc_url( ezh_url( 'contact-us' ) ) . '">Contact us</a></div></div>' )
	);

	ezh_save_page( $page->ID, array( $hero, $body, $help ), array( 'ez37-redesign.css', 'ez37-home.css', 'ez37-enrol.css' ) );
	WP_CLI::success( "/$slug/ rebuilt in the new design (id {$page->ID})" );
}
