<?php
/**
 * EZ37 redesign — build the MENTOR COACHING page (editable, native Elementor containers/widgets). LOCAL DEVELOPMENT ONLY.
 * Same look and wording as bin/mentor-local.php (programme-page pattern: banner, facts strip, ONE tab card, faculty slider, closing band).
 * The tab panels are rich-text widgets holding the panel HTML, as on the programme pages. Re-running this wipes manual Elementor edits.
 *
 *   ddev exec wp --path=/var/www/html/wordpress eval-file /var/www/html/bin/mentor-editable-local.php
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
require_once __DIR__ . '/lib/ezmc-lib.php';
$calendly = ezh_calendly_url(); // read by data/programmes.php
require __DIR__ . '/data/programmes.php'; // shared helpers ($checks)

$full = 'mentor-coaching-editable-v2';
$page = get_page_by_path( $full, OBJECT, 'page' );
if ( ! $page ) {
	$id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'private', 'post_title' => 'Mentor Coaching (editable)', 'post_name' => $full ), true );
	if ( is_wp_error( $id ) ) {
		WP_CLI::error( $id->get_error_message() );
	}
	update_post_meta( $id, '_wp_page_template', 'elementor_header_footer' );
	$page = get_post( $id );
}

$d     = ezmc_data();
$sol   = ezh_media_dir( 'solutions', '_ez37_solutions' );
$coach = ezh_media_dir( 'coaches', '_ez37_coach' );
$row   = array( 'flex_direction' => 'row' );
$icons = array( 'clock' => 'far fa-clock', 'award' => 'fas fa-award', 'users' => 'fas fa-users', 'check' => 'fas fa-check' );

$sections   = array();
$sections[] = ezn_section_bhero( 'Mentor Coaching', $sol['coach-certification'] ?? '', '', array( array( 'Solutions', ezh_url( 'solutions-editable' ) ), 'Mentor Coaching' ), $d['lead'] );

/* Facts strip */
$items = array();
foreach ( $d['facts'] as $f ) {
	$items[] = ezn_con(
		array(
			ezn_con( array( ezn_icon( $icons[ $f[0] ] ?? 'fas fa-check' ) ), 'ezpg-facts__icon' ),
			ezn_con( array( ezn_heading( $f[1], 'div', 'ezpg-facts__b ezn-t' ), ezn_text( '<p>' . esc_html( $f[2] ) . '</p>', 'ezpg-facts__s' ) ), 'ezpg-facts__txt' ),
		),
		'ezpg-facts__item',
		$row
	);
}
$sections[] = ezn_section( 'ezpg-facts', array( ezn_con( $items, 'ezpg-facts__list' ) ) );

/* ONE tab card (native tab component, as on the programme pages) */
$labels = array();
$panels = array();
foreach ( ezmc_tabs( $d ) as $i => $t ) {
	$on       = 0 === $i ? ' is-on' : '';
	$labels[] = ezn_con( array( ezn_heading( $t[0], 'div', 'ezpt__lbl ezn-t' ) ), 'ezpt__tab' . $on );
	$panels[] = ezn_con( array( ezn_text( $checks( $t[1] ), 'ezpg-rich' ) ), 'ezpt__panel' . $on );
}
$tabs = ezn_con( array( ezn_con( $labels, 'ezpt__tabs', $row ), ezn_con( $panels, 'ezpt__panels' ) ), 'ezpt ezpg-linetabs' );
$main = array( ezn_text( '<p>' . esc_html( $d['eyebrow'] ) . '</p>', 'ezpg-eyebrow' ), $tabs );
$sections[] = ezn_section( 'ezpg-about ezmc-about', array( ezn_con( array( ezn_con( array( ezn_con( $main, 'ezpg-about__main' ) ), 'ezpg-card ezpg-about__grid ezpg-about__grid--full', $row ) ), 'ezpg-inner' ) ) );

