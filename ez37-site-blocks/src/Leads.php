<?php
/**
 * Lead forms: "Get our services brochure" and "Register your interest in ICE2028".
 *
 * - Brochure: the visitor always gets the brochure by email (attached; never opened on the page). Every request is saved
 *   in Brevo; only people who ticked the box are also added to the mailing list.
 * - Every brochure request also needs "How did you hear about us?" (required) and is kept on this website as a private "Lead" entry
 *   (lead source, form, page, UTM tags, date). Brevo is not used for lead sources.
 * - ICE2028: name, email and organisation go to their own Brevo list.
 * - Invoice request ("My organisation is paying", Enrol on a programme page): organisation, contact, email, programme, number of people and an optional
 *   purchase order number. Kept as a private "Lead" entry and emailed to the EZ37 team; the contact gets a short acknowledgement. Not sent to Brevo.
 *
 * Brevo settings are NOT stored in the code. Put them in wp-config.php (or the server environment):
 *   EZ37_BREVO_API_KEY            Brevo API key (v3). Never commit it.
 *   EZ37_BREVO_LIST_BROCHURE      numeric id of the list "Brochure requests"
 *   EZ37_BREVO_LIST_MAILING       numeric id of the list "Mailing list"
 *   EZ37_BREVO_LIST_ICE2028       numeric id of the list "ICE2028 interest"
 *   EZ37_BREVO_ORG_ATTRIBUTE      optional, Brevo attribute that holds the organisation (default COMPANY)
 *   EZ37_LEADS_NOTIFY_TO          who receives invoice requests (an email address). Without it the WordPress admin email is used.
 * Without an API key the forms still work (the brochure is still emailed) and Brevo is skipped with a log line.
 *
 * @package EZ37\Blocks
 */

declare( strict_types=1 );

namespace EZ37\Blocks;

defined( 'ABSPATH' ) || exit;

final class Leads {

	private const NS             = 'ez37/v1';
	private const RATE_LIMIT     = 6;    // submissions per IP per hour.
	private const RATE_WINDOW    = 3600;
	private const BREVO_ENDPOINT = 'https://api.brevo.com/v3/contacts';

	public static function boot(): void {
		add_action( 'init', array( self::class, 'register_post_type' ) );
		add_action( 'rest_api_init', array( self::class, 'routes' ) );
		add_action( 'wp_enqueue_scripts', array( self::class, 'enqueue' ), 110 );
	}

	public static function enqueue(): void {
		$file = EZ37_BLOCKS_DIR . 'assets/leads.js';
		if ( ! is_readable( $file ) ) {
			return;
		}
		wp_enqueue_script( 'ez37-leads', EZ37_BLOCKS_URL . 'assets/leads.js', array(), (string) filemtime( $file ), true );
		wp_localize_script( 'ez37-leads', 'ez37Leads', array( 'rest' => esc_url_raw( rest_url( self::NS . '/' ) ) ) );
	}

	public static function routes(): void {
		foreach ( array( 'brochure' => 'handle_brochure', 'ice2028' => 'handle_ice', 'invoice' => 'handle_invoice' ) as $path => $cb ) {
			register_rest_route(
				self::NS,
				'/' . $path,
				array(
					'methods'             => 'POST',
					'callback'            => array( self::class, $cb ),
					'permission_callback' => '__return_true', // public form; protected by honeypot, rate limit and server-side validation.
				)
			);
		}
	}

	/** Public URL of the Expo report (also used by the announcement bar and the ICE section). */
	public static function expo_report_url(): string {
		return EZ37_BLOCKS_URL . 'assets/docs/from-coaching-to-business-impact-2026.pdf';
	}

	/* ------------------------------------------------------------------ handlers */

