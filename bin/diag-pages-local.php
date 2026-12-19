<?php
/** Local diagnostic (read-only): list pages matching "Coach Certification". */
if ( ! defined( 'WP_CLI' ) ) { exit; }
$r = get_posts( array( 'post_type' => 'page', 'post_status' => 'any', 's' => 'Coach Certification', 'numberposts' => -1 ) );
foreach ( $r as $p ) {
	echo $p->ID, ' | ', $p->post_status, ' | ', $p->post_name, ' | ', get_permalink( $p ), "\n";
}
echo 'link mode: ', get_option( 'ez37_link_mode', 'normal' ), "\n";
echo 'ezh_url: ', ezh_url_safe(), "\n";
function ezh_url_safe() { require_once __DIR__ . '/lib/ezh-lib.php'; return ezh_url( 'coach-certification' ); }
