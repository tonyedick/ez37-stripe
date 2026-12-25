<?php
/**
 * Programme fee changes saved from the dashboard.
 *
 * @package EZ37\Payments
 */

declare( strict_types=1 );

namespace EZ37\Payments\Offerings;

/**
 * What an administrator changed on Payments > Programme fees: whether a programme is on sale, its fee, and the
 * Stripe Price ID per mode. Applied on top of config/offerings.php by OfferingCatalogue::apply_overrides().
 * Prices and Price IDs are not secret.
 */
final class OfferingOverrides {

	public const OPTION = 'ez37_payments_offering_overrides';

	/**
	 * Saved changes, keyed by offering key.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function load(): array {
		if ( ! function_exists( 'get_option' ) ) {
			return array();
		}

		$raw = get_option( self::OPTION, array() );

		return is_array( $raw ) ? $raw : array();
	}

	/**
	 * Save all changes.
	 *
	 * @param array<string, array<string, mixed>> $overrides Offering key => changes.
	 */
	public static function save( array $overrides ): void {
		update_option( self::OPTION, $overrides, false );
	}
}
