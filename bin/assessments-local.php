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

$band = static function ( array $b, string $img, string $alt, bool $flip ) use ( $contact ): string {
	$paras = '';
	foreach ( $b['text'] as $i => $t ) {
		$paras .= '<p' . ( 0 === $i ? '' : '' ) . '>' . str_replace( '%CONTACT%', esc_url( $contact ), $t ) . '</p>';
	}
	$text  = '<div class="ezl-band__text"><span class="ezpg-eyebrow">' . esc_html( $b['eyebrow'] ) . '</span><h2>' . $b['title'] . '</h2>' . $paras . '</div>';
	$media = '<div class="ezl-band__media">' . ( $img ? '<img class="ezl-band__img" src="' . esc_url( $img ) . '" alt="' . esc_attr( $alt ) . '" loading="lazy">' : '' ) . '</div>';
	return '<div class="ezl-band__grid">' . ( $flip ? $media . $text : $text . $media ) . '</div>';
};

$sections   = array();
$sections[] = ezh_banner_hero( 'Assessments', $d['banner_lead'], array(), $sol['solutions-hero'] ?? '', 'Colleagues in a meeting', array( array( 'Solutions', ezh_url( 'solutions' ) ), 'Assessments' ), true );
$sections[] = ezh_section( 'ezc-oto ezas-two ezhr-plain', ezo_html_section( $d['intro'] ) );
$sections[] = ezh_section( 'ezc-about ezhr-plain', ezm_html_about( $d['360'] ) );
$sections[] = ezh_section( 'ezl-band ezhr-band is-flip', $band( $d['disc'], $sol['coaching-skills-leaders'] ?? '', 'Leaders in a coaching conversation', true ) );
$sections[] = ezh_section( 'ezl-band ezhr-band', $band( $d['wave'], $sol['assessment-services'] ?? '', 'People around a meeting table', false ) );
$sections[] = ezh_section( 'ezc-about ezhr-plain', ezm_html_about( $d['mercer'] ) );
$sections[] = ezh_section( 'ezas-cta', '<div class="ezc-wrap"><p class="ezo-cta"><a class="ez37-btn ez37-btn--lg" href="' . esc_url( $contact ) . '">' . esc_html( $d['cta'] ) . ' ' . ezh_i( 'arrow' ) . '</a></p></div>' );

ezh_save_page( $page->ID, $sections, array( 'ez37-redesign.css', 'ez37-home.css', 'ez37-programme.css', 'ez37-bhero.css', 'ez37-leadership.css', 'ez37-components.css', 'ez37-pcert.css', 'ez37-cases.css', 'ez37-group.css', 'ez37-oto.css' ) );
WP_CLI::success( 'Assessments v2 built: ' . get_permalink( $page->ID ) );