/* How it works: same look as the home page "From First Call To Real Change" (numbered circles on a line), plus the hours bar */
$steps = array();
foreach ( $d['stats'] as $st ) {
	$steps[] = ezn_con(
		array(
			ezn_heading( '<b>' . esc_html( $st[0] ) . '</b><small>' . esc_html( $st[1] ) . '</small>', 'div', 'ezmc-step__dot ezn-t' ),
			ezn_con( array( ezn_heading( esc_html( $st[2] ), 'h3' ), ezn_text( '<p>' . esc_html( $st[3] ) . '</p>' ) ), 'ezmc-step__text' ),
		),
		'ezmc-step'
	);
}
$sections[] = ezn_section(
	'ezmc-how',
	array(
		ezn_con(
			array(
				ezn_con(
					array(
						ezn_heading( esc_html( $d['how_eyebrow'] ), 'span', 'ezmc-eyebrow ezn-t' ),
						ezn_heading( $d['how_title'], 'h2', 'ezn-t' ),
						ezn_text( '<p>' . $d['how_lead'] . '</p>', 'ezn-t' ),
					),
					'ezmc-head'
				),
				ezn_con( $steps, 'ezmc-tl', $row ),
			),
			'ezmc-in'
		),
	)
);

/* Faculty slider (left) beside the sticky "Choose your path" card (right): same layout as Fee and Enrolment on the programme pages */
$fac = array();
foreach ( $d['faculty'] as $f ) {
	$kids = array();
	if ( ! empty( $coach[ $f[0] ] ) ) {
		$kids[] = ezn_image( $coach[ $f[0] ], $f[1] );
	}
	$kids[] = ezn_heading( $f[1], 'h3' );
	$kids[] = ezn_text( '<p>' . esc_html( $f[2] ) . '</p>' );
	$fac[]  = ezn_con( $kids, 'ezpg-person' );
}
$nav   = ezn_con( array( ezn_button( 'Previous', '#', '', false, 'ezpg-slider__btn ezpg-slider__btn--prev' ), ezn_button( 'Next', '#', '', false, 'ezpg-slider__btn ezpg-slider__btn--next' ) ), 'ezpg-slider__nav', $row );
$card  = array( ezn_text( '<p>' . esc_html( $d['ways_eyebrow'] ) . '</p>', 'ezpg-fee__label' ) );
foreach ( ezmc_paths( $d ) as $w ) {
	$card[] = ezn_con(
		array(
			ezn_text( '<p><span class="ezmc-way__letter">' . esc_html( $w[0] ) . '</span></p>', 'ezn-t' ),
			ezn_con( array( ezn_text( '<p><small>' . esc_html( $w[1] ) . '</small></p>', 'ezn-t' ), ezn_heading( esc_html( $w[2] ), 'h3', 'ezn-t' ), ezn_text( '<p>' . $w[3] . '</p>', 'ezn-t' ) ), 'ezmc-path__body' ),
		),
		'ezmc-path',
		$row
	);
}
$sections[] = ezn_section(
	'ezpg-fee ezmc-fee',
	array(
		ezn_con(
			array(
				ezn_con(
					array(
						ezn_widget( 'html', array( 'html' => ezmc_chart_html( $d['breakdown'] ) ) ),
						ezn_text( '<p>' . esc_html( $d['fac_eyebrow'] ) . '</p>', 'ezpg-eyebrow' ),
						ezn_con(
							array(
								ezn_con( array( ezn_heading( $d['fac_title'], 'h2' ), $nav ), 'ezpg-slider__head', $row ),
								ezn_con( $fac, 'ezpg-slider__track', $row ),
							),
							'ezpg-slider'
						),
					),
					'ezpg-fee__text'
				),
				ezn_con( $card, 'ezpg-fee__card' ),
			),
			'ezpg-fee__grid',
			$row
		),
	)
);

/* Closing band */
$sections[] = ezn_section(
	'ezp-enrol-sec',
	array(
		ezn_con(
			array(
				ezn_con(
					array(
						ezn_con( array( ezn_heading( $d['cta_title'], 'h2' ), ezn_text( '<p>' . $d['cta_line'] . '</p>' ) ), 'ezp-enrol__txt' ),
						ezn_con( array( ezn_button( $d['cta_label'] . ' →', $d['enrol'], 'ez37-btn', true, 'ez37-btn--lg' ) ), 'ezp-enrol__cta' ),
					),
					'ezp-enrol',
					$row
				),
			),
			'ezh-wrap'
		),
	)
);

ezn_save_page( $page->ID, $sections, 'mentor' );

WP_CLI::success( 'Mentor Coaching (editable) built: ' . get_permalink( $page->ID ) );
