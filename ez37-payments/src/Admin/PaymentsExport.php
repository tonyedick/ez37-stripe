<?php
/**
 * Builds CSV, Excel (.xlsx) and PDF files from payment rows.
 *
 * Pure formatting: no WordPress calls, no database. The Payments screen builds the rows
 * (strings and numbers) and this class turns them into a file. No third-party library:
 * the .xlsx is a small ZIP of XML parts and the PDF is a plain table drawn with the
 * standard Helvetica fonts.
 *
 * @package EZ37\Payments
 */

declare( strict_types=1 );

namespace EZ37\Payments\Admin;

/**
 * Export file builders.
 */
final class PaymentsExport {

	public const FORMATS = array( 'csv', 'xlsx', 'pdf' );

	/**
	 * Hard cap on rows in one export (memory and time).
	 */
	public const MAX_ROWS = 5000;

	/**
	 * MIME type and file extension per format.
	 *
	 * @param string $format One of FORMATS.
	 * @return array{0: string, 1: string}
	 */
	public static function file_type( string $format ): array {
		return match ( $format ) {
			'xlsx'  => array( 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'xlsx' ),
			'pdf'   => array( 'application/pdf', 'pdf' ),
			default => array( 'text/csv; charset=utf-8', 'csv' ),
		};
	}

	/**
	 * CSV (UTF-8 with a byte-order mark so Excel opens accents correctly).
	 *
	 * Cells that start with a formula character are prefixed with an apostrophe, so a
	 * customer cannot plant a formula that runs when the administrator opens the file.
	 *
	 * @param list<string>                    $headers Column titles.
	 * @param list<list<string|int|float>>    $rows    Rows.
	 */
	public static function csv( array $headers, array $rows ): string {
		$handle = fopen( 'php://temp', 'r+' );
		if ( false === $handle ) {
			return '';
		}

		fwrite( $handle, "\xEF\xBB\xBF" );
		fputcsv( $handle, array_map( array( self::class, 'csv_cell' ), $headers ), ',', '"', '' );
		foreach ( $rows as $row ) {
			fputcsv( $handle, array_map( array( self::class, 'csv_cell' ), $row ), ',', '"', '' );
		}

		rewind( $handle );
		$out = (string) stream_get_contents( $handle );
		fclose( $handle );

		return $out;
	}

	/**
	 * One CSV cell, neutralised against spreadsheet formula injection.
	 *
	 * A plain international phone number (+234 813 ...) is left alone: it cannot run a formula.
	 *
	 * @param string|int|float $value Cell value.
	 */
	public static function csv_cell( string|int|float $value ): string|int|float {
		if ( ! is_string( $value ) || '' === $value ) {
			return $value;
		}

		if ( 1 === preg_match( '/^\+[0-9][0-9 ()\-]*$/', $value ) ) {
			return $value;
		}

		return 1 === preg_match( '/^[=+\-@\t\r]/', $value ) ? "'" . $value : $value;
	}

