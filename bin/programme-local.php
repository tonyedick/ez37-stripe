<?php
/**
 * EZ37 redesign — build a PAID PROGRAMME page (v2). LOCAL DEVELOPMENT ONLY.
 *
 * One reusable template for every programme that is sold through the EZ37 Payments checkout.
 * Add a programme = add one entry to $programmes below (and its offering to
 * ez37-payments/config/offerings.php). The page only LINKS to /checkout/?offering=<key>;
 * the price, the enrolment form and the agreement all come from the payment plugin, so nothing
 * payment-related is built into this page.
 *
 *   ddev exec wp --path=/var/www/html/wordpress eval-file /var/www/html/bin/programme-local.php            (PCCP)
 *   ddev exec wp --path=/var/www/html/wordpress eval-file /var/www/html/bin/programme-local.php -- accp     (another key)
 *
 * Run header-footer-local.php first (it creates the private pccp-v2 page) and pages-local.php (checkout pages).
 *
 * COPY STATUS: programme content is the client's text from the previous EZ Coaching page (modules A-E, overview,
 * benefits, delivery, goals, policies). Faculty and testimonials come from the EZ37 brochure and the existing site.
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

$calendly = ezh_calendly_url();

/* ---- Programme definitions and helpers (shared with the editable pages): bin/data/programmes.php ---- */
require __DIR__ . '/data/programmes.php';

$key_args = array_values( array_filter( (array) ( $args ?? array() ), static fn( $a ) => is_string( $a ) && '' !== $a && '--' !== $a ) );
$key      = (string) ( $key_args[0] ?? 'pccp' );
if ( 'coaching-skills' === $key ) {
	WP_CLI::error( 'Retired 21 Dec 2026: the Coaching Skills page is now built by service-pages-local.php (old design kept as coaching-skills-training-old-v2).' );
}
if ( ! isset( $programmes[ $key ] ) ) {
	WP_CLI::error( 'Unknown programme "' . $key . '". Known: ' . implode( ', ', array_keys( $programmes ) ) );
}
$p = $programmes[ $key ];

$page = get_page_by_path( $p['page'] . '-v2', OBJECT, 'page' );
if ( ! $page ) {
	WP_CLI::error( 'Page ' . $p['page'] . '-v2 not found. Run bin/header-footer-local.php first.' );
}

/* ---- Price: read from the payment plugin's server-side catalogue (never typed into the page) ---- */
$price     = '';
$buyable   = false;
$cfg_path  = dirname( __DIR__ ) . '/ez37-payments/config/offerings.php';
if ( class_exists( '\EZ37\Payments\Offerings\OfferingCatalogue' ) && is_readable( $cfg_path ) ) {
	$catalogue = \EZ37\Payments\Offerings\OfferingCatalogue::from_file( $cfg_path );
	$offering  = $catalogue->find( $p['offering'] );
	if ( $offering ) {
		$price   = '[[ez37price:' . $offering->key . ']]'; // 24 Dec 2026: filled in with the live fee when the page is shown.
		$buyable = null !== $offering->price_id( 'test' ) || null !== $offering->price_id( 'live' );
		if ( ! $buyable ) {
			WP_CLI::warning( 'Offering "' . $p['offering'] . '" has no Stripe Price ID yet. Create the Price in the Stripe sandbox and add it to config/offerings.php, otherwise checkout shows "not available".' );
		}
	} else {
		WP_CLI::warning( 'Offering "' . $p['offering'] . '" is missing or invalid in config/offerings.php (' . implode( ' ', $catalogue->errors() ) . ').' );
	}
} else {
	WP_CLI::warning( 'EZ37 Payments catalogue not available; the price will not be shown on the page.' );
}
if ( ! get_page_by_path( 'checkout', OBJECT, 'page' ) ) {
	WP_CLI::warning( 'No /checkout/ page found. Run bin/pages-local.php.' );
}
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

