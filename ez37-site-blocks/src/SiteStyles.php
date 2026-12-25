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
		add_action( 'add_meta_boxes_page', array( self::class, 'add_box' ) );
		add_action( 'save_post_page', array( self::class, 'save_box' ) );
		add_action( 'elementor/document/after_save', array( self::class, 'attach_header_footer' ) );
	}

	/**
	 * Show the EZ37 header and footer on any page built from the EZ37 blocks, without anyone editing Theme Builder conditions.
	 * Runs when the page is saved in Elementor: adds "Include > Page > this page" to the two templates if it is missing.
	 */
	public static function attach_header_footer( $document ): void {
		$id = is_object( $document ) && method_exists( $document, 'get_main_id' ) ? (int) $document->get_main_id() : 0;
		self::attach_header_footer_to( $id );
	}

	/** Same as above, for a page id (also used by Site updates after importing pages). */
	public static function attach_header_footer_to( int $id ): void {
		if ( $id < 1 || 'page' !== get_post_type( $id ) || ! self::is_ez37_page( $id ) || ! class_exists( '\ElementorPro\Modules\ThemeBuilder\Module' ) ) {
			return;
		}
		$manager = \ElementorPro\Modules\ThemeBuilder\Module::instance()->get_conditions_manager();
		foreach ( array( 'New Design Header', 'New Design Footer' ) as $title ) {
			$found = get_posts( array( 'post_type' => 'elementor_library', 'post_status' => 'publish', 'title' => $title, 'numberposts' => 1, 'fields' => 'ids' ) );
			if ( ! $found ) {
				continue;
			}
			$tpl     = (int) $found[0];
			$current = (array) get_post_meta( $tpl, '_elementor_conditions', true );
			$wanted  = 'include/singular/page/' . $id;
			if ( in_array( $wanted, $current, true ) ) {
				continue;
			}
			$conditions = array();
			foreach ( $current as $c ) {
				$parts = explode( '/', (string) $c );
				if ( count( $parts ) >= 2 ) {
					$conditions[] = array( 'type' => $parts[0], 'name' => $parts[1], 'sub_name' => $parts[2] ?? '', 'sub_id' => $parts[3] ?? '' );
				}
			}
			$conditions[] = array( 'type' => 'include', 'name' => 'singular', 'sub_name' => 'page', 'sub_id' => (string) $id );
			$manager->save_conditions( $tpl, $conditions );
		}
	}

	private const EXTRAS = array( 'about', 'solutions', 'cases', 'testimonials', 'partners', 'contact', 'programmes', 'peer', 'enrol', 'facilitating', 'mentor', 'leadership', 'hr' );

	/** A page counts as an EZ37 page if it was flagged by a build script, or by the box below, or is built from the EZ37 wrapper (e.g. from a starter template). */
	private static function is_ez37_page( int $id ): bool {
		if ( '1' === (string) get_post_meta( $id, '_ez37_editable_page', true ) ) {
			return true;
		}
		$data = (string) get_post_meta( $id, '_elementor_data', true );
		return '' !== $data && false !== strpos( $data, 'ez37 ezn' );
	}

	public static function add_box(): void {
		add_meta_box( 'ez37-styles', 'EZ37 page styles', array( self::class, 'render_box' ), 'page', 'side' );
	}

	public static function render_box( \WP_Post $post ): void {
		$cur = (string) get_post_meta( $post->ID, '_ez37_extra_css', true );
		wp_nonce_field( 'ez37_styles', 'ez37_styles_nonce' );
		echo '<p>Pages made from an EZ37 starter template load the site styles automatically. Choose the extra style set that matches the page type.</p><select name="ez37_extra_css" style="width:100%"><option value="">None</option>';
		foreach ( self::EXTRAS as $e ) {
			echo '<option value="' . esc_attr( $e ) . '"' . selected( $cur, $e, false ) . '>' . esc_html( ucfirst( $e ) ) . '</option>';
		}
		echo '</select><p class="description">Case studies: cases. Interviews: testimonials. Contact: contact.</p>';
	}

	public static function save_box( int $post_id ): void {
		if ( ! isset( $_POST['ez37_styles_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ez37_styles_nonce'] ) ), 'ez37_styles' ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$v = isset( $_POST['ez37_extra_css'] ) ? sanitize_key( wp_unslash( $_POST['ez37_extra_css'] ) ) : '';
		if ( in_array( $v, self::EXTRAS, true ) ) {
			update_post_meta( $post_id, '_ez37_extra_css', $v );
		} else {
			delete_post_meta( $post_id, '_ez37_extra_css' );
		}
	}

	/**
	 * Where a stylesheet comes from: a copy uploaded on Site updates wins over the one shipped in the plugin.
	 *
	 * @return array{url:string,version:string}|null
	 */
	public static function css_source( string $name ): ?array {
		$up = wp_upload_dir( null, false );
		if ( empty( $up['error'] ) ) {
			$file = trailingslashit( $up['basedir'] ) . 'ez37-site/' . $name;
			if ( is_readable( $file ) ) {
				return array( 'url' => trailingslashit( $up['baseurl'] ) . 'ez37-site/' . $name, 'version' => (string) filemtime( $file ) );
			}
		}
		$file = EZ37_BLOCKS_DIR . 'assets/' . $name;
		if ( is_readable( $file ) ) {
			return array( 'url' => EZ37_BLOCKS_URL . 'assets/' . $name, 'version' => (string) filemtime( $file ) );
		}
		return null;
	}

	public static function enqueue(): void {
		if ( ! is_singular() || ! self::is_ez37_page( (int) get_the_ID() ) ) {
			return;
		}
		$main = self::css_source( 'ez37-site.css' );
		if ( null === $main ) {
			return;
		}
		wp_enqueue_style( 'ez37-site', $main['url'], array(), $main['version'] );

		// Optional page-scoped stylesheet (post meta _ez37_extra_css = about | solutions | cases | testimonials), loaded after the main one.
		$extra = (string) get_post_meta( (int) get_the_ID(), '_ez37_extra_css', true );
		if ( in_array( $extra, self::EXTRAS, true ) ) {
			$extra_css = self::css_source( 'ez37-site-' . $extra . '.css' );
			if ( null !== $extra_css ) {
				wp_enqueue_style( 'ez37-site-' . $extra, $extra_css['url'], array( 'ez37-site' ), $extra_css['version'] );
			}
		}

		// Behaviour scripts. Each only acts where its block exists (programme tabs, home hero).
		foreach ( array( 'tabs', 'hero', 'logos', 'tcar', 'team', 'accordion', 'flip', 'tlist', 'mchart', 'slider', 'readmore', 'legaltabs' ) as $name ) {
			$script = EZ37_BLOCKS_DIR . 'assets/' . $name . '.js';
			if ( is_readable( $script ) ) {
				wp_enqueue_script( 'ez37-' . $name, EZ37_BLOCKS_URL . 'assets/' . $name . '.js', array(), (string) filemtime( $script ), true );
			}
		}
	}
}
