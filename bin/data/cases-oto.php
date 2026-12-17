<?php
/**
 * One-to-One Coaching: "About" for the category page plus a second case study (executive leaders across sectors).
 * Wording from the client's document "Case Study: One-to-One Executive Coaching".
 * Shared by cases-local.php and cases-editable-local.php. Same data shape as bin/data/cases-group.php, plus:
 *   'sections' => [ ... ]  sections between the story and the impact (see bin/lib/ezo-lib.php);
 *   impact['after'] may hold [ 'shifts' => [ [from, to], ... ] ] (see ezg_html_blocks in bin/lib/ezm-lib.php).
 * The client's pictures (journey, themes, success, scores, shifts) are rebuilt as page components so they use our colours and stay editable.
 * 'photo' (optional) is this case's own photo; the category page banner keeps using 'img'.
 */
$ez37_oto_about = array(
	'title'     => 'About <span class="ez37-hl">One-to-One Coaching</span>',
	'lead'      => 'One-to-one executive coaching is a confidential partnership between a leader and an experienced professional coach. Every leader we coach is unique, so each engagement is shaped around their goals, agreed in partnership with their organisation, and supports them to grow in the areas that matter most for their role and the business.',
	'list_in'   => 'The benefits for your organisation:',
	'list'      => array(
		'leaders with greater self-awareness, confidence and clarity of direction in their roles',
		'a structured yet agile process: goals agreed with the organisation at the outset and refined as business needs evolve',
		'progress you can see, through mid-point and end-of-engagement reviews',
		'successors and high-potential leaders prepared for bigger roles',
	),
	'who_label' => 'Who it&rsquo;s for',
	'who'       => 'senior executives, newly promoted leaders, high-potential talent, and leaders taking on a bigger role or leading through change.',
);

