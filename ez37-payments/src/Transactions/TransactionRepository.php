<?php
/**
 * Transaction persistence.
 *
 * @package EZ37\Payments
 */

declare( strict_types=1 );

namespace EZ37\Payments\Transactions;

use EZ37\Payments\Install\Schema;
use EZ37\Payments\Offerings\Offering;

/**
 * All SQL for ez37_transactions lives here.
 *
 * Creates pending transactions, attaches Checkout Sessions, records failures,
 * looks transactions up by session and applies atomic payment-state
 * transitions (from verified webhooks).
 *
 * Uses $wpdb->insert()/update() (which prepare values internally) and
 * $wpdb->prepare() for any hand-written SQL. Not final, so unit tests can mock it.
 */
class TransactionRepository {

	/**
	 * Create a pending transaction for an offering.
	 *
	 * @param Offering $offering Offering being bought.
	 * @param string   $price_id Stripe Price ID used.
	 * @param string   $mode     "test" or "live".
	 * @param string   $name     Validated customer name.
	 * @param string   $email    Validated customer email.
	 * @return array{id: int, public_id: string}
	 *
	 * @param array<string, string>|null $enrolment Validated enrolment answers, or null.
	 * @param array{key: string, version: string, hash: string, accepted_at: string}|null $agreement Agreement acceptance, or null.
	 *
	 * @throws \RuntimeException When the row cannot be inserted.
	 */
	public function create_pending( Offering $offering, string $price_id, string $mode, string $name, string $email, ?array $enrolment = null, ?array $agreement = null, PaymentStatus $status = PaymentStatus::Pending ): array {
		global $wpdb;

		$public_id = self::new_public_id();
		$now       = self::now();

		$row     = array(
			'public_id'         => $public_id,
			'offering_key'      => $offering->key,
			'offering_name'     => $offering->name,
			'stripe_price_id'   => $price_id,
			'amount'            => $offering->amount,
			'currency'          => $offering->currency,
			'customer_name'     => $name,
			'customer_email'    => $email,
			'stripe_mode'       => $mode,
			'payment_status'    => $status->value,
			'fulfilment_status' => FulfilmentStatus::NotStarted->value,
			'created_at'        => $now,
			'updated_at'        => $now,
		);
		$formats = array( '%s', '%s', '%s', '%s', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' );

		// Enrolment answers and the agreement acceptance are stored with the order.
		if ( null !== $enrolment && array() !== $enrolment ) {
			$json = wp_json_encode( $enrolment );
			if ( is_string( $json ) ) {
				$row['enrolment_json'] = $json;
				$formats[]             = '%s';
			}
		}
		if ( null !== $agreement ) {
			$row['agreement_key']         = $agreement['key'];
			$row['agreement_version']     = $agreement['version'];
			$row['agreement_hash']        = $agreement['hash'];
			$row['agreement_accepted_at'] = $agreement['accepted_at'];
			array_push( $formats, '%s', '%s', '%s', '%s' );
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Custom table; caching not appropriate for payment writes.
		$inserted = $wpdb->insert( Schema::table( Schema::TRANSACTIONS ), $row, $formats );

		if ( 1 !== $inserted ) {
			throw new \RuntimeException( 'Could not create transaction: ' . (string) $wpdb->last_error );
		}

		return array(
			'id'        => (int) $wpdb->insert_id,
			'public_id' => $public_id,
		);
	}

	/**
	 * Store the Checkout Session ID on a pending transaction.
	 *
	 * @param int    $id         Transaction ID.
	 * @param string $session_id Stripe Checkout Session ID.
	 */
	public function attach_checkout_session( int $id, string $session_id ): void {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table.
		$wpdb->update(
			Schema::table( Schema::TRANSACTIONS ),
			array(
				'stripe_checkout_session_id' => $session_id,
				'updated_at'                 => self::now(),
			),
			array(
				'id'             => $id,
				'payment_status' => PaymentStatus::Pending->value,
			),
			array( '%s', '%s' ),
			array( '%d', '%s' )
		);
	}

	/**
	 * Give an enrolment request back to the team after a payment link could not be created
	 * (the request had been claimed as link_sent so two clicks cannot create two orders).
	 *
	 * @param int $id Request transaction ID.
	 */
	public function release_link_claim( int $id ): void {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table.
		$wpdb->update(
			Schema::table( Schema::TRANSACTIONS ),
			array(
				'payment_status' => PaymentStatus::InvoiceRequested->value,
				'updated_at'     => self::now(),
			),
			array(
				'id'             => $id,
				'payment_status' => PaymentStatus::LinkSent->value,
			),
			array( '%s', '%s' ),
			array( '%d', '%s' )
		);
	}

	/**
	 * Mark a pending transaction as failed because no Checkout Session could be created.
	 *
	 * @param int    $id      Transaction ID.
	 * @param string $code    Machine-readable reason (max 64 chars).
	 * @param string $message Log-safe description (truncated to 500 chars).
	 */
	public function mark_session_failed( int $id, string $code, string $message ): void {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table.
		$wpdb->update(
			Schema::table( Schema::TRANSACTIONS ),
			array(
				'payment_status'  => PaymentStatus::Failed->value,
				'failure_code'    => substr( $code, 0, 64 ),
				'failure_message' => substr( $message, 0, 500 ),
				'updated_at'      => self::now(),
			),
			array(
				'id'             => $id,
				'payment_status' => PaymentStatus::Pending->value,
			),
			array( '%s', '%s', '%s', '%s' ),
			array( '%d', '%s' )
		);
	}

	/**
	 * Find a transaction by its Stripe Checkout Session ID.
	 *
	 * @param string $session_id Checkout Session ID.
	 * @return array<string, mixed>|null Row, or null when not found.
	 */
	public function find_by_session_id( string $session_id ): ?array {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table; payment state must be read fresh.
		$row = $wpdb->get_row(
			$wpdb->prepare(
				'SELECT * FROM %i WHERE stripe_checkout_session_id = %s LIMIT 1',
				Schema::table( Schema::TRANSACTIONS ),
				$session_id
			),
			ARRAY_A
		);

		return is_array( $row ) ? $row : null;
	}

	/**
	 * Transactions still waiting for payment confirmation that are old enough
	 * to suspect a missed webhook, oldest first.
	 *
	 * @param string $mode            "test" or "live" (only the active mode is reconciled).
	 * @param int    $min_age_minutes Ignore transactions younger than this.
	 * @param int    $max_age_hours   Ignore transactions older than this.
	 * @param int    $limit           Maximum rows.
	 * @return list<array<string, mixed>>
	 */
	public function find_unconfirmed( string $mode, int $min_age_minutes, int $max_age_hours, int $limit ): array {
		global $wpdb;

		$now = time();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table; payment state must be read fresh.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT * FROM %i WHERE payment_status IN (%s, %s) AND stripe_mode = %s AND stripe_checkout_session_id IS NOT NULL AND review_required = 0 AND created_at <= %s AND created_at >= %s ORDER BY created_at ASC LIMIT %d',
				Schema::table( Schema::TRANSACTIONS ),
				PaymentStatus::Pending->value,
				PaymentStatus::Processing->value,
				$mode,
				gmdate( 'Y-m-d H:i:s', $now - $min_age_minutes * 60 ),
				gmdate( 'Y-m-d H:i:s', $now - $max_age_hours * 3600 ),
				$limit
			),
			ARRAY_A
		);

		return is_array( $rows ) ? array_values( $rows ) : array();
	}

