<?php
/**
 * EZ37 redesign — build the HOME (editable) page: the home page with native Elementor widgets. LOCAL DEVELOPMENT ONLY.
 *
 * Fills the private "Home v2" page (created by header-footer-local.php) with
 * every home section, laid out to follow the reference design but using only
 * the EZ37 design-system colours, fonts and buttons.
 *
 * Each section is an Elementor container (so spacing/background stay editable)
 * holding one HTML widget with the section markup. Copy is PLACEHOLDER copy.
 *
 * Run from the project root:
 *   ddev exec wp --path=/var/www/html/wordpress eval-file /var/www/html/bin/home-editable-local.php
 *
 * COPY of bin/home-local.php. The original is untouched. Converted to native widgets: About, Quote,
 * Our Solutions cards, How We Partner With You, Resources, Peer to Peer band, Case study, Programmes tabs, Hero. Everything else still uses the HTML builders.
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

$page = get_page_by_path( 'home-editable-v2', OBJECT, 'page' );
if ( ! $page ) {
	WP_CLI::error( 'Page home-editable-v2 not found. Run bin/header-footer-local.php first.' );
}

/* ----------------------------------------------------------------- helpers */
require_once __DIR__ . '/lib/ezh-lib.php';
require_once __DIR__ . '/lib/ezn-lib.php';
$contact  = ezh_url( 'contact-us' );
$solution = ezh_url( 'solutions' ); // Solutions page (bin/solutions-local.php)
$cases    = ezh_url( 'contact-us' ); // 'Case Studies' is menu-only (no page); placeholder target until case-study pages exist
$blog     = ezh_url( 'blog' );
$about    = ezh_url( 'about' );
$logos    = array( 'Client Logo', 'Partner Name', 'Organisation', 'Company Name', 'Institution', 'Brand Name' );

$logo_urls = ezh_logo_urls();
/* Hand-drawn circle used by "alumni" (section 250) and the coach labels; defined early because it is used before its old position. */
$circle_svg = '<svg class="ezh-circle" viewBox="0 0 300 80" preserveAspectRatio="none" aria-hidden="true"><path pathLength="1" d="M268 20C240 4 150 0 70 10C18 17 4 42 40 60C82 78 222 80 272 56C298 42 288 20 226 8"/></svg>';

$sections = array();

