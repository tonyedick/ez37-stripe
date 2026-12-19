<?php
/**
 * Testimonials (PCCP) grouped by industry. Shared by testimonials-local.php (list + interview pages)
 * and header-footer-local.php (so each interview page gets the new header and footer).
 *
 * To add a person: add one line to the right category. Photo = design/testimonials/tp-<slug>.png (square, any size);
 * until it exists an initials circle is shown. 'qa' = list of array( question, answer ); empty = placeholder interview.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ez37_testi_cats = array(
	'finance'     => 'Finance',
	'fintech'     => 'Fintech',
	'fmcg'        => 'FMCG',
	'energy'      => 'Energy',
	'consultancy' => 'Consultancy',
);

/* slug => array( name, credential, role, organisation, category ) */
$ez37_testi_people = array(
	'nafisah-muhammad-buba' => array( 'Nafisah Muhammad Buba', 'ACC', 'Head Human Capital Management and Administrative Services', 'NIRSAL Connect', 'finance' ),
	'oyiza-salu'            => array( 'Oyiza Salu', '', 'Chief Talent & Culture Officer', 'Polaris Bank Ltd', 'finance' ),
	'ajuma-madojemu'        => array( 'Ajuma Madojemu', '', 'Retired Director', 'Central Bank of Nigeria with Coaching Expertise', 'finance' ),
	'ololade-ogungbenro'    => array( 'Ololade Ogungbenro', '', 'Divisional Head People, Brands and Culture', 'Wema Bank Plc', 'finance' ),
	'abimbola-lawson'       => array( 'Abimbola Lawson', '', 'General Counsel / Board Advisor', 'Allianz Nigeria Insurance Ltd', 'finance' ),
	'omome-osakue'          => array( 'Omome Osakue', '', 'Finance Director, Heineken Haiti', 'Brasserie Nationale d&rsquo;Haiti S.A.', 'finance' ),

	'adenike-emiloju'       => array( 'Adenike Emiloju', '', 'Director Treasury', 'IHS Towers', 'fintech' ),
	'elizabeth-okonji'      => array( 'Elizabeth Okonji', 'ACC', 'Chief People Officer', 'Renmoney', 'fintech' ),
	'yewande-jinadu'        => array( 'Yewande Jinadu', 'ACC', 'Head, People & Culture', 'Traction Apps', 'fintech' ),
	'chidera-dimude'        => array( 'Chidera Dimude', 'ACC', 'Global Head of Performance & Talent Management', 'Wise', 'fintech' ),
	'omotola-adedapo'       => array( 'Dr Omotola Adedapo', '', 'Head of Human Resources', 'Sterling Financial Holdings Company', 'fintech' ),

	'adewale-arikawe'       => array( 'Adewale Arikawe', '', 'Managing Director, Sub Sahara Africa', 'Royal Friesland Campina Netherlands', 'fmcg' ),
	'marilyn-maduka'        => array( 'Marilyn Maduka', '', 'People Business Services Director, Africa', 'AB InBev', 'fmcg' ),
	'tayo-ilori'            => array( 'Tayo Ilori', 'ACC', 'Director Supply Chain Operations', 'Honeywell Flour Mills Plc', 'fmcg' ),
	'grace-omo-lamai'       => array( 'Grace Omo-Lamai', '', 'Human Resources Director', 'Nigerian Breweries Plc', 'fmcg' ),
	'julia-esezobor'        => array( 'Julia Esezobor', 'ACC', 'People and Culture Director', 'Coca-Cola HBC', 'fmcg' ),
	'philomena-aneke'       => array( 'Philomena Aneke', '', 'Digital and Technology Director', 'Nigerian Breweries Plc', 'fmcg' ),
	'stanley-eluwa'         => array( 'Stanley Eluwa', '', 'Human Resources Director', 'Promasidor', 'fmcg' ),
	'brighton-ochieng'      => array( 'Brighton Ochieng', '', 'Chief Operations/Technical Officer', 'Promasidor Nigeria', 'fmcg' ),
	'hilaria-okolo'         => array( 'Hilaria Okolo', '', 'HR Director', 'Perfetti Van Melle', 'fmcg' ),

	'adeola-kagho'          => array( 'Adeola Kagho', '', 'Country Head of HR, Nigeria', 'ENGIE Energy Access (Africa)', 'energy' ),
	'adesua-adewole'        => array( 'Adesua Adewole', '', 'General Manager (Human Resources)', 'Total Nigeria', 'energy' ),
	'margaret-ighalo-larbi' => array( 'Margaret Ighalo Larbi', '', 'Field HR Manager', 'ExxonMobil', 'energy' ),
	'stephanie-emodi'       => array( 'Stephanie Emodi', '', 'Human Capital and Admin Manager', 'BW Offshore Nigeria Ltd', 'energy' ),
	'francesca-enase'       => array( 'Francesca Enase', '', 'Senior Human Resources Business Partner', 'Savannah Energy Plc', 'energy' ),

	'seyi-onasanya'         => array( 'Seyi Onasanya', '', 'MD / CEO', 'SNEVA Global Associates', 'consultancy' ),
	'david-barnard'         => array( 'David Barnard', 'ACC', 'Director', 'Pracsys Advisory Limited', 'consultancy' ),
	'idotenyin-isaac'       => array( 'Idotenyin Isaac', 'ACC', 'Managing Partner', 'GEORGID Consulting', 'consultancy' ),
	'adepeju-adegoke'       => array( 'Adepeju Adegoke', '', 'Managing Partner', 'NeShama Concepts', 'consultancy' ),
);

