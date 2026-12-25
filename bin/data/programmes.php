<?php
/**
 * Programme definitions and the small HTML helpers they use, shared by bin/programme-local.php (normal pages)
 * and bin/programmes-editable-local.php (editable pages). Add a programme here (and its offering in ez37-payments/config/offerings.php).
 * LOCAL DEVELOPMENT ONLY: required from those scripts, which share this scope.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---- Small HTML helpers ---------------------------------------------------------------------- */
$ul = static function ( array $items ): string {
	return '<ul>' . implode( '', array_map( static fn( $i ) => '<li>' . $i . '</li>', $items ) ) . '</ul>';
};
$ps = static function ( array $paras ): string {
	return implode( '', array_map( static fn( $t ) => '<p>' . $t . '</p>', $paras ) );
};
/* Library check lists (ezx-list) for bullet lists inside tab cards; numbered lists stay numbered. */
$checks = static function ( string $html ): string {
	return (string) preg_replace_callback(
		'#<ul>(.*?)</ul>#s',
		static fn( $m ) => '<ul class="ezx-list">' . preg_replace( '#<li>(.*?)</li>#s', '<li>' . ezh_i( 'check' ) . '<span class="ezx-list__t">$1</span></li>', $m[1] ) . '</ul>',
		$html
	);
};
/* Underline tabs from the component library (ez37-tabs--line; behaviour from design/ez37-components.js). */
$tabs_html = static function ( string $label, array $tabs ) use ( $checks ): string {
	$nav = '';
	$pan = '';
	foreach ( $tabs as $i => $t ) {
		$id   = 'ezu-' . substr( md5( $label . $i ), 0, 6 );
		$nav .= '<button class="ez37-tab" role="tab" id="' . $id . '-t" aria-controls="' . $id . '-p" aria-selected="' . ( 0 === $i ? 'true' : 'false' ) . '">' . esc_html( $t[0] ) . '</button>';
		$pan .= '<div class="ez37-tabpanel ezpg-rich" role="tabpanel" id="' . $id . '-p" aria-labelledby="' . $id . '-t" tabindex="0"' . ( 0 === $i ? '' : ' hidden' ) . '>' . $checks( $t[1] ) . '</div>';
	}
	return '<div class="ez37-tabs ez37-tabs--line ezpg-linetabs" data-ez37-tabs><div class="ez37-tablist" role="tablist" aria-label="' . esc_attr( $label ) . '">' . $nav . '</div>' . $pan . '</div>';
};
/* Pill tabs from the component library (ez37-tabs--pill; behaviour from design/ez37-components.js). */
$ptabs_html = static function ( string $label, array $tabs ) use ( $checks ): string {
	$nav = '';
	$pan = '';
	foreach ( $tabs as $i => $t ) {
		$id   = 'ezv-' . substr( md5( $label . $i ), 0, 6 );
		$nav .= '<button class="ez37-tab" role="tab" id="' . $id . '-t" aria-controls="' . $id . '-p" aria-selected="' . ( 0 === $i ? 'true' : 'false' ) . '">' . esc_html( $t[0] ) . '</button>';
		$pan .= '<div class="ez37-tabpanel ezpg-rich" role="tabpanel" id="' . $id . '-p" aria-labelledby="' . $id . '-t" tabindex="0"' . ( 0 === $i ? '' : ' hidden' ) . '><h3>' . esc_html( $t[0] ) . '</h3>' . $checks( $t[1] ) . '</div>';
	}
	return '<div class="ezpg-card"><div class="ez37-tabs ez37-tabs--pill ezpg-ptabs" data-ez37-tabs><div class="ez37-tablist" role="tablist" aria-label="' . esc_attr( $label ) . '">' . $nav . '</div>' . $pan . '</div></div>';
};
/* Accordion body: bold lead-ins become sub-headings, line breaks become paragraphs, bullets become library tick lists. */
$acc_body = static function ( string $html ) use ( $checks ): string {
	$html = (string) preg_replace( '#<p><strong>([^<]*)</strong>(?:<br>|</p><p>)?#', '<h4>$1</h4><p>', $html );
	$html = str_replace( '<br>', '</p><p>', $html );
	$html = str_replace( '<p></p>', '', $html );
	return $checks( $html );
};
/* Accordion: $items = array( array( title, html ), ... ). */
$acc_html = static function ( string $group, array $items ) use ( $acc_body ): string {
	$h = '';
	foreach ( $items as $i => $it ) {
		$h .= '<details name="' . esc_attr( $group ) . '"' . ( 0 === $i ? ' open' : '' ) . '><summary>' . esc_html( $it[0] ) . '</summary><div class="ezpg-rich ezpg-acc__body">' . $acc_body( $it[1] ) . '</div></details>';
	}
	return '<div class="ezh-acc ezpg-acc">' . $h . '</div>';
};

