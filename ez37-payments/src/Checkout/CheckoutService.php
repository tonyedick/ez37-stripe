<?php
/**
 * Starts a Stripe Checkout.
 *
 * @package EZ37\Payments
 */

declare( strict_types=1 );

namespace EZ37\Payments\Checkout;

use EZ37\Payments\Agreements\AgreementCatalogue;
use EZ37\Payments\Config;
use EZ37\Payments\Email\InvoiceRequestMailer;
use EZ37\Payments\Transactions\PaymentStatus;
use EZ37\Payments\Offerings\Offering;
use EZ37\Payments\Offerings\OfferingCatalogue;
use EZ37\Payments\Stripe\GatewayException;
use EZ37\Payments\Stripe\StripeGateway;
use EZ37\Payments\Support\Logger;
use EZ37\Payments\Transactions\TransactionRepository;

/**
 * Turns validated input into a pending transaction and a Stripe Checkout Session.
 *
 * Price authority: the amount, currency and Stripe Price come only from the
 * offering configuration, and the Stripe Price is checked against that
 * configuration before any session is created.
 *
 * This class never marks anything as paid. Only verified webhooks do (Phase 4).
 */
final class CheckoutService {

	/**
	 * Checkout Session lifetime. Stripe allows 30 minutes to 24 hours.
	 */
	public const SESSION_LIFETIME = 3600;

	/** Payment links emailed by the team stay open almost as long as Stripe allows (24 hours is the maximum). */
	public const PAYMENT_LINK_LIFETIME = 86100;

	/**
	 * How long a successful Price check is cached.
	 */
	public const PRICE_CHECK_TTL = 3600;

	/**
	 * Enrolment field that decides how the customer pays, and the one value that goes to Stripe.
	 * Any other answer (instalments, other) is recorded and invoiced by the EZ37 team.
	 */
	public const PAYMENT_OPTION_FIELD = 'payment_option';
	public const PAY_NOW_VALUE        = 'Full payment';

	/**
	 * Constructor.
	 *
	 * @param Config                $config       Configuration.
	 * @param OfferingCatalogue     $catalogue    Offerings.
	 * @param StripeGateway         $gateway      Stripe API boundary.
	 * @param TransactionRepository $transactions Transaction storage.
	 * @param Logger                $logger       Logger.
	 * @param AgreementCatalogue|null $agreements Agreements (needed only by offerings that require one).
	 */
	public function __construct(
		private readonly Config $config,
		private readonly OfferingCatalogue $catalogue,
		private readonly StripeGateway $gateway,
		private readonly TransactionRepository $transactions,
		private readonly Logger $logger,
		private readonly ?AgreementCatalogue $agreements = null,
		private readonly ?InvoiceRequestMailer $invoice_mailer = null
	) {}

	/**
	 * Whether this submission asks for an invoice instead of paying by card now.
	 *
	 * True only for offerings that have the payment-option field, when the (server-side) answer
	 * is anything other than full payment. The value is checked against the configured options later.
	 *
	 * @param CheckoutInput $input Validated customer input.
	 */
	public function wants_invoice( CheckoutInput $input ): bool {
		$offering = $this->catalogue->find( $input->offering_key );
		if ( null === $offering || ! $offering->active || null === $this->invoice_mailer ) {
			return false;
		}

		// Request-first offerings never charge on this form: the team confirms the place, then sends the payment link.
		if ( $offering->confirm_first ) {
			return true;
		}

		foreach ( $offering->enrolment_fields as $field ) {
			if ( self::PAYMENT_OPTION_FIELD === $field['key'] ) {
				$answer = $input->enrolment[ self::PAYMENT_OPTION_FIELD ] ?? '';
				return '' !== $answer && self::PAY_NOW_VALUE !== $answer;
			}
		}

		return false;
	}

	/**
	 * Whether this submission is a registration for a free offering (no payment, no Stripe).
	 *
	 * @param CheckoutInput $input Validated customer input.
	 */
	public function is_free_registration( CheckoutInput $input ): bool {
		$offering = $this->catalogue->find( $input->offering_key );

		return null !== $offering && $offering->active && $offering->free && null !== $this->invoice_mailer;
	}

