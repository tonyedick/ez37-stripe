<?php
/**
 * Site updates: upload the latest pages and stylesheets made locally, instead of running scripts on the server.
 *
 * Administrators only. Two things can be uploaded:
 * - a page bundle (.json, made by bin/make-site-update-local.sh): pages are matched by their web address (slug) and
 *   replaced or created. The previous version of every changed page is kept so the last upload can be undone.
 * - style sheets (ez37-site*.css): used instead of the copy inside the plugin.
 *
 * @package EZ37\Blocks
 */

declare( strict_types=1 );

namespace EZ37\Blocks;

defined( 'ABSPATH' ) || exit;

final class SiteUpdates {

	private const SLUG       = 'ez37-site-updates';
	private const UNDO       = 'ez37_site_updates_undo';
	private const MAX_JSON   = 20971520; // 20 MB.
	private const MAX_CSS    = 2097152;  // 2 MB.
	private const META_KEYS  = array( '_elementor_data', '_elementor_page_settings', '_elementor_edit_mode', '_elementor_template_type', '_elementor_version', '_wp_page_template', '_ez37_editable_page', '_ez37_extra_css' );
	private const CSS_NAME   = '/^ez37-site(-[a-z]+)?\.css$/';

	public static function boot(): void {
		add_action( 'admin_menu', array( self::class, 'menu' ) );
		add_action( 'admin_post_ez37_site_import', array( self::class, 'handle_import' ) );
		add_action( 'admin_post_ez37_site_undo', array( self::class, 'handle_undo' ) );
		add_action( 'admin_post_ez37_site_css', array( self::class, 'handle_css' ) );
		add_action( 'admin_post_ez37_site_css_reset', array( self::class, 'handle_css_reset' ) );
	}

	public static function menu(): void {
		add_menu_page( 'Site updates', 'Site updates', 'manage_options', self::SLUG, array( self::class, 'render' ), 'dashicons-upload', 81 );
	}

