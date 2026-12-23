<?php
/**
 * Service pages and About, redesign of 21 Dec 2026 (website update deck slides 6, 22, 36 to 40): Coaching, Coaching Skills for Leaders and Managers,
 * Facilitation and Training, Assessments. One layout: navy hero with the photo placeholder, plain cards, steps, ticks, a navy callout,
 * the brochure request form and the closing Book a Consultation band. Styles: the ezbc-* / ezcc2-* block in design/ez37-redesign.css.
 * Old designs are kept as *-old-v2 pages (bin/preserve-old-pages-local.php).
 * Returns array( page slug => array( array( css class, html ), ... ) ).
 */
require_once __DIR__ . '/ezbc-lib.php';
require_once __DIR__ . '/ezcc2-lib.php';

function ezsv_hero( string $eyebrow, string $h1, string $text ): array {
	$book = '<a class="ez37-btn" href="' . esc_url( ezh_calendly_url() ) . '" target="_blank" rel="noopener">Book a Consultation</a>';
	return array(
		'ezbc-hero',
		'<span class="ezs-navflat" hidden></span><div class="ezbc-wrap ezbc-hero__grid"><div class="ezbc-hero__text"><p class="ezbc-eyebrow">' . esc_html( $eyebrow ) . '</p><h1>' . esc_html( $h1 ) . '</h1><p>' . esc_html( $text ) . '</p>' . $book . '</div>'
		. '<div class="ezbc-ph" role="img" aria-label="Photo to be added"><span>Photo</span></div></div>',
	);
}

function ezsv_cta( string $line ): array {
	return array(
		'ezbc-cta',
		'<div class="ezbc-wrap ezbc-cta__in"><p>' . esc_html( $line ) . '</p><a class="ez37-btn" href="' . esc_url( ezh_calendly_url() ) . '" target="_blank" rel="noopener">Book a Consultation</a></div>',
	);
}

/** Steps with a short description under each title. */
function ezsv_steps( array $steps ): string {
	$h = '<ol class="ezbc-steps ezbc-steps--' . count( $steps ) . '">';
	foreach ( $steps as $i => $s ) {
		$h .= '<li><span class="ezbc-steps__n">' . ( $i + 1 ) . '</span><b>' . esc_html( $s[0] ) . '</b><p>' . esc_html( $s[1] ) . '</p></li>';
	}
	return $h . '</ol>';
}

function ezsv_callout( string $title, string $text ): string {
	return '<div class="ezbc-diag ezsv-callout"><h2>' . esc_html( $title ) . '</h2><p>' . esc_html( $text ) . '</p></div>';
}

/** Wrap body HTML as the single content section of a page. */
function ezsv_body( string $html ): array {
	return array( 'ezbc-sec ezbc-sec--first ezcc2-sec', '<div class="ezbc-wrap">' . $html . '</div>' );
}

