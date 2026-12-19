<?php
/**
 * HR Advisory page content, shared by hr-advisory-local.php (normal) and hr-advisory-editable-local.php (editable).
 * Wording from the client's old-site page. Section headings that the old page did not have ("Hire with confidence",
 * the booking card text) and the banner line are our own wording, marked below.
 */
function ezhr_data(): array {
	return array(
		'banner_lead' => 'Who is this for? Organisations', // client brief 16 Dec 2026
		'overview'    => array(
			'title' => 'HR Advisory <span class="ez37-hl">Service</span>',
			'lead'  => 'Most growing organizations don&rsquo;t lack ambition, they lack the HR infrastructure to support it.',
			'text'  => 'EZ37 Solutions partners with leadership teams to design the policies, structures, and people systems that let a business scale without losing control of culture, compliance, or cost. Since 2009, we&rsquo;ve helped organizations move from reactive HR firefighting to HR that&rsquo;s a genuine driver of performance.',
			'alt'   => 'Colleagues in a conversation about their organisation',
		),
		// Shape of ezm_html_about(): lead + callout ("who") + card list.
		'screening'   => array(
			'title'     => 'Hiring <span class="ez37-hl">Strategy</span>', // our wording
			'lead'      => 'Bad hires disrupt productivity and drain resources. EZ37 Solutions safeguards your hiring pipeline, giving you complete confidence before making an offer.',
			'who_label' => 'Your data, handled with care',
			'who'       => 'We treat candidate data with the highest standard of care. Every check is strictly consent-based and executed in full alignment with the Nigeria Data Protection Act (NDPA) 2023, guaranteeing secure data processing, absolute confidentiality, and complete peace of mind for your business.',
			'list_in'   => 'Our offerings include:',
			'list'      => array(
				'Personal Reference Check',
				'Previous Employment Verification (Last Employer)',
				'Address Confirmation',
				'Professional Certificate Verification (Per Certificate)',
				'O&rsquo; level Certificate Verification',
			),
		),
		// Shape of ezo_html_section() 'steps' (no stage label).
		'framework'   => array(
			'eyebrow' => 'What We Offer',
			'title'   => 'Our Structured <span class="ez37-hl">HR Advisory Framework</span>',
			'kind'    => 'steps',
			'data'    => array(
				array( '', 'HR Policy & Handbook Development', 'Custom-built employee handbooks and policies that fit how your organization actually works.' ),
				array( '', 'Organizational Structure and Role Design', 'Structuring your org chart, reporting lines, and roles around where the business is going, not just where it&rsquo;s been.' ),
				array( '', 'Compensation & Benchmaking', 'Market-informed salary structures and benefits benchmarking so you can pay competitively, not guessing.' ),
				array( '', 'HR Systems for Scaling Businesses', 'Practical HR foundations for fast-growing teams: onboarding, performance management and compliance.' ),
				array( '', 'HR Health Checks & Advisory Retainers', 'Ongoing advisory support for leadership teams who want an experienced HR partner on call, not just a one-off project.' ),
			),
			'button'  => 'Book a consultation',
		),
		'why'         => array(
			'title'  => 'Why <span class="ez37-hl">EZ37 Solutions</span>',
			'text'   => 'At EZ37 Solutions, we help leaders construct the policies, organizational frameworks, and team systems necessary to expand without sacrificing company culture, financial efficiency, or regulatory compliance. Backed by over a decade of experience, we guide businesses away from constant HR firefighting and toward performance-driven strategy.',
			'points' => array(
				'17 years of hands-on HR advisory experience across financial services, FMCG, and the public sector.',
				'Practical recommendations built to be implemented, not left in a report.',
				'HR advice informed by our executive coaching practice, so the people side of every policy gets as much attention as compliance.',
			),
			// booking card beside it (our wording)
			'card'   => array( 'Next step', 'Talk to our team about the HR foundations your business needs.', 'Book a consultation' ),
		),
	);
}