$case_imgs  = ezh_media_dir( 'case', '_ez37_case' );
$abt_imgs   = ezh_media_dir( 'about', '_ez37_about' );
$lead_imgs  = ezh_media_dir( 'leadership', '_ez37_lead' );
$coach_imgs = ezh_media_dir( 'coaches', '_ez37_coach' );
$testi      = ezh_media_dir( 'testimonials', '_ez37_testi' );
$alumni_imgs = ezh_media_dir( 'alumni', '_ez37_alumni' );
$hero_photo = $abt_imgs['accp-conversation'] ?? ( $case_imgs['case-study-meeting'] ?? '' );
$acc_imgs   = ezh_media_dir( 'accreditation', '_ez37_acc' );
$prog_imgs  = ! empty( $p['cohort'] ) ? ezh_media_dir( 'programmes', '_ez37_prog' ) : array();
$badge_img  = $lead_imgs[ $p['badge_key'] ?? 'icf-level-1' ] ?? ( $acc_imgs[ $p['badge_key'] ?? 'icf-level-1' ] ?? '' );

$link_enrol = '<a class="ez37-btn-link" href="' . esc_url( $checkout ) . '"><span>Enrol now</span>' . ezh_i( 'arrow' ) . '</a>';
$btn_enrol = '<a class="ez37-btn" href="' . esc_url( $checkout ) . '">Enrol Now ' . ezh_i( 'arrow' ) . '</a>';

$sections   = array();
if ( ! empty( $p['hero_eyebrow'] ) ) { // PCCP, 22 Dec 2026: new hero, then "Programme at a glance" as the first section.
	$sections[] = ezh_section( 'ezbc-hero ezpg-hero2', ezpg_hero2_html( $p, $checkout, $badge_img ) );
	$sections[] = ezh_section( 'ezpg-glance', ezpg_glance_html( $p, $offering ?? null ) );
} else {
	$sections[] = ezh_banner_hero( $p['title'] . ( ! empty( $p['short'] ) ? ' (' . $p['short'] . ')' : '' ), $p['lead'], array(), $hero_photo, '', $p['crumb'], true );

	/* 1. Facts strip (ICF badge + key facts + fee from the server-side catalogue) */
	$facts = '';
	foreach ( $p['facts'] as $f ) {
		$facts .= '<li><span class="ezpg-facts__icon">' . ezh_i( $f[0] ) . '</span><span><b>' . esc_html( $f[1] ) . '</b><small>' . esc_html( $f[2] ) . '</small></span></li>';
	}
	if ( '' !== $price ) {
		$facts .= '<li><span class="ezpg-facts__icon">' . ezh_i( 'check' ) . '</span><span><b>' . esc_html( $p['strip_b'] ?? 'Enrolment open' ) . '</b><small>' . esc_html( $p['strip_note'] ?? 'Secure online payment' ) . '</small></span></li>';
	}
	$sections[] = ezh_section( 'ezpg-facts', '<ul class="ezpg-facts__list">' . $facts . '</ul>' );
}

/* 1b. Cohort announcement band (only programmes with a 'cohort' config; remove the key to switch it off when the cohort closes) */
if ( ! empty( $p['cohort'] ) ) {
	$co     = $p['cohort'];
	$co_img = $prog_imgs[ $co['image'] ] ?? '';
	$co_pic = $co_img ? '<a class="ezpg-cohort__poster" href="' . esc_url( $co_img ) . '" target="_blank" rel="noopener"><img src="' . esc_url( $co_img ) . '" alt="' . esc_attr( $co['alt'] ) . '" width="450" height="563" loading="lazy" /></a>' : '';
	$sections[] = ezh_section(
		'ezpg-cohort',
		'<div class="ezpg-inner"><div class="ezpg-cohort__grid' . ( $co_pic ? '' : ' ezpg-cohort__grid--full' ) . '">' . $co_pic . '<div class="ezpg-cohort__body"><span class="ezpg-eyebrow">Now enrolling</span><h2>' . $co['h2'] . '</h2><p class="ezpg-cohort__early">' . esc_html( $co['early'] ) . '</p><p>' . esc_html( $co['text'] ) . '</p>' . $checks( $ul( $co['list'] ) ) . '<div class="ezpg-cohort__cta">' . $btn_enrol . '</div></div></div></div>'
	);
}
$badge_html = $badge_img ? '<aside class="ezpg-about__badge"><img src="' . esc_url( $badge_img ) . '" alt="' . esc_attr( $p['badge_alt'] ?? 'ICF Level 1 accredited coaching education' ) . '" width="200" height="200" loading="lazy"><p><b>ICF-accredited coach education</b><span>' . esc_html( $p['badge_cap'] ?? 'Level 1 accredited coaching education' ) . '</span></p></aside>' : '';

