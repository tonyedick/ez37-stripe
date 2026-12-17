<?php
/**
 * EZ37 redesign — shared pieces of the FACILITATING LEARNING page (normal and editable builds). LOCAL DEVELOPMENT ONLY.
 * Needs bin/lib/ezh-lib.php and bin/lib/ezn-lib.php loaded first.
 *
 * The enrolment form is an Elementor Form widget (Elementor Pro / PRO Elements): it saves every submission
 * (Elementor > Submissions), emails the team and sends the registrant an automatic acknowledgement.
 * No payment is taken here: the person says who the invoice goes to and the team invoices them.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit( "Run this with WP-CLI eval-file.\n" );
}

/** Page content in one place: edit here, then re-run the two page scripts. */
function ezfl_data(): array {
	return array(
		'notify'  => 'info@ez37solutions.org',
		'photo'   => 'https://www.ez37solutions.org/wp-content/uploads/2026/11/portrait-1024x711.webp', // the laptop video-call photo used on the live page
		'old_pdf' => 'https://www.ez37solutions.org/wp-content/uploads/2026/07/FLO_Oct2026.pdf',
		'intro'   => array(
			'The Facilitating Learning programme is based on the curriculum of the International Finance Corporation &ndash; Learning and Performance Institute (IFC-LPI) and draws on IFC&rsquo;s Principles of Learning. It is delivered by a network of regional Master Trainers who model best-practice behaviours and skills.',
			'You will learn how to communicate information effectively, captivate your audience and create engaging learning experiences, both online and in person. Participants experience greater engagement and achieve better learning outcomes.',
			'Upon completion, you qualify to apply for IFC-LPI&rsquo;s Trainer Performance Monitoring and Assessment (TPMA), an internationally recognised trainer certification.',
		),
		// [ icon (ezh_i name), icon (Font Awesome), label, value ]
		'facts'   => array(
			array( 'calendar', 'far fa-calendar-alt', 'Dates', '16 October 2026 &ndash; 29 January 2027 (Fridays)' ),
			array( 'clock', 'far fa-clock', 'Time', '6:00PM &ndash; 8:00PM (WAT)' ),
			array( 'globe', 'fas fa-laptop', 'Format', 'Virtual, real time interface, facilitator led sessions' ),
			array( 'briefcase', 'fas fa-tag', 'Course Fee', '$500' ),
			array( 'award', 'fas fa-certificate', 'Certification Fee', '$300' ),
		),
		'covers'  => 'Fee covers 11-week course, materials and resources, certificate of participation and IFC-LPI TPMA application fee.',
		'bank'    => array(
			array( 'Account name', 'EZ37 Solutions Limited' ),
			array( 'Bank name', 'Access Bank' ),
			array( 'Account no. (Naira, ₦)', '0704343533' ),
			array( 'Account no. (Dollar, $)', '0723832311' ),
		),
	);
}

/** Upload the brochure PDF once and return its media-library URL (falls back to the live site's copy). */
function ezfl_brochure_url(): string {
	$d    = ezfl_data();
	$file = dirname( __DIR__, 2 ) . '/design/facilitating/FLO_Oct2026.pdf';
	if ( ! file_exists( $file ) ) {
		WP_CLI::warning( 'design/facilitating/FLO_Oct2026.pdf not found; using the live site copy.' );
		return $d['old_pdf'];
	}
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$ids = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'meta_key' => '_ez37_fl', 'meta_value' => 'FLO_Oct2026.pdf', 'fields' => 'ids', 'posts_per_page' => 1 ) );
	if ( $ids ) {
		return (string) wp_get_attachment_url( (int) $ids[0] );
	}
	$tmp = wp_tempnam( 'FLO_Oct2026.pdf' );
	copy( $file, $tmp );
	$att = media_handle_sideload( array( 'name' => 'FLO_Oct2026.pdf', 'tmp_name' => $tmp ), 0, 'Facilitating Learning brochure (October 2026)' );
	if ( is_wp_error( $att ) ) {
		WP_CLI::warning( 'Brochure upload failed: ' . $att->get_error_message() );
		return $d['old_pdf'];
	}
	update_post_meta( $att, '_ez37_fl', 'FLO_Oct2026.pdf' );
	return (string) wp_get_attachment_url( $att );
}

