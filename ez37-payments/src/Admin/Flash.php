<?php
/**
 * One-off messages shown after a dashboard action.
 *
 * @package EZ37\Payments
 */

declare( strict_types=1 );

namespace EZ37\Payments\Admin;

/**
 * Messages that survive one redirect (stored per user for two minutes) and are shown once.
 */
final class Flash {

	/**
	 * Queue a message.
	 *
	 * @param string $type success | error | warning | info.
	 * @param string $text Plain text.
	 */
	public static function add( string $type, string $text ): void {
		$all   = get_transient( self::key() );
		$all   = is_array( $all ) ? $all : array();
		$all[] = array( $type, $text );
		set_transient( self::key(), $all, 120 );
	}

	/**
	 * Print and clear the queued messages.
	 */
	public static function show(): void {
		$all = get_transient( self::key() );
		delete_transient( self::key() );
		if ( ! is_array( $all ) ) {
			return;
		}

		foreach ( $all as $item ) {
			$type = in_array( $item[0], array( 'success', 'error', 'warning', 'info' ), true ) ? $item[0] : 'info';
			echo '<div class="notice notice-' . esc_attr( $type ) . '"><p>' . esc_html( (string) $item[1] ) . '</p></div>';
		}
	}

	/**
	 * Transient name for the current user.
	 */
	private static function key(): string {
		return 'ez37_flash_' . get_current_user_id();
	}
}