/* Benefits and course details: shown in the left column of the Fee and Enrolment section, before the faculty. */
$dl = '';
foreach ( $p['delivery'] as $d ) {
	$dl .= '<div><dt>' . esc_html( $d[0] ) . '</dt><dd>' . esc_html( $d[1] ) . '</dd></div>';
}
if ( ! empty( $p['language'] ) ) {
	$dl .= '<div><dt>Language of delivery</dt><dd>' . esc_html( $p['language'] ) . '</dd></div>';
}
$benefits_html = '<div class="ezpg-fee__block ezpg-rich"><h2>' . ( $p['benefits_h2'] ?? 'Benefits of the <span class="ez37-hl">Programme</span>' ) . '</h2>' . ( $p['benefits_intro'] ?? '' ) . $checks( $ul( $p['benefits'] ) ) . '</div>';
/* Overview of the programme: left column of Fee and Enrolment, right before the faculty. */
$extra_html = '';
foreach ( (array) ( $p['fee_extra'] ?? array() ) as $fx ) { // 25 Dec 2026 (AAMC)
	$extra_html .= '<div class="ezpg-fee__block' . ( ! empty( $fx[2] ) ? ' ezpg-fee__block--rule' : '' ) . ' ezpg-rich"><h2>' . esc_html( $fx[0] ) . '</h2>' . $fx[1] . '</div>';
}
$overview_html = empty( $p['overview'] ) ? '' : '<div class="ezpg-fee__block ezpg-fee__block--rule ezpg-rich"><h2>Overview of the <span class="ez37-hl">Programme</span></h2>' . $checks( $ul( $p['overview'] ) ) . '</div>';
/* Course details: a small note under the sticky fee card. */
$delivery_html = '<div class="ezpg-fee__facts"><h3>Course details</h3><dl>' . $dl . '</dl><h3>' . esc_html( $p['contact_h3'] ?? 'Weekend cohort' ) . '</h3><p>Contact: ' . esc_html( $p['weekend'] ) . '</p></div>';

/* 2. About / Intended participants / How we are different: ONE tab component (PCCP: three cards, 22 Dec 2026) */
if ( ! empty( $p['cards_wc'] ) ) {
	if ( empty( $p['wcards'] ) ) {
		$sections[] = ezh_section( 'ezpg-about ezpg-about--cards', ezpg_cards_html( $p, $checks, $checkout ) );
	}
} elseif ( empty( $p['no_about'] ) ) {
	$sections[] = ezh_section(
		'ezpg-about',
		'<div class="ezpg-inner"><div class="ezpg-card ezpg-about__grid' . ( $badge_html ? '' : ' ezpg-about__grid--full' ) . '"><div class="ezpg-about__main"><span class="ezpg-eyebrow">' . esc_html( $p['eyebrow'] ?? 'Become a Coach the World Recognises' ) . '</span>' . $tabs_html( 'About the programme', $p['tabs_about'] ) . '<div class="ezpg-cta">' . $link_enrol . '</div></div>' . $badge_html . '</div></div>'
	);
}

/* 3. Modules A to E */
$mods = '';
if ( ! empty( $p['modules'] ) ) {
foreach ( $p['modules'] as $m ) {
	$mods .= '<li class="ezpg-mod"><span class="ezpg-mod__letter">' . esc_html( $m[0] ) . '</span><div><small>' . esc_html( $m[1] ) . '</small><h3>' . $m[2] . '</h3><p>' . esc_html( $m[3] ) . '</p></div></li>';
}
$sections[] = ezh_section(
	'ezpg-journey',
	'<div class="ezpg-inner"><span class="ezpg-eyebrow">Modules</span><h2>' . ( $p['mods_h2'] ?? 'The Programme Guides You Through the <span class="ez37-hl">ABCDE of Coaching</span>' ) . '</h2><ol class="ezpg-mods">' . $mods . '</ol></div>'
);
}

/* 3b. Text cards after the modules (ACCP: Practice and evaluation) */
if ( ! empty( $p['cards_wc'] ) && ! empty( $p['wcards'] ) ) {
	$sections[] = ezh_section( 'ezpg-about ezpg-about--cards', ezpg_cards_html( $p, $checks, $checkout ) );
}

