<?php
/**
 * Announcement bar: storage, validation and markup.
 *
 * The look comes from the site stylesheet (classes ez37-ticker*, ez37-cd*). This class only
 * turns editor-entered content into that markup, so content changes never touch design code.
 *
 * @package EZ37\Blocks
 */

declare( strict_types=1 );

namespace EZ37\Blocks;

defined( 'ABSPATH' ) || exit;

final class Announcements {

	public const OPT_ITEMS = 'ez37_blocks_announcements';
	public const OPT_MODE  = 'ez37_blocks_announcements_mode';
	public const MAX_ITEMS = 20;

	/** Mode values: the original developer-built HTML block, or the editable screen. */
	public const MODE_LEGACY   = 'legacy';
	public const MODE_EDITABLE = 'editable';

	public static function boot(): void {
		add_shortcode( 'ez37_announcements', array( self::class, 'shortcode' ) );
		add_filter( 'elementor/frontend/widget/should_render', array( self::class, 'filter_widget' ), 10, 2 );
	}

	/**
	 * Which bar is live. Editors can preview either with ?ez37_ann=new or ?ez37_ann=old (display only, nothing is saved).
	 */
	public static function mode(): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only preview switch, restricted to editors below.
		if ( isset( $_GET['ez37_ann'] ) && is_user_logged_in() && current_user_can( 'edit_pages' ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$preview = sanitize_key( wp_unslash( (string) $_GET['ez37_ann'] ) );
			if ( 'new' === $preview ) {
				return self::MODE_EDITABLE;
			}
			if ( 'old' === $preview ) {
				return self::MODE_LEGACY;
			}
		}
		return self::MODE_EDITABLE === get_option( self::OPT_MODE, self::MODE_LEGACY ) ? self::MODE_EDITABLE : self::MODE_LEGACY;
	}

	/**
	 * Shows or hides the two header widgets according to the mode.
	 * The original HTML widget carries the class ez37-ann-legacy; the shortcode widget carries ez37-ann-editable.
	 *
	 * @param bool   $should Whether Elementor would render the widget.
	 * @param object $widget The Elementor widget.
	 */
	public static function filter_widget( $should, $widget ) {
		if ( ! is_object( $widget ) || ! method_exists( $widget, 'get_settings' ) ) {
			return $should;
		}
		$classes = (string) $widget->get_settings( '_css_classes' );
		if ( false !== strpos( $classes, 'ez37-ann-legacy' ) ) {
			return $should && self::MODE_LEGACY === self::mode();
		}
		if ( false !== strpos( $classes, 'ez37-ann-editable' ) ) {
			return $should && self::MODE_EDITABLE === self::mode();
		}
		return $should;
	}

	/** The [ez37_announcements] shortcode. Prints nothing while the original bar is live. */
	public static function shortcode(): string {
		if ( self::MODE_EDITABLE !== self::mode() ) {
			return '';
		}
		$html = self::render( self::items(), time() );
		if ( '' === $html ) {
			return '';
		}
		wp_enqueue_script( 'ez37-blocks-announcements', EZ37_BLOCKS_URL . 'assets/announcements.js', array(), EZ37_BLOCKS_VERSION, true );
		return $html;
	}

	/**
	 * Saved items, or the starter set (the two messages on the original bar) until the first save.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public static function items(): array {
		$saved = get_option( self::OPT_ITEMS, null );
		return is_array( $saved ) ? $saved : self::defaults();
	}

	/** @return array<int,array<string,mixed>> */
	public static function defaults(): array {
		$tz  = wp_timezone();
		$end = new \DateTimeImmutable( '2026-12-31 23:59:59', $tz );
		return array(
			array(
				'active'     => true,
				'message'    => 'Mentor Coach Specialization (MCS) Training: Cohort 3 Registration Is Open.',
				'link_text'  => 'Register Now',
				'link_url'   => self::page_url( array( 'mcs-v2', 'mcs' ) ),
				'new_tab'    => false,
				'start'      => 0,
				'end'        => 0,
				'countdown'  => true,
				'cd_label'   => 'Ends in',
				'cd_end'     => $end->getTimestamp(),
			),
			array(
				'active'     => true,
				'message'    => 'International Coaching Expo 2026.',
				'link_text'  => 'See Event Recap',
				'link_url'   => 'https://ice2026.ezcoaching.org/e/1dbc1310-6a32-11f1-afd4-6ba786a688f1',
				'new_tab'    => true,
				'start'      => 0,
				'end'        => 0,
				'countdown'  => false,
				'cd_label'   => 'Ends in',
				'cd_end'     => 0,
			),
		);
	}

	/** First existing page among the given slugs, as a URL; the home page if none exist. */
	private static function page_url( array $slugs ): string {
		foreach ( $slugs as $slug ) {
			$page = get_page_by_path( $slug );
			if ( $page ) {
				$url = get_permalink( $page );
				if ( $url ) {
					return $url;
				}
			}
		}
		return home_url( '/' );
	}

