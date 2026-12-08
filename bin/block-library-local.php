<?php
/**
 * EZ37 redesign — build the BLOCK LIBRARY and STARTER PAGE TEMPLATES in Elementor. LOCAL DEVELOPMENT ONLY.
 *
 * Creates saved Elementor templates (Templates > Saved Templates) the web master can insert with one click:
 *   - "EZ37 Block: ..."  one template per reusable section (banner, story split, chart, stat cards, tiles, call to action ...)
 *   - "EZ37 Page: ..."   complete starter pages (case study, interview, programme) to start a new page from.
 * Safe to re-run: templates are matched on their "_ez37_block" key and rebuilt (nothing else is touched).
 * The text and images in the blocks are placeholders; the styling comes from the CSS classes on each container, so keep those.
 *
 *   ddev exec wp --path=/var/www/html/wordpress eval-file /var/www/html/bin/block-library-local.php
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

// Elementor only saves templates for a logged-in user; WP-CLI has none, so act as the first administrator (local dev only).
$ez37_admins = get_users( array( 'role' => 'administrator', 'number' => 1, 'orderby' => 'ID', 'fields' => 'ID' ) );
if ( ! $ez37_admins ) {
	WP_CLI::error( 'No administrator user found.' );
}
wp_set_current_user( (int) $ez37_admins[0] );

require_once __DIR__ . '/lib/ezh-lib.php';
require_once __DIR__ . '/lib/ezn-lib.php';
require_once __DIR__ . '/lib/ezm-lib.php';

$imgs = ezh_media_dir( 'cases', '_ez37_case_img' );
$img  = $imgs['case-team-coaching-hd'] ?? ( $imgs ? reset( $imgs ) : '' );
$book = ezh_calendly_url();

/* ---- Placeholder content ---- */
$lorem = 'Replace this text with your own. Keep it short and specific.';
$about = array(
	'lead'      => 'Write a short introduction to the programme: who it is for and what it helps people do.',
	'list_in'   => 'On completing the programme, participants are able to:',
	'list'      => array( 'first outcome, written as an action', 'second outcome, written as an action', 'third outcome, written as an action' ),
	'who_label' => 'Who it&rsquo;s for',
	'who'       => 'describe the audience here.',
);
$impact = array(
	'lead'         => 'Summarise the measured result in one or two sentences.',
	'chart'        => array(
		'title'    => 'Chart title: say what changed',
		'subtitle' => 'Who was assessed: average assessment score (%)',
		'caption'  => 'Group average assessment scores (%), before and after the programme',
		'focus'    => array( 'Highlighted measure', 'lower is better', 70, 50 ),
		'rows'     => array( array( 'Skill one', 60, 88 ), array( 'Skill two', 62, 85 ), array( 'Skill three', 65, 90 ) ),
	),
	'recommend'    => 'Add a sentence about the evaluation or recommendation result.',
	'panels_title' => 'Participant evaluation at the end of the programme',
	'panels'       => array(
		array( 'label' => 'Net Promoter Score', 'value' => '+100', 'text' => 'the highest score possible', 'sub' => 'x of x scored 9 or 10' ),
		array( 'label' => 'Overall rating', 'value' => '100%', 'text' => 'say what the percentage means' ),
		array( 'label' => 'Another measure', 'value' => '90%', 'text' => 'say what the percentage means' ),
	),
);
$outcome = array(
	'stat'  => array( '80%', 'headline result, in one line' ),
	'lead'  => 'Introduce the results in one sentence, then list them below:',
	'items' => array(
		array( 'Result one', $lorem ),
		array( 'Result two', $lorem ),
		array( 'Result three', $lorem ),
	),
);
$crumb = array( array( 'Section name', home_url( '/' ), true ), 'This page' );