/* ---- Programme definitions ------------------------------------------------------------------ */
$programmes = array(
	'pccp' => array(
		'page'     => 'pccp',
		'offering' => 'pccp',
		'title'    => 'Professional Coach Certification Programme',
		'short'    => 'PCCP',
		'crumb'    => array( array( 'Solutions', ezh_url( 'solutions' ) ), array( 'Coach Certification', ezh_url( 'coach-certification' ) ), 'PCCP' ),
		'lead'     => 'Coach training that prepares you for the ICF Associate Certified Coach (ACC) credential. Sixteen weeks of live, interactive online learning with ICF-credentialed facilitators.',
		'hero_eyebrow' => 'ICF-accredited, Level 1',
	'help_cta'    => true,
		'cards_wc'  => true, // three cards instead of tabs (PCCP only)
		'glance'    => array( array( 'Length', '16 weeks' ), array( 'Contact hours', '60, including 10 hours of mentor coaching' ), array( 'Delivery', 'Online, live and interactive' ), array( 'Language', 'English' ), array( 'Next cohort', 'Onboarding 9 May 2027' ), array( 'Fee', '{fee}' ), array( 'Instalments', '{instalments:4}' ) ), // 22 Dec 2026: navy hero with the badge on the right, and a "Programme at a glance" section instead of the facts strip under the hero.
		'facts'    => array(
			array( 'clock', '16 weeks', 'Online, live facilitator interface' ),
			array( 'award', '60 contact hours', 'ICF-accredited Level 1' ),
			array( 'users', '10 hours', 'Mentor coaching' ),
			array( 'globe', 'English', 'Language of delivery' ),
		),
		'tabs_about' => array(
			array( 'About the Programme', '<p>EZ37 Solutions Limited offers gold standard performance coach training that develops you to become a world class coach.</p><p><strong>We are</strong></p>' . $ul( array( 'Accredited by the International Coaching Federation (ICF) to provide coach education', 'A signatory to the Principles for Learning of the International Finance Corporation (IFC), a member of the World Bank Group demonstrating our commitment to the highest international standards of quality and impact, which improves business outcomes.' ) ) ),
			array( 'Intended Participants', $ul( array( 'Managers and professionals seeking to develop strengths and strategies for individual and organisational improvement', 'Executives interested in enhancing core leadership skills such as communication, confidence, empathy and self-awareness', 'Organisations committed to creating a coaching culture and developing internal coaches', 'Individuals looking to pursue an ICF credential e.g. Associate Certified Coach (ACC) credential.' ) ) ),
			array( 'How We&rsquo;re Different', $ul( array( 'We offer peer coaching for participants of our programme with respective individuals undertaking coach certification training in other ICF accredited institutions', 'We support you to accumulate the required qualification practice coaching hours for ICF credentialing.', 'Learn and practice core coaching competencies during training sessions and mentor coaching sessions', 'Participants who complete the full Level 1 accredited program will be eligible to apply for credentials from the International Coaching Federation (ICF). They will not be required to participate in the ICF Performance Evaluation Process.' ) ) ),
		),
		'modules'  => array(
			array( 'A', 'Awareness', 'Developing Self-Awareness', 'Module A includes various assessments and reflective practices that help you to become more aware of yourself, establish your vision, goals, and values. It aids in creating clarity and developing the confidence to make important changes in your personal and professional life; thus establishing where you are, and where you are trying to get to.' ),
			array( 'B', 'Being', 'The &lsquo;Being&rsquo; of a Coach', 'Module B focuses on the &lsquo;Being&rsquo; of a Coach. It entails who a coach is and establishes this as the foundation for a successful coaching profession. It reviews the role mindfulness plays in the life of a coach and also expands on the ethics and standards of ICF coaches must abide by.' ),
			array( 'C', 'Competencies', 'Understanding Core Competencies', 'Module C digs deeper into the ICF core competencies of coaching. Each competency is reviewed and put into practice under various scenarios to aid an understanding of the skills and behaviors required of a professional coach.' ),
			array( 'D', 'Doing', 'The &lsquo;Doing&rsquo; of a Coach', 'Module D reviews and reflects on assignments and tools as you bring learnings from previous modules into real-life coaching scenarios. Here you practice one-on-one coaching and apply the fundamentals of coaching in various situations. You will have the opportunity to debrief and receive feedback from your coaching group and facilitators.' ),
			array( 'E', 'Essentials', 'Essentials of Coaching', 'This final module guides you through vital aspects of coaching by leveraging on coaching practicals from Module D and explaining the core competencies learned in Module C. Here you discover the role that energy, emotion, empathy and engagement play in coaching.' ),
		),
		'overview' => array( '16 weeks', 'Online, live facilitator interface', '60 contact hours', '10 hours mentor coaching', 'ICF credentialled coach facilitators', 'Assessment and Group Work', 'Peer to Peer Coaching practice', 'Access to EZ Coaching Alumni', 'Certificate of Completion' ),
		'language' => 'English Language',
		'benefits' => array( 'Develop and improve leadership skills', 'Fast track personal and professional development', 'Gain financial independence', 'Work from any location', 'Strengthen relationships', 'Expand professional networks' ),
		'delivery' => array( array( 'Frequency', 'Weekly with breaks between sessions' ), array( 'Format', 'Virtual, Live, Interactive' ), array( 'Duration', '16 weeks' ) ),
		'weekend'  => 'coaching@ezcoaching.org',
		'info'     => array(
			array( 'Programme goals and vision', '<p><strong>Vision</strong><br>To create a global coaching culture by developing coaches to become change agents within their communities</p><p><strong>Goals</strong></p>' . $ul( array( 'To inspire participants and graduate certified coaches to become enablers for positive change in the personal and professional lives of their clients', 'To bring distinctive perspectives and experience to the learning of participants' ) ) ),
			array( 'Our coaching approaches', '<p>We apply a combination of coaching approaches (Vision Coaching, Cognitive Coaching and Positive Psychology) We tailor our approach depending on the company, project, group or the team.</p><p><strong>Vision coaching</strong><br>We develop a partnership and draw on elements of feedback, reflection and two-way conversations to motivate, inspire, encourage, and empower clients</p><p><strong>Cognitive Coaching</strong><br>We explore grounded and practical understanding of language, body and emotion as well as conversations for behavioural and cultural transformation. We propose that without relevant emotional learning, lasting change does not take place.</p><p><strong>Positive Psychology Coaching</strong><br>We support clients to expand existing strengths as a way to build positive emotions, creating greater satisfaction and ultimately improved levels of performance.</p>' ),
			array( 'Disability, discrimination and DEIJ statement', '<p>In keeping with its long-standing traditions and policies, EZ37 Solutions Ltd does not discriminate on the basis of race, color, religion, sex, sexual orientation, gender identity, national or ethnic origin, age for disability.</p><p><strong>Able to accommodate learning disability:</strong> Our goal is to create a learning environment which meets the needs of each participant. The organisations official responsible for coordinating compliance with our Disability/Discrimination/DEIJ statement is Patricia Akinlotan, ICF PCC Coach. Please contact her at coachpatricia@ezcoaching.org before enrolling to determine if your needs can be met.</p><p>As members of the ICF community, we ascribe to the core values of integrity, excellence, collaboration and respect. The foundation of these values is a shared commitment to diversity, inclusion, belonging and justice.</p><p>We will place diversity, inclusion, belonging and justice at the forefront of every decision we make within our Association. As we continue the journey toward our vision, we will recommit ourselves to valuing the unique talents, insights and experiences that every coach and client brings to the world.</p><p><strong>Non-Discrimination Policy</strong><br>It is the policy of EZ37 Solutions Ltd that:</p>' . $ul( array( 'Recruitment and hiring of all personnel is conducted without discrimination against any individual with regard to race, age, religion, color, creed, national origin, gender, sexual orientation, gender identity, marital status, disability, or veteran status.', 'All staff and personnel will not discriminate against any employee or participant because of race, age, religion, color, creed, national origin, gender, sexual orientation, gender identity, marital status, disability, or veteran status.', 'All individuals are welcome to participate regardless of race, age, religion, color, creed, national origin, gender, sexual orientation, gender identity, marital status, disability, or veteran status.', 'All employees, and participants should be able to enjoy an environment free of discrimination and harassment. This includes, but is not limited to, discrimination or harassment in the areas of race, age, religion, color, creed, national origin, gender, sexual orientation, gender identity, marital status, disability, or veteran status. Our organization does not and will not tolerate conduct by any employee, student, volunteer, contractor, visitor, or vendor which unreasonably interferes with an individual&rsquo;s ability to learn in a welcoming environment. Participants who wish to report discrimination are encouraged to follow the grievance policy below. EZ37 Solutions Ltd will promptly investigate all claims and reports of inappropriate conduct.' ) ) ),
			array( 'Entry requirements for the course', $ul( array( 'Bachelors Degree / HND', 'Minimum 3 years work experience', 'Must commit to programme requirements' ) ) ),
			array( 'Coaching philosophy', '<p>Our coaching philosophy is centered on providing a standard of care that enables the coach and client to create a collaborative space for trust and personal growth.</p><p>Whilst each coaching conversation is unique our philosophy is built upon the need to show up in the same way for every client.</p><p>Coaching conversations are approached with curiosity whilst ensuring that values are respected throughout the coaching process.</p><p>As a result, we adhere to ICF core competencies and abide by the ICF Code of Ethics.</p>' ),
			array( 'Learning goals', '<p>Our training provides specific techniques and tools which can be applied in situations to support meaningful change. Examples of learning goals include:</p><p><strong>Building confidence</strong><br>Developed through inquiry and asking powerful questions that provide the impetus for clients to note their achievements, successes, positive qualities, good deeds, and ways they positively impact others.<br>Undertaken through empowering conversations focused on proactively creating the future. Ultimately coaches support clients to create a visualisation.<br>Adopting an experiential process for building self confidence through devising a coaching plan that results in measurable achievements and self-affirming interactions</p><p><strong>Self-awareness</strong><br>Techniques include exploring a client&rsquo;s values and then considering how the clients&rsquo; choices align with those values. In the course of the coaching conversation a client should become aware of differences between their values and realities, and is thereby empowered to make different choices and plan appropriately.<br>Self awareness is also enabled through assessments that may focus on values, personality characteristics, or specific skills. A coach works with the client to make sense of the feedback from the assessments and create an action plan for working on opportunity areas.</p><p><strong>Transformation</strong><br>This occurs from the inside out. Through reflective inquiry, clients can look at their beliefs as if they were laid bare before them. From this position, they can examine the gaps in their thought process.</p>' ),
		),
		'policies' => array(
			array( 'Complaint / Grievance Policy', '<p>EZ37 Solutions Ltd seeks to ensure equitable treatment of every person and to attempt to solve any grievances in a timely and fair manner. Participants have the right to file a grievance regarding presentation or content, facility concerns, or instructor/faculty behavior. All grievances will be addressed to the best of our ability to prevent further problems. A process for filing grievances can be found below:</p><ol><li>A participant should first attempt to resolve the issue directly with the educator/trainer, staff, or participant with whom they have an issue. If participants are not comfortable approaching the individual, they can proceed to step 2.</li><li>If participants are not comfortable approaching the individual with whom they have a grievance, or are unable to resolve the issue directly, participants should submit a written grievance to the program director within 5 days. The program director will review the issue and talk to the participants within 3 days of receiving the complaint. The program director will work with all parties involved to resolve the issue.</li><li>If a participant does not feel the issue is resolved, a written request for an appeal should be sent to EZ37 Solutions/FAO Adaora Ayoade for review. This appeal should include the original complaint and reason(s) the participant is unsatisfied with the resolution attempt(s). Appeals are reviewed and a written response will be provided to the participant within 5 days.</li></ol>' ),
			array( 'Fees: Investment in Coach Certification', '<p>Coach tuition fees are due prior commencement. The company offers flexible payment options. We accept payment in naira based on the parallel rate equivalent. Fees are exclusive of VAT.</p><p><strong>Option 1: Payment in full</strong><br>Fees can be paid in full in advance.</p><p><strong>Option 2: Flexible payment plans by modules</strong><br>Fees are due in advance.</p>' . $ul( array( 'Module A and B: Developing Self-Awareness and Being of a Coach', 'Module C: Understanding core Competencies', 'Module D: The Doing of a Coach', 'Module E: Essentials of Coaching' ) ) . '<p><strong>Special offer:</strong> please contact us for our special offer rates.</p>' ),
			array( 'Refund Policy', '<p>Coach Tuition fees are due prior to commencement of the programme. The company offers flexible payment options. We accept payment in Naira based on the parallel rate equivalent. Fees are exclusive of VAT. The company reserves the right to review fee levels at any time.</p>' . $ul( array( 'Cancellation two weeks before commencement date of the course: A refund of the amount paid within 30 days less the $260 admin fee', 'Withdrawal before the end of the module: No refund', 'Non attendance: No refund' ) ) ),
			array( 'Transfer of Credit Policy', '<p>EZ37 Solutions does not offer a transfer of credit policy for the Professional Coach Certification Programme.</p>' ),
			array( 'Partial Completion Policy', '<p>At this time, we are not able to offer credit for partial completion of a course. You must complete the entire course to receive credit. Individuals with questions about this policy are encouraged to contact the programme director via coaching@ez37solutions.org</p>' ),
			array( 'Illness Policy', '<p>In order to provide you with the minimum required training hours for certification, it is important that you are present at all training sessions. If you have an emergency or become ill and are not able to attend a training session, please contact the programme director immediately. EZ37 Solutions Ltd illness policy requires that participants are permitted to make up for missed sessions and coursework due to illness during the cohort.</p><p>In the event that a participant is absent due to illness for more than two (2) sessions (6 hours) and does not provide a doctor&rsquo;s certificate they will be required to pay for the missed sessions in order to gain the additional hours of coach training.</p><p>Participants are expected to:</p>' . $ul( array( 'Utilise the Learning Management System (LMS) to complete the session materials, review the session recording, and complete a coaching session outside the live session to make up for the missed session', 'Engage with the Programme Director regarding any additional support that may be required for meeting the course requirements' ) ) . '<p>If you need to miss more than two (2) sessions of the course, you will have the option to work with the coach facilitator to cover the missed material at your own expense or register for another course.</p><p>If you miss more than 2 hours of mentor coaching, you will need to arrange and pay for individual mentor coaching sessions to complete the required 10 hours of mentor coaching to satisfy the International Coaching Federation requirements.</p><p>Petitions to this policy are considered on a case-by-case basis and must be submitted in writing to the programme director at EZ37 Solutions Ltd.</p>' ),
			array( 'Failure to Complete the Requirements Within the Cohort', '<p>Where a participant fails to complete the requirements for the Programme within the cohort, an extension may be offered by the Director of Education for an additional 30 days.</p><p>A request for an extension should be made in writing to the Director of Education within 30 days of the completion date for the cohort.</p><p>Where a participant has not completed the requirements of the programme and has not requested an additional 30 days from the Director of Education, they would be required to re-enrol for the programme and retake the modules.</p>' ),
			array( 'Ethics, Integrity and Transparency', $ul( array( 'As an ICF Accredited provider, our organization adheres to and emphasizes the International Coaching Federation Code of Ethics. The ICF Code of ethics describes the ICF core values, ethical principles, and standards of behavior for all ICF professionals. Meeting these ethical standards of behavior is the first of the ICF core coaching competencies. You can read more about the <a href="https://coachingfederation.org/ethics/code-of-ethics" target="_blank" rel="noopener">ICF Code of Ethics here</a>.', 'Additionally, EZ37 Solutions Ltd commits to acting with integrity and transparency. We hold ourselves and our participants to the highest level of integrity and strive to be as transparent as possible by explicitly stating measures being taken to provide programs in an ethical manner.', 'We do not believe in using manipulative or dishonest sales tactics and strive to provide a safe and ethical sales process. Further, we work to provide fair and equitable pricing for all programs to ensure access and quality of coaching education.' ) ) ),
			array( 'Participation Policy', '<p>Success in our program requires full commitment by all participants. By enrolling in this course, participants agree to being fully present during all sessions and participate to the best of their ability. This includes arriving on time, abiding by the code of conduct, and engaging in course activities.</p><p><strong>Attendance</strong><br>In order to provide you with the minimum required training hours for certification, it is important that you are present at all course trainings. If you have an emergency or become ill and are not able to attend a coach training session, please contact the programme director immediately. You will be expected to complete the session materials, review the session recording, and complete a coaching session outside the live session to make up for the missed session. If you need to miss more than 6 hours of the course, you will have the option to work with the instructor to cover the missed material at your own expense or register for another course.</p><p><strong>Mentor Coaching</strong><br>If you miss more than 2 hours for group mentor coaching session, you will need to arrange and pay for individual mentor coaching sessions to complete the required 10 hours of mentor coaching to satisfy the International Coaching federation requirements. If you fail to complete the individual mentor coaching session within 4 months of the enrolment of the programme, you will need to arrange and pay for individual mentor coaching sessions to complete the required 10 hours of mentor coaching to satisfy the International Coaching federation requirements.</p><p><strong>Course Engagement</strong><br>Our courses are designed to be interactive and engaging for our participants. It is therefore an expectation that you participate in course activities, including dialogue with the course instructor and peers, practice coaching activities, and experiential learning exercises. If you are unable to participate in an activity, please inform your facilitator as soon as possible. Please refer to the code of conduct for additional details.</p><p><strong>Code of Conduct</strong><br>Participants are expected to conduct themselves in a professional manner during all sessions. This includes but is not limited to:</p>' . $ul( array( 'Arriving on time to all sessions', 'Attending all live sessions and mentor coaching sessions', 'Having camera on for virtual live sessions.', 'Being prepared for the session,', 'Involving yourself in discussions and activities', 'Assuming responsibility for your learning,', 'Contributing to the learning of others.', 'Engaging in discussions with integrity and honesty', 'Being respectful of your fellow participants and instructors, including silencing mobile phone, not texting and other disruptive behaviours.', 'Embracing diversity and inclusion while respecting the dignity and humanity of others' ) ) ),
		),
		'faculty'  => array( 'patricia-akinlotan', 'adaora-ayoade', 'peter-a-james', 'zuzanna-mazurek', 'abigail-isokpan', 'jass-malaney', 'gloria-gbemudu' ),
		'quotes'   => array( 'david-barnard-pccp', 'stephanie-emodi', 'julia-esezobor' ),
	),
);

