<?php
/**
 * EZ37 redesign — build the editable INTERVIEW pages (one per testimonial card). LOCAL DEVELOPMENT ONLY.
 *
 * Same content and look as the interview pages made by bin/testimonials-local.php (left untouched), built from native
 * Elementor widgets. Each page has: banner, a details card (photo, name, role, organisation, industry, LinkedIn button),
 * an optional YouTube video (Video widget: paste a link to add one), numbered questions and answers, and a back link.
 *
 * Run after header-footer-local.php (it registers the pages for the header/footer):
 *   ddev exec wp --path=/var/www/html/wordpress eval-file /var/www/html/bin/testimonial-interviews-editable-local.php
 * Build only some people: ddev exec "ONLY_SLUGS=elizabeth-okonji,tayo-ilori wp --path=/var/www/html/wordpress eval-file /var/www/html/bin/testimonial-interviews-editable-local.php"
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
require __DIR__ . '/data/testimonials.php';

// Optional: limit to some slugs, set ONLY_SLUGS="a,b" in the environment.
$only = getenv( 'ONLY_SLUGS' ) ? array_filter( array_map( 'trim', explode( ',', getenv( 'ONLY_SLUGS' ) ) ) ) : array();

$photos    = ezh_media_dir( 'testimonials', '_ez37_testi' );
$img_sol   = ezh_media_dir( 'solutions', '_ez37_solutions' );
$big       = $img_sol['solutions-hero'] ?? '';
$photo_for = static function ( string $slug ) use ( $photos ): string {
	return $photos[ 'tp-' . $slug ] ?? ( $photos[ $slug ] ?? '' );
};
$initials  = static function ( string $name ): string {
	$name  = trim( preg_replace( '/^(Dr|Mr|Mrs|Ms|Prof)\.?\s+/i', '', $name ) );
	$parts = preg_split( '/\s+/', $name );
	return mb_strtoupper( mb_substr( $parts[0], 0, 1 ) . ( count( $parts ) > 1 ? mb_substr( end( $parts ), 0, 1 ) : '' ) );
};
$full_name = static fn( array $t ): string => html_entity_decode( $t[0] ) . ( $t[1] ? ', ' . $t[1] : '' );

$page_for = static function ( string $slug, string $title ) {
	$full = $slug . '-editable-v2';
	$page = get_page_by_path( $full, OBJECT, 'page' );
	if ( ! $page ) {
		$id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'private', 'post_title' => $title . ' (editable)', 'post_name' => $full ), true );
		if ( is_wp_error( $id ) ) {
			WP_CLI::error( $id->get_error_message() );
		}
		update_post_meta( $id, '_wp_page_template', 'elementor_header_footer' );
		$page = get_post( $id );
	}
	return $page;
};

$default_qs = array(
	'What led you to the Professional Coach Certification Programme?',
	'What stood out about learning with EZ37 Solutions?',
	'How has coaching changed the way you lead?',
	'What difference have you seen in your team or organisation?',
	'What would you say to someone considering the programme?',
);
$allowed    = array( 'strong' => array(), 'em' => array(), 'br' => array() );
$list_url   = ezh_url( 'testimonials-editable' );
$built      = 0;

// Pass 1: make sure every interview page exists, so Previous/Next links can point to them.
$by_cat = array();
foreach ( $ez37_testi_people as $slug => $t ) {
	if ( ! in_array( $slug, $ez37_testi_nopage, true ) ) {
		$page_for( 'testimonial-' . $slug, wp_strip_all_tags( html_entity_decode( $t[0] ) ) );
		$by_cat[ $t[4] ][] = $slug;
	}
}

// 22 Dec 2026: no industries. Previous / Next walk through everyone in one alphabetical list (same order as the Testimonials page).
$ordered = array();
foreach ( $ez37_testi_people as $slug => $t ) {
	if ( ! in_array( $slug, $ez37_testi_nopage, true ) ) {
		$ordered[ $slug ] = trim( preg_replace( '/^(Dr|Mr|Mrs|Ms|Prof)\.?\s+/i', '', html_entity_decode( $t[0] ) ) );
	}
}
uasort( $ordered, 'strcasecmp' );
$ordered = array_keys( $ordered );

foreach ( $ez37_testi_people as $slug => $t ) {
	if ( in_array( $slug, $ez37_testi_nopage, true ) || ( $only && ! in_array( $slug, $only, true ) ) ) {
		continue;
	}
	$plain      = wp_strip_all_tags( html_entity_decode( $t[0] ) );
	$page       = $page_for( 'testimonial-' . $slug, $plain );
	$cat        = $ez37_testi_cats[ $t[4] ];
	$qa         = $ez37_testi_qa[ $slug ] ?? array();
	$video_only = in_array( $slug, $ez37_testi_videoonly, true );
	$real       = ! empty( $qa ) || $video_only;
	if ( ! $real ) {
		foreach ( $default_qs as $q ) {
			$qa[] = array( $q, 'Interview answer to be added.' );
		}
	}
	$linkedin = $ez37_testi_links[ $slug ]['linkedin'] ?? '';
	$youtube  = ! empty( $ez37_testi_links[ $slug ]['youtube'] ) ? 'https://www.youtube.com/watch?v=' . $ez37_testi_links[ $slug ]['youtube'] : '';
	$photo    = $photo_for( $slug );

	// Details card (left).
	$who   = array();
	$who[] = ezn_con( array( $photo ? ezn_image( $photo, $plain ) : ezn_heading( $initials( $plain ), 'div', 'ezt-initials ezn-t' ) ), 'ezt-int__img' );
	$who[] = ezn_heading( $full_name( $t ), 'div', 'ezt-int__name ezn-t' );
	$who[] = ezn_text( '<p>' . esc_html( $t[2] ) . '</p>', 'ezt-int__role ezn-t' );
	$who[] = ezn_text( '<p>' . wp_kses( $t[3], array() ) . '</p>', 'ezt-int__org ezn-t' );
	if ( $linkedin ) {
		$who[] = ezn_button( 'View LinkedIn profile', $linkedin, '', true, 'ezt-linkedin' );
	}

	// Interview (right): heading, video (blank link = nothing shown on the live page), questions and answers.
	$body   = array();
	$body[] = ezn_heading( $video_only ? 'Watch the <span class="ez37-hl">interview</span>' : 'A short <span class="ez37-hl">interview</span>', 'h2', 'ezh-h2 ezn-t' );
	$body[] = ezn_widget(
		'video',
		array(
			'video_type'   => 'youtube',
			'youtube_url'  => $youtube,
			'yt_privacy'   => 'yes',
			'rel'          => '',
			'aspect_ratio' => '169',
			'_css_classes' => 'eztv',
		)
	);
	if ( ! $real ) {
		$body[] = ezn_text( '<p>Draft layout: the interview questions and answers for this leader are still to be supplied.</p>', 'ezt-draftnote' );
	}
	foreach ( $qa as $row ) {
		$body[] = ezn_con(
			array(
				ezn_heading( $row[0], 'h3', 'ezt-q__h ezn-t' ),
				ezn_text( '<p>' . wp_kses( $row[1], $allowed ) . '</p>', 'ezt-q__a ezn-t' ),
			),
			'ezt-q'
		);
	}

	$sections   = array();
	// 25 Dec 2026: plain navy hero (no photo): small "Testimonials" label, the leader's name, then their role and organisation.
	$sections[] = ezn_section(
		'ezbc-hero ezbc-hero--plain',
		ezn_h2n( '<span class="ezs-navflat" hidden></span><div class="ezbc-wrap ezbc-hero__grid"><div class="ezbc-hero__text"><p class="ezbc-eyebrow"><a href="' . esc_url( $list_url ) . '">Testimonials</a></p><h1>' . esc_html( $full_name( $t ) ) . '</h1><p>' . esc_html( $t[2] . ', ' . wp_strip_all_tags( html_entity_decode( $t[3] ) ) ) . '</p></div></div>' )
	);
	$sections[] = ezn_section( 'ezt-int', array( ezn_con( array( ezn_con( $who, 'ezt-int__who' ), ezn_con( $body, 'ezt-int__body' ) ), 'ezt-int__grid' ) ) );
	$ids  = $ordered;
	$pos  = array_search( $slug, $ids, true );
	$prev = $ids[ ( $pos + count( $ids ) - 1 ) % count( $ids ) ];
	$next = $ids[ ( $pos + 1 ) % count( $ids ) ];
	$nav  = array(
		ezn_text( '<p><a class="ezt-pn" href="' . esc_url( ezh_url( 'testimonial-' . $prev . '-editable' ) ) . '"><small>Previous</small>' . esc_html( html_entity_decode( $ez37_testi_people[ $prev ][0] ) ) . '</a></p>', 'ezt-pnbox' ),
		ezn_text( '<p><a class="ezt-pn is-next" href="' . esc_url( ezh_url( 'testimonial-' . $next . '-editable' ) ) . '"><small>Next</small>' . esc_html( html_entity_decode( $ez37_testi_people[ $next ][0] ) ) . '</a></p>', 'ezt-pnbox is-next' ),
	);
	$sections[] = ezn_section( 'ezt-pnav', array( ezn_con( $nav, 'ezt-pnav__row', array( 'flex_direction' => 'row' ) ), ezn_text( '<p><a class="ez37-btn-link" href="' . esc_url( $list_url ) . '"><span>Back to all testimonials</span> &rarr;</a></p>', 'ezt-backlink' ) ) );

	ezn_save_page( $page->ID, $sections, 'testimonials' );
	++$built;
	WP_CLI::log( 'Built ' . $slug . ': ' . get_permalink( $page->ID ) );
}

WP_CLI::success( sprintf( '%d editable interview page(s) built.', $built ) );
