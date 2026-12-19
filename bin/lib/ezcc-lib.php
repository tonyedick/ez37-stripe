<?php
/**
 * Coach Certification landing page: shared by bin/coach-certification-local.php (normal) and
 * bin/coach-certification-editable-local.php (editable). It introduces the two ICF-accredited levels and sends visitors
 * to the existing PCCP (Level 1) and ACCP (Level 2) programme pages. Facts are taken from bin/data/programmes.php.
 * LOCAL DEVELOPMENT ONLY.
 */

function ezcc_data(): array {
	return array(
		'banner_lead' => 'ICF-accredited coach education at two levels, from your first credential to advanced practice.',
		'intro'       => array(
			'title' => 'Become an<br><span class="ez37-hl">ICF-accredited coach</span>',
			'lead'  => 'Two accredited levels, one clear path from your first coaching credential to advanced practice.',
			'paras' => array(
				'EZ37 Solutions Limited offers gold standard performance coach training that develops you to become a world class coach. Both levels are accredited by the International Coaching Federation (ICF).',
				'Level 1 builds your foundation as a coach and is a route to the ICF Associate Certified Coach (ACC) credential. Level 2 is an ideal path to the ICF Professional Certified Coach (PCC) credential.',
			),
			'alt'   => 'Coaches learning together in a certification session',
		),
		'levels_title' => 'Two ICF-accredited <span class="ez37-hl">levels</span>',
		'levels'       => array(
			array(
				'tag'    => 'Level 1 · Start here',
				'badge'  => 'icf-level-1',
				'title'  => 'Professional Coach Certification Programme (PCCP)',
				'lead'   => 'ICF-accredited Level 1 coach education: 60 contact hours and 10 hours of mentor coaching, delivered live online over 16 weeks.',
				'facts'  => array( array( 'clock', '16 weeks, live online' ), array( 'award', '60 contact hours' ), array( 'users', '10 hours of mentor coaching' ) ),
				'entry'  => 'A Bachelors Degree or HND, and a minimum of 3 years work experience.',
				'slug'   => 'pccp',
				'button' => 'Explore Now',
			),
			array(
				'tag'    => 'Level 2 · Next step',
				'badge'  => 'icf-level-2',
				'title'  => 'Advanced Coach Certification Programme (ACCP)',
				'lead'   => 'ICF-accredited Level 2 coach education for coaches ready to demonstrate the ICF core competencies at an advanced level, with 10 hours of mentor coaching included.',
				'facts'  => array( array( 'clock', 'Weekly 3-hour live session (Saturdays)' ), array( 'award', 'Nine modules' ), array( 'users', '10 hours of mentor coaching over three months' ) ),
				'entry'  => 'At least 60 hours of accredited ICF Coaching Education (ACSTH, ACTP or Level 1), and an ACC coach.',
				'slug'   => 'accp',
				'button' => 'Explore Now',
			),
		),
		'who_title' => 'Who this training is <span class="ez37-hl">for</span>',
		'who_lead'  => 'Whether you are building your own coaching practice or a coaching culture across your organisation, there is a place for you on the programme.',
		'who'       => array(
			array( 'briefcase', 'Managers and professionals', 'Seeking to develop strengths and strategies for individual and organisational improvement.', 'Level 1' ),
			array( 'lightbulb', 'Executives', 'Interested in enhancing core leadership skills such as communication, confidence, empathy and self-awareness.', 'Level 1' ),
			array( 'users', 'Organisations', 'Committed to creating a coaching culture and developing internal coaches.', 'Level 1' ),
			array( 'award', 'Aspiring ICF credential holders', 'Looking to pursue an ICF credential, for example the Associate Certified Coach (ACC) credential.', 'Level 1' ),
			array( 'target', 'Coaches progressing to PCC', 'Coaches with a Level 1 or ACSTH qualification, and ACC coaches working toward the Professional Certified Coach (PCC) credential.', 'Level 2' ),
		),
		'cta' => 'Not sure which level is right for you?',
	);
}

