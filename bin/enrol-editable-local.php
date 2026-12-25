<?php
/**
 * EZ37 redesign — build the ENROL pages (editable, native Elementor widgets), one per programme. LOCAL DEVELOPMENT ONLY.
 *
 * Everything around the form (banner, heading, lead, step pills, "how enrolment works" list, help line) is a normal
 * Elementor container/heading/text widget. The FORM is the payment plugin's [ez37_checkout offering="key"] shortcode:
 * its fields, validation, price and Stripe session come from ez37-payments/config/offerings.php on the server, so the
 * browser can never change what is asked or charged. To add a programme: add its entry to offerings.php, add a row to
 * $enrol below, run this script, then edit the page in Elementor.
 *
 * Creates private pages enrol-<key>-editable-v2. The live /checkout/?offering=<key> pages are untouched (A/B).
 *
 *   ddev exec wp --path=/var/www/html/wordpress eval-file /var/www/html/bin/enrol-editable-local.php
 *   (one page only)  ddev exec "ONLY_SLUGS=pccp wp --path=/var/www/html/wordpress eval-file /var/www/html/bin/enrol-editable-local.php"
 *
 * Run header-footer-local.php first (it shows the new header and footer on the pages).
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

$contact    = ezh_url( 'contact-us' );
$lead_photo = ( ezh_media_dir( 'case', '_ez37_case' )['case-study-meeting'] ?? '' );
$only       = array_filter( array_map( 'trim', explode( ',', (string) getenv( 'ONLY_SLUGS' ) ) ) );

// Enrolment pages shown in the "flat" style (square form borders; the steps are plain text links, no pills). Add a key here to switch another programme over.
$flat = array( 'coaching-skills' );

$steps3 = array( 'Your details', 'Secure payment', 'Confirmation' );
$steps2 = array( 'Your details', 'Confirmation' );

$aside_full = array(
	array( 'Complete the enrolment form', 'Your professional details and coaching background for the programme cohort.' ),
	array( 'Review and accept the Enrolment Agreement', 'Open the agreement, read it in full and accept it. Payment cannot start until it is accepted.' ),
	array( 'Pay securely on Stripe', 'Your card details go to Stripe, never to us.' ),
	array( 'Get your confirmation', 'An email with your receipt and your programme material.' ),
);
$aside_short = array(
	array( 'Complete the enrolment form', 'Your contact details and why you are taking the course.' ),
	array( 'Pay securely on Stripe', 'Your card details go to Stripe, never to us.' ),
	array( 'Get your confirmation', 'An email with your receipt and your programme material.' ),
);
$aside_peer = array(
	array( 'Complete the enrolment form', 'Your contact details and your coaching hours.' ),
	array( 'Accept the Peer-to-Peer Agreement', 'Open the agreement, read it in full and accept it. Payment cannot start until it is accepted.' ),
	array( 'Get your list of participants', 'We email you the link to the participant list so you can choose your peer coach.' ),
);

// key => page title, banner title, crumb name, programme page slug, heading, lead, steps, aside list.
$enrol = array(
	'pccp'            => array( 'Enrol PCCP', 'Professional Coach Certification Programme (PCCP)', 'PCCP', 'pccp-editable', 'Enrol in the <span class="ez37-hl">PCCP</span>', 'Complete your enrolment details for the Professional Coach Certification Programme, read and accept the Enrolment Agreement, then pay securely with Stripe.', $steps3, $aside_full, 'PCCP' ),
	'accp'            => array( 'Enrol ACCP', 'Advanced Coach Certification Programme (ACCP)', 'ACCP', 'accp-editable', 'Enrol in the <span class="ez37-hl">ACCP</span>', 'Complete your enrolment details for the Advanced Coach Certification Programme, read and accept the Enrolment Agreement, then pay securely with Stripe.', $steps3, $aside_full, 'ACCP' ),
	'amcmp'           => array( 'Enrol AAMC', 'Advanced Mentor Coaching Mastery Program (AAMC)', 'AAMC', 'advanced-mastery-editable', 'Enrol in the <span class="ez37-hl">AAMC</span>', 'Complete your enrolment details for the Advanced Mentor Coaching Mastery Program, then pay securely with Stripe.', $steps2, $aside_short, 'AAMC' ),
	'mcs'             => array( 'Enrol MCS', 'Mentor Coach Specialization (MCS) Training', 'MCS Training', 'mcs-editable', 'Enrol in <span class="ez37-hl">MCS Training</span>', 'Complete your enrolment details for the Mentor Coach Specialization (MCS) Training, then pay securely with Stripe.', $steps2, $aside_short, 'MCS Training' ),
	'coaching-skills' => array( 'Enrol Coaching Skills', 'Coaching Skills for Leaders and Managers', 'Coaching Skills', 'coaching-skills-training-editable', 'Enrol in <span class="ez37-hl">Coaching Skills Training</span>', 'Complete your enrolment details for the Coaching Skills for Leaders and Managers course, then pay securely with Stripe.', $steps2, $aside_short, 'Coaching Skills' ),
	'mentor-coaching' => array( 'Enrol Mentor Coaching', 'Mentor Coaching', 'Mentor Coaching', 'mentor-coaching-editable', 'Enrol in <span class="ez37-hl">Mentor Coaching</span>', 'Complete your details and we will email you the next steps. There is nothing to pay at this stage.', $steps2, $aside_short, 'Mentor Coaching' ),
	'peer-to-peer'    => array( 'Enrol Peer to Peer', 'EZ Peer to Peer Coaching', 'Peer to Peer', 'peer-to-peer-coaching-editable', 'Register for <span class="ez37-hl">Peer to Peer Coaching</span>', 'Free for EZ Coaching alumni. Complete your details and accept the Peer-to-Peer Agreement. There is nothing to pay.', $steps2, $aside_peer, 'Peer to Peer' ),
);

foreach ( $enrol as $key => $d ) {
	if ( $only && ! in_array( $key, $only, true ) ) {
		continue;
	}
	list( $ptitle, $btitle, $cname, $pslug, $head, $lead, $steps, $aside, $short ) = $d;

	$full = 'enrol-' . $key . '-editable-v2';
	$page = get_page_by_path( $full, OBJECT, 'page' );
	if ( ! $page ) {
		$id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'private', 'post_title' => $ptitle . ' (editable)', 'post_name' => $full ), true );
		if ( is_wp_error( $id ) ) {
			WP_CLI::warning( $id->get_error_message() );
			continue;
		}
		update_post_meta( $id, '_wp_page_template', 'elementor_header_footer' );
		$page = get_post( $id );
	}

	$is_flat = true; // every enrolment page uses the flat style now

	// Steps: first is "current", the rest are upcoming. Flat style = plain text; the first step is a link down to the form.
	$pills = array();
	foreach ( $steps as $i => $label ) {
		if ( $is_flat ) {
			$txt     = '<b>' . ( $i + 1 ) . '</b>' . esc_html( $label );
			$pills[] = ezn_text( '<p>' . ( 0 === $i ? '<a href="#ezen-form">' . $txt . '</a>' : '<span>' . $txt . '</span>' ) . '</p>', 'ezen-steps__txt' . ( 0 === $i ? ' is-current' : '' ) );
			continue;
		}
		$pills[] = ezn_con(
			array(
				ezn_text( '<p>' . ( $i + 1 ) . '</p>', 'ezen-steps__dot' ),
				ezn_text( '<p>' . esc_html( $label ) . '</p>', 'ezen-steps__label' ),
			),
			'ezen-steps__item' . ( 0 === $i ? ' is-current' : '' ),
			array( 'flex_direction' => 'row' )
		);
	}

	$list = '<ol class="ezen__list">';
	foreach ( $aside as $a ) {
		$list .= '<li><b>' . esc_html( $a[0] ) . '</b><span>' . esc_html( $a[1] ) . '</span></li>';
	}
	$list .= '</ol>';

	/* 25 Dec 2026: MCS and AAMC follow the "Enrolment form" page design (navy hero, tabs, full-width grouped form, help band).
	   The form is still the payment plugin's pay-now form: it ends at Stripe exactly as before. */
	if ( in_array( $key, array( 'mcs', 'amcmp', 'mentor-coaching' ), true ) ) {
		$hero = ezn_section(
			'ezbc-hero ezbc-hero--plain',
			ezn_h2n( '<span class="ezs-navflat" hidden></span><div class="ezbc-wrap ezbc-hero__grid"><div class="ezbc-hero__text"><h1>Enrol in ' . esc_html( $cname ) . '</h1><p>' . esc_html( $lead ) . '</p></div></div>' )
		);
		$tabs = ezn_section( 'ezen ezen--flat ezen-tabs', array( ezn_con( array( ezn_con( $pills, 'ezen-steps ezen-steps--two ezen-steps--flat', array( 'flex_direction' => 'row' ) ) ), 'ezen__hero' ) ) );
		$form = array(
			'id'       => substr( md5( 'ezef-form-' . $key ), 0, 7 ),
			'elType'   => 'container',
			'isInner'  => false,
			'settings' => array( 'content_width' => 'full', 'flex_direction' => 'column', 'css_classes' => 'ezef' ),
			'elements' => array(
				array(
					'id'         => substr( md5( 'ezef-sc-' . $key ), 0, 7 ),
					'elType'     => 'widget',
					'widgetType' => 'shortcode',
					'settings'   => array( 'shortcode' => '[ez37_checkout offering="' . $key . '"]', '_css_classes' => 'ezbc-wrap', '_element_id' => 'ezen-form' ),
					'elements'   => array(),
				),
			),
		);
		$help = ezn_section(
			'ezpg-help',
			ezn_h2n( '<div class="ezpg-inner"><div class="ezpg-help__in"><p>Questions before you enrol?</p><a class="ez37-btn" href="' . esc_url( ezh_calendly_url() ) . '" target="_blank" rel="noopener">Book a free one-hour call</a></div></div>' )
		);
		ezn_save_page( $page->ID, array( $hero, $tabs, $form, $help ), 'enrol' );
		WP_CLI::success( "Enrol ($key) built in the Enrolment form design: " . get_permalink( $page->ID ) );
		continue;
	}

	$sections   = array();
	$sections[] = ezn_section_bhero( $btitle, $lead_photo, 'Coaches in a certification session', array( array( $cname, ezh_url( $pslug ) ), 'Enrol' ) );
	$sections[] = ezn_section(
		'ezen' . ( $is_flat ? ' ezen--flat' : '' ),
		array(
			ezn_con(
				array(
					ezn_heading( $head, 'h2', 'ezen__h ezn-t' ),
					ezn_text( '<p>' . esc_html( $lead ) . '</p>', 'ezen__lead' ),
					ezn_con( $pills, 'ezen-steps' . ( 2 === count( $steps ) ? ' ezen-steps--two' : '' ) . ( $is_flat ? ' ezen-steps--flat' : '' ), $is_flat ? array( 'flex_direction' => 'row' ) : array() ),
				),
				'ezen__hero'
			),
		)
	);
	$sections[] = ezn_con(
		array(
			ezn_con(
				array(
					ezn_heading( 'How ' . $short . ' enrolment works', 'h3' ),
					ezn_text( $list, 'ezen__steps-text' ),
					ezn_text( '<p>Need help or an invoice for your organisation? <a href="' . esc_url( $contact ) . '">Contact us</a>.</p>', 'ezen__help' ),
				),
				'ezen__aside'
			),
			ezn_widget( 'shortcode', array( 'shortcode' => '[ez37_checkout offering="' . $key . '"]', '_css_classes' => 'ezen__card', '_element_id' => 'ezen-form' ) ),
		),
		'ezen__grid' . ( $is_flat ? ' ezen--flat' : '' ),
		array( 'flex_direction' => 'row' )
	);

	ezn_save_page( $page->ID, $sections, 'enrol' );
	WP_CLI::success( "Enrol ($key) built: " . get_permalink( $page->ID ) );
}
