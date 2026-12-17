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
			'title'     => 'Hire With <span class="ez37-hl">Confidence</span>', // our wording
			'lead'      => 'Bad hires disrupt productivity and drain resources. EZ37 Solutions safeguards your hiring pipeline with fast, accurate background screening across Nigeria and key international markets&mdash;giving you complete confidence before making an offer.',
			'who_label' => 'Your data, handled with care',
			'who'       => 'We treat candidate data with the highest standard of care. Every check is strictly consent-based and executed in full alignment with the Nigeria Data Protection Act (NDPA) 2023, guaranteeing secure data processing, absolute confidentiality, and complete peace of mind for your business.',
			'list_in'   => 'Our offerings include:',
			'list'      => array(
				'Academic Certificate Check',
				'Academic Certificate Check (International)',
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
