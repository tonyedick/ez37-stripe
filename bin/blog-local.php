<?php
/**
 * EZ37 redesign — build the BLOG page (blog-v2). LOCAL DEVELOPMENT ONLY.
 *
 * Layout: banner hero, then a filter sidebar (Categories + Keywords) beside a search bar and a three-column card grid
 * with client-side filtering, search and pagination. The posts below are PLACEHOLDERS (no real blog posts exist yet).
 * To add a post: add a row to $posts. When real posts exist in WordPress this section can be driven from WP_Query instead.
 *
 *   ddev exec wp --path=/var/www/html/wordpress eval-file /var/www/html/bin/blog-local.php
 *
 * Run header-footer-local.php first (it creates the blog-v2 page).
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

$css = array( 'ez37-redesign.css', 'ez37-home.css', 'ez37-bhero.css', 'ez37-components.css', 'ez37-simple.css', 'ez37-blog.css' );
$sol = ezh_media_dir( 'solutions', '_ez37_solutions' );
$hi  = ezh_media_dir( 'hero', '_ez37_hero' );

$page = get_page_by_path( 'blog-v2', OBJECT, 'page' );
if ( ! $page ) {
	WP_CLI::error( 'blog-v2 page not found. Run header-footer-local.php first.' );
}

/* ---- Placeholder posts: title, category, keywords, excerpt, image key ---- */
$posts = require __DIR__ . '/data/blog-posts.php';

/* ---- Counts for the sidebar ---- */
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

$cat_html = '<li><button type="button" class="ezb-cat is-on" data-cat-btn="all" aria-pressed="true"><span>All posts</span><b>' . count( $posts ) . '</b></button></li>';
foreach ( $cats as $name => $n ) {
	$cat_html .= '<li><button type="button" class="ezb-cat" data-cat-btn="' . esc_attr( $name ) . '" aria-pressed="false"><span>' . esc_html( $name ) . '</span><b>' . (int) $n . '</b></button></li>';
}
$tag_html = '';
foreach ( $tags as $name => $n ) {
	$tag_html .= '<button type="button" class="ezb-tag" data-tag-btn="' . esc_attr( $name ) . '" aria-pressed="false">' . esc_html( $name ) . '</button>';
}

$single = ezh_url( 'blog-sample-post' );
$cards  = '';
foreach ( $posts as $p ) {
	$img    = $sol[ $p[4] ] ?? '';
	$cards .= '<article class="ezb-card" data-cat="' . esc_attr( $p[1] ) . '" data-tags="' . esc_attr( implode( '|', $p[2] ) ) . '">'
		. '<a class="ezb-card__img" href="' . esc_url( $single ) . '" tabindex="-1" aria-hidden="true">' . ( $img ? '<img src="' . esc_url( $img ) . '" alt="" loading="lazy">' : '' ) . '</a>'
		. '<div class="ezb-card__body"><span class="ezb-card__cat">' . esc_html( $p[1] ) . '</span>'
		. '<h3><a href="' . esc_url( $single ) . '">' . esc_html( $p[0] ) . '</a></h3><p>' . esc_html( $p[3] ) . '</p>'
		. '<a class="ez37-btn-link" href="' . esc_url( $single ) . '"><span>Read more</span>' . ezh_i( 'arrow' ) . '</a></div></article>';
}