/** Add a CSS class to a native section (top-level container). */
function ezhr_class( array $sec, string $cls ): array {
	$sec['settings']['css_classes'] = trim( ( $sec['settings']['css_classes'] ?? '' ) . ' ' . $cls );
	return $sec;
}


/** The four tabs on the HR Advisory page (client brief 16 Dec 2026): key => label. HR Advisory is the existing page content. */
function ezhr_tabs(): array {
	return array(
		'hr'     => 'HR Advisory',
		'design' => 'Design Thinking',
		'public' => 'Public Sector Solutions',
		'story'  => 'Storytelling',
	);
}

/** Tab bar markup: hidden radios + labels (works without JavaScript; CSS in design/ez37-redesign.css shows the matching panel). */
function ezhr_tabs_html(): string {
	$ids = array( 'hr' => 'hr-advisory', 'design' => 'design-thinking', 'public' => 'public-sector', 'story' => 'storytelling' );
	$in  = '';
	$bar = '';
	$i   = 0;
	foreach ( ezhr_tabs() as $k => $label ) {
		$in  .= '<input type="radio" name="ezhr-tab" id="ezhr-tab-' . $k . '" class="ezhr-tabs__in" data-hash="' . $ids[ $k ] . '"' . ( 0 === $i ? ' checked' : '' ) . '>';
		$bar .= '<label for="ezhr-tab-' . $k . '">' . esc_html( $label ) . '</label>';
		++$i;
	}
	$js = '<script>(function(){var h=(location.hash||"").replace("#","");if(!h){return;}var r=document.querySelector(\'.ezhr-tabs__in[data-hash="\'+h+\'"]\');if(r){r.checked=true;}})();</script>';
	return '<div class="ezh-wrap ezhr-tabs">' . $in . '<div class="ezhr-tabs__bar" role="tablist" aria-label="HR Advisory sections">' . $bar . '</div></div>' . $js;
}

/** Placeholder text for the three tabs whose content EZ37 has not sent yet. */
function ezhr_placeholder_text(): string {
	return 'Text to come from EZ37.';
}


/**
 * Content for the three extra HR Advisory tabs. Design Thinking and Storytelling are taken from the client's
 * Services Brochure 2026-2027 (pages 11 and 10); Public Sector Solutions is the text the client supplied on 18 Dec 2026.
 */