function ezsv_pages(): array {
	$pages          = array();
	$pages['about'] = ezsv_about();
	$pages['case-studies'] = ezsv_results();
	$pages['testimonials'] = ezsv_testimonials();
	$pages['alumni'] = ezsv_alumni();
	$pages['partnerships'] = ezsv_partnerships();
	$pages['enrol-on-a-programme'] = ezsv_enrol_hub();
	/* Peer to Peer keeps its previous design (peer-local.php / peer-editable-local.php) with a new hero. ezsv_peer() is no longer used. */

	// ---- Coaching (one page; #one-to-one, #team, #group) ----
	$expect = '<h3 class="ezbc-h3">What clients can expect</h3><div class="ezcc2-icards ezcc2-icards--4">'
		. implode( '', array_map( static function ( $t ) { return '<div class="ezbc-card ezcc2-icard"><span class="ezbc-tick">' . ezh_i( 'check' ) . '</span><span>' . esc_html( $t ) . '</span></div>'; }, array( 'Clearer goals and stronger accountability', 'Leaders who coach, develop and engage their people', 'Healthier communication, trust and collaboration', 'A coaching culture that becomes part of how you work' ) ) )
		. '</div>';
	$pages['coaching'] = array(
		ezsv_hero( 'Coaching', 'Coaching that turns intent into results', 'Our ICF-credentialed coaches support leaders and teams to turn intent into results. Every engagement is built around your organisation\'s goals and grounded in the ICF Code of Ethics.' ),
		ezsv_body(
			'<div class="ezbc-cards ezbc-cards--3">'
			. ezcc2_card( 'One-to-One Coaching', '', 'One-to-one coaching for senior leaders, built around their leadership agenda and often paired with 360 feedback and DISC.', 'Request a Proposal', ezh_url( 'contact-us' ), '', 'one-to-one' )
			. ezcc2_card( 'Team Coaching', '', 'Builds alignment, trust and performance in an intact team working towards shared goals.', '', '', '', 'team' )
			. ezcc2_card( 'Group Coaching', '', 'Facilitated sessions that accelerate peer learning and development across leaders from different divisions and departments in the organisation.', '', '', '', 'group' )
			. '</div>' . $expect
		),
		ezbc_brochure(),
		ezsv_cta( 'Coaching for your leaders and teams?' ),
	);

	// ---- Coaching Skills for Leaders and Managers ----
	$pages['coaching-skills-training'] = array(
		ezsv_hero( 'Coaching Skills for Leaders and Managers', 'Equip every leader to coach', 'A practical programme that builds coaching into everyday management conversations. We link it to your performance framework and values, so coaching becomes part of how work gets done.' ),
		ezsv_body(
			'<h3 class="ezbc-h3 ezsv-first">The programme journey</h3>'
			. ezsv_steps(
				array(
					array( 'The leader as coach', 'Mindset, role and when to coach' ),
					array( 'Listen and ask thought-provoking questions', 'The core skills of every coaching conversation' ),
					array( 'Ongoing feedback', 'Coaching through goals, reviews and development' ),
					array( 'Embed', 'Peer practice, follow-up and reinforcement' ),
				)
			)
			. ezsv_callout( 'Systemic, not selective', 'We recommend coaching skills across the management population, alongside one-to-one coaching for senior leaders. A coaching culture is built across the organisation, not in pockets.' )
			. '<h3 class="ezbc-h3">Designed to support</h3><div class="ezcc2-icards ezcc2-icards--3">'
			. implode( '', array_map( static function ( $t ) { return '<div class="ezbc-card ezcc2-icard"><span class="ezbc-tick">' . ezh_i( 'check' ) . '</span><span>' . esc_html( $t ) . '</span></div>'; }, array( 'Engagement and performance', 'Talent retention', 'Leadership behaviour aligned to your values' ) ) )
			. '</div>'
		),
		ezbc_brochure(),
		ezsv_cta( 'Equip your managers to coach' ),
	);

	// ---- Facilitation and Training ----
	$pages['facilitating-learning'] = array(
		ezsv_hero( 'Facilitation and Training', 'Bespoke learning for public and private organisations', 'Practical, engaging programmes delivered online, in person or blended, and tailored to your organisation\'s needs. Not sure where the gaps are? Start with our Business Diagnostic.' ),
		ezsv_body(
			ezbc_cards(
				array(
					array( 'Facilitating Learning Online and In-Person', 'IFC-LPI certified. Equips your people to deliver engaging sessions with practical tools.' ),
					array( 'Bespoke Learning Solutions', 'Training designed around your organisation\'s specific needs and context.' ),
					array( 'Corporate Training and Capacity Building', 'Leadership and employee programmes that build skills and high-performing teams.' ),
				),
				'ezbc-cards--3'
			)
			. '<h3 class="ezbc-h3">Training you can request</h3>' . ezcc2_tickcards( array( 'Sales Training to improve sales performance', 'Coaching Skills Training', 'Personal Effectiveness Training', 'Other tailored programmes to suit your needs' ), 3 )
			. ezsv_callout( 'Mentoring Programme: leaders who develop others', 'Prepares senior leaders to guide emerging talent with clarity, empathy and professionalism. Hybrid delivery.' )
			. '<h3 class="ezbc-h3">What your mentors gain</h3>' . ezcc2_tickcards( array( 'Listening, powerful questions and feedback', 'Ethical, confidential mentoring practice', 'Structured goals and progress tracking', 'Mentoring aligned to your culture and values', 'Live reviews and feedback on recorded practice' ), 3 )
		),
		ezbc_brochure(),
		ezsv_cta( 'Plan a bespoke programme with us' ),
	);

	// ---- Assessments ----
	$pages['assessments'] = array(
		ezsv_hero( 'Assessments', 'Insight that powers development', 'Our assessments provide organisations with reliable data for talent acquisition, development and retention, and give individuals a clear starting point for growth.' ),
		ezsv_body(
			ezbc_cards(
				array(
					array( 'Leadership Effectiveness 360', 'Multi-rater feedback showing how leaders are seen by managers, peers and direct reports, and where to focus next.' ),
					array( 'DISC Personality Assessment', 'Insight into behavioural style that improves communication and team dynamics, debriefed by certified coaches.' ),
				),
				'ezbc-cards--2'
			)
			. '<h3 class="ezbc-h3">How it works</h3>'
			. ezsv_steps(
				array(
					array( 'Brief', 'Agree on goals and participants' ),
					array( 'Assess', 'Participants complete the assessment' ),
					array( 'Debrief', 'Certified coaches walk through results' ),
				)
			)
			. ezsv_callout( 'Pairs with coaching and training', 'Use results to launch executive coaching, team coaching or a leadership programme with a shared language. Sample reports available on request.' )
		),
		ezbc_brochure(),
		ezsv_cta( 'Request a sample report' ),
	);

	return $pages;
}

/** Round photo, or a pale-teal placeholder circle where there is no photo yet. */
function ezsv_photo( string $url, string $alt, string $size ): string {
	return '<span class="ezab2-photo ezab2-photo--' . $size . '">' . ( '' !== $url ? '<img src="' . esc_url( $url ) . '" alt="' . esc_attr( $alt ) . '" loading="lazy">' : '' ) . '</span>';
}

