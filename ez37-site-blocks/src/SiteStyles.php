<?php
/**
 * Loads the combined EZ37 site stylesheet on pages flagged as editable (post meta _ez37_editable_page).
 *
 * The original pages embed their own copy of the CSS and are not affected. Once a page is rebuilt with
 * native widgets (bin/home-editable-local.php) it carries no embedded CSS and relies on this file.
 *
 * @package EZ37\Blocks
 */

declare( strict_types=1 );

namespace EZ37\Blocks;

defined( 'ABSPATH' ) || exit;

final class SiteStyles {

	public static function boot(): void {
		// Late priority so the file loads after Elementor's own CSS and wins ties.
		add_action( 'wp_enqueue_scripts', array( self::class, 'enqueue' ), 100 );
	}

	public static function enqueue(): void {
		if ( ! is_singular() || '1' !== (string) get_post_meta( (int) get_the_ID(), '_ez37_editable_page', true ) ) {
			return;
		}
		$file = EZ37_BLOCKS_DIR . 'assets/ez37-site.css';
		if ( ! is_readable( $file ) ) {
			return;
		}
		wp_enqueue_style( 'ez37-site', EZ37_BLOCKS_URL . 'assets/ez37-site.css', array(), (string) filemtime( $file ) );

		// Behaviour scripts. Each only acts where its block exists (programme tabs, home hero).
		foreach ( array( 'tabs', 'hero', 'logos', 'tcar', 'team' ) as $name ) {
			$script = EZ37_BLOCKS_DIR . 'assets/' . $name . '.js';
			if ( is_readable( $script ) ) {
				wp_enqueue_script( 'ez37-' . $name, EZ37_BLOCKS_URL . 'assets/' . $name . '.js', array(), (string) filemtime( $script ), true );
			}
		}
	}
}