/* Optional links per slug: 'linkedin' => profile URL, 'youtube' => video id (shown on the interview page). */
$ez37_testi_links = array(
	'nafisah-muhammad-buba' => array( 'linkedin' => 'https://www.linkedin.com/in/nafisah-muhammad-buba/' ),
	'oyiza-salu'            => array( 'linkedin' => 'https://www.linkedin.com/in/oyizasalu/' ),
	'ajuma-madojemu'        => array( 'linkedin' => 'https://www.linkedin.com/in/ajuma-madojemu-3b290727/', 'youtube' => 'C_-b7BbOZ5w' ),
	'ololade-ogungbenro'    => array( 'linkedin' => 'https://www.linkedin.com/in/ololade-ogungbenro-mcipd-3702a528/' ),
	'abimbola-lawson'       => array( 'linkedin' => 'http://linkedin.com/in/abimbola-alabi-b2217018' ),
	'omome-osakue'          => array( 'linkedin' => 'https://www.linkedin.com/in/omome-osakue-cfa-47b796b3/' ),
	'adenike-emiloju'       => array( 'linkedin' => 'https://www.linkedin.com/in/adenike-emiloju-acca-70a72934' ),
	'chidera-dimude'        => array( 'linkedin' => 'https://www.linkedin.com/in/chidera-dimude-b2207315/' ),
	'elizabeth-okonji'      => array( 'linkedin' => 'https://www.linkedin.com/in/elizabethokonji/', 'youtube' => 'Jxx2UAj6Y5I' ),
	'yewande-jinadu'        => array( 'linkedin' => 'https://www.linkedin.com/in/yewande-jinadu/' ),
	'adewale-arikawe'       => array( 'linkedin' => 'https://www.linkedin.com/in/adewale-arikawe-b35a6227' ),
	'marilyn-maduka'        => array( 'linkedin' => 'https://www.linkedin.com/in/marilyn-maduka-mba-hrmp-pmp-9729535/' ),
	'tayo-ilori'            => array( 'linkedin' => 'https://www.linkedin.com/in/tayoilori/', 'youtube' => '2WOdA-uyC8k' ),
	'grace-omo-lamai'       => array( 'linkedin' => 'https://www.linkedin.com/in/grace-omo-lamai-10282518/' ),
	'julia-esezobor'        => array( 'linkedin' => 'https://www.linkedin.com/in/julia-esezobor-a722621b/' ),
	'philomena-aneke'       => array( 'linkedin' => 'https://www.linkedin.com/in/mrs-philomena-aneke-56370363/' ),
	'stanley-eluwa'         => array( 'linkedin' => 'https://www.linkedin.com/in/stanley-eluwa-mcipm-hrmp-shrm-scp-hrpl-640894a/', 'youtube' => 'IlEsn0NzPaY' ),
	'brighton-ochieng'      => array( 'youtube' => 'toqs_UcFWQE' ),
	'hilaria-okolo'         => array( 'youtube' => 'F55-REx9pR0' ),
	'adeola-kagho'          => array( 'linkedin' => 'https://www.linkedin.com/in/adeolakagho/' ),
	'adesua-adewole'        => array( 'youtube' => 'zP199ejUcU8' ),
	'margaret-ighalo-larbi' => array( 'linkedin' => 'https://www.linkedin.com/in/margaret-ighalo-larbi-5974a92/' ),
	'stephanie-emodi'       => array( 'linkedin' => 'https://www.linkedin.com/in/stephanieemodi' ),
	'francesca-enase'       => array( 'linkedin' => 'https://www.linkedin.com/in/francesca-enase-chartered-mcipd-cphr-93b8845/' ),
	'seyi-onasanya'         => array( 'youtube' => 'oHTaDllDT80' ),
	'david-barnard'         => array( 'linkedin' => 'https://www.linkedin.com/in/david-barnard-atpracsys/', 'youtube' => 'oKA-Sk6hiJ4' ),
	'idotenyin-isaac'       => array( 'linkedin' => 'https://www.linkedin.com/in/idotenyinisaac/' ),
	'adepeju-adegoke'       => array( 'linkedin' => 'https://www.linkedin.com/in/adepeju-adegoke-31622610/' ),
	'omotola-adedapo'       => array( 'linkedin' => 'https://www.linkedin.com/in/dr-omotola-adedapo-gphr-shrm-scp-milr-acipm-63734882/' ),
);