/* 6. Programme information: ONE accordion (goals, approaches, DEIJ, entry requirements, philosophy, learning goals) */
if ( ! empty( $p['info'] ) ) {
$sections[] = ezh_section(
	'ezpg-info',
	'<div class="ezpg-inner"><h2>Programme <span class="ez37-hl">Information</span></h2>' . $acc_html( 'ezpg-info', $p['info'] ) . '</div>'
);
}

/* Faculty (programme leadership; photos and roles from the brochure). Shown in the left column of the Fee and Enrolment section, beside the sticky fee card. */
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
foreach ( (array) ( $p['roles'] ?? array() ) as $rk => $rv ) {
	if ( isset( $people[ $rk ] ) ) {
		$people[ $rk ][1] = $rv;
	}
}
$fac = '';
foreach ( $p['faculty'] as $slug ) {
	if ( ! isset( $people[ $slug ] ) ) {
		continue;
	}
	$fac .= '<article class="ezpg-person">' . ( ! empty( $coach_imgs[ $slug ] ) ? '<img src="' . esc_url( $coach_imgs[ $slug ] ) . '" alt="' . esc_attr( $people[ $slug ][0] ) . '" loading="lazy">' : '' )
		. '<h3>' . esc_html( $people[ $slug ][0] ) . '</h3><p>' . esc_html( $people[ $slug ][1] ) . '</p></article>';
}
$faculty_html = '<div class="ezpg-fee__faculty ezpg-slider" data-ezpg-slider><div class="ezpg-slider__head"><h2>Meet Your <span class="ez37-hl">Faculty</span></h2>'
	. '<div class="ezpg-slider__nav"><button type="button" class="ezpg-slider__btn ezpg-slider__btn--prev" aria-label="Previous faculty members" data-dir="-1">' . ezh_i( 'arrow' ) . '</button><button type="button" class="ezpg-slider__btn" aria-label="Next faculty members" data-dir="1">' . ezh_i( 'arrow' ) . '</button></div></div>'
	. '<div class="ezpg-slider__track" role="region" aria-label="Faculty members" tabindex="0">' . $fac . '</div>'
	. '<script>(function(){document.querySelectorAll("[data-ezpg-slider]").forEach(function(w){var t=w.querySelector(".ezpg-slider__track"),b=w.querySelectorAll(".ezpg-slider__btn");function upd(){var m=t.scrollWidth-t.clientWidth-2;b[0].disabled=t.scrollLeft<=2;b[1].disabled=t.scrollLeft>=m;}b.forEach(function(x){x.addEventListener("click",function(){t.scrollBy({left:parseInt(x.dataset.dir,10)*t.clientWidth,behavior:"smooth"});});});t.addEventListener("scroll",upd,{passive:true});window.addEventListener("resize",upd);upd();});})();</script></div>';

/* 7. Fee + enrol panel (the CTA feeds the payment plugin's checkout) */
$sections[] = ezh_section(
	'ezpg-fee',
	'<div class="ezpg-fee__grid">
	<div class="ezpg-fee__text">
		<h2>Fee and <span class="ez37-hl">Enrolment</span></h2>
		' . ( $p['fee_sub'] ?? '<p class="ezpg-sub">Fees are exclusive of VAT. You can pay in full online now by card. If you would prefer a flexible payment plan by module, or want to hear about our special offer rates, please <a href="' . esc_url( $calendly ) . '" target="_blank" rel="noopener">book a call with us</a>.</p>' ) . ( $p['how'] ?? '<ol class="ezpg-how">
			<li><b>Share your details</b><span>A short enrolment form with your contact details and what you hope to achieve.</span></li>
			<li><b>Read and accept the Enrolment Agreement</b><span>It opens in a side panel so you never leave the form. Your acceptance is recorded with your order.</span></li>
			<li><b>Pay securely on Stripe</b><span>Your card details go to Stripe, never to us. You are charged in US dollars.</span></li>
		</ol>' ) . $extra_html . $benefits_html . $overview_html . $faculty_html . '
	</div>
	<aside class="ezpg-fee__card" aria-label="Programme fee">
		<span class="ezpg-fee__label">Investment</span>'
	. ( '' !== $price ? '<span class="ezpg-fee__price">' . esc_html( $price ) . '</span>' : '' )
	. '<span class="ezpg-fee__name">' . esc_html( $p['title'] ) . '</span>
		<a class="ez37-btn ez37-btn--lg" href="' . esc_url( $checkout ) . '">Enrol Now ' . ezh_i( 'arrow' ) . '</a>
		<span class="ezpg-fee__note">' . ezh_i( 'lock' ) . 'Secure payment by Stripe</span>
		<a class="ezpg-fee__link" href="' . esc_url( $calendly ) . '" target="_blank" rel="noopener">Questions? Book a discovery call</a>' . $delivery_html . '
	</aside></div>'
);