	/**
	 * Record a free registration and tell the team and the customer. Returns the page to show.
	 *
	 * @param CheckoutInput $input Validated customer input.
	 *
	 * @throws CheckoutException When the form or agreement is invalid, or the registration cannot be stored.
	 */
	public function register_free( CheckoutInput $input ): string {
		$offering = $this->catalogue->find( $input->offering_key );
		if ( null === $offering || ! $offering->active || ! $offering->free || null === $this->invoice_mailer ) {
			throw new CheckoutException( CheckoutException::UNAVAILABLE, 'Offering unknown, inactive or not free.' );
		}

		$enrolment = EnrolmentForm::validate( $offering->enrolment_fields, $input->enrolment );
		$agreement = $this->accepted_agreement( $offering, $input );

		try {
			$transaction = $this->transactions->create_pending( $offering, '', $this->config->mode(), $input->name, $input->email, $enrolment, $agreement, PaymentStatus::Registered );
		} catch ( \RuntimeException $e ) {
			$this->logger->error( 'Could not store registration.', array( 'exception' => $e ) );
			throw new CheckoutException( CheckoutException::STRIPE_ERROR, 'Database error.', $e );
		}

		$this->logger->info(
			'Free registration received.',
			array(
				'transaction' => $transaction['public_id'],
				'offering'    => $offering->key,
			)
		);

		// Emails never block the customer: failures are logged by the mailer.
		$this->invoice_mailer->send_registration( $offering, $input->name, $input->email, $enrolment, $transaction['public_id'] );

		return add_query_arg( 'offering', rawurlencode( $offering->key ), home_url( '/enrolment-received/' ) );
	}

	/**
	 * Record an invoice request (no payment) and tell the team and the customer. Returns the page to show.
	 *
	 * @param CheckoutInput $input Validated customer input.
	 *
	 * @throws CheckoutException When the form or agreement is invalid, or the request cannot be stored.
	 */
	public function request_invoice( CheckoutInput $input ): string {
		$offering = $this->catalogue->find( $input->offering_key );
		if ( null === $offering || ! $offering->active || null === $this->invoice_mailer ) {
			throw new CheckoutException( CheckoutException::UNAVAILABLE, 'Offering unknown or inactive.' );
		}

		$enrolment = EnrolmentForm::validate( $offering->enrolment_fields, $input->enrolment );
		$agreement = $this->accepted_agreement( $offering, $input );

		try {
			$transaction = $this->transactions->create_pending( $offering, '', $this->config->mode(), $input->name, $input->email, $enrolment, $agreement, PaymentStatus::InvoiceRequested );
		} catch ( \RuntimeException $e ) {
			$this->logger->error( 'Could not store invoice request.', array( 'exception' => $e ) );
			throw new CheckoutException( CheckoutException::STRIPE_ERROR, 'Database error.', $e );
		}

		$this->logger->info(
			'Invoice requested.',
			array(
				'transaction' => $transaction['public_id'],
				'offering'    => $offering->key,
				'option'      => $enrolment[ self::PAYMENT_OPTION_FIELD ] ?? '',
			)
		);

		// Emails never block the customer: failures are logged by the mailer.
		$this->invoice_mailer->send( $offering, $input->name, $input->email, $enrolment, $transaction['public_id'] );

		return add_query_arg( 'offering', rawurlencode( $offering->key ), home_url( '/enrolment-received/' ) );
	}