	/**
	 * Atomically move a transaction to a new payment status.
	 *
	 * The UPDATE only matches when the current status is one the target may be
	 * reached from (PaymentStatus::allowed_from()), so duplicate, concurrent or
	 * out-of-order calls cannot apply a change twice or move it backwards.
	 *
	 * @param int                            $id  Transaction ID.
	 * @param PaymentStatus                  $to  Target status.
	 * @param array<string, int|string|null> $set Extra columns to set in the same UPDATE.
	 * @return bool True only if this call changed the row.
	 *
	 * @throws \InvalidArgumentException On an invalid column name.
	 * @throws \RuntimeException On a database error.
	 */
	public function transition( int $id, PaymentStatus $to, array $set = array() ): bool {
		global $wpdb;

		$from = array_map( static fn ( PaymentStatus $status ): string => $status->value, $to->allowed_from() );
		if ( array() === $from ) {
			return false;
		}

		$set['payment_status'] = $to->value;
		$set['updated_at']     = self::now();

		$assignments = array();
		$args        = array( Schema::table( Schema::TRANSACTIONS ) );

		foreach ( $set as $column => $value ) {
			if ( 1 !== preg_match( '/^[a-z_]+$/', $column ) ) {
				throw new \InvalidArgumentException( 'Invalid column name.' );
			}

			$args[] = $column;
			if ( null === $value ) {
				$assignments[] = '%i = NULL';
				continue;
			}

			$assignments[] = is_int( $value ) ? '%i = %d' : '%i = %s';
			$args[]        = $value;
		}

		$args[] = $id;
		$args   = array_merge( $args, $from );

		$sql = 'UPDATE %i SET ' . implode( ', ', $assignments )
			. ' WHERE id = %d AND payment_status IN (' . implode( ', ', array_fill( 0, count( $from ), '%s' ) ) . ')';

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- $sql holds only placeholders; every value goes through prepare().
		$result = $wpdb->query( $wpdb->prepare( $sql, $args ) );

		if ( false === $result ) {
			throw new \RuntimeException( 'Transition failed: ' . (string) $wpdb->last_error );
		}

		return 1 === $result;
	}

