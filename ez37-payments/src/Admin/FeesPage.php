<?php
/**
 * Payments > Programme fees: change a fee or switch a programme on or off from the dashboard.
 *
 * @package EZ37\Payments
 */

declare( strict_types=1 );

namespace EZ37\Payments\Admin;

use EZ37\Payments\Config;
use EZ37\Payments\Offerings\Offering;
use EZ37\Payments\Offerings\OfferingCatalogue;
use EZ37\Payments\Offerings\OfferingOverrides;
use EZ37\Payments\Stripe\GatewayException;
use EZ37\Payments\Stripe\StripeGateway;
use EZ37\Payments\Support\Logger;

/**
 * Change a fee and the plugin creates the matching Stripe Price for the current mode by itself (the old Price stays in
 * Stripe untouched, so past payments are unaffected). Checkout refuses any programme whose Stripe Price does not match its
 * fee, so a half-finished change can never charge the wrong amount.
 *
 * Names, form fields, agreements and delivered files stay in config/offerings.php.
 */
final class FeesPage {

	public const SLUG = 'ez37-payments-fees';
	public const SAVE = 'ez37_fees_save';

	/**
	 * Constructor.
	 *
	 * @param Config            $config      Configuration.
	 * @param OfferingCatalogue $catalogue   Offerings with dashboard changes applied.
	 * @param string            $config_file Path of config/offerings.php (the starting values).
	 * @param StripeGateway     $gateway     Stripe boundary.
	 * @param Logger            $logger      Logger.
	 */
	public function __construct(
		private readonly Config $config,
		private readonly OfferingCatalogue $catalogue,
		private readonly string $config_file,
		private readonly StripeGateway $gateway,
		private readonly Logger $logger
	) {}

	/**
	 * Register the menu entry and the save action.
	 */
	public function register(): void {
		add_action( 'admin_menu', array( $this, 'add_menu' ), 20 );
		add_action( 'admin_post_' . self::SAVE, array( $this, 'handle_save' ) );
	}

	/**
	 * Add Payments > Programme fees.
	 */
	public function add_menu(): void {
		add_submenu_page( PaymentsPage::SLUG, __( 'Programme fees', 'ez37-payments' ), __( 'Programme fees', 'ez37-payments' ), 'manage_options', self::SLUG, array( $this, 'render' ) );
	}

