<?php
/**
 * Coaching Skills for Managers and Leaders: programme write-up (category page) and two further case studies
 * (financial services group, FMCG company). Wording from the client's document "Case Study: Coaching Skills for
 * Managers and Leaders". Shared by cases-local.php and cases-editable-local.php.
 *
 * impact: lead, chart { title, subtitle, caption, focus [label, note, before, after], rows [[label, before, after], ...] },
 *         recommend, panels_title, panels [ { label?, value, text, sub? } ... ].  Scores are percentages.
 */
$ez37_cs_category = 'cases-coaching-skills';

$ez37_cs_about = array(
	'title'    => 'About the <span class="ez37-hl">Course</span>',
	'lead'     => 'Leaders and managers talk to their teams every day. This course gives them the skills and techniques to make those conversations thought-provoking, so that team members think for themselves, take ownership and perform.',
	'list_in'  => 'What participants will learn:',
	'list'     => array(
		'How to hold day-to-day coaching conversations with team members',
		'Techniques that prompt people to think and find their own answers',
		'A variety of coaching models and frameworks to use at work',
		/* Previous first five items, kept so they can be restored if the direction changes again:
		'distinguish coaching from mentoring, counselling and consulting, and know when each fits',
		'shift behaviour from giving answers to drawing out their team&rsquo;s own thinking',
		'bring a coaching mindset that supports team empowerment and psychological safety',
		'listen, question and give feedback in ways that build ownership and accountability',
		'guide structured coaching conversations from goal to agreed action',
		*/
		'adapt their approach to different personalities and generations',
		'identify personal and organisational roadblocks to coaching, and plan how to overcome them',
	),
	'who_label' => 'Who it&rsquo;s for',
	'who'       => 'senior leaders, middle managers and new people managers.',
);