/** The brochure block: page previews of the PDF beside a short pitch and download buttons (replaces the old embedded PDF viewer). */
function ezfl_pdf_html( string $url ): string {
	$m    = function_exists( 'ezh_media_dir' ) ? ezh_media_dir( 'facilitating', '_ez37_fl' ) : array();
	$p1   = $m['flo-brochure-1'] ?? '';
	$p2   = $m['flo-brochure-2'] ?? '';
	$imgs = '';
	if ( $p1 ) {
		$imgs .= '<a class="ezfl-bro__pg ezfl-bro__pg--1" href="' . esc_url( $url ) . '" target="_blank" rel="noopener"><img src="' . esc_url( $p1 ) . '" alt="Brochure page 1: programme overview" loading="lazy"></a>';
	}
	if ( $p2 ) {
		$imgs .= '<a class="ezfl-bro__pg ezfl-bro__pg--2" href="' . esc_url( $url ) . '" target="_blank" rel="noopener"><img src="' . esc_url( $p2 ) . '" alt="Brochure page 2: programme details" loading="lazy"></a>';
	}
	return '<div class="ezfl-bro"><div class="ezfl-bro__text"><span class="ezfl-bro__eyebrow">Programme brochure</span>'
		. '<h3>Take the programme with you</h3>'
		. '<p>The two-page brochure covers who the programme is for, what you will learn and how it runs. Download it to read offline or share with your team.</p>'
		. '<div class="ezfl-bro__btns"><a class="ez37-btn" href="' . esc_url( $url ) . '" download>Download the brochure (PDF)</a>'
		. '<a class="ez37-btn-outline" href="' . esc_url( $url ) . '" target="_blank" rel="noopener">Open in a new tab</a></div></div>'
		. '<div class="ezfl-bro__pages">' . $imgs . '</div>'
		. '<script>(function(){var w=document.currentScript.parentNode.querySelector(".ezfl-bro__pages");if(!w||window.matchMedia("(prefers-reduced-motion: reduce)").matches)return;var C=null,last=0;
function ctx(){if(!C){var A=window.AudioContext||window.webkitAudioContext;if(!A)return null;try{C=new A();}catch(e){return null;}}return C;}
function unlock(){var c=ctx();if(c&&c.state==="suspended")c.resume();}
["pointerdown","keydown","touchstart"].forEach(function(e){document.addEventListener(e,unlock,{once:true,passive:true});});
function swish(){var c=C;if(!c||c.state!=="running")return;var n=performance.now();if(n-last<350)return;last=n;
var d=0.26,len=Math.floor(c.sampleRate*d),b=c.createBuffer(1,len,c.sampleRate),o=b.getChannelData(0);for(var i=0;i<len;i++)o[i]=Math.random()*2-1;
var s=c.createBufferSource();s.buffer=b;var f=c.createBiquadFilter();f.type="bandpass";f.Q.value=1.2;var t=c.currentTime;f.frequency.setValueAtTime(500,t);f.frequency.exponentialRampToValueAtTime(3800,t+d);
var g=c.createGain();g.gain.setValueAtTime(0.0001,t);g.gain.exponentialRampToValueAtTime(0.16,t+0.07);g.gain.exponentialRampToValueAtTime(0.0001,t+d);
s.connect(f);f.connect(g);g.connect(c.destination);s.start(t);s.stop(t+d);}
w.querySelectorAll(".ezfl-bro__pg").forEach(function(a){a.addEventListener("mouseenter",swish);a.addEventListener("focus",swish);});})();</script></div>';
}

