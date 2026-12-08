<?php
/**
 * Group Coaching: category write-up and two case studies (manufacturing, financial services).
 * Wording from the client's document "Case Study: Group Coaching" (v9). Shared by cases-local.php and cases-editable-local.php.
 *
 * Case keys beyond the usual: 'journey' => [ 'roles' => [title, sub, cols[[heading, items[]]]] (optional),
 * 'journey' => [heading html, steps[[title, text]], note] ]. impact['after'] holds blocks that follow the score panels.
 * Scores are percentages. Images are the existing case study photos (no group coaching photo supplied yet).
 */
$ez37_gc_category = 'cases-group-coaching';

$ez37_gc_title = 'Group Coaching';
$ez37_gc_lead  = 'How group coaching has helped organisations build leadership, connection and accountability across teams and functions.';

$ez37_gc_about = array(
	'title'     => 'About <span class="ez37-hl">Group Coaching</span>',
	'lead'      => 'Group coaching is a facilitated process that draws on the experience and knowledge of a group of participants. They work on a common theme, while each pursues their own performance goals.',
	'list_in'   => 'The benefits for your organisation:',
	'list'      => array(
		'a stronger culture of accountability across teams and functions',
		'visible shifts in behaviour, anchored in personal action plans',
		'participants who think more broadly and solve problems for themselves',
		'participants who are clear on their goals and the steps to reach them',
		'greater engagement and productivity, contributing to business performance',
	),
	'who_label' => 'Who it&rsquo;s for',
	'who'       => 'leaders, managers and high-potential talent, including those working on a shared development theme such as a women&rsquo;s leadership or emerging leaders programme.',
	'principles' => array(
		array( 'Many functions, one room', 'Participants come from across the business, for example commercial, procurement, legal, finance and engineering, and learn from each other&rsquo;s perspectives on shared challenges.' ),
		array( 'Built around a theme', 'Each programme centres on a theme agreed with the organisation, such as personal branding or leading through change, while each participant works towards their own goals.' ),
		array( 'Groundwork before coaching begins', 'We take time to prepare participants, so everyone understands how group coaching works, what to expect and how to get the most from it before the first session.' ),
		array( 'A safe space to learn', 'Our coaches create psychological safety, so participants can be open and vulnerable as they learn, unlearn and relearn together. Participants agree that sessions are not recorded, and the ICF Code of Ethics guides every session.' ),
	),
);

