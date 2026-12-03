<?php
/**
 * EZ37 redesign — NATIVE Elementor widget builders for the "Home (editable)" page.
 * LOCAL DEVELOPMENT ONLY. Requires bin/lib/ezh-lib.php to be loaded first.
 *
 * Where ezh_section() puts a whole section into one HTML widget, these helpers build real
 * Elementor containers, Heading, Text Editor, Image and Button widgets, so a content editor can
 * change words, links and pictures on the page. The existing design classes (ezh-*, ezs-*, ez37-btn)
 * are reused on the containers/widgets, and design/ez37-native.css bridges the Elementor wrappers.
 *
 * Nothing here changes the original builders; the original pages are untouched.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit( "Run this with WP-CLI eval-file.\n" );
}

/** Unique 7-character Elementor element id. */
function ezn_id(): string {
	static $n = 0;
	++$n;
	return substr( md5( 'ezn-' . $n ), 0, 7 );
}

/** Container with zero padding/margin/gap (the stylesheet decides spacing, as for the HTML versions). */
function ezn_con( array $children, string $class = '', array $extra = array() ): array {
	$zero = array( 'unit' => 'px', 'top' => '0', 'right' => '0', 'bottom' => '0', 'left' => '0', 'isLinked' => true );
	return array(
		'id'       => ezn_id(),
		'elType'   => 'container',
		'isInner'  => false,
		'settings' => array_merge(
			array(
				'content_width'  => 'full',
				'flex_direction' => 'column',
				'css_classes'    => $class,
				'padding'        => $zero,
				'margin'         => $zero,
				'flex_gap'       => array( 'column' => '0', 'row' => '0', 'isLinked' => true, 'unit' => 'px' ),
			),
			$extra
		),
		'elements' => $children,
	);
}

/** A full-width page section (same wrapper classes as ezh_section()). */
function ezn_section( string $class, array $children ): array {
	return ezn_con( $children, 'ezh-sec ' . $class );
}

function ezn_widget( string $type, array $settings ): array {
	return array(
		'id'         => ezn_id(),
		'elType'     => 'widget',
		'widgetType' => $type,
		'settings'   => $settings,
		'elements'   => array(),
	);
}

/**
 * Heading widget. $tag: h1-h6, div, span or p. Add class "ezn-t" when the design class on the widget
 * carries the font/colour (it makes the inner element inherit them).
 *
 * @param string $link Optional URL; makes the heading a link.
 */
function ezn_heading( string $title, string $tag = 'h2', string $class = '', string $link = '' ): array {
	$s = array(
		'title'        => $title,
		'header_size'  => $tag,
		'_css_classes' => $class,
	);
	if ( '' !== $link ) {
		$s['link'] = array( 'url' => $link, 'is_external' => '', 'nofollow' => '', 'custom_attributes' => '' );
	}
	return ezn_widget( 'heading', $s );
}

/** Text Editor widget (rich text). $html is the editable content, e.g. "<p>...</p>". */
function ezn_text( string $html, string $class = '' ): array {
	return ezn_widget( 'text-editor', array( 'editor' => $html, '_css_classes' => $class ) );
}

/** Image widget using the Media Library attachment for $url, so editors can swap it from the library. */
function ezn_image( string $url, string $alt = '', string $class = '', bool $enlarge = false ): array {
	$id = $url ? (int) attachment_url_to_postid( $url ) : 0;
	if ( $id && '' !== $alt && '' === (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) ) {
		update_post_meta( $id, '_wp_attachment_image_alt', $alt );
	}
	$s = array(
		'image'        => array( 'url' => $url, 'id' => $id ),
		'image_size'   => 'full',
		'_css_classes' => $class,
	);
	if ( $enlarge ) {
		// Click opens the full image in Elementor's lightbox.
		$s['link_to']       = 'file';
		$s['open_lightbox'] = 'yes';
	}
	return ezn_widget( 'image', $s );
}

/** Button widget in the brand style ($style: "ez37-btn" coral or "ez37-btn-outline" ghost). */
function ezn_button( string $text, string $url, string $style = 'ez37-btn', bool $new_tab = false, string $class = '' ): array {
	return ezn_widget(
		'button',
		array(
			'text'         => $text,
			'link'         => array( 'url' => $url, 'is_external' => $new_tab ? 'on' : '', 'nofollow' => '', 'custom_attributes' => '' ),
			'align'        => 'left',
			'_css_classes' => trim( $style . ' ' . $class ),
		)
	);
}

