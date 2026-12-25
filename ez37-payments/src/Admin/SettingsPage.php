<?php
/**
 * Payments > Settings: Stripe keys, mode and the checkout switch, changed from the dashboard.
 *
 * @package EZ37\Payments
 */

declare( strict_types=1 );

namespace EZ37\Payments\Admin;

use EZ37\Payments\Config;
use EZ37\Payments\Plugin;
use EZ37\Payments\Settings\SettingsStore;
use EZ37\Payments\Stripe\GatewayException;
use EZ37\Payments\Stripe\StripeGateway;
use EZ37\Payments\Support\Logger;

/**
 * Administrators only (manage_options). Secrets are encrypted when saved and shown only as "…abcd".
 * A value set in wp-config.php always wins and is shown as locked.
 */
final class SettingsPage {

	public const SLUG  = 'ez37-payments-settings';
	public const SAVE  = 'ez37_settings_save';
	public const CHECK = 'ez37_settings_check';

	/**
	 * Constructor.
	 *
	 * @param Logger $logger Logger.
	 */
	public function __construct( private readonly Logger $logger ) {}

	/**
	 * Register the menu entry and the two actions.
	 */
	public function register(): void {
		add_action( 'admin_menu', array( $this, 'add_menu' ), 20 );
		add_action( 'admin_post_' . self::SAVE, array( $this, 'handle_save' ) );
		add_action( 'admin_post_' . self::CHECK, array( $this, 'handle_check' ) );
	}

	/**
	 * Add Payments > Settings.
	 */
	public function add_menu(): void {
		add_submenu_page( PaymentsPage::SLUG, __( 'Payment settings', 'ez37-payments' ), __( 'Settings', 'ez37-payments' ), 'manage_options', self::SLUG, array( $this, 'render' ) );
	}

