<?php
/**
 * EZ37 redesign — build the BLOG SINGLE POST template (blog-sample-post-v2). LOCAL DEVELOPMENT ONLY.
 *
 * A fully styled SAMPLE article (placeholder text) that shows the single-post design: featured image, category,
 * title, meta, "In brief" box, body (headings, quote, list), share row, call-to-action band, previous/next
 * articles, and the filter sidebar (links back to the Blog with the filter applied).
 * When real posts exist this becomes a WordPress single template fed by the post's fields.
 *
 *   ddev exec wp --path=/var/www/html/wordpress eval-file /var/www/html/bin/blog-single-local.php
 *   (then run blog-local.php so the blog cards link to this page)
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

$css   = array( 'ez37-redesign.css', 'ez37-home.css', 'ez37-bhero.css', 'ez37-components.css', 'ez37-blog.css' );
$sol   = ezh_media_dir( 'solutions', '_ez37_solutions' );
$posts = require __DIR__ . '/data/blog-posts.php';
$post  = $posts[0];
$prev  = $posts[ count( $posts ) - 1 ];
$next  = $posts[1];

$slug = 'blog-sample-post';
$page = get_page_by_path( $slug . '-v2', OBJECT, 'page' );
if ( ! $page ) {
	$id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'private', 'post_title' => 'Blog Post (sample)', 'post_name' => $slug . '-v2' ), true );
	if ( is_wp_error( $id ) ) {
		WP_CLI::error( $id->get_error_message() );
	}
	update_post_meta( $id, '_wp_page_template', 'elementor_header_footer' );
	$page = get_post( $id );
}

$blog = ezh_url( 'blog' );
$cats = array();
$tags = array();
foreach ( $posts as $p ) {
	$cats[ $p[1] ] = ( $cats[ $p[1] ] ?? 0 ) + 1;
	foreach ( $p[2] as $t ) {
		$tags[ $t ] = ( $tags[ $t ] ?? 0 ) + 1;
	}
}
ksort( $cats );
ksort( $tags );
$cat_html = '';
foreach ( $cats as $name => $n ) {
	$cat_html .= '<li><a class="ezb-cat" href="' . esc_url( add_query_arg( 'cat', rawurlencode( $name ), $blog ) ) . '"><span>' . esc_html( $name ) . '</span><b>' . (int) $n . '</b></a></li>';
}
$tag_html = '';
foreach ( $tags as $name => $n ) {
	$tag_html .= '<a class="ezb-tag" href="' . esc_url( add_query_arg( 'tag', rawurlencode( $name ), $blog ) ) . '">' . esc_html( $name ) . '</a>';
}

$svg_in   = '<svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor" aria-hidden="true"><path d="M4.98 3.5a2.5 2.5 0 1 1 0 5 2.5 2.5 0 0 1 0-5ZM3 9.75h4V21H3V9.75Zm6.5 0h3.8v1.54h.06c.53-.95 1.83-1.95 3.77-1.95 4.03 0 4.77 2.55 4.77 5.87V21h-4v-5.1c0-1.22-.02-2.78-1.74-2.78-1.74 0-2 1.33-2 2.69V21h-4V9.75Z"/></svg>';
$svg_mail = '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="0"/><path d="m3 7 9 6 9-6"/></svg>';
$svg_link = '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 14a4 4 0 0 0 5.66 0l3-3a4 4 0 0 0-5.66-5.66l-1 1"/><path d="M14 10a4 4 0 0 0-5.66 0l-3 3a4 4 0 0 0 5.66 5.66l1-1"/></svg>';

$img = $sol[ $post[4] ] ?? '';

$article = '<article class="ezbp-art">'
	. '<nav class="ezbp-crumb" aria-label="Breadcrumb"><a href="' . esc_url( ezh_url( 'home' ) ) . '">Home</a><span>&rsaquo;</span><a href="' . esc_url( $blog ) . '">Blog</a><span>&rsaquo;</span><a href="' . esc_url( add_query_arg( 'cat', rawurlencode( $post[1] ), $blog ) ) . '">' . esc_html( $post[1] ) . '</a></nav>'
	. ( $img ? '<figure class="ezbp-feat"><img src="' . esc_url( $img ) . '" alt=""></figure>' : '' )
	. '<a class="ezbp-cat" href="' . esc_url( add_query_arg( 'cat', rawurlencode( $post[1] ), $blog ) ) . '">' . esc_html( $post[1] ) . '</a>'
	. '<h1>' . esc_html( $post[0] ) . '</h1>'
	. '<p class="ezbp-meta"><span>By EZ37 Solutions</span><i></i><span>Sample article: placeholder text</span></p>'
	. '<div class="ezbp-brief"><h2>In brief</h2><p>This is placeholder text that shows how the in-brief summary looks. Replace it with two or three sentences that tell the reader what the article covers and why it matters to them.</p><p>A second paragraph is optional, for context such as who the article is for.</p></div>'
	. '<div class="ezbp-body">'
	. '<h3>A question or sub-heading in bold sets up each section</h3>'
	. '<p>Placeholder body text. This paragraph shows the reading size, line length and spacing for long-form articles. Real articles will replace it. Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod tempor incididunt ut labore et dolore magna aliqua.</p>'
	. '<p>Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris nisi ut aliquip ex ea commodo consequat. Duis aute irure dolor in reprehenderit in voluptate velit esse cillum dolore eu fugiat nulla pariatur.</p>'
	. '<blockquote><p>Placeholder pull quote: a single sentence from the article that is worth remembering.</p><cite>Name of the person quoted</cite></blockquote>'
	. '<h3>A second sub-heading</h3>'
	. '<p>Excepteur sint occaecat cupidatat non proident, sunt in culpa qui officia deserunt mollit anim id est laborum. Sed ut perspiciatis unde omnis iste natus error sit voluptatem accusantium doloremque laudantium.</p>'
	. '<ul><li>A bulleted point that shows how lists look in an article</li><li>A second point, so the spacing between items can be checked</li><li>A third point</li></ul>'
	. '<p>A closing paragraph that leads the reader towards the next step. <a href="' . esc_url( ezh_url( 'solutions' ) ) . '">Explore our solutions</a>.</p>'
	. '</div>'
	. '<div class="ezbp-share"><span>Share this article</span>'
	. '<a class="ezbp-share__b" data-share="in" href="#" target="_blank" rel="noopener" aria-label="Share on LinkedIn">' . $svg_in . '</a>'
	. '<a class="ezbp-share__b" data-share="mail" href="#" aria-label="Share by email">' . $svg_mail . '</a>'
	. '<button type="button" class="ezbp-share__b" data-share="copy" aria-label="Copy link">' . $svg_link . '</button><em class="ezbp-share__ok" hidden>Link copied</em></div>'
	. '<section class="ezbp-cta"><span>Find your path</span><h2>Ready To Start <b>Your Journey?</b></h2><p>Talk to us about the coaching, certification or leadership programme that fits your goals.</p>'
	. '<div class="ezbp-cta__row"><a class="ez37-btn" href="' . esc_url( ezh_calendly_url() ) . '" target="_blank" rel="noopener">Book a discovery call ' . ezh_i( 'arrow' ) . '</a><a class="ezbp-cta__link" href="' . esc_url( ezh_url( 'solutions' ) ) . '">Or explore our solutions</a></div></section>'
	. '<nav class="ezbp-pn" aria-label="More articles"><a class="ezbp-pn__a" href="' . esc_url( ezh_url( $slug ) ) . '"><small>&larr; Previous article</small><b>' . esc_html( $prev[0] ) . '</b></a>'
	. '<a class="ezbp-pn__a ezbp-pn__a--next" href="' . esc_url( ezh_url( $slug ) ) . '"><small>Next article &rarr;</small><b>' . esc_html( $next[0] ) . '</b></a></nav>'
	. '</article>';

$side = '<aside class="ezb-side" aria-label="Browse the blog"><div class="ezb-side__head"><h2>Filters</h2></div>'
	. '<h3>Categories</h3><ul class="ezb-cats">' . $cat_html . '</ul><h3>Keywords</h3><div class="ezb-tags">' . $tag_html . '</div></aside>';

$js = '(function(){var r=document.getElementById("ezbp");if(!r){return;}var u=encodeURIComponent(location.href),t=encodeURIComponent(document.title);'
	. 'var li=r.querySelector("[data-share=in]"),ml=r.querySelector("[data-share=mail]"),cp=r.querySelector("[data-share=copy]"),ok=r.querySelector(".ezbp-share__ok");'
	. 'if(li){li.href="https://www.linkedin.com/sharing/share-offsite/?url="+u;}if(ml){ml.href="mailto:?subject="+t+"&body="+u;}'
	. 'if(cp){cp.addEventListener("click",function(){var done=function(){ok.hidden=false;setTimeout(function(){ok.hidden=true;},2200);};if(navigator.clipboard){navigator.clipboard.writeText(location.href).then(done);}else{var i=document.createElement("input");i.value=location.href;document.body.appendChild(i);i.select();document.execCommand("copy");i.remove();done();}});}})();';

$sections   = array();
$sections[] = ezh_section( 'ezbp-sec', ezh_nav_switch() . '<div class="ezbp" id="ezbp"><div class="ezbp-wrap">' . $article . $side . '</div><script>' . $js . '</script></div>' );
ezh_save_page( $page->ID, $sections, $css );

WP_CLI::success( 'Blog single page built: ' . get_permalink( $page->ID ) );