	/**
	 * Start a checkout and return the Stripe-hosted Checkout URL.
	 *
	 * @param CheckoutInput $input Validated customer input.
	 *
	 * @throws CheckoutException When checkout cannot start; reason says why.
	 */
	public function start( CheckoutInput $input ): string {
		if ( ! $this->config->can_accept_payments() ) {
			throw new CheckoutException( CheckoutException::DISABLED, 'Checkout is disabled or misconfigured.' );
		}

		if ( $this->config->is_live() && ! self::site_uses_https() ) {
			throw new CheckoutException( CheckoutException::DISABLED, 'Live payments require the site URL to use https.' );
		}

		$mode     = $this->config->mode();
		$offering = $this->catalogue->find( $input->offering_key );

		if ( null === $offering || $offering->free || ! $offering->is_purchasable( $mode ) ) {
			throw new CheckoutException( CheckoutException::UNAVAILABLE, 'Offering unknown, inactive or without a price in ' . $mode . ' mode.' );
		}

		// Validate the form before spending a Stripe API call on the Price check.
		$enrolment = array() === $offering->enrolment_fields ? null : EnrolmentForm::validate( $offering->enrolment_fields, $input->enrolment );
		$agreement = $this->accepted_agreement( $offering, $input );

		$price_id = (string) $offering->price_id( $mode );
		$this->verify_price( $offering, $price_id );

		try {
			$transaction = $this->transactions->create_pending( $offering, $price_id, $mode, $input->name, $input->email, $enrolment, $agreement );
		} catch ( \RuntimeException $e ) {
			$this->logger->error( 'Could not create transaction.', array( 'exception' => $e ) );
			throw new CheckoutException( CheckoutException::STRIPE_ERROR, 'Database error.', $e );
		}

		try {
			$session = $this->gateway->create_checkout_session(
				$this->session_params( $offering, $price_id, $input, $transaction['public_id'] ),
				'ez37-checkout-' . $transaction['public_id']
			);
		} catch ( GatewayException $e ) {
			$this->transactions->mark_session_failed( $transaction['id'], '' === $e->stripe_code ? 'gateway_error' : $e->stripe_code, $e->getMessage() );
			$this->logger->error(
				'Checkout Session creation failed.',
				array(
					'transaction' => $transaction['public_id'],
					'offering'    => $offering->key,
					'exception'   => $e,
				)
			);
			throw new CheckoutException( CheckoutException::STRIPE_ERROR, 'Stripe error.', $e );
		}

		$this->transactions->attach_checkout_session( $transaction['id'], $session['id'] );

		$this->logger->info(
			'Checkout started.',
			array(
				'transaction' => $transaction['public_id'],
				'offering'    => $offering->key,
				'session'     => $session['id'],
				'mode'        => $mode,
			)
		);

		return $session['url'];
	}

	/**
	 * Whether the team can send this enrolment request a payment link: it is an open request from the
	 * request-first form, the person chose to pay in full, and chose US dollars (checkout is USD only).
	 * Instalments and other currencies are arranged with the person directly.
	 *
	 * @param array<string, mixed> $transaction Transaction row.
	 */
	public static function can_send_payment_link( array $transaction ): bool {
		if ( PaymentStatus::InvoiceRequested->value !== ( $transaction['payment_status'] ?? '' ) ) {
			return false;
		}

		$answers = ! empty( $transaction['enrolment_json'] ) ? json_decode( (string) $transaction['enrolment_json'], true ) : null;
		if ( ! is_array( $answers ) || ! array_key_exists( 'payment_plan', $answers ) ) {
			return false; // Not from the request-first form.
		}

		$currency = is_string( $answers['currency'] ?? null ) ? $answers['currency'] : '';

		return 'Pay in full' === ( $answers['payment_plan'] ?? '' ) && ( '' === $currency || str_starts_with( $currency, 'US dollars' ) );
	}

