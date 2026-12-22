<?php
/**
 * EZ37 redesign: build the ASSESSMENTS page (normal, v2). LOCAL DEVELOPMENT ONLY.
 * Content: bin/lib/ezas-lib.php. Components reused: banner, numbered cards (ezo), About card (ezm), image band (Leadership).
 *
 *   ddev exec wp --path=/var/www/html/wordpress eval-file /var/www/html/bin/assessments-local.php
 * Run header-footer-local.php first (creates the private page and the menu link).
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
$page = get_page_by_path( 'assessments-v2', OBJECT, 'page' );
if ( ! $page ) {
	WP_CLI::error( 'Page assessments-v2 not found. Run bin/header-footer-local.php first.' );
}
require_once __DIR__ . '/lib/ezh-lib.php';
require_once __DIR__ . '/lib/ezm-lib.php';
require_once __DIR__ . '/lib/ezo-lib.php';
require_once __DIR__ . '/lib/ezas-lib.php';

$d       = ezas_data();
$contact = ezh_url( 'contact-us' );
$sol     = ezh_media_dir( 'solutions', '_ez37_solutions' );

$bold = static function ( string $t ): string {
	$p = strpos( $t, ':' );
	return false === $p ? esc_html( $t ) : '<strong>' . esc_html( substr( $t, 0, $p + 1 ) ) . '</strong>' . esc_html( substr( $t, $p + 1 ) );
};
$ticks = static function ( array $items ) use ( $bold ): string {
	$o = '<ul class="ezx-list">';
	foreach ( $items as $t ) {
		$o .= '<li>' . ezh_i( 'check' ) . '<span class="ezx-list__t">' . $bold( $t ) . '</span></li>';
	}
	return $o . '</ul>';
};
$para = static function ( array $b ) use ( $contact ): string {
	$o = '';
	foreach ( (array) ( $b['text'] ?? array( $b['lead'] ?? '' ) ) as $t ) {
		$o .= '<p>' . str_replace( '%CONTACT%', esc_url( $contact ), $t ) . '</p>';
	}
	return $o;
};

$sections   = array();
$sections[] = ezh_banner_hero( 'Assessments', $d['banner_lead'], array(), $sol['assessments-hero'] ?? ( $sol['solutions-hero'] ?? '' ), 'Colleagues reviewing an assessment report together', array( array( 'Solutions', ezh_url( 'solutions' ) ), 'Assessments' ), true );
$sections[] = ezh_section( 'ezc-oto ezas-two ezhr-plain', ezo_html_section( $d['intro'] ) );

/* All four write-ups scroll on the left; the two lists sit in one sticky card on the right (same layout as the programme fee card). */
$left = '';
foreach ( array( '360', 'disc', 'wave', 'mercer' ) as $k ) {
	$b     = $d[ $k ];
	$eb    = ( 'disc' === $k || 'mercer' === $k ) ? '' : '<span class="ezpg-eyebrow">' . esc_html( $b['eyebrow'] ) . '</span>'; // Development / Selection shown once per group
	$left .= '<div class="ezpg-fee__block ezas-block">' . $eb . '<h2>' . $b['title'] . '</h2><div class="ezpg-rich">' . $para( $b ) . '</div></div>';
}
$left .= '<p class="ezas-btn-row"><a class="ez37-btn ez37-btn--lg" href="' . esc_url( $contact ) . '">' . esc_html( $d['cta'] ) . ' ' . ezh_i( 'arrow' ) . '</a></p>'; // button at the end of the left column
$card = '<aside class="ezpg-fee__card ezas-card" aria-label="What the assessments include"><h3>' . esc_html( $d['360']['list_in'] ) . '</h3>' . $ticks( $d['360']['list'] )
	. '<div class="ezas-card__sep"></div><h3>' . esc_html( $d['mercer']['list_in'] ) . '</h3>' . $ticks( $d['mercer']['list'] ) . '</aside>';
$sections[] = ezh_section( 'ezpg-fee ezhr-plain ezas-fee', '<div class="ezpg-fee__grid"><div class="ezpg-fee__text">' . $left . '</div>' . $card . '</div>' );

ezh_save_page( $page->ID, $sections, array( 'ez37-redesign.css', 'ez37-home.css', 'ez37-programme.css', 'ez37-bhero.css', 'ez37-leadership.css', 'ez37-components.css', 'ez37-pcert.css', 'ez37-cases.css', 'ez37-group.css', 'ez37-oto.css' ) );
WP_CLI::success( 'Assessments v2 built: ' . get_permalink( $page->ID ) );
