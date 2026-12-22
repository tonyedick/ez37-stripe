<?php
/**
 * EZ37 redesign — build the EZ PEER TO PEER COACHING page (editable, native Elementor widgets). LOCAL DEVELOPMENT ONLY.
 *
 * A free programme for EZ Coaching alumni. The page only links to /checkout/?offering=peer-to-peer (the offering is
 * marked "free" in ez37-payments/config/offerings.php), so there is no price and nothing is charged.
 * Same look as bin/peer-local.php, but every block is a normal Elementor container, heading, text, image, video or button.
 *
 *   ddev exec wp --path=/var/www/html/wordpress eval-file /var/www/html/bin/peer-editable-local.php
 *
 * Run header-footer-local.php first (it shows the new header and footer on the page).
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
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

$full = 'peer-to-peer-coaching-editable-v2';
$page = get_page_by_path( $full, OBJECT, 'page' );
if ( ! $page ) {
	$id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'private', 'post_title' => 'Peer to Peer Coaching (editable)', 'post_name' => $full ), true );
	if ( is_wp_error( $id ) ) {
		WP_CLI::error( $id->get_error_message() );
	}
	update_post_meta( $id, '_wp_page_template', 'elementor_header_footer' );
	$page = get_post( $id );
}

/* Welcome video: upload once (shared with the normal page through the same meta key). */
$video_url = '';
$video_id  = 0;
$vfile     = dirname( __DIR__ ) . '/design/peer/welcome.mp4';
if ( file_exists( $vfile ) ) {
	$ids = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'meta_key' => '_ez37_peer', 'meta_value' => 'welcome.mp4', 'fields' => 'ids', 'posts_per_page' => 1 ) );
	if ( $ids ) {
		$video_id = (int) $ids[0];
	} else {
		$tmp      = wp_tempnam( 'welcome.mp4' );
		copy( $vfile, $tmp );
		$video_id = media_handle_sideload( array( 'name' => 'ez-peer-to-peer-welcome.mp4', 'tmp_name' => $tmp ), 0, 'EZ Peer to Peer welcome video' );
		if ( is_wp_error( $video_id ) ) {
			WP_CLI::warning( 'Video upload failed: ' . $video_id->get_error_message() );
			$video_id = 0;
		} else {
			update_post_meta( $video_id, '_ez37_peer', 'welcome.mp4' );
		}
	}
	$video_url = $video_id ? (string) wp_get_attachment_url( $video_id ) : '';
}

$img      = ezh_media_dir( 'peer', '_ez37_peer_img' );
$register = home_url( '/checkout/?offering=peer-to-peer' ); // our own registration form (ez37-payments, free offering)
$sections = array();

/* 1. Banner */
$sections[] = ezn_section( 'ezbc-hero', array( ezn_widget( 'html', array( 'html' =>
	'<span class="ezs-navflat" hidden></span><div class="ezbc-wrap ezbc-hero__grid"><div class="ezbc-hero__text"><p class="ezbc-eyebrow">Peer to Peer</p><h1>EZ Peer to Peer Coaching</h1><p>Free for EZ Coaching alumni: coach and be coached by fellow certified coaches to build your ICF coaching hours.</p>'
		. '<a class="ez37-btn" href="' . esc_url( $register ) . '">Register</a></div>'
		. '<div class="ezbc-ph" role="img" aria-label="Photo to be added"><span>Photo</span></div></div>' ) ) ) );

/* 2. Intro: text and button on the left, welcome video on the right */
$media = array();
if ( $video_url ) {
	$media[] = ezn_widget(
		'video',
		array(
			'video_type'         => 'hosted',
			'hosted_url'         => array( 'url' => $video_url, 'id' => $video_id ),
			'controls'           => 'yes',
			'show_image_overlay' => '',
			'_css_classes'       => 'ezpe-video',
		)
	);
}
$sections[] = ezn_section(
	'ezpe-intro',
	array(
		ezn_con(
			array(
				ezn_con(
					array(
						ezn_heading( 'Welcome to the EZ Coaching <span class="ez37-hl">Peer to Peer Programme</span>', 'h2' ),
						ezn_text( '<p>As an ICF Accredited Coach Education Provider we appreciate that coaches may require support to accumulate qualification practice coaching hours towards an ICF credential. Whether your goal is ACC, PCC or MCC, EZ Coaching Peer to Peer gives you access to a network of certified and credential coaches.</p>' ),
						ezn_con(
							array(
								ezn_button( 'Register', $register, 'ez37-btn ez37-btn--lg', false, 'ezn-arrowbtn' ),
								ezn_text( '<p>Free of charge. No payment is taken.</p>', 'ezpe-cta__note' ),
							),
							'ezpe-cta',
							array( 'flex_direction' => 'row' )
						),
					),
					'ezpe-intro__text'
				),
				ezn_con( $media, 'ezpe-intro__media' ),
			),
			'ezpe-intro__grid',
			array( 'flex_direction' => 'row' )
		),
	)
);

/* 3. Quote band */
$sections[] = ezn_section_quote( 'Typically, the more experienced the coach, the higher the reported average fee per one-hour coaching session, the greater the number of clients, and the more weekly hours spent working as a coach.', '2023 ICF Global Coaching Study' );

