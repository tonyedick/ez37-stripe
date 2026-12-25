<?php
/**
 * Editability report: for every page built with Elementor, how many native widgets (editable in the panel) and how many raw
 * HTML widgets (editable only as code) it has. Writes build/editable-report.md so it can be compared with the design. LOCAL/READ-ONLY.
 *   ddev exec wp --path=/var/www/html/wordpress eval-file /var/www/html/bin/check-editable-local.php
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit( "Run this with WP-CLI eval-file.\n" );
}
$walk = static function ( array $els, array &$count, array &$notes ) use ( &$walk ): void {
	foreach ( $els as $e ) {
		if ( 'widget' === ( $e['elType'] ?? '' ) ) {
			$t = (string) ( $e['widgetType'] ?? '?' );
			if ( 'html' === $t ) {
				$h     = (string) ( $e['settings']['html'] ?? '' );
				$plain = trim( wp_strip_all_tags( preg_replace( '#<(script|style|svg)\b.*?</\1>#is', '', $h ) ) );
				if ( '' === $plain && false === stripos( $h, '<img' ) ) {
					$count['helper']++; // decoration or a hidden marker, no words in it
				} elseif ( ( preg_match( '#<(form|script|canvas|iframe|video)\b#i', $h ) || false !== strpos( $h, 'ezmc-chart' ) ) ) {
					$count['part']++; // a working part (form, script, video)
					$notes[] = 'part: ' . substr( $plain, 0, 50 );
				} else {
					$count['html']++;
					$notes[] = 'CODE: ' . substr( $plain, 0, 60 );
				}
			} else {
				$count['native']++;
			}
		}
		if ( ! empty( $e['elements'] ) ) {
			$walk( $e['elements'], $count, $notes );
		}
	}
};
$pages = get_posts( array( 'post_type' => 'page', 'post_status' => array( 'publish', 'private', 'draft' ), 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC' ) );
$rows  = array();
foreach ( $pages as $p ) {
	$raw = get_post_meta( $p->ID, '_elementor_data', true );
	$d   = is_string( $raw ) ? json_decode( $raw, true ) : null;
	if ( ! is_array( $d ) ) {
		continue;
	}
	$c = array( 'native' => 0, 'html' => 0, 'helper' => 0, 'part' => 0 );
	$n = array();
	$walk( $d, $c, $n );
	$rows[] = array( $p->post_title, $p->post_name, $p->post_status, $c['native'], $c['html'], get_permalink( $p->ID ), $c['part'], $n );
}
$md  = "# Editability report (" . gmdate( 'j M Y H:i' ) . " UTC)\n\nNative = editable in the Elementor panel. HTML = raw code widget (editable only as code). A page is fully editable when HTML is 0.\n\n| Page | Address | Status | Native widgets | Code widgets (content) | Working parts (forms, scripts) | Fully editable |\n|---|---|---|---|---|---|---|\n";
$bad = 0;
foreach ( $rows as $r ) {
	$ok  = 0 === $r[4];
	$bad += $ok ? 0 : 1;
	$md .= sprintf( "| %s | %s | %s | %d | %d | %d | %s |\n", $r[0], $r[1], $r[2], $r[3], $r[4], $r[6], $ok ? 'Yes' : 'NO' );
	if ( ! $ok ) {
		foreach ( $r[7] as $note ) {
			if ( 0 === strpos( $note, 'CODE' ) ) {
				$md .= '|  | still code: ' . str_replace( '|', '/', $note ) . " | | | | | |\n";
			}
		}
	}
	WP_CLI::log( sprintf( '%-48s native %-4d code %-3d parts %-2d %s', $r[0], $r[3], $r[4], $r[6], $ok ? 'OK' : '<-- ' . implode( ' / ', array_slice( array_filter( $r[7], static fn( $x ) => 0 === strpos( $x, 'CODE' ) ), 0, 2 ) ) ) );
}
wp_mkdir_p( '/var/www/html/build' );
file_put_contents( '/var/www/html/build/editable-report.md', $md );
WP_CLI::success( count( $rows ) . ' pages checked; ' . $bad . ' still have HTML widgets. Report: build/editable-report.md' );