/** Save a native page: no embedded CSS (the combined stylesheet is enqueued by EZ37 Site Blocks), flagged as an editable page. */
function ezn_save_page( int $id, array $sections ): void {
	$zero = array( 'unit' => 'px', 'top' => '0', 'right' => '0', 'bottom' => '0', 'left' => '0', 'isLinked' => true );
	$root = array(
		'id'       => 'eznroot',
		'elType'   => 'container',
		'isInner'  => false,
		'settings' => array(
			'content_width'  => 'full',
			'flex_direction' => 'column',
			'css_classes'    => 'ez37 ezn',
			'padding'        => $zero,
			'flex_gap'       => array( 'column' => '0', 'row' => '0', 'isLinked' => true, 'unit' => 'px' ),
		),
		'elements' => $sections,
	);

	$settings = get_post_meta( $id, '_elementor_page_settings', true );
	$settings = is_array( $settings ) ? $settings : array();
	$settings['custom_css'] = '';

	update_post_meta( $id, '_wp_page_template', 'elementor_header_footer' );
	update_post_meta( $id, '_elementor_edit_mode', 'builder' );
	update_post_meta( $id, '_elementor_template_type', 'wp-page' );
	update_post_meta( $id, '_elementor_version', defined( 'ELEMENTOR_VERSION' ) ? ELEMENTOR_VERSION : '3.0.0' );
	update_post_meta( $id, '_elementor_data', wp_slash( wp_json_encode( array( $root ) ) ) );
	update_post_meta( $id, '_elementor_page_settings', wp_slash( $settings ) );
	update_post_meta( $id, '_ez37_editable_page', '1' ); // read by EZ37 Site Blocks to load the combined stylesheet

	// Elementor opens its newest auto-saved draft in preference to the saved page, which hides a rebuild.
	// Remove any drafts and mark the page as just modified so the editor loads what was built here.
	$autosave = wp_get_post_autosave( $id );
	if ( $autosave ) {
		wp_delete_post_revision( $autosave->ID );
	}
	$drafts = get_posts( array( 'post_type' => 'revision', 'post_parent' => $id, 'post_status' => 'inherit', 'name' => $id . '-autosave-v1', 'numberposts' => -1 ) );
	foreach ( $drafts as $d ) {
		wp_delete_post_revision( $d->ID );
	}
	wp_update_post( array( 'ID' => $id, 'post_modified' => current_time( 'mysql' ), 'post_modified_gmt' => current_time( 'mysql', true ) ) );

	\Elementor\Plugin::$instance->files_manager->clear_cache();
}

/* ============================================================ SECTIONS (native) */

/** Eyebrow + H2 (+ optional lead), the shared section heading group. */
function ezn_head_group( string $eyebrow, string $h2, string $lead = '', string $h2_class = 'ezh-h2', string $lead_class = 'ezh-lead' ): array {
	$kids = array(
		ezn_heading( $eyebrow, 'div', 'ezs-eyebrow ezn-t' ),
		ezn_heading( $h2, 'h2', $h2_class . ' ezn-t' ),
	);
	if ( '' !== $lead ) {
		$kids[] = ezn_text( '<p>' . $lead . '</p>', $lead_class . ' ezn-t' );
	}
	return $kids;
}

