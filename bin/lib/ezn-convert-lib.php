<?php
/**
 * EZ37: turn a block of HTML into NATIVE Elementor widgets (24 Dec 2026). LOCAL DEVELOPMENT ONLY.
 * Requires bin/lib/ezh-lib.php and bin/lib/ezn-lib.php to be loaded first.
 *
 *   ezn_section( 'ezh-sec my-class', ezn_h2n( $html ) )
 *
 * Mapping (design classes are kept on the containers / widgets, so the stylesheet still applies):
 *   h1-h6                       Heading widget
 *   p, text-only div/span/b     Text Editor or Heading widget (short text)
 *   ul, ol, table, details...   Text Editor widget (the list / FAQ is edited as rich text)
 *   img                         Image widget (Media Library)
 *   a.ez37-btn / a.btn          Button widget
 *   a with only text            Heading widget with a link
 *   a around a card             Container (whole card clickable) with the link on its last line of text
 *   div / section / li / ...    Container (children converted the same way)
 *   inline style="..."          becomes a class, CSS stored in the page's Custom CSS
 *   form, script, svg, iframe,  stay as an HTML widget (they are working parts, not content)
 *   video, canvas, input ...
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit( "Run this with WP-CLI eval-file.\n" );
}

const EZNC_INLINE = array( 'a', 'b', 'strong', 'em', 'i', 'span', 'small', 'br', 'sup', 'sub', 'u', 'mark', 'code', 'abbr', 's', 'del', 'label' );
const EZNC_RAW    = array( 'form', 'script', 'style', 'noscript', 'iframe', 'video', 'audio', 'canvas', 'input', 'select', 'textarea', 'svg', 'object', 'embed', 'link', 'meta' );
const EZNC_TEXT   = array( 'ul', 'ol', 'dl', 'table', 'details', 'blockquote', 'pre' );


/**
 * The stylesheet decides which containers lay their children out in a row or a column; Elementor containers default to a column
 * and would override it. Read the design CSS once and remember, per class, "row" or "column" (desktop rules only).
 *
 * @return array<string,string>
 */
function ezn_h2n_css_dirs(): array {
	static $map = null;
	if ( null !== $map ) {
		return $map;
	}
	$map = array();
	$dir = dirname( __DIR__, 2 ) . '/design/';
	$css = '';
	foreach ( array( 'ez37-redesign.css', 'ez37-home.css', 'ez37-simple.css', 'ez37-native.css', 'ez37-native-convert.css' ) as $f ) {
		if ( is_readable( $dir . $f ) ) {
			$css .= (string) file_get_contents( $dir . $f ) . "\n";
		}
	}
	$css = (string) preg_replace( '#/\*.*?\*/#s', '', $css );
	$css = (string) preg_replace( '#@(media|supports|keyframes|font-face)[^{]*\{(?:[^{}]|\{[^{}]*\})*\}#s', '', $css );
	if ( preg_match_all( '#([^{}]+)\{([^{}]*)\}#', $css, $m, PREG_SET_ORDER ) ) {
		foreach ( $m as $r ) {
			$d = null;
			if ( preg_match( '#flex-direction\s*:\s*(row|column)\b#', $r[2], $x ) ) {
				$d = $x[1];
			} elseif ( 1 === preg_match( '#display\s*:\s*(?:inline-)?flex\b#', $r[2] ) ) {
				$d = 'row';
			}
			if ( null === $d ) {
				continue;
			}
			foreach ( explode( ',', $r[1] ) as $sel ) {
				if ( preg_match( '#\.([A-Za-z0-9_-]+)\s*$#', trim( $sel ), $c ) ) {
					if ( isset( $map[ $c[1] ] ) && 'row' === $d && 1 !== preg_match( '#flex-direction#', $r[2] ) ) {
						continue; // display:flex alone does not undo an earlier explicit direction
					}
					$map[ $c[1] ] = $d;
				}
			}
		}
	}
	return $map;
}

/** Elementor container settings for the layout direction the stylesheet gives these classes. */
function ezn_h2n_dir_extra( string $cls ): array {
	$map   = ezn_h2n_css_dirs();
	$found = '';
	foreach ( preg_split( '/\s+/', $cls ) as $c ) {
		if ( isset( $map[ $c ] ) ) {
			$found = $map[ $c ];
		}
	}
	return '' === $found ? array() : array( 'flex_direction' => $found );
}

