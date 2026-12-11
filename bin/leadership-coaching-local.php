<?php
/**
 * EZ37 redesign — build the LEADERSHIP / EXECUTIVE COACHING (v2) page. LOCAL DEVELOPMENT ONLY.
 *
 * Fills the private "Leadership/Executive Coaching v2" page (created by header-footer-local.php).
 * So far: the hero banner (badge, headline, copy, CTA + "See how it works" link, video-style photo)
 * followed by the trusted-by logo strip. Copy is placeholder text to be replaced with real content.
 *
 *   ddev exec wp --path=/var/www/html/wordpress eval-file /var/www/html/bin/leadership-coaching-local.php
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

$page = get_page_by_path( 'leadership-executive-coaching-v2', OBJECT, 'page' );
if ( ! $page ) {
	WP_CLI::error( 'Page leadership-executive-coaching-v2 not found. Run bin/header-footer-local.php first.' );
}

require_once __DIR__ . '/lib/ezh-lib.php';

$contact   = ezh_url( 'contact-us' );
$video_url = ''; // Set to a video URL (YouTube/Vimeo/MP4 page) to show the "Watch video" play button on the photo.

$case_imgs = ezh_media_dir( 'case', '_ez37_case' );
$photo     = $case_imgs['case-study-meeting'] ?? '';

$play = '';
if ( $video_url ) {
	$play = '<a class="ezp-hero__play" href="' . esc_url( $video_url ) . '" target="_blank" rel="noopener" aria-label="Watch video"><span>' . ezh_i( 'play' ) . '</span><b>Watch Video</b></a>';
}

$sections   = array();
$sections[] = ezh_banner_hero( 'Leadership and Executive Coaching', '', array(), $photo, 'Executives in a coaching conversation', 'Leadership and Executive Coaching', true );

/* Enrolment is disabled for now (the old Google Form was incorrect). No checkout link on this page. */
$lead_imgs = ezh_media_dir( 'leadership', '_ez37_lead' );  // icf-level-1.png, woman-desk.jpg, team-flipchart.jpg
$badge     = ! empty( $lead_imgs['icf-level-1'] ) ? '<img class="ezl-badge" src="' . esc_url( $lead_imgs['icf-level-1'] ) . '" alt="ICF Level 1 accredited coaching education" loading="lazy" width="150" height="150">' : '';

/* ---- Overview ---- */
$sections[] = ezh_section(
	'ezl-band',
	'<div class="ezl-band__grid">
	<div class="ezl-band__text">
		<h2><span class="ez37-hl">Overview</span></h2>
		<p class="ezl-band__lead">We provide individually tailored coaching solutions for high ranking executives in your organisation.</p>
		<p>We support your leaders to understand their current competencies, how they are perceived by others and identify and clarify goals as well as appropriate action steps to reach those goals.</p>
		<p>We engage a structured coaching programme that harmonises your organisation&rsquo;s overall objective with the developmental plan of your leaders being coached. Entrepreneurs and individuals interested in coaching can also take advantage of our one-to-one coaching programme. Our faculty comprise ICF credentialed coaches and we currently undertake this programme for a number of organisations.</p>
		<div class="ezl-stats">
			<div class="ezl-stat"><b>86%</b><span>of organisations saw an ROI on their coaching engagements</span></div>
			<div class="ezl-stat"><b>96%</b><span>of those with an Executive Coach would repeat the process</span></div>
		</div>
		<p class="ezl-source">Source: International Coaching Federation (ICF)</p>
	</div>
	<div class="ezl-band__media">' . $badge . ( ! empty( $lead_imgs['woman-desk'] ) ? '<img class="ezl-band__img" src="' . esc_url( $lead_imgs['woman-desk'] ) . '" alt="An executive coaching conversation held over a video call" loading="lazy">' : '' ) . '</div>
	</div>'
);

/* ---- Who is this programme for + cost: same layout as the "Fee and Enrolment" section (list left, cost card right) ---- */
$who = '';
foreach ( array( 'Business Executives', 'Business Leaders', 'Managers', 'C-Suites', 'Entrepreneurs' ) as $w ) {
	$who .= '<li>' . ezh_i( 'check' ) . '<span class="ezx-list__t">' . esc_html( $w ) . '</span></li>';
}
$sections[] = ezh_section(
	'ezpg-fee',
	'<div class="ezpg-fee__grid"><div class="ezpg-fee__text"><h2>Who is this <span class="ez37-hl">Programme For?</span></h2>'
	. '<div class="ezpg-fee__block ezl-who ezpg-rich"><ul class="ezx-list">' . $who . '</ul></div></div>'
	. '<aside class="ezpg-fee__card" aria-label="Programme cost"><span class="ezpg-fee__label">Cost</span><span class="ezpg-fee__price">$250</span><span class="ezpg-fee__name">per session</span>'
	. '<p class="ezl-note">Online enrolment is not open yet. Please <a href="' . esc_url( $contact ) . '">contact us</a> to register your interest.</p></aside></div>'
);

ezh_save_page( $page->ID, $sections, array( 'ez37-redesign.css', 'ez37-home.css', 'ez37-programme.css', 'ez37-bhero.css', 'ez37-components.css', 'ez37-pcert.css', 'ez37-leadership.css' ) );

WP_CLI::success( 'Leadership/Executive Coaching v2 built: ' . get_permalink( $page->ID ) );
