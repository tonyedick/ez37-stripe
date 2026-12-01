<?php
/**
 * Tests for the payments export file builders.
 *
 * @package EZ37\Payments\Tests
 */

declare( strict_types=1 );

namespace EZ37\Payments\Tests\Unit;

use EZ37\Payments\Admin\PaymentsExport;
use EZ37\Payments\Admin\PaymentsPage;
use PHPUnit\Framework\TestCase as PhpUnitTestCase;

final class PaymentsExportTest extends PhpUnitTestCase {

	public function test_csv_cell_neutralises_formulas(): void {
		foreach ( array( '=SUM(A1)', '+1+1', '-2', '@cmd', "\tx" ) as $bad ) {
			$this->assertSame( "'" . $bad, PaymentsExport::csv_cell( $bad ) );
		}
		$this->assertSame( '+234 813 089 8773', PaymentsExport::csv_cell( '+234 813 089 8773' ) );
		$this->assertSame( 'Ada', PaymentsExport::csv_cell( 'Ada' ) );
		$this->assertSame( 10.5, PaymentsExport::csv_cell( 10.5 ) );
	}

	public function test_csv_has_bom_header_and_rows(): void {
		$csv = PaymentsExport::csv( array( 'A', 'B' ), array( array( 'x, y', 5.5 ) ) );
		$this->assertStringStartsWith( "\xEF\xBB\xBF", $csv );
		$this->assertStringContainsString( "A,B\n", $csv );
		$this->assertStringContainsString( '"x, y",5.5', $csv );
	}

	public function test_xlsx_is_a_zip_with_a_worksheet(): void {
		if ( ! class_exists( \ZipArchive::class ) ) {
			$this->markTestSkipped( 'zip extension missing' );
		}
		$data = PaymentsExport::xlsx( array( 'A' ), array( array( '=1+1' ), array( 3.5 ) ) );
		$this->assertIsString( $data );
		$this->assertStringStartsWith( 'PK', $data );

		$tmp = tempnam( sys_get_temp_dir(), 't' );
		file_put_contents( $tmp, $data );
		$zip = new \ZipArchive();
		$zip->open( $tmp );
		$sheet = (string) $zip->getFromName( 'xl/worksheets/sheet1.xml' );
		$zip->close();
		unlink( $tmp );

		$this->assertStringContainsString( 't="inlineStr"', $sheet );
		$this->assertStringNotContainsString( '<f>', $sheet );
		$this->assertStringContainsString( '<v>3.5</v>', $sheet );
	}

	public function test_pdf_is_valid_and_paginates(): void {
		$rows = array();
		for ( $i = 0; $i < 150; $i++ ) {
			$rows[] = array( 'EZ' . $i, 'Name (x) \\ ' . $i );
		}
		$pdf = PaymentsExport::pdf( array( 'Ref', 'Name' ), $rows, array( 1, 3 ), 'T', 'M' );
		$this->assertStringStartsWith( '%PDF-1.4', $pdf );
		$this->assertStringEndsWith( "%%EOF\n", $pdf );
		$this->assertMatchesRegularExpression( '/\/Count [2-9]/', $pdf );
	}

	public function test_per_page_is_allow_listed(): void {
		$this->assertSame( 50, PaymentsPage::resolve_per_page( 50 ) );
		$this->assertSame( PaymentsPage::DEFAULT_PER_PAGE, PaymentsPage::resolve_per_page( 7 ) );
		$this->assertSame( PaymentsPage::DEFAULT_PER_PAGE, PaymentsPage::resolve_per_page( 0 ) );
	}

	public function test_column_letters(): void {
		$this->assertSame( 'A', PaymentsExport::column_letter( 0 ) );
		$this->assertSame( 'Z', PaymentsExport::column_letter( 25 ) );
		$this->assertSame( 'AA', PaymentsExport::column_letter( 26 ) );
	}
}