/* ------------------------------------------------------------------ 1 hero (full-bleed photo carousel) */
/* Slides are photos from design/*; add or swap files there (new filenames for replacements) and list them here. */
$hi = ezh_media_dir( 'hero', '_ez37_hero' ); // design/hero/banner-1..3.jpg (wide photos that scale to desktop)
// focal point per photo so faces stay visible when the image is cropped (desktop x, mobile x)
/* Navigation style for this page: 'flat' = full-width white bar (second main nav); '' = the rounded floating bar (default site-wide). */
$nav_flat = true;
$nav_switch = false; // DEV ONLY: shows a small "Nav: Flat/Rounded" switch bottom-left so both navs can be compared. Set false (or remove) before go-live.
// Three messages from the client brief (16 Dec 2026): headline, paragraph, the slide's own button label and link.
$hr_url   = ezh_url( 'business-management-consulting' );
$cert_url = ezh_url( 'coach-certification' );
$copy_default = array( 'We turn<br>strategy into<br><span>leaders who execute</span>', 'Coaching, assessment and learning that equip executives and teams to lead confidently - and turn strategy into visible results.', 'Explore Solutions', $solution );
$copy_two     = array( 'Build the<br>organisation your<br><span>strategy needs</span>', 'HR advisory that aligns your structure, culture and people with where your organisation is going.', 'Explore HR Advisory', $hr_url );
$copy_three   = array( 'Develop <span>certified coaches</span> within your organisation', 'We train your people through our ICF-accredited Level 1 and Level 2 programmes. Individuals can join too.', 'Explore Coach Certification', $cert_url );
// photo, focal point desktop, focal point mobile, [headline html, paragraph]
$hero_slides = array(
	array( $hi['banner-1-office'] ?? $hi['banner-1-team'] ?? $hi['banner-1'] ?? '', '50% 38%', '50% 38%', $copy_default ), // 22 Dec 2026: boardroom photo (was banner-1-team)
	array( $hi['banner-2'] ?? '', '72% 30%', '70% 30%', $copy_two ),
	array( $hi['banner-3-sharp'] ?? '', '70% 30%', '66% 30%', $copy_three ),
);
$hero_slides = array_values( array_filter( $hero_slides, static function ( $x ) { return '' !== $x[0]; } ) );
$hs = '';
$hd = '';
$hc = '';
$book_btn = '<a class="ez37-btn" href="' . esc_url( ezh_calendly_url() ) . '" target="_blank" rel="noopener">Book a Consultation</a>';
foreach ( $hero_slides as $i => $sl ) {
	$btns = '<div class="ezs-hero__btns">' . $book_btn . '<a class="ezs-hero__ghost" href="' . esc_url( $sl[3][3] ) . '">' . esc_html( $sl[3][2] ) . '</a></div>';
	$hs .= '<div class="ezs-hero__slide' . ( 0 === $i ? ' is-on' : '' ) . '" style="background-image:url(' . esc_url( $sl[0] ) . ');--pos:' . $sl[1] . ';--posm:' . $sl[2] . '" role="img" aria-label="EZ37 coaching and leadership programmes"></div>';
	$hc .= '<div class="ezs-hero__copy' . ( 0 === $i ? ' is-on' : '' ) . '"><' . ( 0 === $i ? 'h1' : 'h2' ) . ' class="ezs-hero__title">' . $sl[3][0] . '</' . ( 0 === $i ? 'h1' : 'h2' ) . '><p>' . $sl[3][1] . '</p>' . $btns . '</div>';
	$hd .= '<button type="button" class="ezs-hero__dot' . ( 0 === $i ? ' is-on' : '' ) . '" aria-label="Show slide ' . ( $i + 1 ) . '"></button>';
}
$hero_js = '(function(){var r=document.getElementById("ezs-hero");if(!r||r._ez){return;}r._ez=1;var sl=r.querySelectorAll(".ezs-hero__slide"),cp=r.querySelectorAll(".ezs-hero__copy"),dt=r.querySelectorAll(".ezs-hero__dot"),i=0,t,reduce=window.matchMedia&&window.matchMedia("(prefers-reduced-motion: reduce)").matches;'
	. 'function go(n){i=(n+sl.length)%sl.length;sl.forEach(function(s,k){s.classList.toggle("is-on",k===i);});cp.forEach(function(c,k){c.classList.toggle("is-on",k===i);});dt.forEach(function(d,k){d.classList.toggle("is-on",k===i);});}'
	. 'function start(){if(reduce||sl.length<2){return;}clearInterval(t);t=setInterval(function(){go(i+1);},6000);}'
	. 'dt.forEach(function(d,k){d.addEventListener("click",function(){go(k);start();});});r.addEventListener("mouseenter",function(){clearInterval(t);});r.addEventListener("mouseleave",start);start();})();';
$switch_js = '(function(){var m=document.querySelector(".ezs-navflat");if(!m){return;}var par=m.parentNode,K="ezNav",q=new URLSearchParams(location.search).get("nav"),cur=q||(function(){try{return sessionStorage.getItem(K);}catch(e){return null;}})()||"flat";'
	. 'var b=document.createElement("button");b.type="button";b.className="ezs-navswitch";document.body.appendChild(b);'
	. 'function apply(v){cur=v;if(v==="flat"){if(!m.isConnected){par.insertBefore(m,par.firstChild);}}else{m.remove();}b.textContent="Nav: "+(v==="flat"?"Flat":"Rounded")+" (tap to switch)";try{sessionStorage.setItem(K,v);}catch(e){}}'
	. 'b.addEventListener("click",function(){apply(cur==="flat"?"rounded":"flat");});apply(cur);})();';
$sections[] = ezn_section_hero( $hero_slides, ezh_calendly_url(), $solution );

/* ------------------------------------------------------------------ 3 logos */
$sections[] = ezn_section_logos( $logo_urls );

/* Website update 21 Dec 2026: challenge cards + impact figures (HTML sections, as for the other new Home bands). */
$sections[] = ezh_section_challenges();
$sections[] = ezh_section_impact_figures();


/* -------------------------------------------------------------- 6 about (EZ37 Difference) */
$about_imgs = ezh_media_dir( 'about', '_ez37_about' ); // design/about/main.jpg + inset.jpg
$ceo_img    = ( ezh_media_dir( 'coaches', '_ez37_coach' ) )['adaora-ayoade'] ?? '';
function ezh_about_img( string $url, string $alt, string $cls ): string {
	if ( $url ) {
		return '<div class="' . $cls . '"><img src="' . esc_url( $url ) . '" alt="' . esc_attr( $alt ) . '" loading="lazy"></div>';
	}
	return '<div class="' . $cls . ' ezh-about__ph" role="img" aria-label="' . esc_attr( $alt ) . '"></div>';
}
$sections[] = ezn_section_about( $about_imgs, $ceo_img, ezh_calendly_url() );

