<?php
/**
 * Payment link after the team confirms a place (request-first enrolment).
 *
 * @package EZ37\Payments
 */

declare( strict_types=1 );

namespace EZ37\Payments\Tests\Unit;

use EZ37\Payments\Checkout\CheckoutService;
use EZ37\Payments\Transactions\PaymentStatus;
use PHPUnit\Framework\TestCase;

final class PaymentLinkTest extends TestCase {

	/**
	 * @param array<string, string> $answers Enrolment answers.
	 * @param string                $status  Payment status.
	 * @return array<string, mixed>
	 */
	private static function request( array $answers, string $status = 'invoice_requested' ): array {
		return array(
			'payment_status' => $status,
			'enrolment_json' => json_encode( $answers ),
		);
	}

	public function test_full_payment_in_dollars_can_be_sent_a_link(): void {
		$this->assertTrue( CheckoutService::can_send_payment_link( self::request( array( 'payment_plan' => 'Pay in full', 'currency' => 'US dollars (USD)' ) ) ) );
	}

	public function test_instalments_other_currency_old_forms_and_other_statuses_cannot(): void {
		$this->assertFalse( CheckoutService::can_send_payment_link( self::request( array( 'payment_plan' => '4 payments', 'currency' => 'US dollars (USD)' ) ) ) );
		$this->assertFalse( CheckoutService::can_send_payment_link( self::request( array( 'payment_plan' => 'Pay in full', 'currency' => 'Nigerian naira (NGN)' ) ) ) );
		$this->assertFalse( CheckoutService::can_send_payment_link( self::request( array( 'payment_option' => '2 instalments' ) ) ) );
		$this->assertFalse( CheckoutService::can_send_payment_link( self::request( array( 'payment_plan' => 'Pay in full' ), 'paid' ) ) );
		$this->assertFalse( CheckoutService::can_send_payment_link( self::request( array( 'payment_plan' => 'Pay in full' ), 'link_sent' ) ) );
		$this->assertFalse( CheckoutService::can_send_payment_link( array( 'payment_status' => 'invoice_requested' ) ) );
	}

	public function test_link_sent_is_final_and_only_reachable_from_an_open_request(): void {
		$this->assertTrue( PaymentStatus::InvoiceRequested->can_transition_to( PaymentStatus::LinkSent ) );
		$this->assertTrue( PaymentStatus::LinkSent->is_final() );
		$this->assertSame( array( PaymentStatus::InvoiceRequested ), PaymentStatus::LinkSent->allowed_from() );
		$this->assertFalse( PaymentStatus::Pending->can_transition_to( PaymentStatus::LinkSent ) );
	}
}