	/**
	 * The team confirmed the place: create the order and its Stripe Checkout Session, and email the customer the link.
	 *
	 * The request is closed as "link sent" first (atomic, so two clicks cannot create two orders) and a NEW pending
	 * order carries the payment, so a payment can never be mixed up with the request. If anything fails the request is
	 * given back to the team. Payment is still confirmed only by the verified Stripe webhook.
	 *
	 * @param int $request_id Transaction ID of the enrolment request.
	 * @return string Notice code: link_sent, or link_email_failed when the order exists but the email could not be sent.
	 *
	 * @throws CheckoutException When the link cannot be created.
	 */
	public function send_payment_link( int $request_id ): string {
		$request = $this->transactions->find_by_id( $request_id );
		if ( null === $request || ! self::can_send_payment_link( $request ) || null === $this->invoice_mailer ) {
			throw new CheckoutException( CheckoutException::UNAVAILABLE, 'This request cannot be sent a payment link.' );
		}
		if ( ! $this->config->can_accept_payments() ) {
			throw new CheckoutException( CheckoutException::DISABLED, 'Checkout is disabled or misconfigured.' );
		}
		if ( $this->config->is_live() && ! self::site_uses_https() ) {
			throw new CheckoutException( CheckoutException::DISABLED, 'Live payments require the site URL to use https.' );
		}

		$mode     = $this->config->mode();
		$offering = $this->catalogue->find( (string) $request['offering_key'] );
		if ( (string) $request['stripe_mode'] !== $mode || null === $offering || ! $offering->active || $offering->free || null === $offering->price_id( $mode ) ) {
			throw new CheckoutException( CheckoutException::UNAVAILABLE, 'Offering unknown, inactive, or not priced in ' . $mode . ' mode (or the request was made in the other mode).' );
		}

		$price_id = (string) $offering->price_id( $mode );
		$this->verify_price( $offering, $price_id );

		try {
			$claimed = $this->transactions->transition( $request_id, PaymentStatus::LinkSent );
		} catch ( \RuntimeException $e ) {
			throw new CheckoutException( CheckoutException::STRIPE_ERROR, 'Database error.', $e );
		}
		if ( ! $claimed ) {
			throw new CheckoutException( CheckoutException::UNAVAILABLE, 'This request was already handled.' );
		}

		$answers = json_decode( (string) $request['enrolment_json'], true );
		$answers = is_array( $answers ) ? $answers : array();
		$ref     = strtoupper( substr( (string) $request['public_id'], 0, 8 ) );
		$answers['request_reference'] = $ref;

		$agreement = null;
		if ( '' !== (string) ( $request['agreement_key'] ?? '' ) ) {
			$agreement = array(
				'key'         => (string) $request['agreement_key'],
				'version'     => (string) $request['agreement_version'],
				'hash'        => (string) $request['agreement_hash'],
				'accepted_at' => (string) $request['agreement_accepted_at'],
			);
		}

		$order = null;
		try {
			$order   = $this->transactions->create_pending( $offering, $price_id, $mode, (string) $request['customer_name'], (string) $request['customer_email'], $answers, $agreement );
			$session = $this->gateway->create_checkout_session(
				$this->build_session_params( $offering, $price_id, (string) $request['customer_email'], $order['public_id'], self::PAYMENT_LINK_LIFETIME ),
				'ez37-paylink-' . $order['public_id']
			);
			$this->transactions->attach_checkout_session( $order['id'], $session['id'] );
		} catch ( \RuntimeException | GatewayException $e ) {
			if ( null !== $order ) {
				$this->transactions->mark_session_failed( $order['id'], 'payment_link_error', $e->getMessage() );
			}
			$this->transactions->release_link_claim( $request_id );
			$this->logger->error( 'Payment link could not be created.', array( 'request' => $ref, 'exception' => $e ) );
			throw new CheckoutException( CheckoutException::STRIPE_ERROR, 'Could not create the payment link.', $e );
		}

		$this->logger->info(
			'Payment link created.',
			array(
				'request' => $ref,
				'order'   => $order['public_id'],
				'session' => $session['id'],
				'user'    => get_current_user_id(),
			)
		);

		$sent = $this->invoice_mailer->send_payment_link( $offering, (string) $request['customer_name'], (string) $request['customer_email'], $session['url'], $ref );

		return $sent ? 'link_sent' : 'link_email_failed';
	}

	/**
	 * The agreement acceptance to store with the order, or null when the
	 * offering needs no agreement.
	 *
	 * The customer must have ticked the box and must have seen the current
	 * version of the text (a stale open form is refused, so nobody accepts
	 * wording that has since changed).
	 *
	 * @param Offering      $offering Offering.
	 * @param CheckoutInput $input    Customer input.
	 * @return array{key: string, version: string, hash: string, accepted_at: string}|null
	 *
	 * @throws CheckoutException AGREEMENT_REQUIRED, or UNAVAILABLE when the agreement is not configured.
	 */
	private function accepted_agreement( Offering $offering, CheckoutInput $input ): ?array {
		if ( '' === $offering->agreement_key ) {
			return null;
		}

		$agreement = null === $this->agreements ? null : $this->agreements->find( $offering->agreement_key );
		if ( null === $agreement ) {
			throw new CheckoutException( CheckoutException::UNAVAILABLE, 'Agreement "' . $offering->agreement_key . '" is not configured.' );
		}

		if ( ! $input->agreement_accepted || $input->agreement_version !== $agreement->version ) {
			throw new CheckoutException( CheckoutException::AGREEMENT_REQUIRED, 'Agreement not accepted, or form shows an old version.' );
		}

		return array(
			'key'         => $agreement->key,
			'version'     => $agreement->version,
			'hash'        => $agreement->text_hash(),
			'accepted_at' => gmdate( 'Y-m-d H:i:s' ),
		);
	}

	/**
	 * Whether the site's public URL is https (required for live payments: the
	 * checkout form, return pages and download links carry personal data).
	 */
	public static function site_uses_https(): bool {
		return 'https' === strtolower( (string) wp_parse_url( home_url( '/' ), PHP_URL_SCHEME ) );
	}

