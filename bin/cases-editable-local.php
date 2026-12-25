<?php
/**
 * EZ37 redesign — build the CASE STUDY pages (editable). LOCAL DEVELOPMENT ONLY.
 *
 * Two levels, both driven by the $cases and $categories arrays below:
 *   - one page per case study ("the full story");
 *   - one page per Case Studies menu item (a category) that lists every case study in that category.
 * To add a case study: add an entry to $cases and put its slug in the right category's list.
 * Content comes from the client's case study PDFs. The percentages on the home page card are NOT in those PDFs.
 *
 *   ddev exec wp --path=/var/www/html/wordpress eval-file /var/www/html/bin/cases-editable-local.php
 *
 * Run header-footer-local.php first (it creates the four category pages used by the menu).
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
require_once __DIR__ . '/lib/ezm-lib.php';
require_once __DIR__ . '/lib/ezo-lib.php';

$imgs = ezh_media_dir( 'cases', '_ez37_case_img' );
$img_sol = ezh_media_dir( 'solutions', '_ez37_solutions' );
if ( ! empty( $img_sol['facilitation-training'] ) ) {
	$imgs['facilitation-training'] = $img_sol['facilitation-training']; // Facilitating Learning hero photo, usable as a case photo.
}
$book = ezh_calendly_url();

/* ---- Categories = the Case Studies menu items ---- */
$categories = array(
	'cases-team-coaching'       => array( 'Team Coaching', 'How team coaching has helped organisations build synergy, cohesion and high performance.', array( 'case-team-coaching-fmcg' ) ),
	'cases-pccp'                => array( 'Professional Coaching Certification Programme', 'How our ICF-accredited certification programme has equipped organisations with certified coaches.', array( 'case-pccp-financial-institution' ) ),
	'cases-one-to-one-coaching' => array( 'One-to-One Coaching', 'How one-to-one coaching has supported individuals to grow in confidence, communication and decision-making.', array( 'case-one-to-one-foundation' ) ),
	'cases-coaching-skills'     => array( 'Coaching Skills for Leaders and Managers', 'Turn everyday conversations into better engagement, accountability and performance.', array( 'case-coaching-skills-multinational' ) ),
);