	/**
	 * Show the settings.
	 */
	public function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to change payment settings.', 'ez37-payments' ), '', array( 'response' => 403 ) );
		}

		$config = Plugin::instance()->config();
		$action = esc_url( admin_url( 'admin-post.php' ) );
		$mode   = $config->mode();

		echo '<div class="wrap"><h1>' . esc_html__( 'Payment settings', 'ez37-payments' ) . '</h1>';
		Flash::show();

		// Status.
		$ready = $config->can_accept_payments();
		echo '<div class="notice notice-' . ( $ready ? 'success' : 'warning' ) . ' inline"><p><strong>' . esc_html( $ready ? __( 'Ready to take payments', 'ez37-payments' ) : __( 'Not taking payments yet', 'ez37-payments' ) ) . '</strong> · '
			. esc_html( sprintf( /* translators: %s: Test or Live */ __( 'Mode: %s', 'ez37-payments' ), 'live' === $mode ? __( 'Live (real money)', 'ez37-payments' ) : __( 'Test (no real money)', 'ez37-payments' ) ) ) . '</p>';
		foreach ( array_merge( $config->errors(), $config->warnings() ) as $problem ) {
			echo '<p>• ' . esc_html( $problem ) . '</p>';
		}
		echo '</div>';

		// Webhook address.
		echo '<h2>' . esc_html__( '1. Webhook address', 'ez37-payments' ) . '</h2><p>' . esc_html__( 'In the Stripe Dashboard (Developers > Webhooks) add an endpoint with this address, and choose these events: checkout.session.completed, checkout.session.async_payment_succeeded, checkout.session.async_payment_failed, checkout.session.expired. Stripe then shows a signing secret (whsec_…): paste it below.', 'ez37-payments' ) . '</p>'
			. '<p><input type="text" readonly class="large-text code" value="' . esc_attr( rest_url( 'ez37/v1/stripe/webhook' ) ) . '" onclick="this.select();"></p>';

		echo '<h2>' . esc_html__( '2. Keys and switches', 'ez37-payments' ) . '</h2>';
		echo '<form method="post" action="' . $action . '">'; // phpcs:ignore WordPress.Security.EscapeOutput -- Escaped above.
		wp_nonce_field( self::SAVE );
		echo '<input type="hidden" name="action" value="' . esc_attr( self::SAVE ) . '"><table class="form-table" role="presentation"><tbody>';

		// Mode.
		echo '<tr><th scope="row">' . esc_html__( 'Mode', 'ez37-payments' ) . '</th><td>';
		if ( 'wp-config' === SettingsStore::source( 'EZ37_STRIPE_MODE' ) ) {
			echo '<em>' . esc_html__( 'Set in wp-config.php (locked here).', 'ez37-payments' ) . '</em>';
		} else {
			echo '<select name="mode"><option value="test"' . selected( $mode, 'test', false ) . '>' . esc_html__( 'Test: no real money', 'ez37-payments' ) . '</option><option value="live"' . selected( $mode, 'live', false ) . '>' . esc_html__( 'Live: real money', 'ez37-payments' ) . '</option></select>';
			echo '<p><label><input type="checkbox" name="confirm_live" value="1"> ' . esc_html__( 'I have finished testing and want to switch to live (only needed when changing from Test to Live).', 'ez37-payments' ) . '</label></p>';
		}
		echo '<p class="description">' . esc_html__( 'Keep Test until every test has passed. Live needs the live keys below and a site address starting with https.', 'ez37-payments' ) . '</p></td></tr>';

		$this->secret_row( __( 'Test secret key', 'ez37-payments' ), 'EZ37_STRIPE_TEST_SECRET_KEY', __( 'Starts with sk_test_ (or rk_test_). Stripe Dashboard > Developers > API keys.', 'ez37-payments' ) );
		$this->secret_row( __( 'Test webhook signing secret', 'ez37-payments' ), 'EZ37_STRIPE_TEST_WEBHOOK_SECRET', __( 'Starts with whsec_. Shown by Stripe after you add the webhook above (in the test account).', 'ez37-payments' ) );
		$this->secret_row( __( 'Live secret key', 'ez37-payments' ), 'EZ37_STRIPE_LIVE_SECRET_KEY', __( 'Starts with sk_live_ (or rk_live_). For real money, wp-config.php is safer than this screen.', 'ez37-payments' ) );
		$this->secret_row( __( 'Live webhook signing secret', 'ez37-payments' ), 'EZ37_STRIPE_LIVE_WEBHOOK_SECRET', __( 'Starts with whsec_. From the webhook you add in the LIVE Stripe account.', 'ez37-payments' ) );

		// Checkout switch.
		echo '<tr><th scope="row">' . esc_html__( 'Accept new enrolments and payments', 'ez37-payments' ) . '</th><td>';
		if ( 'wp-config' === SettingsStore::source( 'EZ37_PAYMENTS_CHECKOUT_ENABLED' ) ) {
			echo '<em>' . esc_html__( 'Set in wp-config.php (locked here).', 'ez37-payments' ) . '</em>';
		} else {
			echo '<label><input type="checkbox" name="enabled" value="1"' . checked( $config->is_checkout_enabled(), true, false ) . '> ' . esc_html__( 'Switched on', 'ez37-payments' ) . '</label>';
		}
		echo '<p class="description">' . esc_html__( 'Untick to stop payments at once (the enrolment form stays up for programmes that only request a place).', 'ez37-payments' ) . '</p></td></tr>';

		$this->text_row( __( 'Team email for payment notices', 'ez37-payments' ), 'EZ37_PAYMENTS_ADMIN_EMAIL', 'admin_email', $config->admin_email() ?? '', __( 'Gets a notice for every sale and enrolment request.', 'ez37-payments' ) );
		$this->text_row( __( 'Private folder for paid files', 'ez37-payments' ), 'EZ37_PAYMENTS_PRIVATE_DIR', 'private_dir', (string) ( SettingsStore::load()['EZ37_PAYMENTS_PRIVATE_DIR'] ?? '' ), __( 'Full path of a folder OUTSIDE the website folder, for example /home/ez37/private. Your hosting company can create it.', 'ez37-payments' ) );

		echo '</tbody></table>';
		submit_button( __( 'Save settings', 'ez37-payments' ) );
		echo '</form>';

		// Connection check.
		echo '<h2>' . esc_html__( '3. Check the connection', 'ez37-payments' ) . '</h2><p>' . esc_html__( 'Asks Stripe whether the saved key for the current mode is accepted. No money is involved.', 'ez37-payments' ) . '</p>'
			. '<form method="post" action="' . $action . '">'; // phpcs:ignore WordPress.Security.EscapeOutput -- Escaped above.
		wp_nonce_field( self::CHECK );
		echo '<input type="hidden" name="action" value="' . esc_attr( self::CHECK ) . '">';
		submit_button( __( 'Check Stripe connection', 'ez37-payments' ), 'secondary' );
		echo '</form></div>';
	}

	/**
	 * One secret key row.
	 *
	 * @param string $label Label.
	 * @param string $key   Setting name.
	 * @param string $help  Help text.
	 */
	private function secret_row( string $label, string $key, string $help ): void {
		$source = SettingsStore::source( $key );
		echo '<tr><th scope="row"><label for="f_' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label></th><td>';

		if ( 'wp-config' === $source ) {
			echo '<em>' . esc_html__( 'Set in wp-config.php or the server environment (locked here).', 'ez37-payments' ) . '</em>';
		} else {
			$placeholder = 'dashboard' === $source
				? sprintf( /* translators: %s: last characters */ __( 'Saved (%s). Leave blank to keep it.', 'ez37-payments' ), SettingsStore::hint( $key ) )
				: __( 'Paste the key here', 'ez37-payments' );
			echo '<input type="password" class="regular-text" id="f_' . esc_attr( $key ) . '" name="f_' . esc_attr( $key ) . '" autocomplete="new-password" placeholder="' . esc_attr( $placeholder ) . '">';
			if ( 'dashboard' === $source ) {
				echo ' <label><input type="checkbox" name="rm_' . esc_attr( $key ) . '" value="1"> ' . esc_html__( 'Remove', 'ez37-payments' ) . '</label>';
			}
		}

		echo '<p class="description">' . esc_html( $help ) . '</p></td></tr>';
	}

	/**
	 * One plain text row.
	 *
	 * @param string $label   Label.
	 * @param string $key     Setting name.
	 * @param string $field   Form field name.
	 * @param string $current Current value.
	 * @param string $help    Help text.
	 */
	private function text_row( string $label, string $key, string $field, string $current, string $help ): void {
		echo '<tr><th scope="row"><label for="' . esc_attr( $field ) . '">' . esc_html( $label ) . '</label></th><td>';

		if ( 'wp-config' === SettingsStore::source( $key ) ) {
			echo '<em>' . esc_html__( 'Set in wp-config.php (locked here).', 'ez37-payments' ) . '</em>';
		} else {
			echo '<input type="text" class="regular-text" id="' . esc_attr( $field ) . '" name="' . esc_attr( $field ) . '" value="' . esc_attr( $current ) . '">';
		}

		echo '<p class="description">' . esc_html( $help ) . '</p></td></tr>';
	}

	/**
	 * Save the form.
	 */
	public function handle_save(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to change payment settings.', 'ez37-payments' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( self::SAVE );

		$post    = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified above.
		$changes = array();
		$errors  = array();
		$locked  = static fn ( string $key ): bool => 'wp-config' === SettingsStore::source( $key );

		if ( ! $locked( 'EZ37_STRIPE_MODE' ) ) {
			$changes['EZ37_STRIPE_MODE'] = isset( $post['mode'] ) && 'live' === $post['mode'] ? 'live' : 'test';
		}

		foreach ( SettingsStore::SECRET_KEYS as $key ) {
			if ( $locked( $key ) ) {
				continue;
			}
			if ( ! empty( $post[ 'rm_' . $key ] ) ) {
				$changes[ $key ] = '';
				continue;
			}
			$value = isset( $post[ 'f_' . $key ] ) && is_string( $post[ 'f_' . $key ] ) ? trim( $post[ 'f_' . $key ] ) : '';
			if ( '' === $value ) {
				continue;
			}
			$key_mode = str_contains( $key, '_LIVE_' ) ? Config::MODE_LIVE : Config::MODE_TEST;
			if ( 1 === preg_match( '/\s/', $value ) ) {
				$errors[] = sprintf( 'The %s contains a space or line break. Paste it again.', strtolower( str_replace( '_', ' ', substr( $key, 5 ) ) ) );
			} elseif ( str_contains( $key, 'WEBHOOK' ) && ! str_starts_with( $value, 'whsec_' ) ) {
				$errors[] = 'A webhook signing secret starts with whsec_. That value was not saved.';
			} elseif ( ! str_contains( $key, 'WEBHOOK' ) && ! Config::key_matches_mode( $value, $key_mode ) ) {
				$errors[] = sprintf( 'A %s secret key starts with sk_%s_ (or rk_%s_). That value was not saved.', $key_mode, $key_mode, $key_mode );
			} else {
				$changes[ $key ] = $value;
			}
		}

		if ( ! $locked( 'EZ37_PAYMENTS_CHECKOUT_ENABLED' ) ) {
			$changes['EZ37_PAYMENTS_CHECKOUT_ENABLED'] = ! empty( $post['enabled'] ) ? '1' : '0';
		}

		if ( ! $locked( 'EZ37_PAYMENTS_ADMIN_EMAIL' ) ) {
			$raw   = isset( $post['admin_email'] ) && is_string( $post['admin_email'] ) ? trim( $post['admin_email'] ) : '';
			$email = sanitize_email( $raw );
			if ( '' !== $raw && ! is_email( $email ) ) {
				$errors[] = 'The team email address is not valid. It was not saved.';
			} else {
				$changes['EZ37_PAYMENTS_ADMIN_EMAIL'] = $email;
			}
		}

		if ( ! $locked( 'EZ37_PAYMENTS_PRIVATE_DIR' ) ) {
			$dir = isset( $post['private_dir'] ) && is_string( $post['private_dir'] ) ? trim( $post['private_dir'] ) : '';
			if ( '' !== $dir && ! str_starts_with( $dir, '/' ) ) {
				$errors[] = 'The private folder must be a full path starting with /. It was not saved.';
			} else {
				$changes['EZ37_PAYMENTS_PRIVATE_DIR'] = rtrim( $dir, '/' );
			}
		}

		// Going live: explicit confirmation, https, and a valid live set-up first.
		$was_live = Plugin::instance()->config()->is_live();
		if ( isset( $changes['EZ37_STRIPE_MODE'] ) && 'live' === $changes['EZ37_STRIPE_MODE'] && ! $was_live ) {
			$problem = '';
			if ( empty( $post['confirm_live'] ) ) {
				$problem = 'To switch to live, tick "I have finished testing". The mode was not changed.';
			} elseif ( 'https' !== strtolower( (string) wp_parse_url( home_url( '/' ), PHP_URL_SCHEME ) ) ) {
				$problem = 'Live payments need the site address to start with https. The mode was not changed.';
			} else {
				$candidate = new Config( $this->candidate( $changes ) );
				if ( array() !== $candidate->errors() ) {
					$problem = 'Live is not ready: ' . implode( ' ', $candidate->errors() ) . ' The mode was not changed.';
				}
			}
			if ( '' !== $problem ) {
				$errors[] = $problem;
				unset( $changes['EZ37_STRIPE_MODE'] );
			}
		}

		if ( ! SettingsStore::save( $changes ) ) {
			Flash::add( 'error', 'This server cannot encrypt secrets (the PHP sodium extension is missing), so nothing was saved. Ask your host to enable it, or set the keys in wp-config.php.' );
		} else {
			foreach ( $errors as $error ) {
				Flash::add( 'error', $error );
			}
			Flash::add( 'success', 'Settings saved.' );
			$this->logger->info( 'Payment settings changed on the dashboard.', array( 'user' => get_current_user_id() ) );
		}

		wp_safe_redirect( admin_url( 'admin.php?page=' . self::SLUG ) );
		exit;
	}

	/**
	 * Ask Stripe whether the current key works.
	 */
	public function handle_check(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to change payment settings.', 'ez37-payments' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( self::CHECK );

		try {
			$result = ( new StripeGateway( Config::from_environment() ) )->check_connection();
			Flash::add( 'success', sprintf( 'Stripe accepted the key. It is a %s key.', $result['livemode'] ? 'LIVE' : 'test' ) );
		} catch ( GatewayException $e ) {
			Flash::add( 'error', 'Stripe did not accept the connection: ' . $e->getMessage() );
		}

		wp_safe_redirect( admin_url( 'admin.php?page=' . self::SLUG ) );
		exit;
	}

	/**
	 * The settings as they would be after saving: wp-config values, then dashboard values, then these changes.
	 *
	 * @param array<string, string> $changes Pending changes.
	 * @return array<string, string>
	 */
	private function candidate( array $changes ): array {
		$out = array();
		foreach ( Config::KEYS as $key ) {
			if ( defined( $key ) ) {
				$out[ $key ] = (string) constant( $key );
			} elseif ( false !== getenv( $key ) ) {
				$out[ $key ] = (string) getenv( $key );
			}
		}
		foreach ( SettingsStore::load() as $key => $value ) {
			if ( ! array_key_exists( $key, $out ) ) {
				$out[ $key ] = $value;
			}
		}
		foreach ( $changes as $key => $value ) {
			if ( 'wp-config' === SettingsStore::source( $key ) ) {
				continue;
			}
			if ( '' === $value ) {
				unset( $out[ $key ] );
			} else {
				$out[ $key ] = $value;
			}
		}

		return $out;
	}
}