	/**
	 * Checkout Session parameters.
	 *
	 * @param Offering      $offering  Offering.
	 * @param string        $price_id  Stripe Price ID.
	 * @param CheckoutInput $input     Customer input.
	 * @param string        $public_id Transaction public ID.
	 * @return array<string, mixed>
	 */
	public function session_params( Offering $offering, string $price_id, CheckoutInput $input, string $public_id ): array {
		return $this->build_session_params( $offering, $price_id, $input->email, $public_id, self::SESSION_LIFETIME );
	}

	/**
	 * Checkout Session parameters for any customer email and session lifetime.
	 *
	 * @param Offering $offering  Offering.
	 * @param string   $price_id  Stripe Price ID.
	 * @param string   $email     Customer email.
	 * @param string   $public_id Transaction public ID.
	 * @param int      $lifetime  Seconds the session stays open.
	 * @return array<string, mixed>
	 */
	private function build_session_params( Offering $offering, string $price_id, string $email, string $public_id, int $lifetime ): array {
		$metadata = array(
			'ez37_transaction' => $public_id,
			'ez37_offering'    => $offering->key,
		);

		return array(
			'mode'                         => 'payment',
			'line_items'                   => array(
				array(
					'price'    => $price_id,
					'quantity' => 1,
				),
			),
			'customer_email'               => $email,
			'customer_creation'            => 'always',
			'client_reference_id'          => $public_id,
			'metadata'                     => $metadata,
			'payment_intent_data'          => array( 'metadata' => $metadata ),
			// Cards only; Apple Pay / Google Pay run on the card method (decision D3).
			// API 2026-10-28 rejects payment_method_types; this filters the
			// payment methods enabled in the Dashboard instead.
			'allowed_payment_method_types' => array( 'card' ),
			// Always charge in the offering currency (USD, decision D2), whatever the
			// account's Adaptive Pricing setting is.
			'adaptive_pricing'             => array( 'enabled' => false ),
			'expires_at'                   => time() + $lifetime,
			'success_url'                  => $this->config->success_url() . ( str_contains( $this->config->success_url(), '?' ) ? '&' : '?' ) . 'session_id={CHECKOUT_SESSION_ID}',
			'cancel_url'                   => add_query_arg( 'offering', rawurlencode( $offering->key ), $this->config->cancel_url() ),
		);
	}

	/**
	 * Check that the Stripe Price matches the offering configuration.
	 *
	 * A mismatch (wrong amount, currency, inactive, recurring, wrong mode)
	 * blocks checkout for that offering, so a configuration mistake can never
	 * charge a customer the wrong amount.
	 *
	 * @param Offering $offering Offering.
	 * @param string   $price_id Stripe Price ID.
	 *
	 * @throws CheckoutException When the Price cannot be verified.
	 */
	private function verify_price( Offering $offering, string $price_id ): void {
		$cache_key = 'ez37_price_ok_' . md5( $this->config->mode() . '|' . $price_id . '|' . $offering->amount . '|' . $offering->currency );

		if ( false !== get_transient( $cache_key ) ) {
			return;
		}

		try {
			$price = $this->gateway->retrieve_price( $price_id );
		} catch ( GatewayException $e ) {
			$this->logger->error(
				'Could not verify Stripe Price.',
				array(
					'offering'  => $offering->key,
					'exception' => $e,
				)
			);
			throw new CheckoutException( CheckoutException::STRIPE_ERROR, 'Price lookup failed.', $e );
		}

		$problems = array();

		if ( ! $price['active'] ) {
			$problems[] = 'price is archived';
		}
		if ( 'one_time' !== $price['type'] ) {
			$problems[] = 'price is not one-time';
		}
		if ( $price['currency'] !== $offering->currency ) {
			$problems[] = sprintf( 'currency %s does not match configured %s', $price['currency'], $offering->currency );
		}
		if ( $price['unit_amount'] !== $offering->amount ) {
			$problems[] = sprintf( 'amount %s does not match configured %d', var_export( $price['unit_amount'], true ), $offering->amount ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_var_export -- Log detail.
		}
		if ( $price['livemode'] !== $this->config->is_live() ) {
			$problems[] = 'price belongs to the other Stripe mode';
		}

		if ( array() !== $problems ) {
			$this->logger->error(
				'Stripe Price does not match offering configuration; checkout blocked.',
				array(
					'offering' => $offering->key,
					'price'    => $price_id,
					'problems' => $problems,
				)
			);
			throw new CheckoutException( CheckoutException::UNAVAILABLE, 'Price mismatch: ' . implode( '; ', $problems ) );
		}

		set_transient( $cache_key, 1, self::PRICE_CHECK_TTL );
	}
}
