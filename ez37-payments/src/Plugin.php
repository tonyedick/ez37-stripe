<?php
/**
 * Plugin composition root.
 *
 * @package EZ37\Payments
 */

declare( strict_types=1 );

namespace EZ37\Payments;

use EZ37\Payments\Admin\FeesPage;
use EZ37\Payments\Admin\PaymentsPage;
use EZ37\Payments\Admin\SettingsPage;
use EZ37\Payments\Agreements\AgreementCatalogue;
use EZ37\Payments\Email\InvoiceRequestMailer;
use EZ37\Payments\Checkout\CheckoutRequestHandler;
use EZ37\Payments\Checkout\CheckoutService;
use EZ37\Payments\Checkout\RateLimiter;
use EZ37\Payments\Email\EmailRepository;
use EZ37\Payments\Email\Mailer;
use EZ37\Payments\Frontend\CheckoutShortcode;
use EZ37\Payments\Fulfilment\FulfilmentService;
use EZ37\Payments\Frontend\ReturnPageShortcodes;
use EZ37\Payments\Frontend\StatusController;
use EZ37\Payments\Frontend\StatusService;
use EZ37\Payments\Frontend\PriceTokens;
use EZ37\Payments\Frontend\Styles;
use EZ37\Payments\Install\Schema;
use EZ37\Payments\Offerings\OfferingCatalogue;
use EZ37\Payments\Offerings\OfferingOverrides;
use EZ37\Payments\Resources\AccessController;
use EZ37\Payments\Resources\EntitlementRepository;
use EZ37\Payments\Resources\ResourceCatalogue;
use EZ37\Payments\Stripe\StripeGateway;
use EZ37\Payments\Support\Logger;
use EZ37\Payments\Transactions\Reconciler;
use EZ37\Payments\Transactions\TransactionRepository;
use EZ37\Payments\Webhooks\EventProcessor;
use EZ37\Payments\Webhooks\EventRepository;
use EZ37\Payments\Webhooks\WebhookController;

/**
 * Creates the shared services and registers WordPress hooks.
 *
 * Contains wiring only — no business logic. Each later phase registers its
 * own controllers here (checkout, webhooks, fulfilment, admin).
 */
final class Plugin {

	/**
	 * Capability required to view payment data in wp-admin.
	 * Granted to administrators on activation.
	 */
	public const CAPABILITY = 'ez37_view_payments';

	/**
	 * The booted instance (one per request).
	 *
	 * @var self|null
	 */
	private static ?self $instance = null;

	/**
	 * Constructor.
	 *
	 * @param Config            $config    Configuration.
	 * @param Logger            $logger    Logger.
	 * @param OfferingCatalogue $catalogue Offerings.
	 * @param ResourceCatalogue $resources Resources.
	 * @param AgreementCatalogue $agreements Agreements.
	 */
	private function __construct(
		private readonly Config $config,
		private readonly Logger $logger,
		private readonly OfferingCatalogue $catalogue,
		private readonly ResourceCatalogue $resources,
		private readonly AgreementCatalogue $agreements
	) {}

	/**
	 * Boot the plugin (plugins_loaded).
	 */
	public static function boot(): void {
		if ( null !== self::$instance ) {
			return;
		}

		$config = Config::from_environment();
		$logger = new Logger( $config->log_level() );

		self::$instance = new self(
			$config,
			$logger,
			OfferingCatalogue::from_file( EZ37_PAYMENTS_DIR . 'config/offerings.php', OfferingOverrides::load() ),
			ResourceCatalogue::from_file( EZ37_PAYMENTS_DIR . 'config/resources.php' ),
			AgreementCatalogue::from_file( EZ37_PAYMENTS_DIR . 'config/agreements.php' )
		);
		self::$instance->register_hooks();
	}

	/**
	 * The booted instance.
	 *
	 * @throws \LogicException If called before boot().
	 */
	public static function instance(): self {
		if ( null === self::$instance ) {
			throw new \LogicException( 'EZ37 Payments has not been booted yet.' );
		}

		return self::$instance;
	}

	/**
	 * Configuration.
	 */
	public function config(): Config {
		return $this->config;
	}

	/**
	 * Offerings (with the changes saved on Payments > Programme fees).
	 */
	public function catalogue(): OfferingCatalogue {
		return $this->catalogue;
	}

	/**
	 * Logger.
	 */
	public function logger(): Logger {
		return $this->logger;
	}