$js = '(function(){var r=document.getElementById("ezb");if(!r){return;}'
	. 'var cards=[].slice.call(r.querySelectorAll(".ezb-card")),cb=[].slice.call(r.querySelectorAll("[data-cat-btn]")),tb=[].slice.call(r.querySelectorAll("[data-tag-btn]")),'
	. 'q=r.querySelector(".ezb-search input"),empty=r.querySelector(".ezb-empty"),pager=r.querySelector(".ezb-pager"),count=r.querySelector(".ezb-count"),clr=r.querySelector(".ezb-clear"),grid=r.querySelector(".ezb-grid"),'
	. 'PER=9,page=1,cat="all",tag="",term="";'
	. 'function ok(c){var a=cat==="all"||c.getAttribute("data-cat")===cat,b=!tag||("|"+c.getAttribute("data-tags")+"|").indexOf("|"+tag+"|")>-1,d=!term||c.textContent.toLowerCase().indexOf(term)>-1;return a&&b&&d;}'
	. 'function render(){var m=cards.filter(ok),pages=Math.max(1,Math.ceil(m.length/PER));if(page>pages){page=pages;}'
	. 'cards.forEach(function(c){c.hidden=true;});m.slice((page-1)*PER,page*PER).forEach(function(c){c.hidden=false;});'
	. 'empty.hidden=m.length>0;count.textContent=m.length+(m.length===1?" post":" posts");clr.hidden=(cat==="all"&&!tag&&!term);'
	. 'pager.innerHTML="";pager.hidden=pages<2;if(pages>1){for(var i=1;i<=pages;i++){var b=document.createElement("button");b.type="button";b.textContent=i;if(i===page){b.className="is-on";b.setAttribute("aria-current","page");}(function(n){b.addEventListener("click",function(){page=n;render();grid.scrollIntoView({behavior:"smooth",block:"start"});});})(i);pager.appendChild(b);}}}'
	. 'cb.forEach(function(b){b.addEventListener("click",function(){cat=b.getAttribute("data-cat-btn");cb.forEach(function(x){var on=x===b;x.classList.toggle("is-on",on);x.setAttribute("aria-pressed",on?"true":"false");});page=1;render();});});'
	. 'tb.forEach(function(b){b.addEventListener("click",function(){var v=b.getAttribute("data-tag-btn");tag=(tag===v)?"":v;tb.forEach(function(x){var on=x.getAttribute("data-tag-btn")===tag;x.classList.toggle("is-on",on);x.setAttribute("aria-pressed",on?"true":"false");});page=1;render();});});'
	. 'r.querySelector(".ezb-search").addEventListener("submit",function(e){e.preventDefault();term=q.value.trim().toLowerCase();page=1;render();});'
	. 'q.addEventListener("input",function(){term=q.value.trim().toLowerCase();page=1;render();});'
	. 'clr.addEventListener("click",function(){cat="all";tag="";term="";q.value="";cb.forEach(function(x){var on=x.getAttribute("data-cat-btn")==="all";x.classList.toggle("is-on",on);x.setAttribute("aria-pressed",on?"true":"false");});tb.forEach(function(x){x.classList.remove("is-on");x.setAttribute("aria-pressed","false");});page=1;render();});'
	. 'var u=new URLSearchParams(location.search),uc=u.get("cat"),ut=u.get("tag");if(uc){cb.forEach(function(x){if(x.getAttribute("data-cat-btn")===uc){x.click();}});}if(ut){tb.forEach(function(x){if(x.getAttribute("data-tag-btn")===ut){x.click();}});}'
	. 'render();})();';

$arrow = ezh_i( 'arrow' );
$body  = '<div class="ezb" id="ezb"><div class="ezb-wrap">'
	. '<aside class="ezb-side" aria-label="Filter posts"><div class="ezb-side__head"><h2>Filters</h2><button type="button" class="ezb-clear" hidden>Clear all</button></div>'
	. '<h3>Categories</h3><ul class="ezb-cats">' . $cat_html . '</ul>'
	. '<h3>Keywords</h3><div class="ezb-tags">' . $tag_html . '</div></aside>'
	. '<div class="ezb-main"><form class="ezb-search" role="search" onsubmit="return false"><label class="screen-reader-text" for="ezb-q">Search the blog</label><input id="ezb-q" type="search" placeholder="Search the blog..." autocomplete="off"><button class="ez37-btn" type="submit">Search</button></form>'
	. '<p class="ezb-count" aria-live="polite"></p>'
	. '<div class="ezb-grid">' . $cards . '</div>'
	. '<p class="ezb-empty" hidden>No posts match your filters. Try a different keyword or <b>clear all filters</b>.</p>'
	. '<nav class="ezb-pager" aria-label="Pagination" hidden></nav></div></div><script>' . $js . '</script></div>';

$sections   = array();
$sections[] = ezh_banner_hero( 'Blog', 'Practical insights on coaching, leadership, learning and organisational performance.', array(), $hi['banner-2'] ?? '', '', 'Blog', true );
$sections[] = ezh_section( 'ezb-sec', $body );
$testi_imgs  = ezh_media_dir( 'testimonials', '_ez37_testi' );
$sections[] = ezh_section_testimonials( $testi_imgs );
ezh_save_page( $page->ID, $sections, $css );

WP_CLI::success( 'Blog page built: ' . get_permalink( $page->ID ) );