/** Sections as [ css classes, inner html ] pairs. $img = about-photo URLs, $acc = accreditation badge URLs. */
function ezcc_sections( array $img, array $acc ): array {
	$d   = ezcc_data();
	$out = array();
	$i   = $d['intro'];

	$paras = '';
	foreach ( $i['paras'] as $p ) {
		$paras .= '<p>' . esc_html( $p ) . '</p>';
	}
	$photo = $img['pccp-training'] ?? ( $img['accp-conversation'] ?? '' );
	$badges = '';
	foreach ( array( 'icf-level-1', 'icf-level-2' ) as $bk ) {
		if ( ! empty( $acc[ $bk ] ) ) {
			$badges .= '<img src="' . esc_url( $acc[ $bk ] ) . '" alt="" loading="lazy">';
		}
	}
	$out[] = array(
		'ezcc-intro',
		'<div class="ezcc-intro__grid"><div class="ezcc-intro__text"><h2>' . $i['title'] . '</h2><p class="ezcc-intro__lead">' . esc_html( $i['lead'] ) . '</p>' . $paras
		. '<a class="ez37-btn" href="' . esc_url( ezh_calendly_url() ) . '" target="_blank" rel="noopener">Book a Consultation</a></div>'
		. '<div class="ezcc-intro__media">' . ( $badges ? '<div class="ezcc-intro__badges">' . $badges . '</div>' : '' )
		. ( $photo ? '<img class="ezcc-intro__img" src="' . esc_url( $photo ) . '" alt="' . esc_attr( $i['alt'] ) . '" loading="lazy">' : '' ) . '</div></div>',
	);

	$cards = '';
	foreach ( $d['levels'] as $l ) {
		$facts = '';
		foreach ( $l['facts'] as $f ) {
			$facts .= '<li>' . ezh_i( $f[0] ) . '<span>' . esc_html( $f[1] ) . '</span></li>';
		}
		$badge  = ! empty( $acc[ $l['badge'] ] ) ? '<img class="ezcc-level__badge" src="' . esc_url( $acc[ $l['badge'] ] ) . '" alt="" loading="lazy">' : '';
		$cards .= '<article class="ezcc-level"><div class="ezcc-level__top"><span class="ezcc-tag">' . esc_html( $l['tag'] ) . '</span>' . $badge . '</div>'
			. '<h3>' . esc_html( $l['title'] ) . '</h3><p class="ezcc-level__lead">' . esc_html( $l['lead'] ) . '</p><ul class="ezcc-facts">' . $facts . '</ul>'
			. '<p class="ezcc-entry"><b>Entry requirements</b>' . esc_html( $l['entry'] ) . '</p>'
			. '<a class="ez37-btn" href="' . esc_url( ezh_url( $l['slug'] ) ) . '">' . esc_html( $l['button'] ) . '</a></article>';
	}
	$out[] = array( 'ezcc-levels', '<div class="ezh-wrap"><p class="ezhr-eyebrow">Choose your level</p><h2 class="ezs-h2">' . $d['levels_title'] . '</h2><div class="ezcc-levels__grid">' . $cards . '</div></div>' );

	$who = '';
	foreach ( $d['who'] as $w ) {
		$who .= '<div class="ezcc-who__card"><span class="ezcc-who__tag">' . esc_html( $w[3] ) . '</span><h3>' . esc_html( $w[1] ) . '</h3><p>' . esc_html( $w[2] ) . '</p></div>';
	}
	$out[] = array( 'ezcc-who', '<div class="ezh-wrap"><h2 class="ezs-h2">' . $d['who_title'] . '</h2><p class="ezcc-who__lead">' . esc_html( $d['who_lead'] ) . '</p><div class="ezcc-who__grid">' . $who . '</div></div>' );

	$out[] = array(
		'ezhr-cta ezcc-cta',
		'<div class="ezh-wrap"><div class="ezhr-cta__in"><p><b>' . esc_html( $d['cta'] ) . '</b> Schedule a call with our team and we will help you choose.</p><a class="ez37-btn-outline" href="' . esc_url( ezh_calendly_url() ) . '" target="_blank" rel="noopener">Book a Consultation</a></div></div>',
	);
	return $out;
}