/* ACCP (Level 2) reuses PCCP's shared company text (approaches, DEIJ, philosophy, learning goals, policies); everything specific to ACCP is below. */
$pc   = $programmes['pccp'];
$info = array();
foreach ( $pc['info'] as $it ) {
	if ( 'Entry requirements for the course' === $it[0] ) {
		$it = array( 'Entry requirements for the course', $ul( array( 'Attained at least 60 hours of accredited ICF Coaching Education (ACSTH/ACTP/Level 1)', 'An ACC coach', 'Must commit to programme requirements' ) ) );
	}
	$info[] = $it;
}
$info[] = array( 'Evaluation and graduation', '<p><strong>Coaching practice</strong><br>The programme will provide continuous coaching opportunities to coach your peers and clients. Our ICF-credentialed facilitators will observe your sessions and provide you with verbal and written feedback in line with the ICF PCC markers.</p><p><strong>Performance evaluation</strong><br>During the programme, you will undertake a final performance evaluation assessed at PCC level.</p><p><strong>Mentor coaching</strong><br>You must complete 10 hours over three months. This is included in the programme.</p><p><strong>Reflective practice</strong><br>You will be required to submit your reflections on the LMS in your preferred format.</p>' );
$pol = array();
foreach ( $pc['policies'] as $it ) {
	if ( 0 === strpos( $it[0], 'Fees' ) ) {
		$it = array( $it[0], '<p>Coach tuition fees are due prior commencement. The company offers flexible payment options. We accept payment in naira based on the parallel rate equivalent. Fees are exclusive of VAT.</p><p><strong>Option 1: Payment in full</strong><br>Fees can be paid in full in advance.</p><p><strong>Option 2: Flexible payment plans</strong><br>Fees are due in advance. Please contact us for the payment plans available.</p><p><strong>Special offer:</strong> please contact us for our special offer rates.</p>' );
	}
	$pol[] = array( $it[0], str_replace( 'Professional Coach Certification Programme', 'Advanced Coach Certification Programme', $it[1] ) );
}
$programmes['accp'] = array(
	'page'       => 'accp',
	'offering'   => 'accp',
	'title'      => 'Advanced Coach Certification Programme',
	'short'      => 'ACCP',
	'crumb'      => array( array( 'Solutions', ezh_url( 'solutions' ) ), array( 'Coach Certification', ezh_url( 'coach-certification' ) ), 'ACCP' ),
	'lead'       => 'Coach training that prepares you for the ICF Professional Certified Coach (PCC) credential. You learn to demonstrate the ICF Core Competencies at an advanced level.',
	'hero_eyebrow' => 'ICF-accredited, Level 2',
	'help_cta'    => true,
	'cards_wc'   => true,
	'wcards'     => array( 'h2' => 'Practice and evaluation', 'groups' => array(
		array( 'Coaching practice', 'Regular opportunities to coach peers and clients. Facilitators observe your sessions and give verbal and written feedback in line with the ICF PCC Markers.' ),
		array( 'Performance evaluation', 'An evaluation of your coaching at PCC level.' ),
		array( 'Reflective practice', 'You submit your reflections on our learning platform, in the format you prefer.' ),
	) ),
	'glance'     => array( array( 'Contact hours', '130 in total: 60 from Level 1 and 70 in this programme' ), array( 'Mentor coaching', '10 hours over three months' ), array( 'Delivery', 'Online, live and interactive. One 3-hour session a week, on Saturdays' ), array( 'Language', 'English' ), array( 'Next cohort', 'Onboarding 27 November 2027' ), array( 'Fee', '{fee}' ), array( 'Instalments', '{instalments:3,4,5}' ) ),
	'badge_key'  => 'icf-level-2',
	'badge_alt'  => 'ICF Level 2 accredited coaching education',
	'badge_cap'  => 'Level 2 accredited coaching education',
	'mods_h2'    => 'The Programme Guides You Through <span class="ez37-hl">Nine Modules</span>',
	'facts'      => array(
		array( 'award', 'ICF Level 2', 'Accredited coach education' ),
		array( 'clock', 'Weekly', 'One 3-hour live session (Saturdays)' ),
		array( 'users', '10 hours', 'Mentor coaching over three months' ),
		array( 'globe', 'English', 'Language of delivery' ),
	),
	'tabs_about' => array(
		array( 'About the Programme', '<p>EZ37 Solutions Limited offers gold standard performance coach training, an ideal path to the International Coaching Federation (ICF) PCC credential.</p><p>The Advanced Coach Certification Programme (ACCP) aims for participants to demonstrate the ICF core competencies at an advanced level, providing excellent value for clients and organisations.</p><p>The ACCP is designed to meet the Level 2 Coaching Education requirements of the ICF.</p><p>We are a signatory to the Principles for Learning of the International Finance Corporation (IFC), a member of the World Bank Group, demonstrating our commitment to the highest international standards of quality and impact, which improves business outcomes.</p>' ),
		array( 'Intended Participants', '<p>The Advanced Coach Certification Programme is intended for:</p>' . $ul( array( 'Coaches who already have a Level 1 or ACSTH qualification', 'ACC coaches looking to progress toward the Professional Coach Certification (PCC). You would undertake the programme to top up your required training hours, which would earn you a total of 130 hours' ) ) ),
		array( 'How We&rsquo;re Different', $ul( array( 'We offer peer coaching opportunities for Alumni of the Advanced Coach Certification Programme', 'We support you to accumulate the required qualification practice coaching hours for ICF credentialing' ) ) ),
	),
	'modules'    => array(
		$pc['modules'][0],
		$pc['modules'][1],
		$pc['modules'][2],
		$pc['modules'][3],
		array( 'E', 'Essentials', 'Essentials of Coaching', 'This module guides you through vital aspects of coaching by leveraging on coaching practicals from Module D and explaining the core competencies learned in Module C. Here you discover the role that energy, emotion, empathy and engagement play in coaching.' ),
		array( 'F', 'Find Depth', 'Deepening Coaching Competency', 'Acquire skills and techniques to deepen coaching competency.' ),
		array( 'G', 'Gain Insight', 'Group and Team Coaching', 'Discover how coaching one to many creates a shared experience that promotes creativity, innovation and goal attainment.' ),
		array( 'H', 'Hone', 'Your Entrepreneurial Skills', 'Identify the skills and tools required to launch a coaching business.' ),
		array( 'I', 'Identify', 'Best Practice for Internal and External Coach Practitioners', 'Uncover the opportunities and impact for internal and external coach practitioners.' ),
	),
	'overview'   => array( '130 hours of live online coach specific training', 'One 3-hour session per week (Saturdays)', 'Highly practical', '10 hours of mentor coaching over three months', 'Live interactive online facilitator led sessions', 'Learning Management System (LMS)', 'Peer to Peer Coach Practice', 'Assessment', 'Performance Evaluation' ),
	'language'   => 'English Language',
	'benefits'   => array( 'Gain confidence to work with a broader range of clients by developing advanced coaching skills', 'Attain the required training hours to apply for a PCC credential', 'Support to accumulate qualification practice hours for a PCC credential', 'Empower individuals and organisations to excel', 'Opportunity to network through EZ Coaching Alumni', 'Set up your coaching business', 'Develop agility' ),
	'delivery'   => array( array( 'Frequency', 'One 3-hour session per week (Saturdays)' ), array( 'Format', 'Virtual, Live, Interactive' ), array( 'Mentor coaching', '10 hours over three months' ) ),
	'weekend'    => 'coaching@ezcoaching.org',
	'info'       => $info,
	'policies'   => $pol,
	'faculty'    => array( 'adaora-ayoade', 'svea-van-der-hoorn', 'abigail-isokpan', 'zuzanna-mazurek' ),
	'roles'      => array( 'adaora-ayoade' => 'PCC, ICF Coach' ),
	'quotes'     => array(),
);

