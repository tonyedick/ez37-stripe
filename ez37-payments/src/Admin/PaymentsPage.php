<?php
/**
 * Payments screen in wp-admin.
 *
 * @package EZ37\Payments
 */

declare( strict_types=1 );

namespace EZ37\Payments\Admin;

use EZ37\Payments\Checkout\CheckoutException;
use EZ37\Payments\Checkout\CheckoutService;
use EZ37\Payments\Config;
use EZ37\Payments\Email\EmailRepository;
use EZ37\Payments\Frontend\Template;
use EZ37\Payments\Fulfilment\FulfilmentService;
use EZ37\Payments\Plugin;
use EZ37\Payments\Resources\EntitlementRepository;
use EZ37\Payments\Support\Logger;
use EZ37\Payments\Transactions\TransactionRepository;
use EZ37\Payments\Webhooks\EventRepository;

/**
 * Payments menu: list, detail, and three administrator actions.
 *
 * - Retry fulfilment  (failed / failed_permanent)
 * - Resend email      (new link; the old link stops working)
 * - Revoke access     (after a manual refund in Stripe, decision D12)
 *
 * Viewing and acting both require the ez37_view_payments capability
 * (administrators). Every action is a POST with its own nonce, and is logged.
 * Refunds themselves are done in the Stripe Dashboard.
 */
final class PaymentsPage {

	public const SLUG   = 'ez37-payments';
	public const ACTION = 'ez37_payments_admin';

	public const ACTIONS = array( 'retry', 'resend', 'revoke', 'send_link' );

	public const EXPORT_ACTION = 'ez37_payments_export';

	public const DEFAULT_PER_PAGE  = 20;
	public const PER_PAGE_OPTIONS  = array( 10, 20, 50, 100 );

	/**
	 * Constructor.
	 *
	 * @param Config                $config       Configuration (mode).
	 * @param TransactionRepository $transactions Transactions.
	 * @param EventRepository       $events       Event log.
	 * @param EmailRepository       $emails       Email log.
	 * @param EntitlementRepository $entitlements Entitlements.
	 * @param FulfilmentService     $fulfilment   Fulfilment actions.
	 * @param Logger                $logger       Logger.
	 */
	public function __construct(
		private readonly Config $config,
		private readonly TransactionRepository $transactions,
		private readonly EventRepository $events,
		private readonly EmailRepository $emails,
		private readonly EntitlementRepository $entitlements,
		private readonly FulfilmentService $fulfilment,
		private readonly Logger $logger,
		private readonly ?CheckoutService $checkout = null
	) {}