if ( $p['alumni'] ?? true ) {
/* 6a. After you graduate: graduation lead-in + four alumni support cards (client text from the previous EZ Coaching page; titles are ours) */
$ac = '';
foreach ( $alumni_cards as $n => $c ) {
	$tip = '';
	if ( ! empty( $c[3] ) ) {
		$tid = 'ezpg-tip-' . $n;
		$tip = '<span class="ezpg-tip"><button type="button" class="ezpg-tip__btn" aria-describedby="' . $tid . '" aria-label="More about ' . esc_attr( $c[1] ) . '"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 16v-5"/><circle cx="12" cy="8" r="0.6" fill="currentColor"/></svg></button><span class="ezpg-tip__box" role="tooltip" id="' . $tid . '">' . esc_html( $c[3] ) . '</span></span>';
	}
	$ac .= '<article class="ezpg-acard"><div class="ezpg-acard__img">' . ( ! empty( $alumni_imgs[ $c[0] ] ) ? '<img src="' . esc_url( $alumni_imgs[ $c[0] ] ) . '" alt="' . esc_attr( $c[1] ) . '" loading="lazy">' : '' ) . '</div><div class="ezpg-acard__head"><h3>' . ( ezpg_alumni_link( $c[0] ) ? '<a class="ezpg-acard__link" href="' . esc_url( ezpg_alumni_link( $c[0] ) ) . '">' . esc_html( $c[1] ) . '</a>' : esc_html( $c[1] ) ) . '</h3>' . $tip . '</div><p>' . esc_html( $c[2] ) . '</p></article>';
}
$sections[] = ezh_section(
	'ezpg-alumni',
	'<div class="ezpg-inner"><span class="ezpg-eyebrow">After you graduate</span><h2>How We <span class="ez37-hl">Support Our Alumni</span></h2>
	<p class="ezpg-alumni__lead">The graduation is a landmark event in the coach training calendar. It is a symbol of progression to the start of the next chapter in the life of a Certified Coach.</p>
	<p class="ezpg-alumni__lead">We provide support to our alumni through a dedicated team led by an ICF credential coach, offering opportunities for alumni to demonstrate their coaching skills to clients and succeed as professional coaches.</p>
	<div class="ezpg-alumni__grid">' . $ac . '</div><p class="ezpg-alumni__more"><a class="ezs-link" href="' . esc_url( ezh_url( 'alumni' ) ) . '">See what we offer our Alumni</a></p></div>'
);
}

/* 8. Policies: ONE tab component */
if ( ! empty( $p['policies'] ) ) {
	$sections[] = ezh_section(
		'ezpg-policies',
		'<div class="ezpg-inner"><h2>Programme <span class="ez37-hl">Policies</span></h2>' . $acc_html( 'ezpg-policies', $p['policies'] ) . '</div>'
	);
}

/* 6c. Testimonials from past participants of this programme (permissions still to be confirmed before go-live) */
$qh = '';
foreach ( $p['quotes'] as $slug ) {
	if ( ! isset( $quotes_all[ $slug ] ) ) {
		continue;
	}
	$q   = $quotes_all[ $slug ];
	$img = $testi[ $slug ] ?? '';
	$av  = $img ? '<img src="' . esc_url( $img ) . '" alt="' . esc_attr( $q[0] ) . '" loading="lazy">' : '<i>' . esc_html( mb_substr( $q[0], 0, 1 ) ) . '</i>';
	$qh .= '<div class="ezh-quote"><div class="q">&ldquo;</div><p>' . esc_html( $q[1] ) . '</p><div class="ezh-person">' . $av . '<div><b>' . esc_html( $q[2] ) . '</b><span>' . esc_html( $q[3] ) . '</span></div></div></div>';
}
if ( '' !== $qh ) {
	$sections[] = ezh_section( 'ezpg-quotes', '<div class="ezpg-inner"><h2>What People <span class="ez37-hl">Say About Us</span></h2><div class="ezpg-quotes__grid">' . $qh . '</div></div>' );
}

