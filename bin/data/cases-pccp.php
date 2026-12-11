<?php
/**
 * PCCP: "About the programme" for the category page, plus a second case study (telecommunications infrastructure).
 * Wording from the client's document "Case Study: ICF Level 1 Professional Coach Certification Programme".
 * Shared by cases-local.php and cases-editable-local.php. Same data shape as bin/data/cases-group.php.
 * The chart uses 'dp' => 1: scores out of 10 with one decimal (axis hugs the data instead of the usual percentage axis).
 * The photo is the existing PCCP case study photo (no photo supplied for this client).
 */
$ez37_pp_about = array(
	'lead'      => 'The ICF Level 1 Professional Coach Certification Programme is an International Coaching Federation (ICF) accredited programme that develops leaders into certified coaches. It combines live learning, supervised practice and mentor coaching, and participants are assessed against the ICF standard before they qualify. Run exclusively for one organisation, the programme creates an internal coaching faculty: a group of trusted leaders who can coach colleagues, support emerging talent and bring a coaching approach to everyday leadership.',
	'list_in'   => 'The benefits for your organisation:',
	'list'      => array(
		'certified internal coaches, working to an internationally recognised standard',
		'less reliance on external coaches, with the cost savings that follow',
		'faster development of successors and high-potential talent',
		'leaders who coach their people through challenges, rather than solving every problem for them',
		'a coaching culture that grows from within',
	),
	'who_label' => 'Who it&rsquo;s for',
	'who'       => 'leaders and managers chosen to become internal coaches, and organisations building a coaching culture or a structured succession pipeline.',
);

$ez37_pp_cases = array(
	'case-pccp-telecoms' => array(
		'category' => 'cases-pccp',
		'title'    => 'A Telecommunications Infrastructure Company',
		'tagline'  => 'A bespoke ICF Level 1 programme built an internal faculty of more than 25 certified coaches',
		'img'      => 'case-pccp-hd',
		'photo'    => 'case-pccp-telecoms-hd', // this case's own photo; 'img' stays the category banner photo
		'summary'  => 'A telecommunications infrastructure company commissioned a bespoke ICF Level 1 programme, run exclusively for its leaders, to build its own internal coaching faculty. More than 25 leaders graduated as certified coaches, their coaching competency rose in seven of the eight ICF Core Competencies, and participants gave the programme a Net Promoter Score of +85.',
		'need'     => array(
			'The company&rsquo;s aim was to develop managers who could coach their people through ambiguity, delivery pressure and stakeholder tension. It wanted faster development of successors who were ready now or soon, less reliance on external coaches, and a shift in culture from solving problems for people to coaching people to solve them.',
			'A baseline self-assessment against the ICF Core Competencies averaged 8.1 out of 10, with the lowest scores in agreeing what a coaching conversation should achieve and in facilitating the coachee&rsquo;s growth.',
		),
		'action'   => array(),
		'journey'  => array(
			'journey' => array(
				'Programme <span class="ez37-hl">Journey and Approach</span>',
				array(
					array( 'Agree goals', 'Business needs, impact measures and new behaviours agreed with the organisation' ),
					array( 'Learn & practise', 'Live learning, peer practice and mentor coaching to the ICF standard' ),
					array( 'Certify & embed', 'Assessed certification, action plans and an internal faculty supported by our platform' ),
				),
				'Every element of the programme was designed around the goals agreed at the outset, so its impact could be judged against what the business needed. An international faculty of ICF-credentialed PCC and MCC coaches facilitated the programme and provided mentor coaching.',
			),
		),
		'impact'   => array(
			'lead'         => 'More than 25 certified internal coaches: the company now has its own internal faculty of certified coaches. Competency rose where it was needed most. The biggest gains came in the two skills rated lowest at the start: agreeing what a coaching conversation should achieve (up 1.3 points) and facilitating the coachee&rsquo;s growth (up 1.1). Before the programme, four participants averaged below 7 out of 10; afterwards, none did.',
			'chart'        => array(
				'dp'       => 1,
				'title'    => 'Coaching competency rose in 7 of the 8 ICF Core Competencies',
				'subtitle' => 'Telecommunications infrastructure leaders: average self-assessment score out of 10',
				'caption'  => 'Group average self-assessment scores against the ICF Core Competencies, before and after the programme',
				'rows'     => array(
					array( 'Establishes coaching agreements', 7.5, 8.8 ),
					array( 'Facilitates client growth', 7.4, 8.5 ),
					array( 'Progress and accountability', 7.8, 8.5 ),
					array( 'Evokes awareness', 7.7, 8.3 ),
					array( 'Listens actively', 8.1, 8.6 ),
					array( 'Demonstrates ethical practice', 9.0, 9.5 ),
					array( 'Cultivates trust and safety', 8.7, 9.1 ),
					array( 'Embodies a coaching mindset', 8.7, 8.6 ),
				),
			),
			'recommend'    => 'Coaching mindset held steady. Once participants learn what a coaching mindset truly involves, they tend to rate themselves more strictly.',
			'panels_title' => 'An outstanding participant experience: 90% of graduates completed the evaluation, and none scored the programme below 7 out of 10 when asked how likely they were to recommend it',
			'panels'       => array(
				array( 'label' => 'Net Promoter Score', 'value' => '+85', 'text' => '85% were promoters, with no detractors' ),
				array( 'value' => '9.4', 'text' => 'out of 10 for overall satisfaction' ),
				array( 'value' => '8.9', 'text' => 'out of 10 for impact on performance and development conversations' ),
			),
			'after'        => array(
				array( 'title' => 'Coaching is already taking root', 'p' => 'Graduates are coaching assigned colleagues and running group coaching for their teams, and colleagues are asking to be coached.' ),
				array(
					'quotes' => array(
						'label' => 'What participants said',
						'items' => array(
							array( 'I am now asking questions to my team to encourage them to apply themselves instead of giving instructions as I typically used to do.', 'Participant' ),
							array( 'My direct reports have coaches attached to them and I can see the impact in their confidence to take on new assignments.', 'Participant' ),
						),
					),
				),
			),
		),
	),
);
