<?php
/**
 * Link check for the header, mega menu and footer. LOCAL ONLY, read-only: changes nothing.
 * Lists every link and flags: no destination ('#'), page not published, page not found, and links that
 * point at the old/other design than the current link mode.
 *   ddev exec wp --path=/var/www/html/wordpress eval-file /var/www/html/bin/check-links-local.php
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit( "Run this with WP-CLI eval-file.\n" );
}
if ( 'local' !== wp_get_environment_type() && false === strpos( home_url(), 'ddev.site' ) ) {
	WP_CLI::error( 'Refusing to run: this does not look like the local DDEV site.' );
}
$mode  = get_option( 'ez37_link_mode', 'normal' );
$bad   = 0;
$check = static function ( string $where, string $label, string $url ) use ( &$bad, $mode ): void {
	$flag = '';
	$u    = html_entity_decode( $url );
	if ( '' === $u || '#' === $u ) {
		$flag = 'no destination (intentional for Group/Team Coaching fly-out items only)';
	} elseif ( 0 === strpos( $u, home_url() ) || 0 === strpos( $u, '/' ) ) {
		$base = strtok( $u, '#' );
		$id   = url_to_postid( $base );
		if ( ! $id && trailingslashit( $base ) !== trailingslashit( home_url() ) ) {
			$flag = 'NOT FOUND';
		} elseif ( $id ) {
			$p = get_post( $id );
			if ( 'publish' !== $p->post_status ) {
				$flag = 'NOT PUBLISHED (' . $p->post_status . ')';
			} elseif ( 'editable' === $mode && ! preg_match( '/-editable(-v2)?\/?$/', $p->post_name ) && preg_match( '/-v2$/', $p->post_name ) ) {
				$flag = 'points at normal design while link mode is editable';
			} elseif ( 'normal' === $mode && preg_match( '/-editable/', $p->post_name ) ) {
				$flag = 'points at editable design while link mode is normal';
			}
		}
	}
	if ( $flag ) {
		++$bad;
	}
	WP_CLI::line( sprintf( '%s %-14s %-48s %s%s', $flag ? '[!!]' : '[ok]', $where, mb_substr( $label, 0, 48 ), $u, $flag ? "   <-- $flag" : '' ) );
};

WP_CLI::line( "Link mode: {$mode}\n" );
foreach ( wp_get_nav_menus() as $m ) {
	if ( 0 !== strpos( $m->name, 'New Design' ) ) {
		continue;
	}
	foreach ( (array) wp_get_nav_menu_items( $m->term_id ) as $it ) {
		$check( 'menu:' . str_replace( 'New Design ', '', $m->name ), wp_strip_all_tags( $it->title ), (string) $it->url );
	}
}
// Links written directly into header / footer templates (mega menu, fly-out, contact, legal bar).
$tpls = get_posts( array( 'post_type' => 'elementor_library', 'post_status' => 'publish', 'numberposts' => -1 ) );
foreach ( $tpls as $t ) {
	$json = (string) get_post_meta( $t->ID, '_elementor_data', true );
	if ( '' === $json ) {
		continue;
	}
	$json = str_replace( '\\/', '/', $json );
	preg_match_all( '/<a\b[^>]*href=\\\\?"([^"\\\\]+)\\\\?"[^>]*>(.*?)<\/a>/s', $json, $mm, PREG_SET_ORDER );
	$seen = array();
	foreach ( $mm as $m ) {
		$k = $m[1] . '|' . wp_strip_all_tags( stripcslashes( $m[2] ) );
		if ( isset( $seen[ $k ] ) || 0 === strpos( $m[1], 'mailto:' ) || 0 === strpos( $m[1], 'tel:' ) || 0 === strpos( $m[1], 'http' ) && 0 !== strpos( $m[1], home_url() ) ) {
			continue;
		}
		$seen[ $k ] = 1;
		$check( 'tpl:' . mb_substr( $t->post_title, 0, 9 ), trim( wp_strip_all_tags( stripcslashes( $m[2] ) ) ), $m[1] );
	}
}
WP_CLI::success( $bad ? "{$bad} link(s) need a look (marked [!!])." : 'All links resolve to published pages.' );