/** Convert an HTML string to an array of Elementor elements. */
function ezn_h2n( string $html ): array {
	$html = trim( $html );
	if ( '' === $html ) {
		return array();
	}
	$dom = new DOMDocument();
	libxml_use_internal_errors( true );
	$dom->loadHTML( '<?xml encoding="utf-8" ?><div id="eznc-root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD );
	libxml_clear_errors();
	$root = $dom->getElementById( 'eznc-root' );
	if ( ! $root ) {
		return array( ezn_widget( 'html', array( 'html' => $html ) ) );
	}
	return ezn_h2n_children( $root );
}

function ezn_h2n_inner( DOMNode $n ): string {
	$s = '';
	foreach ( $n->childNodes as $c ) {
		$s .= $n->ownerDocument->saveHTML( $c );
	}
	return trim( $s );
}

function ezn_h2n_outer( DOMNode $n ): string {
	return trim( $n->ownerDocument->saveHTML( $n ) );
}

/** True when every descendant is an inline tag (so the element is "just text"). */
function ezn_h2n_inline_only( DOMElement $el ): bool {
	foreach ( $el->childNodes as $c ) {
		if ( $c instanceof DOMElement && ( ! in_array( strtolower( $c->tagName ), EZNC_INLINE, true ) || ! ezn_h2n_inline_only( $c ) ) ) {
			return false;
		}
	}
	return true;
}

/** Inline style="..." becomes a class; the CSS is added to the page's Custom CSS by ezn_save_page(). */
function ezn_h2n_style_class( string $style ): string {
	$reg = &$GLOBALS['ezn_style_reg'];
	$reg = is_array( $reg ) ? $reg : array();
	if ( ! isset( $reg[ $style ] ) ) {
		$reg[ $style ] = 'ezn-s' . substr( md5( $style ), 0, 6 );
	}
	return $reg[ $style ];
}

/** CSS for all inline styles seen since the last call (and forget them). */
function ezn_h2n_take_css(): string {
	$css = '';
	foreach ( (array) ( $GLOBALS['ezn_style_reg'] ?? array() ) as $style => $cls ) {
		$css .= '.ez37 .' . $cls . '{' . rtrim( $style, '; ' ) . ";}\n";
	}
	$GLOBALS['ezn_style_reg'] = array();
	return $css;
}

function ezn_h2n_data_attrs( DOMElement $el ): string {
	$out = array();
	foreach ( $el->attributes as $a ) {
		if ( 0 === strpos( $a->name, 'data-' ) || 0 === strpos( $a->name, 'aria-' ) || 'rel' === $a->name || 'download' === $a->name ) {
			$out[] = $a->name . '|' . $a->value;
		}
	}
	return implode( "\n", $out );
}

/** Set the link on the last Heading widget found (depth-first from the end). */
function ezn_h2n_link_last( array &$els, string $href, bool $new ): bool {
	for ( $i = count( $els ) - 1; $i >= 0; $i-- ) {
		if ( 'heading' === ( $els[ $i ]['widgetType'] ?? '' ) ) {
			$els[ $i ]['settings']['link'] = array( 'url' => $href, 'is_external' => $new ? 'on' : '', 'nofollow' => '', 'custom_attributes' => '' );
			return true;
		}
		if ( ! empty( $els[ $i ]['elements'] ) && ezn_h2n_link_last( $els[ $i ]['elements'], $href, $new ) ) {
			return true;
		}
	}
	return false;
}

/** Convert the children of $parent. Loose text and inline tags beside block children become Text Editor runs. */
function ezn_h2n_children( DOMElement $parent ): array {
	$out   = array();
	$run   = '';
	$mixed = false;
	foreach ( $parent->childNodes as $c ) {
		if ( $c instanceof DOMText && '' !== trim( $c->textContent ) ) {
			$mixed = true;
		}
	}
	$flush = static function () use ( &$run, &$out ): void {
		if ( '' !== trim( wp_strip_all_tags( $run ) ) ) {
			$out[] = ezn_text( '<p>' . trim( $run ) . '</p>' );
		}
		$run = '';
	};
	foreach ( $parent->childNodes as $c ) {
		if ( $c instanceof DOMText ) {
			$run .= '' === trim( $c->textContent ) ? ( '' === $run ? '' : ' ' ) : htmlspecialchars( $c->textContent, ENT_NOQUOTES, 'UTF-8' );
		} elseif ( $c instanceof DOMElement ) {
			$tag = strtolower( $c->tagName );
			if ( $mixed && in_array( $tag, EZNC_INLINE, true ) && ezn_h2n_inline_only( $c ) ) {
				$run .= ezn_h2n_outer( $c );
			} else {
				$flush();
				foreach ( ezn_h2n_element( $c ) as $e ) {
					$out[] = $e;
				}
			}
		}
	}
	$flush();
	return $out;
}

/** Add the HTML id (if any) to a widget or container. */
function ezn_h2n_finish( array $e, DOMElement $el ): array {
	$id = trim( (string) $el->getAttribute( 'id' ) );
	if ( '' !== $id ) {
		$e['settings']['_element_id'] = $id;
	}
	return $e;
}

/** A div that holds only links/buttons, at least one styled as a button (a button row): it must stay a container so each link becomes its own widget. */
function ezn_h2n_link_row( DOMElement $el ): bool {
	$n   = 0;
	$btn = false;
	foreach ( $el->childNodes as $c ) {
		if ( XML_TEXT_NODE === $c->nodeType ) {
			if ( '' !== trim( $c->textContent ) ) {
				return false;
			}
			continue;
		}
		if ( ! ( $c instanceof DOMElement ) || ! in_array( strtolower( $c->tagName ), array( 'a', 'button' ), true ) ) {
			return false;
		}
		++$n;
		if ( 1 === preg_match( '/btn|button/i', (string) $c->getAttribute( 'class' ) ) || 'button' === strtolower( $c->tagName ) ) {
			$btn = true;
		}
	}
	return $n >= 1 && $btn && '' !== trim( (string) $el->getAttribute( 'class' ) );
}

/** Convert one element. Returns a list of Elementor elements (usually one). */
function ezn_h2n_element( DOMElement $el ): array {
	$tag   = strtolower( $el->tagName );
	$cls   = trim( (string) $el->getAttribute( 'class' ) );
	$style = trim( (string) $el->getAttribute( 'style' ) );
	if ( '' !== $style && ! in_array( $tag, EZNC_RAW, true ) ) {
		$cls = trim( $cls . ' ' . ezn_h2n_style_class( $style ) );
	}
	$text = trim( $el->textContent );

	// A shortcode placed in generated HTML: <ez37-shortcode code="[name a=b]"></ez37-shortcode>
	if ( 'ez37-shortcode' === $tag ) {
		return array( ezn_widget( 'shortcode', array( 'shortcode' => (string) $el->getAttribute( 'code' ) ) ) );
	}
	// Photo placeholder box (hero): a colour box with "Photo" and an empty Image widget on top, so a picture can be added in Elementor.
	if ( 'div' === $tag && in_array( 'ezbc-ph', preg_split( '/\s+/', $cls ), true ) && ! $el->getElementsByTagName( 'img' )->length ) {
		return array(
			ezn_con(
				array( ezn_text( '<p>' . ( '' !== $text ? esc_html( $text ) : 'Photo' ) . '</p>', 'ezph__text' ), ezn_image( '', 'Photo to be added', 'ezph__img' ) ),
				$cls . ' ezph'
			),
		);
	}
	// Pop-ups and anything a script shows or hides (the `hidden` attribute, dialogs) stay whole as HTML.
	if ( ( $el->hasAttribute( 'hidden' ) && '' !== $text ) || 'dialog' === $el->getAttribute( 'role' ) ) {
		return array( ezn_widget( 'html', array( 'html' => ezn_h2n_outer( $el ) ) ) );
	}
	// The "Get our services brochure" form (page bands) becomes the [ez37_brochure_form] shortcode: same working form, words editable in Elementor.
	if ( 'form' === $tag && 'brochure' === $el->getAttribute( 'data-ez37-lead' ) && false !== strpos( $cls, 'ezlead__form--home' ) ) {
		$priv = '/privacy-policy/';
		foreach ( $el->getElementsByTagName( 'a' ) as $a ) {
			if ( false !== strpos( (string) $a->getAttribute( 'class' ), 'ezlead__link' ) ) {
				$priv = (string) $a->getAttribute( 'href' );
			}
		}
		return array( ezn_widget( 'shortcode', array( 'shortcode' => '[ez37_brochure_form privacy_url="' . esc_attr( $priv ) . '"]' ) ) );
	}
	// Working parts stay as HTML.
	if ( in_array( $tag, EZNC_RAW, true ) ) {
		return array( ezn_widget( 'html', array( 'html' => ezn_h2n_outer( $el ) ) ) );
	}
	if ( in_array( $tag, array( 'br', 'hr' ), true ) ) {
		return array();
	}
	// Images.
	if ( 'img' === $tag ) {
		return array( ezn_h2n_finish( ezn_image( (string) $el->getAttribute( 'src' ), (string) $el->getAttribute( 'alt' ), $cls ), $el ) );
	}
	// Headings.
	if ( preg_match( '/^h[1-6]$/', $tag ) ) {
		return array( ezn_h2n_finish( ezn_heading( ezn_h2n_inner( $el ), $tag, '' !== $cls ? $cls . ' ezn-t' : '' ), $el ) );
	}
	// Paragraphs.
	if ( 'p' === $tag ) {
		return '' === $text && false === stripos( ezn_h2n_inner( $el ), '<img' ) ? array() : array( ezn_h2n_finish( ezn_text( '<p>' . ezn_h2n_inner( $el ) . '</p>', '' !== $cls ? $cls . ' ezn-t' : '' ), $el ) );
	}
	// Lists, tables, FAQ items: one rich-text widget.
	if ( in_array( $tag, EZNC_TEXT, true ) ) {
		return array( ezn_h2n_finish( ezn_text( ezn_h2n_outer( $el ) ), $el ) );
	}
	// Buttons and links.
	if ( 'button' === $tag ) {
		$b = ezn_button( ezn_h2n_inner( $el ), '#', $cls );
		$b['settings']['link']['custom_attributes'] = ezn_h2n_data_attrs( $el );
		return array( ezn_h2n_finish( $b, $el ) );
	}
	if ( 'a' === $tag ) {
		$href = (string) $el->getAttribute( 'href' );
		$new  = '_blank' === $el->getAttribute( 'target' );
		if ( '' !== $text && preg_match( '/btn|button/i', $cls ) ) {
			$b = ezn_button( ezn_h2n_inner( $el ), $href, $cls, $new );
			$b['settings']['link']['custom_attributes'] = ezn_h2n_data_attrs( $el );
			return array( ezn_h2n_finish( $b, $el ) );
		}
		if ( ezn_h2n_inline_only( $el ) ) {
			if ( '' === $text ) {
				return array( ezn_widget( 'html', array( 'html' => ezn_h2n_outer( $el ) ) ) );
			}
			$h = ezn_heading( ezn_h2n_inner( $el ), 'div', '' !== $cls ? $cls . ' ezn-t' : 'ezn-t', $href );
			if ( $new ) {
				$h['settings']['link']['is_external'] = 'on';
			}
			return array( ezn_h2n_finish( $h, $el ) );
		}
		// A card wrapped in a link: a container that renders as the <a> itself (so "a.card" rules in the stylesheet still apply).
		$kids  = ezn_h2n_children( $el );
		$extra = array_merge(
			ezn_h2n_dir_extra( $cls ),
			array(
				'html_tag' => 'a',
				'link'     => array( 'url' => $href, 'is_external' => $new ? 'on' : '', 'nofollow' => '', 'custom_attributes' => '' ),
			)
		);
		return array( ezn_h2n_finish( ezn_con( $kids, $cls, $extra ), $el ) );
	}
	// Text-only spans, bold text, short divs: Heading widget (short) or Text Editor (long).
	if ( '' !== $text && ezn_h2n_inline_only( $el ) && ! ( 'div' === $tag && ezn_h2n_link_row( $el ) ) ) {
		if ( strlen( $text ) > 110 || ( 'div' === $tag && false !== stripos( ezn_h2n_inner( $el ), '<br' ) ) ) {
			return array( ezn_h2n_finish( ezn_text( '<p>' . ezn_h2n_inner( $el ) . '</p>', '' !== $cls ? $cls . ' ezn-t' : 'ezn-t' ), $el ) );
		}
		$size = in_array( $tag, EZNC_INLINE, true ) ? 'span' : 'div';
		$tcls = in_array( $tag, array( 'b', 'strong' ), true ) ? ' ezn-b' : ( in_array( $tag, array( 'i', 'em' ), true ) ? ' ezn-i' : '' );
		return array( ezn_h2n_finish( ezn_heading( ezn_h2n_inner( $el ), $size, trim( $cls . $tcls . ' ezn-t' ) ), $el ) );
	}
	// Everything else is a container.
	$kids = ezn_h2n_children( $el );
	if ( ! $kids && '' === $cls ) {
		return array();
	}
	return array( ezn_h2n_finish( ezn_con( $kids, $cls, ezn_h2n_dir_extra( $cls ) ), $el ) );
}

/**
 * Safety net used by ezn_save_page(): any HTML widget that still holds page content (words or pictures) is converted to
 * native widgets. Working parts (forms, scripts, video, the mentor hours chart) are left alone.
 */
function ezn_h2n_upgrade( array $els ): array {
	$out = array();
	foreach ( $els as $e ) {
		if ( 'widget' === ( $e['elType'] ?? '' ) && 'html' === ( $e['widgetType'] ?? '' ) ) {
			$h     = (string) ( $e['settings']['html'] ?? '' );
			$plain = trim( wp_strip_all_tags( (string) preg_replace( '#<(script|style|svg)\b.*?</\1>#is', '', $h ) ) );
			$part  = 1 === preg_match( '#<(canvas|iframe|video)\b|type="radio"#i', $h ) || false !== strpos( $h, 'ezmc-chart' ); // forms and pop-ups are kept whole by ezn_h2n() itself
			if ( ! $part && ( '' !== $plain || false !== stripos( $h, '<img' ) ) ) {
				foreach ( ezn_h2n( $h ) as $n ) {
					$out[] = $n;
				}
				continue;
			}
			$out[] = $e;
			continue;
		}
		if ( ! empty( $e['elements'] ) ) {
			$e['elements'] = ezn_h2n_upgrade( $e['elements'] );
		}
		$out[] = $e;
	}
	return $out;
}