	/**
	 * Cleans the raw form submission into the stored shape. Rows without a message are dropped.
	 *
	 * @param array<mixed> $raw Unslashed form data.
	 * @return array<int,array<string,mixed>>
	 */
	public static function sanitize_items( array $raw ): array {
		$out = array();
		foreach ( $raw as $row ) {
			if ( ! is_array( $row ) || count( $out ) >= self::MAX_ITEMS ) {
				continue;
			}
			$message = trim( sanitize_text_field( (string) ( $row['message'] ?? '' ) ) );
			if ( '' === $message ) {
				continue;
			}
			$label = trim( sanitize_text_field( (string) ( $row['cd_label'] ?? '' ) ) );
			$out[] = array(
				'active'    => ! empty( $row['active'] ),
				'message'   => mb_substr( $message, 0, 200 ),
				'link_text' => mb_substr( trim( sanitize_text_field( (string) ( $row['link_text'] ?? '' ) ) ), 0, 60 ),
				'link_url'  => esc_url_raw( trim( (string) ( $row['link_url'] ?? '' ) ), array( 'http', 'https' ) ),
				'new_tab'   => ! empty( $row['new_tab'] ),
				'start'     => self::to_ts( (string) ( $row['start'] ?? '' ) ),
				'end'       => self::to_ts( (string) ( $row['end'] ?? '' ) ),
				'countdown' => ! empty( $row['countdown'] ),
				'cd_label'  => '' === $label ? 'Ends in' : mb_substr( $label, 0, 24 ),
				'cd_end'    => self::to_ts( (string) ( $row['cd_end'] ?? '' ) ),
			);
		}
		return $out;
	}

	/** A "YYYY-MM-DDTHH:MM" value in the site time zone, as a timestamp (0 when empty or invalid). */
	public static function to_ts( string $value ): int {
		$value = trim( $value );
		if ( '' === $value ) {
			return 0;
		}
		$dt = \DateTimeImmutable::createFromFormat( 'Y-m-d\TH:i', $value, wp_timezone() );
		return $dt ? $dt->getTimestamp() : 0;
	}

	/** Timestamp back to the form value, in the site time zone. */
	public static function from_ts( int $ts ): string {
		return $ts > 0 ? (string) wp_date( 'Y-m-d\TH:i', $ts ) : '';
	}

	/** Whether an item should be on the bar at the given time. */
	public static function is_visible( array $item, int $now ): bool {
		if ( empty( $item['active'] ) || '' === trim( (string) ( $item['message'] ?? '' ) ) ) {
			return false;
		}
		$start = (int) ( $item['start'] ?? 0 );
		$end   = (int) ( $item['end'] ?? 0 );
		if ( $start > 0 && $now < $start ) {
			return false;
		}
		if ( $end > 0 && $now >= $end ) {
			return false;
		}
		if ( ! empty( $item['countdown'] ) ) {
			$cd_end = (int) ( $item['cd_end'] ?? 0 );
			if ( $cd_end > 0 && $now >= $cd_end ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Builds the scrolling bar. The strip needs two identical sets (the second hidden from assistive tech)
	 * and enough repeats to be wider than a large screen, which is why the markup repeats.
	 *
	 * @param array<int,array<string,mixed>> $items Stored items.
	 * @param int                            $now   Current timestamp.
	 */
	public static function render( array $items, int $now ): string {
		$parts = array();
		foreach ( $items as $item ) {
			if ( is_array( $item ) && self::is_visible( $item, $now ) ) {
				$parts[] = self::render_item( $item );
			}
		}
		if ( ! $parts ) {
			return '';
		}
		$one  = str_repeat( implode( '', $parts ), (int) ceil( 6 / count( $parts ) ) );
		$dupe = str_replace( '<a ', '<a tabindex="-1" ', $one );

		return '<div class="ez37-ticker" role="region" aria-label="Announcement" data-ez37-ann>'
			. '<div class="ez37-ticker__track"><div class="ez37-ticker__set">' . $one . '</div>'
			. '<div class="ez37-ticker__set" aria-hidden="true">' . $dupe . '</div></div></div>';
	}

	/** @param array<string,mixed> $item A visible item. */
	private static function render_item( array $item ): string {
		$text = esc_html( (string) $item['message'] );
		$url  = (string) ( $item['link_url'] ?? '' );
		$link = (string) ( $item['link_text'] ?? '' );
		if ( '' !== $url && '' !== $link ) {
			$text .= ' <a href="' . esc_url( $url ) . '"' . ( ! empty( $item['new_tab'] ) ? ' target="_blank" rel="noopener"' : '' ) . '>' . esc_html( $link ) . ' &rarr;</a>';
		}

		// Client-side hide time (ms): the earlier of "hide after" and the countdown end, for cached pages.
		$hide = array_filter(
			array( (int) ( $item['end'] ?? 0 ), ! empty( $item['countdown'] ) ? (int) ( $item['cd_end'] ?? 0 ) : 0 )
		);
		$attr = $hide ? ' data-hide-at="' . esc_attr( (string) ( min( $hide ) * 1000 ) ) . '"' : '';

		$cd_end = ! empty( $item['countdown'] ) ? (int) ( $item['cd_end'] ?? 0 ) : 0;
		if ( $cd_end > 0 ) {
			$label = esc_html( (string) ( $item['cd_label'] ?? 'Ends in' ) );
			return '<span class="ez37-ticker__item ez37-ticker__item--cd"' . $attr . '>'
				. '<span class="ez37-cd-tag"><i class="ez37-cd-dot"></i><small>' . $label . '</small>'
				. '<b class="ez37-cd" data-end="' . esc_attr( (string) wp_date( 'c', $cd_end ) ) . '">--</b></span>'
				. '<span>' . $text . '</span></span>';
		}
		return '<span class="ez37-ticker__item"' . $attr . '>' . $text . '</span>';
	}
}