	/**
	 * Excel workbook (.xlsx), or null when the PHP zip extension is missing.
	 *
	 * Text is written as inline strings, which a spreadsheet never evaluates as a formula.
	 * Numbers (the amount) are real numbers so they can be summed.
	 *
	 * @param list<string>                 $headers Column titles.
	 * @param list<list<string|int|float>> $rows    Rows.
	 * @param string                       $sheet   Worksheet name.
	 */
	public static function xlsx( array $headers, array $rows, string $sheet = 'Payments' ): ?string {
		if ( ! class_exists( \ZipArchive::class ) ) {
			return null;
		}

		$path = tempnam( sys_get_temp_dir(), 'ez37x' );
		if ( false === $path ) {
			return null;
		}

		$zip = new \ZipArchive();
		if ( true !== $zip->open( $path, \ZipArchive::OVERWRITE ) ) {
			@unlink( $path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.unlink_unlink -- Temp file.
			return null;
		}

		$columns = count( $headers );
		$last    = self::column_letter( max( 0, $columns - 1 ) );
		$widths  = '';
		for ( $i = 0; $i < $columns; $i++ ) {
			$longest = mb_strlen( $headers[ $i ] );
			foreach ( array_slice( $rows, 0, 200 ) as $row ) {
				$longest = max( $longest, mb_strlen( (string) ( $row[ $i ] ?? '' ) ) );
			}
			$widths .= sprintf( '<col min="%1$d" max="%1$d" width="%2$d" customWidth="1"/>', $i + 1, min( 48, max( 10, $longest + 2 ) ) );
		}

		$sheet_rows = '<row r="1">';
		foreach ( $headers as $i => $title ) {
			$sheet_rows .= self::xlsx_text_cell( self::column_letter( $i ) . '1', $title, 1 );
		}
		$sheet_rows .= '</row>';

		foreach ( $rows as $n => $row ) {
			$r           = $n + 2;
			$sheet_rows .= '<row r="' . $r . '">';
			foreach ( array_values( $row ) as $i => $value ) {
				$ref = self::column_letter( $i ) . $r;
				if ( is_int( $value ) || is_float( $value ) ) {
					$sheet_rows .= '<c r="' . $ref . '" s="2"><v>' . self::number( $value ) . '</v></c>';
				} else {
					$sheet_rows .= self::xlsx_text_cell( $ref, (string) $value, 0 );
				}
			}
			$sheet_rows .= '</row>';
		}

		$count = count( $rows ) + 1;

		$zip->addFromString( '[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>' );
		$zip->addFromString( '_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>' );
		$zip->addFromString( 'xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="' . self::xml( substr( $sheet, 0, 31 ) ) . '" sheetId="1" r:id="rId1"/></sheets></workbook>' );
		$zip->addFromString( 'xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>' );
		$zip->addFromString( 'xl/styles.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font></fonts><fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FF4338CA"/><bgColor indexed="64"/></patternFill></fill></fills><borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="3"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/><xf numFmtId="2" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/></cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>' );
		$zip->addFromString(
			'xl/worksheets/sheet1.xml',
			'<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews><cols>' . $widths . '</cols><sheetData>' . $sheet_rows . '</sheetData><autoFilter ref="A1:' . $last . $count . '"/></worksheet>'
		);
		$zip->close();

		$data = file_get_contents( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Own temp file.
		@unlink( $path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.unlink_unlink -- Temp file.

		return false === $data ? null : $data;
	}

	/**
	 * PDF table, landscape A4, one header row repeated on every page.
	 *
	 * @param list<string>                 $headers Column titles.
	 * @param list<list<string|int|float>> $rows    Rows (same column order as $headers).
	 * @param list<int>                    $weights Relative column widths.
	 * @param string                       $title   Title shown on the first page.
	 * @param string                       $meta    One line under the title (date, filters, count).
	 */
	public static function pdf( array $headers, array $rows, array $weights, string $title, string $meta ): string {
		$page_w   = 842.0;
		$page_h   = 595.0;
		$margin   = 28.0;
		$font     = 7.0;
		$lead     = 8.6;
		$pad      = 3.0;
		$head_h   = 16.0;
		$usable   = $page_w - 2 * $margin;
		$sum      = max( 1, array_sum( $weights ) );
		$col_w    = array();
		foreach ( $weights as $w ) {
			$col_w[] = $usable * $w / $sum;
		}

		// Lay out: wrap every cell, work out each row's height, then split into pages.
		$laid = array();
		foreach ( $rows as $row ) {
			$cells = array();
			$lines = 1;
			foreach ( array_values( $row ) as $i => $value ) {
				$text    = is_float( $value ) ? number_format( $value, 2 ) : (string) $value;
				$wrapped = self::wrap( self::to_latin1( $text ), $col_w[ $i ] - 2 * $pad, $font, 3 );
				$cells[] = $wrapped;
				$lines   = max( $lines, count( $wrapped ) );
			}
			$laid[] = array( $cells, $lines * $lead + 2 * $pad );
		}

		$first_top = $page_h - $margin - 34.0;
		$next_top  = $page_h - $margin;
		$bottom    = $margin + 14.0;
		$pages     = array();
		$current   = array();
		$y         = $first_top - $head_h;
		foreach ( $laid as $item ) {
			if ( $y - $item[1] < $bottom && array() !== $current ) {
				$pages[]  = $current;
				$current  = array();
				$y        = $next_top - $head_h;
			}
			$current[] = array( $item[0], $item[1], $y );
			$y        -= $item[1];
		}
		$pages[] = $current;
		$total   = count( $pages );

		$objects = array();
		$kids    = array();
		// Objects: 1 catalog, 2 pages, 3 Helvetica, 4 Helvetica-Bold, then (page, content) pairs.
		foreach ( $pages as $index => $items ) {
			$top = 0 === $index ? $first_top : $next_top;
			$c   = '';

			if ( 0 === $index ) {
				$c .= self::pdf_text( $margin, $page_h - $margin - 12, 'F2', 13, self::to_latin1( $title ), '0.08 0.07 0.25' );
				$c .= self::pdf_text( $margin, $page_h - $margin - 27, 'F1', 8, self::to_latin1( $meta ), '0.35 0.35 0.45' );
			}

			// Header row.
			$c .= '0.26 0.22 0.79 rg ' . self::n( $margin ) . ' ' . self::n( $top - $head_h ) . ' ' . self::n( $usable ) . ' ' . self::n( $head_h ) . " re f\n";
			$x  = $margin;
			foreach ( $headers as $i => $label ) {
				$c .= self::pdf_text( $x + $pad, $top - $head_h + 5, 'F2', 7.5, self::to_latin1( $label ), '1 1 1' );
				$x += $col_w[ $i ];
			}

			// Body rows.
			foreach ( $items as [ $cells, $height, $row_top ] ) {
				$x = $margin;
				foreach ( $cells as $i => $lines ) {
					foreach ( $lines as $n => $line ) {
						$c .= self::pdf_text( $x + $pad, $row_top - $pad - $font - $n * $lead + 1.5, 'F1', $font, $line, '0.1 0.1 0.2' );
					}
					$x += $col_w[ $i ];
				}
				$c .= '0.85 0.86 0.92 RG 0.4 w ' . self::n( $margin ) . ' ' . self::n( $row_top - $height ) . ' m ' . self::n( $margin + $usable ) . ' ' . self::n( $row_top - $height ) . " l S\n";
			}

			$c .= self::pdf_text( $page_w - $margin - 60, $margin - 4, 'F1', 7.5, 'Page ' . ( $index + 1 ) . ' of ' . $total, '0.35 0.35 0.45' );

			$content_no = 6 + 2 * $index;
			$page_no    = 5 + 2 * $index;
			$kids[]     = $page_no . ' 0 R';
			$objects[ $page_no ]    = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ' . self::n( $page_w ) . ' ' . self::n( $page_h ) . '] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents ' . $content_no . ' 0 R >>';
			$objects[ $content_no ] = '<< /Length ' . strlen( $c ) . " >>\nstream\n" . $c . "endstream";
		}

		$objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
		$objects[2] = '<< /Type /Pages /Kids [' . implode( ' ', $kids ) . '] /Count ' . $total . ' >>';
		$objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
		$objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
		ksort( $objects );

		$pdf     = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
		$offsets = array();
		foreach ( $objects as $no => $body ) {
			$offsets[ $no ] = strlen( $pdf );
			$pdf           .= $no . " 0 obj\n" . $body . "\nendobj\n";
		}
		$xref = strlen( $pdf );
		$max  = max( array_keys( $objects ) );
		$pdf .= "xref\n0 " . ( $max + 1 ) . "\n0000000000 65535 f \n";
		for ( $i = 1; $i <= $max; $i++ ) {
			$pdf .= sprintf( "%010d 00000 n \n", $offsets[ $i ] ?? 0 );
		}
		$pdf .= "trailer\n<< /Size " . ( $max + 1 ) . " /Root 1 0 R >>\nstartxref\n" . $xref . "\n%%EOF\n";

		return $pdf;
	}

	/**
	 * Letter(s) for a zero-based column index (0 = A, 26 = AA).
	 *
	 * @param int $index Column index.
	 */
	public static function column_letter( int $index ): string {
		$letters = '';
		$index  += 1;
		while ( $index > 0 ) {
			$mod     = ( $index - 1 ) % 26;
			$letters = chr( 65 + $mod ) . $letters;
			$index   = intdiv( $index - 1, 26 );
		}
		return $letters;
	}

	/**
	 * One inline-string cell.
	 *
	 * @param string $ref   Cell reference, e.g. B3.
	 * @param string $text  Text.
	 * @param int    $style Style index.
	 */
	private static function xlsx_text_cell( string $ref, string $text, int $style ): string {
		return '<c r="' . $ref . '" t="inlineStr"' . ( $style > 0 ? ' s="' . $style . '"' : '' ) . '><is><t xml:space="preserve">' . self::xml( $text ) . '</t></is></c>';
	}

	/**
	 * Text safe for an XML element or attribute (invalid control characters removed).
	 *
	 * @param string $text Text.
	 */
	private static function xml( string $text ): string {
		$clean = (string) preg_replace( '/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}]/u', '', $text );
		return htmlspecialchars( $clean, ENT_XML1 | ENT_QUOTES, 'UTF-8' );
	}

	/**
	 * A locale-independent number for XML.
	 *
	 * @param int|float $value Number.
	 */
	private static function number( int|float $value ): string {
		return rtrim( rtrim( sprintf( '%.4F', $value ), '0' ), '.' ) ?: '0';
	}

	/**
	 * A number for a PDF operator.
	 *
	 * @param float $value Number.
	 */
	private static function n( float $value ): string {
		return rtrim( rtrim( sprintf( '%.2F', $value ), '0' ), '.' ) ?: '0';
	}

	/**
	 * One text-drawing operation.
	 *
	 * @param float  $x      X.
	 * @param float  $y      Baseline Y.
	 * @param string $font   F1 or F2.
	 * @param float  $size   Font size.
	 * @param string $text   Latin-1 text (already converted).
	 * @param string $colour "r g b" 0..1.
	 */
	private static function pdf_text( float $x, float $y, string $font, float $size, string $text, string $colour ): string {
		$escaped = str_replace( array( '\\', '(', ')' ), array( '\\\\', '\\(', '\\)' ), $text );
		$escaped = (string) preg_replace( '/[\x00-\x1F]/', ' ', $escaped );

		return $colour . ' rg BT /' . $font . ' ' . self::n( $size ) . ' Tf ' . self::n( $x ) . ' ' . self::n( $y ) . ' Td (' . $escaped . ") Tj ET\n";
	}

	/**
	 * UTF-8 to Windows-1252 for the PDF's standard fonts (unsupported characters become "?").
	 *
	 * @param string $text UTF-8 text.
	 */
	private static function to_latin1( string $text ): string {
		$text = str_replace( array( '–', '—', '’', '‘', '“', '”', '…' ), array( '-', '-', "'", "'", '"', '"', '...' ), $text );
		$out  = function_exists( 'iconv' ) ? @iconv( 'UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $text ) : false; // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Unconvertible characters are dropped.
		if ( false === $out ) {
			$out = (string) preg_replace( '/[^\x20-\x7E]/', '?', $text );
		}
		return $out;
	}

	/**
	 * Width of a string in Helvetica, in points.
	 *
	 * @param string $text Latin-1 text.
	 * @param float  $size Font size.
	 */
	private static function text_width( string $text, float $size ): float {
		static $w = array( 278, 278, 355, 556, 556, 889, 667, 191, 333, 333, 389, 584, 278, 333, 278, 278, 556, 556, 556, 556, 556, 556, 556, 556, 556, 556, 278, 278, 584, 584, 584, 556, 1015, 667, 667, 722, 722, 667, 611, 778, 722, 278, 500, 667, 556, 833, 722, 778, 667, 778, 722, 667, 611, 722, 667, 944, 667, 667, 611, 278, 278, 278, 469, 556, 333, 556, 556, 500, 556, 556, 278, 556, 556, 222, 222, 500, 222, 833, 556, 556, 556, 556, 333, 500, 278, 556, 500, 722, 500, 500, 500, 334, 260, 334, 584 );

		$total = 0;
		$len   = strlen( $text );
		for ( $i = 0; $i < $len; $i++ ) {
			$c      = ord( $text[ $i ] );
			$total += ( $c >= 32 && $c <= 126 ) ? $w[ $c - 32 ] : 556;
		}
		return $total * $size / 1000;
	}

	/**
	 * Wrap text into at most $max_lines lines no wider than $width points (last line ends in "..." if cut).
	 *
	 * @param string $text      Latin-1 text.
	 * @param float  $width     Available width.
	 * @param float  $size      Font size.
	 * @param int    $max_lines Maximum lines.
	 * @return list<string>
	 */
	private static function wrap( string $text, float $width, float $size, int $max_lines ): array {
		$text = trim( (string) preg_replace( '/\s+/', ' ', $text ) );
		if ( '' === $text ) {
			return array( '' );
		}

		$lines   = array();
		$current = '';
		foreach ( explode( ' ', $text ) as $word ) {
			// Break a word that is wider than the column.
			while ( self::text_width( $word, $size ) > $width && strlen( $word ) > 1 ) {
				$cut = strlen( $word ) - 1;
				while ( $cut > 1 && self::text_width( substr( $word, 0, $cut ), $size ) > $width ) {
					--$cut;
				}
				if ( '' !== $current ) {
					$lines[] = $current;
					$current = '';
				}
				$lines[] = substr( $word, 0, $cut );
				$word    = substr( $word, $cut );
			}

			$try = '' === $current ? $word : $current . ' ' . $word;
			if ( self::text_width( $try, $size ) <= $width ) {
				$current = $try;
			} else {
				$lines[] = $current;
				$current = $word;
			}
		}
		if ( '' !== $current ) {
			$lines[] = $current;
		}

		if ( count( $lines ) > $max_lines ) {
			$lines                  = array_slice( $lines, 0, $max_lines );
			$last                   = rtrim( $lines[ $max_lines - 1 ] );
			$lines[ $max_lines - 1 ] = substr( $last, 0, max( 0, strlen( $last ) - 3 ) ) . '...';
		}

		return $lines;
	}
}