/** "Discover the EZ37 Difference": text, CEO chip, years badge, button and two photos. */
function ezn_section_about( array $about_imgs, string $ceo_img, string $book_url ): array {
	$main  = $about_imgs['difference-main'] ?? ( $about_imgs['main'] ?? '' );
	$inset = $about_imgs['inset'] ?? '';

	$ceo = array();
	if ( $ceo_img ) {
		$ceo[] = ezn_image( $ceo_img, 'Adaora Ayoade' );
	}
	$ceo[] = ezn_text( '<b>Adaora Ayoade</b><span>MD, EZ37 Solutions</span>' );

	$text = array_merge(
		ezn_head_group(
			'Discover the EZ37 Difference',
			'Excellence in <span class="ez37-hl">Coaching and Beyond</span>',
			'Since 2009, EZ37 Solutions Limited has been a trusted leader in Human Resource and Management Consulting. We specialise in coaching, learning and development, assessments, HR advisory, and public sector solutions.'
		),
		array(
			ezn_text( '<p>Our mission is to empower organisations and individuals to unlock their potential, drive performance, and achieve lasting success.</p>', 'ezh-lead ezn-t' ),
			ezn_con(
				array(
					ezn_con( $ceo, 'ezh-ceo', array( 'flex_direction' => 'row' ) ),
					ezn_con(
						array(
							ezn_text( '<b>17</b>' ),
							ezn_text( '<span>Years of<br>Experience</span>' ),
						),
						'ezh-years',
						array( 'flex_direction' => 'row' )
					),
				),
				'ezh-about__meta'
			),
			ezn_button( 'Book a Consultation →', $book_url, 'ez37-btn', true ),
		)
	);

	$visual = array(
		ezn_image( $main, 'EZ37 coaching session with a team at the flipchart', 'ezh-about__main ezn-fill' ),
		ezn_image( $inset, 'EZ37 client conversation', 'ezh-about__inset ezn-fill' ),
	);

	return ezn_section(
		'ezh-about',
		array(
			ezn_con(
				array(
					ezn_con(
						array(
							ezn_con( $text, 'ezh-about__text' ),
							ezn_con( $visual, 'ezh-about__visual' ),
						),
						'ezh-about__grid'
					),
				),
				'ezh-wrap'
			),
		)
	);
}

/** Quote band. */
function ezn_section_quote( string $quote, string $source ): array {
	return ezn_section(
		'ezs-quote',
		array(
			ezn_con(
				array(
					ezn_con(
						array(
							ezn_heading( '“', 'div', 'ezs-quote__mark ezn-t' ),
							ezn_text( '<blockquote>' . $quote . '</blockquote>' ),
							ezn_heading( $source, 'div', 'ezs-quote__cap ezn-t' ),
						),
						'ezs-quote__fig'
					),
				),
				'ezh-wrap'
			),
		)
	);
}

/**
 * "How We Support You" card grid.
 *
 * @param array<int,array{0:string,1:string,2:string,3:string}> $cards [image url, title, text, link url].
 */
function ezn_section_cards( array $cards ): array {
	$out = array();
	foreach ( $cards as $c ) {
		$out[] = ezn_con(
			array(
				ezn_con( array( ezn_image( (string) $c[0], '', 'ezn-fill' ) ), 'ezs-card__img' ),
				ezn_con(
					array(
						ezn_heading( $c[1], 'h3' ),
						ezn_text( '<p>' . $c[2] . '</p>' ),
						ezn_heading( 'Explore ' . $c[1], 'div', 'ezs-link ezn-t', $c[3] ),
					),
					'ezs-card__body'
				),
			),
			'ezs-card'
		);
	}
	return ezn_section(
		'ezs-grid',
		array(
			ezn_con(
				array_merge(
					array(
						ezn_heading( 'Our Solutions', 'div', 'ezs-eyebrow ezn-t' ),
						ezn_heading( 'How We <span>Support You</span>', 'h2', 'ezs-h2 ezn-t' ),
					),
					array( ezn_con( $out, 'ezs-cards' ) )
				),
				'ezh-wrap'
			),
		)
	);
}

/** "How We Partner With You": four numbered steps. */
function ezn_section_process(): array {
	$steps = array(
		array( 'Discover', 'Understand your context, goals and people.' ),
		array( 'Design', 'Co-create a bespoke solution with your stakeholders.' ),
		array( 'Deliver', 'Accredited coaches and facilitators deliver.' ),
		array( 'Review', 'Track progress against agreed measures and refine.' ),
	);
	$tl = array();
	foreach ( $steps as $i => $st ) {
		$tl[] = ezn_con(
			array(
				ezn_heading( sprintf( '%02d', $i + 1 ), 'div', 'ezh-step__dot ezn-t' ),
				ezn_con(
					array(
						ezn_heading( $st[0], 'h3' ),
						ezn_text( '<p>' . $st[1] . '</p>' ),
					),
					'ezh-step__text'
				),
			),
			'ezh-step'
		);
	}
	return ezn_section(
		'ezh-process',
		array(
			ezn_con(
				array(
					ezn_con(
						ezn_head_group( 'How We Partner With You', 'From First Call To <span class="ez37-hl">Real Change</span>', 'Built around your outcomes, from first conversation to results.', 'ezh-h2', 'ezh-lead ezh-process__lead' ),
						'ezh-sec-head ezh-center'
					),
					ezn_con( $tl, 'ezh-tl' ),
				),
				'ezh-wrap'
			),
		)
	);
}

