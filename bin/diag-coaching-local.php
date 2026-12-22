<?php
/** Read-only diagnosis of the Coaching page links. LOCAL ONLY. Run: ddev exec wp --path=/var/www/html/wordpress eval-file /var/www/html/bin/diag-coaching-local.php */
if ( ! defined( 'ABSPATH' ) ) {
	exit( "Run with WP-CLI eval-file.\n" );
}
if ( false === strpos( home_url(), 'ddev.site' ) ) {
	WP_CLI::error( 'Local DDEV only.' );
}
echo 'link mode: ', get_option( 'ez37_link_mode', 'normal' ), "\n";
$p = get_post( 3769 );
echo 'post 3769: ', $p ? $p->post_type . ' / ' . $p->post_status . ' / ' . $p->post_name . ' / "' . $p->post_title . '"' : 'DOES NOT EXIST', "\n";
$q = new WP_Query( array( 'post_type' => 'any', 'post_status' => 'any', 'posts_per_page' => 50, 's' => '', 'name__in' => array( 'coaching-v2', 'coaching-editable-v2', 'coaching-old-v2' ) ) );
foreach ( $q->posts as $x ) {
	$c = (string) get_post_meta( $x->ID, '_elementor_data', true ) . $x->post_content;
	printf( "%d  %-24s %-8s anchors(group/one-to-one/team): %s/%s/%s  built: %s\n", $x->ID, $x->post_name, $x->post_status, false !== strpos( $c, 'id=\"group\"' ) || false !== strpos( $c, 'id=\\"group\\"' ) ? 'yes' : 'no', false !== strpos( $c, 'one-to-one' ) ? 'yes' : 'no', false !== strpos( $c, 'id=\\"team\\"' ) || false !== strpos( $c, 'id=\"team\"' ) ? 'yes' : 'no', false !== strpos( $c, 'Coaching that turns intent' ) ? 'new design' : 'placeholder/old' );
}
echo "permalink structure: '", get_option( 'permalink_structure' ), "'\n";
$m = wp_get_nav_menu_object( 'New Design Footer Solutions' );
if ( $m ) {
	foreach ( wp_get_nav_menu_items( $m->term_id ) as $i ) {
		if ( false !== stripos( $i->title, 'Coaching' ) ) {
			echo 'footer: ', $i->title, ' -> ', $i->url, "\n";
		}
	}
}