/** About page, redesign of 21 Dec 2026 (deck slide 16). The FAQ is no longer on this page. */
function ezsv_about(): array {
	$co = ezh_media_dir( 'coaches', '_ez37_coach' );
	$li = static function ( array $a ): string {
		return '<ul>' . implode( '', array_map( static function ( $t ) { return '<li>' . esc_html( $t ) . '</li>'; }, $a ) ) . '</ul>';
	};
	$stats = '';
	foreach ( array( array( '165', 'Coaches certified' ), array( '500+', 'Leaders coached' ), array( '10,000+', 'Coaching hours delivered' ), array( '700+', 'Employees trained' ), array( '45+', 'Clients retained' ) ) as $t ) {
		$stats .= '<div class="ezab2-stat"><b>' . esc_html( $t[0] ) . '</b><span>' . esc_html( $t[1] ) . '</span></div>';
	}
	$leaders = array(
		array( 'Adaora Ayoade, M.Inf.Sc, MBA, MCC', 'Chief Executive Officer, EZ37 Solutions Ltd', $co['adaora-ayoade'] ?? '', array( 'Master Certified Coach (MCC), the ICF\'s highest credential', 'Certified Master Trainer and Assessor with the IFC Learning and Performance Institute', 'Director on the ICF 2026 Coaching Education Global Board of Directors' ) ),
		array( 'Patricia Akinlotan, MSc, PCC, MCSPCC', 'Executive Director, EZ37 Solutions Ltd', $co['patricia-akinlotan'] ?? '', array( 'Over 25 years of senior leadership experience in the UK', '600+ hours of leadership, executive and group coaching', 'IFC-LPI Certified Trainer; MSc Marketing (Merit), Heriot-Watt University' ) ),
	);
	$lh = '<div class="ezab2-leaders">';
	foreach ( $leaders as $l ) {
		$lh .= '<div class="ezab2-leader">' . ezsv_photo( $l[2], $l[0], 'lg' ) . '<div><h3>' . esc_html( $l[0] ) . '</h3><p class="ezab2-role">' . esc_html( $l[1] ) . '</p>' . $li( $l[3] ) . '</div></div>';
	}
	$lh .= '</div>';
	$partners = array(
		array( 'Dr. Peter A. James, PCC', 'Executive Leadership Coach specialising in C-suite development, strategic transformation and leadership effectiveness.', $co['peter-a-james'] ?? '' ),
		array( 'Zuzanna Mazurek, PCC', 'Executive and Mentor Coach specialising in leadership development, communication and team effectiveness.', $co['zuzanna-mazurek'] ?? '' ),
		array( 'Patrick Mgbenwelu, ACIB, M.Sc. MBA', 'Investment Banking and Project Finance Expert specialising in infrastructure financing, debt structuring, PPPs and capital markets, with over 33 years of experience.', '' ),
		array( 'Dr. Chinwe Osundu, ACC', 'ICF-credentialed Leadership Coach and educational leader specialising in educator development, systems leadership and inclusive leadership.', '' ),
	);
	$ph = '<div class="ezab2-partners">';
	foreach ( $partners as $p ) {
		$ph .= '<div class="ezab2-partner">' . ezsv_photo( $p[2], $p[0], 'sm' ) . '<div><h3>' . esc_html( $p[0] ) . '</h3><p>' . esc_html( $p[1] ) . '</p></div></div>';
	}
	$ph .= '</div>';

	return array(
		ezsv_hero( 'About', 'A people and performance partner since 2009', 'EZ37 Solutions is an HR and management consulting firm and an ICF-accredited coach education provider. Since 2009 we have partnered with public and private sector organisations to develop leaders and turn strategy into lasting behavioural change. We combine international coaching standards with deep in-market experience, and we design every engagement around the outcomes our clients need.' ),
		ezsv_body(
			'<div class="ezab2-impact"><h2>Our impact</h2><div class="ezab2-stats">' . $stats . '</div></div>'
			. ezbc_cards(
				array(
					array( '2009', 'Established. EZ37 Solutions Limited (RC 833803)' ),
					array( 'ISO 9001:2015', 'Certified quality management' ),
					array( 'ICF-accredited', 'Coach education provider, Level 1 and Level 2' ),
					array( 'IFC-LPI partner', 'Certified trainers and facilitators' ),
				),
				'ezbc-cards--4 ezab2-creds'
			)
			. '<h2 class="ezcc2-h2 ezcc2-h2--gap">Also recognised by</h2>'
			. str_replace( 'class="ezbc-list"', 'class="ezbc-list ezab2-recog"', ezcc2_ticks( array( 'Chartered Institute of Bankers of Nigeria (CIBN)', 'Signatory to the GLC Principles of Learning' ) ) )
			. '<h2 class="ezcc2-h2 ezcc2-h2--gap">Our leadership</h2><p class="ezab2-sub">Credential leaders who practise what they teach</p>' . $lh
			. '<h3 class="ezab2-h3">Senior Partners</h3>' . $ph
			. '<h2 class="ezcc2-h2 ezcc2-h2--gap">How we partner: built around your outcomes, from first conversation to results</h2>'
			. ezsv_steps(
				array(
					array( 'Discover', 'Understand your context, goals and people' ),
					array( 'Design', 'Co-create a bespoke solution with your stakeholders' ),
					array( 'Deliver', 'Accredited coaches and facilitators deliver' ),
					array( 'Review', 'Track progress against agreed measures and refine' ),
				)
			)
			. '<h2 class="ezcc2-h2 ezcc2-h2--gap">Why clients choose EZ37</h2>'
			. ezbc_cards(
				array(
					array( 'International standards', 'ICF-accredited coach education, ISO 9001:2015 certified quality management and IFC-LPI partnership.' ),
					array( 'In-market experience', 'Supporting public and private sector organisations globally since 2009, from UK and Nigerian offices.' ),
					array( 'Systemic, joined-up design', 'Coaching, assessment, training and consulting combined into one coherent journey, not stand-alone events.' ),
					array( 'Ethical, credentialed practice', 'MCC and PCC-led delivery, grounded in the ICF Code of Ethics.' ),
				),
				'ezbc-cards--4'
			)
		),
		ezsv_cta( 'Find out how we can partner with you' ),
	);
}

/** One client quotation card: paragraphs, then name (with credential beside it) and role. */
function ezsv_quote( array $paras, string $name, string $role ): string {
	$h = '<div class="ezrs-quote">';
	foreach ( $paras as $t ) {
		$h .= '<p>' . esc_html( $t ) . '</p>';
	}
	return $h . '<div class="ezrs-quote__by"><b>' . esc_html( $name ) . '</b><span>' . esc_html( $role ) . '</span></div></div>';
}

/** Results page (menu item "Results"), redesign of 22 Dec 2026: case study cards, client testimonials, Coach Certification alumni.
 *  Anchors: #case-studies, #client-testimonials, #alumni (the Results menu items). Quotations are the clients' own words (kept as supplied). */
