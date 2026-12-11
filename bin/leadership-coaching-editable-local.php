<?php
/**
 * EZ37 redesign — build the LEADERSHIP / EXECUTIVE COACHING page (editable, native Elementor widgets). LOCAL DEVELOPMENT ONLY.
 * Same look and wording as bin/leadership-coaching-local.php. Re-running this wipes manual Elementor edits on the page.
 *
 *   ddev exec wp --path=/var/www/html/wordpress eval-file /var/www/html/bin/leadership-coaching-editable-local.php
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

$full = 'leadership-executive-coaching-editable-v2';
$page = get_page_by_path( $full, OBJECT, 'page' );
if ( ! $page ) {
	$id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'private', 'post_title' => 'Leadership/Executive Coaching (editable)', 'post_name' => $full ), true );
	if ( is_wp_error( $id ) ) {
		WP_CLI::error( $id->get_error_message() );
	}
	update_post_meta( $id, '_wp_page_template', 'elementor_header_footer' );
	$page = get_post( $id );
}

$contact   = ezh_url( 'contact-us' );
$case_imgs = ezh_media_dir( 'case', '_ez37_case' );
$lead_imgs = ezh_media_dir( 'leadership', '_ez37_lead' );
$row       = array( 'flex_direction' => 'row' );

$sections   = array();
$sections[] = ezn_section_bhero( 'Leadership and Executive Coaching', $case_imgs['case-study-meeting'] ?? '', 'Executives in a coaching conversation', array( array( 'Solutions', ezh_url( 'solutions-editable' ) ), 'Leadership and Executive Coaching' ) );

/* Overview: text left, photo with ICF badge right */
$media = array();
if ( ! empty( $lead_imgs['woman-desk'] ) ) {
	$media[] = ezn_image( $lead_imgs['woman-desk'], 'An executive coaching conversation held over a video call' );
}
if ( ! empty( $lead_imgs['icf-level-1'] ) ) {
	$media[] = ezn_image( $lead_imgs['icf-level-1'], 'ICF Level 1 accredited coaching education', 'ezl-badge' );
}
$stat = function ( string $n, string $t ) {
	return ezn_con( array( ezn_text( '<p><b>' . $n . '</b></p>', 'ezn-t' ), ezn_text( '<p><span>' . $t . '</span></p>', 'ezn-t' ) ), 'ezl-stat' );
};
$sections[] = ezn_section(
	'ezl-band',
	array(
		ezn_con(
			array(
				ezn_con(
					array(
						ezn_heading( '<span class="ez37-hl">Overview</span>', 'h2', 'ezn-t' ),
						ezn_text( '<p class="ezl-band__lead">We provide individually tailored coaching solutions for high ranking executives in your organisation.</p>', 'ezn-t' ),
						ezn_text( '<p>We support your leaders to understand their current competencies, how they are perceived by others and identify and clarify goals as well as appropriate action steps to reach those goals.</p>', 'ezn-t' ),
						ezn_text( '<p>We engage a structured coaching programme that harmonises your organisation&rsquo;s overall objective with the developmental plan of your leaders being coached. Entrepreneurs and individuals interested in coaching can also take advantage of our one-to-one coaching programme. Our faculty comprise ICF credentialed coaches and we currently undertake this programme for a number of organisations.</p>', 'ezn-t' ),
						ezn_con(
							array(
								$stat( '86%', 'of organisations saw an ROI on their coaching engagements' ),
								$stat( '96%', 'of those with an Executive Coach would repeat the process' ),
							),
							'ezl-stats',
							$row
						),
						ezn_text( '<p class="ezl-source">Source: International Coaching Federation (ICF)</p>', 'ezn-t' ),
					),
					'ezl-band__text'
				),
				ezn_con( $media, 'ezl-band__media' ),
			),
			'ezl-band__grid',
			$row
		),
	)
);

/* Who is this programme for + cost: same layout as the "Fee and Enrolment" section (list left, cost card right) */
$who = '';
foreach ( array( 'Business Executives', 'Business Leaders', 'Managers', 'C-Suites', 'Entrepreneurs' ) as $w ) {
	$who .= '<li>' . ezh_i( 'check' ) . '<span class="ezx-list__t">' . esc_html( $w ) . '</span></li>';
}
$sections[] = ezn_section(
	'ezpg-fee',
	array(
		ezn_con(
			array(
				ezn_con(
					array(
						ezn_heading( 'Who is this <span class="ez37-hl">Programme For?</span>', 'h2' ),
						ezn_con( array( ezn_text( '<ul class="ezx-list">' . $who . '</ul>', 'ezpg-rich' ) ), 'ezpg-fee__block ezl-who' ),
					),
					'ezpg-fee__text'
				),
				ezn_con(
					array(
						ezn_text( '<p>Cost</p>', 'ezpg-fee__label' ),
						ezn_text( '<p>$250</p>', 'ezpg-fee__price' ),
						ezn_text( '<p>per session</p>', 'ezpg-fee__name' ),
						ezn_text( '<p class="ezl-note">Online enrolment is not open yet. Please <a href="' . esc_url( $contact ) . '">contact us</a> to register your interest.</p>', 'ezn-t' ),
					),
					'ezpg-fee__card'
				),
			),
			'ezpg-fee__grid',
			$row
		),
	)
);

ezn_save_page( $page->ID, $sections, 'leadership' );

WP_CLI::success( 'Leadership/Executive Coaching (editable) built: ' . get_permalink( $page->ID ) );
