<?php
/**
 * Fees on the website pages, always read from the payment catalogue.
 *
 * @package EZ37\Payments
 */

declare( strict_types=1 );

namespace EZ37\Payments\Frontend;

use EZ37\Payments\Offerings\OfferingCatalogue;

/**
 * The page builders write short tokens instead of typing a fee, for example [[ez37fee:pccp]]. When a page is shown,
 * each token is replaced with the current fee from the catalogue (including changes made on Payments > Programme fees),
 * so a fee changed on the dashboard is correct on every page straight away.
 *
 *   [[ez37price:KEY]]            $2,699.00 USD
 *   [[ez37fee:KEY]]              $2,699
 *   [[ez37inst:KEY:3,4,5]]       3 payments of $933, 4 of $699.75 or 5 of $559.80
 *
 * An unknown programme gives an empty string (no price is better than a wrong one).
 * If the site uses page caching, clear the cache after changing a fee.
 */
final class PriceTokens {

	private const PATTERN = '/\[\[ez37(price|fee|inst):([a-z0-9-]+)(?::([0-9,]+))?\]\]/';

	/**
	 * Constructor.
	 *
	 * @param OfferingCatalogue $catalogue Offerings (with dashboard changes applied).
	 */
	public function __construct( private readonly OfferingCatalogue $catalogue ) {}

	/**
	 * Register on the public site only.
	 */
	public function register(): void {
		add_action( 'template_redirect', array( $this, 'start' ), 0 );
	}

	/**
	 * Start capturing the page.
	 */
	public function start(): void {
		if ( is_admin() || wp_doing_ajax() || is_feed() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return;
		}

		ob_start( array( $this, 'replace' ) );
	}

	/**
	 * Replace the tokens in the finished page.
	 *
	 * @param string $html  Page HTML.
	 * @param int    $phase Output buffer phase (unused).
	 */
	public function replace( string $html, int $phase = 0 ): string {
		unset( $phase );

		if ( false === strpos( $html, '[[ez37' ) ) {
			return $html;
		}

		$result = preg_replace_callback(
			self::PATTERN,
			function ( array $m ): string {
				$offering = $this->catalogue->find( $m[2] );
				if ( null === $offering ) {
					return '';
				}

				$total = $offering->amount / 100;

				if ( 'price' === $m[1] ) {
					return $offering->formatted_price();
				}
				if ( 'fee' === $m[1] ) {
					return self::money( $total );
				}

				$parts = array();
				foreach ( array_filter( array_map( 'intval', explode( ',', $m[3] ?? '' ) ) ) as $i => $n ) {
					$parts[] = ( 0 === $i ? $n . ' payments of ' : $n . ' of ' ) . self::money( $total / $n );
				}
				if ( array() === $parts ) {
					return '';
				}

				return count( $parts ) > 1 ? implode( ', ', array_slice( $parts, 0, -1 ) ) . ' or ' . end( $parts ) : $parts[0];
			},
			$html
		);

		return is_string( $result ) ? $result : $html;
	}

	/**
	 * Dollars, without ".00" when the amount is whole: $2,699 or $674.75.
	 *
	 * @param float $value Amount.
	 */
	public static function money( float $value ): string {
		$text = number_format( $value, 2 );

		return '$' . ( '.00' === substr( $text, -3 ) ? substr( $text, 0, -3 ) : $text );
	}
}