/**
 * "Trusted by..." logo strip: a row of logo images that scrolls sideways.
 * Add, remove or swap a logo in Elementor by editing the Image widgets in the set. assets/logos.js (EZ37 Site Blocks)
 * makes the second copy that gives the endless scroll, so only one set exists here.
 *
 * @param array<string,string> $urls Logo key => image URL (see ezh_logo_urls()).
 */
function ezn_section_logos( array $urls ): array {
	$keys = array_keys( $urls );
	mt_srand( 37 ); // same order as the original strip
	shuffle( $keys );
	$set = array();
	foreach ( $keys as $k ) {
		$set[] = ezn_image( $urls[ $k ], ezh_logo_alt( $k ), 'ezh-logo-img' );
	}
	return ezn_section(
		'ezh-logos',
		array(
			ezn_con( array( ezn_text( '<p>Trusted by organisations that invest in their people</p>' ) ), 'ezh-wrap' ),
			ezn_con(
				array(
					ezn_con(
						array( ezn_con( $set, 'ezh-marquee__set', array( 'flex_direction' => 'row' ) ) ),
						'ezh-marquee__track',
						array( 'flex_direction' => 'row' )
					),
				),
				'ezh-marquee'
			),
		)
	);
}

/**
 * "Trusted Across Every Sector": boxes of logos, each with its sector label on the top border.
 *
 * @param array $rows   Rows of [label, flex weight (0 = fit content), [logo keys]] (same data as home-local.php).
 * @param array $urls   Logo key => image URL.
 */
function ezn_section_clients( array $rows, array $urls ): array {
	$out = array();
	foreach ( $rows as $row ) {
		$boxes = array();
		foreach ( $row as $g ) {
			$logos = array();
			foreach ( $g[2] as $k ) {
				if ( ! empty( $urls[ $k ] ) ) {
					$logos[] = ezn_image( $urls[ $k ], ezh_logo_alt( $k ) );
				}
			}
			$boxes[] = ezn_con(
				array(
					ezn_heading( $g[0], 'h3' ),
					ezn_con( $logos, 'ezh-clients__logos', array( 'flex_direction' => 'row' ) ),
				),
				'ezh-clients__box' . ( $g[1] ? ' ezn-fx-' . (int) $g[1] : ' is-fit ezn-fg-' . max( 1, min( 4, count( $logos ) ) ) )
			);
		}
		$out[] = ezn_con( $boxes, 'ezh-clients__row', array( 'flex_direction' => 'row' ) );
	}
	return ezn_section(
		'ezh-clients',
		array(
			ezn_con(
				array(
					ezn_heading( 'Our Clients', 'div', 'ezs-eyebrow ezn-t' ),
					ezn_heading( 'Trusted Across <span>Every Sector</span>', 'h2', 'ezs-h2 ezn-t' ),
					ezn_con( $out, 'ezh-clients__grid' ),
				),
				'ezh-wrap'
			),
		)
	);
}

/**
 * "What Our Clients Are Saying": a row of testimonial cards. assets/tcar.js adds the arrows and dots and slides the row.
 * Edit a card's text, photo, name and role directly in Elementor; duplicate a card to add one.
 *
 * @param array $cards Each card: [ photo URL, alt text, quote HTML, name, role ].
 */