/* ------------------------------------------------- quote band (from the live site) */
/* Quote band removed 21 Dec 2026 (website update deck). To restore, uncomment:
// $sections[] = ezn_section_quote( 'Visionary companies don’t just demand the best talent – they create it', 'Harvard Business School' );
*/

/* ------------------------------------------------- 4 solutions card grid */
/* Plain, standard layout (cards with a photo on top). Placeholder photos: swap files in design/about, design/process, design/case. */
$img_about   = ezh_media_dir( 'about', '_ez37_about' );
$img_proc    = ezh_media_dir( 'process', '_ez37_proc' );
$img_case    = ezh_media_dir( 'case', '_ez37_case' );
$img_sol     = ezh_media_dir( 'solutions', '_ez37_solutions' );
/* The five core services (same structure as the Solutions mega menu) plus Business and Management Consulting. Anchors point at the sections on the Solutions page. */
$cards = array(
	array( $img_sol['assessment-services'] ?? '', 'HR Advisory', 'HR advisory, assessments, public sector solutions, storytelling and design thinking to strengthen how your organisation performs.', ezh_url( 'business-management-consulting' ) ),
	array( $img_sol['facilitation-training-home'] ?? $img_sol['facilitation-training'] ?? '', 'Facilitating Learning', 'Practical, engaging facilitation and training that turns learning into lasting change.', ezh_url( 'facilitating-learning' ) ),
	array( $img_sol['assessments-hero'] ?? ( $img_sol['assessment-services'] ?? '' ), 'Assessments', 'Psychometric evaluations covering personality, behavior, and cognition assessments, tailored to your organisation.', ezh_url( 'assessments' ) ),
	array( $img_sol['coach-certification-badges'] ?? ( $img_sol['coach-certification'] ?? '' ), 'Coach Certification', 'ICF-accredited Level 1 (PCCP) and Level 2 (ACCP) programmes that take you from foundations to advanced coaching practice.', ezh_url( 'coach-certification' ) ),
	array( $img_proc['step-2'] ?? '', 'Mentor Coaching', 'Mentor coaching, the Mentor Coach Specialisation (MCS) and the Advanced Mentor Coaching Mastery Program (AAMC) for experienced coaches.', ezh_url( 'mentor-coaching' ) ),
	array( $img_sol['business-consulting'] ?? '', 'Business and Management Consulting', 'We work alongside leadership, HR and talent teams to design the frameworks, structures and processes that enable people to perform effectively.', ezh_url( 'contact-us' ) ),
);
$ch = '';
foreach ( $cards as $c ) {
	$ch .= '<article class="ezs-card"><div class="ezs-card__img">' . ( $c[0] ? '<img src="' . esc_url( $c[0] ) . '" alt="" loading="lazy">' : '' ) . '</div><div class="ezs-card__body"><h3>' . esc_html( $c[1] ) . '</h3><p>' . esc_html( $c[2] ) . '</p><a class="ezs-link" href="' . esc_url( $c[3] ) . '">' . esc_html( 'Explore ' . $c[1] ) . '</a></div></article>';
}
/* 'Our Solutions' card grid moved to the Solutions page (22 Dec 2026): bin/solutions-editable-local.php */
$ezs_grid_idx = count( $sections ) - 1;

/* The three feature bands (Coaching programmes, Assessments, Learning and certification) now live on the Solutions page: bin/solutions-local.php */

/* ---------------------------------------------------------------- 7 numbers */
$testi = ezh_media_dir( 'testimonials', '_ez37_testi' );
/* Testimonials carousel: 2 per view on desktop, 1 on mobile. Add a testimonial = add one ezh_testi() line; photo = design/testimonials/<slug>.jpg.
   All six entries are real testimonials (permissions still to be confirmed before go-live). */