function ezsv_results(): array {
	$book = '<a class="ez37-btn" href="' . esc_url( ezh_calendly_url() ) . '" target="_blank" rel="noopener">Book a Consultation</a>';
	$hero = array(
		'ezbc-hero ezbc-hero--plain',
		'<span class="ezs-navflat" hidden></span><div class="ezbc-wrap ezbc-hero__grid"><div class="ezbc-hero__text"><p class="ezbc-eyebrow">Results</p><h1>What our clients say</h1><p>Organisations across sectors have trusted EZ37 with the development of their people and performance.</p>' . $book . '</div></div>',
	);
	// One card per case study category; each links to that category's own page.
	$cases = array(
		array( 'One-to-One Coaching', 'Executive coaching for senior leaders.', 'cases-one-to-one-coaching' ),
		array( 'Professional Coaching Certification Programme (PCCP)', 'Coach certification for experienced professionals.', 'cases-pccp' ),
		array( 'Team Coaching', 'Alignment, trust and performance in one team.', 'cases-team-coaching' ),
		array( 'Group Coaching', 'Peer learning across divisions and departments.', 'cases-group-coaching' ),
		array( 'Facilitating Learning', 'Learning programmes built around your people.', 'cases-facilitating-learning' ),
		array( 'Coaching Skills for Leaders and Managers', 'Building a coaching capability in your leaders.', 'cases-coaching-skills' ),
	);
	$cards = '<div class="ezbc-cards ezbc-cards--3">';
	foreach ( $cases as $c ) {
		$cards .= ezcc2_card( $c[0], '', $c[1], 'Read the case studies', ezh_url( $c[2] ) );
	}
	$cards .= '</div>';

	$clients = '<div class="ezrs-quotes">'
		. ezsv_quote(
			array(
				'Adaora was amazing. Her wealth of knowledge, practical insights, and unwavering support made this experience incredibly valuable and impactful. It is not just about what she taught, but how it sparked our curiosity to learn more and delve deeper.',
				'This programme, with its meticulously designed curriculum and practical approach to both online and in-person learning, has truly enhanced my skill set and broadened my horizons. I highly recommend it to anyone seeking to develop a robust understanding of modern teaching methods and create more engaging and effective learning experiences.',
			),
			'Sanet Olufunmilola de Lange',
			'Founder and MD, NexaRoot'
		)
		. ezsv_quote(
			array(
				'Thank you EZ37 Solutions Limited, Coach Adaora and the team. The \'Facilitating Learning Online and In-Person\' course has been on my wishlist for some time, and I am so glad that I finally did it.',
				'I am already applying the principles and skills from the training, so I can confidently say it was a good investment.',
			),
			'Nnennaya Kalu-Umeh',
			'Technical Advisor to DG/CEO and Programme Manager, NHIA Leadership Development Programme (NLDP)'
		)
		. '</div>';

	// Alumni: one list, no industry headings, credential beside each name. EZ37 will supply a new set: add entries here.
	$alumni = '<div class="ezrs-quotes">'
		. ezsv_quote(
			array(
				'EZ37 Solutions Ltd drew together an outstanding group of tutors from Africa, Europe, and North America. Each brought distinctive perspectives and experience to the learning of our group.',
				'The Professional Coach Certification Programme attracted a varied group of experienced business leaders, enhancing collaborative learning in both formal group sessions and self-managed practice pods.',
				'The course was well structured and facilitated to create a safe and highly engaged team atmosphere.',
			),
			'David Barnard, ACC',
			'Founder and Director, Pracsys Advisory Limited'
		)
		. ezsv_quote(
			array(
				'It was very refreshing for me, especially to fully understand what coaching is and is not. I was able to learn from the best on how to truly coach. The mentor coaching sessions were a real revelation, helping me fully understand and experience the ICF Core Competencies in practice.',
				'I met new people and built a network of coaches and future professional colleagues. The class pods were awesome!',
			),
			'Brighton Ochieng',
			'Chief Operations/Technical Officer, Promasidor Nigeria'
		)
		. '</div>';

	return array(
		$hero,
		array( 'ezbc-sec ezbc-sec--first ezcc2-sec', '<div class="ezbc-wrap" id="case-studies"><h2 class="ezcc2-h2">Case Studies</h2>' . $cards . '</div>' ),
		array( 'ezbc-sec ezbc-sec--tint ezcc2-sec', '<div class="ezbc-wrap" id="client-testimonials"><h2 class="ezcc2-h2">Client Testimonials</h2>' . $clients
			. '<p class="ezrs-more"><a class="ezcc2-link" href="' . esc_url( ezh_url( 'testimonials' ) ) . '">See what others are saying</a></p></div>' ),
		array(
			'ezbc-sec ezcc2-sec',
			'<div class="ezbc-wrap" id="alumni"><h2 class="ezcc2-h2">Coach Certification Alumni</h2><p class="ezrs-count"><b>165</b> coaches certified</p>' . $alumni
			. '<p class="ezrs-more"><a class="ezcc2-link" href="' . esc_url( ezh_url( 'alumni' ) ) . '">See what we offer our alumni</a></p></div>',
		),
		ezsv_cta( 'Become our next success story' ),
	);
}

/** Testimonials page (PCCP alumni), redesign of 22 Dec 2026: no industries, one grid of every person, credential beside the name.
 *  People and interview pages come from bin/data/testimonials.php. A person without a photo gets a pale-teal circle with initials. */
function ezsv_testimonials(): array {
	require __DIR__ . '/../data/testimonials.php'; // $ez37_testi_people, $ez37_testi_nopage, $ez37_testi_links (local scope)
	$photos = ezh_media_dir( 'testimonials', '_ez37_testi' );
	$clean  = static function ( string $n ): string {
		return trim( preg_replace( '/^(Dr|Mr|Mrs|Ms|Prof)\.?\s+/i', '', html_entity_decode( $n ) ) );
	};
	$people = $ez37_testi_people;
	uasort( $people, static function ( $a, $b ) use ( $clean ) {
		return strcasecmp( $clean( $a[0] ), $clean( $b[0] ) );
	} );
	$cards = '';
	foreach ( $people as $slug => $t ) {
		$name     = html_entity_decode( $t[0] ) . ( $t[1] ? ', ' . $t[1] : '' );
		$parts    = preg_split( '/\s+/', $clean( $t[0] ) );
		$initials = mb_strtoupper( mb_substr( $parts[0], 0, 1 ) . ( count( $parts ) > 1 ? mb_substr( end( $parts ), 0, 1 ) : '' ) );
		$photo    = $photos[ 'tp-' . $slug ] ?? ( $photos[ $slug ] ?? '' );
		$ext      = in_array( $slug, $ez37_testi_nopage, true ) && ! empty( $ez37_testi_links[ $slug ]['linkedin'] );
		$href     = $ext ? $ez37_testi_links[ $slug ]['linkedin'] : ezh_url( 'testimonial-' . $slug );
		$cards   .= '<a class="ezt2-card" href="' . esc_url( $href ) . '"' . ( $ext ? ' target="_blank" rel="noopener"' : '' ) . '>'
			. '<span class="ezt2-av">' . ( '' !== $photo ? '<img src="' . esc_url( $photo ) . '" alt="' . esc_attr( $name ) . '" loading="lazy">' : '<i aria-hidden="true">' . esc_html( $initials ) . '</i>' ) . '</span>'
			. '<b class="ezt2-name">' . esc_html( $name ) . '</b><span class="ezt2-role">' . esc_html( $t[2] ) . '</span><span class="ezt2-org">' . wp_kses( $t[3], array() ) . '</span>'
			. '<span class="ezt2-go">' . ( $ext ? 'View LinkedIn profile' : 'Read interview' ) . ' &rarr;</span></a>';
	}
	$book = '<a class="ez37-btn" href="' . esc_url( ezh_calendly_url() ) . '" target="_blank" rel="noopener">Book a Consultation</a>';
	return array(
		array(
			'ezbc-hero ezbc-hero--plain',
			'<span class="ezs-navflat" hidden></span><div class="ezbc-wrap ezbc-hero__grid"><div class="ezbc-hero__text"><p class="ezbc-eyebrow">Testimonials</p><h1>What People Say About Us</h1><p>Hear from coaches and leaders who have completed the Professional Coach Certification Programme (PCCP).</p>' . $book . '</div></div>',
		),
		array( 'ezbc-sec ezbc-sec--tint ezbc-sec--first', '<div class="ezbc-wrap"><div class="ezt2-grid">' . $cards . '</div></div>' ),
		ezsv_cta( 'Ready to write your own story?' ),
	);
}