/* 4. How it works: photo on the left, numbered steps on the right */
$sections[] = ezn_section(
	'ezpe-rows',
	array(
		ezn_con(
			array(
				ezn_con( array( ezn_image( $img['peer-people-hd'] ?? '', 'Three smiling coaches' ) ), 'ezpe-row__img' ),
				ezn_con(
					array(
						ezn_heading( 'How EZ Peer to Peer Coaching <span class="ez37-hl">works</span>', 'h2' ),
						ezn_text(
							'<ol><li>Complete and submit the enrolment form.</li>'
							. '<li>You will receive an email with the link to the list of participants in the peer to peer programme.</li>'
							. '<li>Select and contact your preferred coaching partner(s) from the list we provide in the email.</li>'
							. '<li>Set up a coaching agreement to include a mutually agreed timeframe and number of sessions. You would coach each other at each meeting for at least one hour, so allow 2 hours per meeting.</li></ol>'
						),
					),
					'ezpe-row__text'
				),
			),
			'ezpe-row',
			array( 'flex_direction' => 'row' )
		),
	)
);

/* 5. Requirements: dark panel on the left, photo on the right; the Rules pop up on hover */
$sections[] = ezn_section(
	'ezpr-req',
	array(
		ezn_con(
			array(
				ezn_con(
					array(
						ezn_heading( 'The requirements to join EZ Peer to Peer Coaching', 'h2' ),
						ezn_text(
							'<ul class="ezpr-list"><li>Complete an ICF accredited coach training programme (Level 1, Level 2, ACSTH or ACTP or Portfolio Path).</li>'
							. '<li>Be accountable for your progress.</li>'
							. '<li>Agree to abide by the ICF code of conduct.</li>'
							. '<li>Agree to be supportive and respectful of others.</li></ul>'
						),
						ezn_con(
							array(
								ezn_heading( 'Rules', 'div', 'ezpr-tip ezn-t' ),
								ezn_text(
									'<p><strong>It is free to join the EZ Coaching Peer to Peer.</strong> We reserve the right to remove you from access to the programme if you violate the rules:</p>'
									. '<ol><li>Before you can access the programme, you must first sign the Peer-to-Peer Agreement. The Agreement governs all peer-to-peer interactions conducted through our programme.</li>'
									. '<li>Only coaches certified through an ICF accredited programme and ICF credential coaches are eligible to participate.</li>'
									. '<li>You and your peer can record the sessions if you both agree. The recording will not be available on EZ Peer to Peer.</li></ol>',
									'ezpr-tip__box'
								),
							),
							'ezpr-rules'
						),
					),
					'ezpr-req__text'
				),
				ezn_con( array( ezn_image( $img['peer-laptop-hd'] ?? '', 'Coaches on a video call' ) ), 'ezpr-req__media' ),
			),
			'ezpr-req__inner',
			array( 'flex_direction' => 'row' )
		),
	)
);

/* 6. FAQ */
$sections[] = ezn_section_faq(
	array(
	array( 'What is peer to peer coaching?', 'An exchange of coaching between two people who are both coaches.' ),
	array( 'Does peer to peer coaching count as paid hours?', 'Yes, if it takes place outside an education or training programme.' ),
	array( 'How do I verify my coaching experience?', 'See the <a href="https://coachingfederation.org/experience-requirements" target="_blank" rel="noopener">experience requirements on the ICF website</a>.' ),
	array( 'What are the benefits?', 'It is free to join, it supports you to work towards an ICF credential, and it builds accountability.' ),
	array( 'Are the sessions recorded?', 'We do not record sessions. You and your peer may record if you both agree. The conversation is confidential to the two of you.' ),
	array( 'How many sessions are there?', 'You and your peer decide. Allow 2 hours for each session, so that you can coach each other.' ),
	array( 'What does it cost?', 'It is free.' ),
	array( 'How are peers selected?', 'You contact the coach yourself to arrange your sessions.' ),
	array( 'How are the sessions held?', 'On Zoom, or any channel that suits you and your peer.' ),
	array( 'What language is used?', 'We recommend English.' ),
	array( 'Do you provide feedback on my coaching?', 'Mentor coaches can give feedback on request, for a fee. Our coach certification programmes include training and mentor coaching.' ),
	array( 'Is there a minimum or maximum number of sessions?', 'No, you choose how many. Please keep your appointments and be respectful to your peer.' ),
	array( 'What resources are available?', '<a href="https://coachfederation.org/app/uploads/2017/11/SampleCoachingAgreement.pdf" target="_blank" rel="noopener">A sample coaching agreement from ICF</a>.' ),
)
);

/* 7. Closing call to action */
$sections[] = ezn_section(
	'ezpr-cta',
	array(
		ezn_con(
			array(
				ezn_heading( 'Ready To Coach and Be Coached?', 'h2', 'ezpr-cta__h ezn-t' ),
				ezn_button( 'Register', $register, 'ez37-btn', false, 'ezn-arrowbtn' ),
			),
			'ezpr-cta__in',
			array( 'flex_direction' => 'row' )
		),
	)
);

ezn_save_page( $page->ID, $sections, 'peer' );

WP_CLI::success( 'Peer to Peer Coaching (editable) built: ' . get_permalink( $page->ID ) );
