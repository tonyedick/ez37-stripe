<?php
/**
 * EZ37 redesign — build the ABOUT (editable) page. LOCAL DEVELOPMENT ONLY.
 *
 * Same content and look as bin/about-local.php (left untouched), but every block is made of native Elementor
 * widgets so a content officer can edit text, photos, icons and links in Elementor.
 *
 * Run from the project root (after header-footer-local.php):
 *   ddev exec wp --path=/var/www/html/wordpress eval-file /var/www/html/bin/about-editable-local.php
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit( "Run this with WP-CLI eval-file.\n" );
}
WP_CLI::error( 'Retired 21 Dec 2026: the About page is now built by service-pages-local.php (old design kept as about-old-v2). (Remove this line to rebuild the old design.)' );
if ( ! class_exists( '\Elementor\Plugin' ) ) {
	WP_CLI::error( 'Elementor is not active.' );
}
if ( 'local' !== wp_get_environment_type() && false === strpos( home_url(), 'ddev.site' ) ) {
	WP_CLI::error( 'Refusing to run: this does not look like the local DDEV site.' );
}

$page = get_page_by_path( 'about-editable-v2', OBJECT, 'page' );
if ( ! $page ) {
	WP_CLI::error( 'Page about-editable-v2 not found. Run bin/header-footer-local.php first.' );
}

require_once __DIR__ . '/lib/ezh-lib.php';
require_once __DIR__ . '/lib/ezn-lib.php';

$about_imgs = ezh_media_dir( 'about', '_ez37_about' );
$case_imgs  = ezh_media_dir( 'case', '_ez37_case' );
$big        = $about_imgs['who-we-are-team'] ?? $about_imgs['who-we-are'] ?? $about_imgs['hero-workshop'] ?? ( $case_imgs['case-study-meeting'] ?? '' );

$hero_img = $about_imgs['who-we-are'] ?? $about_imgs['hero-workshop'] ?? ( $case_imgs['case-study-meeting'] ?? '' ); // About hero banner image (kept as it was; the Who We Are photo is $big)
$sections   = array();
$sections[] = ezn_section_bhero( 'About Us', $hero_img, 'EZ37 facilitator leading a leadership workshop', 'About' );

$sections[] = ezn_section_who(
	$big,
	'EZ37 facilitator leading a leadership workshop',
	'<p>EZ37 Solutions is an HR and management consulting firm and an ICF-accredited coach education provider. For 17 years we have partnered with public and private sector organisations to develop leaders and turn strategy into lasting behavioural change. We combine international coaching standards with deep in-market experience, and we design every engagement around the outcomes our clients need.</p>
<p>As a dynamic firm, we specialise in <strong>Coaching, Learning and Development, Assessments, HR Advisory, Public Sector Solutions, and Business and Management Consulting</strong> services. Our tailored solutions are designed to drive enhanced business performance, employee satisfaction, and sustainable growth.</p>
<p>With over a decade of industry expertise, we have established a proven track record of delivering results that matter. Our team combines strategic insight with innovative thinking to address complex challenges and create lasting value for our clients.</p>
<p>Whether you are aiming to develop your workforce, strengthen leadership skills, or boost organisational performance, EZ37 Solutions is your trusted partner for success.</p>'
);

$sections[] = ezn_section_philosophy(
	array(
		array( 'Vision', 'To be a world-class leader focused on delivering distinctive and innovative solutions in Human Resources and Management Consultancy, enhancing business performance and customer satisfaction.' ),
		array( 'Mission', 'To provide transformational business strategies, including HR solutions, that positively impact people and organisations.' ),
	),
	array(
		array( 'fas fa-users', 'People', 'We embrace the diversity of every individual &ndash; our employees, our consultants, and our clients. We value and benefit from the diversity and entrepreneurial spirit of each individual.' ),
		array( 'fas fa-shield-alt', 'Integrity', 'Integrity, honesty, and accountability are at the core of our business. We adhere absolutely to the independence and objectivity requirements under which we do business.' ),
		array( 'fas fa-globe', 'Partnership', 'The success of partnership is achieved through creating a &lsquo;win-win&rsquo; outcome for all involved. We believe the best solutions result from working alongside our clients. We strive for client participation at every level of engagement.' ),
		array( 'fas fa-award', 'Excellence', 'We deliver what we promise and add value that goes beyond what is expected.' ),
		array( 'fas fa-bullseye', 'Team Work', 'We recognise that every member of the team is an embodiment of value. Therefore, we believe the best solutions come from recognising our individual strength and working together to achieve a common goal.' ),
	)
);

$sections[] = ezn_section_impact(
	array(
		array( 'fas fa-award', '165', 'Coaches certified' ),
		array( 'fas fa-users', '500+', 'Leaders coached' ),
		array( 'far fa-clock', '1,000+', 'Coaching hours delivered' ),
		array( 'fas fa-book', '700+', 'Employees trained' ),
		array( 'fas fa-shield-alt', '45+', 'Clients retained' ),
	),
	array(
		array( '2009', 'Established', 'EZ37 Solutions Limited<br>(RC 833803)' ),
		array( 'ISO', '9001:2015', 'Certified quality management' ),
		array( 'ICF', 'Accredited', 'Coach education provider,<br>Level 1 and 2' ),
		array( 'IFC-LPI', 'Partner', 'Certified trainers and facilitators' ),
	)
);

$sections[] = ezn_section_why(
	$about_imgs['why-us'] ?? '',
	'A client listening attentively during a coaching session',
	array(
		array( 'International standards', 'ICF-accredited coach education, ISO 9001:2015 certified quality management and IFC-LPI partnership.' ),
		array( 'In-market experience', '17 years of supporting public and private sector organisations globally, from UK and Nigerian offices.' ),
		array( 'Systemic, joined-up design', 'Coaching, assessment, training and consulting combined into one coherent journey, not stand-alone events.' ),
		array( 'Ethical, credentialed practice', 'MCC and PCC-led delivery, grounded in the ICF Code of Ethics.' ),
	)
);

$sections[] = ezn_section_ready( ezh_url( 'contact-us' ) );

/* FAQ removed from the About page (client review 17 Dec 2026). To show it again, restore:
$faqs = array(
			array( 'What are the key roles of human resources?', 'Human resources is responsible for managing talent, fostering employee development, ensuring compliance with labour laws, and implementing organisational policies. HR also handles recruitment, training, performance management, and employee relations to align the workforce with business objectives.' ),
			array( 'How can I get started with EZ37 Solutions?', 'Starting with EZ37 Solutions is simple! Reach out to us via our contact page, schedule a consultation, and we&rsquo;ll tailor a solution that fits your organisational needs. Our team will guide you through every step of the process to ensure a seamless and impactful partnership.' ),
			array( 'What are the benefits of choosing our services?', 'Choosing EZ37 Solutions means access to expert guidance, cutting-edge HR and business strategies, and customised solutions that drive performance. Our services help you optimize workforce management, enhance leadership skills, and create sustainable business growth, leading to improved overall productivity and success.' ),
			array( 'How can I contact your expert staff?', 'To connect with our expert staff, simply visit our contact page and fill out the inquiry form. Alternatively, you can reach us directly via email or phone, and our team will get back to you promptly to address your needs and provide support.' ),
);
$sections[] = ezn_section_faq( $faqs );
*/

ezn_save_page( $page->ID, $sections, 'about' );

WP_CLI::success( 'About (editable) built: ' . get_permalink( $page->ID ) );
