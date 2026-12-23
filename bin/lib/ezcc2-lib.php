<?php
/**
 * Coach Certification page, redesign of 21 Dec 2026 (website update deck, slides 8 and 27).
 * The previous design is kept for rollback: bin/coach-certification-old-local.php (and -old-editable-) with bin/lib/ezcc-lib.php.
 * Badge rules (slide 8): Level 1 / Level 2 beside those programmes; AAMC only beside the Advanced Mentor Coaching Mastery Programme;
 * MCS, ACC, PCC, MCC never beside a course; the ICF logo is never used on its own.
 * Programme names never contain ICF, Level 1 or Level 2: "ICF-accredited, Level 1" sits on its own line under the name.
 * Shares the ezbc-* look (bin/lib/ezbc-lib.php, design/ez37-redesign.css). Returns array( array( css class, html ), ... ).
 */

require_once __DIR__ . '/ezbc-lib.php';

function ezcc2_card( string $title, string $accred, string $text, string $link_label, string $link_url, string $badge = '', string $id = '' ): string {
	/* Layout: top row (badge + text), then the link underneath, aligned with the card's left edge (22 Dec 2026). */
	return '<div class="ezbc-card ezcc2-card' . ( '' !== $badge ? ' ezcc2-card--badge' : '' ) . '"' . ( '' !== $id ? ' id="' . esc_attr( $id ) . '"' : '' ) . '>'
		. '<div class="ezcc2-card__top">'
		. ( '' !== $badge ? '<img class="ezcc2-badge" src="' . esc_url( $badge ) . '" alt="" loading="lazy">' : '' )
		. '<div class="ezcc2-card__body"><h3>' . esc_html( $title ) . '</h3>'
		. ( '' !== $accred ? '<p class="ezcc2-acc">' . esc_html( $accred ) . '</p>' : '' )
		. '<p>' . esc_html( $text ) . '</p></div></div>'
		. ( '' !== $link_label ? '<a class="ezcc2-link" href="' . esc_url( $link_url ) . '">' . esc_html( $link_label ) . '</a>' : '' )
		. '</div>';
}

function ezcc2_ticks( array $items ): string {
	$h = '<ul class="ezbc-list">';
	foreach ( $items as $it ) {
		$label = is_array( $it ) ? '<a class="ezcc2-link" href="' . esc_url( $it[1] ) . '">' . esc_html( $it[0] ) . '</a>' : esc_html( $it );
		$h    .= '<li><span class="ezbc-tick">' . ezh_i( 'check' ) . '</span><span>' . $label . '</span></li>';
	}
	return $h . '</ul>';
}

/* Each item as a pale-teal card, like the Mentor coaching cards (22 Dec 2026). $cols = 3 or 4. */
function ezcc2_tickcards( array $items, int $cols = 3 ): string {
	$h = '<div class="ezcc2-icards ezcc2-icards--' . $cols . '">';
	foreach ( $items as $it ) {
		$label = is_array( $it ) ? '<a class="ezcc2-link" href="' . esc_url( $it[1] ) . '">' . esc_html( $it[0] ) . '</a>' : esc_html( $it );
		$h    .= '<div class="ezbc-card ezcc2-icard"><span class="ezbc-tick">' . ezh_i( 'check' ) . '</span><span>' . $label . '</span></div>';
	}
	return $h . '</div>';
}

function ezcc2_sections(): array {
	$acc   = ezh_media_dir( 'accreditation', '_ez37_acc' );
	$l1    = $acc['icf-level-1'] ?? '';
	$l2    = $acc['icf-level-2'] ?? '';
	$aamc  = $acc['icf-aamc-official'] ?? ( $acc['icf-aamc'] ?? '' );
	$book  = '<a class="ez37-btn" href="' . esc_url( ezh_calendly_url() ) . '" target="_blank" rel="noopener">Book a Consultation</a>';
	$alum  = ezh_url( 'alumni' ); // 22 Dec 2026: Support links go to the Alumni page (was the Peer to Peer page)
	$out   = array();

	$out[] = array(
		'ezbc-hero',
		'<span class="ezs-navflat" hidden></span><div class="ezbc-wrap ezbc-hero__grid"><div class="ezbc-hero__text"><p class="ezbc-eyebrow">Coach Certification</p>'
		. '<h1>ICF-accredited programmes, from first credential to mentor coach</h1>'
		. '<p>Virtual, ICF-accredited coach education taught by ICF-credentialed facilitators, with live sessions, observed coaching, mentor coaching and peer POD groups.</p>' . $book . '</div>'
		. '<div class="ezbc-ph" role="img" aria-label="Photo to be added"><span>Photo</span></div></div>',
	);

	$out[] = array(
		'ezbc-sec ezbc-sec--first ezcc2-sec',
		'<div class="ezbc-wrap" id="coach-certification"><h2 class="ezcc2-h2">Coach certification</h2><div class="ezbc-cards ezbc-cards--3">'
		. ezcc2_card( 'Professional Coach Certification Programme', '', 'ICF-accredited, Level 1. 60 hours, including 10 hours of mentor coaching. Pathway to ACC.', 'See the Level 1 programme', ezh_url( 'pccp' ), $l1 )
		. ezcc2_card( 'Advanced Coach Training', '', 'ICF-accredited, Level 2, Part 1. 70 hours, including 10 hours of mentor coaching. For coaches heading to PCC.', 'See the Level 2 programme', ezh_url( 'accp' ), $l2 )
		. ezcc2_card( 'Advanced Coach Certification Programme', '', 'ICF-accredited, full Level 2. 130 hours over 10 months. Pathway to PCC.', 'See the Level 2 programme', ezh_url( 'accp' ), $l2 )
		. '</div>'
		. '<h2 class="ezcc2-h2 ezcc2-h2--gap" id="mentor-coaching">Mentor coaching</h2><div class="ezbc-cards ezbc-cards--2">'
		. ezcc2_card( 'Mentor Coach Specialization (MCS) Training', '', '10-hour pathway. For experienced mentor coaches, via the Credit for Prior Learning route. Self-paced modules, live Learning Lab, rolling enrolment. In partnership with InPower One.', 'Enrol', ezh_url( 'enrol-on-a-programme' ), '', 'mcs' )
		. ezcc2_card( 'Advanced Mentor Coaching Mastery Programme', '', '60-hour programme. ICF Advanced Accreditation in Mentor Coaching, for credentialed coaches (ACC renewed, PCC, MCC). Live sessions with MCC faculty and observed practice.', 'Enrol', ezh_url( 'enrol-on-a-programme' ), $aamc )
		. '</div>'
		. '<h2 class="ezcc2-h2 ezcc2-h2--gap">Who should attend</h2>'
		. ezcc2_tickcards( array( 'Aspiring coaches and ICF credential seekers', 'Managers, leaders, HR, L&D and OD professionals', 'Professionals in career transition' ) )
		. '<h2 class="ezcc2-h2 ezcc2-h2--gap">Support</h2>'
		. ezcc2_tickcards( array( 'Assessment preparation', array( 'Alumni network', $alum ), array( 'Credential Accelerator Programme', $alum . '#credential-accelerator-programme' ), 'Flexible payment plans' ), 4 )
		. '</div>',
	);

	$out[] = ezbc_brochure();
	$out[] = array(
		'ezbc-cta',
		'<div class="ezbc-wrap ezbc-cta__in"><p>Enrol, or ask about corporate cohorts</p>' . $book . '</div>',
	);
	return $out;
}