function ezhr_tab_data(): array {
	return array(
		'design' => array(
			'title' => 'Design <span class="ez37-hl">Thinking</span>',
			'lead'  => 'Solve the right problem, with the people closest to it.',
			'paras' => array( 'Design thinking puts people at the centre of problem-solving. We guide your teams through a structured, collaborative process from understanding challenges to developing and testing solutions. We also apply design thinking in the design and delivery of our own services.' ),
			'img'   => 'design-thinking',
			'alt'   => 'Colleagues working through ideas on sticky notes',
			'steps_label' => 'Our five-step process',
			'steps' => array( 'Empathise', 'Define', 'Ideate', 'Prototype', 'Test' ),
			'cards_label' => 'Where we apply it',
			'cards' => array(
				array( 'Services & customer experience', 'Map journeys, find friction and redesign touchpoints.' ),
				array( 'Learning & leadership programmes', 'Build programmes around learner needs, then pilot and refine.' ),
				array( 'Strategy & stakeholder sessions', 'Co-create priorities with the people who will deliver them.' ),
				array( 'Culture & process improvement', 'Generate and test practical ideas before scaling.' ),
			),
			'cta'   => 'Plan a design thinking workshop.',
		),
		'story'  => array(
			'title' => 'Storytelling <span class="ez37-hl">and Culture</span>',
			'lead'  => 'Compounding Cultural Capital: Leveraging Storytelling for Measurable Impact.',
			'paras' => array( 'People forget slides but remember stories. We support leaders and organisations to find, shape and tell stories that build trust, align teams and drive change, and we weave storytelling through our coaching, training and events.' ),
			'img'   => 'storytelling-culture',
			'alt'   => 'A speaker addressing an audience',
			'scene_label' => 'Our SCENE framework',
			'scene' => array( array( 'S', 'Setting' ), array( 'C', 'Challenge' ), array( 'E', 'Emotion' ), array( 'N', 'New reality' ), array( 'E', 'Essence' ) ),
			'cards' => array(
				array( 'Leadership storytelling', 'Help leaders tell authentic stories of purpose, values and vision.' ),
				array( 'Culture & change narratives', 'Shape the story of your strategy, culture or change so everyone can share it.' ),
				array( 'Story-led facilitation', 'Anchor learning in real cases and participants\' own work.' ),
				array( 'Storytelling in coaching', 'Clients tell and reframe their own story, turning awareness into action.' ),
			),
			'cta'   => 'Bring storytelling to your organisation.',
		),
		'public' => array(
			'title' => 'Public Sector <span class="ez37-hl">Solutions</span>',
			'lead'  => 'Public institutions face a distinct leadership challenge in delivering measurable results for citizens within complex political, regulatory, and resource constraints.',
			'paras' => array(
				'EZ37 Solutions partners with government agencies, ministries, and public sector organisations to build the leadership capacity and institutional systems needed to turn policy commitments into delivered outcomes grounded in the same dedication we have brought to our private-sector consulting work since 2009.',
			),
			'img'   => 'public-sector-whiteboard',
			'alt'   => 'A facilitator at a whiteboard with public sector colleagues',
			'list_in' => 'Some of our public sector solutions include:',
			'list'  => array(
				'Training Offerings for Public Sector Officials and Civil Servants in MDAs',
				'Public Sector Project Management (Retreats, Conferences, Workshops, etc.)',
				'Business Advisory & Professional Consulting Services for MDAs',
				'Procurement Services',
				'Coaching/Facilitating Learning (FLO) Training Certification Program for Public Sector Officials',
			),
			'why_title' => 'Why <span class="ez37-hl">EZ37 Solutions</span>',
			'why'   => array(
				'Our public sector work is informed by the same executive coaching and HR advisory expertise we bring to leading private organisations.',
				'Established experience working within complex, accountability-driven environments.',
				'Outcome-focused: every engagement is designed around measurable delivery, not training for training\'s sake.',
			),
			'after' => array(
				'Our Learning and Capacity Development training solutions delivered to hundreds of public sector officials in various state government ministries, Departments and Agencies have led to an increase in performance, communication, Ministries, Departments and Agencies growth and restructuring across the board, improved public sector practices and excellent service delivery.',
			),
			'cta'   => 'Discuss your institution or programme.',
		),
	);
}

/**
 * The sections of one extra tab as [ css classes, inner html ] pairs, shared by the normal and editable builders.
 * $sol = media URLs from ezh_media_dir( 'solutions', ... ).
 */