/* ---- Pieces ---- */
$banner = static fn(): array => ezn_section_bhero( 'Page title', $img, 'Describe the banner image', $crumb, 'One line that says what this page is about.' );
$story  = static fn() => ezn_section_story( $img, 'Describe the image', 'Client or person name', array( $lorem ), array( $lorem ), 'A short summary of the story in two or three sentences.' );
$cta    = static fn(): array => ezn_section_cta_band( 'Want Results <span class="ez37-hl">Like These?</span>', 'One supporting sentence, then a button.', 'Book a discovery call', $book );

$interview = static function () use ( $img ): array {
	$who   = array(
		ezn_con( array( ezn_heading( 'AB', 'div', 'ezt-initials ezn-t' ) ), 'ezt-int__img' ),
		ezn_heading( 'Full name', 'div', 'ezt-int__name ezn-t' ),
		ezn_text( '<p>Job title</p>', 'ezt-int__role ezn-t' ),
		ezn_text( '<p>Organisation</p>', 'ezt-int__org ezn-t' ),
		ezn_text( '<p>Category</p>', 'ezt-tagw ezn-t' ),
		ezn_button( 'View LinkedIn profile', 'https://www.linkedin.com/', '', true, 'ezt-linkedin' ),
	);
	$body  = array(
		ezn_heading( 'A short <span class="ez37-hl">interview</span>', 'h2', 'ezh-h2 ezn-t' ),
		ezn_widget( 'video', array( 'video_type' => 'youtube', 'youtube_url' => '', 'yt_privacy' => 'yes', 'rel' => '', 'aspect_ratio' => '169', '_css_classes' => 'eztv' ) ),
	);
	foreach ( array( 'First question?', 'Second question?', 'Third question?' ) as $q ) {
		$body[] = ezn_con( array( ezn_heading( $q, 'h3', 'ezt-q__h ezn-t' ), ezn_text( '<p>Answer goes here.</p>', 'ezt-q__a ezn-t' ) ), 'ezt-q' );
	}
	return ezn_section( 'ezt-int', array( ezn_con( array( ezn_con( $who, 'ezt-int__who' ), ezn_con( $body, 'ezt-int__body' ) ), 'ezt-int__grid' ) ) );
};
$prevnext = static function (): array {
	$nav = array(
		ezn_text( '<p><a class="ezt-pn" href="#"><small>Previous in Category</small>Previous person</a></p>', 'ezt-pnbox' ),
		ezn_text( '<p><a class="ezt-pn is-next" href="#"><small>Next in Category</small>Next person</a></p>', 'ezt-pnbox is-next' ),
	);
	return ezn_section( 'ezt-pnav', array( ezn_con( $nav, 'ezt-pnav__row', array( 'flex_direction' => 'row' ) ), ezn_text( '<p><a class="ez37-btn-link" href="#"><span>Back to all testimonials</span> &rarr;</a></p>', 'ezt-backlink' ) ) );
};