$programmes['coaching-skills'] = array(
	'page'        => 'coaching-skills-training',
	'offering'    => 'coaching-skills',
	'title'       => 'Coaching Skills for Leaders and Managers',
	'short'       => '',
	'crumb'       => array( array( 'Solutions', ezh_url( 'solutions' ) ), 'Coaching Skills for Leaders and Managers' ),
	'lead'        => 'Turn everyday conversations into better engagement, accountability and performance.',
	'badge_key'   => '',
	'eyebrow'     => 'Lead by Coaching',
	'fee_note'    => 'Training fee',
	'benefits_h2' => 'Course <span class="ez37-hl">Content</span>',
	'contact_h3'  => 'Questions about the course',
	'cta_h2'      => 'Ready To Coach <span class="ez37-hl">Your Team?</span>',
	'facts'       => array(
		array( 'clock', '3 days', 'Duration' ),
		array( 'users', 'Managers and leaders', 'Team leads, executives and C-suite' ),
		array( 'award', 'Practical', 'Case studies, role-play and an action plan' ),
	),
	'tabs_about'  => array(
		array( 'Overview', '<p>For managers and leaders, their daily jobs require them to assist their staff in solving problems, and they bear responsibility for supervising the work outcome of their team or employees. So, how can managers do these effectively, without losing their best employees, as well as maintaining the company&rsquo;s productivity and profit?</p><p>Managers and Leaders can effectively develop their organisation with the use of coaching. When managers learn to coach, they develop powerful leadership competencies to enable their employees and teams to perform more effectively, as well as enhance productivity.</p><p><strong>Coaching Skills Training for Managers and Leaders</strong></p><p>The coaching skills for Managers and Leaders training will empower the leadership in utilising coaching skills to support members of their team which leads to employee retention, strong employer brand as well as increased productivity and profit.</p>' ),
		array( 'Objectives', '<p>At the end of the course, participants will be able to:</p>' . $ul( array( 'Define coaching and understand its benefits for the manager/leader', 'Utilize coaching models', 'Apply coaching skills and tools at work', 'Understand the importance of coaching in improving overall workplace performance' ) ) ),
		array( 'Target Audience', $ul( array( 'Managers', 'Team Leads', 'Executives', 'C-Suite Executives' ) ) ),
		array( 'Methodology', '<p>The course uses a problem-based methodology in order to engage participants actively in the learning process. Before each course, participants are encouraged to raise issues that they are facing at work by completing a participant profile. During the course, the trainer will act as a facilitator, using interactive learning methods to help participants to share their experiences and learn through participation in activities such as group discussions, case studies, role-playing, and games. At the same time, participants are instructed to develop an action plan for applying their new skills and tools to actual challenges at work.</p>' ),
	),
	'modules'     => array(),
	'overview'    => array(),
	'language'    => '',
	'benefits'    => array( 'What is Coaching', 'Difference between coaching and mentoring', 'Coaching Models and Tools', 'Benefits of Coaching to Managers', 'Embedding a Coaching Culture' ),
	'delivery'    => array( array( 'Duration', '3 days' ) ),
	'weekend'     => 'coaching@ez37solutions.org',
	'info'        => array(),
	'policies'    => array(),
	'alumni'      => false,
	'faculty'     => array( 'adaora-ayoade', 'peter-a-james', 'zuzanna-mazurek', 'abigail-isokpan', 'jass-malaney', 'gloria-gbemudu' ),
	'roles'       => array( 'adaora-ayoade' => 'PCC, ICF Coach' ),
	'quotes'      => array(),
	'pullquote'   => array( 'Coaching is much bigger than coaching. Anybody who is going to be an effective leader in the world today needs to do so in a coaching style.', 'Sir John Whitmore' ),
	'fee_sub'     => '<p class="ezpg-sub">You can pay in full online now by card. Questions about the course, or want to enrol a team? Please <a href="' . esc_url( $calendly ) . '" target="_blank" rel="noopener">book a call with us</a>.</p>',
	'how'         => '<ol class="ezpg-how"><li><b>Share your details</b><span>A short enrolment form with your contact details and why you are taking the course.</span></li><li><b>Pay securely on Stripe</b><span>Your card details go to Stripe, never to us. You are charged in US dollars.</span></li><li><b>Get your confirmation</b><span>An email with your receipt and your course material.</span></li></ol>',
	'faq'         => array(
		array( 'How do I enrol?', 'Choose Enrol Now, complete the short enrolment form, then pay securely on Stripe. It takes a couple of minutes.' ),
		array( 'How do I pay?', 'Card payments (including Apple Pay and Google Pay where your device supports them) are taken securely by Stripe. EZ37 Solutions never sees or stores your card details.' ),
		array( 'What happens after I pay?', 'You receive an email confirming your payment, your receipt from Stripe and your course material. If nothing arrives within a few minutes, check your spam folder, then contact us.' ),
		array( 'Can my organisation pay, or enrol a team?', 'Yes. Please use our Contact page to tell us what your organisation needs and we will arrange it with you.' ),
	),
);

