<?php

/** The hero button row: the converter folds two links into one Heading widget, so rebuild it as a real row of two native Button widgets. */
function ezpg_fix_hero_btns( array $els, string $checkout = '' ): array {
	foreach ( $els as $i => $el ) {
		$cls = (string) ( $el['settings']['_css_classes'] ?? '' ) . ' ' . (string) ( $el['settings']['css_classes'] ?? '' );
		if ( false !== strpos( $cls, 'ezpg-hero2__btns' ) ) {
			$els[ $i ] = ezn_con(
				array(
					ezn_button( 'Enrol', $checkout, 'ez37-btn' ),
					ezn_button( 'Book a free one-hour call', ezh_calendly_url(), 'ezs-hero__ghostw', true, 'ezpg-ghostw' ),
				),
				'ezpg-hero2__btns',
				array( 'flex_direction' => 'row', 'flex_wrap' => 'wrap', 'flex_align_items' => 'center' )
			);
			continue;
		}
		if ( ! empty( $el['elements'] ) ) {
			$els[ $i ]['elements'] = ezpg_fix_hero_btns( $el['elements'], $checkout );
		}
	}
	return $els;
}

/** Remove the widget's own bottom spacing. */
function ezpg_nomargin( array $w ): array {
	$w['settings']['_margin'] = array( 'unit' => 'px', 'top' => '0', 'right' => '0', 'bottom' => '0', 'left' => '0', 'isLinked' => true );
	return $w;
}
/**
 * EZ37 redesign — build the PAID PROGRAMME pages (editable, native Elementor widgets). LOCAL DEVELOPMENT ONLY.
 *
 * One reusable template for every programme sold through the EZ37 Payments checkout. The programmes (PCCP, ACCP, MCS,
 * Coaching Skills, AMCMP) are defined in bin/data/programmes.php, the same file the normal pages use. Add a programme
 * there (and its offering in ez37-payments/config/offerings.php) and run this script again.
 *
 * The page only LINKS to /checkout/?offering=<key>. The price comes from the payment plugin through its
 * [ez37_offering_price] shortcode, so editing the page can never change what is charged.
 *
 *   ddev exec wp --path=/var/www/html/wordpress eval-file /var/www/html/bin/programmes-editable-local.php
 *   ddev exec "ONLY_SLUGS=pccp,mcs wp --path=/var/www/html/wordpress eval-file /var/www/html/bin/programmes-editable-local.php"
 *
 * Run header-footer-local.php first (it creates the private pages and shows the new header and footer on them).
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
require_once __DIR__ . '/lib/ezn-lib.php';

$calendly = ezh_calendly_url();
require __DIR__ . '/data/programmes.php'; // $programmes and the $ul / $ps / $checks / $acc_html helpers.

/* ---- Section-by-section review: raise as each section is approved ----
 * 1 banner, 2 facts strip, 3 cohort band (MCS), 4 about card, 5 modules, 6 programme information, 7 fee and enrolment,
 * 8 alumni, 9 policies, 10 testimonials, 11 pull quote, 12 FAQ, 13 closing call to action. */
$show = 13;

$only = array_filter( array_map( 'trim', explode( ',', (string) getenv( 'ONLY_SLUGS' ) ) ) );

$case_imgs   = ezh_media_dir( 'case', '_ez37_case' );
$abt_imgs    = ezh_media_dir( 'about', '_ez37_about' );
$lead_imgs   = ezh_media_dir( 'leadership', '_ez37_lead' );
$coach_imgs  = ezh_media_dir( 'coaches', '_ez37_coach' );
$testi       = ezh_media_dir( 'testimonials', '_ez37_testi' );
$alumni_imgs = ezh_media_dir( 'alumni', '_ez37_alumni' );
$acc_imgs    = ezh_media_dir( 'accreditation', '_ez37_acc' );
$prog_imgs   = ezh_media_dir( 'programmes', '_ez37_prog' );
$hero_photo  = $abt_imgs['accp-conversation'] ?? ( $case_imgs['case-study-meeting'] ?? '' );

