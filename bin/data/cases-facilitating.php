<?php
/**
 * Facilitating Learning: Online & In-Person: category and one case study (a national financial regulator).
 * Wording from the client's case study sheet. Shared by cases-local.php and cases-editable-local.php.
 * Same data shape as bin/data/cases-group.php. 'cta' (optional) replaces the closing call to action: [ heading html, line ].
 * The photo is an existing case study photo (no facilitation photo supplied yet).
 */
$ez37_fl_category = 'cases-facilitating-learning';
$ez37_fl_title    = 'Facilitating Learning';
$ez37_fl_lead     = 'How our Facilitating Learning programme has helped organisations build in-house trainers who design and deliver learning that people remember and use.';

$ez37_fl_cases = array(
	'case-facilitating-learning-regulator' => array(
		'category' => 'cases-facilitating-learning',
		'title'    => 'A Leading National Financial Regulator',
		'tagline'  => 'How a national financial regulator built an in-house bench of confident trainers',
		'img'      => 'case-team-coaching-hd',
		'hero'     => 'case-fl-regulator', // page banner uses the same photo as the story image
		'photo'    => 'case-fl-regulator', // this case's photo (tile, story image and page banner)
		'summary'  => '',
		'need'     => array(
			'A leading national financial regulator, whose Academy and other departments develop and deliver learning for staff, wanted them to design and deliver training that people actually remember and use.',
			'The brief was to equip 20 staff members to:',
			'<ul><li>Design and facilitate impactful training sessions</li><li>Build facilitation skills that respond to participants&rsquo; unique needs</li><li>Gain the competencies to enrich learning interaction</li><li>Optimise training processes to improve return on investment</li><li>Work toward becoming IFC-LPI Certified Trainers</li></ul>',
		),
		'action'   => array(
			'EZ37 Solutions delivered our <strong>Facilitating Learning: Online &amp; In-Person</strong> programme to 20 staff in January 2024. The programme, based on the IFC-LPI curriculum, combined practical learning with practice:',
			'<ul><li>Foundations of Learning</li><li>Online Delivery</li><li>Performance Standards</li><li>Learning by Doing</li></ul>',
		),
		'impact'   => array(
			'tint'         => true,
			'lead'         => '<strong>All 20 participants completed successfully.</strong> Participants finished with practical techniques and the IFC-LPI standard for trainer performance, while the client gained a stronger internal facilitation capability.',
			'panels_title' => 'Programme results',
			'panels'       => array(
				array( 'label' => 'Staff trained', 'value' => '20', 'text' => 'staff from the Academy and other departments took part' ),
				array( 'label' => 'Completion', 'value' => '100%', 'text' => 'of participants completed the programme' ),
			),
			'after'        => array(
				array(
					'quotes' => array(
						'compact' => true,
						'label' => 'Participant feedback',
						'items' => array(
							array( 'Coach Adaora is a very skilled and capable trainer, she gives attention to little details, helps you to realize your potential, and guides you whenever and wherever necessary. I have learned a lot and hope to use this knowledge in the workplace and in life.', 'Participant' ),
						),
					),
				),
			),
		),
		'cta'      => array( 'Want Your Trainers And Team Leaders <span class="ez37-hl">To Facilitate With Confidence?</span>', 'Book a free consultation and we will map the programme to your team&rsquo;s needs.' ),
	),
);