/** A closing band with its own button (label and link). */
function ezsv_cta_btn( string $line, string $label, string $url, bool $external = false ): array {
	return array(
		'ezbc-cta',
		'<div class="ezbc-wrap ezbc-cta__in"><p>' . esc_html( $line ) . '</p><a class="ez37-btn" href="' . esc_url( $url ) . '"' . ( $external ? ' target="_blank" rel="noopener"' : '' ) . '>' . esc_html( $label ) . '</a></div>',
	);
}

/** Navy hero with no photo: eyebrow, heading, text and one button. */
function ezsv_hero_plain( string $eyebrow, string $h1, string $text, string $label, string $url, bool $external = false ): array {
	return array(
		'ezbc-hero ezbc-hero--plain',
		'<span class="ezs-navflat" hidden></span><div class="ezbc-wrap ezbc-hero__grid"><div class="ezbc-hero__text"><p class="ezbc-eyebrow">' . esc_html( $eyebrow ) . '</p><h1>' . esc_html( $h1 ) . '</h1><p>' . esc_html( $text ) . '</p>'
		. '<a class="ez37-btn" href="' . esc_url( $url ) . '"' . ( $external ? ' target="_blank" rel="noopener"' : '' ) . '>' . esc_html( $label ) . '</a></div></div>',
	);
}

/** EZ Coaching Alumni page (deck slide 33). Reached from the footer, Coach Certification, Level 1/2 and Results. Section #credential-accelerator-programme is linked from every mention of CAP. */
function ezsv_alumni(): array {
	$peer     = ezh_url( 'peer-to-peer-coaching' );
	$alum_img = ezh_media_dir( 'alumni', '_ez37_alumni' );
	return array(
		array(
			'ezbc-hero',
			'<span class="ezs-navflat" hidden></span><div class="ezbc-wrap ezbc-hero__grid"><div class="ezbc-hero__text"><p class="ezbc-eyebrow">Alumni</p><h1>EZ Coaching Alumni</h1><p>When you complete one of our coach certification programmes, you join the EZ Coaching Alumni. We support you through a dedicated team led by an ICF credential coach, with opportunities to show your coaching skills to clients and succeed as a professional coach.</p>'
			. '<a class="ez37-btn" href="' . esc_url( $peer ) . '">Join EZ Peer to Peer Coaching</a></div>'
			. '<div class="ezbc-ph" role="img" aria-label="Photo to be added"><span>Photo</span></div></div>',
		),
		array(
			'ezbc-sec ezbc-sec--first ezcc2-sec',
			'<div class="ezbc-wrap" id="alumni-offer"><h2 class="ezcc2-h2">What we offer our alumni</h2><div class="ezbc-cards ezbc-cards--4">'
			. ezcc2_card( 'EZ Peer to Peer Coaching', '', 'Coach and be coached by other certified coaches while you build your coaching hours. It is free to join.', 'How it works and how to join', $peer )
			. ezcc2_card( 'Credential Accelerator Programme', '', 'Support for coaches to build coaching hours and confidence on the way to an ICF credential.', 'More about CAP', '#credential-accelerator-programme' )
			. ezcc2_card( 'EZ Coaching Alumni on LinkedIn', '', 'Member-only content, and a place to build relationships across cultures.', '', '' )
			. ezcc2_card( 'Coaching practice with leaders', '', 'As part of giving back to industry, we give coaches the opportunity to practise with leaders in industry.', '', '' )
			. '</div></div>',
		),
		array(
			'ezbc-sec ezbc-sec--tint ezbc-sec--split',
			'<div class="ezcap" id="credential-accelerator-programme"><div class="ezcap__text"><h2 class="ezbc-h2">What is the Credential Accelerator Programme?</h2>'
			. '<p class="ezbc-lead">The Credential Accelerator Programme (CAP) is EZ37&rsquo;s initiative for alumni. It supports coaches to build their coaching hours and their confidence on the way to becoming ICF-credentialed coaches.</p>'
			. '<p class="ezbc-lead">Each year, CAP brings coaches a different opportunity. One example is the Triangular Peer Exchange, part of our peer-to-peer programme. This 12-week structured exchange gives coaches a dependable foundation of peer coaching, so that they can build coaching experience and accumulate eligible coaching hours.</p></div>'
			. '<div class="ezcap__img">' . ( ! empty( $alum_img['alumni-room'] ) ? '<img src="' . esc_url( $alum_img['alumni-room'] ) . '" alt="A group of colleagues around a long boardroom table" loading="lazy">' : '' ) . '</div></div>',
		),

		array(
			'ezbc-sec ezbc-sec--navy',
			'<div class="ezbc-wrap" id="hear-from-alumni"><h2 class="ezbc-h2">Hear from our alumni</h2><p class="ezbc-lead">Read what our coaches say about their certification and what they have gone on to do.</p>'
			. '<p class="ezrs-more"><a class="ezcc2-link" href="' . esc_url( ezh_url( 'case-studies' ) . '#alumni' ) . '">Read alumni testimonials</a></p></div>',
		),
		ezsv_cta_btn( 'Thinking of becoming a certified coach?', 'See Coach Certification', ezh_url( 'coach-certification' ) ),
	);
}