	/**
	 * Register the menu and the action handler.
	 */
	public function register(): void {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_post_' . self::ACTION, array( $this, 'handle_action' ) );
		add_action( 'admin_post_' . self::EXPORT_ACTION, array( $this, 'handle_export' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/**
	 * Admin styles, on this screen only.
	 *
	 * @param string $hook_suffix Current admin page.
	 */
	public function enqueue( string $hook_suffix ): void {
		if ( 'toplevel_page_' . self::SLUG !== $hook_suffix ) {
			return;
		}

		wp_enqueue_style( 'ez37-payments-admin', plugins_url( 'assets/admin.css', EZ37_PAYMENTS_FILE ), array(), EZ37_PAYMENTS_VERSION );
	}

	/**
	 * Add the top-level Payments menu.
	 */
	public function add_menu(): void {
		add_menu_page(
			__( 'Payments', 'ez37-payments' ),
			__( 'Payments', 'ez37-payments' ),
			Plugin::CAPABILITY,
			self::SLUG,
			array( $this, 'render' ),
			'dashicons-money-alt',
			58
		);
	}

	/**
	 * Render the list or a single transaction.
	 */
	public function render(): void {
		if ( ! current_user_can( Plugin::CAPABILITY ) ) {
			wp_die( esc_html__( 'You do not have permission to view payments.', 'ez37-payments' ), '', array( 'response' => 403 ) );
		}

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only navigation parameters.
		$id     = isset( $_GET['transaction'] ) ? absint( $_GET['transaction'] ) : 0;
		$notice = isset( $_GET['ez37_notice'] ) ? sanitize_key( wp_unslash( $_GET['ez37_notice'] ) ) : '';
		$search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
		$status = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '';
		$paged  = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
		$per    = self::resolve_per_page( isset( $_GET['per_page'] ) ? absint( $_GET['per_page'] ) : 0 );
		// phpcs:enable

		$base_vars = array(
			'notice'   => self::notice_message( $notice ),
			'page_url' => admin_url( 'admin.php?page=' . self::SLUG ),
			'mode'     => $this->config->mode(),
		);

		if ( $id > 0 ) {
			$transaction = $this->transactions->find_by_id( $id );
			if ( null === $transaction ) {
				wp_die( esc_html__( 'Transaction not found.', 'ez37-payments' ), '', array( 'response' => 404 ) );
			}

			$entitlements = $this->entitlements->for_transaction( $id );

			$html = Template::render(
				'admin/detail.php',
				$base_vars + array(
					'transaction'  => $transaction,
					'events'       => $this->events->for_transaction( $id ),
					'emails'       => $this->emails->for_transaction( $id ),
					'entitlements' => $entitlements,
					'actions'      => self::available_actions( $transaction, $entitlements ),
					'action_url'   => admin_url( 'admin-post.php' ),
					'action_name'  => self::ACTION,
				)
			);
			echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Template escapes its output.
			return;
		}//end if

		$result = $this->transactions->search( $search, $status, $per, ( $paged - 1 ) * $per );

		$html = Template::render(
			'admin/list.php',
			$base_vars + array(
				'rows'   => $result['rows'],
				'total'  => $result['total'],
				'paged'  => $paged,
				'pages'  => max( 1, (int) ceil( $result['total'] / $per ) ),
				'search' => $search,
				'status' => $status,
				'per_page'     => $per,
				'per_page_opts' => self::PER_PAGE_OPTIONS,
				'export_url'   => admin_url( 'admin-post.php' ),
				'export_action' => self::EXPORT_ACTION,
				'export_max'   => PaymentsExport::MAX_ROWS,
			)
		);
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Template escapes its output.
	}

	/**
	 * Handle an administrator action (admin-post.php).
	 */
	public function handle_action(): void {
		if ( ! current_user_can( Plugin::CAPABILITY ) ) {
			wp_die( esc_html__( 'You do not have permission to change payments.', 'ez37-payments' ), '', array( 'response' => 403 ) );
		}

		$id   = isset( $_POST['transaction'] ) ? absint( $_POST['transaction'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified below with an action- and ID-specific nonce.
		$todo = isset( $_POST['ez37_do'] ) ? sanitize_key( wp_unslash( $_POST['ez37_do'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified below.

		if ( 0 === $id || ! in_array( $todo, self::ACTIONS, true ) ) {
			wp_die( esc_html__( 'Invalid request.', 'ez37-payments' ), '', array( 'response' => 400 ) );
		}

		check_admin_referer( self::nonce_action( $todo, $id ) );

		$transaction  = $this->transactions->find_by_id( $id );
		$entitlements = $this->entitlements->for_transaction( $id );

		if ( null === $transaction || ! in_array( $todo, self::available_actions( $transaction, $entitlements ), true ) ) {
			$this->redirect( $id, 'not_allowed' );
		}

		$notice = match ( $todo ) {
			'send_link' => $this->send_link( $id ),
			'retry'  => $this->fulfilment->retry( $id ) ? 'retried' : 'retry_failed',
			'resend' => $this->fulfilment->resend( $id ) ? 'resent' : 'resend_failed',
			'revoke' => $this->entitlements->revoke_for_transaction( $id ) > 0 ? 'revoked' : 'nothing_revoked',
		};

		$this->logger->info(
			'Administrator action on payment.',
			array(
				'action'      => $todo,
				'transaction' => (string) $transaction['public_id'],
				'user'        => get_current_user_id(),
				'result'      => $notice,
			)
		);

		$this->redirect( $id, $notice );
	}

	/**
	 * Confirm the place and email the payment link (see CheckoutService::send_payment_link()).
	 *
	 * @param int $id Request transaction ID.
	 * @return string Notice code.
	 */
	private function send_link( int $id ): string {
		if ( null === $this->checkout ) {
			return 'link_unavailable';
		}

		try {
			return $this->checkout->send_payment_link( $id );
		} catch ( CheckoutException $e ) {
			$this->logger->warning( 'Payment link refused.', array( 'reason' => $e->reason, 'detail' => $e->getMessage() ) );

			return CheckoutException::DISABLED === $e->reason ? 'link_disabled' : 'link_failed';
		}
	}

	/**
	 * Rows per page: one of the allowed options, otherwise the default.
	 *
	 * @param int $requested Requested value.
	 */
	public static function resolve_per_page( int $requested ): int {
		return in_array( $requested, self::PER_PAGE_OPTIONS, true ) ? $requested : self::DEFAULT_PER_PAGE;
	}

	/**
	 * Download the current list as CSV, Excel or PDF (admin-post.php).
	 *
	 * Same capability as viewing, a nonce, allow-listed parameters, and a cap on rows.
	 * The log records who exported what, never the customers' details.
	 */
	public function handle_export(): void {
		if ( ! current_user_can( Plugin::CAPABILITY ) ) {
			wp_die( esc_html__( 'You do not have permission to export payments.', 'ez37-payments' ), '', array( 'response' => 403 ) );
		}

		check_admin_referer( self::EXPORT_ACTION );

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Verified above.
		$format = isset( $_POST['format'] ) ? sanitize_key( wp_unslash( $_POST['format'] ) ) : '';
		$scope  = isset( $_POST['scope'] ) && 'all' === sanitize_key( wp_unslash( $_POST['scope'] ) ) ? 'all' : 'page';
		$search = isset( $_POST['s'] ) ? sanitize_text_field( wp_unslash( $_POST['s'] ) ) : '';
		$status = isset( $_POST['status'] ) ? sanitize_key( wp_unslash( $_POST['status'] ) ) : '';
		$paged  = isset( $_POST['paged'] ) ? max( 1, absint( $_POST['paged'] ) ) : 1;
		$per    = self::resolve_per_page( isset( $_POST['per_page'] ) ? absint( $_POST['per_page'] ) : 0 );
		// phpcs:enable

		if ( ! in_array( $format, PaymentsExport::FORMATS, true ) ) {
			wp_die( esc_html__( 'Invalid request.', 'ez37-payments' ), '', array( 'response' => 400 ) );
		}

		$result = 'all' === $scope
			? $this->transactions->search( $search, $status, PaymentsExport::MAX_ROWS, 0 )
			: $this->transactions->search( $search, $status, $per, ( $paged - 1 ) * $per );

		if ( array() === $result['rows'] ) {
			$this->redirect_list( 'export_empty' );
		}

		$headers = self::export_headers();
		$rows    = array_map( array( $this, 'export_row' ), $result['rows'] );

		if ( 'xlsx' === $format ) {
			$body = PaymentsExport::xlsx( $headers, $rows );
			if ( null === $body ) {
				$this->redirect_list( 'export_unavailable' );
			}
		} elseif ( 'pdf' === $format ) {
			$keep   = array( 0, 1, 2, 3, 6, 8, 10, 11 );
			$weights = array( 9, 12, 28, 14, 18, 10, 9, 9 );
			$short  = array_map(
				static fn ( array $row ): array => array_map( static fn ( int $i ) => $row[ $i ], $keep ),
				$rows
			);
			$body   = PaymentsExport::pdf(
				array_map( static fn ( int $i ): string => $headers[ $i ], $keep ),
				$short,
				$weights,
				'EZ37 Solutions - Payments',
				sprintf(
					'Exported %s | %d row(s) | %s mode%s%s',
					wp_date( 'j M Y H:i T' ),
					count( $rows ),
					$this->config->mode(),
					'' !== $status ? ' | filter: ' . $status : '',
					'' !== $search ? ' | search applied' : ''
				)
			);
		} else {
			$body = PaymentsExport::csv( $headers, $rows );
		}

		$this->logger->info(
			'Payments exported.',
			array(
				'user'   => get_current_user_id(),
				'format' => $format,
				'scope'  => $scope,
				'rows'   => count( $rows ),
				'status' => $status,
				'search' => '' !== $search,
			)
		);

		[ $mime, $ext ] = PaymentsExport::file_type( $format );

		nocache_headers();
		header( 'Content-Type: ' . $mime );
		header( 'Content-Disposition: attachment; filename="ez37-payments-' . gmdate( 'Y-m-d-His' ) . '.' . $ext . '"' );
		header( 'Content-Length: ' . strlen( $body ) );
		header( 'X-Content-Type-Options: nosniff' );
		echo $body; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- A file download, not HTML.
		exit;
	}

	/**
	 * Column titles of the export.
	 *
	 * @return list<string>
	 */
	public static function export_headers(): array {
		return array(
			'Reference',
			'Date',
			'Customer',
			'Email',
			'Organisation',
			'Phone',
			'Programme',
			'Payment option',
			'Amount',
			'Currency',
			'Payment status',
			'Delivery status',
			'Mode',
		);
	}

	/**
	 * One transaction as an export row (same order as export_headers()).
	 *
	 * @param array<string, mixed> $t Transaction row.
	 * @return list<string|int|float>
	 */
	public function export_row( array $t ): array {
		$answers = array();
		if ( ! empty( $t['enrolment_json'] ) && is_string( $t['enrolment_json'] ) ) {
			$decoded = json_decode( $t['enrolment_json'], true );
			if ( is_array( $decoded ) ) {
				$answers = $decoded;
			}
		}

		$created  = is_string( $t['created_at'] ?? null ) ? strtotime( $t['created_at'] . ' UTC' ) : false;
		$currency = strtoupper( (string) $t['currency'] );

		return array(
			self::short_reference( (string) $t['public_id'] ),
			false === $created ? '' : (string) wp_date( 'Y-m-d H:i', $created ),
			(string) $t['customer_name'],
			(string) $t['customer_email'],
			is_scalar( $answers['organisation'] ?? null ) ? (string) $answers['organisation'] : '',
			is_scalar( $answers['phone'] ?? null ) ? (string) $answers['phone'] : '',
			(string) $t['offering_name'],
			is_scalar( $answers['payment_option'] ?? ( $answers['payment_plan'] ?? null ) ) ? (string) ( $answers['payment_option'] ?? $answers['payment_plan'] ) : '', // payment_plan: request-first forms.
			round( (int) $t['amount'] / 100, 2 ),
			$currency,
			self::status_label( (string) $t['payment_status'] ) . ( ! empty( $t['review_required'] ) ? ' (needs review)' : '' ),
			self::status_label( (string) $t['fulfilment_status'] ),
			(string) $t['stripe_mode'],
		);
	}

	/**
	 * Back to the list with a notice.
	 *
	 * @param string $notice Notice code.
	 */
	private function redirect_list( string $notice ): never {
		wp_safe_redirect( add_query_arg( array( 'page' => self::SLUG, 'ez37_notice' => $notice ), admin_url( 'admin.php' ) ) );
		exit;
	}

	/**
	 * Which actions make sense for a transaction right now.
	 *
	 * @param array<string, mixed>       $transaction  Transaction row.
	 * @param list<array<string, mixed>> $entitlements Its entitlements.
	 * @return list<string>
	 */
	public static function available_actions( array $transaction, array $entitlements ): array {
		if ( CheckoutService::can_send_payment_link( $transaction ) ) {
			return array( 'send_link' );
		}

		if ( 'paid' !== $transaction['payment_status'] || ! empty( $transaction['review_required'] ) ) {
			return array();
		}

		$active  = array_filter( $entitlements, static fn ( array $e ): bool => EntitlementRepository::ACTIVE === $e['status'] );
		$revoked = count( $active ) < count( $entitlements );
		$actions = array();

		if ( in_array( $transaction['fulfilment_status'], array( 'failed', 'failed_permanent' ), true ) && ! $revoked ) {
			$actions[] = 'retry';
		}
		if ( 'completed' === $transaction['fulfilment_status'] && ! $revoked ) {
			$actions[] = 'resend';
		}
		if ( array() !== $active ) {
			$actions[] = 'revoke';
		}

		return $actions;
	}

	/**
	 * Nonce action string for one action on one transaction.
	 *
	 * @param string $todo Action.
	 * @param int    $id   Transaction ID.
	 */
	public static function nonce_action( string $todo, int $id ): string {
		return self::ACTION . '_' . $todo . '_' . $id;
	}

	/**
	 * Message for a notice code.
	 *
	 * @param string $code Notice code.
	 */
	public static function notice_message( string $code ): string {
		return match ( $code ) {
			'retried'         => __( 'Fulfilment completed: the customer email was sent.', 'ez37-payments' ),
			'retry_failed'    => __( 'Fulfilment failed again. Check the error below and the server log.', 'ez37-payments' ),
			'resent'          => __( 'The customer email was sent again with a new download link. The previous link no longer works.', 'ez37-payments' ),
			'resend_failed'   => __( 'The email could not be resent. Check the error below and the server log.', 'ez37-payments' ),
			'revoked'         => __( 'Access revoked. The customer’s download link no longer works.', 'ez37-payments' ),
			'nothing_revoked' => __( 'There was no active access to revoke.', 'ez37-payments' ),
			'link_sent'       => __( 'Place confirmed. The payment link was emailed to the customer (it works for 24 hours). Their payment will appear as a new line in this list.', 'ez37-payments' ),
			'link_email_failed' => __( 'The payment link was created but the email could not be sent. Check the server mail settings, then contact the customer directly.', 'ez37-payments' ),
			'link_failed'     => __( 'The payment link could not be created. Nothing was sent. Check the server log, then try again.', 'ez37-payments' ),
			'link_disabled'   => __( 'Payments are switched off or not set up (checkout is disabled). Nothing was sent.', 'ez37-payments' ),
			'link_unavailable' => __( 'Payment links are not available right now.', 'ez37-payments' ),
			'not_allowed'     => __( 'That action is not available for this payment.', 'ez37-payments' ),
			'export_empty'    => __( 'Nothing to export: no payments match the current filter.', 'ez37-payments' ),
			'export_unavailable' => __( 'Excel export needs the PHP zip extension, which is not enabled on this server. Use CSV or PDF instead.', 'ez37-payments' ),
			default           => '',
		};
	}

	/**
	 * Short customer-facing reference (the one shown in emails).
	 *
	 * @param string $public_id Full public ID.
	 */
	public static function short_reference( string $public_id ): string {
		return strtoupper( substr( $public_id, 0, 10 ) );
	}

	/**
	 * A stored UTC datetime in the site timezone, or a dash.
	 *
	 * @param mixed $utc "Y-m-d H:i:s" in UTC, or null.
	 */
	public static function local_time( mixed $utc ): string {
		$timestamp = is_string( $utc ) && '' !== $utc ? strtotime( $utc . ' UTC' ) : false;
		if ( false === $timestamp ) {
			return '—';
		}

		return (string) wp_date( (string) get_option( 'date_format' ) . ' ' . (string) get_option( 'time_format' ) . ' T', $timestamp );
	}

	/**
	 * Human label for a status value.
	 *
	 * @param string $status Status value.
	 */
	public static function status_label( string $status ): string {
		$labels = array(
			'pending'          => __( 'Pending', 'ez37-payments' ),
			'processing'       => __( 'Processing', 'ez37-payments' ),
			'paid'             => __( 'Paid', 'ez37-payments' ),
			'failed'           => __( 'Failed', 'ez37-payments' ),
			'expired'          => __( 'Expired', 'ez37-payments' ),
			'review'           => __( 'Needs review', 'ez37-payments' ),
			'not_started'      => __( 'Not started', 'ez37-payments' ),
			'in_progress'      => __( 'In progress', 'ez37-payments' ),
			'invoice_requested' => __( 'Invoice requested', 'ez37-payments' ),
			'link_sent'        => __( 'Payment link sent', 'ez37-payments' ),
			'registered'       => __( 'Registered (free)', 'ez37-payments' ),
			'completed'        => __( 'Delivered', 'ez37-payments' ),
			'failed_permanent' => __( 'Failed — action needed', 'ez37-payments' ),
			'active'           => __( 'Active', 'ez37-payments' ),
			'revoked'          => __( 'Revoked', 'ez37-payments' ),
			'sent'             => __( 'Sent', 'ez37-payments' ),
			'sending'          => __( 'Sending', 'ez37-payments' ),
		);

		return $labels[ $status ] ?? $status;
	}

	/**
	 * Small coloured label for a status value (escaped HTML).
	 *
	 * @param string $status Status value.
	 */
	public static function status_badge( string $status ): string {
		$tone = match ( $status ) {
			'paid', 'completed', 'active', 'sent'                => 'good',
			'failed', 'failed_permanent', 'review', 'revoked'    => 'bad',
			'pending', 'processing', 'in_progress', 'sending', 'invoice_requested', 'link_sent' => 'wait',
			'registered'                                         => 'good',
			default                                              => 'neutral',
		};

		return sprintf(
			'<span class="ez37-badge ez37-badge--%s">%s</span>',
			esc_attr( $tone ),
			esc_html( self::status_label( $status ) )
		);
	}

	/**
	 * Link to the payment in the Stripe Dashboard (where refunds are made).
	 *
	 * @param string $payment_intent_id PaymentIntent ID.
	 * @param string $mode              test | live.
	 */
	public static function stripe_dashboard_url( string $payment_intent_id, string $mode ): string {
		return 'https://dashboard.stripe.com/' . ( 'live' === $mode ? '' : 'test/' ) . 'payments/' . rawurlencode( $payment_intent_id );
	}

	/**
	 * Back to the transaction with a notice.
	 *
	 * @param int    $id     Transaction ID.
	 * @param string $notice Notice code.
	 */
	private function redirect( int $id, string $notice ): never {
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'        => self::SLUG,
					'transaction' => $id,
					'ez37_notice' => $notice,
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}
}