/* Videos received for Cohort 8 and 10 people who are not on the site yet (need category, role and organisation first):
   idris-olayinka => VBVeyupBSbk;  akindele-arikawe => GQnOk4-0JsQ */

/* People with no interview: no detail page is built and their card links straight to LinkedIn. */
$ez37_testi_nopage = array( 'omome-osakue', 'chidera-dimude', 'omotola-adedapo', 'margaret-ighalo-larbi' );

/* People with a video but no written Q&A and no LinkedIn: the page shows the video only (no placeholder questions). */
$ez37_testi_videoonly = array( 'adesua-adewole', 'seyi-onasanya' );

/* Interview content per slug, exactly as supplied by the client (do not edit wording): array( array( 'Question?', 'Answer.' ), ... ). Empty = placeholder interview. */
$ez37_testi_qa = array(
	'nafisah-muhammad-buba' => array(
		array( 'Please tell us about your professional background and your current or most recent role.', 'Over 20 years experience in HR, Relationship Management, Customer Services, Administrative Services and Compliance; Most recent role – Head, HR &amp; Administrative Services Department' ),
		array( 'What were your reasons for enrolling in the Fundamentals of Coaching and Essentials of Coaching Course?', 'Personal Growth and Capacity development of young professionals via my personal coaching practice' ),
		array( 'How do you plan to utilise your new skills as a Certified Coach?', 'I plan to set up a Coaching Practice' ),
		array( 'What was your experience in this journey with EZ37 Solutions Ltd, the approved provider of your coach training programme?', 'Absolutely AWESOME!!!.' ),
	),
	'oyiza-salu' => array(
		array( 'Please tell us about your professional background and your current or most recent role.', 'Group Head, HR at GTB (Guaranty Trust Bank Limited)' ),
		array( 'What were your reasons for enrolling in the Fundamentals of Coaching and Essentials of Coaching Course?', 'Personal / professional growth' ),
		array( 'How do you plan to utilise your new skills as a Certified Coach?', 'Internal coach' ),
		array( 'What was your experience in this journey with EZ37 Solutions Ltd, the approved provider of your coach training programme?', 'Transformational.' ),
	),
	'ajuma-madojemu' => array(
		array( 'Please tell us about your professional background and your current or most recent role.', '• Assistant Director, currently Branch Controller with the Central Bank of Nigeria, Osogbo Branch<br>• Fellow, Institute of Strategic Management<br>• Pioneer and two-term Chairperson of the Oyo State Chapter<br>• Senior Member, Chartered Institute of Loan &amp; Risk Management<br>• Certified Health &amp; Wellness Coach (Inst. Of Integrative Nutrition)<br>• Member, Int’l Assoc. of Health Coaches' ),
		array( 'What was your experience in this journey with EZ37 Solutions Ltd, the training provider of the Professional Coach Certification Programme (PCCP) which is accredited by the International Coaching Federation (ICF)?', 'It was a life-changing experience for me. Great facilitators and excellent opportunities to network and practice coaching skills. Opened my eyes to possibilities.' ),
		array( 'What were your reasons for enrolling in the Fundamentals of Coaching and Essentials of Coaching Course?', 'I had already completed a program in health coaching which emphasized nutrition and needed to enhance my coaching skills.' ),
		array( 'How do you plan to utilise your new skills as a Certified Coach?', 'I plan to work with and help middle aged, mid-career &amp; pre-retirement people transit seamlessly into life post-retirement..' ),
	),
	'ololade-ogungbenro' => array(
		array( 'Please tell us about your professional background and your current or most recent role.', '– Divisional Head – People, Culture and Brands.<br>– 25 years in Human Resources in Manufacturing and Financial Services' ),
		array( 'What were your reasons for enrolling in the Fundamentals of Coaching and Essentials of Coaching Course?', 'To become a professional coach' ),
		array( 'How do you plan to utilise your new skills as a Certified Coach?', 'Take up professional coaching but on the job and as a private practice.' ),
		array( 'What was your experience in this journey with EZ37 Solutions Ltd, the approved provider of your coach training programme?', 'It was very educative and empowering.' ),
	),
	'abimbola-lawson' => array(
		array( 'Please tell us about your professional background and your current or most recent role.', 'Commenced my career as a lawyer in AEC Legal, thereafter moved to the insurance sector as in house counsel. I am now Chief Operating Officer for Allianz Nigeria' ),
		array( 'What were your reasons for enrolling in the Fundamentals of Coaching and Essentials of Coaching Course?', 'To broaden my HR skills' ),
		array( 'How do you plan to utilise your new skills as a Certified Coach?', 'To introduce the coaching culture in my company and also build my own coaching business' ),
		array( 'What was your experience in this journey with EZ37 Solutions Ltd, the approved provider of your coach training programme?', 'The training was simplifed and the use of the LMS was very helpful. The training team was also professional but friendly.' ),
	),
	'adenike-emiloju' => array(
		array( 'Please tell us about your professional background and your current or most recent role.', 'Director, Treasury, IHS Towers' ),
		array( 'What were your reasons for enrolling in the Fundamentals of Coaching and Essentials of Coaching Course?', 'To have a deeper engagement with people and be more impactful in supporting people to realise their highest potentials and aspirations' ),
		array( 'How do you plan to utilise your new skills as a Certified Coach?', 'To support my clients and work colleagues to actualize their highest potentials.' ),
		array( 'What was your experience in this journey with EZ37 Solutions Ltd, the approved provider of your coach training programme?', 'It was deeply insightful and self-revealing. It was a life-transforming experience for me.' ),
	),
	'elizabeth-okonji' => array(
		array( 'Please tell us about your professional background and your current or most recent role.', 'I have 17 years of practice in the field of HR across several industries, rising from HR Officer to Chief People Officer, serving in roles that cover multiple geographical regions, and expanding my role into overseeing full business operations. My most recent role for the past 4 years is as Chief People Officer at Renmoney.' ),
		array( 'What were your reasons for enrolling in the Fundamentals of Coaching and Essentials of Coaching Course?', 'I sought to acquire professional guidance and academic underpinning to develop my coaching skills, which is increasingly pushing to the forefront of my responsibilities as a strategic business leader and a keen contributor towards the development of other individuals.' ),
		array( 'How do you plan to utilise your new skills as a Certified Coach?', '– In the execution of my role as Internal Coach for my company<br>– As a coach to clients outside my organization' ),
		array( 'What was your experience in this journey with EZ37 Solutions Ltd, the approved provider of your coach training programme?', 'It was a very organised program with experienced coaches as facilitators who demonstrated everything we were being guided into. I am pleased that it was a very balanced mix of theoretical concepts, self-study and practice, as well as interactive classroom sessions. It has been a very rewarding journey and I can testify that I recognise that I have grown a little bit.<br><br>I am most especially grateful to have been allowed to pause my journey and conclude it later, with another cohort. That was kind and supportive, and showed that EZ37 Solutions cared about my progress.' ),
	),
	'yewande-jinadu' => array(
		array( 'Please tell us about your professional background and your current or most recent role.', 'I am a senior HR Professional who leads the people and culture unit at a Fintech in Lagos, Nigeria' ),
		array( 'What were your reasons for enrolling in the Fundamentals of Coaching and Essentials of Coaching Course?', '– To get the global coach training as I’ve been coaching informally and undertaken online courses<br>– To be a better leader and career coach<br>– To add more value to my NGO' ),
		array( 'How do you plan to utilise your new skills as a Certified Coach?', 'Offer my services to my organization and my NGO' ),
		array( 'What was your experience in this journey with EZ37 Solutions Ltd, the approved provider of your coach training programme?', 'It was good, interactive and I feel satisfied with the value I got through the facilitators, mentor coaches and support team.' ),
	),
	'adewale-arikawe' => array(
		array( 'What were your reasons for enrolling in the Professional Coach Certification Programme?', 'To be a Professional Coach and improve engagement with team members across different cultures' ),
		array( 'How do you plan to utilise your new skills as a Certified Coach?', 'To take up coaching as a profession' ),
		array( 'What was your experience in this journey with EZ37 Solutions Ltd, the accredited coaching education provider of your coach training programme?', 'Great experience, good understanding of coaching principles especially helping clients to develop their own plans versus mentoring.' ),
	),
	'marilyn-maduka' => array(
		array( 'Please tell us about your professional background and your current or most recent role.', 'People Business Services Director Africa, AB-INBEV' ),
		array( 'What were your reasons for enrolling in the Fundamentals of Coaching and Essentials of Coaching Course?', 'To improve my coaching competence.' ),
		array( 'How do you plan to utilise your new skills as a Certified Coach?', 'Coaching Colleagues' ),
		array( 'What was your experience in this journey with EZ37 Solutions Ltd, the approved provider of your coach training programme?', 'Very Positive.' ),
	),
	'tayo-ilori' => array(
		array( 'Please tell us about your professional background and your current or most recent role.', 'I am an Electronics Engineer and Operations/Supply Chain Management Expert<br>Current Role – Director, Supply Chain Operations, HONEYWELL FLOUR MILLS PLC' ),
		array( 'What were your reasons for enrolling in the Fundamentals of Coaching and Essentials of Coaching Course?', 'To enhance my leadership skills and add another skill to myself' ),
		array( 'How do you plan to utilise your new skills as a Certified Coach?', '• As a Coach Manager<br>• Set up a Coaching Practice' ),
		array( 'What was your experience in this journey with EZ37 Solutions Ltd, the approved provider of your coach training programme?', 'Very professional and engaging experience.' ),
	),
	'grace-omo-lamai' => array(
		array( 'Please tell us about your professional background and your current or most recent role.', 'Human Resources Director for Nigerian Breweries PLC' ),
		array( 'What were your reasons for enrolling in the Fundamentals of Coaching and Essentials of Coaching Course?', 'To acquire the capability to help our people unlock their full potential through Coaching' ),
		array( 'How do you plan to utilise your new skills as a Certified Coach?', 'Use Coaching to increase people’s awareness and ability to unlock their full potential within my organization and externally too.' ),
		array( 'What was your experience in this journey with EZ37 Solutions Ltd, the approved provider of your coach training programme?', 'Simply fantastic. Well done to the EZ37 team for putting such a rich program together.' ),
	),
	'julia-esezobor' => array(
		array( 'Please tell us about your professional background and your current or most recent role.', 'I am a business leader executive and HR professional with over 2 decades of executive leadership experience. I have multi-sector experience cutting across various capability areas. I am currently the People and Culture Director for Coca-Cola Hellenic' ),
		array( 'What were your reasons for enrolling in the Fundamentals of Coaching and Essentials of Coaching Course?', 'I enrolled as part of my personal development program as coaching is something I currently do, and also to better relate with my children.' ),
		array( 'How do you plan to utilise your new skills as a Certified Coach?', 'To support my team and also small and medium businesses Emphasis in the immediate will be to support the development of up and coming talents and professionals.' ),
		array( 'What was your experience in this journey with EZ37 Solutions Ltd, the approved provider of your coach training programme?', 'Very positive, EZ37 is professional in their approach. The learning content, team of facilitators and the program support was exceptional!<br><br>The learning outcomes were clear and the delivery consistently world-class. The program did not just focus on making us coaches but also on helping us be all-round better human beings.' ),
	),
	'philomena-aneke' => array(
		array( 'Please tell us about your professional background and your current or most recent role.', '• Digital & Technology Director, Nigerian Breweries Plc.<br>• Experience includes four years of international role in Amsterdam as Programme Manager of an ERP design, implementation and change management initiative at Heineken International for 14 operating companies across Africa, the Middle East and the Americas.<br>• Fellow, Institute of Chartered Accountants of Nigeria<br>• Possess skills sets that have been honed via roles in Finance, SC business controlling and Procurement' ),
		array( 'What were your reasons for enrolling in the Fundamentals of Coaching and Essentials of Coaching Course?', 'To be better able to coach my associates and mentees' ),
		array( 'How do you plan to utilise your new skills as a Certified Coach?', 'To support my clients to become more self-reliant and take action towards the future /results they want.' ),
		array( 'What was your experience in this journey with EZ37 Solutions Ltd, the approved provider of your coach training programme?', 'It was an amazing experience to work with the professional coaches and faculty of EZ37.' ),
	),
	'adeola-kagho' => array(
		array( 'Please tell us about your professional background and your current or most recent role.', 'With 17 years of experience in the retail sector, I was a vital member of the Senior team at Shoprite, ( Africa’s leading supermarket chain) Nigeria division that spearheaded the development of the formal retail industry in Nigeria. Beginning as a trainee manager, I ascended to the role of Executive Director within the Shoprite Group, Nigeria division. My focus in Human Resources management as the country HR leader involved cultivating a motivated and ethical team through recruitment, development, and retention strategies. I have nurtured numerous retail leaders who have excelled in their roles, establishing a reputation for developing local talent to manage world-class supermarkets in a skill-deficient environment. Leading transformative cross-functional projects, I significantly contributed to cost savings and the resolution of longstanding organizational challenges. A pivotal member of the Nigeria leadership team, I played a key role in expanding the company from one store to 24 outlets and establishing a state-of-the-art distribution center. Recently transitioning to the renewable energy sector, I now serve as the Country Head of HR at Engie Energy Access, bringing my wealth of experience to drive impactful change in a new industry landscape.' ),
		array( 'What were your reasons for enrolling in the Fundamentals of Coaching and Essentials of Coaching Course?', 'I enrolled in the coaching program as part of my career development journey to explore and identify my areas of strength. The experience proved to be transformative, offering me valuable insights and growth opportunities.' ),
		array( 'How do you plan to utilise your new skills as a Certified Coach?', 'I plan to leverage my new coaching skills in several phases. Initially, I aim to instill a coaching culture within my organization, fostering growth and development among colleagues. In parallel, I intend to extend my impact to the community through coaching conversations and explore online coaching opportunities. Looking ahead, I aspire to establish an online coaching platform as part of my long-term vision to reach a broader audience and make a meaningful difference through coaching.' ),
		array( 'What was your experience in this journey with EZ37 Solutions Ltd, the approved provider of your coach training programme?', 'My experience with the training provider was exceptional across all facets. The program excelled in its structure, delivery, facilitation, and administrative support. The learning management system they utilized was particularly impressive, offering a seamless and organized learning experience. Overall, the training was top-notch in every aspect, providing a well-rounded and efficiently managed learning environment..' ),
	),
	'stephanie-emodi' => array(
		array( 'Please tell us about your professional background and your current or most recent role.', 'My current role is Manager Human Capital & Admin – Nigeria and Ivory Coast, BW Offshore Nigeria Ltd<br><br>I have 17 years of experience in various HR roles and hold an MBA and a degree in Business Decision Analysis.' ),
		array( 'What were your reasons for enrolling in the Fundamentals of Coaching and Essentials of Coaching Course?', 'To support my organisation’s Leadership Development Program.' ),
		array( 'How do you plan to utilise your new skills as a Certified Coach?', 'First will explore internal coaching opportunities within my organisation.' ),
		array( 'What was your experience in this journey with EZ37 Solutions Ltd, the approved provider of your coach training programme?', 'The program delivery was of the highest professional quality and I have grown from the experience in confidence, increased self-awareness, actions implemented from the practice coaching sessions all in addition to the actual coaching knowledge gained.' ),
	),
	'francesca-enase' => array(
		array( 'Please tell us about your professional background and your current or most recent role.', 'I am a HR Professional and currently a Senior HR Business Partner' ),
		array( 'What were your reasons for enrolling in the Fundamentals of Coaching and Essentials of Coaching Course?', 'Gain more skills to aid my career' ),
		array( 'How do you plan to utilise your new skills as a Certified Coach?', 'I plan to utilise this skill within and outside my organisation' ),
		array( 'What was your experience in this journey with EZ37 Solutions Ltd, the approved provider of your coach training programme?', 'The experience has been great and the customer service was phenomenal.' ),
	),
	'david-barnard' => array(
		array( 'Please tell us about your professional background and your current or most recent role.', 'Over a quarter of a century as a senior designer of leadership development programmes at Hay Group and Korn Ferry. Lead programme facilitator and team effectiveness consultant, executive coach. As Director of Pracsys Advisory Limited I work with clients to inspire clear, free thinking that enriches lives, relationships, and communities.' ),
		array( 'What was your experience in this journey with EZ37 Solutions Ltd, the training provider of the Professional Coach Certification Programme (PCCP) which is accredited by the International Coaching Federation (ICF)?', 'EZ37 Solutions Ltd drew together an outstanding group of tutors from Africa, Europe, and North America. Each brought distinctive perspectives and experience to the learning of our group. The PCCP attracted a varied group of experienced business leaders, enhancing the collaborative learning in both formal group sessions and self-managed practice pods. The course was well structured and facilitated to create a safe and highly engaged team atmosphere.' ),
		array( 'What were your reasons for enrolling in the Fundamentals of Coaching and Essentials of Coaching Course?', '• Refresh and enhance executive coaching skills<br>• Learn with international tutors and colleagues<br>• Stretch myself in a new cultural environment' ),
		array( 'How do you plan to utilise your new skills as a Certified Coach?', 'Integrate insights as a natural extension of my consulting and coaching experience, and continue to share learning with the outstanding cohort of coach colleagues.' ),
	),
	'idotenyin-isaac' => array(
		array( 'Please tell us about your professional background and your current or most recent role.', 'Over 20 years of operational and strategic Human Resources Management experience in individual contributor and leadership roles working with multinational companies across diverse industries. I am currently a HR Consultant, Entrepreneur and Leadership/Organizational Coach' ),
		array( 'What were your reasons for enrolling in the Fundamentals of Coaching and Essentials of Coaching Course?', 'For continuous professional development and enhancement/broadening of business practice' ),
		array( 'How do you plan to utilise your new skills as a Certified Coach?', 'To enhance my practice as a coach and grow my business as well.' ),
		array( 'What was your experience in this journey with EZ37 Solutions Ltd, the approved provider of your coach training programme?', 'Revealing, enlightening and exciting.' ),
	),
	'adepeju-adegoke' => array(
		array( 'Please tell us about your professional background and your current or most recent role.', 'Managing Partner, NeShama Concepts<br><br>Possess over 30 years diverse work experience in business administration, customer service, sales, and human resources management. This work experience covers the public, private, non-governmental, legal, health and educational sectors.' ),
		array( 'What were your reasons for enrolling in the Fundamentals of Coaching and Essentials of Coaching Course?', 'I wanted to have the hands on professional training on coaching so that I could coach better. And obviously that was the best decision I made, because it brought clarity to what coaching actually is.' ),
		array( 'How do you plan to utilise your new skills as a Certified Coach?', 'I intend to use it to support people and organisations in their quest of becoming a better version of themselves. That has always been my desire and now I can provide it that support in a more credible way.' ),
		array( 'What was your experience in this journey with EZ37 Solutions Ltd, the approved provider of your coach training programme?', 'The experience has been quite indelible. The quality of facilitators was very high in terms of knowledge, ability to transfer the knowledge and facilitate learning during the sessions. The idea of the pod groups also fostered comradery, learning and feedback to aid skills development. I loved all my pod sessions. It gave me opportunity to develop rapport with all the members of the cohort. Nice!<br><br>The participation of the MD, EZ37 Solutions was encouraging, it sent a clear statement of ownership of the entire process. To me it meant, “I am here also for your success”. The support of the EZ37 coordinating group was superb. They responded promptly, ever resourceful and supportive. Now the calibre of the speakers at the graduation was breathtaking and we could not have had better speakers. It was impartation time for me. Those minutes spent with them have put ‘winds in my sail ‘to success not only as a coach but in every sphere of life.. Thank you very much EZ37 Solutions. Thank you. I will surely recommend your organisation.' ),
	),
	'stanley-eluwa' => array(
		array( 'Please tell us about your professional background and your current or most recent role.', 'People management and development; Human Resources &amp; Corporate Services Director' ),
		array( 'What were your reasons for enrolling in the Fundamentals of Coaching and Essentials of Coaching Course?', 'To build my coaching muscles and for professional development' ),
		array( 'How do you plan to utilise your new skills as a Certified Coach?', 'To coach employees and mentees' ),
		array( 'What was your experience in this journey with EZ37 Solutions Ltd, the training provider of the Professional Coach Certification Programme (PCCP) which is accredited by the International Coaching Federation (ICF)?', 'Great sessions with Adaora and her team. Quite professional in the way they have managed this cohort despite our busy schedule. They have very seamless processes and the sessions were very engaging. I will do this again with them if I have the opportunity.' ),
	),
	'brighton-ochieng' => array(
		array( 'Please tell us about your professional background and your current or most recent role.', 'I am A Chemical Engineer and I complimented by Technical background with Business administration and Supply chain/Operations Management. I am currently the Chief Operations/Technical Officer at Promasidor Nigeria.' ),
		array( 'What were your reasons for enrolling in the Fundamentals of Coaching and Essentials of Coaching Course?', 'I want to become an Executive and Leadership Mentor Coach in the next 2/3 years.' ),
		array( 'How do you plan to utilise your new skills as a Certified Coach?', 'Coach my team at work to improve their own capabilities and improve performance of the organisation. Coach leaders in various organisations to exploit their full potential and be the persons they are looking for in terms their ambitions and goals.' ),
		array( 'What was your experience in this journey with EZ37 Solutions Ltd, the training provider of the Professional Coach Certification Programme (PCCP) which is accredited by the International Coaching Federation (ICF)?', 'It was very refreshing for me especially to fully understand what coaching is and is not. I was able to learn from the best on how to "truly" -  the mentor coach sessions was a true revelation for me to fully be able to comprehend and experience the ICF core competencies in practice. I met new people, created a new network of coaches and future professional colleagues - The class PODs were awesome.' ),
	),
	'hilaria-okolo' => array(
		array( 'Please tell us about your professional background and your current or most recent role.', 'HR Director, Perfetti Van Melle.' ),
		array( 'What were your reasons for enrolling in the Fundamentals of Coaching and Essentials of Coaching Course?', 'To develop coaching skills to enhance my professional development and impact' ),
		array( 'How do you plan to utilise your new skills as a Certified Coach?', 'Taking advantage for opportunities to coach in my organisation and outside the organisation.' ),
		array( 'What was your experience in this journey with EZ37 Solutions Ltd, the training provider of the Professional Coach Certification Programme (PCCP) which is accredited by the International Coaching Federation (ICF)?', 'It was a very well organized program.  It also provided exposure to highly experienced mentor coaches.  Very interactive sessions and group interactions.' ),
	),
);