/** EZ Peer to Peer Coaching page (deck slides 34 and 35: one page, questions and answers in the lower half). Register opens the current ezcoaching.org form. */
function ezsv_peer(): array {
	$form  = 'https://ezcoaching.org/reg-ez-peer-to-peer-coaching/';
	$vid   = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'meta_key' => '_ez37_peer', 'meta_value' => 'welcome.mp4', 'fields' => 'ids', 'posts_per_page' => 1 ) );
	$vurl  = $vid ? (string) wp_get_attachment_url( (int) $vid[0] ) : '';
	$img   = ezh_media_dir( 'peer', '_ez37_peer_img' );
	$video = '' === $vurl ? '' : array(
		'ezbc-sec ezbc-sec--first',
		'<div class="ezbc-wrap"><div class="ezpe2-video"><video controls preload="metadata" playsinline' . ( ! empty( $img['peer-poster'] ) ? ' poster="' . esc_url( $img['peer-poster'] ) . '"' : '' ) . '><source src="' . esc_url( $vurl ) . '" type="video/mp4">Your browser does not support embedded video.</video></div></div>',
	);
	$ticks = static function ( array $a ): string {
		return str_replace( 'class="ezbc-list"', 'class="ezbc-list ezpe2-list"', ezcc2_ticks( $a ) );
	};
	$qa = array(
		array( 'What is peer to peer coaching?', 'An exchange of coaching between two people who are both coaches.' ),
		array( 'Does peer to peer coaching count as paid hours?', 'Yes, if it takes place outside an education or training programme.' ),
		array( 'How do I verify my coaching experience?', 'See the <a class="ezcc2-link" href="https://coachingfederation.org/experience-requirements" target="_blank" rel="noopener">experience requirements on the ICF website</a>.' ),
		array( 'What are the benefits?', 'It is free to join, it supports you to work towards an ICF credential, and it builds accountability.' ),
		array( 'Are the sessions recorded?', 'We do not record sessions. You and your peer may record if you both agree. The conversation is confidential to the two of you.' ),
		array( 'How many sessions are there?', 'You and your peer decide. Allow 2 hours for each session, so that you can coach each other.' ),
		array( 'What does it cost?', 'It is free.' ),
		array( 'How are peers selected?', 'You contact the coach yourself to arrange your sessions.' ),
		array( 'How are the sessions held?', 'On Zoom, or any channel that suits you and your peer.' ),
		array( 'What language is used?', 'We recommend English.' ),
		array( 'Do you provide feedback on my coaching?', 'Mentor coaches can give feedback on request, for a fee. Our coach certification programmes include training and mentor coaching.' ),
		array( 'Is there a minimum or maximum number of sessions?', 'No, you choose how many. Please keep your appointments and be respectful to your peer.' ),
		array( 'What resources are available?', 'A sample coaching agreement from ICF.' ),
	);
	$qh = '<div class="ezpe2-qa">';
	foreach ( $qa as $r ) {
		$qh .= '<div class="ezpe2-q"><h3>' . esc_html( $r[0] ) . '</h3><p>' . wp_kses( $r[1], array( 'a' => array( 'class' => array(), 'href' => array(), 'target' => array(), 'rel' => array() ) ) ) . '</p></div>';
	}
	$qh .= '</div>';

	$out   = array();
	$out[] = ezsv_hero_plain( 'Alumni', 'EZ Peer to Peer Coaching', 'As an ICF-accredited coach education provider, we know that coaches may need support to build the coaching hours for an ICF credential. Whether your goal is ACC, PCC or MCC, EZ Peer to Peer Coaching gives you access to a network of certified and credentialed coaches.', 'Register', $form, true );
	if ( $video ) {
		$out[] = $video;
	}
	$out[] = array(
		'ezbc-sec' . ( $video ? '' : ' ezbc-sec--first' ),
		'<div class="ezbc-wrap" id="how-it-works"><h2 class="ezcc2-h2">How it works</h2>'
		. ezsv_steps(
			array(
				array( 'Register', 'Complete and submit the enrolment form.' ),
				array( 'Receive the list', 'We email you a link to the list of participants.' ),
				array( 'Choose your partner', 'Select and contact your preferred coaching partner or partners.' ),
				array( 'Agree and begin', 'Set up a coaching agreement, including the timeframe and number of sessions. You coach each other for at least one hour, so allow 2 hours for each meeting.' ),
			)
		) . '</div>',
	);
	$out[] = array(
		'ezbc-sec ezbc-sec--tint',
		'<div class="ezbc-wrap"><div class="ezpe2-cols"><div id="who-can-join"><h2 class="ezcc2-h2">Who can join</h2>'
		. $ticks( array( 'Coaches who have completed ICF-accredited training: Level 1, Level 2, ACSTH, ACTP or the Portfolio path', 'Coaches who will be accountable for their own progress', 'Coaches who agree to be supportive and respectful of others' ) )
		. '</div><div id="rules"><h2 class="ezcc2-h2">Rules</h2>'
		. $ticks( array( 'Every coach is bound by the ICF Code of Ethics', 'Only coaches certified through an ICF-accredited programme, and ICF credential holders, can take part', 'You and your peer can record sessions if you both agree. Recordings are not kept on EZ Peer to Peer', 'It is free to join. We may remove your access if you break the rules' ) )
		. '</div></div></div>',
	);
	$out[] = array( 'ezbc-sec', '<div class="ezbc-wrap" id="questions"><h2 class="ezcc2-h2">Questions and answers</h2>' . $qh . '</div>' );
	$out[] = ezsv_cta_btn( 'Ready to join?', 'Register', $form, true );
	return $out;
}


/**
 * Partnerships (22 Dec 2026): same design as Business and Management Consulting. Hero with the photo placeholder, in-page links to
 * #industry-partnerships and #operational-partnerships (the mega menu links use the same anchors), one section per group of partners.
 * Wording and links: bin/data/partners.php. Logos (optional): design/partners/.
 */
