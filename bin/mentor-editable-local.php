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

/** The hero's button row as real widgets (same fix as the programme pages). */
function ezmc_fix_hero_btns( array $els, string $enrol ): array {
	foreach ( $els as $i => $el ) {
		$cls = (string) ( $el['settings']['_css_classes'] ?? '' ) . ' ' . (string) ( $el['settings']['css_classes'] ?? '' );
		if ( false !== strpos( $cls, 'ezpg-hero2__btns' ) ) {
			$els[ $i ] = ezn_con(
				array(
					ezn_button( 'Enrol', $enrol, 'ez37-btn', true ),
					ezn_button( 'Book a free one-hour call', ezh_calendly_url(), 'ezs-hero__ghostw', true, 'ezpg-ghostw' ),
				),
				'ezpg-hero2__btns',
				array( 'flex_direction' => 'row', 'flex_wrap' => 'wrap', 'flex_align_items' => 'center' )
			);
			continue;
		}
		if ( ! empty( $el['elements'] ) ) {
			$els[ $i ]['elements'] = ezmc_fix_hero_btns( $el['elements'], $enrol );
		}
	}
	return $els;
}

// 25 Dec 2026: the page follows the MCS page: new hero, "Programme at a glance", quote, how it works, Overview + fixed card, closing band.
$p = array(
	'hero_eyebrow' => 'ICF-approved program',
	'title'        => 'Mentor Coaching',
	'lead'         => $d['lead'],
	'glance'       => array(
		array( 'Minimum reflective cycle', '3 months' ),
		array( 'Total mentoring hours', '10 hours' ),
		array( '1-on-1 and group mentoring', '3 + 7 hours' ),
		array( 'Mentor Coaching program', 'ICF-approved' ),
	),
);
$sections   = array();
$sections[] = ezn_section( 'ezbc-hero ezpg-hero2', ezmc_fix_hero_btns( ezn_h2n( ezpg_hero2_html( $p, $d['enrol'], '' ) ), $d['enrol'] ) );
$sections[] = ezn_section( 'ezpg-glance', ezn_h2n( ezpg_glance_html( $p, null ) ) );
$sections[] = ezn_section_quote( esc_html( $d['practice_q'] ) . '<span class="ezmc-q2">' . $d['practice_p'] . '</span>', 'Mentor Coaching' );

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
						ezn_con(
							array(
								ezn_con(
									array(
										ezn_con(
											array(
												ezn_heading( $d['title'], 'h3' ),
												ezn_text( '<p>' . $d['intro'] . '</p>' ),
											),
											'ezmc-ov__text'
										),
										ezn_con( array( ezn_widget( 'html', array( 'html' => ezmc_svg_orbit() ) ) ), 'ezmc-ov__visual' ),
									),
									'ezmc-ov',
									$row
								),
							),
							'ezpg-fee__block ezmc-overview'
						),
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

/* Closing band: same as the MCS page (help band) */
$sections[] = ezn_section( 'ezpg-help', ezn_h2n( '<div class="ezpg-inner"><div class="ezpg-help__in"><p>Ready To Refine Your Craft?</p><a class="ez37-btn" href="' . esc_url( $d['enrol'] ) . '">Enrol Now</a></div></div>' ) );

ezn_save_page( $page->ID, $sections, 'mentor' );

WP_CLI::success( 'Mentor Coaching (editable) built: ' . get_permalink( $page->ID ) );