function ezn_section_testimonials( array $cards ): array {
	$out = array();
	foreach ( $cards as $c ) {
		$initial = esc_html( mb_substr( wp_strip_all_tags( html_entity_decode( (string) $c[1] ) ), 0, 1 ) );
		$avatar  = $c[0]
			? ezn_image( (string) $c[0], wp_strip_all_tags( (string) $c[1] ), 'ezn-av' )
			: ezn_text( '<p><i>' . $initial . '</i></p>', 'ezn-av' );
		$out[]   = ezn_con(
			array(
				ezn_heading( '&ldquo;', 'div', 'q ezn-t' ),
				ezn_text( '<p>' . $c[2] . '</p>', 'ezn-quote-text' ),
				ezn_con(
					array(
						$avatar,
						ezn_text( '<p><b>' . $c[3] . '</b><span>' . $c[4] . '</span></p>', 'ezn-person-text' ),
					),
					'ezh-person',
					array( 'flex_direction' => 'row' )
				),
			),
			'ezh-quote'
		);
	}
	return ezn_section(
		'ezh-numbers',
		array(
			ezn_con(
				array(
					ezn_con(
						ezn_head_group(
							'Proven results',
							'What Our <span class="ez37-hl">Clients Are Saying</span>',
							'As a top-ranked provider of leadership development, we&rsquo;ve shaped the industry for more than 17 years and are trusted globally to design and deliver solutions that enable individuals and organisations to reach their full potential. Clients around the world have partnered with us for new managers and frontline leaders leadership training, driving remarkable transformations at their organisations.',
							'ezh-h2',
							'ezs-proof__intro'
						),
						'ezh-sec-head ezh-center'
					),
					ezn_con( array( ezn_con( $out, 'ezs-tcar__track', array( 'flex_direction' => 'row' ) ) ), 'ezs-tcar' ),
				),
				'ezh-wrap'
			),
		)
	);
}

/**
 * "Meet Your Coaching Team": one coach shown large on the left, a grid of faculty photos on the right.
 * Each coach exists twice, as a large panel and as a small photo. Edit both to change a coach.
 * assets/team.js pairs panel N with photo N and switches the panel when a photo is clicked.
 *
 * @param array $coaches    Each: [ slug, name, credential, profile URL ].
 * @param array $coach_imgs Slug => photo URL.
 */
function ezn_section_team( array $coaches, array $coach_imgs ): array {
	$panels = array();
	$thumbs = array();
	foreach ( $coaches as $i => $c ) {
		list( $slug, $name, $cred, $link ) = $c;
		$parts    = explode( ' ', $name );
		$last     = array_pop( $parts );
		$first    = implode( ' ', $parts );
		$img      = $coach_imgs[ $slug ] ?? '';
		$words    = preg_split( '/\s+/', trim( preg_replace( '/^Dr\.\s+/', '', $name ) ) );
		$initials = strtoupper( $words[0][0] . end( $words )[0] );
		$is_li    = false !== strpos( $link, 'linkedin.com' );

		$kids = array(
			// Elementor's Animated Headline: the surname is circled by a hand-drawn line that draws itself.
			ezn_widget(
				'animated-headline',
				array(
					'headline_style'               => 'highlight',
					'marker'                       => 'circle',
					'before_text'                  => esc_html( $first ),
					'highlighted_text'             => esc_html( $last ),
					'after_text'                   => '',
					'tag'                          => 'div',
					'loop'                         => 'yes',
					'highlight_animation_duration' => 2000,
					'highlight_iteration_delay'    => 3000,
					'marker_color'                 => '#c5402f',
					'stroke_width'                 => array( 'unit' => 'px', 'size' => 3, 'sizes' => array() ),
					'rounded_edges'                => 'yes',
					'_css_classes'                 => 'lbl ezn-circle-name',
				)
			),
			$img ? ezn_image( $img, $name, 'ezh-portrait' ) : ezn_text( '<p><span class="ezh-initials" aria-hidden="true">' . esc_html( $initials ) . '</span></p>', 'ezh-portrait' ),
			ezn_text( '<p><span class="ezh-cred">' . esc_html( $cred ) . '</span></p>', 'ezh-coach__portfolio' ),
		);
		if ( $link ) {
			$kids[] = ezn_text(
				'<p><a class="ezs-link ezh-in" href="' . esc_url( $link ) . '" target="_blank" rel="noopener noreferrer">' . ( $is_li ? 'View LinkedIn profile' : 'View profile' ) . '</a></p>',
				'ezn-coach-link'
			);
		}
		$panels[] = ezn_con( $kids, 'ezh-coach__panel' . ( 0 === $i ? ' is-on' : '' ) );

		$thumbs[] = ezn_con(
			array(
				$img ? ezn_image( $img, $name, 'ezn-thumb-img' ) : ezn_text( '<p><span class="ezh-initials" aria-hidden="true">' . esc_html( $initials ) . '</span></p>', 'ezn-thumb-img' ),
				ezn_text( '<p>' . esc_html( $name ) . '</p>', 'ezh-thumb__name ezn-t' ),
			),
			'ezh-thumb' . ( 0 === $i ? ' is-active' : '' )
		);
	}

	return ezn_section(
		'ezh-team',
		array(
			ezn_con(
				array(
					ezn_con(
						array(
							ezn_heading( 'Meet Your <span class="ez37-hl">Coaching Team</span>', 'h2', 'ezh-h2 ezn-t' ),
							ezn_text( '<p>Every coach is credentialed, experienced and matched to your industry, stage and goals.</p>', 'ezh-lead ezn-t' ),
						),
						'ezh-sec-head ezh-center'
					),
					ezn_con(
						array(
							ezn_con( $panels, 'ezh-tcard ezh-coach' ),
							ezn_con(
								array(
									ezn_heading( '<span>Meet The</span> <em>Faculty</em>', 'div', 'lbl ezn-t' ),
									ezn_con( $thumbs, 'ezh-avatars' ),
								),
								'ezh-tcard'
							),
						),
						'ezh-team__grid',
						array( 'flex_direction' => 'row' )
					),
				),
				'ezh-wrap'
			),
		)
	);
}