	/**
	 * Flag a transaction for manual review. It will not be fulfilled automatically.
	 *
	 * @param int    $id      Transaction ID.
	 * @param string $code    Machine-readable reason (max 64 chars).
	 * @param string $message Log-safe description (truncated to 500 chars).
	 */
	public function flag_for_review( int $id, string $code, string $message ): void {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table.
		$wpdb->update(
			Schema::table( Schema::TRANSACTIONS ),
			array(
				'review_required' => 1,
				'failure_code'    => substr( $code, 0, 64 ),
				'failure_message' => substr( $message, 0, 500 ),
				'updated_at'      => self::now(),
			),
			array( 'id' => $id ),
			array( '%d', '%s', '%s', '%s' ),
			array( '%d' )
		);
	}

	/**
	 * Find a transaction by internal ID.
	 *
	 * @param int $id Transaction ID.
	 * @return array<string, mixed>|null
	 */
	public function find_by_id( int $id ): ?array {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table; payment state must be read fresh.
		$row = $wpdb->get_row(
			$wpdb->prepare( 'SELECT * FROM %i WHERE id = %d', Schema::table( Schema::TRANSACTIONS ), $id ),
			ARRAY_A
		);

		return is_array( $row ) ? $row : null;
	}

	/**
	 * Atomically claim a paid transaction for a fulfilment attempt.
	 *
	 * Succeeds only for paid, unflagged transactions whose fulfilment is
	 * pending, failed (retry), or in progress with an expired lock (crashed
	 * job). Increments the attempt counter. Concurrent claims cannot both win.
	 *
	 * @param int $id           Transaction ID.
	 * @param int $lock_seconds How long the claim is held.
	 */
	public function claim_fulfilment( int $id, int $lock_seconds ): bool {
		global $wpdb;

		$now = time();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table; atomic claim.
		$result = $wpdb->query(
			$wpdb->prepare(
				'UPDATE %i SET fulfilment_status = %s, fulfilment_locked_until = %s, fulfilment_attempts = fulfilment_attempts + 1, updated_at = %s
				WHERE id = %d AND payment_status = %s AND review_required = 0
				AND ( fulfilment_status IN (%s, %s) OR ( fulfilment_status = %s AND ( fulfilment_locked_until IS NULL OR fulfilment_locked_until < %s ) ) )',
				Schema::table( Schema::TRANSACTIONS ),
				FulfilmentStatus::InProgress->value,
				gmdate( 'Y-m-d H:i:s', $now + $lock_seconds ),
				gmdate( 'Y-m-d H:i:s', $now ),
				$id,
				PaymentStatus::Paid->value,
				FulfilmentStatus::Pending->value,
				FulfilmentStatus::Failed->value,
				FulfilmentStatus::InProgress->value,
				gmdate( 'Y-m-d H:i:s', $now )
			)
		);

		return 1 === $result;
	}

	/**
	 * Mark a claimed fulfilment as completed.
	 *
	 * @param int $id Transaction ID.
	 */
	public function complete_fulfilment( int $id ): void {
		$this->finish_fulfilment(
			$id,
			array(
				'fulfilment_status'       => FulfilmentStatus::Completed->value,
				'fulfilled_at'            => self::now(),
				'fulfilment_locked_until' => null,
			)
		);
	}

	/**
	 * Mark a claimed fulfilment as failed (retryable or permanent). The
	 * payment status is never touched.
	 *
	 * @param int    $id        Transaction ID.
	 * @param bool   $permanent True when retries are exhausted.
	 * @param string $message   Log-safe reason.
	 */
	public function fail_fulfilment( int $id, bool $permanent, string $message ): void {
		$this->finish_fulfilment(
			$id,
			array(
				'fulfilment_status'       => ( $permanent ? FulfilmentStatus::FailedPermanent : FulfilmentStatus::Failed )->value,
				'fulfilment_locked_until' => null,
				'failure_code'            => 'fulfilment_failed',
				'failure_message'         => substr( $message, 0, 500 ),
			)
		);
	}

