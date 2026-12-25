<?php
/**
 * Business and Management Consulting page (replaces the old HR Advisory tabs page). Website update deck 20 Dec 2026, slides 7 and 23 to 26.
 * Shared by bin/hr-advisory-local.php (normal) and bin/hr-advisory-editable-local.php (editable). Page slug: business-management-consulting-v2 (was hr-advisory-v2; bin/rename-consulting-local.php renames the existing pages).
 * Section anchors: #consulting, #design-thinking, #storytelling, #public-sector.
 * Returns plain HTML sections: array( array( css class, html ), ... ).
 */

function ezbc_cards( array $cards, string $cls = '' ): string {
	$h = '<div class="ezbc-cards' . ( '' !== $cls ? ' ' . $cls : '' ) . '">';
	foreach ( $cards as $c ) {
		$h .= '<div class="ezbc-card"><h3>' . esc_html( $c[0] ) . '</h3><p>' . esc_html( $c[1] ) . '</p></div>';
	}
	return $h . '</div>';
}

function ezbc_steps( array $steps ): string {
	$h = '<ol class="ezbc-steps">';
	foreach ( $steps as $i => $s ) {
		$h .= '<li><span class="ezbc-steps__n">' . ( $i + 1 ) . '</span><b>' . esc_html( $s ) . '</b></li>';
	}
	return $h . '</ol>';
}

function ezbc_list( string $title, array $items ): string {
	$h = '<h3 class="ezbc-h3">' . esc_html( $title ) . '</h3><ul class="ezbc-list">';
	foreach ( $items as $t ) {
		$h .= '<li><span class="ezbc-tick">' . ezh_i( 'check' ) . '</span><span>' . esc_html( $t ) . '</span></li>';
	}
	return $h . '</ul>';
}

/* Three navy cards, each a title and its list (Public Sector and Other Solutions; 22 Dec 2026). */
function ezbc_cards_list( array $groups ): string {
	$h = '<div class="ezbc-pcards">';
	foreach ( $groups as $g ) {
		$h .= '<div class="ezbc-pcard"><h3>' . esc_html( $g[0] ) . '</h3><ul>';
		foreach ( $g[1] as $t ) {
			$h .= '<li><span class="ezbc-tick">' . ezh_i( 'check' ) . '</span><span>' . esc_html( $t ) . '</span></li>';
		}
		$h .= '</ul></div>';
	}
	return $h . '</div>';
}