$ez37_gc_cases = array(
	'case-group-coaching-manufacturing' => array(
		'category' => 'cases-group-coaching',
		'title'    => 'A Building Materials Manufacturer',
		'tagline'  => 'Group coaching for commercial managers: every leadership competency improved and every participant rated the programme very good or excellent',
		'img'      => 'case-team-coaching-hd',
		'summary'  => 'A building materials manufacturer sponsored group coaching for managers in its commercial team, to strengthen their leadership and the results they deliver. By the end of the programme, every leadership competency measured had improved, with the biggest gains in building connections with team members and peers, and in setting achievable goals.',
		'need'     => array(
			'The company&rsquo;s aim was to support its commercial managers to create a supportive and engaging work environment: one where managers prioritise employee development, communicate openly and encourage a healthy work-life balance.',
			'Before the programme, participants assessed themselves across 14 leadership competencies, giving a clear baseline to measure progress. To keep every group small enough for each participant to contribute fully, the 18 managers were split into two cohorts.',
		),
		'action'   => array(),
		'journey'  => array(
			'journey' => array(
				'Programme <span class="ez37-hl">Journey and Approach</span>',
				array(
					array( 'Prepare', 'A self-insight profile and preparatory resources before coaching begins' ),
					array( 'Coach', 'Self-awareness, emotional intelligence, inspiring trust and building teams' ),
					array( 'Act', 'Peer groups between sessions and action plans agreed with each line manager' ),
				),
				'ICF-credentialed coaches facilitated the programme.',
			),
		),
		'impact'   => array(
			'lead'         => '<strong>Every competency improved.</strong> Managers started from a strong base, so the gains were steady rather than dramatic. The largest were in building connections with team members and peers, and in setting achievable goals, both up 7 points.',
			'chart'        => array(
				'title'    => 'Every leadership competency improved',
				'subtitle' => 'Commercial managers, building materials manufacturer: average self-assessment score (%)',
				'caption'  => 'Group average self-assessment scores (%), before and after the programme',
				'rows'     => array(
					array( 'Building connections with team and peers', 84, 91 ),
					array( 'Setting achievable goals', 86, 93 ),
					array( 'Giving constructive feedback', 84, 90 ),
					array( 'Encouraging strategic thinking', 81, 87 ),
					array( 'Understanding colleagues&rsquo; perspectives', 78, 83 ),
					array( 'Receiving constructive feedback', 88, 93 ),
					array( 'Creating trust and psychological safety', 86, 90 ),
					array( 'Accountability for direct reports&rsquo; growth', 89, 93 ),
					array( 'Setting goals for the team', 86, 90 ),
					array( 'Assessing own strengths and impact', 84, 87 ),
					array( 'Calmness under pressure', 83, 86 ),
					array( 'Openness to self-reflection and feedback', 90, 93 ),
					array( 'Understanding direct reports&rsquo; challenges', 83, 84 ),
					array( 'Transparent, open communication', 89, 90 ),
				),
			),
			'recommend'    => '<strong>Every participant who completed the evaluation rated the programme very good or excellent.</strong>',
			'panels_title' => 'Participant evaluation at the end of the programme',
			'panels'       => array(
				array( 'label' => 'Overall evaluation', 'value' => '100%', 'text' => 'rated the programme very good or excellent' ),
				array( 'value' => '71%', 'text' => 'gave the highest rating, excellent' ),
			),
			'after'        => array(
				array( 'title' => 'Development continued after the programme', 'p' => 'Each participant received a personal action plan to complete with their line manager, keeping the learning connected to their day-to-day role.' ),
			),
		),
	),
	'case-group-coaching-financial-services' => array(
		'category' => 'cases-group-coaching',
		'title'    => 'A Leading Financial Institution',
		'tagline'  => 'Group coaching for women managers: a defined personal brand, practical networking strategies and commitments turned into action',
		'img'      => 'case-pccp-hd',
		'summary'  => 'A leading financial institution sponsored group coaching for its women managers, as part of its women&rsquo;s leadership development programme. By the end of the programme, participants had defined their personal brand, built practical networking strategies and begun acting on their commitments.',
		'need'     => array(
			'The institution&rsquo;s aim was to support its women managers to raise their visibility as leaders and to build the relationships that open doors to career growth. A shared goal was to build their profile and influence beyond their own departments.',
			'Participants came from across the bank, from roles that seldom work side by side. Relationship managers worked alongside risk analysts, product managers, compliance officers, HR partners and finance leads. This gave each participant the chance to build their brand and network with colleagues outside their usual circle, and to see the bank through each other&rsquo;s eyes.',
			'To keep every group small enough for each participant to contribute fully, the programme ran in two cohorts of around 17.',
		),
		'action'   => array(),
		'journey'  => array(
			'roles'   => array(
				'Participants drawn from across the bank',
				'21 roles represented, from 4 business areas',
				array(
					array( 'Customers & Partners', array( 'Relationship management', 'Customer experience', 'Complaint resolution', 'Trade & partnerships', 'Government banking' ) ),
					array( 'Risk & Control', array( 'Quality assurance', 'Transaction monitoring', 'Liquidity & rate risk', 'Retail credit', 'Retail remedial', 'Compliance', 'Law enforcement liaison' ) ),
					array( 'Product & Digital', array( 'Investment products', 'Insurance products', 'User experience', 'Process analysis' ) ),
					array( 'People & Finance', array( 'Talent & experience', 'HR partnering', 'Diversity & inclusion', 'Finance', 'E&S research' ) ),
				),
			),
			'journey' => array(
				'Programme <span class="ez37-hl">Journey and Approach</span>',
				array(
					array( 'Prepare', 'Participants learn how group coaching works and agree how the group will work together' ),
					array( 'Coach', 'Thematic group coaching on personal branding and networking skills' ),
					array( 'Act', 'Personal action plans and peer accountability groups that continue afterwards' ),
				),
				'ICF-credentialed coaches facilitated the programme.',
			),
		),
		'impact'   => array(
			'lead'         => '<strong>Participants rated every session highly.</strong> Across both themes and both cohorts, every rating was 8 out of 10 or above.',
			'panels_title' => 'Participant ratings at the end of each session, both cohorts',
			'panels'       => array(
				array( 'label' => 'Every session rating', 'value' => '100%', 'text' => 'of ratings were 8 out of 10 or above, across both themes and both cohorts' ),
				array( 'value' => '85%', 'text' => 'rated their session 9 or 10 out of 10' ),
				array( 'value' => '51%', 'text' => 'gave a perfect 10 out of 10' ),
			),
			'after'        => array(
				array(
					'commitments' => array(
						'title' => 'Commitments turned into action',
						'lead'  => 'Participants completed personal action plans with clear commitments for each theme.',
						'cards' => array(
							array( 'Personal branding commitments', array( 'Write and refine a personal mission statement', 'Use it in daily decisions and conversations', 'Update LinkedIn, CV and professional bio' ) ),
							array( 'Networking commitments', array( 'Set aside time each week for outreach', 'Join professional forums and internal networks', 'Stay active in peer accountability groups' ) ),
						),
					),
				),
				array(
					'quotes' => array(
						'label' => 'What participants said',
						'items' => array(
							array( 'The practicality of the programme and real-life examples made it highly engaging.', 'Participant, networking skills' ),
							array( 'I commit to actively building my personal brand beyond my department, and I have updated my LinkedIn profile to reflect my professional strengths.', 'Participant, personal branding' ),
						),
					),
				),
			),
		),
	),
);