/**
 * Hero: photo slides behind, one text block per slide (headline, paragraph, two buttons).
 * Photos and text blocks are plain widgets; assets/hero.js (EZ37 Site Blocks) fades between them
 * (slide N with text block N) and adds the dots. Keep both lists the same length and order.
 * The first slide's headline is the page's H1.
 *
 * @param array<int,array> $slides [photo url, focal point desktop, focal point mobile, [headline html, paragraph]].
 *                                 The focal points are set per slide position in design/ez37-native.css.
 */
function ezn_section_hero( array $slides, string $book_url, string $solutions_url ): array {
	$photos = array();
	$copies = array();
	foreach ( $slides as $i => $sl ) {
		$on       = 0 === $i ? ' is-on' : '';
		$photos[] = ezn_image( (string) $sl[0], 'EZ37 coaching and leadership programmes', 'ezs-hero__slide ezs-hero__slide--' . ( $i + 1 ) . $on );
		$copies[] = ezn_con(
			array(
				ezn_heading( $sl[3][0], 0 === $i ? 'h1' : 'h2', 'ezs-hero__title ezn-t' ),
				ezn_text( '<p>' . $sl[3][1] . '</p>' ),
				ezn_con(
					array(
						ezn_button( 'Book a Consultation', $book_url, 'ez37-btn', true ),
						ezn_button( 'Explore Solutions', $solutions_url, 'ezs-hero__ghostw' ),
					),
					'ezs-hero__btns',
					array( 'flex_direction' => 'row' )
				),
			),
			'ezs-hero__copy' . $on
		);
	}
	return ezn_section(
		'ezs-hero',
		array(
			ezn_con(
				array(
					// Switches the page to the flat full-width navigation bar (the only code left in the hero).
					ezn_widget( 'html', array( 'html' => '<span class="ezs-navflat" hidden></span>' ) ),
					ezn_con( $photos, 'ezs-hero__slides' ),
					ezn_con( array(), 'ezs-hero__shade' ),
					ezn_con( array( ezn_con( $copies, 'ezs-hero__copies' ) ), 'ezh-wrap ezs-hero__inner' ),
				),
				'ezs-hero__stage',
				array( 'flex_direction' => 'row' )
			),
		)
	);
}

/**
 * "Our Coaching Courses & Programs": one tab per programme and a matching panel (same order).
 * Tabs and panels are plain containers; assets/tabs.js (EZ37 Site Blocks) switches them on the live page.
 * To add a programme in Elementor: duplicate one tab and one panel (keep the same order in both lists).
 *
 * @param array<int,array> $progs Same shape as ezh_section_programmes(): [tab title, tab subtitle, heading, text, bullets[], image url, link url, 'poster'?].
 */