/** The enrolment form (Elementor Form widget). Field ids are what the emails and Submissions list use. */
function ezfl_form(): array {
	$d     = ezfl_data();
	$field = static function ( string $id, string $type, string $label, array $more = array() ): array {
		return array_merge(
			array(
				'_id'          => 'ezf_' . $id,
				'custom_id'    => $id,
				'field_type'   => $type,
				'field_label'  => $label,
				'placeholder'  => '',
				'required'     => 'true',
				'width'        => '100',
				'width_mobile' => '100',
			),
			$more
		);
	};
	$opt   = static fn( array $a ): string => implode( "\n", $a );
	$radio = static fn( array $a ): array => array( 'field_options' => implode( "\n", $a ), 'inline_list' => 'elementor-subgroup-inline' );
	$note  = static fn( string $id, string $html ): array => array(
		'_id'          => 'ezf_' . $id,
		'custom_id'    => $id,
		'field_type'   => 'html',
		'field_label'  => '',
		'field_html'   => $html,
		'required'     => '',
		'width'        => '100',
		'width_mobile' => '100',
	);

	$fields = array(
		$field( 'first_name', 'text', 'First Name', array( 'width' => '50' ) ),
		$field( 'last_name', 'text', 'Last Name', array( 'width' => '50' ) ),
		$field( 'organization', 'text', 'Organisation', array( 'required' => '' ) ),
		$field( 'job_title', 'text', 'Role/Job Title' ),
		$field( 'phone', 'tel', 'Contact No.', array( 'width' => '50' ) ),
		$field( 'email', 'email', 'Email Address', array( 'width' => '50' ) ),
		$field( 'gender', 'radio', 'Gender', $radio( array( 'Male', 'Female' ) ) ),
		$field( 'objective', 'textarea', 'What is the objective or purpose behind your decision to enrol in this course?', array( 'rows' => 4 ) ),
		$field( 'heard_about', 'select', 'How did you hear about the course?', array( 'field_options' => "- Select|\n" . $opt( array( 'LinkedIn', 'Facebook', 'Email', 'WhatsApp', 'Search Engine', 'Instagram', 'Referral', 'Webinar', 'Other' ) ) ) ),
		$field( 'heard_other', 'text', 'If you chose Other, please tell us how', array( 'required' => '' ) ),
		$field( 'referrer', 'text', 'Who referred you to this programme? (Please provide the full name.)', array( 'required' => '' ) ),
		$field( 'currency', 'radio', 'Preferred Payment Currency', $radio( array( 'Naira', 'USD', 'Other' ) ) ),
		$field( 'currency_other', 'text', 'If you chose Other, which currency?', array( 'required' => '' ) ),
		$field( 'payment_option', 'radio', 'Payment Options', $radio( array( 'Full Payment', '2 Instalments', '3 Instalments', '4 Instalments' ) ) ),
		$note( 'payment_note', '<p class="ezfl-note">Please note: instalments do not apply to the certification fee only.</p>' ),
		$field( 'enrolment_type', 'radio', 'Enrolment Type', array( 'field_options' => $opt( array( 'FLO Course only – $500', 'Certification only – $300', 'FLO Course + Certification – $800 (Course: $500 + Certification: $300)' ) ) ) ),
		$note( 'price_note', '<p class="ezfl-note">Please note: the prices above are exclusive of VAT. For the current exchange rate, see the Central Bank of Nigeria: <a href="https://www.cbn.gov.ng/rates/ExchRateByCurrency.html" target="_blank" rel="noopener">cbn.gov.ng/rates/ExchRateByCurrency.html</a>.</p>' ),
		$field( 'sponsor', 'radio', 'Sponsor', $radio( array( 'Self', 'Organisation', 'Other' ) ) ),
		$field( 'sponsor_other', 'text', 'If you chose Other, who is the sponsor?', array( 'required' => '' ) ),
		$note( 'invoice_note', '<p class="ezfl-subh">Who should the invoice be issued to?</p><p class="ezfl-note">Please provide the full name or organisation name as it should appear on the invoice.</p>' ),
		$field( 'invoice_name', 'text', 'Name', array( 'width' => '50' ) ),
		$field( 'invoice_org', 'text', 'Organisation', array( 'width' => '50', 'required' => '' ) ),
		$field( 'invoice_email', 'email', 'Email', array( 'width' => '50' ) ),
		$field( 'invoice_contact', 'tel', 'Contact', array( 'width' => '50', 'required' => '' ) ),
		$field( 'comments', 'textarea', 'Do you have any additional comments or information you would like us to know?', array( 'rows' => 4 ) ),
	);

	return ezn_widget(
		'form',
		array(
			'form_name'         => 'Facilitating Learning enrolment',
			'form_id'           => 'ez37_facilitating_learning',
			'form_fields'       => $fields,
			'input_size'        => 'md',
			'show_labels'       => 'yes',
			'mark_required'     => 'yes',
			'label_position'    => 'above',
			'column_gap'        => array( 'size' => 20, 'unit' => 'px' ),
			'row_gap'           => array( 'size' => 22, 'unit' => 'px' ),
			'button_text'       => 'Submit enrolment',
			'button_size'       => 'md',
			'submit_actions'    => array( 'save-to-database', 'email', 'email2' ),
			// Email to the EZ37 team: every field.
			'email_to'          => $d['notify'],
			'email_subject'     => 'New Facilitating Learning enrolment: [field id="first_name"] [field id="last_name"]',
			'email_content'     => '[all-fields]',
			'email_from_name'   => 'EZ37 Solutions website',
			'email_reply_to'    => '[field id="email"]',
			// Automatic acknowledgement to the person who enrolled.
			'email_to_2'        => '[field id="email"]',
			'email_subject_2'   => 'We have received your Facilitating Learning enrolment',
			'email_content_2'   => "Dear [field id=\"first_name\"],\n\nThank you for registering your interest in Facilitating Learning: Online & In-Person.\n\nWe have received your enrolment details (enrolment type: [field id=\"enrolment_type\"]; payment option: [field id=\"payment_option\"]). Our team will send an invoice to the details you gave us and will be in touch with the next steps.\n\nIf you have any questions, reply to this email or write to " . $d['notify'] . ".\n\nKind regards,\nEZ37 Solutions",
			'email_from_name_2' => 'EZ37 Solutions',
			'email_reply_to_2'  => $d['notify'],
			'success_message'   => 'Thank you for registering your interest in the programme. We have received your enrolment and will send your invoice to the details you provided. A confirmation has been emailed to you.',
			'error_message'     => 'Sorry, your enrolment could not be sent. Please try again or email ' . $d['notify'] . '.',
			'_css_classes'      => 'ezfl-form',
		)
	);
}

