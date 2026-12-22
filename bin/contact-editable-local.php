<?php
/**
 * EZ37 redesign — build the CONTACT (editable) page. LOCAL DEVELOPMENT ONLY.
 *
 * Same content and look as bin/contact-local.php (left untouched). Addresses, email, phone and social links are native
 * widgets. The message form is the Elementor Form widget (PRO Elements here, Elementor Pro on a normal site), so fields
 * can be added, removed and reordered in the editor. On submit it saves the message (Elementor > Submissions) AND emails it.
 *
 * Run after header-footer-local.php:
 *   ddev exec wp --path=/var/www/html/wordpress eval-file /var/www/html/bin/contact-editable-local.php
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit( "Run this with WP-CLI eval-file.\n" );
}
if ( ! class_exists( '\Elementor\Plugin' ) ) {
	WP_CLI::error( 'Elementor is not active.' );
}
if ( 'local' !== wp_get_environment_type() && false === strpos( home_url(), 'ddev.site' ) ) {
	WP_CLI::error( 'Refusing to run: this does not look like the local DDEV site.' );
}

require_once __DIR__ . '/lib/ezh-lib.php';
require_once __DIR__ . '/lib/ezn-lib.php';
require_once __DIR__ . '/lib/ezsv-lib.php';

$page = get_page_by_path( 'contact-us-editable-v2', OBJECT, 'page' );
if ( ! $page ) {
	$new = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'private', 'post_title' => 'Contact Us (editable)', 'post_name' => 'contact-us-editable-v2' ) );
	if ( is_wp_error( $new ) || ! $new ) {
		WP_CLI::error( 'Could not create the page contact-us-editable-v2.' );
	}
	update_post_meta( $new, '_wp_page_template', 'elementor_header_footer' );
	$page = get_post( $new );
}

/* ------------------------------------------------------------------- data (same as contact-local.php) */
$emails   = array( 'info@ez37solutions.org', 'coaching@ezcoaching.org' );
$phones   = array( '+44 7553 856948', '+234 813 089 8773', '+234 809 788 1001' );
$offices  = array(
	array( 'Ibadan', 'Block 3, Plot 2, Road B, Off Oba Abimbola Way, Agodi GRA, Ibadan, Oyo State.' ),
	array( 'Lagos', '17A, Chibo Ofodile Cl, Unit 3B, Eti-Osa, Lekki Phase 1, Lagos State.' ),
	array( 'London', '71-75 Shelton Street, Covent Garden, London WC2H 9JQ.' ),
);
$services = array( 'Assessments', 'Coaching', 'HR Advisory', 'Public Sector Solutions', 'Facilitation and Learning', 'Coaching programmes and certification', 'Not sure yet' );
$calendly = ezh_calendly_url();
$social   = array(
	array( 'fab fa-facebook-f', '#' ),
	array( 'fab fa-youtube', 'https://www.youtube.com/@ez37solutionsltd' ),
	array( 'fab fa-linkedin-in', '#' ),
	array( 'fab fa-instagram', '#' ),
);

$imgs = ezh_media_dir( 'about', '_ez37_about' );
$bg   = $imgs['who-we-are'] ?? ( $imgs['hero-workshop'] ?? '' ); // same image as the About hero banner
$side = $imgs['hero-workshop'] ?? ( $imgs['inset'] ?? '' );

/* ------------------------------------------------------------------- info panel */
$icon = static function ( string $fa ): array {
	return ezn_widget(
		'icon',
		array(
			'selected_icon' => array( 'value' => $fa, 'library' => 0 === strpos( $fa, 'far ' ) ? 'fa-regular' : 'fa-solid' ),
			'_css_classes'  => 'ezc2__ico',
		)
	);
};
$item = static function ( string $fa, string $label, string $html ) use ( $icon ): array {
	return ezn_con(
		array(
			$icon( $fa ),
			ezn_con( array( ezn_heading( $label, 'div', 'ezc2__label ezn-t' ), ezn_text( '<p>' . $html . '</p>', 'ezc2__v ezn-t' ) ), 'ezc2__txt' ),
		),
		'ezc2__item',
		array( 'flex_direction' => 'row' )
	);
};

$info = array( ezn_heading( 'Get in touch', 'h3', 'ezc2__ih ezn-t' ) );
foreach ( $offices as $o ) {
	$info[] = $item( 'fas fa-map-marker-alt', $o[0], esc_html( $o[1] ) );
}
$em = array();
foreach ( $emails as $e ) {
	$em[] = '<a href="mailto:' . esc_attr( $e ) . '">' . esc_html( $e ) . '</a>';
}
$ph = array();
foreach ( $phones as $p ) {
	$ph[] = '<a href="tel:' . esc_attr( preg_replace( '/[^0-9+]/', '', $p ) ) . '">' . esc_html( $p ) . '</a>';
}
$info[] = $item( 'far fa-envelope', 'Email', implode( '<br>', $em ) );
$info[] = $item( 'fas fa-phone', 'Phone', implode( '<br>', $ph ) );
$info[] = ezn_con( array(), 'ezc2__rule' );
$info[] = ezn_text( '<p>You can also schedule a call with our team. Choose a date and time that works best for you.</p>', 'ezc2__note ezn-t' );
$info[] = ezn_button( 'Schedule a call', $calendly, 'ezc2-call', true );
$soc    = array();
foreach ( $social as $s ) {
	$soc[] = ezn_widget(
		'icon',
		array(
			'selected_icon' => array( 'value' => $s[0], 'library' => 'fa-brands' ),
			'link'          => array( 'url' => $s[1], 'is_external' => '#' === $s[1] ? '' : 'on', 'nofollow' => '', 'custom_attributes' => '' ),
			'_css_classes'  => 'ezc2__soc',
		)
	);
}
$info[] = ezn_con( $soc, 'ezc2__social', array( 'flex_direction' => 'row' ) );