$mentor_faculty_roles = array( 'adaora-ayoade' => 'MCC, CEO EZ37 Solutions Ltd', 'cindy-jensen' => 'MCC, ACTC, CEO INPOWER ONE' );
$mentor_faq = static function ( string $what ): array {
	return array(
		array( 'How do I enrol?', 'Choose Enrol Now, complete the short enrolment form, then pay securely on Stripe. It takes a couple of minutes.' ),
		array( 'Who can join?', $what ),
		array( 'How do I pay?', 'Card payments (including Apple Pay and Google Pay where your device supports them) are taken securely by Stripe. EZ37 Solutions never sees or stores your card details.' ),
		array( 'What happens after I pay?', 'You receive an email confirming your payment, your receipt from Stripe and your programme material. If nothing arrives within a few minutes, check your spam folder, then contact us.' ),
	);
};
$mentor_how = '<ol class="ezpg-how"><li><b>Share your details</b><span>A short enrolment form with your contact details and your current ICF credential.</span></li><li><b>Pay securely on Stripe</b><span>Your card details go to Stripe, never to us. You are charged in US dollars.</span></li><li><b>Get your confirmation</b><span>An email with your receipt and your programme material.</span></li></ol>';

$programmes['amcmp'] = array(
	'page'        => 'advanced-mastery',
	'offering'    => 'amcmp',
	'title'       => 'Advanced Mentor Coaching Mastery Program',
	'short'       => 'AAMC',
	'crumb'       => array( array( 'Solutions', ezh_url( 'solutions' ) ), array( 'Mentor Coaching', ezh_url( 'mentor-coaching' ) ), 'AAMC' ),
	'lead'        => 'An ICF AAMC-accredited 60-hour programme on the Standard Pathway to the ICF Mentor Coach Specialization (MCS).',
	'badge_key'   => 'icf-aamc',
	'badge_alt'   => 'ICF AAMC accredited coaching education',
	'hero_eyebrow' => 'ICF AAMC-accredited',
	'help_cta'    => true, // same closing band as PCCP: 'Not sure which level is right for you?' + Book a free one-hour call
	'glance'      => array(
		array( 'Duration', '60 hours: 30 live and 30 self-paced' ),
		array( 'Start date', '16 January 2027' ),
		array( 'Accreditation', 'ICF AAMC' ),
		array( 'Pathway', 'Standard Pathway to the MCS' ),
		array( 'Enrolment', 'Open' ),
		array( 'Offer', 'Early bird offer available' ),
		array( 'Fee', '{fee}' ),
	),
	'no_about'    => true,
	'eyebrow'     => 'ICF AAMC-Accredited',
	'fee_note'    => 'Early bird fee (standard fee $2,499)',
	'strip_note'  => 'Early bird offer available',
	'benefits_h2' => 'What you will <span class="ez37-hl">work with</span>',
	'contact_h3'  => 'Questions about the programme',
	'cta_h2'      => 'Ready To Deepen Your <span class="ez37-hl">Mentor Coaching?</span>',
	'facts'       => array(
		array( 'clock', '60 hours', '30 live and 30 self-paced' ),
		array( 'calendar', '16 January 2027', 'Start date' ),
		array( 'award', 'ICF AAMC', 'Standard Pathway to the MCS' ),
	),
	'tabs_about'  => array(
		array( 'Overview', '<p>The Advanced Mentor Coaching Mastery Program (AAMC) is for experienced coaches who want to add mentor coaching to their practice, and for mentor coaches who want to deepen their skills and formalise their training in preparation for the ICF Mentor Coach Specialization (MCS).</p><p>Mentor coaching involves more than reviewing a coaching session and sharing feedback. It requires you to listen carefully, recognise the coach&rsquo;s current level of development, and help them understand their practice and see possibilities for growth.</p><p>This program brings those elements together. You will develop your ability to work with ICF standards while learning how to hold mentor-coaching conversations that are clear, thoughtful, and useful to the coach.</p>' ),
		array( 'From observation to conversation', '<p>Throughout the program you will move between learning and practice. Working with coaching recordings, you will identify evidence, compare observations, and consider what the coaching demonstrates, and what it does not.</p><p>You will then practise bringing those observations into a mentor-coaching conversation: sharing specific feedback, making room for reflection, and supporting the coach in deciding what to try in their next session.</p><p>We also give attention to the factors that can influence your judgement, including bias, assumptions, personal preference, power, and culture. The aim is not simply to arrive at a rating, but to develop sound judgement and take responsibility for how you evaluate and support another coach&rsquo;s work.</p>' ),
		array( 'How you will learn', $ul( array( 'Live sessions bring you together with MCC faculty and fellow participants to work with coaching recordings and live sessions, discuss differences in observation, and practise mentor coaching. You receive feedback on your own mentor-coaching work, with space to reflect and refine your approach.', 'Between live sessions, the online learning platform lets you work through material at your own pace, revisit key topics, and prepare for practice.', 'Relevant research in coaching, adult learning, feedback, decision-making, and human development informs the program where it strengthens your judgement or offers a useful approach to working with coaches.' ) ) . '<p>The goal is to help you bring mentor coaching into your practice with a clear understanding of the standards, experience applying them, and greater confidence in the conversations that support a coach&rsquo;s development.</p>' ),
		array( 'Who it is for', '<p><strong>Intended participants:</strong> experienced credentialed coaches who want to add mentor coaching to their practice, and mentor coaches seeking to deepen their skills and formalise their training for the ICF Mentor Coach Specialization (MCS).</p><p><strong>Requirements:</strong> ICF credentialed coaches: ACC (renewed), PCC and MCC credentials.</p><p><strong>Language:</strong> taught in English.</p>' ),
	),
	'modules'     => array(),
	'overview'    => array(),
	'language'    => '',
	'benefits'    => array( 'ICF Mentor Coaching Competencies, Core Competencies, and Code of Ethics', 'ACC BARS, PCC Markers, and MCC BARS, with learning matched to your credential level', 'Evidence-based observation, evaluation, and developmental feedback', 'Five observed mentor-coaching sessions, written feedback, and five hours of mentoring-on-mentoring', 'ICF Session Observation and Competency Review Forms, including the professional responsibility involved in signing them', 'MCS requirements and application preparation, including the Credit for Prior Learning Pathway for eligible participants' ),
	'delivery'    => array( array( 'Duration', '60 hours' ), array( 'Start date', '16 January 2027' ), array( 'Language', 'English' ) ),
	'weekend'     => 'coaching@ez37solutions.org',
	'info'        => array(),
	'policies'    => array(),
	'alumni'      => false,
	'faculty'     => array( 'adaora-ayoade', 'cindy-jensen' ),
	'roles'       => $mentor_faculty_roles,
	'quotes'      => array(),
	'fee_sub'     => '<p class="ezpg-sub">Fees are exclusive of taxes. Early bird $2,300 USD (standard fee $2,499 USD). You can pay in full online now by card. We work with you to create convenient payment plans: please <a href="' . esc_url( $calendly ) . '" target="_blank" rel="noopener">book a call with us</a>.</p>',
	'how'         => $mentor_how,
	'faq'         => $mentor_faq( 'Experienced credentialed coaches: renewed ACC, PCC and MCC, who want to add mentor coaching to their practice or formalise their training for the ICF Mentor Coach Specialization.' ),
);