function ezsv_partnerships(): array {
	require __DIR__ . '/../data/partners.php'; // $ez37_partner_tabs, $ez37_partner_lead
	$logos = glob( dirname( __DIR__, 2 ) . '/design/partners/*.{png,jpg}', GLOB_BRACE ) ? ezh_media_dir( 'partners', '_ez37_partners' ) : array();
	$book  = '<a class="ez37-btn" href="' . esc_url( ezh_calendly_url() ) . '" target="_blank" rel="noopener">Book a Consultation</a>';
	$out   = array();
	$out[] = array(
		'ezbc-hero',
		'<span class="ezs-navflat" hidden></span><div class="ezbc-wrap ezbc-hero__grid"><div class="ezbc-hero__text"><p class="ezbc-eyebrow">Working together</p><h1>Partnerships</h1><p>' . esc_html( $ez37_partner_lead ) . '</p>' . $book . '</div>'
		. '<div class="ezbc-ph" role="img" aria-label="Photo to be added"><span>Photo</span></div></div>',
	);
	$nav = '';
	foreach ( $ez37_partner_tabs as $key => $tab ) {
		$nav .= '<a href="#' . esc_attr( $key ) . '">' . esc_html( $tab['label'] ) . '</a>';
	}
	$out[] = array( 'ezbc-nav', '<nav class="ezbc-wrap ezbc-nav__in" aria-label="On this page">' . $nav . '</nav>' );
	$i = 0;
	foreach ( $ez37_partner_tabs as $key => $tab ) {
		$cards = '<div class="ezbc-cards ezbc-cards--' . ( count( $tab['items'] ) > 3 ? '3' : '2' ) . ' ezpt-cards">';
		foreach ( $tab['items'] as $it ) {
			$cards .= '<div class="ezbc-card"><h3><a href="' . esc_url( $it[1] ) . '" target="_blank" rel="noopener">' . esc_html( $it[0] ) . '</a></h3><p>' . esc_html( $it[2] ) . '</p></div>';
		}
		$cards .= '</div>';
		$lg = '';
		foreach ( $tab['logos'] as $l ) {
			$lg .= '<div class="ezpt-logo">' . ( ! empty( $logos[ $l[1] ] ) ? '<img src="' . esc_url( $logos[ $l[1] ] ) . '" alt="' . esc_attr( $l[0] ) . '" loading="lazy">' : esc_html( $l[0] ) ) . '</div>';
		}
		$out[] = array(
			'ezbc-sec' . ( 0 === $i ? ' ezbc-sec--first' : ' ezbc-sec--tint' ),
			'<div class="ezbc-wrap" id="' . esc_attr( $key ) . '"><h2 class="ezbc-h2">' . wp_kses( $tab['h2'], array( 'span' => array( 'class' => array() ) ) ) . '</h2><p class="ezbc-lead">' . esc_html( $tab['intro'] ) . '</p>' . $cards . ( $lg ? '<div class="ezpt-logos">' . $lg . '</div>' : '' ) . '</div>',
		);
		++$i;
	}
	$out[] = ezsv_cta( 'Interested in partnering with us?' );
	return $out;
}


/**
 * "Enrol on a programme" hub (23 Dec 2026, from the review page and the deck's Payment slide). Linked from the Enrol buttons on the PCCP and ACCP pages
 * and the Mentor coaching Enrol links on Coach Certification. Fees come from the payment plugin's catalogue, never typed here.
 */
/**
 * "Request an invoice" pop-up (same pop-up as ICE2028 interest; ez37-site-blocks/assets/leads.js sends it to the REST route ez37/v1/invoice).
 * The programme names must match INVOICE_PROGRAMMES in ez37-site-blocks/src/Leads.php. The team's address is set in wp-config.php (EZ37_LEADS_NOTIFY_TO).
 */
function ezsv_invoice_modal(): string {
	$opts = '<option value="">Choose one</option>';
	foreach ( array( 'Professional Coach Certification Programme', 'Advanced Coach Certification Programme', 'Mentor Coach Specialization (MCS) Training', 'Advanced Mentor Coaching Mastery Programme' ) as $o ) {
		$opts .= '<option value="' . esc_attr( $o ) . '">' . esc_html( $o ) . '</option>';
	}
	return '<div class="ez37-modal" id="ezinv-modal" role="dialog" aria-modal="true" aria-labelledby="ezinv-title" hidden>'
		. '<div class="ez37-modal__box"><button type="button" class="ez37-modal__close" data-ez37-close aria-label="Close">&times;</button>'
		. '<h3 id="ezinv-title">Request an invoice</h3><p>Tell us a little about your organisation and we will send a quotation or an invoice.</p>'
		. '<form class="ezlead__form ezlead__form--modal" data-ez37-lead="invoice" novalidate><div class="ezlead__fields">'
		. '<label for="ezinv-o"><span>Organisation</span><input id="ezinv-o" type="text" name="org" placeholder="Your organisation" autocomplete="organization" required maxlength="150"></label>'
		. '<label for="ezinv-n"><span>Contact name</span><input id="ezinv-n" type="text" name="name" placeholder="Your full name" autocomplete="name" required maxlength="100"></label>'
		. '<label for="ezinv-e"><span>Email</span><input id="ezinv-e" type="email" name="email" placeholder="you@yourorganisation.com" autocomplete="email" required maxlength="190"></label>'
		. '<label for="ezinv-p"><span>Programme</span><select id="ezinv-p" name="programme" required>' . $opts . '</select></label>'
		. '<label for="ezinv-c"><span>Number of people</span><input id="ezinv-c" type="number" name="people" min="1" max="500" step="1" inputmode="numeric" placeholder="For example 5" required></label>'
		. '<label for="ezinv-po"><span>Purchase order number <em>(if you have one)</em></span><input id="ezinv-po" type="text" name="po" maxlength="60" autocomplete="off"></label></div>'
		. '<input class="ezlead__hp" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">'
		. '<div class="ezlead__row"><button type="submit" class="ez37-btn">Send request</button><a class="ezs-link ezlead__link" href="' . esc_url( ezh_url( 'privacy-policy' ) ) . '">How we use your details</a></div>'
		. '<p class="ezlead__msg" role="status" aria-live="polite"></p></form></div></div>';
}