$ez37_oto_cases = array(
	'case-one-to-one-executive' => array(
		'category' => 'cases-one-to-one-coaching',
		'title'    => 'Executive Leaders Across Sectors',
		'tagline'  => 'Patterns and results across our one-to-one engagements: leaders with greater clarity, confidence and impact',
		'img'      => 'case-one-to-one-hd',
		'photo'    => 'case-one-to-one-executive-hd', // this case's own photo; 'img' stays the category banner photo
		'summary'  => 'One-to-one executive coaching is a confidential partnership between a leader and an experienced professional coach. To honour that confidentiality, this case study draws on the patterns and results across our one-to-one engagements, rather than any individual&rsquo;s story.',
		'need'     => array(
			'We coach leaders at every stage of their leadership journey and across sectors: from professionals stepping into their first leadership role, to senior leaders preparing for greater responsibility, to executives and board members shaping the direction of their organisations.',
			'Each leader&rsquo;s coaching goals are agreed with their sponsor and line manager, so coaching serves both the individual and the organisation.',
		),
		'action'   => array(
			'Leaders work in highly demanding environments, and their priorities can shift during an engagement. Our approach gives every engagement a clear structure, with the flexibility to respond as business needs change.',
			'We work in close partnership with the leader and their organisation throughout, so goals stay relevant and progress is visible at every stage.',
		),
		'sections' => array(
			array(
				'title'   => 'Every Leader&rsquo;s <span class="ez37-hl">Journey</span>',
				'tint'    => true, // tinted band so this section stands apart from the white sections around it
				'lead'    => array( 'The great stories follow a familiar path, which the mythologist Joseph Campbell called the hero&rsquo;s journey: a call to grow, a guide, real trials, a turning point, and a return, changed, to share what was learned. One-to-one coaching follows the same arc. The leader is the hero of their story; our coach is the guide who walks alongside them.' ),
				'kind'    => 'steps',
				'data'    => array(
					array( 'The call', 'Partnership and discovery', 'Objectives, scope and success measures agreed with the sponsor' ),
					array( 'Meeting the guide', 'Insight and coach selection', 'Assessments set a baseline; the leader chooses a coach through chemistry sessions' ),
					array( 'The trials', 'Coaching engagement', 'Real leadership challenges, worked through to an agreed plan as needs evolve' ),
					array( 'The turning point', 'Mid-point review', 'Leader, sponsor and coach review progress and realign priorities' ),
					array( 'The return', 'Impact and sustainability', 'Growth carried back to the team, shown in an impact report and a follow-up review' ),
				),
				'callout' => array( 'Confidential and ethical by design', 'Our coaches abide by the International Coaching Federation (ICF) Code of Ethics, which places confidentiality at the heart of every coaching relationship. Sponsors receive clear updates on progress against the agreed goals at the mid-point and end of each engagement, while what a leader shares in coaching stays between them and their coach.' ),
			),
			array(
				'title' => 'What Leaders <span class="ez37-hl">Work On</span>',
				'lead'  => array( 'While every engagement is unique, certain themes come up often. These are examples from our one-to-one engagements:' ),
				'kind'  => 'bars',
				'data'  => array(
					'title' => 'Examples of what leaders work on in coaching',
					'sub'   => 'Share of engagements in which each theme was a coaching goal',
					'rows'  => array(
						array( 'Self-awareness and emotional intelligence', 67 ),
						array( 'Communication and stakeholder influence', 67 ),
						array( 'Building high-performing teams', 67 ),
						array( 'Executive presence and visibility', 50 ),
						array( 'Decisive, courageous leadership', 33 ),
						array( 'Readiness for bigger roles', 33 ),
						array( 'Strategic thinking and adaptability', 17 ),
						array( 'Personal effectiveness and focus', 17 ),
					),
				),
			),
			array(
				'title' => 'How We Measure <span class="ez37-hl">Success</span>',
				'lead'  => array( 'We believe in evidence-based impact. Success is measured against the goals agreed at the start of each engagement, across five dimensions, so the organisation gets a clear answer to the question: did it work?' ),
				'tint'  => true,
				'kind'  => 'dims',
				'data'  => array(
					'cards'  => array(
						array( 'Competency growth', 'Seen through others&rsquo; eyes' ),
						array( 'Behavioural change', 'Observable shifts in how they lead' ),
						array( 'Stakeholder perception', 'Are sponsors seeing the change?' ),
						array( 'Goal achievement', 'Progress on the agreed goals' ),
						array( 'Business impact', 'Tangible outcomes for the business' ),
					),
					'points' => array( 'Baseline', 'Mid-point', 'End of coaching', 'Follow-up' ),
				),
			),
		),
		'impact'   => array(
			'lead'         => '<strong>Leaders rated their progress highly.</strong> At the end of coaching, every goal was rated 8 out of 10 or higher, and every leader asked how likely they were to recommend coaching to others gave it 10 out of 10.',
			'panels_title' => 'End-of-engagement evaluations',
			'panels'       => array(
				array( 'label' => 'Progress on coaching goals', 'value' => '9.0', 'text' => 'out of 10, the average rating leaders gave their progress at the end of coaching' ),
				array( 'value' => '100%', 'text' => 'of coaching goals rated 8 out of 10 or higher' ),
				array( 'value' => '10/10', 'text' => 'likelihood to recommend coaching to others' ),
			),
			'after'        => array(
				array( 'title' => 'The transformation', 'p' => 'By the end of coaching, leaders described clear changes in how they lead. Examples include:' ),
				array(
					'shifts' => array(
						array( 'Reactive and task-focused', 'Proactive, strategic, people-centred' ),
						array( 'Seeking permission', 'Speaking with conviction' ),
						array( 'Driving tactical execution', 'Leading with intention and empathy' ),
						array( 'Doing it all themselves', 'Delegating with trust' ),
					),
				),
				array( 'title' => 'The return', 'p' => 'Leaders bring what they have learned back to their teams and organisations. Several asked for coaching to be extended to colleagues, and some are now training to become coaches themselves.' ),
			),
			'aside'        => array(
						'label' => 'What leaders said',
						'items' => array(
							array( 'Listen to understand, lead with empathy and trust the process.', 'Leader', 'One-to-one coaching' ),
							array( 'The most significant shift in my leadership approach has been my transition from a predominantly reactive and task-focused style to a more proactive, strategic, and people-centred approach.', 'Leader', 'One-to-one coaching' ),
							array( 'The solutions were within me.', 'Leader', 'One-to-one coaching' ),
							array( 'Coaching is a way to deeply connect with people; it is about emotional intelligence in practice.', 'Leader', 'One-to-one coaching' ),
							array( 'This insight has influenced me to be more intentional in how I communicate, listen more actively, and involve others in decision-making.', 'Leader', 'One-to-one coaching' ),
							array( 'Having a dedicated, objective and deeply empathetic thought partner provided a safe space for honest reflection and profound personal growth.', 'Leader', 'One-to-one coaching' ),
						),
					),
		),
		'cta'      => array( 'Ready To Develop <span class="ez37-hl">Your Leaders?</span>', 'Book a free consultation and we will shape a one-to-one coaching engagement around your leaders and your business.' ),
	),
);
