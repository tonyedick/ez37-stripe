<?php
/**
 * Mentor Coaching page: content and artwork shared by the normal (bin/mentor-local.php) and
 * editable (bin/mentor-editable-local.php) builds, so the wording lives in one place.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function ezmc_data(): array {
	return array(
		'enrol'    => ( '#' !== ezh_url( 'enrol-mentor-coaching' ) ? ezh_url( 'enrol-mentor-coaching' ) : 'https://ezcoaching.org/programs/mentor-coaching/enrollment-mentor-coaching/' ), // Own enrolment page (old site's page only if ours is missing).
		'eyebrow'  => 'ICF-Approved Program',
		'title'    => 'Elevate your coaching with <span class="ez37-hl">Mentor Coaching</span>',
		'intro'    => 'Ready to take your coaching skills to the next level? Whether you&rsquo;re completing your ICF certification or need to polish your practice, our ICF-approved Mentor Coaching program is designed to refine your craft and build your confidence.',
		'cta'      => 'Start your mentoring journey',
		'practice_eyebrow' => 'The Practice',
		'practice_q'       => 'Mentor Coaching is a collaborative, feedback-rich process where an experienced coach guides you to master the ICF Core Competencies.',
		'practice_p'       => 'It&rsquo;s not just about learning; it&rsquo;s about demonstrating the skill, nuance, and presence required to earn and sustain your ICF credential.',
		'how_eyebrow'      => 'ICF Standards',
		'how_title'        => 'How it <span class="ez37-hl">works</span>',
		'how_lead'         => 'Our program follows the ICF&rsquo;s strict standards for quality development.',
		'stats'            => array(
			array( '3', 'Months', 'Duration', 'A reflective cycle spanning a minimum of three months.' ),
			array( '10', 'Hrs', 'Total hours', 'Ten required hours to complete the mentoring cycle.' ),
			array( '3+7', 'Hrs', 'Structure', '3 hours of personalized 1-on-1 coaching and 7 hours of dynamic group mentoring.' ),
		),
		'breakdown'        => 'The 10-hour breakdown',
		'ways_eyebrow'     => 'Choose your path',
		'ways_title'       => 'Two ways to access <span class="ez37-hl">Mentor Coaching</span>',
		'ways'             => array(
			array( 'A', 'Built into certification', 'As part of our certification programs', 'Mentor Coaching is a seamless, integrated component of our Level 1 and Level 2 coach certification pathways. You&rsquo;ll receive this support as a natural step in your journey to becoming a certified coach.' ),
			array( 'B', 'For coaches trained elsewhere', 'As a standalone offering', 'Already completed your initial coach training elsewhere but missing the mentor coaching hours for your ICF application? No problem. Enroll in our mentor coaching program as a standalone service to fulfill your requirements and sharpen your skills.' ),
		),
		'fac_eyebrow'      => 'Our Facilitators',
		'fac_title'        => 'Meet The <span class="ez37-hl">Faculty</span>',
		'faculty'          => array(
			array( 'adaora-ayoade', 'Adaora Ayoade', 'MCC, ICF Coach' ),
			array( 'peter-a-james', 'Dr. Peter A. James', 'PCC, ICF Coach' ),
			array( 'zuzanna-mazurek', 'Zuzanna Mazurek', 'PCC, ICF Coach' ),
			array( 'abigail-isokpan', 'Abigail Isokpan', 'MCC, ICF Coach' ),
			array( 'femi-odelusi', 'Femi Odelusi', 'PCC, ICF Coach' ),
			array( 'jass-malaney', 'Jass Malaney', 'PCC, ICF Coach' ),
			array( 'patricia-akinlotan', 'Patricia Akinlotan', 'PCC, ICF Coach' ),
			array( 'gloria-gbemudu', 'Gloria Gbemudu', 'PCC, ICF Coach' ),
		),
		'lead'             => 'Refine your craft and build your confidence with ICF-approved Mentor Coaching.',
		'facts'            => array(
			array( 'clock', '3 months', 'Minimum reflective cycle' ),
			array( 'award', '10 hours', 'Total mentoring hours' ),
			array( 'users', '3 + 7 hours', '1-on-1 and group mentoring' ),
			array( 'check', 'ICF-approved', 'Mentor Coaching program' ),
		),
		'tab_labels'       => array( 'Overview', 'The Practice' ),
		'cta_eyebrow'      => 'Take the next step',
		'cta_title'        => 'Ready to refine your <span class="ez37-hl">craft?</span>',
		'cta_line'         => 'Join a mentoring cycle built to ICF&rsquo;s own standard &mdash; and finish it with the presence to match your credential.',
		'cta_label'        => 'Enroll in Mentor Coaching',
	);
}

/** HTML for the two tab panels (array of [label, html]); the tab component wraps them. */
function ezmc_tabs( array $d ): array {
	$btn = '<a class="ez37-btn ez37-btn--lg" href="' . esc_url( $d['enrol'] ) . '">' . esc_html( $d['cta'] ) . ' ' . ezh_i( 'arrow' ) . '</a>';
	$L   = $d['tab_labels'];
	return array(
		array( $L[0], '<div class="ezmc-ov"><div class="ezmc-ov__text"><h3>' . $d['title'] . '</h3><p>' . $d['intro'] . '</p>' . $btn . '</div><div class="ezmc-ov__visual">' . ezmc_svg_orbit() . '</div></div>' ),
		array( $L[1], '<div class="ezmc-ov ezmc-ov--q"><div class="ezmc-ov__text"><h3>' . $d['practice_q'] . '</h3><p>' . $d['practice_p'] . '</p></div><div class="ezmc-ov__visual">' . ezmc_svg_target() . '</div></div>' ),
	);
}