/* Full-length versions were trimmed to their first paragraph to keep the carousel compact. Removed paragraphs:
   - ¶ This programme, with its meticulously designed curriculum and practical approach to both online and in-person learning, has truly enhanced my skill set and broadened my horizons. I highly recommend it to anyone seeking to develop a robust understanding of modern teaching methods and create more engaging and effective learning experiences.
   - ¶ I am already applying the principles and skills from the training, so I can confidently say it was a good investment.
   - ¶ The Professional Coach Certification Programme attracted a varied group of experienced business leaders, enhancing collaborative learning in both formal group sessions and self-managed practice pods. ¶ The course was well structured and facilitated to create a safe and highly engaged team atmosphere.
   - ¶ I met new people and built a network of coaches and future professional colleagues. The class pods were awesome!
*/
$sections[] = ezn_section_testimonials(
	array(
		array( $testi['nafisah-muhammad-buba'] ?? '', 'Nafisah Muhammad Buba', 'My experience training with EZ37 Solutions Ltd was absolutely AWESOME! With over 20 years in HR leadership, this programme gave me the exact foundation I needed for personal growth and to launch my own coaching practice for young professionals.', 'Nafisah Muhammad Buba, ACC', 'Head Human Capital Management and Administrative Services' ),
		array( $testi['tayo-ilori'] ?? '', 'Tayo Ilori', 'EZ37 Solutions Ltd provided a very professional and engaging experience. The programme gave me the exact leadership edge I needed to step into a coach manager role and build my own coaching practice.', 'Tayo Ilori, ACC', 'Director, Supply Chain Operations, Honeywell Flour Mills Plc' ),
		array( $testi['sanet-olufunmilola-de-lange'] ?? '', 'Sanet Olufunmilola de Lange', 'Adaora was amazing. Her wealth of knowledge, practical insights, and unwavering support made this experience incredibly valuable and impactful. It is not just about what she taught, but how it sparked our curiosity to learn more and delve deeper.', 'Sanet Olufunmilola de Lange', 'Founder and MD, NexaRoot' ),
		array( $testi['nnennaya-kalu-umeh'] ?? '', 'Nnennaya Kalu-Umeh', 'Thank you EZ37 Solutions Limited, Coach Adaora and the team. The &lsquo;Facilitating Learning Online and In-Person&rsquo; course has been on my wishlist for some time, and I am so glad that I finally did it.', 'Nnennaya Kalu-Umeh', 'Technical Advisor to DG/CEO and Programme Manager, NHIA Leadership Development Programme (NLDP)' ),
		array( $testi['david-barnard'] ?? '', 'David Barnard', 'EZ37 Solutions Ltd drew together an outstanding group of tutors from Africa, Europe, and North America. Each brought distinctive perspectives and experience to the learning of our group.', 'David Barnard, ACC', 'Founder and Director, Pracsy Advisory Limited' ),
		array( $testi['brighton-ochieng'] ?? '', 'Brighton Ochieng', 'It was very refreshing for me, especially to fully understand what coaching is and is not. I was able to learn from the best on how to truly coach. The mentor coaching sessions were a real revelation, helping me fully understand and experience the ICF Core Competencies in practice.', 'Brighton Ochieng', 'Chief Operations/Technical Officer, Promasidor Nigeria' )
	)
);

// Testimonials sit straight after the Our Solutions card grid, before the feature bands.
$ezs_testi = array_pop( $sections );
array_splice( $sections, $ezs_grid_idx + 1, 0, array( $ezs_testi ) );

// Case study card sits straight after the Testimonials. Set $show_case to false to hide it again.
$show_case = true;
$ezs_case  = $show_case ? ezn_section_case( $img_case['case-study-meeting'] ?? '', ezh_url( 'case-team-coaching-fmcg' ), $contact ) : null;

/* --------------------------------------------------------------- 4 problem */
/* Hidden for now (kept in the project): set to true to show "The challenge" again.
   The section itself lives in bin/lib/ezh-lib.php as ezh_section_problem() so other pages can use it. */
$show_problem = false;
if ( $show_problem ) {
	$sections[] = ezh_section_problem( $contact );
}

/* ------------------------------------------------------------ 10 framework */
/* Hidden for now (kept in the project): set to true to show "The Six Levels" again.
   The section lives in bin/lib/ezh-lib.php as ezh_section_framework() so other pages can use it. */
$show_framework = false;
if ( $show_framework ) {
	$sections[] = ezh_section_framework( $about );
}

/* --------------------------------------------------------------- 11 resources */
/* Hidden for now (kept in the project): set to true to show "Resources" again.
   The section lives in bin/lib/ezh-lib.php as ezh_section_resources() so other pages can use it. */