/* Pull quote (optional) */
if ( ! empty( $p['pullquote'] ) ) {
	$sections[] = ezh_section( 'ezs-quote', '<div class="ezh-wrap"><figure class="ezs-quote__fig"><span class="ezs-quote__mark" aria-hidden="true">&ldquo;</span><blockquote>' . esc_html( $p['pullquote'][0] ) . '</blockquote><figcaption>' . esc_html( $p['pullquote'][1] ) . '</figcaption></figure></div>' );
}

/* 9. Enrolment questions (describe the real flow; no policy wording is invented here) */
$sections[] = ezh_section_faq(
	$p['faq'] ?? array(
		array( 'How do I enrol?', 'Choose Enrol Now, complete the enrolment form, read and accept the Enrolment Agreement, then pay securely on Stripe. It takes a couple of minutes.' ),
		array( 'Where can I read the Enrolment Agreement?', 'On the enrolment page, before you pay. Tick the agreement box or follow the link and it opens in a panel on the right of the screen. You must accept it to continue, and a record of your acceptance is stored with your order.' ),
		array( 'How do I pay?', 'Card payments (including Apple Pay and Google Pay where your device supports them) are taken securely by Stripe. EZ37 Solutions never sees or stores your card details.' ),
		array( 'What happens after I pay?', 'You receive an email confirming your payment, your receipt from Stripe and your programme material. If nothing arrives within a few minutes, check your spam folder, then contact us.' ),
		array( 'Can my organisation pay, or do you issue invoices?', 'Yes. Please use our Contact page to tell us what your organisation needs and we will arrange it with you.' ),
	)
);

/* 10. Closing CTA band (existing component) */
if ( ! empty( $p['help_cta'] ) ) {
	$hc   = is_array( $p['help_cta'] ) ? $p['help_cta'] : array();
	$help = array(
		'text'   => $hc['text'] ?? 'Not sure which level is right for you?',
		'button' => $hc['button'] ?? 'Book a free one-hour call',
		'url'    => ( 'checkout' === ( $hc['to'] ?? '' ) ) ? $checkout : ezh_calendly_url(),
		'new'    => 'checkout' !== ( $hc['to'] ?? '' ),
	);
	/* PCCP and ACCP: pale band, 'Not sure which level?' and the main button (22 Dec 2026) */
	$sections[] = ezh_section(
		'ezpg-help',
		'<div class="ezpg-inner"><div class="ezpg-help__in"><p>' . esc_html( $help['text'] ) . '</p><a class="ez37-btn" href="' . esc_url( $help['url'] ) . '"' . ( $help['new'] ? ' target="_blank" rel="noopener"' : '' ) . '>' . esc_html( $help['button'] ) . '</a></div></div>'
	);
} else {
$sections[] = ezh_section(
	'ezp-enrol',
	'<div class="ezh-wrap"><div class="ezp-enrol">
	<div><h2>' . ( $p['cta_h2'] ?? 'Ready To Start Your <span class="ez37-hl">Certification Journey?</span>' ) . '</h2>
	<p>Enrol online in a couple of minutes. You will pay securely on Stripe and receive your confirmation and programme material by email.</p></div>
	<div class="ezp-enrol__cta"><a class="ez37-btn ez37-btn--lg" href="' . esc_url( $checkout ) . '">Enrol Now ' . ezh_i( 'arrow' ) . '</a>
	<span class="ezp-enrol__note">' . ezh_i( 'lock' ) . 'Secure payment by Stripe</span></div>
	</div></div>'
);
}

$comp_js = file_exists( dirname( __DIR__ ) . '/design/ez37-components.js' ) ? (string) file_get_contents( dirname( __DIR__ ) . '/design/ez37-components.js' ) : '';
if ( '' === $comp_js ) {
	WP_CLI::warning( 'design/ez37-components.js not found; the policy tabs will not switch.' );
}
$last = count( $sections ) - 1;
$sections[ $last ]['elements'][0]['settings']['html'] .= '<script>' . $comp_js . '</script>';

ezh_save_page( $page->ID, $sections, array( 'ez37-redesign.css', 'ez37-home.css', 'ez37-programme.css', 'ez37-bhero.css', 'ez37-leadership.css', 'ez37-components.css', 'ez37-pcert.css', 'ez37-quote.css' ) );

WP_CLI::success( $p['title'] . ' built: ' . get_permalink( $page->ID ) );