	public static function handle_brochure( \WP_REST_Request $req ) {
		$in = self::read_input( $req );
		if ( $in instanceof \WP_REST_Response ) {
			return $in;
		}
		$consent = ! empty( $req->get_param( 'consent' ) ) && '0' !== (string) $req->get_param( 'consent' );
		$src = self::read_source( $req );
		if ( $src instanceof \WP_REST_Response ) {
			return $src;
		}
		self::store_entry( 'brochure', $in, $src, $consent, $req );

		// 1. Save in Brevo (every request); mailing list only when the box was ticked. A Brevo problem never blocks the email.
		$lists = array_filter( array( self::list_id( 'EZ37_BREVO_LIST_BROCHURE' ) ) );
		if ( $consent ) {
			$lists[] = self::list_id( 'EZ37_BREVO_LIST_MAILING' );
			$lists   = array_filter( $lists );
		}
		self::brevo_save( $in['email'], $in['name'], $in['org'], array_values( $lists ) );

		// 2. Email the brochure.
		if ( ! self::send_brochure( $in['email'], $in['name'] ) ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'We could not send the email just now. Please try again in a few minutes, or email info@ez37solutions.org.' ), 500 );
		}
		return new \WP_REST_Response( array( 'ok' => true, 'message' => 'Thank you. We have emailed you the brochure. Please check your inbox (and your spam folder).' ), 200 );
	}

	public static function handle_ice( \WP_REST_Request $req ) {
		$in = self::read_input( $req );
		if ( $in instanceof \WP_REST_Response ) {
			return $in;
		}
		$list = self::list_id( 'EZ37_BREVO_LIST_ICE2028' );
		self::brevo_save( $in['email'], $in['name'], $in['org'], $list ? array( $list ) : array() );
		return new \WP_REST_Response( array( 'ok' => true, 'message' => 'Thank you. We will tell you as soon as ICE2028 details are ready.' ), 200 );
	}

	/** Programmes an organisation can ask an invoice for (same names as the Enrol on a programme page). */
	private const INVOICE_PROGRAMMES = array(
		'Professional Coach Certification Programme',
		'Advanced Coach Certification Programme',
		'Mentor Coach Specialization (MCS) Training',
		'Advanced Mentor Coaching Mastery Programme',
	);

	public static function handle_invoice( \WP_REST_Request $req ) {
		$in = self::read_input( $req );
		if ( $in instanceof \WP_REST_Response ) {
			return $in;
		}
		if ( '' === $in['org'] ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Please enter your organisation.' ), 422 );
		}
		$programme = sanitize_text_field( (string) $req->get_param( 'programme' ) );
		if ( ! in_array( $programme, self::INVOICE_PROGRAMMES, true ) ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Please choose a programme.' ), 422 );
		}
		$people_raw = trim( (string) $req->get_param( 'people' ) );
		$people     = ctype_digit( $people_raw ) ? (int) $people_raw : 0;
		if ( $people < 1 || $people > 500 ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Please enter how many people will attend (a whole number, 1 to 500).' ), 422 );
		}
		$po = sanitize_text_field( (string) $req->get_param( 'po' ) );
		if ( mb_strlen( $po ) > 60 ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Please shorten the purchase order number.' ), 422 );
		}

		self::store_entry(
			'invoice',
			$in,
			array( 'source' => '', 'referrer' => '', 'other' => '' ),
			false,
			$req,
			array( 'programme' => $programme, 'people' => (string) $people, 'po_number' => $po )
		);

		// Tell the EZ37 team (best effort: the request is already saved under Leads in WordPress).
		$to = trim( self::setting( 'EZ37_LEADS_NOTIFY_TO' ) );
		if ( '' === $to || ! is_email( $to ) ) {
			$to = (string) get_option( 'admin_email' );
			error_log( '[EZ37 leads] EZ37_LEADS_NOTIFY_TO is not set: invoice request sent to the WordPress admin email.' ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		}
		$lines = array(
			'A new invoice request was received from the Enrol on a programme page. Nothing has been charged.',
			'',
			'Organisation: ' . $in['org'],
			'Contact name: ' . $in['name'],
			'Email: ' . $in['email'],
			'Programme: ' . $programme,
			'Number of people: ' . $people,
			'Purchase order number: ' . ( '' !== $po ? $po : 'none given' ),
			'',
			'Next step: send a quotation or an invoice. The request is also listed under Leads in WordPress.',
		);
		$sent = wp_mail( $to, 'Invoice request: ' . $programme . ' (' . $in['org'] . ')', implode( "\n", $lines ), array( 'Content-Type: text/plain; charset=UTF-8', 'Reply-To: ' . $in['email'] ) );
		if ( ! $sent ) {
			error_log( '[EZ37 leads] The invoice request notice could not be emailed (the request is saved under Leads).' ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		}

		// Short acknowledgement to the contact.
		$first = trim( (string) strtok( $in['name'], ' ' ) );
		wp_mail(
			$in['email'],
			'We have received your invoice request',
			"Hello {$first},\n\nThank you. We have received your request for an invoice for {$programme} ({$people} " . ( 1 === $people ? 'person' : 'people' ) . ").\n\nWe will send you a quotation or an invoice shortly.\n\nThe EZ37 Solutions team\n",
			array( 'Content-Type: text/plain; charset=UTF-8' )
		);

		return new \WP_REST_Response( array( 'ok' => true, 'message' => 'Thank you. We have your request and will send you a quotation or an invoice shortly.' ), 200 );
	}

	/* ------------------------------------------------------------------ helpers */

	/** Validates the common fields. Returns the clean values, or an error response. */
	private static function read_input( \WP_REST_Request $req ) {
		// Honeypot: real visitors never fill this hidden field.
		if ( '' !== trim( (string) $req->get_param( 'website' ) ) ) {
			return new \WP_REST_Response( array( 'ok' => true, 'message' => 'Thank you.' ), 200 ); // pretend success to bots.
		}
		if ( self::rate_limited() ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Too many requests from your connection. Please try again later.' ), 429 );
		}
		$name  = sanitize_text_field( (string) $req->get_param( 'name' ) );
		$email = sanitize_email( (string) $req->get_param( 'email' ) );
		$org   = sanitize_text_field( (string) $req->get_param( 'org' ) );
		if ( '' === $name || mb_strlen( $name ) > 100 ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Please enter your name.' ), 422 );
		}
		if ( ! is_email( $email ) || strlen( $email ) > 190 ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Please enter a valid email address.' ), 422 );
		}
		if ( mb_strlen( $org ) > 150 ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Please shorten the organisation name.' ), 422 );
		}
		return array( 'name' => $name, 'email' => $email, 'org' => $org );
	}

	/** Lead sources, same list and order as the forms (bin/lib/ezh-lib.php ezh_lead_sources()). */
	private const SOURCES = array( 'LinkedIn', 'Facebook', 'Instagram', 'YouTube', 'TikTok', 'WhatsApp', 'Email', 'Search engine', 'Webinar', 'Event or Expo', 'Referral', 'Other' );

	/** The lead sources, for the form shortcode. @return string[] */
	public static function sources(): array {
		return self::SOURCES;
	}

	/** Validates "How did you hear about us?" (required). Returns the clean values or an error response. */
	private static function read_source( \WP_REST_Request $req ) {
		$source = sanitize_text_field( (string) $req->get_param( 'source' ) );
		if ( ! in_array( $source, self::SOURCES, true ) ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Please tell us how you heard about us.' ), 422 );
		}
		$out = array( 'source' => $source, 'referrer' => '', 'other' => '' );
		if ( 'Referral' === $source ) {
			$first = sanitize_text_field( (string) $req->get_param( 'ref_first' ) );
			$last  = sanitize_text_field( (string) $req->get_param( 'ref_last' ) );
			if ( '' === $first || '' === $last || mb_strlen( $first ) > 60 || mb_strlen( $last ) > 60 ) {
				return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Please enter the first and last name of the person who referred you.' ), 422 );
			}
			$out['referrer'] = $first . ' ' . $last;
		} elseif ( 'Other' === $source ) {
			$other = sanitize_text_field( (string) $req->get_param( 'source_other' ) );
			if ( '' === $other || mb_strlen( $other ) > 100 ) {
				return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Please tell us how you heard about us.' ), 422 );
			}
			$out['other'] = $other;
		}
		return $out;
	}

	/** Keeps every request on this website (not in Brevo): a private "Lead" entry with the lead source, form name, page, UTM tags and date. */
	private static function store_entry( string $form, array $in, array $src, bool $consent, \WP_REST_Request $req, array $extra = array() ): void {
		$id = wp_insert_post(
			array(
				'post_type'   => 'ez37_lead',
				'post_status' => 'private',
				'post_title'  => $in['name'] . ' <' . $in['email'] . '>',
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			error_log( '[EZ37 leads] Could not store the entry: ' . $id->get_error_message() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			return;
		}
		$meta = array(
			'form'         => $form,
			'name'         => $in['name'],
			'email'        => $in['email'],
			'organisation' => $in['org'],
			'lead_source'  => $src['source'],
			'referred_by'  => $src['referrer'],
			'source_other' => $src['other'],
			'news_consent' => $consent ? 'yes' : 'no',
			'page'         => sanitize_text_field( (string) $req->get_param( 'page' ) ),
			'utm_source'   => sanitize_text_field( (string) $req->get_param( 'utm_source' ) ),
			'utm_medium'   => sanitize_text_field( (string) $req->get_param( 'utm_medium' ) ),
			'utm_campaign' => sanitize_text_field( (string) $req->get_param( 'utm_campaign' ) ),
		);
		foreach ( $extra as $k => $v ) {
			$meta[ $k ] = $v; // form-specific answers (for example the invoice request: programme, people, po_number).
		}
		foreach ( $meta as $k => $v ) {
			update_post_meta( $id, '_ez37_' . $k, $v );
		}
	}

	/** Admin list "Leads" (entries are created by the forms; no public pages). */
	public static function register_post_type(): void {
		register_post_type(
			'ez37_lead',
			array(
				'labels'          => array( 'name' => 'Leads', 'singular_name' => 'Lead' ),
				'public'          => false,
				'show_ui'         => true,
				'show_in_menu'    => true,
				'menu_icon'       => 'dashicons-email-alt',
				'supports'        => array( 'title' ),
				'capability_type' => 'post',
				'capabilities'    => array( 'create_posts' => 'do_not_allow' ),
				'map_meta_cap'    => true,
			)
		);
	}

	private static function rate_limited(): bool {
		$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( (string) $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
		$key = 'ez37_lead_' . md5( $ip );
		$n   = (int) get_transient( $key );
		if ( $n >= self::RATE_LIMIT ) {
			return true;
		}
		set_transient( $key, $n + 1, self::RATE_WINDOW );
		return false;
	}

	private static function setting( string $name ): string {
		if ( defined( $name ) ) {
			return (string) constant( $name );
		}
		$env = getenv( $name );
		return false === $env ? '' : (string) $env;
	}

	private static function list_id( string $name ): int {
		return (int) self::setting( $name );
	}

	/**
	 * Creates or updates a contact in Brevo (POST /v3/contacts with updateEnabled).
	 *
	 * @param int[] $list_ids Brevo list ids the contact should be in.
	 */
	private static function brevo_save( string $email, string $name, string $org, array $list_ids ): void {
		$key = self::setting( 'EZ37_BREVO_API_KEY' );
		if ( '' === $key ) {
			error_log( '[EZ37 leads] Brevo is not configured (EZ37_BREVO_API_KEY missing): contact not saved.' ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			return;
		}
		$org_attr = self::setting( 'EZ37_BREVO_ORG_ATTRIBUTE' );
		$org_attr = '' !== $org_attr ? $org_attr : 'COMPANY';

		$attrs = array( 'FIRSTNAME' => $name );
		if ( '' !== $org ) {
			$attrs[ $org_attr ] = $org;
		}
		$body = array( 'email' => $email, 'attributes' => $attrs, 'updateEnabled' => true );
		if ( $list_ids ) {
			$body['listIds'] = $list_ids;
		}

		$code = self::brevo_post( $key, $body );
		if ( 400 === $code && isset( $attrs[ $org_attr ] ) ) {
			// The organisation attribute may not exist in this Brevo account yet: save the contact without it.
			unset( $body['attributes'][ $org_attr ] );
			$code = self::brevo_post( $key, $body );
		}
		if ( $code < 200 || $code >= 300 ) {
			error_log( '[EZ37 leads] Brevo returned HTTP ' . $code . ' when saving a contact.' ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		}
	}

	private static function brevo_post( string $key, array $body ): int {
		$res = wp_remote_post(
			self::BREVO_ENDPOINT,
			array(
				'timeout' => 12,
				'headers' => array(
					'api-key'      => $key,
					'accept'       => 'application/json',
					'content-type' => 'application/json',
				),
				'body'    => wp_json_encode( $body ),
			)
		);
		return is_wp_error( $res ) ? 0 : (int) wp_remote_retrieve_response_code( $res );
	}

	private static function send_brochure( string $email, string $name ): bool {
		$path = (string) apply_filters( 'ez37_brochure_path', EZ37_BLOCKS_DIR . 'assets/docs/ez37-services-brochure.pdf' );
		$attach = is_readable( $path ) ? array( $path ) : array();
		if ( ! $attach ) {
			error_log( '[EZ37 leads] Brochure file not found: ' . $path ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			return false;
		}
		$first = esc_html( trim( (string) strtok( $name, ' ' ) ) );
		$msg   = '<p>Hello ' . $first . ',</p><p>Thank you for your interest in EZ37 Solutions. Your services brochure is attached to this email.</p>'
			. '<p>If you would like to talk through how we can support you or your organisation, you are welcome to <a href="https://calendly.com/patricia-akinlotan/30-minutes-contact-meeting">book a consultation</a>.</p>'
			. '<p>Warm regards,<br>The EZ37 Solutions team</p>';
		return (bool) wp_mail( $email, 'Your EZ37 Solutions services brochure', $msg, array( 'Content-Type: text/html; charset=UTF-8' ), $attach );
	}
}