	/**
	 * IDs of transactions whose fulfilment is due (new, retry, or crashed).
	 *
	 * @param int $max_attempts Do not return transactions that used this many attempts.
	 * @param int $limit        Maximum rows.
	 * @return list<int>
	 */
	public function find_fulfilment_due( int $max_attempts, int $limit ): array {
		global $wpdb;

		$now = gmdate( 'Y-m-d H:i:s' );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table; queue must be read fresh.
		$ids = $wpdb->get_col(
			$wpdb->prepare(
				'SELECT id FROM %i WHERE payment_status = %s AND review_required = 0 AND fulfilment_attempts < %d
				AND ( fulfilment_status IN (%s, %s) OR ( fulfilment_status = %s AND fulfilment_locked_until < %s ) )
				ORDER BY paid_at ASC LIMIT %d',
				Schema::table( Schema::TRANSACTIONS ),
				PaymentStatus::Paid->value,
				$max_attempts,
				FulfilmentStatus::Pending->value,
				FulfilmentStatus::Failed->value,
				FulfilmentStatus::InProgress->value,
				$now,
				$limit
			)
		);

		return array_map( 'intval', is_array( $ids ) ? array_values( $ids ) : array() );
	}

	/**
	 * Update a claimed (in_progress) fulfilment.
	 *
	 * @param int                            $id  Transaction ID.
	 * @param array<string, int|string|null> $set Columns.
	 */
	private function finish_fulfilment( int $id, array $set ): void {
		global $wpdb;

		$set['updated_at'] = self::now();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table.
		$wpdb->update(
			Schema::table( Schema::TRANSACTIONS ),
			$set,
			array(
				'id'                => $id,
				'fulfilment_status' => FulfilmentStatus::InProgress->value,
			)
		);
	}

	/**
	 * Page of transactions for the admin screen, newest first.
	 *
	 * @param string $search Optional: matches customer email, name or public ID (prefix).
	 * @param string $status Optional: payment status filter, or "review", or "fulfilment_failed".
	 * @param int    $limit  Page size.
	 * @param int    $offset Offset.
	 * @return array{rows: list<array<string, mixed>>, total: int}
	 */
	public function search( string $search, string $status, int $limit, int $offset ): array {
		global $wpdb;

		$where = array( '1 = 1' );
		$args  = array();

		if ( '' !== $search ) {
			$like    = '%' . $wpdb->esc_like( $search ) . '%';
			$where[] = '( customer_email LIKE %s OR customer_name LIKE %s OR public_id LIKE %s )';
			array_push( $args, $like, $like, $wpdb->esc_like( strtolower( $search ) ) . '%' );
		}

		if ( 'review' === $status ) {
			$where[] = 'review_required = 1';
		} elseif ( 'fulfilment_failed' === $status ) {
			$where[] = 'fulfilment_status IN (%s, %s)';
			array_push( $args, FulfilmentStatus::Failed->value, FulfilmentStatus::FailedPermanent->value );
		} elseif ( null !== PaymentStatus::tryFrom( $status ) ) {
			$where[] = 'payment_status = %s';
			$args[]  = $status;
		}

		$table      = Schema::table( Schema::TRANSACTIONS );
		$conditions = implode( ' AND ', $where );

		// phpcs:disable WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- $conditions holds only fixed SQL and placeholders; all values go through prepare().
		$total = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE {$conditions}", array_merge( array( $table ), $args ) ) );
		$rows  = $wpdb->get_results(
			$wpdb->prepare( "SELECT * FROM %i WHERE {$conditions} ORDER BY id DESC LIMIT %d OFFSET %d", array_merge( array( $table ), $args, array( $limit, $offset ) ) ),
			ARRAY_A
		);
		// phpcs:enable

		return array(
			'rows'  => is_array( $rows ) ? array_values( $rows ) : array(),
			'total' => $total,
		);
	}

	/**
	 * Administrator override: put a paid, unflagged transaction back in the
	 * fulfilment queue with a fresh attempt counter (retry after a permanent
	 * failure, or resend after completion).
	 *
	 * @param int $id Transaction ID.
	 * @return bool Whether it was reset.
	 */
	public function reset_fulfilment( int $id ): bool {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table.
		$result = $wpdb->query(
			$wpdb->prepare(
				'UPDATE %i SET fulfilment_status = %s, fulfilment_attempts = 0, fulfilment_locked_until = NULL, updated_at = %s
				WHERE id = %d AND payment_status = %s AND review_required = 0 AND fulfilment_status IN (%s, %s, %s, %s)',
				Schema::table( Schema::TRANSACTIONS ),
				FulfilmentStatus::Pending->value,
				self::now(),
				$id,
				PaymentStatus::Paid->value,
				FulfilmentStatus::Pending->value,
				FulfilmentStatus::Completed->value,
				FulfilmentStatus::Failed->value,
				FulfilmentStatus::FailedPermanent->value
			)
		);

		return 1 === $result;
	}

	/**
	 * Random, non-sequential public reference: 26 lowercase hex characters (104 bits).
	 */
	public static function new_public_id(): string {
		return bin2hex( random_bytes( 13 ) );
	}

	/**
	 * Current time in UTC, MySQL DATETIME format.
	 */
	private static function now(): string {
		return gmdate( 'Y-m-d H:i:s' );
	}
}