function ezbc_sections(): array {
	$book = '<a class="ez37-btn" href="' . esc_url( ezh_calendly_url() ) . '" target="_blank" rel="noopener">Book a Consultation</a>';
	$out  = array();

	// Hero: navy panel, words and button on the left, placeholder for the photo on the right. The marker switches the page to the flat full-width nav bar, as on Home.
	$out[] = array(
		'ezbc-hero',
		'<span class="ezs-navflat" hidden></span><div class="ezbc-wrap ezbc-hero__grid"><div class="ezbc-hero__text"><p class="ezbc-eyebrow">Business and Management Consulting</p>'
		. '<h1>Turning strategy into people practice</h1>'
		. '<p>We work alongside leadership, HR and talent teams to design the frameworks, structures and processes that enable people to perform effectively. We reinforce these efforts through coaching and development to make positive behaviours sustainable.</p>' . $book . '</div>'
		. '<div class="ezbc-ph" role="img" aria-label="Photo to be added"><span>Photo</span></div></div>',
	);

	// Navigation inside the page.
	$out[] = array(
		'ezbc-nav',
		'<nav class="ezbc-wrap ezbc-nav__in" aria-label="On this page"><a href="#consulting">Consulting</a><a href="#design-thinking">Design Thinking</a><a href="#storytelling">Storytelling and Culture</a><a href="#public-sector">Public Sector and Other Solutions</a></nav>',
	);

	// Consulting.
	$out[] = array(
		'ezbc-sec ezbc-sec--first',
		'<div class="ezbc-wrap" id="consulting"><div class="ezbc-diag"><h2>Start with a Business Diagnostic</h2><p>A structured review of your strategy, structure, people and processes, showing where performance is held back and what to prioritise.</p></div>'
		. ezbc_cards(
			array(
				array( 'Performance Management', 'Frameworks linked to your values and goals, with managers equipped to run them well.' ),
				array( 'Talent and Succession', 'Leadership pipeline, bench strength and development planning.' ),
				array( 'Organisation Design', 'Structures, roles and accountabilities that support your strategy.' ),
				array( 'HR Advisory, Policy and Process', 'Review and improvement of core HR practices and policies.' ),
				array( 'Culture and Change', 'Aligning behaviours to strategy and leading people through change.' ),
				array( 'Leadership Strategy Sessions', 'Facilitated sessions that turn priorities into clear plans and owners.' ),
			),
			'ezbc-cards--3'
		) . '</div>',
	);

	$out[] = array( 'ezbc-cta', '<div class="ezbc-wrap ezbc-cta__in"><p>Discuss your organisation&rsquo;s needs</p>' . $book . '</div>' );

	// Design Thinking.
	$out[] = array(
		'ezbc-sec ezbc-sec--tint',
		'<div class="ezbc-wrap" id="design-thinking"><h2 class="ezbc-h2">Design Thinking</h2><p class="ezbc-sub">Solve the right problem, with the people closest to it</p>'
		. '<p class="ezbc-lead">Design thinking puts people at the centre of problem-solving. We guide your teams through a structured, collaborative process from understanding challenges to developing and testing solutions. We also apply design thinking in the design and delivery of our own services.</p>'
		. '<h3 class="ezbc-h3">Our five-step process</h3>' . ezbc_steps( array( 'Empathise', 'Define', 'Ideate', 'Prototype', 'Test' ) )
		. '<h3 class="ezbc-h3">Where we apply it</h3>'
		. ezbc_cards(
			array(
				array( 'Services and customer experience', 'Map journeys, find friction and redesign touchpoints.' ),
				array( 'Learning and leadership programmes', 'Build programmes around learner needs, then pilot and refine.' ),
				array( 'Strategy and stakeholder sessions', 'Co-create priorities with the people who will deliver them.' ),
				array( 'Culture and process improvement', 'Generate and test practical ideas before scaling.' ),
			),
			'ezbc-cards--4'
		) . '</div>',
	);

	$out[] = array( 'ezbc-cta', '<div class="ezbc-wrap ezbc-cta__in"><p>Plan a design thinking workshop</p>' . $book . '</div>' );

	// Storytelling and Culture.
	$out[] = array(
		'ezbc-sec',
		'<div class="ezbc-wrap" id="storytelling"><h2 class="ezbc-h2">Storytelling and Culture</h2><p class="ezbc-sub">Compounding Cultural Capital: Leveraging Storytelling for Measurable Impact</p>'
		. '<p class="ezbc-lead">People forget slides but remember stories. We support leaders and organisations to find, shape and tell stories that build trust, align teams and drive change, and we weave storytelling through our coaching, training and events.</p>'
		. '<h3 class="ezbc-h3">Our SCENE Framework</h3>' . ezbc_steps( array( 'Setting', 'Challenge', 'Emotion', 'New reality', 'Essence' ) )
		. ezbc_cards(
			array(
				array( 'Leadership storytelling', 'Support leaders to tell authentic stories of purpose, values and vision.' ),
				array( 'Culture and change narratives', 'Shape the story of your strategy, culture or change so everyone can share it.' ),
				array( 'Story-led facilitation', 'Anchor learning in real cases and participants\' own work.' ),
				array( 'Storytelling in coaching', 'Clients tell and reframe their own story, turning awareness into action.' ),
			),
			'ezbc-cards--4 ezbc-cards--gap'
		) . '</div>',
	);

	$out[] = array( 'ezbc-cta', '<div class="ezbc-wrap ezbc-cta__in"><p>Bring storytelling to your organisation</p>' . $book . '</div>' );

	// Public Sector and Other Solutions.
	$out[] = array(
		'ezbc-sec ezbc-sec--tint',
		'<div class="ezbc-wrap" id="public-sector"><h2 class="ezbc-h2">Public Sector and Other Solutions</h2><p class="ezbc-sub">For organisations, government institutions and development partners</p>'
		. '<p class="ezbc-lead">Beyond our core services, we support organisations, public institutions and development agencies to strengthen effectiveness, lead change and deliver lasting impact.</p>'
		. ezbc_cards_list(
			array(
				array( 'Public sector and development', array( 'Agribusiness and Youth Programme Interventions', 'Global Development and Impact Advisory', 'IGR Advisory and Public Private Partnership Facilitation' ) ),
				array( 'Organisational effectiveness', array( 'Change Management and Transformation', 'Culture and Values Alignment', 'Workforce Planning and Talent Strategy' ) ),
				array( 'Other services', array( 'Career Fairs, Stakeholder Retreats', 'Project Management', 'Strategy Financial Advisory and Transaction Facilitation' ) ),
			)
		)
		. '</div>',
	);

	$out[] = array( 'ezbc-cta', '<div class="ezbc-wrap ezbc-cta__in"><p>Discuss your institution or programme</p>' . $book . '</div>' );

	$out[] = ezbc_brochure( false ); // white: the Public Sector section above it is already tinted

	return $out;
}

/** "Get our services brochure" request form band (same markup as Home). Added above the closing band on every service page (deck slide 6). */
function ezbc_brochure( bool $tint = true ): array {
	return array(
		'ezlead' . ( $tint ? ' ezlead--tint' : ' ezlead--white' ),
		'<div class="ezh-wrap"><div class="ezlead__grid"><div class="ezlead__text"><h2 class="ezs-h2">Get our services<br><span>brochure</span></h2><p>See how we support organisations, teams and individuals. We will email you a copy.</p></div>'
		. '<div class="ezlead__box">' . ezh_brochure_form_html( 'home' ) . '</div></div></div>',
	);
}