/* Programme tabs: two programmes people can enrol in from Home (Enrol Now goes to each programme page). */
$lead_imgs = ezh_media_dir( 'leadership', '_ez37_lead' );
$ezs_prog = ezn_section_programmes(
	array(
		array(
			'Mentor Coach Specialization (MCS) Training',
			'ICF accredited, Cohort 3 open',
			'Mentor Coach Specialization (MCS) Training',
			'An ICF-accredited 10-hour programme for experienced coaches seeking the ICF Mentor Coach Specialization (MCS) credential. Registration for the current cohort is open, with early bird rates until 31 December 2026.',
			array( 'Meets the 10-hour accredited-education requirements for your MCS eligibility', 'Provides formal recognition and market differentiation', 'Deepen your coaching practice through feedback and reflective learning', 'Led by ICF Master Certified Coaches (MCCs) with global expertise' ),
			ezh_media_dir( 'programmes', '_ez37_prog' )['mcs-cohort-3'] ?? '',
			ezh_url( 'mcs' ),
			'poster',
		),
		array(
			'Professional Coaching Certification Programme (PCCP)',
			'ICF Level 1 accredited',
			'Professional Coaching Certification Programme (PCCP)',
			'A 60-hour ICF-accredited programme, including 10 hours of mentor coaching, that gives you a clear pathway to the ICF ACC credential.',
			array( 'Develop and improve leadership skills', 'Fast track personal and professional development', 'Gain financial independence', 'Work from any location', 'Strengthen relationships', 'Expand professional networks' ),
			( ezh_media_dir( 'about', '_ez37_about' )['pccp-training'] ?? ( $lead_imgs['team-flipchart'] ?? '' ) ),
			ezh_url( 'pccp' ),
		),
		array(
			'Advanced Coach Certification Programme (ACCP)',
			'ICF Level 2 accredited',
			'Advanced Coach Certification Programme (ACCP)',
			'The Advanced Coach Certification Programme (ACCP) aims for participants to demonstrate the ICF core competencies at an advanced level, thus providing excellent value for clients and organisations. The ACCP is designed to meet the Level 2 Coaching Education requirements of the ICF.',
			array( 'Gain confidence to work with a broader range of clients by developing advanced coaching skills', 'Attain the required training hours to apply for a PCC credential', 'Support to accumulate qualification practice hours for a PCC credential' ),
			( ezh_media_dir( 'about', '_ez37_about' )['accp-coaching'] ?? ezh_media_dir( 'about', '_ez37_about' )['accp-meeting'] ?? '' ),
			ezh_url( 'accp' ),
		),
	)
);

/* Alumni band: the free Peer to Peer programme sits right under the paid programmes. */
// HIDDEN at the client's request (Dec 2026): EZ Peer to Peer Coaching band. To restore, delete the opening and closing comment markers below and re-run this script.
/*
$peer_imgs  = ezh_media_dir( 'peer', '_ez37_peer_img' );
$sections[] = ezn_section_peer( $peer_imgs['peer-people-hd'] ?? '', ezh_url( 'peer-to-peer-coaching' ) );
*/

$ezs_process = ezn_section_process(); // How We Partner With You; placed straight after the Case study (see splice below)
$show_resources = false; // Resources band hidden at the client's request; set to true and re-run this script to show it again.
if ( $show_resources ) {
	$sections[] = ezn_section_resources( $blog, $contact );
}

/* ------------------------------------------------------------------ 12 team */
$coach_imgs = ezh_media_dir( 'coaches', '_ez37_coach' );

// slug, name, portfolio (credential), profile URL. Credentials are from the "Meet the Faculty" list on the current site.
$coaches = array(
	array( 'adaora-ayoade', 'Adaora Ayoade', 'ICF-MCC', 'https://www.linkedin.com/in/adaora-ayoade-mcipm-phri-miod' ),
	array( 'peter-a-james', 'Dr. Peter A. James', 'ICF-PCC', 'https://www.linkedin.com/in/drpeterajames' ),
	array( 'svea-van-der-hoorn', 'Dr. Svea van der Hoorn', 'ICF-MCC', '' ),
	array( 'patricia-akinlotan', 'Patricia Akinlotan', 'ICF-PCC', 'https://www.linkedin.com/in/patriciaakinlotan' ),
	array( 'zuzanna-mazurek', 'Zuzanna Mazurek', 'PCC, ICF Coach', 'https://www.linkedin.com/in/zuzanna-mazurek' ),
	array( 'abigail-isokpan', 'Abigail Isokpan', 'MCC, ICF Coach', 'https://www.linkedin.com/in/abigail-isokpan-29196b7' ),
	array( 'jass-malaney', 'Jass Malaney', 'PCC, ICF Coach', 'https://ezcoaching.org' ),
	array( 'gloria-gbemudu', 'Gloria Gbemudu', 'PCC, ICF Coach', 'https://www.linkedin.com/in/coachgloriagbemudu' ),
	array( 'samson-umurhurhu', 'Samson Umurhurhu', 'PCC, ICF Coach', 'https://www.linkedin.com/in/samson-umurhurhu' ),
	array( 'femi-odelusi', 'Femi Odelusi', 'PCC, ICF Coach', 'https://www.linkedin.com/in/femiodelusi' ),
);