$ez37_cs_cases = array(
	'case-coaching-skills-financial-services' => array(
		'category' => 'cases-coaching-skills',
		'title'    => 'A Financial Services Group',
		'tagline'  => 'Senior leaders shifted from advising to coaching: the Advice Trap score fell from 76% to 49%',
		'img'      => 'case-coaching-skills-hd',
		'summary'  => 'Senior leaders at a financial services group made measurable shifts from directing to coaching. Their teams now have leaders who ask before they tell: average coaching skill scores rose from 62&ndash;76% to 87&ndash;92%, and the habit of giving unsolicited advice fell sharply.',
		'need'     => array(
			'The group&rsquo;s senior leaders were stepping up into broader roles, from leading one team to leading several teams and the leaders within them. The new roles asked more of them: strategic thinking, influence across teams, collaboration across divisions and clear communication.',
			'The group&rsquo;s aim was to support these leaders to transition from managing tasks to developing other leaders through coaching. Our baseline assessment confirmed the gap. Scores on feedback, questioning and structured coaching conversations sat between 63% and 71%, and the leaders showed a strong pull towards giving advice rather than drawing out their team&rsquo;s thinking.',
		),
		'action'   => array(
			'The programme followed a three-stage journey:',
			'<ol><li><strong>Foundation.</strong> Self-awareness, the demands of the leadership transition, and coaching as a leadership tool.</li><li><strong>Coaching skills and leadership style.</strong> Understanding each leader&rsquo;s own style and adapting it to influence others, and building core coaching skills through hands-on practice.</li><li><strong>Embedding the change.</strong> Leading across generations, structured coaching conversations, and a personal leadership action plan for each leader.</li></ol>',
			'ICF-credentialed coaches facilitated the programme, tailoring it to the development needs of the group&rsquo;s leaders.',
		),
		'impact'   => array(
			'lead'      => 'Leaders began shifting from advising to coaching. The Advice Trap score, which measures the pull to give unsolicited advice instead of coaching, fell from 76% to 49%. Leaders became far less likely to jump in with answers, and far more likely to draw out their team&rsquo;s thinking.',
			'chart'     => array(
				'title'    => 'Leaders began shifting from advising to coaching, and every skill rose',
				'subtitle' => 'Senior leaders, financial services group: average assessment score (%)',
				'caption'  => 'Group average assessment scores (%), before and after the programme',
				'focus'    => array( 'Advice Trap', 'lower is better', 76, 49 ),
				'rows'     => array(
					array( 'Structured coaching conversations', 63, 91 ),
					array( 'Understanding behavioural styles', 62, 87 ),
					array( 'Feedback', 69, 91 ),
					array( 'Questioning', 71, 91 ),
					array( 'Knowledge of coaching', 71, 89 ),
					array( 'Communication', 74, 92 ),
					array( 'Listening', 75, 91 ),
					array( 'Personality in leadership', 76, 92 ),
				),
			),
			'recommend'    => 'Every participant would recommend it. All 12 leaders who completed the evaluation scored 9 or 10 when asked how likely they were to recommend the programme.',
			'panels_title' => 'Participant evaluation at the end of the programme',
			'panels'       => array(
				array( 'label' => 'Net Promoter Score', 'value' => '+100', 'text' => 'the highest score possible', 'sub' => '12 of 12 scored 9 or 10 when asked if they would recommend it' ),
				array( 'label' => 'Overall rating', 'value' => '100%', 'text' => 'rated the programme 9 or 10 out of 10' ),
				array( 'label' => 'Job performance', 'value' => '92%', 'text' => 'strongly agreed it will directly improve their job performance' ),
			),
		),
	),
	'case-coaching-skills-fmcg' => array(
		'category' => 'cases-coaching-skills',
		'title'    => 'An FMCG Company',
		'tagline'  => 'Leaders and managers moved from telling to coaching: the Advice Trap score fell from 66% to 50%',
		'img'      => 'case-team-coaching-hd',
		'photo'    => 'case-csm-fmcg', // this case's own photo (tile, story image and page banner)
		'summary'  => 'Leaders and managers at a fast-moving consumer goods (FMCG) company made measurable shifts from directing to coaching. Their teams now have leaders who ask before they tell: average coaching skill scores rose from 57&ndash;67% to 81&ndash;91%, and the habit of giving unsolicited advice fell.',
		'need'     => array(
			'The company&rsquo;s aim was to support its leaders and managers to get more from their teams by coaching rather than telling, and to build a culture of continuous learning and growth.',
			'Our baseline assessment showed where to focus. Scores sat between 57% and 67%, with the lowest on structured coaching conversations and knowledge of coaching. Leaders also showed a pull towards giving advice rather than drawing out their team&rsquo;s thinking.',
		),
		'action'   => array(
			'The programme followed a two-stage journey:',
			'<ol><li><strong>Foundation.</strong> The shift from directing to coaching, and being fully present in conversations with team members.</li><li><strong>Coaching in daily practice.</strong> Listening, constructive feedback and structured coaching conversations, built through hands-on practice on real situations from leaders&rsquo; own teams.</li></ol>',
			'ICF-credentialed coaches facilitated the programme, tailoring it to the development needs of the company&rsquo;s leaders.',
		),
		'impact'   => array(
			'lead'      => 'Leaders began shifting from advising to coaching. The Advice Trap score, which measures the pull to give unsolicited advice instead of coaching, fell from 66% to 50%. The biggest gain was in structured coaching conversations, up from 57% to 91%.',
			'chart'     => array(
				'title'    => 'Leaders began shifting from advising to coaching, and every skill rose',
				'subtitle' => 'Leaders and managers, FMCG company: average assessment score (%)',
				'caption'  => 'Group average assessment scores (%), before and after the programme',
				'focus'    => array( 'Advice Trap', 'lower is better', 66, 50 ),
				'rows'     => array(
					array( 'Structured coaching conversations', 57, 91 ),
					array( 'Knowledge of coaching', 58, 83 ),
					array( 'Personality in leadership', 63, 86 ),
					array( 'Listening', 67, 88 ),
					array( 'Feedback', 64, 84 ),
					array( 'Communication', 65, 83 ),
					array( 'Questioning', 63, 81 ),
				),
			),
			'recommend'    => 'Every participant would recommend it. All 8 leaders who completed the evaluation scored 9 or 10 when asked how likely they were to recommend the programme.',
			'panels_title' => 'Participant evaluation at the end of the programme',
			'panels'       => array(
				array( 'label' => 'Net Promoter Score', 'value' => '+100', 'text' => 'the highest score possible', 'sub' => '8 of 8 scored 9 or 10 when asked if they would recommend it' ),
				array( 'label' => 'Job performance', 'value' => '100%', 'text' => 'strongly agreed it will directly improve their job performance' ),
				array( 'label' => 'Programme objectives', 'value' => '100%', 'text' => 'strongly agreed the programme met its objectives' ),
			),
		),
	),
);