	/**
	 * Show the fees.
	 */
	public function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to change fees.', 'ez37-payments' ), '', array( 'response' => 403 ) );
		}

		$mode  = $this->config->mode();
		$has_k = null !== $this->config->stripe_secret_key();

		echo '<div class="wrap"><h1>' . esc_html__( 'Programme fees', 'ez37-payments' ) . '</h1>';
		Flash::show();
		echo '<p>' . esc_html__( 'Change a fee and press Save. The website pages show the new fee straight away, and the matching Stripe price is created for you. Fees are in US dollars and exclude VAT.', 'ez37-payments' ) . '</p>';

		if ( ! $has_k ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html( sprintf( /* translators: %s: test or live */ __( 'There is no %s Stripe key yet (Payments > Settings), so a changed fee will be saved but its Stripe price cannot be created. Add the key, then press Save again.', 'ez37-payments' ), $mode ) ) . '</p></div>';
		}

		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( self::SAVE );
		echo '<input type="hidden" name="action" value="' . esc_attr( self::SAVE ) . '">';
		echo '<table class="widefat striped" style="max-width:980px"><thead><tr><th>' . esc_html__( 'Programme', 'ez37-payments' ) . '</th><th>' . esc_html__( 'On sale', 'ez37-payments' ) . '</th><th>' . esc_html__( 'Fee (USD)', 'ez37-payments' ) . '</th><th>' . esc_html( sprintf( /* translators: %s: Test or Live */ __( 'Stripe price (%s)', 'ez37-payments' ), 'live' === $mode ? 'live' : 'test' ) ) . '</th></tr></thead><tbody>';

		foreach ( $this->catalogue->all() as $key => $offering ) {
			if ( $offering->free ) {
				continue;
			}
			$price = $offering->price_id( $mode );
			echo '<tr><td><strong>' . esc_html( $offering->name ) . '</strong><br><span class="description">' . esc_html( $key ) . '</span></td>'
				. '<td><input type="checkbox" name="active[' . esc_attr( $key ) . ']" value="1"' . checked( $offering->active, true, false ) . '></td>'
				. '<td><input type="text" inputmode="decimal" size="10" name="fee[' . esc_attr( $key ) . ']" value="' . esc_attr( number_format( $offering->amount / 100, 2, '.', '' ) ) . '"></td>'
				. '<td>' . ( null === $price ? '<span style="color:#b32d2e">' . esc_html__( 'Not created yet (Save will create it)', 'ez37-payments' ) . '</span>' : '<code>' . esc_html( $price ) . '</code>' )
				. '<details><summary class="description">' . esc_html__( 'Use an existing Stripe price instead', 'ez37-payments' ) . '</summary><input type="text" size="30" name="price_id[' . esc_attr( $key ) . ']" placeholder="price_… (leave blank to create automatically)"></details></td></tr>';
		}

		echo '</tbody></table>';
		submit_button( __( 'Save fees', 'ez37-payments' ) );
		echo '</form><p class="description">' . esc_html__( 'If your host or a cache plugin keeps copies of pages, clear that cache after changing a fee. The old Stripe price is left in Stripe (it is not deleted).', 'ez37-payments' ) . '</p></div>';
	}

	/**
	 * Save the fees.
	 */
	public function handle_save(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to change fees.', 'ez37-payments' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( self::SAVE );

		$post      = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified above.
		$mode      = $this->config->mode();
		$base      = OfferingCatalogue::from_file( $this->config_file );
		$overrides = OfferingOverrides::load();
		$can_price = null !== $this->config->stripe_secret_key();
		$saved     = 0;

		foreach ( $this->catalogue->all() as $key => $offering ) {
			if ( $offering->free ) {
				continue;
			}

			$fee_text = isset( $post['fee'][ $key ] ) && is_string( $post['fee'][ $key ] ) ? str_replace( array( ',', ' ', '$' ), '', trim( $post['fee'][ $key ] ) ) : '';
			if ( 1 !== preg_match( '/^\d{1,7}(\.\d{1,2})?$/', $fee_text ) || (int) round( (float) $fee_text * 100 ) < 100 ) {
				Flash::add( 'error', sprintf( '%s: the fee must be a number of at least 1.00, for example 2699 or 2699.50. Nothing was changed for this programme.', $offering->name ) );
				continue;
			}

			$amount   = (int) round( (float) $fee_text * 100 );
			$active   = ! empty( $post['active'][ $key ] );
			$manual   = isset( $post['price_id'][ $key ] ) && is_string( $post['price_id'][ $key ] ) ? trim( $post['price_id'][ $key ] ) : '';
			$current  = $overrides[ $key ] ?? array();
			$original = $base->find( $key );

			if ( '' !== $manual && 1 !== preg_match( '/^price_[A-Za-z0-9]+$/', $manual ) ) {
				Flash::add( 'error', sprintf( '%s: a Stripe price ID looks like price_1AbC… Nothing was changed for this programme.', $offering->name ) );
				continue;
			}

			// The Stripe price must match the fee: create it first, and keep the old fee if that fails.
			$new_price = '';
			if ( '' !== $manual ) {
				$new_price = $manual;
			} elseif ( $amount !== $offering->amount || null === $offering->price_id( $mode ) ) {
				if ( $can_price ) {
					try {
						$new_price = $this->provision( $offering, $amount, $mode );
					} catch ( GatewayException $e ) {
						$this->logger->error( 'Could not create the Stripe price.', array( 'offering' => $key, 'exception' => $e ) );
						Flash::add( 'error', sprintf( '%s: Stripe could not create the price (%s). The fee was not changed.', $offering->name, $e->getMessage() ) );
						continue;
					}
				} elseif ( $amount !== $offering->amount ) {
					Flash::add( 'warning', sprintf( '%s: the new fee is saved, but its Stripe price could not be created because there is no %s Stripe key. Checkout for this programme stays closed until you add the key and press Save again.', $offering->name, $mode ) );
				}
			}

			if ( null !== $original && $active === $original->active ) {
				unset( $current['active'] );
			} else {
				$current['active'] = $active;
			}
			if ( null !== $original && $amount === $original->amount ) {
				unset( $current['amount'] );
			} else {
				$current['amount'] = $amount;
			}
			if ( '' !== $new_price ) {
				$current['price_ids'][ $mode ] = $new_price;
			}

			if ( array() === $current ) {
				unset( $overrides[ $key ] );
			} else {
				$overrides[ $key ] = $current;
			}
			++$saved;
		}

		OfferingOverrides::save( $overrides );
		$this->logger->info( 'Programme fees changed on the dashboard.', array( 'user' => get_current_user_id(), 'programmes' => $saved ) );
		Flash::add( 'success', 'Fees saved.' );

		wp_safe_redirect( admin_url( 'admin.php?page=' . self::SLUG ) );
		exit;
	}

	/**
	 * Create a Stripe Price for the new fee (on the same Product as the old one, or a new Product).
	 *
	 * @param Offering $offering Offering.
	 * @param int      $amount   New amount in cents.
	 * @param string   $mode     test | live.
	 * @return string New Price ID.
	 *
	 * @throws GatewayException When Stripe refuses.
	 */
	private function provision( Offering $offering, int $amount, string $mode ): string {
		$old     = $offering->price_id( $mode );
		$product = '';

		if ( null !== $old ) {
			try {
				$product = $this->gateway->price_product_id( $old );
			} catch ( GatewayException $e ) {
				$product = '';
			}
		}
		if ( '' === $product ) {
			$product = $this->gateway->create_product( $offering->name, array( 'ez37_offering' => $offering->key ), 'ez37-product-' . $offering->key . '-' . $mode );
		}

		return $this->gateway->create_price(
			$product,
			$amount,
			$offering->currency,
			array( 'ez37_offering' => $offering->key ),
			'ez37-price-' . $offering->key . '-' . $mode . '-' . $amount . '-' . substr( md5( (string) $old ), 0, 8 )
		);
	}
}