/* ---- Case studies (text from the client PDFs) ---- */
$cases = array(
	'case-team-coaching-fmcg' => array(
		'category' => 'cases-team-coaching',
		'title'    => 'A global FMCG Organisation',
		'tagline'  => 'Building team synergy and high performance in an HR function through a seven-month coaching intervention',
		'img'      => 'case-team-coaching-banner', // category page banner
		'photo'    => 'case-team-coaching-meeting', // this case's own photo (tile and case page)
		'need'     => array( 'To enhance team synergy and cohesion within their Human Resources department to drive improved performance. To cultivate a mindset shift, deeper engagement, self-reflection, and adaptability among team members.' ),
		'action'   => array( 'We designed a seven-month coaching intervention tailored to the team&rsquo;s specific needs to achieve this. We began with an assessment to pinpoint areas for growth, which guided our coaching sessions focused on team mindset, psychological safety, and high performance. Following each session, participants engaged in reflective activities in smaller groups to deepen their understanding and apply what they had learned.' ),
		'outcome'  => array(
			'items' => array(
				array( 'Enhanced Team Cohesion and Performance', 'The team demonstrated significant improvements in synergy, cohesion, and psychological safety, leading to increased accountability, responsibility, and ownership.' ),
				array( 'Elevated Emotional Intelligence', 'Participants developed heightened emotional intelligence, fostering stronger relationships and improved team dynamics.' ),
				array( 'Empathetic Communication', 'Communication styles became more compassionate, enhancing collaboration and understanding within the team.' ),
				array( 'Effective Leadership', 'Active listening skills were strengthened, leading to more effective leadership practices.' ),
			),
		),
	),
	'case-pccp-financial-institution' => array(
		'category' => 'cases-pccp',
		'title'    => 'A leading Financial Institution',
		'tagline'  => 'Developing a team of certified coaches across the nation',
		'img'      => 'case-pccp-hd',
		'photo'    => 'case-pccp-financial-institution-hd', // this case's own photo; 'img' stays the category banner photo
		'need'     => array( 'The institution sought to elevate the professionalism of its leadership by developing a team of certified coaches across the nation.' ),
		'action'   => array( 'Accredited by the International Coaching Federation to deliver the Level 1 program to certify coaches, we introduced a 60-hour synchronous and asynchronous coach training program with 10 hours of mentor coaching (7 hours of group coaching and 3 hours of one-to-one coaching). The sessions covered Coaching and Coaching Mindset, Self-Awareness, Maintains Ethical Standards, Establish and Maintains Agreement, Cultivates Trust and Safety, Maintains Presence, Listens Actively, Evokes Awareness, Facilitates Client Growth and Doing of a Coach with the participants utilizing the LMS and having further interactions in pods.' ),
		'outcome'  => array(
			'lead'  => 'The outcome of our coaching program was a profound transformation, as participants demonstrated significant enhancements in their coaching skills for leaders and managers, including:',
			'items' => array(
				array( 'Active Listening', 'Participants developed the ability to attentively hear and understand their clients, leading to deeper connections and more effective communication.' ),
				array( 'Evoking Awareness', 'Participants learned to skillfully guide clients to uncover new insights, perspectives, and motivations, fostering personal growth and development.' ),
				array( 'Facilitating Client Growth', 'Participants became adept at empowering clients to take ownership of their goals, make informed decisions, and achieve success.' ),
			),
			'ripple' => 'The improved coaching skills for leaders and managers and mindset of the participants had a positive ripple effect on the organisation as a whole, resulting in:',
			'items2' => array(
				array( 'Enhanced Team Dynamics', 'Improved communication, collaboration, and trust among team members led to a more cohesive and productive work environment.' ),
				array( 'Increased Productivity', 'As participants applied their new coaching skills for leaders and managers, they were able to facilitate greater efficiency, motivation, and goal achievement within their teams.' ),
			),
			'outro' => array( 'Our coaching program not only equipped participants with the skills and knowledge necessary to become effective coaches but also profoundly impacted organisational performance.', 'By developing the coaching skills for leaders and managers of our participants, we empowered them to drive positive change within their teams and the organisation as a whole.' ),
		),
	),
	'case-one-to-one-foundation' => array(
		'category' => 'cases-one-to-one-coaching',
		'title'    => 'A leading Not for Profit Organisation',
		'tagline'  => 'One-to-one coaching for a scholar: self-awareness, communication, and decision-making',
		'img'      => 'case-one-to-one-hd',
		'photo'    => 'case-one-to-one-foundation-hd', // this case's own photo; 'img' stays the category banner photo
		'need'     => array( 'The Foundation sought to develop well-rounded scholars by providing coaching focused on three key areas: self-awareness, communication and performance, and problem-solving and decision-making.' ),
		'action'   => array(
			'The coaching engagement began with a pre-DISC (DISC) assessment, which provided a comprehensive understanding of the scholar&rsquo;s behavioral style. This assessment helped identify areas for improvement and informed the coaching approach.',
			'<strong>Coaching Sessions:</strong> Nine one-on-one coaching sessions were conducted over three months to support the scholar&rsquo;s growth and development. The sessions focused on building self-awareness, improving communication skills, and enhancing problem-solving and decision-making abilities.',
			'<strong>Post-Assessment:</strong> Three months after the initial sessions, a post-DISC assessment was conducted to measure the impact of the coaching. This evaluation revealed significant improvements in the scholar&rsquo;s behavioral style, including: increased self-awareness and confidence; improved communication and interpersonal skills; and enhanced problem-solving and decision-making abilities.',
			'<strong>Follow-up Coaching:</strong> Due to the success of the initial coaching sessions, the scholar opted for additional coaching sessions to integrate their newly acquired insights and skills further. Ten additional coaching sessions were delivered over a year and a half, with pre- and post-DISC assessments to guide the scholar&rsquo;s progress.',
		),
		'outcome'  => array(
			'lead'  => 'Key changes:',
			'list'  => array( 'The scholar transitioned from a reactive, fact-finding role to a proactive, coaching-oriented role.', 'They developed a deeper understanding of their strengths, weaknesses, and motivations, leading to increased self-awareness and confidence.', 'The scholar improved their communication ability, built strong relationships, and drove results.', 'They demonstrated increased adaptability and resilience and were better equipped to navigate complex situations.' ),
			'quote' => array( 'Coach Adaora has been a game-changer in my personal and professional development journey. Her insightful guidance, unwavering support, and empathetic approach have helped me achieve my goals and empowered me with a newfound sense of confidence and clarity. Her ability to listen attentively, provide constructive feedback, and tailor her coaching to my unique needs has been invaluable. I feel incredibly fortunate to have worked with such an exceptional coach, and I wholeheartedly recommend her to anyone seeking to unlock their full potential and make meaningful progress towards their goals. Thank you, Coach Adaora, for your outstanding dedication and expertise!', 'Feedback from the scholar' ),
		),
	),
	'case-coaching-skills-multinational' => array(
		'category' => 'cases-coaching-skills',
		'title'    => 'Leading Multi-National Financial Institution',
		'tagline'  => 'Coaching skills for managers and leaders that lifted performance, communication and retention',
		'img'      => 'case-coaching-skills-hd',
		'photo'    => 'case-csm-financial-institution', // this case's own photo (tile, story image and page banner)
		'need'     => array( 'Provide managers and leaders with techniques to facilitate thought-provoking coaching conversations that inspire team members and enhance performance.' ),
		'action'   => array( 'Our coaching skills training for managers and leaders facilitated by a team of certified International Coach Federation (ICF) coaches, utilised proven coaching methodologies and resources to deliver a dynamic and engaging learning experience. Participants actively engaged in reflective dialogue, creating a collaborative environment to leverage group strengths and provide valuable feedback. This approach empowered participants to enhance their performance as managers and leaders significantly. To measure the impact of the training, we employed pre- and post-assessments to evaluate its effectiveness across Kirkpatrick&rsquo;s application levels.' ),
		'outcome'  => array(
			'stat'  => array( '80%', 'increase in knowledge of essential coaching skills for leaders and managers' ),
			'lead'  => 'Our program delivered significant results, with participants demonstrating an 80% increase in knowledge of essential coaching skills for leaders and managers, including feedback, communication, active listening, and the GROW model. Within three months, these gains translated into tangible improvements:',
			'items' => array(
				array( 'Enhanced understanding of coaching&rsquo;s power', 'Participants better-understood coaching&rsquo;s impact on employee engagement, retention, and overall team performance.' ),
				array( 'Mastering coaching techniques', 'Participants effectively implemented various coaching skills for leaders and managers, leading to improved communication, collaboration, and problem-solving within their teams.' ),
				array( 'Navigating generational differences', 'Participants acquired valuable strategies for effectively managing and engaging with diverse generations in the workplace, fostering a more inclusive and productive environment.' ),
				array( 'Actionable learning', 'Participants developed personalized action plans based on their new coaching knowledge, ensuring the immediate application of their learnings.' ),
				array( 'Empowering team members', 'The program empowered participants to coach their direct reports, leading to increased career progression and professional development for their teams.' ),
				array( 'Reduced fatigue and improved well-being', 'Participants reported decreased work-related fatigue and enhanced work-life balance, leading to greater job satisfaction and overall well-being.' ),
			),
			'outro' => array( 'By equipping our participants with the tools and knowledge they needed to become effective coaches, we witnessed a positive ripple effect throughout the organisation, fostering a more engaged, empowered, and productive workforce.' ),
		),
	),
);