/* ---- Library: key => [ title, type, builder returning a list of top-level elements ] ---- */
$blocks = array(
	'block-banner'       => array( 'EZ37 Block: Page banner (title, breadcrumb, image)', 'container', static fn() => array( $banner() ) ),
	'block-story'        => array( 'EZ37 Block: Image and story (At a glance, Need, Intervention)', 'container', static fn() => array( $story() ) ),
	'block-about'        => array( 'EZ37 Block: About the programme (intro, checklist, who it is for)', 'container', static fn() => array( ezm_native_about( $about ) ) ),
	'block-impact'       => array( 'EZ37 Block: Measured impact (before/after chart and score cards)', 'container', static fn() => array( ezm_native_impact( $impact ) ) ),
	'block-outcome'      => array( 'EZ37 Block: Outcome cards (numbered results)', 'container', static fn() => array( ezn_section_outcome( $outcome, 'More case studies', home_url( '/' ) ) ) ),
	'block-tiles'        => array( 'EZ37 Block: Tile grid (case study / item cards)', 'container', static fn() => array( ezn_section_cases_list( 'Section <span class="ez37-hl">Title</span>', 'One sentence introducing the tiles.', array( array( 'First item', 'Short description.', $img, '#' ), array( 'Second item', 'Short description.', $img, '#' ), array( 'Third item', 'Short description.', $img, '#' ) ), $img ) ) ),
	'block-quote'        => array( 'EZ37 Block: Quote', 'container', static fn() => array( ezn_section_quote( 'Place the quotation here.', 'Name, role, organisation' ) ) ),
	'block-interview'    => array( 'EZ37 Block: Interview (details card, video, questions and answers)', 'container', static fn() => array( $interview() ) ),
	'block-prevnext'     => array( 'EZ37 Block: Previous / Next navigation', 'container', static fn() => array( $prevnext() ) ),
	'block-cta'          => array( 'EZ37 Block: Call to action band', 'container', static fn() => array( $cta() ) ),
	'page-case-study'    => array( 'EZ37 Page: Case study (banner, story, impact, call to action)', 'page', static fn() => array( $banner(), $story(), ezm_native_impact( $impact ), $cta() ) ),
	'page-interview'     => array( 'EZ37 Page: Interview (banner, interview, previous/next)', 'page', static fn() => array( $banner(), $interview(), $prevnext() ) ),
	'page-programme'     => array( 'EZ37 Page: Programme (banner, about, outcomes, call to action)', 'page', static fn() => array( $banner(), ezm_native_about( $about ), ezn_section_outcome( $outcome, 'More case studies', home_url( '/' ) ), $cta() ) ),
);

/* ---- Save ---- */
$zero = array( 'unit' => 'px', 'top' => '0', 'right' => '0', 'bottom' => '0', 'left' => '0', 'isLinked' => true );
$root = static function ( array $kids ) use ( $zero ): array {
	return array(
		'id'       => ezn_id(),
		'elType'   => 'container',
		'isInner'  => false,
		'settings' => array( 'content_width' => 'full', 'flex_direction' => 'column', 'css_classes' => 'ez37 ezn', 'padding' => $zero, 'flex_gap' => array( 'column' => '0', 'row' => '0', 'isLinked' => true, 'unit' => 'px' ) ),
		'elements' => $kids,
	);
};
$source = \Elementor\Plugin::$instance->templates_manager->get_source( 'local' );

$saved = 0;
foreach ( $blocks as $key => $b ) {
	foreach ( get_posts( array( 'post_type' => 'elementor_library', 'post_status' => 'any', 'meta_key' => '_ez37_block', 'meta_value' => $key, 'numberposts' => -1, 'fields' => 'ids' ) ) as $old ) {
		wp_delete_post( (int) $old, true );
	}
	$elements = $b[2]();
	// Blocks are inserted into pages that already have the ez37 ezn wrapper; full pages carry their own.
	$content = 'page' === $b[1] ? array( $root( $elements ) ) : $elements;
	$type    = $b[1];
	$id      = $source->save_item( array( 'title' => $b[0], 'type' => $type, 'content' => $content, 'page_settings' => array() ) );
	if ( is_wp_error( $id ) && 'container' === $type ) {
		$type = 'page';
		$id   = $source->save_item( array( 'title' => $b[0], 'type' => $type, 'content' => array( $root( $elements ) ), 'page_settings' => array() ) );
	}
	if ( is_wp_error( $id ) ) {
		WP_CLI::warning( 'Could not save "' . $b[0] . '": ' . $id->get_error_message() );
		continue;
	}
	update_post_meta( (int) $id, '_ez37_block', $key );
	++$saved;
	WP_CLI::log( sprintf( 'Saved [%s] %s (id %d)', $type, $b[0], $id ) );
}
\Elementor\Plugin::$instance->files_manager->clear_cache();
if ( $saved < count( $blocks ) ) {
	WP_CLI::warning( sprintf( 'Only %d of %d templates were saved.', $saved, count( $blocks ) ) );
} else {
	WP_CLI::success( sprintf( 'Block library built (%d templates). In Elementor open the folder icon > Templates, and search EZ37.', $saved ) );
}