function ezn_section_programmes( array $progs ): array {
	$tabs   = array();
	$panels = array();
	foreach ( $progs as $k => $p ) {
		$on       = 0 === $k ? ' is-on' : '';
		$poster   = 'poster' === ( $p[7] ?? '' );
		$tabs[]   = ezn_con(
			array(
				ezn_heading( '<b>' . $p[0] . '</b>', 'div' ),
				ezn_heading( '<i>' . $p[1] . '</i>', 'div' ),
			),
			'ezpt__tab' . $on
		);
		$text     = array(
			ezn_heading( $p[2], 'h3' ),
			ezn_text( '<p>' . $p[3] . '</p>' ),
		);
		if ( ! empty( $p[4] ) ) {
			$text[] = ezn_text( '<ul><li>' . implode( '</li><li>', $p[4] ) . '</li></ul>' );
		}
		$text[]   = ezn_button( 'Explore Program →', $p[6] );
		$img      = $p[5] ? array( ezn_image( $p[5], $poster ? $p[2] . ': registration open' : '', '', $poster ) ) : array();
		$panels[] = ezn_con(
			array(
				ezn_con( $img, 'ezpt__img' . ( $poster ? ' ezpt__img--poster' : '' ) ),
				ezn_con( $text, 'ezpt__text' ),
			),
			'ezpt__panel' . $on
		);
	}
	return ezn_section(
		'ezpt-sec',
		array(
			ezn_con(
				array(
					ezn_con( ezn_head_group( 'Your Pathway', 'Our <span class="ez37-hl">Coaching Courses</span> &amp; Programs' ), 'ezh-sec-head ezh-center' ),
					ezn_con(
						array(
							ezn_con( $tabs, 'ezpt__tabs' ),
							ezn_con( $panels, 'ezpt__panels' ),
						),
						'ezpt'
					),
				),
				'ezh-wrap'
			),
		)
	);
}

/** Peer to Peer band: text column with callout and ghost button, photo to the right. */
function ezn_section_peer( string $img_url, string $href ): array {
	return ezn_section(
		'ezs-band is-bleed ezs-peer-band',
		array(
			ezn_con(
				array(
					ezn_con(
						array(
							// "alumni" is circled by Elementor's Animated Headline (circle), which draws itself.
							ezn_widget(
								'animated-headline',
								array(
									'headline_style'               => 'highlight',
									'marker'                       => 'circle',
									'before_text'                  => 'For EZ Coaching',
									'highlighted_text'             => 'alumni',
									'after_text'                   => '',
									'tag'                          => 'div',
									'loop'                         => 'yes',
									'highlight_animation_duration' => 2000,
									'highlight_iteration_delay'    => 3000,
									'marker_color'                 => '#c5402f',
									'stroke_width'                 => array( 'unit' => 'px', 'size' => 2.5, 'sizes' => array() ),
									'rounded_edges'                => 'yes',
									'_css_classes'                 => 'ezs-eyebrow ezn-peer-eyebrow',
								)
							),
							ezn_heading( 'EZ <span class="ez37-hl">Peer to Peer</span> Coaching', 'h2', 'ezs-h2 ezn-t' ),
							ezn_text( '<p>Build your ICF coaching hours by coaching and being coached by fellow certified coaches. Free to join, with sessions arranged at times that suit you and your peer.</p>' ),
							ezn_text( '<p><strong>Free to enrol</strong><br><strong>Work towards your ACC, PCC or MCC credential</strong><br>Stay accountable to your goals.</p>', 'ezs-band__extra is-callout' ),
							ezn_button( 'Explore Peer to Peer →', $href, 'ez37-btn-outline' ),
						),
						'ezs-band__text'
					),
					ezn_con( array( ezn_image( $img_url, 'Three smiling coaches' ) ), 'ezs-band__img' ),
				),
				'ezs-band__grid'
			),
		)
	);
}

/**
 * Case study card: photo header with tag/title/summary, Challenge and Solution, and four outcome tiles.
 * Same content as ezh_section_case() in ezh-lib.php.
 */