$icons = array(
	'clock'  => 'far fa-clock',
	'award'  => 'fas fa-award',
	'users'  => 'fas fa-users',
	'user'   => 'fas fa-user',
	'globe'  => 'fas fa-globe',
	'check'  => 'fas fa-check',
	'shield' => 'fas fa-shield-alt',
	'cap'    => 'fas fa-graduation-cap',
);

$people = array(
	'patricia-akinlotan' => array( 'Patricia Akinlotan', 'Executive Director, PCC' ),
	'adaora-ayoade'      => array( 'Adaora Ayoade', 'Chief Executive Officer, MCC' ),
	'peter-a-james'      => array( 'Dr. Peter A. James', 'PCC, ICF Coach' ),
	'zuzanna-mazurek'    => array( 'Zuzanna Mazurek', 'PCC, ICF Coach' ),
	'abigail-isokpan'    => array( 'Abigail Isokpan', 'MCC, ICF Coach' ),
	'jass-malaney'       => array( 'Jass Malaney', 'PCC, ICF Coach' ),
	'gloria-gbemudu'     => array( 'Gloria Gbemudu', 'PCC, ICF Coach' ),
	'svea-van-der-hoorn' => array( 'Dr. Svea van der Hoorn', 'MCC, ICF Coach' ),
	'cindy-jensen'       => array( 'Cindy Jensen', 'MCC, ACTC' ),
);
/* ---- Native builders ---- */
$tabs_native = static function ( array $tabs, string $extra ): array {
	$labels = array();
	$panels = array();
	foreach ( $tabs as $i => $t ) {
		$on       = 0 === $i ? ' is-on' : '';
		$labels[] = ezn_con( array( ezn_heading( $t[0], 'div', 'ezpt__lbl ezn-t' ) ), 'ezpt__tab' . $on );
		$panels[] = ezn_con( array( ezn_text( $t[1], 'ezpg-rich' ) ), 'ezpt__panel' . $on );
	}
	return ezn_con(
		array(
			ezn_con( $labels, 'ezpt__tabs', array( 'flex_direction' => 'row' ) ),
			ezn_con( $panels, 'ezpt__panels' ),
		),
		'ezpt ' . $extra
	);
};
$acc_native = static function ( array $items, bool $open_first = true ): array {
	$rows = array();
	foreach ( $items as $k => $it ) {
		$rows[] = ezn_con(
			array(
				ezn_heading( $it[0], 'div', 'ezn-acc__q ezn-t' ),
				ezn_text( $it[1], 'ezn-acc__a ezpg-rich' ),
			),
			'ezn-acc__item ezh-acc__item' . ( $open_first && 0 === $k ? ' is-open' : '' )
		);
	}
	return ezn_con( $rows, 'ezn-acc ezh-acc ezpg-acc' );
};
$inner = static fn( array $kids, string $class = '' ): array => ezn_con( $kids, trim( 'ezpg-inner ' . $class ) );

$page_for = static function ( string $slug, string $title ) {
	$full = $slug . '-editable-v2';
	$page = get_page_by_path( $full, OBJECT, 'page' );
	if ( ! $page ) {
		$id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'private', 'post_title' => $title . ' (editable)', 'post_name' => $full ), true );
		if ( is_wp_error( $id ) ) {
			WP_CLI::error( $id->get_error_message() );
		}
		update_post_meta( $id, '_wp_page_template', 'elementor_header_footer' );
		$page = get_post( $id );
	}
	return $page;
};

/* Is the offering priced in the payment plugin's catalogue? (decides whether the fee strip shows a price) */
$cfg_path = dirname( __DIR__ ) . '/ez37-payments/config/offerings.php';
$catalogue = ( class_exists( '\EZ37\Payments\Offerings\OfferingCatalogue' ) && is_readable( $cfg_path ) ) ? \EZ37\Payments\Offerings\OfferingCatalogue::from_file( $cfg_path ) : null;