/* 25 Dec 2026: AAMC: Overview and How you will learn move into the Fee and Enrolment section (below the benefits), with a rule between them. */
$programmes['amcmp']['fee_extra'] = array(
	array( 'Overview', $programmes['amcmp']['tabs_about'][0][1], false ),
	array( 'How you will learn', $programmes['amcmp']['tabs_about'][2][1], true ),
);

$programmes['mcs'] = array(
	'page'        => 'mcs',
	'cohort'      => array(
		'image' => 'mcs-cohort-3',
		'alt'   => 'Mentor Coaching Specialization, Cohort 3: registration now open. A 10-hour ICF accredited training programme for experienced coaches.',
		'h2'    => 'Registration Is Open: Join the <span class="ez37-hl">Current Cohort</span>',
		'early' => 'Early bird rates available until 31 December 2026.',
		'text'  => 'Register now to secure your place. You can begin the self-paced modules immediately, and your Learning Lab is scheduled around your time zone.',
		'list'  => array( 'Meets the 10-hour accredited-education requirements for your MCS eligibility.', 'Provides formal recognition and market differentiation.', 'Deepen your coaching practice through feedback and reflective learning.', 'Led by ICF Master Certified Coaches (MCCs) with global expertise.' ),
	),
	'offering'    => 'mcs',
	'title'       => 'Mentor Coach Specialization (MCS) Training',
	'short'       => '',
	'crumb'       => array( array( 'Solutions', ezh_url( 'solutions' ) ), array( 'Mentor Coaching', ezh_url( 'mentor-coaching' ) ), 'MCS Training' ),
	'lead'        => 'An ICF-accredited 10-hour programme for experienced mentor coaches seeking the new ICF Mentor Coach Specialization (MCS) credential.',
	'badge_key'   => '',
	'hero_eyebrow' => 'ICF-accredited, 10-hour pathway',
	'help_cta'    => array( 'text' => 'Ready To Pursue Your MCS Credential?', 'button' => 'Enrol Now', 'to' => 'checkout' ),
	'glance'      => array(
		array( 'Duration', '10 hours' ),
		array( 'Delivery', '8.5 self-paced and 1.5 live' ),
		array( 'Accreditation', 'ICF accredited' ),
		array( 'Pathway', 'Credit for Prior Learning Pathway' ),
		array( 'Credentials', 'ACC, PCC and MCC' ),
		array( 'Who it is for', 'Experienced mentor coaches' ),
		array( 'Enrolment', 'Open' ),
		array( 'Offer', 'End of year early bird offer' ),
		array( 'Fee', '{fee}' ),
	),
	'eyebrow'     => '10-Hour Pathway',
	'fee_note'    => 'End of year early bird fee (standard fee $525)',
	'strip_note'  => 'End of year early bird offer',
	'benefits_h2' => 'Programme <span class="ez37-hl">Features</span>',
	'contact_h3'  => 'Questions about the programme',
	'cta_h2'      => 'Ready To Pursue Your <span class="ez37-hl">MCS Credential?</span>',
	'facts'       => array(
		array( 'clock', '10 hours', '8.5 self-paced and 1.5 live' ),
		array( 'award', 'ICF accredited', 'Credit for Prior Learning Pathway' ),
		array( 'users', 'ACC, PCC and MCC', 'Experienced mentor coaches' ),
	),
	'tabs_about'  => array(
		array( 'Overview', '<p>The ICF-accredited 10-hour programme is designed for experienced mentor coaches seeking the new ICF Mentor Coach Specialization (MCS) credential. It fulfils the ICF&rsquo;s Credit for Prior Learning requirement, making it a direct and efficient route to formal recognition.</p><p>The programme incorporates applicable evaluation training in ACC BARS, PCC Markers, and MCC BARS, and is designed to meet the 10+ hours of mentor coaching education required for those working toward the ICF Mentor Coach Specialization.</p>' ),
		array( 'Focus', '<p>The Mentor Coach Specialization training is a practice-focused, feedback-driven offering that strengthens coaches&rsquo; ability to understand and apply the ICF Core Competencies, the Code of Ethics, and credential-level performance expectations, with particular emphasis on recognising and coaching to standards while understanding the distinctions between ACC, PCC and MCC.</p><p>It also prepares participants for the ICF Mentor Coach Specialization (MCS) credential, where mentor coaching is becoming a regulated, competency-based professional pathway.</p>' ),
		array( 'Who it is for', '<p>ACC, PCC and MCC coaches on the Mentor Coach Specialization Extended pathway who are already experienced as mentor coaches.</p><p><strong>Language:</strong> English.</p>' ),
	),
	'modules'     => array(),
	'overview'    => array(),
	'language'    => '',
	'benefits_intro' => '<p>The Mentor Coach Specialization training is a practice-focused, feedback-driven offering that strengthens coaches&rsquo; ability to understand and apply the ICF Core Competencies, the Code of Ethics, and credential-level performance expectations, with particular emphasis on recognising and coaching to standards while understanding the distinctions between ACC, PCC and MCC.</p><p>It also prepares participants for the ICF Mentor Coach Specialization (MCS) credential, where mentor coaching is becoming a regulated, competency-based professional pathway.</p>',
	'no_about'    => true,
	'benefits'    => array( 'Focused 10-hour curriculum: 8.5 hours self-paced and 1.5 hours live', 'Practice providing developmental feedback using real coaching recordings', 'Tailored for experienced ACC (renewed), PCC, and MCC coaches', 'Prepares participants for MCS credential responsibilities and standards' ),
	'delivery'    => array( array( 'Duration', '10 hours' ), array( 'Language', 'English' ) ),
	'weekend'     => 'coaching@ez37solutions.org',
	'info'        => array(),
	'policies'    => array(),
	'alumni'      => false,
	'faculty'     => array( 'adaora-ayoade', 'cindy-jensen' ),
	'roles'       => $mentor_faculty_roles,
	'quotes'      => array(),
	'fee_sub'     => '<p class="ezpg-sub">Fees are exclusive of taxes. End of year special pricing is valid until 31 December 2026: early bird $490 USD (standard fee $525 USD). You can pay in full online now by card. Questions? Please <a href="' . esc_url( $calendly ) . '" target="_blank" rel="noopener">book a call with us</a>.</p>',
	'how'         => $mentor_how,
	'faq'         => $mentor_faq( 'ACC, PCC and MCC coaches on the Mentor Coach Specialization Extended pathway who are already experienced as mentor coaches.' ),
);

