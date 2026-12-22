<?php
/**
 * EZ37 redesign — build the FACILITATING LEARNING page (v2). LOCAL DEVELOPMENT ONLY.
 *
 * Banner, introduction with the programme brochure (PDF viewer), programme details, and the enrolment form.
 * The form is an Elementor Form widget (see bin/lib/ezf-lib.php); no payment is taken, the team invoices the person named on the form.
 * Page content (text, dates, fees, bank details) lives in ezfl_data() in bin/lib/ezf-lib.php.
 *
 * Run after header-footer-local.php:
 *   ddev exec wp --path=/var/www/html/wordpress eval-file /var/www/html/bin/facilitating-local.php
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit( "Run this with WP-CLI eval-file.\n" );
}
WP_CLI::error( 'Retired 21 Dec 2026: this page is now built by service-pages-local.php. The old design is kept as the private *-old-v2 page. (Remove this line to rebuild the old design.)' );
if ( ! class_exists( '\Elementor\Plugin' ) ) {
	WP_CLI::error( 'Elementor is not active.' );
}
if ( 'local' !== wp_get_environment_type() && false === strpos( home_url(), 'ddev.site' ) ) {
	WP_CLI::error( 'Refusing to run: this does not look like the local DDEV site.' );
}

require_once __DIR__ . '/lib/ezh-lib.php';
require_once __DIR__ . '/lib/ezn-lib.php';
require_once __DIR__ . '/lib/ezf-lib.php';

$slug = 'facilitating-learning-v2';
$page = get_page_by_path( $slug, OBJECT, 'page' );
if ( ! $page ) {
	$new  = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'private', 'post_title' => 'Facilitating Learning', 'post_name' => $slug ), true );
	$page = is_wp_error( $new ) ? null : get_post( $new );
	if ( $page ) {
		update_post_meta( $page->ID, '_wp_page_template', 'elementor_header_footer' );
	}
}
if ( ! $page ) {
	WP_CLI::error( 'Could not create the page.' );
}

$d        = ezfl_data();
$img_sol  = ezh_media_dir( 'solutions', '_ez37_solutions' );
$pdf      = ezfl_brochure_url();
$btn      = '<a class="ez37-btn ez37-btn--lg" href="#enrol">Click to Enrol</a>';

$sections   = array();
$sections[] = ezh_banner_hero( 'Facilitating Learning', '', array(), $img_sol['facilitation-training'] ?? '', '', array( array( 'Solutions', ezh_url( 'solutions' ) ), 'Facilitating Learning' ), true );

$paras = '';
foreach ( $d['intro'] as $p ) {
	$paras .= '<p class="ezfl-p">' . $p . '</p>';
}
$sections[] = ezh_section(
	'ezfl-intro',
	'<div class="ezfl-intro__in"><h2 class="ezfl-h2">Facilitating Learning &ndash; Online &amp; In-Person</h2>' . $paras . ezfl_pdf_html( $pdf ) . '</div>'
);

$facts = '';
foreach ( $d['facts'] as $f ) {
	$facts .= '<li><span class="ezfl-facts__ico">' . ezh_i( $f[0] ) . '</span><span class="ezfl-facts__k">' . esc_html( $f[2] ) . ':</span><span class="ezfl-facts__v">' . $f[3] . '</span></li>';
}
$sections[] = ezh_section(
	'ezfl-det',
	'<div class="ezfl-det__grid"><div class="ezfl-det__text"><p class="ezfl-eyebrow">Programme</p><h2 class="ezfl-h2">Programme Details</h2>'
	. '<p class="ezfl-sub">Practical, flexible and globally recognised training programme.</p><ul class="ezfl-facts">' . $facts . '</ul>'
	. '<div class="ezfl-cta ezfl-cta--left"><a class="ez37-btn" href="#enrol">Click to Enrol ' . ezh_i( 'arrow' ) . '</a></div></div>'
	. '<div class="ezfl-det__media"><img src="' . esc_url( $img_sol['facilitation-training'] ?? $d['photo'] ) . '" alt="Facilitated learning session on a video call" loading="lazy"></div></div>'
);

// The enrolment form: the same native section (Elementor Form widget) as on the editable page.
$sections[] = ezfl_section_enrol();

ezh_save_page( $page->ID, $sections, array( 'ez37-redesign.css', 'ez37-home.css', 'ez37-bhero.css', 'ez37-components.css', 'ez37-facilitating.css' ) );

WP_CLI::success( 'Facilitating Learning built: ' . get_permalink( $page->ID ) );