function ezn_section_case( string $img_url, string $link, string $contact = '' ): array {
	unset( $contact ); // kept for call compatibility with ezh_section_case()
	$items = array(
		array( 'Challenge', 'To enhance team synergy and cohesion within their Human Resources department to drive improved performance. To cultivate a mindset shift, deeper engagement, self-reflection, and adaptability among team members.' ),
		array( 'Solution', 'We designed a seven-month coaching intervention tailored to the team’s specific needs to achieve this. We began with an assessment to pinpoint areas for growth, which guided our coaching sessions focused on team mindset, psychological safety, and high performance. Following each session, participants engaged in reflective activities in smaller groups to deepen their understanding and apply what they had learned.' ),
	);
	$text = array();
	foreach ( $items as $it ) {
		$text[] = ezn_con( array( ezn_heading( $it[0], 'h5' ), ezn_text( '<p>' . $it[1] . '</p>' ) ), 'ezh-case__item' );
	}
	$text[] = ezn_heading( 'Read the Full Story →', 'div', 'ezn-lnk', $link );

	$res   = array(
		array( '42', 'Team cohesion' ),
		array( '38', 'Emotional intelligence' ),
		array( '35', 'Empathetic communication' ),
		array( '40', 'Effective leadership' ),
	);
	$tiles = array();
	foreach ( $res as $r ) {
		$tiles[] = ezn_con(
			array(
				ezn_text( '<b><i>+</i>' . $r[0] . '<em>%</em></b>' ),
				ezn_text( '<span>' . $r[1] . '</span>' ),
			),
			''
		);
	}

	$head = array();
	if ( $img_url ) {
		$head[] = ezn_image( $img_url, '', 'ezh-case__bg ezn-fill' );
	}
	$head[] = ezn_heading( 'Case study', 'div', 'ezh-tag ezn-t' );
	$head[] = ezn_heading( 'A global FMCG Organisation', 'h3', 'ezn-case-h' );
	$head[] = ezn_text( '<p>Building team synergy and high performance in an HR function through a seven-month coaching intervention</p>' );

	return ezn_section(
		'ezh-case',
		array(
			ezn_con(
				array(
					ezn_con( ezn_head_group( 'Case study', 'Leadership Change <span class="ez37-hl">That Lasts</span>' ), 'ezh-sec-head ezh-center' ),
					ezn_con(
						array(
							ezn_con( $head, 'ezh-case__img' ),
							ezn_con(
								array(
									ezn_con( $text, 'ezh-case__text' ),
									ezn_con(
										array(
											ezn_con(
												array(
													ezn_heading( 'Transformational outcome', 'h5' ),
													ezn_con( $tiles, 'ezh-res' ),
												),
												'ezh-case__resin'
											),
										),
										'ezh-case__res'
									),
								),
								'ezh-case__body'
							),
						),
						'ezh-case__card'
					),
				),
				'ezh-wrap'
			),
		)
	);
}

/** "Learn With Us" resources band: three placeholder article cards and a button. */
function ezn_section_resources( string $blog, string $contact ): array {
	$posts = array(
		array( 'Placeholder: Why Strategy Fails At Execution', 'A short read on the most common reasons plans stall between leadership and teams.', '' ),
		array( 'Placeholder: Building A Coaching Culture', 'How organisations move from one-off training to everyday coaching conversations.', '' ),
		array( 'Placeholder: Leadership Readiness Checklist', 'A practical read on spotting where your team needs support first.', ' is-solid' ),
	);
	$cards = array();
	foreach ( $posts as $p ) {
		$cards[] = ezn_con(
			array(
				ezn_heading( 'Blog post', 'div', 'ezn-rtag ezn-t' ),
				ezn_heading( $p[0], 'h3' ),
				ezn_text( '<p>' . $p[1] . '</p>' ),
				ezn_heading( 'Read more →', 'div', '', $blog ),
			),
			'ezh-rcard' . $p[2]
		);
	}
	return ezn_section(
		'ezh-res-band',
		array(
			ezn_con(
				array(
					ezn_con(
						ezn_head_group( 'Learn With Us', 'Resources For Organisations That <span class="ez37-hl">Refuse</span> To Stand Still', '' ),
						'ezh-sec-head ezh-center'
					),
					ezn_con( $cards, 'ezh-cards3' ),
					ezn_con( array( ezn_button( 'Get Started →', $contact ) ), 'ezh-cta-center' ),
				),
				'ezh-wrap'
			),
		)
	);
}
