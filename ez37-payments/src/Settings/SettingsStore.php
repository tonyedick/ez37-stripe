<?php
/**
 * Settings saved from the WordPress dashboard.
 *
 * @package EZ37\Payments
 */

declare( strict_types=1 );

namespace EZ37\Payments\Settings;

/**
 * Stores the payment settings an administrator can change on Payments > Settings.
 *
 * Rules:
 * - A value set in wp-config.php (constant) or the server environment ALWAYS wins; the dashboard cannot override it.
 * - Secret keys are encrypted before they are saved (libsodium, key derived from the site's secret salts in
 *   wp-config.php). A copy of the database alone does not reveal them, and a copy of the database used on another
 *   server (different salts) simply cannot read them.
 * - Nothing here is ever printed back in full: screens show only the last four characters.
 */
final class SettingsStore {

	public const OPTION = 'ez37_payments_settings';

	/** Settings that are encrypted at rest. */
	public const SECRET_KEYS = array(
		'EZ37_STRIPE_TEST_SECRET_KEY',
		'EZ37_STRIPE_TEST_WEBHOOK_SECRET',
		'EZ37_STRIPE_LIVE_SECRET_KEY',
		'EZ37_STRIPE_LIVE_WEBHOOK_SECRET',
	);

	/** Settings stored as plain text. */
	public const PLAIN_KEYS = array(
		'EZ37_STRIPE_MODE',
		'EZ37_PAYMENTS_CHECKOUT_ENABLED',
		'EZ37_PAYMENTS_ADMIN_EMAIL',
		'EZ37_PAYMENTS_PRIVATE_DIR',
	);

	/**
	 * Whether secrets can be encrypted on this server.
	 */
	public static function can_encrypt(): bool {
		return function_exists( 'sodium_crypto_secretbox' ) && function_exists( 'wp_salt' );
	}

	/**
	 * Values saved on the dashboard, secrets decrypted. A value that cannot be read is left out.
	 *
	 * @return array<string, string>
	 */
	public static function load(): array {
		if ( ! function_exists( 'get_option' ) ) {
			return array();
		}

		$raw = get_option( self::OPTION, array() );
		if ( ! is_array( $raw ) ) {
			return array();
		}

		$out = array();
		foreach ( $raw as $key => $value ) {
			if ( ! is_string( $key ) || ! is_string( $value ) || '' === $value ) {
				continue;
			}
			if ( in_array( $key, self::SECRET_KEYS, true ) ) {
				$plain = self::decrypt( $value );
				if ( null !== $plain ) {
					$out[ $key ] = $plain;
				}
			} elseif ( in_array( $key, self::PLAIN_KEYS, true ) ) {
				$out[ $key ] = $value;
			}
		}

		return $out;
	}

	/**
	 * Where a setting currently comes from: "wp-config" (constant or server environment, locked), "dashboard", or "" (not set).
	 *
	 * @param string $key Setting name.
	 */
	public static function source( string $key ): string {
		if ( defined( $key ) || false !== getenv( $key ) ) {
			return 'wp-config';
		}

		return array_key_exists( $key, self::load() ) ? 'dashboard' : '';
	}

	/**
	 * Save changes. An empty string removes a setting.
	 *
	 * @param array<string, string> $changes Setting name => new value.
	 * @return bool False when a secret could not be saved because encryption is unavailable (nothing is saved then).
	 */
	public static function save( array $changes ): bool {
		$raw = get_option( self::OPTION, array() );
		$raw = is_array( $raw ) ? $raw : array();

		foreach ( $changes as $key => $value ) {
			$is_secret = in_array( $key, self::SECRET_KEYS, true );
			if ( ! $is_secret && ! in_array( $key, self::PLAIN_KEYS, true ) ) {
				continue;
			}
			if ( '' === $value ) {
				unset( $raw[ $key ] );
				continue;
			}
			if ( $is_secret ) {
				$cipher = self::encrypt( $value );
				if ( null === $cipher ) {
					return false;
				}
				$raw[ $key ] = $cipher;
			} else {
				$raw[ $key ] = $value;
			}
		}

		update_option( self::OPTION, $raw, false );

		return true;
	}

	/**
	 * Last four characters of a saved secret, for display ("…abcd").
	 *
	 * @param string $key Setting name.
	 */
	public static function hint( string $key ): string {
		$value = self::load()[ $key ] ?? '';

		return strlen( $value ) >= 8 ? '…' . substr( $value, -4 ) : '';
	}

	/**
	 * Encryption key derived from the site's salts.
	 */
	private static function key(): string {
		return sodium_crypto_generichash( wp_salt( 'auth' ) . '|ez37-payments-settings', '', SODIUM_CRYPTO_SECRETBOX_KEYBYTES );
	}

	/**
	 * Encrypt a secret. Null when libsodium is unavailable.
	 *
	 * @param string $plain Secret.
	 */
	private static function encrypt( string $plain ): ?string {
		if ( ! self::can_encrypt() ) {
			return null;
		}

		$nonce = random_bytes( SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );

		return base64_encode( $nonce . sodium_crypto_secretbox( $plain, $nonce, self::key() ) );
	}

	/**
	 * Decrypt a stored secret. Null when it cannot be read (other server, other salts, damaged).
	 *
	 * @param string $stored Base64 value from the database.
	 */
	private static function decrypt( string $stored ): ?string {
		if ( ! self::can_encrypt() ) {
			return null;
		}

		$bin = base64_decode( $stored, true );
		if ( false === $bin || strlen( $bin ) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ) {
			return null;
		}

		$nonce  = substr( $bin, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
		$cipher = substr( $bin, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
		$plain  = sodium_crypto_secretbox_open( $cipher, $nonce, self::key() );

		return false === $plain ? null : $plain;
	}
}