/** "Choose your path" options for the sticky card: array of [ letter, tag, title, text ]. */
function ezmc_paths( array $d ): array {
	return $d['ways'];
}

/** Mentor / mentee orbit diagram (decorative). */
function ezmc_svg_orbit(): string {
	return '<svg class="ezmc-svg" viewBox="0 0 440 400" role="img" aria-label="A mentor and a mentee in orbit around each other"><circle class="ezmc-o-ring" cx="190" cy="230" r="120"/><circle class="ezmc-o-ring ezmc-o-ring--s" cx="190" cy="230" r="76"/><circle class="ezmc-o-dash" cx="290" cy="130" r="92"/><line class="ezmc-o-line" x1="190" y1="230" x2="290" y2="130"/><circle class="ezmc-o-mentee" cx="190" cy="230" r="38"/><text class="ezmc-o-txt" x="190" y="234" text-anchor="middle">MENTEE</text><circle class="ezmc-o-mentor" cx="290" cy="130" r="30"/><text class="ezmc-o-txt" x="290" y="134" text-anchor="middle">MENTOR</text></svg>';
}

/** Target diagram for "The Practice" (decorative). */
function ezmc_svg_target(): string {
	return '<svg class="ezmc-svg" viewBox="0 0 400 400" role="img" aria-label="A target representing mastery of the ICF Core Competencies"><circle class="ezmc-t-ring" cx="200" cy="200" r="170"/><circle class="ezmc-t-ring" cx="200" cy="200" r="115"/><circle class="ezmc-t-ring" cx="200" cy="200" r="62"/><line class="ezmc-t-tick" x1="200" y1="30" x2="200" y2="82"/><circle class="ezmc-t-dot" cx="200" cy="200" r="18"/></svg>';
}

/** The 3 hr / 7 hr breakdown bar with its 0 / 3 / 10 scale and legend. */
function ezmc_chart_html( string $title ): string {
	return '<div class="ezmc-chartwrap"><span class="ezpg-eyebrow">' . esc_html( $title ) . '</span><div class="ezmc-chart">'
		. '<div class="ezmc-bar" role="img" aria-label="3 hours of one-to-one coaching and 7 hours of group mentoring, 10 hours in total"><span class="ezmc-bar__a" style="width:30%">3 hrs</span><span class="ezmc-bar__b" style="width:70%">7 hrs</span></div>'
		. '<div class="ezmc-scale" aria-hidden="true"><span style="left:0">0</span><span style="left:30%">3</span><span style="left:100%">10</span></div>'
		. '<ul class="ezmc-legend"><li><i class="is-a"></i>1-on-1 coaching &middot; 3 hrs</li><li><i class="is-b"></i>Group mentoring &middot; 7 hrs</li></ul></div></div>';
}