/* Alumni support cards and past-participant quotes (used by the programme pages). */
$alumni_cards = array(
	array( 'linkedin-alumni', 'Alumni LinkedIn Community', 'Alumni have access to member only content on EZ Coaching Alumni Linkedin page to build cross cultural relationships.' ),
	array( 'peer-to-peer-coaching', 'Peer-to-Peer Coaching', 'A coaching peer-to-peer program involves individuals in similar roles supporting and learning from each other through coaching techniques.', 'Participants alternate between coaching and being coached, offering feedback and guidance to aid personal and professional growth. This program creates a collaborative environment for sharing experiences and enhancing coaching skills to achieve goals.' ),
	array( 'credential-accelerator', 'Credential Accelerator Programme', 'Specialized support to obtain an ICF credential such as ACC or PCC. By participating coaches enhance their skills, meet the requirements for credential, and advance their careers in a shorter period of time.' ),
	array( 'icf-coaching-week', 'ICF International Coaching Week', 'As part of our commitment to giving back to industry, EZ37 Solutions Ltd provides coaches with the opportunity to demonstrate coaching practice with leaders in industry.' ),
);

$quotes_all = array(
	'david-barnard-pccp' => array( 'David Barnard', 'The Coach Certification Programme (PCCP) attracted a varied group of experienced business leaders, enhancing the collaborative learning in both formal group sessions and self-managed practice pods. The course was well structured and facilitated to create a safe and highly engaged team atmosphere.', 'David Barnard', 'PCCP Alumni' ),
	'stephanie-emodi'    => array( 'Stephanie Emodi', 'The program delivery was of the highest professional quality and I have grown from the experience in confidence, increased self-awareness, actions implemented from the practice coaching sessions all in addition to the actual coaching knowledge gained.', 'Stephanie Emodi', 'PCCP Alumni' ),
	'julia-esezobor'     => array( 'Julia Esezobor', 'Very positive, EZ37 is professional in their approach. The learning content, team of facilitators and the program support was exceptional! The learning outcomes were clear and the delivery consistently world-class. The program did not just focus on making us coaches but also on helping us be all-round better human beings.', 'Julia Esezobor', 'PCCP Alumni' ),
);