/** "Enrol" section (id #enrol): fees and payment details on the left, the form on the right. Same on both builds. */
function ezfl_section_enrol(): array {
	$d    = ezfl_data();
	$row  = static function ( string $label, string $value ): array {
		return ezn_con( array( ezn_heading( $label, 'div', 'ezfl-e__label ezn-t' ), ezn_text( '<p>' . $value . '</p>', 'ezfl-e__v ezn-t' ) ), 'ezfl-e__item' );
	};
	$info = array(
		ezn_heading( 'Fees and payment', 'h3', 'ezfl-e__ih ezn-t' ),
		$row( 'Course Fee', '$500' ),
		$row( 'Certification Fee', '$300' ),
		ezn_text( '<p>' . esc_html( $d['covers'] ) . '</p>', 'ezfl-e__note ezn-t' ),
		ezn_con( array(), 'ezfl-e__rule' ),
		ezn_heading( 'Bank transfer details', 'h3', 'ezfl-e__ih ezn-t' ),
	);
	foreach ( $d['bank'] as $b ) {
		$info[] = $row( $b[0], esc_html( $b[1] ) );
	}
	$info[] = ezn_text( '<p>You do not pay online. After you enrol, we send an invoice to the person or organisation you name on the form.</p>', 'ezfl-e__note ezn-t' );

	return ezn_section(
		'ezfl-e',
		array(
			ezn_con(
				array(
					ezn_con(
						array(
							ezn_heading( 'Enrol in Facilitating Learning', 'h2', 'ezfl-e__h ezn-t' ),
							ezn_text( '<p>Thank you for registering your interest in the programme. Complete the form below and our team will send your invoice.</p>', 'ezfl-e__lead ezn-t' ),
						),
						'ezfl-e__head'
					),
					ezn_con(
						array(
							ezn_con( $info, 'ezfl-e__info' ),
							ezn_con( array( ezn_heading( 'Enrolment form', 'h3', 'ezfl-e__fh ezn-t' ), ezfl_form() ), 'ezfl-e__formcol' ),
						),
						'ezfl-e__card',
						array( 'flex_direction' => 'row' )
					),
				),
				'ezfl-e__wrap',
				array( '_element_id' => 'enrol' )
			),
		)
	);
}