function ezsv_enrol_hub(): array {
	$money = static function ( float $v ): string {
		$t = number_format( $v, 2 );
		return '$' . ( '.00' === substr( $t, -3 ) ? substr( $t, 0, -3 ) : $t );
	};
	$cat = null;
	$cfg = dirname( __DIR__, 2 ) . '/ez37-payments/config/offerings.php';
	if ( class_exists( '\\EZ37\\Payments\\Offerings\\OfferingCatalogue' ) && is_readable( $cfg ) ) {
		$cat = \EZ37\Payments\Offerings\OfferingCatalogue::from_file( $cfg );
	}
	$fee = static function ( string $key, array $ns ) use ( $cat, $money ): string {
		$o = $cat ? $cat->find( $key ) : null;
		if ( ! $o ) {
			return '';
		}
		$total = $o->amount / 100;
		$part  = array();
		foreach ( $ns as $i => $n ) {
			$part[] = ( 0 === $i ? $n . ' payments of ' : $n . ' of ' ) . $money( $total / $n );
		}
		$plan = count( $part ) > 1 ? implode( ', ', array_slice( $part, 0, -1 ) ) . ' or ' . end( $part ) : $part[0];
		return ' ' . $money( $total ) . ', or ' . $plan . '.';
	};
	$acc  = ezh_media_dir( 'accreditation', '_ez37_acc' );
	$aamc = $acc['icf-aamc-official'] ?? ( $acc['icf-aamc'] ?? '' );
	$ol   = static function ( array $a ): string {
		return '<ol class="ezen-ol">' . implode( '', array_map( static function ( $t ) { return '<li>' . esc_html( $t ) . '</li>'; }, $a ) ) . '</ol>';
	};

	$hero = array(
		'ezbc-hero ezbc-hero--plain',
		'<span class="ezs-navflat" hidden></span><div class="ezbc-wrap ezbc-hero__grid"><div class="ezbc-hero__text"><p class="ezbc-eyebrow">Coach Certification</p><h1>Enrol on a programme</h1><p>Tell us who is paying, and follow the steps for you.</p><a class="ez37-btn" href="#who-is-paying">Choose who is paying</a></div></div>',
	);

	$paying = '<h2 class="ezcc2-h2" id="who-is-paying">Who is paying?</h2><div class="ezen-pay">'
		. '<div class="ezen-pcard"><h3>I am paying for myself</h3>' . $ol( array( 'Choose your programme and start date.', 'Complete the enrolment form.', 'We check the entry requirements and confirm your place.', 'Accept the enrolment agreement and pay online, in full or by instalments.', 'Receive your receipt and joining details by email.' ) ) . '<a class="ez37-btn" href="#programmes">Start enrolment</a></div>'
		. '<div class="ezen-pcard"><h3>My organisation is paying</h3>' . $ol( array( 'Tell us the programme, the number of people and who to contact.', 'We send a quotation or an invoice.', 'Your organisation approves it and pays by bank transfer.', 'Each person completes their own enrolment form and agreement.', 'We send joining details to each person, and the receipt to your organisation.' ) ) . '<button type="button" class="ez37-btn" data-ez37-open="ezinv-modal">Request an invoice</button></div>'
		. '</div>' . ezsv_invoice_modal();

	$card = static function ( string $title, string $text, string $badge, string $see_label, string $see_url, string $enrol_url ): string {
		return '<div class="ezbc-card ezcc2-card' . ( '' !== $badge ? ' ezcc2-card--badge' : '' ) . '"><div class="ezcc2-card__top">'
			. ( '' !== $badge ? '<img class="ezcc2-badge" src="' . esc_url( $badge ) . '" alt="" loading="lazy">' : '' )
			. '<div class="ezcc2-card__body"><h3>' . esc_html( $title ) . '</h3><p>' . esc_html( $text ) . '</p></div></div>'
			. '<div class="ezen-links">' . ( '' !== $see_label ? '<a class="ezcc2-link" href="' . esc_url( $see_url ) . '">' . esc_html( $see_label ) . '</a>' : '' )
			. '<a class="ez37-btn ezen-enrol" href="' . esc_url( $enrol_url ) . '">Enrol</a></div></div>';
	};
	$progs = '<h2 class="ezcc2-h2 ezcc2-h2--gap" id="programmes">Programmes you can enrol on</h2><div class="ezbc-cards ezbc-cards--2">'
		. $card( 'Professional Coach Certification Programme', 'ICF-accredited, Level 1.' . $fee( 'pccp', array( 4 ) ), '', 'See the Level 1 programme', ezh_url( 'pccp' ), home_url( '/enrolment-form/?offering=pccp&paying=self' ) )
		. $card( 'Advanced Coach Certification Programme', 'ICF-accredited, Level 2.' . $fee( 'accp', array( 3, 4, 5 ) ), '', 'See the Level 2 programme', ezh_url( 'accp' ), home_url( '/enrolment-form/?offering=accp&paying=self' ) )
		. $card( 'Mentor Coach Specialization (MCS) Training', 'For experienced mentor coaches, in partnership with InPower One. EZ37 will send you the fees.', '', '', '', ezh_url( 'enrol-mcs' ) )
		. $card( 'Advanced Mentor Coaching Mastery Programme', 'For credentialed coaches (ACC renewed, PCC, MCC). EZ37 will send you the fees.', $aamc, '', '', ezh_url( 'enrol-amcmp' ) )
		. '</div>'
		. ezsv_callout( 'Before you pay', 'All fees exclude VAT. You will see the full fee, the payment plan and the refund terms before you pay.' );

	return array(
		$hero,
		array( 'ezbc-sec ezbc-sec--first ezcc2-sec', '<div class="ezbc-wrap">' . $paying . $progs . '</div>' ),
		ezsv_cta( 'Looking for coaching or training for your team?' ),
	);
}