	private static function guard( string $nonce ): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'You do not have permission to do this.', '', array( 'response' => 403 ) );
		}
		check_admin_referer( $nonce );
	}

	private static function back( string $type, string $text ): void {
		set_transient( 'ez37_su_msg_' . get_current_user_id(), array( $type, $text ), 120 );
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::SLUG ) );
		exit;
	}

	public static function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'You do not have permission to see this page.', '', array( 'response' => 403 ) );
		}
		$msg = get_transient( 'ez37_su_msg_' . get_current_user_id() );
		delete_transient( 'ez37_su_msg_' . get_current_user_id() );
		$action = esc_url( admin_url( 'admin-post.php' ) );

		echo '<div class="wrap"><h1>Site updates</h1>';
		if ( is_array( $msg ) ) {
			echo '<div class="notice notice-' . esc_attr( 'error' === $msg[0] ? 'error' : 'success' ) . '"><p>' . esc_html( (string) $msg[1] ) . '</p></div>';
		}
		echo '<p>When the pages or the styling have been changed in the project, upload the two files here. Nothing needs to be run on the server.</p>';

		echo '<h2>1. Upload updated pages</h2><p>Choose the <code>ez37-pages-….json</code> file. Pages with the same web address are replaced; new ones are created. Pages that are not in the file are not touched. <strong>Anything edited by hand in Elementor on a page that is in the file will be replaced</strong>, so only include the pages you want replaced.</p>';
		echo '<form method="post" enctype="multipart/form-data" action="' . $action . '">'; // phpcs:ignore WordPress.Security.EscapeOutput -- Escaped above.
		wp_nonce_field( 'ez37_site_import' );
		echo '<input type="hidden" name="action" value="ez37_site_import"><input type="file" name="bundle" accept=".json,application/json" required> ';
		submit_button( 'Upload and update pages', 'primary', 'submit', false );
		echo '</form>';

		$undo = get_option( self::UNDO );
		if ( is_array( $undo ) && ! empty( $undo['pages'] ) ) {
			echo '<p style="margin-top:18px">Last upload: ' . esc_html( (string) ( $undo['when'] ?? '' ) ) . ' (' . count( $undo['pages'] ) . ' pages). ';
			echo '<form method="post" action="' . $action . '" style="display:inline" onsubmit="return confirm(\'Put the pages back as they were before the last upload?\');">'; // phpcs:ignore WordPress.Security.EscapeOutput -- Escaped above.
			wp_nonce_field( 'ez37_site_undo' );
			echo '<input type="hidden" name="action" value="ez37_site_undo">';
			submit_button( 'Undo the last upload', 'secondary', 'submit', false );
			echo '</form></p>';
		}

		echo '<h2>2. Upload updated styles</h2><p>Choose the <code>ez37-site.css</code> file (and any <code>ez37-site-….css</code> files). They replace the styles built into the plugin straight away. You can choose several files at once.</p>';
		echo '<form method="post" enctype="multipart/form-data" action="' . $action . '">'; // phpcs:ignore WordPress.Security.EscapeOutput -- Escaped above.
		wp_nonce_field( 'ez37_site_css' );
		echo '<input type="hidden" name="action" value="ez37_site_css"><input type="file" name="css[]" accept=".css,text/css" multiple required> ';
		submit_button( 'Upload styles', 'primary', 'submit', false );
		echo '</form>';

		$up    = wp_upload_dir( null, false );
		$files = empty( $up['error'] ) ? (array) glob( trailingslashit( $up['basedir'] ) . 'ez37-site/*.css' ) : array();
		if ( $files ) {
			echo '<p style="margin-top:18px">Uploaded styles in use: ';
			foreach ( $files as $f ) {
				echo '<code>' . esc_html( basename( $f ) ) . '</code> (' . esc_html( gmdate( 'j M Y H:i', (int) filemtime( $f ) ) ) . ' UTC) ';
			}
			echo '<form method="post" action="' . $action . '" style="display:inline">'; // phpcs:ignore WordPress.Security.EscapeOutput -- Escaped above.
			wp_nonce_field( 'ez37_site_css_reset' );
			echo '<input type="hidden" name="action" value="ez37_site_css_reset">';
			submit_button( 'Go back to the styles built into the plugin', 'secondary', 'submit', false );
			echo '</form></p>';
		}
		echo '<p class="description">If a cache plugin or the host caches pages, clear that cache after an upload.</p></div>';
	}

	public static function handle_import(): void {
		self::guard( 'ez37_site_import' );
		$file = $_FILES['bundle'] ?? null; // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput -- Nonce checked in guard().
		if ( ! is_array( $file ) || UPLOAD_ERR_OK !== (int) $file['error'] || ! is_uploaded_file( (string) $file['tmp_name'] ) ) {
			self::back( 'error', 'The file did not upload. Try again.' );
		}
		if ( (int) $file['size'] > self::MAX_JSON ) {
			self::back( 'error', 'The file is too large (limit 20 MB).' );
		}
		$data = json_decode( (string) file_get_contents( (string) $file['tmp_name'] ), true );
		if ( ! is_array( $data ) || 1 !== ( $data['format'] ?? 0 ) || empty( $data['pages'] ) || ! is_array( $data['pages'] ) ) {
			self::back( 'error', 'This is not an EZ37 page bundle. Nothing was changed.' );
		}

		// Check every page first, so a bad file changes nothing.
		foreach ( $data['pages'] as $page ) {
			if ( ! is_array( $page ) || empty( $page['slug'] ) || ! is_string( $page['slug'] ) || $page['slug'] !== sanitize_title( $page['slug'] ) || empty( $page['title'] ) || ! is_string( $page['title'] ) ) {
				self::back( 'error', 'The bundle has a page without a valid slug or title. Nothing was changed.' );
			}
		}

		$undo    = array();
		$updated = 0;
		$created = 0;

		foreach ( $data['pages'] as $page ) {
			$slug     = (string) $page['slug'];
			$existing = get_page_by_path( $slug, OBJECT, 'page' );
			$status   = in_array( $page['status'] ?? '', array( 'publish', 'draft', 'private' ), true ) ? (string) $page['status'] : 'publish';
			$postarr  = array(
				'post_type'    => 'page',
				'post_title'   => (string) $page['title'],
				'post_name'    => $slug,
				'post_status'  => $status,
				'post_content' => (string) self::localise( (string) ( $page['content'] ?? '' ) ),
			);

			if ( $existing ) {
				$before = array( 'id' => $existing->ID, 'created' => false, 'title' => $existing->post_title, 'status' => $existing->post_status, 'content' => $existing->post_content, 'meta' => array() );
				foreach ( self::META_KEYS as $k ) {
					if ( metadata_exists( 'post', $existing->ID, $k ) ) {
						$before['meta'][ $k ] = get_post_meta( $existing->ID, $k, true );
					}
				}
				$undo[]          = $before;
				$postarr['ID']   = $existing->ID;
				$id              = wp_update_post( wp_slash( $postarr ), true );
				++$updated;
			} else {
				$wanted = (int) ( $page['id'] ?? 0 );
				if ( $wanted > 0 && null === get_post( $wanted ) ) {
					$postarr['import_id'] = $wanted; // keeps the same page number as in the project.
				}
				$id = wp_insert_post( wp_slash( $postarr ), true );
				if ( ! is_wp_error( $id ) ) {
					$undo[] = array( 'id' => (int) $id, 'created' => true );
				}
				++$created;
			}

			if ( is_wp_error( $id ) ) {
				self::back( 'error', 'Page "' . $slug . '" could not be saved: ' . $id->get_error_message() . ' Some pages may already have been changed: use "Undo the last upload".' );
			}

			foreach ( self::META_KEYS as $k ) {
				if ( array_key_exists( $k, (array) ( $page['meta'] ?? array() ) ) ) {
					update_post_meta( (int) $id, $k, wp_slash( self::localise( $page['meta'][ $k ] ) ) );
				} else {
					delete_post_meta( (int) $id, $k );
				}
			}
			delete_post_meta( (int) $id, '_elementor_css' );
			SiteStyles::attach_header_footer_to( (int) $id );
		}

		update_option( self::UNDO, array( 'when' => gmdate( 'j M Y H:i' ) . ' UTC', 'pages' => $undo ), false );
		self::flush_elementor();
		self::back( 'success', sprintf( 'Done: %d pages updated, %d created. Open one to check it. "Undo the last upload" puts everything back.', $updated, $created ) );
	}

	public static function handle_undo(): void {
		self::guard( 'ez37_site_undo' );
		$undo = get_option( self::UNDO );
		if ( ! is_array( $undo ) || empty( $undo['pages'] ) ) {
			self::back( 'error', 'There is nothing to undo.' );
		}
		foreach ( $undo['pages'] as $before ) {
			$id = (int) $before['id'];
			if ( ! empty( $before['created'] ) ) {
				wp_trash_post( $id );
				continue;
			}
			wp_update_post( wp_slash( array( 'ID' => $id, 'post_title' => $before['title'], 'post_status' => $before['status'], 'post_content' => $before['content'] ) ) );
			foreach ( self::META_KEYS as $k ) {
				if ( array_key_exists( $k, $before['meta'] ) ) {
					update_post_meta( $id, $k, wp_slash( $before['meta'][ $k ] ) );
				} else {
					delete_post_meta( $id, $k );
				}
			}
			delete_post_meta( $id, '_elementor_css' );
		}
		delete_option( self::UNDO );
		self::flush_elementor();
		self::back( 'success', 'The pages are back as they were before the last upload.' );
	}

	public static function handle_css(): void {
		self::guard( 'ez37_site_css' );
		$files = $_FILES['css'] ?? null; // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput -- Nonce checked in guard().
		if ( ! is_array( $files ) || ! is_array( $files['name'] ) ) {
			self::back( 'error', 'No file was chosen.' );
		}
		$up = wp_upload_dir( null, false );
		if ( ! empty( $up['error'] ) ) {
			self::back( 'error', 'The uploads folder is not writable: ' . $up['error'] );
		}
		$dir = trailingslashit( $up['basedir'] ) . 'ez37-site/';
		wp_mkdir_p( $dir );

		$staged = array();
		foreach ( $files['name'] as $i => $name ) {
			$name = (string) $name;
			$tmp  = (string) $files['tmp_name'][ $i ];
			if ( 1 !== preg_match( self::CSS_NAME, $name ) ) {
				self::back( 'error', '"' . sanitize_file_name( $name ) . '" is not an EZ37 style file (names look like ez37-site.css). Nothing was changed.' );
			}
			if ( UPLOAD_ERR_OK !== (int) $files['error'][ $i ] || ! is_uploaded_file( $tmp ) || (int) $files['size'][ $i ] > self::MAX_CSS || (int) $files['size'][ $i ] < 200 ) {
				self::back( 'error', '"' . $name . '" did not upload, is empty, or is over 2 MB. Nothing was changed.' );
			}
			$css = (string) file_get_contents( $tmp );
			if ( false !== strpos( $css, '<' ) || false !== stripos( $css, 'expression(' ) || false !== stripos( $css, 'javascript:' ) || substr_count( $css, '{' ) !== substr_count( $css, '}' ) ) {
				self::back( 'error', '"' . $name . '" does not look like a clean style file (stray < characters or unbalanced braces). Nothing was changed.' );
			}
			$staged[ $name ] = $css;
		}
		foreach ( $staged as $name => $css ) {
			file_put_contents( $dir . $name, $css ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		}
		self::back( 'success', count( $staged ) . ' style file(s) uploaded and in use now.' );
	}

	public static function handle_css_reset(): void {
		self::guard( 'ez37_site_css_reset' );
		$up = wp_upload_dir( null, false );
		foreach ( (array) glob( trailingslashit( (string) $up['basedir'] ) . 'ez37-site/*.css' ) as $f ) {
			wp_delete_file( $f );
		}
		self::back( 'success', 'The styles built into the plugin are in use again.' );
	}

	/**
	 * Swap the local development web addresses (ddev.site, ngrok) inside page data for this site's address,
	 * in both the plain form and the slash-escaped form Elementor stores.
	 *
	 * @param mixed $value String, or array of strings.
	 * @return mixed
	 */
	private static function localise( $value ) {
		if ( is_array( $value ) ) {
			return array_map( array( self::class, 'localise' ), $value );
		}
		if ( ! is_string( $value ) || ( false === stripos( $value, 'ddev.site' ) && false === stripos( $value, 'ngrok' ) ) ) {
			return $value;
		}
		$home    = untrailingslashit( home_url() );
		$escaped = str_replace( '/', '\\/', $home );
		$result  = preg_replace_callback(
			'~https?:(\\\\?/){2}(?:(?:[a-z0-9-]+\.)*ddev\.site(?::\d+)?|[a-z0-9-]+\.ngrok-free\.(?:dev|app))~i',
			static fn ( array $m ): string => false !== strpos( $m[0], '\\' ) ? $escaped : $home,
			$value
		);
		return is_string( $result ) ? $result : $value;
	}

	private static function flush_elementor(): void {
		if ( class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance->files_manager ) ) {
			\Elementor\Plugin::$instance->files_manager->clear_cache();
		}
	}
}