	/**
	 * Register hooks.
	 */
	private function register_hooks(): void {
		Schema::maybe_upgrade();

		add_action( 'init', array( $this, 'load_textdomain' ) );
		add_action( 'admin_notices', array( $this, 'render_config_notice' ) );

		$gateway      = new StripeGateway( $this->config );
		$transactions = new TransactionRepository();

		$service = new CheckoutService(
			$this->config,
			$this->catalogue,
			$gateway,
			$transactions,
			$this->logger,
			$this->agreements,
			new InvoiceRequestMailer( $this->config, $this->logger )
		);

		( new Styles() )->register();
		if ( ! is_admin() ) {
			( new PriceTokens( $this->catalogue ) )->register();
		}
		( new CheckoutRequestHandler( $service, new RateLimiter(), $this->logger ) )->register();
		( new CheckoutShortcode( $this->config, $this->catalogue, $this->agreements ) )->register();

		$events    = new EventRepository();
		$processor = new EventProcessor( $this->config, $transactions, $events, $this->logger );
		( new WebhookController( $this->config, $processor, $this->logger ) )->register();
		( new Reconciler( $this->config, $transactions, $gateway, $processor, $this->logger ) )->register();

		$status = new StatusService( $transactions );
		( new StatusController( $status, new RateLimiter( 60, 600 ) ) )->register();
		( new ReturnPageShortcodes( $status, $this->catalogue ) )->register();

		$entitlements = new EntitlementRepository();
		$emails       = new EmailRepository();
		$mailer       = new Mailer( $this->config, $emails, $this->logger );
		$fulfilment   = new FulfilmentService( $this->config, $transactions, $this->catalogue, $this->resources, $entitlements, $mailer, $this->logger );
		$fulfilment->register();
		( new AccessController( $this->config, $entitlements, $this->resources, new RateLimiter( 30, 600 ), $this->logger ) )->register();

		if ( is_admin() ) {
			( new PaymentsPage( $this->config, $transactions, $events, $emails, $entitlements, $fulfilment, $this->logger, $service ) )->register();
			( new SettingsPage( $this->logger ) )->register();
			( new FeesPage( $this->config, $this->catalogue, EZ37_PAYMENTS_DIR . 'config/offerings.php', $gateway, $this->logger ) )->register();
		}
	}

	/**
	 * Load translations.
	 */
	public function load_textdomain(): void {
		load_plugin_textdomain( 'ez37-payments', false, dirname( plugin_basename( EZ37_PAYMENTS_FILE ) ) . '/languages' );
	}

	/**
	 * Show configuration problems to administrators. Messages name settings
	 * but never contain their values.
	 */
	public function render_config_notice(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$errors   = $this->config->errors();
		$warnings = array_merge( $this->config->warnings(), $this->catalogue->errors(), $this->resources->errors(), $this->agreements->errors() );

		if ( $this->config->is_live() && ! CheckoutService::site_uses_https() ) {
			$errors[] = __( 'Live mode requires the site address (Settings → General) to use https. Checkout is blocked.', 'ez37-payments' );
		}

		if ( array() === $errors && ! $this->config->is_checkout_enabled() ) {
			$warnings[] = __( 'Checkout is switched off (EZ37_PAYMENTS_CHECKOUT_ENABLED).', 'ez37-payments' );
		}

		foreach ( $this->catalogue->all() as $offering ) {
			// Free registrations (e.g. peer-to-peer) never reach Stripe, so they need no Price ID.
			if ( $offering->active && ! $offering->free && null === $offering->price_id( $this->config->mode() ) ) {
				$warnings[] = sprintf(
					/* translators: 1: offering key, 2: test or live */
					__( 'Offering "%1$s" has no Stripe Price ID for %2$s mode and cannot be bought.', 'ez37-payments' ),
					$offering->key,
					$this->config->mode()
				);
			}
		}

		if ( array() === $errors && array() === $warnings ) {
			return;
		}

		$class = array() === $errors ? 'notice-warning' : 'notice-error';
		$items = array_merge( $errors, $warnings );

		echo '<div class="notice ' . esc_attr( $class ) . '"><p><strong>'
			. esc_html(
				sprintf(
					/* translators: %s: test or live */
					__( 'EZ37 Payments configuration (%s mode):', 'ez37-payments' ),
					$this->config->mode()
				)
			)
			. '</strong></p><ul style="list-style:disc;margin-left:1.5em">';

		foreach ( $items as $item ) {
			echo '<li>' . esc_html( $item ) . '</li>';
		}

		if ( array() !== $errors ) {
			echo '</ul><p>' . esc_html__( 'Checkout stays disabled until all errors are resolved.', 'ez37-payments' ) . '</p></div>';
			return;
		}

		echo '</ul></div>';
	}
}