/* ---- Coaching Skills for Managers and Leaders: programme write-up + two more case studies (bin/data/cases-coaching.php) ---- */
require __DIR__ . '/data/cases-coaching.php';
$cases = array_merge( $cases, $ez37_cs_cases );
$categories[ $ez37_cs_category ][2] = array_merge( $categories[ $ez37_cs_category ][2], array_keys( $ez37_cs_cases ) );
$categories[ $ez37_cs_category ][3] = $ez37_cs_about;

/* ---- PCCP: "About the programme" + a second case study (bin/data/cases-pccp.php) ---- */
require __DIR__ . '/data/cases-pccp.php';
$cases = array_merge( $cases, $ez37_pp_cases );
$categories['cases-pccp'][2] = array_merge( $categories['cases-pccp'][2], array_keys( $ez37_pp_cases ) );
$categories['cases-pccp'][3] = $ez37_pp_about;

/* ---- Group Coaching: category write-up + two case studies (bin/data/cases-group.php) ---- */
require __DIR__ . '/data/cases-group.php';
$cases = array_merge( $cases, $ez37_gc_cases );
$categories[ $ez37_gc_category ] = array( $ez37_gc_title, $ez37_gc_lead, array_keys( $ez37_gc_cases ), $ez37_gc_about );

/* ---- One-to-One Coaching: "About" + a second case study (bin/data/cases-oto.php) ---- */
require __DIR__ . '/data/cases-oto.php';
$cases = array_merge( $cases, $ez37_oto_cases );
$categories['cases-one-to-one-coaching'][2] = array_merge( $categories['cases-one-to-one-coaching'][2], array_keys( $ez37_oto_cases ) );
$categories['cases-one-to-one-coaching'][3] = $ez37_oto_about;

/* ---- Facilitating Learning: category + one case study (bin/data/cases-facilitating.php) ---- */
require __DIR__ . '/data/cases-facilitating.php';
$cases = array_merge( $cases, $ez37_fl_cases );
$categories[ $ez37_fl_category ] = array( $ez37_fl_title, $ez37_fl_lead, array_keys( $ez37_fl_cases ), array() );

/* ---- Section-by-section review: raise as each section is approved (category pages: 1 banner, 2 + list, 3 + call to action) ---- */
$show_cat = 4;