function ezhr_tab_sections( string $k, array $sol ): array {
	$all = ezhr_tab_data();
	$t   = $all[ $k ];
	$out = array();
	$e   = static function ( string $x ): string {
		return esc_html( html_entity_decode( $x ) );
	};

	// 1. Overview band: text left, photo right (same markup as the HR Advisory band, so it lines up the same way).
	$img   = $sol[ $t['img'] ] ?? '';
	$paras = '';
	foreach ( $t['paras'] as $p ) {
		$paras .= '<p>' . $e( $p ) . '</p>';
	}
	$out[] = array(
		'ezl-band ezhr-band ezhr-p-' . $k,
		'<div class="ezl-band__grid"><div class="ezl-band__text"><h2>' . $t['title'] . '</h2><p class="ezl-band__lead">' . $e( $t['lead'] ) . '</p>' . $paras . '<a class="ez37-btn" href="' . esc_url( ezh_calendly_url() ) . '" target="_blank" rel="noopener">Book a Consultation</a></div>'
		. '<div class="ezl-band__media">' . ( $img ? '<img class="ezl-band__img" src="' . esc_url( $img ) . '" alt="' . esc_attr( $t['alt'] ) . '" loading="lazy">' : '' ) . '</div></div>',
	);

	// 2. Body.
	$cards = static function ( array $cs ) use ( $e ): string {
		$h = '<div class="ezhr-cards">';
		foreach ( $cs as $c ) {
			$h .= '<div class="ezhr-card"><h3>' . $e( $c[0] ) . '</h3><p>' . $e( $c[1] ) . '</p></div>';
		}
		return $h . '</div>';
	};
	if ( 'design' === $k ) {
		$steps = '<ol class="ezhr-steps__row">';
		foreach ( $t['steps'] as $i => $s ) {
			$steps .= '<li><b>' . ( $i + 1 ) . '</b><span>' . $e( $s ) . '</span></li>';
		}
		$steps .= '</ol>';
		$out[]  = array( 'ezhr-body ezhr-p-' . $k, '<div class="ezh-wrap"><p class="ezhr-eyebrow">' . $e( $t['steps_label'] ) . '</p>' . $steps . '<p class="ezhr-eyebrow">' . $e( $t['cards_label'] ) . '</p>' . $cards( $t['cards'] ) . '</div>' );
	} elseif ( 'story' === $k ) {
		$sc = '<ul class="ezhr-scene">';
		foreach ( $t['scene'] as $i => $s ) {
			$sc .= '<li class="' . ( 1 === $i % 2 ? 'is-alt' : '' ) . '"><b>' . $e( $s[0] ) . '</b><span>' . $e( $s[1] ) . '</span></li>';
		}
		$sc   .= '</ul>';
		$out[] = array( 'ezhr-body ezhr-p-' . $k, '<div class="ezh-wrap"><p class="ezhr-eyebrow">' . $e( $t['scene_label'] ) . '</p>' . $sc . $cards( $t['cards'] ) . '</div>' );
	} else {
		$ticks = '';
		foreach ( $t['why'] as $w ) {
			$ticks .= '<li>' . ezh_i( 'check' ) . '<span class="ezx-list__t">' . $e( $w ) . '</span></li>';
		}
		$after = '';
		foreach ( $t['after'] ?? array() as $w ) {
			$after .= '<p class="ezhr-after">' . $e( $w ) . '</p>';
		}
		$offers = '';
		foreach ( $t['list'] as $w ) {
			$offers .= '<li>' . ezh_i( 'check' ) . '<span class="ezx-list__t">' . $e( $w ) . '</span></li>';
		}
		$out[] = array(
			'ezpg-fee ezhr-plain ezhr-screen ezhr-combined ezhr-p-' . $k,
			'<div class="ezpg-fee__grid"><div class="ezpg-fee__text"><h2 class="ezhr-why-h">' . $t['why_title'] . '</h2><div class="ezpg-fee__block ezpg-rich"><ul class="ezx-list">' . $ticks . '</ul></div>' . $after . '</div>'
			. '<aside class="ezpg-fee__card" aria-label="Public sector solutions"><span class="ezpg-fee__label">' . $e( $t['list_in'] ) . '</span><ul class="ezx-list">' . $offers . '</ul></aside></div>',
		);
	}

	// 3. Call to action: the brochure's "Schedule a call with our CEO" line, with a booking button.
	$out[] = array(
		'ezhr-cta ezhr-p-' . $k,
		'<div class="ezh-wrap"><div class="ezhr-cta__in"><p><b>' . $e( $t['cta'] ) . '</b></p><a class="ez37-btn-outline" href="' . esc_url( ezh_calendly_url() ) . '" target="_blank" rel="noopener">Book a Consultation</a></div></div>',
	);
	return $out;
}