$info_settings = array( 'flex_direction' => 'column' );
if ( $side ) {
	$info_settings += array(
		'background_background'         => 'classic',
		'background_color'              => '#19233e',
		'background_image'              => array( 'url' => $side, 'id' => (int) attachment_url_to_postid( $side ) ),
		'background_position'           => 'center center',
		'background_size'               => 'cover',
		'background_repeat'             => 'no-repeat',
		// Same gradient as the normal page, over the photo (opacity 1: Elementor's default overlay opacity is 0.5, which made it too light).
		'background_overlay_background'     => 'gradient',
		'background_overlay_color'          => 'rgba(25, 35, 62, 0.95)',
		'background_overlay_color_stop'     => array( 'unit' => '%', 'size' => 0 ),
		'background_overlay_color_b'        => 'rgba(52, 36, 118, 0.92)',
		'background_overlay_color_b_stop'   => array( 'unit' => '%', 'size' => 100 ),
		'background_overlay_gradient_type'  => 'linear',
		'background_overlay_gradient_angle' => array( 'unit' => 'deg', 'size' => 160 ),
		'background_overlay_opacity'        => array( 'unit' => 'px', 'size' => 1 ),
	);
} else {
	$info_settings += array( 'background_background' => 'classic', 'background_color' => '#19233e' );
}

/* ------------------------------------------------------------------- form (Elementor Form widget) */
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
$form = ezn_widget(
	'form',
	array(
		'form_name'            => 'Contact form',
		'form_id'              => 'ez37_contact',
		'form_fields'          => array(
			$field( 'name', 'text', 'Name', array( 'placeholder' => 'Your name', 'width' => '50' ) ),
			$field( 'email', 'email', 'Email', array( 'placeholder' => 'you@company.com', 'width' => '50' ) ),
			$field( 'service', 'select', 'What service are you interested in?', array( 'field_options' => "- Select|\n" . implode( "\n", $services ) ) ),
			$field( 'message', 'textarea', 'Message', array( 'placeholder' => 'Type your message...', 'rows' => 5 ) ),
		),
		'input_size'           => 'md',
		'show_labels'          => 'yes',
		'mark_required'        => '',
		'column_gap'           => array( 'size' => 20, 'unit' => 'px' ),
		'row_gap'              => array( 'size' => 20, 'unit' => 'px' ),
		'button_text'          => 'Send message',
		'button_size'          => 'md',
		'submit_actions'       => array( 'save-to-database', 'email' ),
		'email_to'             => $emails[0],
		'email_subject'        => 'New message from the EZ37 website: [field id="name"]',
		'email_content'        => '[all-fields]',
		'email_from_name'      => 'EZ37 Solutions website',
		'email_reply_to'       => '[field id="email"]',
		'success_message'      => 'Thank you. Your message has been sent and we will be in touch shortly.',
		'error_message'        => 'Sorry, your message could not be sent. Please try again or email us directly.',
		'_css_classes'         => 'ezc2-form',
	)
);

/* ------------------------------------------------------------------- page */
$sections   = array();
/* 22 Dec 2026: hero follows the About page (navy, photo placeholder on the right). The rest of the page is unchanged. */
$hero = array(
	'ezbc-hero ezbc-hero--plain ezbc-hero--slim',
	'<span class="ezs-navflat" hidden></span><div class="ezbc-wrap ezbc-hero__grid"><div class="ezbc-hero__text"><p class="ezbc-eyebrow">Contact</p><h1>Contact Us</h1><p>Get in touch with the EZ37 team.</p></div></div>',
);
$sections[] = ezn_section( $hero[0], array( ezn_widget( 'html', array( 'html' => $hero[1] ) ) ) );
$sections[] = ezn_section(
	'ezc2',
	array(
		ezn_con(
			array(
				ezn_con(
					array(
						ezn_heading( 'Contact EZ37 Solutions', 'h2', 'ezc2__h ezn-t' ),
						ezn_text( '<p>Work with a leadership and coaching partner to elevate your team&rsquo;s performance. Share your business or personal challenges in our booking form so we can serve you best.</p>', 'ezc2__lead ezn-t' ),
					),
					'ezc2__head'
				),
				ezn_con(
					array(
						ezn_con( $info, 'ezc2__info', $info_settings ),
						ezn_con( array( ezn_heading( 'Send us a message', 'h3', 'ezc2__fh ezn-t' ), $form ), 'ezc2__formcol' ),
					),
					'ezc2__card',
					array( 'flex_direction' => 'row' )
				),
			),
			'ezc2__wrap',
			array( '_element_id' => 'ezct' )
		),
	)
);

ezn_save_page( $page->ID, $sections, 'contact' );

WP_CLI::success( 'Contact (editable) built: ' . get_permalink( $page->ID ) );