/**
 * PCCP hero (22 Dec 2026): navy panel, small label, title, one paragraph, Enrol + free call buttons, the ICF badge on a white card at the right.
 * Returns the section HTML (shared by programme-local.php and programmes-editable-local.php).
 */
function ezpg_hero2_html( array $p, string $checkout, string $badge_img ): string {
	$img = $badge_img ? '<div class="ezpg-hero2__badge"><img src="' . esc_url( $badge_img ) . '" alt="' . esc_attr( $p['badge_alt'] ?? 'ICF Level 1 accredited coaching education' ) . '" width="200" height="200"></div>' : '';
	return '<span class="ezs-navflat" hidden></span><div class="ezbc-wrap ezbc-hero__grid"><div class="ezbc-hero__text"><p class="ezbc-eyebrow">' . esc_html( $p['hero_eyebrow'] ) . '</p><h1>' . esc_html( $p['title'] ) . '</h1><p>' . esc_html( $p['lead'] ) . '</p>'
		. '<div class="ezpg-hero2__btns"><a class="ez37-btn" href="' . esc_url( $checkout ) . '">Enrol</a><a class="ezpg-ghost" href="' . esc_url( ezh_calendly_url() ) . '" target="_blank" rel="noopener">Book a free one-hour call</a></div></div>' . $img . '</div>';
}

/**
 * "Programme at a glance" (22 Dec 2026): label above, value below, thin rule above each. Wording is in $p['glance'];
 * the tokens {fee} and {instalments} are worked out from the payment plugin's catalogue (never typed), so they cannot drift from the real price.
 */
function ezpg_glance_html( array $p, $offering ): string {
	$money = static function ( float $v ): string {
		$t = number_format( $v, 2 );
		return '$' . ( '.00' === substr( $t, -3 ) ? substr( $t, 0, -3 ) : $t );
	};
	$items = '';
	foreach ( (array) ( $p['glance'] ?? array() ) as $g ) {
		$val = (string) $g[1];
		if ( '{fee}' === $val || 0 === strpos( $val, '{instalments:' ) ) {
			if ( ! $offering ) {
				continue; // no catalogue entry: show no price rather than a wrong one.
			}
			// 24 Dec 2026: write a token, not the number. The payment plugin fills in the live fee when the page is shown,
			// so a fee changed on Payments > Programme fees is correct on the page straight away (no rebuild).
			$key = (string) $offering->key;
			if ( '{fee}' === $val ) {
				$val = '[[ez37fee:' . $key . ']], excluding VAT';
			} else {
				$val = '[[ez37inst:' . $key . ':' . substr( $val, 13, -1 ) . ']]';
			}
		}
		$items .= '<div class="ezpg-glance__item"><span>' . esc_html( $g[0] ) . '</span><b>' . esc_html( $val ) . '</b></div>';
	}
	return '<div class="ezpg-inner"><h2 class="ezpg-glance__h">Programme at a glance</h2><div class="ezpg-glance__grid">' . $items . '</div></div>';
}

/** PCCP (22 Dec 2026): "Become a Coach the World Recognises" as three cards (title + text on a pale-teal background) instead of the tab component. */
function ezpg_cards_html( array $p, callable $checks, string $checkout ): string {
	/* Three cards. PCCP: Who should attend, Entry requirements, What is included. ACCP: Practice and evaluation ($p['wcards'], text cards). 22 Dec 2026. */
	$h2     = (string) ( $p['wcards']['h2'] ?? '' );
	$groups = $p['wcards']['groups'] ?? array(
		array( 'Who should attend', array( 'Aspiring coaches and ICF credential seekers', 'Managers, leaders, HR, L&amp;D and OD professionals', 'Professionals in career transition' ) ),
		array( 'Entry requirements', array( 'A Bachelor&rsquo;s degree or HND', 'At least 3 years of work experience', 'Commitment to the programme requirements' ) ),
		array( 'What is included', array( 'Assessment and group work', 'Peer-to-peer coaching practice', 'Certificate of completion', 'Membership of the EZ Coaching Alumni' ) ),
	);
	$cards = '';
	foreach ( $groups as $g ) {
		$body   = is_array( $g[1] ) ? $checks( '<ul><li>' . implode( '</li><li>', $g[1] ) . '</li></ul>' ) : '<p>' . esc_html( $g[1] ) . '</p>';
		$cards .= '<div class="ezpg-wcard"><h3>' . esc_html( $g[0] ) . '</h3><div class="ezpg-rich">' . $body . '</div></div>';
	}
	return '<div class="ezpg-inner">' . ( '' !== $h2 ? '<h2 class="ezpg-glance__h">' . esc_html( $h2 ) . '</h2>' : '' ) . '<div class="ezpg-wcards">' . $cards . '</div></div>';
}


/* Where each alumni card title links to (22 Dec 2026). LinkedIn community has no public URL yet, so it goes to the Alumni page. */
function ezpg_alumni_link( string $key ): string {
	$map = array(
		'linkedin-alumni'       => ezh_url( 'alumni' ),
		'peer-to-peer-coaching' => ezh_url( 'peer-to-peer-coaching' ),
		'credential-accelerator' => ezh_url( 'alumni' ) . '#credential-accelerator-programme',
	);
	return $map[ $key ] ?? '';
}