/** 25 Dec 2026: plain navy hero like About / Testimonials (no photo): small label, title, line, Book a Consultation button. */
$case_hero = static function ( string $eyebrow, string $eyebrow_url, string $title, string $lead ) use ( $book ): array {
	return ezn_section(
		'ezbc-hero ezbc-hero--plain',
		ezn_h2n( '<span class="ezs-navflat" hidden></span><div class="ezbc-wrap ezbc-hero__grid"><div class="ezbc-hero__text"><p class="ezbc-eyebrow"><a href="' . esc_url( $eyebrow_url ) . '">' . esc_html( $eyebrow ) . '</a></p><h1>' . esc_html( $title ) . '</h1><p>' . esc_html( $lead ) . '</p><a class="ez37-btn" href="' . esc_url( $book ) . '">Book a Consultation</a></div></div>' )
	);
};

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

/* ---- One page per category (lists every case study in it) ---- */
foreach ( $categories as $slug => $cat ) {
	$page  = $page_for( $slug, $cat[0] );
	$tiles = array();
	foreach ( $cat[2] as $cs ) {
		$c       = $cases[ $cs ];
		$tiles[] = array( $c['title'], $c['tagline'], $imgs[ $c['photo'] ?? $c['img'] ] ?? '', ezh_url( $cs . '-editable' ) );
	}
	$ph_img     = $imgs['case-team-coaching-hd'] ?? ( $imgs ? reset( $imgs ) : '' );
	$first_img  = $imgs[ $cases[ $cat[2][0] ]['img'] ] ?? '';
	$sections   = array();
	$sections[] = $case_hero( 'Case Studies', ezh_url( 'case-studies' ), $cat[0], $cat[1] );
	if ( ! empty( $cat[3] ) ) {
		$sections[] = ezm_native_about( $cat[3] );
	}
	$sections[] = ezn_section_cases_list( esc_html( $cat[0] ) . ' <span class="ez37-hl">Case Studies</span>', $cat[1], $tiles, $ph_img );
	$sections[] = ezn_section_cta_band( 'Ready To Talk <span class="ez37-hl">About Your Goals?</span>', 'Book a discovery call and we will show you what is possible for your team.', 'Book a discovery call', $book );
	$sections   = array_slice( $sections, 0, $show_cat );
	ezn_save_page( $page->ID, $sections, 'cases' );
	WP_CLI::log( 'Category built (' . count( $sections ) . ' sections): ' . get_permalink( $page->ID ) );
}

/* ---- One page per case study (the full story). Sections: 1 banner, 2 + story, 3 + outcome, 4 + call to action ---- */
$show_case = 99;
foreach ( $cases as $slug => $c ) {
	$cat        = $categories[ $c['category'] ];
	$page       = $page_for( $slug, $c['title'] );
	$img        = $imgs[ $c['photo'] ?? $c['img'] ] ?? '';
	$hero       = $imgs[ $c['hero'] ?? $c['photo'] ?? $c['img'] ] ?? '';
	$sections   = array();
	$sections[] = $case_hero( $cat[0], ezh_url( $c['category'] . '-editable' ), $c['title'], $c['tagline'] );
	$sections[] = ezn_section_story( $img, $c['title'], $c['title'], $c['need'], $c['action'], $c['summary'] ?? '' );
	if ( ! empty( $c['journey'] ) ) {
		$sections[] = ezg_native_journey( $c['journey'] );
		if ( ! empty( $c['tint_journey'] ) ) {
			$last = count( $sections ) - 1;
			$sections[ $last ]['settings']['css_classes'] = trim( ( $sections[ $last ]['settings']['css_classes'] ?? '' ) . ' ezc-journey--tint' );
		}
	}
	foreach ( (array) ( $c['sections'] ?? array() ) as $os ) {
		$osec = ezo_native_section( $os );
		if ( ! empty( $os['tint'] ) ) {
			$osec['settings']['css_classes'] = trim( ( $osec['settings']['css_classes'] ?? '' ) . ' ezc-journey--tint' );
		}
		$sections[] = $osec;
	}
	$sections[] = ! empty( $c['impact'] ) ? ezm_native_impact( $c['impact'] + array( 'tint' => false ) ) : ezn_section_outcome( $c['outcome'], 'More ' . $cat[0] . ' case studies', ezh_url( $c['category'] . '-editable' ) );
	$sections[] = ezn_section_cta_band( $c['cta'][0] ?? 'Want Results <span class="ez37-hl">Like These?</span>', $c['cta'][1] ?? 'Tell us what your organisation needs and we will design a coaching programme around it.', 'Book a discovery call', $book );
	$sections   = array_slice( $sections, 0, $show_case );
	ezn_save_page( $page->ID, $sections, 'cases' );
	WP_CLI::log( 'Case study built (' . count( $sections ) . ' sections): ' . get_permalink( $page->ID ) );
}

WP_CLI::success( 'Case study category pages (editable) built.' );