$built = 0;
foreach ( $programmes as $key => $p ) {
	if ( 'coaching-skills' === $key ) { // retired 21 Dec 2026: built by service-pages-editable-local.php
		continue;
	}
	if ( $only && ! in_array( $key, $only, true ) ) {
		continue;
	}
	$page     = $page_for( $p['page'], $p['title'] );
	$checkout = home_url( '/checkout/?offering=' . rawurlencode( $p['offering'] ) );
	if ( 'mcs' === $key || 'amcmp' === $key ) { // 25 Dec 2026: MCS and AAMC Enrol buttons go to their OWN enrolment page
		$own = ezh_url( 'mcs' === $key ? 'enrol-mcs' : 'enrol-amcmp' );
		if ( '#' !== $own ) {
			$checkout = $own;
		}
	}
	if ( in_array( $key, array( 'pccp', 'accp' ), true ) ) { // 23 Dec 2026: Enrol buttons go to the 'Enrol on a programme' page
		$enrol_hub = ezh_url( 'enrol-on-a-programme' );
		if ( '#' !== $enrol_hub ) {
			$checkout = $enrol_hub;
		}
	}
	$offering = $catalogue ? $catalogue->find( $p['offering'] ) : null;
	if ( ! $offering ) {
		WP_CLI::warning( 'Offering "' . $p['offering'] . '" not found in config/offerings.php: no price will show for ' . $key . '.' );
	}
	$price_sc  = '[ez37_offering_price offering="' . esc_attr( $p['offering'] ) . '"]';
	$badge_key = $p['badge_key'] ?? 'icf-level-1';
	$badge_img = $lead_imgs[ $badge_key ] ?? ( $acc_imgs[ $badge_key ] ?? '' );
	$enrol_btn = static fn( string $class = '' ): array => ezn_button( 'Enrol Now →', $checkout, 'ez37-btn', false, $class );

	$sections = array();

	/* 1. Banner */
	$crumb = array();
	foreach ( $p['crumb'] as $c ) {
		if ( is_array( $c ) && 'Solutions' === $c[0] ) {
			$c[1] = ezh_url( 'solutions-editable' );
		}
		$crumb[] = $c;
	}
	if ( ! empty( $p['hero_eyebrow'] ) ) { // PCCP, 22 Dec 2026: new hero, then "Programme at a glance" as the first section.
		$sections[] = ezn_section( 'ezbc-hero ezpg-hero2', ezpg_fix_hero_btns( ezn_h2n( ezpg_hero2_html( $p, $checkout, $badge_img ) ), $checkout ) );
		$sections[] = ezn_section( 'ezpg-glance', ezn_h2n( ezpg_glance_html( $p, $offering ) ) );
	} else {
		$sections[] = ezn_section_bhero( $p['title'] . ( ! empty( $p['short'] ) ? ' (' . $p['short'] . ')' : '' ), $hero_photo, $p['title'], $crumb, $p['lead'] );

		/* 2. Facts strip */
		$items = array();
		foreach ( $p['facts'] as $f ) {
			$items[] = ezn_con(
				array(
					ezn_con( array( ezn_icon( $icons[ $f[0] ] ?? 'fas fa-check' ) ), 'ezpg-facts__icon' ),
					ezn_con( array( ezn_heading( $f[1], 'div', 'ezpg-facts__b ezn-t' ), ezn_text( '<p>' . esc_html( $f[2] ) . '</p>', 'ezpg-facts__s' ) ), 'ezpg-facts__txt' ),
				),
				'ezpg-facts__item',
				array( 'flex_direction' => 'row' )
			);
		}
		if ( $offering ) {
			$items[] = ezn_con(
				array(
					ezn_con( array( ezn_icon( 'fas fa-check' ) ), 'ezpg-facts__icon' ),
					ezn_con( array( ezn_text( '<p>' . esc_html( $p['strip_b'] ?? 'Enrolment open' ) . '</p>', 'ezpg-facts__b' ), ezn_text( '<p>' . esc_html( $p['strip_note'] ?? 'Secure online payment' ) . '</p>', 'ezpg-facts__s' ) ), 'ezpg-facts__txt' ),
				),
				'ezpg-facts__item',
				array( 'flex_direction' => 'row' )
			);
		}
		$sections[] = ezn_section( 'ezpg-facts', array( ezn_con( $items, 'ezpg-facts__list' ) ) );
	}

	/* 3. Cohort band (only programmes with a 'cohort' entry; remove the entry when the cohort closes) */
	if ( ! empty( $p['cohort'] ) ) {
		$co     = $p['cohort'];
		$co_img = $prog_imgs[ $co['image'] ] ?? '';
		$body   = array(
			ezn_text( '<p>Now enrolling</p>', 'ezpg-eyebrow' ),
			ezn_heading( $co['h2'], 'h2' ),
			ezn_text( '<p>' . esc_html( $co['early'] ) . '</p>', 'ezpg-cohort__early' ),
			ezn_text( '<p>' . esc_html( $co['text'] ) . '</p>', 'ezpg-cohort__txt' ),
			ezn_text( $ul( $co['list'] ), 'ezpg-rich ezpg-cohort__list' ),
			$enrol_btn( 'ezpg-cohort__cta' ),
		);
		$grid   = array();
		if ( $co_img ) {
			$grid[] = ezn_image( $co_img, $co['alt'], 'ezpg-cohort__poster', true );
		}
		$grid[]     = ezn_con( $body, 'ezpg-cohort__body' );
		$sections[] = ezn_section( 'ezpg-cohort', array( $inner( array( ezn_con( $grid, 'ezpg-cohort__grid', array( 'flex_direction' => 'row' ) ) ) ) ) );
	}

	/* 4. About card: tabs on the left, accreditation badge on the right (PCCP: three cards, 22 Dec 2026) */
	if ( ! empty( $p['cards_wc'] ) ) {
		if ( empty( $p['wcards'] ) ) {
			$sections[] = ezn_section( 'ezpg-about ezpg-about--cards', ezn_h2n( ezpg_cards_html( $p, $checks, $checkout ) ) );
		}
	} elseif ( empty( $p['no_about'] ) ) {
		$main = array(
			ezn_text( '<p>' . esc_html( $p['eyebrow'] ?? 'Become a Coach the World Recognises' ) . '</p>', 'ezpg-eyebrow' ),
			$tabs_native( $p['tabs_about'], 'ezpg-linetabs' ),
			ezn_text( '<p><a class="ez37-btn-link" href="' . esc_url( $checkout ) . '"><span>Enrol now</span> &rarr;</a></p>', 'ezpg-cta' ),
		);
		$grid = array( ezn_con( $main, 'ezpg-about__main' ) );
		if ( $badge_img ) {
			$grid[] = ezn_con(
				array(
					ezn_image( $badge_img, $p['badge_alt'] ?? 'ICF accredited coaching education' ),
					ezn_text( '<p><b>ICF-accredited coach education</b><span>' . esc_html( $p['badge_cap'] ?? 'Level 1 accredited coaching education' ) . '</span></p>' ),
				),
				'ezpg-about__badge'
			);
		}
		$sections[] = ezn_section( 'ezpg-about', array( $inner( array( ezn_con( $grid, 'ezpg-card ezpg-about__grid' . ( $badge_img ? '' : ' ezpg-about__grid--full' ), array( 'flex_direction' => 'row' ) ) ) ) ) );
	}

	/* 5. Modules */
	if ( ! empty( $p['modules'] ) ) {
		$mods = array();
		foreach ( $p['modules'] as $m ) {
			$mods[] = ezn_con(
				array(
					ezn_con( array( ezn_heading( $m[0], 'div', 'ezn-t' ) ), 'ezpg-mod__letter' ),
					ezn_con(
						array(
							ezn_text( '<p><small>' . esc_html( $m[1] ) . '</small></p>', 'ezpg-mod__k' ),
							ezn_heading( $m[2], 'h3' ),
							ezn_text( '<p>' . esc_html( $m[3] ) . '</p>', 'ezpg-mod__p' ),
						),
						'ezpg-mod__body'
					),
				),
				'ezpg-mod',
				array( 'flex_direction' => 'row' )
			);
		}
		$sections[] = ezn_section(
			'ezpg-journey',
			array(
				$inner(
					array(
						ezn_text( '<p>Modules</p>', 'ezpg-eyebrow' ),
						ezpg_nomargin( ezn_heading( $p['mods_h2'] ?? 'The Programme Guides You Through the <span class="ez37-hl">ABCDE of Coaching</span>', 'h2' ) ),
						ezn_con( $mods, 'ezpg-mods', array( 'margin' => array( 'unit' => 'px', 'top' => '19', 'right' => '0', 'bottom' => '0', 'left' => '0', 'isLinked' => false ) ) ),
					)
				),
			)
		);
	}

	/* 5b. Text cards after the modules (ACCP: Practice and evaluation) */
	if ( ! empty( $p['cards_wc'] ) && ! empty( $p['wcards'] ) ) {
		$sections[] = ezn_section( 'ezpg-about ezpg-about--cards', ezn_h2n( ezpg_cards_html( $p, $checks, $checkout ) ) );
	}

	/* 6. Programme information (accordion) */
	if ( ! empty( $p['info'] ) ) {
		$sections[] = ezn_section( 'ezpg-info', array( $inner( array( ezn_heading( 'Programme <span class="ez37-hl">Information</span>', 'h2' ), $acc_native( $p['info'], false ) ) ) ) );
	}

	/* 7. Fee and enrolment: steps, benefits, overview and faculty on the left; sticky fee card on the right */
	$left   = array(
		ezn_heading( 'Fee and <span class="ez37-hl">Enrolment</span>', 'h2' ),
		ezn_text( $p['fee_sub'] ?? '<p class="ezpg-sub">Fees are exclusive of VAT. You can pay in full online now by card. If you would prefer a flexible payment plan by module, or want to hear about our special offer rates, please <a href="' . esc_url( $calendly ) . '" target="_blank" rel="noopener">book a call with us</a>.</p>', 'ezpg-subw' ),
		ezn_text(
			str_replace( '<ol class="ezpg-how">', '<ol>', $p['how'] ?? '<ol><li><b>Share your details</b><span>A short enrolment form with your contact details and what you hope to achieve.</span></li><li><b>Read and accept the Enrolment Agreement</b><span>It opens in a side panel so you never leave the form. Your acceptance is recorded with your order.</span></li><li><b>Pay securely on Stripe</b><span>Your card details go to Stripe, never to us. You are charged in US dollars.</span></li></ol>' ),
			'ezpg-how'
		),
		ezn_con( array( ezn_heading( $p['benefits_h2'] ?? 'Benefits of the <span class="ez37-hl">Programme</span>', 'h2' ), ezn_text( ( $p['benefits_intro'] ?? '' ) . $ul( $p['benefits'] ), 'ezpg-rich' ) ), 'ezpg-fee__block' ),
	);
	$extra = array(); // 25 Dec 2026 (AAMC): Overview and How you will learn come BEFORE the benefits block.
	foreach ( (array) ( $p['fee_extra'] ?? array() ) as $fx ) {
		$extra[] = ezn_con( array( ezn_heading( esc_html( $fx[0] ), 'h2' ), ezn_text( $fx[1], 'ezpg-rich' ) ), 'ezpg-fee__block' . ( ! empty( $fx[2] ) ? ' ezpg-fee__block--rule' : '' ) );
	}
	if ( $extra ) {
		array_splice( $left, count( $left ) - 1, 0, $extra );
	}
	if ( ! empty( $p['overview'] ) ) {
		$left[] = ezn_con( array( ezn_heading( 'Overview of the <span class="ez37-hl">Programme</span>', 'h2' ), ezn_text( $ul( $p['overview'] ), 'ezpg-rich' ) ), 'ezpg-fee__block ezpg-fee__block--rule' );
	}
	$fac = array();
	foreach ( $p['faculty'] as $slug ) {
		if ( ! isset( $people[ $slug ] ) ) {
			continue;
		}
		$role  = $p['roles'][ $slug ] ?? $people[ $slug ][1];
		$kids  = array();
		if ( ! empty( $coach_imgs[ $slug ] ) ) {
			$kids[] = ezn_image( $coach_imgs[ $slug ], $people[ $slug ][0] );
		}
		$kids[] = ezn_heading( $people[ $slug ][0], 'h3' );
		$kids[] = ezn_text( '<p>' . esc_html( $role ) . '</p>' );
		$fac[]  = ezn_con( $kids, 'ezpg-person' );
	}
	if ( $fac ) {
		$nav    = ezn_con( array( ezn_button( 'Previous', '#', '', false, 'ezpg-slider__btn ezpg-slider__btn--prev' ), ezn_button( 'Next', '#', '', false, 'ezpg-slider__btn ezpg-slider__btn--next' ) ), 'ezpg-slider__nav', array( 'flex_direction' => 'row' ) );
		$left[] = ezn_con(
			array(
				ezn_con( array( ezn_heading( 'Meet Your <span class="ez37-hl">Faculty</span>', 'h2' ), $nav ), 'ezpg-slider__head', array( 'flex_direction' => 'row' ) ),
				ezn_con( $fac, 'ezpg-slider__track', array( 'flex_direction' => 'row' ) ),
			),
			'ezpg-fee__faculty ezpg-slider'
		);
	}
	$dl = array();
	foreach ( $p['delivery'] as $d ) {
		$dl[] = '<p><b>' . esc_html( $d[0] ) . ':</b> ' . esc_html( $d[1] ) . '</p>';
	}
	if ( ! empty( $p['language'] ) ) {
		$dl[] = '<p><b>Language of delivery:</b> ' . esc_html( $p['language'] ) . '</p>';
	}
	$card = array(
		ezn_text( '<p>Investment</p>', 'ezpg-fee__label' ),
	);
	if ( $offering ) {
		$card[] = ezn_text( '<p>' . $price_sc . '</p>', 'ezpg-fee__price' );
	}
	$card[] = ezn_text( '<p>' . esc_html( $p['title'] ) . '</p>', 'ezpg-fee__name' );
	$card[] = ezn_button( 'Enrol Now', $checkout, 'ez37-btn', false, 'ez37-btn--lg ezpg-fee__btn' );
	$card[] = ezn_text( '<p>Secure payment by Stripe</p>', 'ezpg-fee__note' );
	$card[] = ezn_text( '<p><a href="' . esc_url( $calendly ) . '" target="_blank" rel="noopener">Questions? Book a discovery call</a></p>', 'ezpg-fee__link' );
	$card[] = ezn_con(
		array(
			ezn_heading( 'Course details', 'h3' ),
			ezn_text( implode( '', $dl ) ),
			ezn_heading( $p['contact_h3'] ?? 'Weekend cohort', 'h3' ),
			ezn_text( '<p>Contact: ' . esc_html( $p['weekend'] ) . '</p>' ),
		),
		'ezpg-fee__facts'
	);
	$sections[] = ezn_section( 'ezpg-fee', array( ezn_con( array( ezn_con( $left, 'ezpg-fee__text' ), ezn_con( $card, 'ezpg-fee__card' ) ), 'ezpg-fee__grid', array( 'flex_direction' => 'row' ) ) ) );

	/* 8. Alumni support */
	if ( $p['alumni'] ?? true ) {
		$cards = array();
		foreach ( $alumni_cards as $c ) {
			$text    = '<p>' . esc_html( $c[2] ) . '</p>';
			$head    = array( ezn_heading( $c[1], 'h3', '', ezpg_alumni_link( $c[0] ) ) );
			if ( ! empty( $c[3] ) ) {
				// The "i" button shows the longer text in a dark popup on hover or keyboard focus (pure CSS, no script).
				$head[] = ezn_con(
					array(
						ezn_icon( 'fas fa-info', 'ezpg-tip__btn' ),
						ezn_text( '<p>' . esc_html( $c[3] ) . '</p>', 'ezpg-tip__box' ),
					),
					'ezpg-tip'
				);
			}
			$cards[] = ezn_con(
				array(
					ezn_con( array( ! empty( $alumni_imgs[ $c[0] ] ) ? ezn_image( $alumni_imgs[ $c[0] ], $c[1] ) : ezn_text( '<p></p>' ) ), 'ezpg-acard__img' ),
					ezn_con( $head, 'ezpg-acard__head', array( 'flex_direction' => 'row' ) ),
					ezn_text( $text ),
				),
				'ezpg-acard'
			);
		}
		$sections[] = ezn_section(
			'ezpg-alumni',
			array(
				$inner(
					array(
						ezn_text( '<p>After you graduate</p>', 'ezpg-eyebrow' ),
						ezn_heading( 'How We <span class="ez37-hl">Support Our Alumni</span>', 'h2' ),
						ezn_text( '<p>The graduation is a landmark event in the coach training calendar. It is a symbol of progression to the start of the next chapter in the life of a Certified Coach.</p>', 'ezpg-alumni__lead' ),
						ezn_text( '<p>We provide support to our alumni through a dedicated team led by an ICF credential coach, offering opportunities for alumni to demonstrate their coaching skills to clients and succeed as professional coaches.</p>', 'ezpg-alumni__lead' ),
						ezn_con( $cards, 'ezpg-alumni__grid' ),
						ezn_text( '<p><a class="ezs-link" href="' . esc_url( ezh_url( 'alumni' ) ) . '">See what we offer our Alumni</a></p>', 'ezpg-alumni__more' ),
					)
				),
			)
		);
	}

	/* 9. Policies */
	if ( ! empty( $p['policies'] ) ) {
		$sections[] = ezn_section( 'ezpg-policies', array( $inner( array( ezn_heading( 'Programme <span class="ez37-hl">Policies</span>', 'h2' ), $acc_native( $p['policies'] ) ) ) ) );
	}

	/* 10. Testimonials from past participants */
	$qs = array();
	foreach ( $p['quotes'] as $slug ) {
		if ( empty( $quotes_all[ $slug ] ) ) {
			continue;
		}
		$q    = $quotes_all[ $slug ];
		$img  = $testi[ $slug ] ?? '';
		$av   = $img ? ezn_image( $img, $q[0] ) : ezn_heading( mb_substr( $q[0], 0, 1 ), 'div', 'ezh-person__i ezn-t' );
		$qs[] = ezn_con(
			array(
				ezn_heading( '“', 'div', 'q ezn-t' ),
				ezn_text( '<p>' . esc_html( $q[1] ) . '</p>' ),
				ezn_con( array( $av, ezn_con( array( ezn_heading( $q[2], 'div', 'ezh-person__n ezn-t' ), ezn_text( '<p>' . esc_html( $q[3] ) . '</p>', 'ezh-person__r' ) ), 'ezh-person__who' ) ), 'ezh-person', array( 'flex_direction' => 'row' ) ),
			),
			'ezh-quote'
		);
	}
	if ( $qs ) {
		$sections[] = ezn_section( 'ezpg-quotes', array( $inner( array( ezn_heading( 'What People <span class="ez37-hl">Say About Us</span>', 'h2' ), ezn_con( $qs, 'ezpg-quotes__grid' ) ) ) ) );
	}

	/* 11. Pull quote (optional) */
	if ( ! empty( $p['pullquote'] ) ) {
		$sections[] = ezn_section_quote( esc_html( $p['pullquote'][0] ), $p['pullquote'][1] );
	}

	/* 12. Enrolment questions */
	$faq = $p['faq'] ?? array(
		array( 'How do I enrol?', 'Choose Enrol Now, complete the enrolment form, read and accept the Enrolment Agreement, then pay securely on Stripe. It takes a couple of minutes.' ),
		array( 'Where can I read the Enrolment Agreement?', 'On the enrolment page, before you pay. Tick the agreement box or follow the link and it opens in a panel on the right of the screen. You must accept it to continue.' ),
		array( 'How do I pay?', 'Card payments (including Apple Pay and Google Pay where your device supports them) are taken securely by Stripe. EZ37 Solutions never sees or stores your card details.' ),
		array( 'What happens after I pay?', 'You receive an email confirming your payment, your receipt from Stripe and your programme material. If nothing arrives within a few minutes, check your spam folder, then contact us.' ),
		array( 'Can my organisation pay, or do you issue invoices?', 'Yes. Please use our Contact page to tell us what your organisation needs and we will arrange it with you.' ),
	);
	$sections[] = ezn_section_faq( $faq );

	/* 13. Closing call to action (PCCP and ACCP: 'Not sure which level?' band) */
	if ( ! empty( $p['help_cta'] ) ) {
		$hc   = is_array( $p['help_cta'] ) ? $p['help_cta'] : array();
		$help = array(
			'text'   => $hc['text'] ?? 'Not sure which level is right for you?',
			'button' => $hc['button'] ?? 'Book a free one-hour call',
			'url'    => ( 'checkout' === ( $hc['to'] ?? '' ) ) ? $checkout : ezh_calendly_url(),
			'new'    => 'checkout' !== ( $hc['to'] ?? '' ),
		);
		$sections[] = ezn_section(
			'ezpg-help',
			array(
				ezn_con(
					array(
						ezn_con(
							array(
								ezn_text( '<p>' . esc_html( $help['text'] ) . '</p>', 'ezpg-help__t' ),
								ezn_button( $help['button'], $help['url'], 'ez37-btn', $help['new'] ),
							),
							'ezpg-help__in',
							array( 'flex_direction' => 'row' )
						),
					),
					'ezpg-inner'
				),
			)
		);
	} else {
	$sections[] = ezn_section(
		'ezp-enrol-sec',
		array(
			ezn_con(
				array(
					ezn_con(
						array(
							ezn_con(
								array(
									ezn_heading( $p['cta_h2'] ?? 'Ready To Start Your <span class="ez37-hl">Certification Journey?</span>', 'h2' ),
									ezn_text( '<p>Enrol online in a couple of minutes. You will pay securely on Stripe and receive your confirmation and programme material by email.</p>' ),
								),
								'ezp-enrol__txt'
							),
							ezn_con( array( ezn_button( 'Enrol Now →', $checkout, 'ez37-btn', false, 'ez37-btn--lg' ), ezn_text( '<p>Secure payment by Stripe</p>', 'ezp-enrol__note' ) ), 'ezp-enrol__cta' ),
						),
						'ezp-enrol',
						array( 'flex_direction' => 'row' )
					),
				),
				'ezh-wrap'
			),
		)
	);
	}

	$sections = array_slice( $sections, 0, $show );
	ezn_save_page( $page->ID, $sections, 'programmes' );
	++$built;
	WP_CLI::log( sprintf( 'Built %s (%d sections): %s', $key, count( $sections ), get_permalink( $page->ID ) ) );
}
WP_CLI::success( $built . ' programme page(s) built.' );