$sections[] = ezn_section_team( $coaches, $coach_imgs );

// Order on Home: Our Solutions, Coaching Team, Testimonials, Case study, the feature bands moved to the Solutions page.
$ezs_team = array_pop( $sections );
array_splice( $sections, $ezs_grid_idx + 1, 0, array( $ezs_team ) );
if ( $ezs_case ) {
	array_splice( $sections, $ezs_grid_idx + 3, 0, array( $ezs_case ) );
}

/* ------------------------------------------------------------------ clients by sector (matches the supplied client-logo image) */
// Layout copied from the client-logo image: rows of boxes, label sitting on the top border. [label, flex weight (0 = fit content), logos]
$client_rows = array(
	array( array( 'Financial Services', 1, array( 'GTCO', 'Wema_Bank', 'FirstBank', 'FBN_Holdings', 'Sterling', 'FCMB', 'Sparkle', 'Bank_of_Industry', 'Advans', 'DBN' ) ) ),
	array(
		array( 'Fintech', 252, array( 'Traction', 'Renmoney' ) ),
		array( 'Insurance', 534, array( 'Africa_Re', 'AXA', 'Leadway_Assurance', 'Sanlam_Allianz' ) ),
		array( 'Technology and Media', 214, array( 'MTN', 'IHS' ) ),
		array( 'Energy', 140, array( 'TotalEnergies' ) ),
	),
	array(
		array( 'Agricultural Sector', 230, array( 'Skretting', 'Durante_Fish_Industry' ) ),
		array( 'FMCG', 926, array( 'NBC', 'HBM_Nigeria', 'Nigerian_Breweries', 'Coca_Cola_HBC', 'Honeywell_Group', 'Sundry_Foods', 'UAC_Foods', 'Promasidor' ) ),
	),
	array(
		array( 'Health', 0, array( 'Lagoon_Hospital' ) ),
		array( 'Fashion', 0, array( 'Ashluxury' ) ),
		array( 'Public Sector', 0, array( 'Public_Sector_Coat_of_Arms_1', 'Public_Sector_Coat_of_Arms_2', 'NDIC' ) ),
		array( 'Non-profit', 0, array( 'Mit_Meth' ) ),
	),
);
$ezs_clients = ezn_section_clients( $client_rows, $logo_urls );
// How We Partner With You follows the Case study (or the Testimonials if the Case study is hidden).
array_splice( $sections, $ezs_grid_idx + ( $ezs_case ? 4 : 3 ), 0, array( $ezs_process ) );
// Clients by sector follows How We Partner With You.
// "Our Coaching Courses & Programs" tabs sit straight before "Our Clients".
array_splice( $sections, $ezs_grid_idx + ( $ezs_case ? 5 : 4 ), 0, array( $ezs_prog ) );
array_splice( $sections, $ezs_grid_idx + ( $ezs_case ? 6 : 5 ), 0, array( $ezs_clients ) );
// Client review 17 Dec 2026: after Our Clients come "Coaching works best...", the brochure form, then the Expo (last section, right above the footer accreditation band).
// 24 Dec 2026: on the editable Home these three are native widgets too; only the form fields and the pop-up stay as working parts.
$ezs_new_idx = $ezs_grid_idx + ( $ezs_case ? 7 : 6 );
array_splice( $sections, $ezs_new_idx, 0, array( ezh_section_every_level( ezh_url( 'coaching-skills-training' ) ), ezh_section_brochure( true ), ezh_section_ice() ) );

/* FAQ now lives on the About page (ezh_section_faq() in bin/lib/ezh-lib.php). */

/* The closing 'Ready To Build Leaders Worth Following?' CTA now lives on the Contact page (bin/contact-local.php). */

/* ------------------------------------------------------------------ save */
ezn_save_page( $page->ID, $sections );

WP_CLI::success( 'Home (editable) built: ' . get_permalink( $page->ID ) );
