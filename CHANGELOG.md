# Changelog

All notable changes to the EZ37 Payments plugin.

## 24 Dec 2026 - dashboard configuration
- Added Payments > Settings, Payments > Programme fees and Site updates (page bundle + CSS upload with undo); price tokens on pages; `bin/make-site-update-local.sh`. Handover DB now removes saved dashboard keys.

## [Unreleased]

### Added (24 Dec 2026): Confirm place and send payment link
- Payments admin: an open enrolment request (status "Invoice requested") from the request-first form that chose "Pay in full" in US dollars gets the button "Confirm place and send payment link". It closes the request (new status `link_sent`, final) and creates a NEW pending order plus a Stripe Checkout Session (open 24 hours), then emails the customer the link. The payment is confirmed only by the verified webhook, as before. Requests that chose instalments or naira have no button (arrange payment directly).
- `CheckoutService::send_payment_link()`, `::can_send_payment_link()`, `TransactionRepository::release_link_claim()`, `InvoiceRequestMailer::send_payment_link()`, `PaymentStatus::LinkSent`; tests in `tests/Unit/PaymentLinkTest.php` (not run: no PHP on the authoring machine).
- `bin/build-handover-local.sh` (IT package) and `bin/prepare-staging-local.sh` (one command: backup, editable set, rebuild, publish, package). IT steps: `docs/staging-handover.md`.

### Changed (23 Dec 2026): request-first enrolment form for PCCP and ACCP
- New offering flag `confirm_first`: the enrolment form only requests a place. Nothing is charged; the team checks the entry requirements, confirms the place and sends the payment link. Uses the existing invoice-request path (status "Invoice requested"); the team email says "Enrolment request".
- Enrolment fields can have a `group` (form section heading), a `show_if` (asked only when an earlier answer matches, for example the referrer's first and last name when "How did you hear about us?" is Referral) and type `email` (marks where the customer's email is asked).
- PCCP/ACCP fields follow the client review: sponsor removed; qualification, experience and ICF credential added; organisation and gender optional (gender adds "Prefer not to say"); lead sources add YouTube, TikTok and Event or Expo; currency, payment plan, first-payment date and invoice name added. The agreement tick box is kept.
- Site Blocks: new REST route `ez37/v1/invoice` (Request an invoice pop-up on the Enrol on a programme page). Saved under Leads, emailed to `EZ37_LEADS_NOTIFY_TO` (wp-config.php), acknowledgement to the contact.
- Not run: PHPUnit and PHPCS (no PHP on the authoring machine). Run `composer test` before deployment.

### Added
- Payments screen: rows-per-page filter (10 / 20 / 50 / 100) and export to CSV, Excel (.xlsx) and PDF, for the rows shown or all matching rows (max 5,000). Administrator-only, nonce-protected, logged without customer data; CSV/Excel cells are protected against spreadsheet formula injection. No new libraries.

### Added
- Programme enrolment (PCCP): offerings can define `enrolment` fields (collected before payment) and an
  `agreement` the customer must accept. Schema 1.1.0 adds `enrolment_json`, `agreement_key`,
  `agreement_version`, `agreement_hash`, `agreement_accepted_at` to `ez37_transactions`.
- `config/agreements.php` (versioned agreement text; `draft` flag), `Agreements\Agreement(Catalogue)`,
  `Checkout\EnrolmentForm` (server-side validation of the configured fields only).
- Agreement drawer: ticking the agreement box (or its link) opens a panel fixed to the right of the screen;
  "I have read and agree" ticks the box. `assets/agreement-drawer.js`, no-JavaScript fallback via `:target`.
- `pccp` offering ($2,699.00 USD; Stripe Price IDs still to be added) and `pccp-programme-brochure` placeholder resource.
- Admin transaction screen shows enrolment details and the agreement acceptance.
- `bin/programme-local.php` + `design/ez37-pcert.css`: reusable paid-programme page (PCCP first).
- Phase 10: `docs/test-matrix.md` (formal test matrix, manual session M1–M14) and
  `bin/phase10-local.py` (automated checks against the local DDEV site, sandbox only).
- Phase 10 complete (17 Nov 2026): automated 61/61, manual M1–M14 all passed, in Stripe test mode.
- `bin/pages-local.php` creates the local test pages (programme, checkout, payment complete/cancelled).

## [0.7.0] — Phase 9: Security audit

See `docs/security-audit.md`.

### Security
- SA-01: the customer email is reserved before download links are created, and an in-progress send is
  only taken over after 15 minutes, so overlapping jobs can no longer invalidate an emailed link or send
  it twice. Fulfilment lock raised from 5 to 15 minutes.
- SA-02: `EZ37_PAYMENTS_PRIVATE_DIR` inside the WordPress folder is refused.
- SA-03: rate limits use `Support\ClientIp` with the new filter `ez37_payments_client_ip` (for sites
  behind a CDN/proxy).
- SA-04: live checkout requires an https site address.
- SA-05: download tokens are redacted from logs.
- SA-06: download error responses send no-cache headers; output buffers cleared before streaming.
- SA-07: Stripe API calls retry transient failures (2 retries, idempotent).

## [0.6.0] — Phase 8: Elementor integration and admin screen

### Added
- **Payments** menu in wp-admin (capability `ez37_view_payments`): searchable, filterable list
  (paid, pending, failed, expired, delivery failed, needs review) and a detail view with access,
  email log and Stripe events, plus a link to the payment in the Stripe Dashboard.
- Administrator actions, each a POST with its own nonce and logged: **Retry delivery**
  (failed / failed permanently), **Resend email with a new link** (old link stops working),
  **Revoke access** (after a manual refund, D12).
- `[ez37_offering_price offering="…"]` shortcode.
- Front-end stylesheet `assets/ez37-payments.css` driven by CSS custom properties; filter
  `ez37_payments_load_styles`.
- Checkout button disables on submit to prevent double submissions.
- `docs/elementor.md`.

### Changed
- Email and admin dates show the timezone abbreviation.
- `FulfilmentStatus`: `completed → pending` and `failed → pending` allowed for administrator resets only.

## [0.5.0] — Phases 6–7: Fulfilment and email

### Added
- Resource registry (`config/resources.php`) and private folder setting `EZ37_PAYMENTS_PRIVATE_DIR`.
- Fulfilment job on payment (WP-Cron), atomic claim/lock, retries, hourly sweeper, permanent-failure state.
- Entitlements with hashed 256-bit tokens and 7-day expiry; secure download endpoint `?ez37_access=`.
- Combined customer email (confirmation + download link + attachment ≤ 5 MB) and internal sale notice, each sent at most once.
- Placeholder brochure in `sample-resources/` for development.

## [0.4.0] — Phase 5: Payment status

### Added
- `[ez37_payment_status]`: read-only success page status with polling (`assets/payment-status.js`).
- `GET /wp-json/ez37/v1/payment-status` (rate-limited, minimal data, no-store).
- `[ez37_payment_cancelled]`: cancel page with "Try again" link.
- Hourly reconciliation of unconfirmed transactions via the Stripe API (`ez37_payments_reconcile`).
- Privacy headers on pages with `?session_id=`; deactivation unschedules jobs.

## [0.3.0] — Phase 4: Webhooks

### Added
- `POST /wp-json/ez37/v1/stripe/webhook` with signature + timestamp verification (stripe-php SDK).
- Event processing for `checkout.session.completed`, `async_payment_succeeded`, `async_payment_failed`, `expired`.
- Idempotent event log (`ez37_stripe_events`), forward-only atomic transitions, review flag on mismatches.
- Action `ez37_payments_transaction_paid` (fired once per paid transaction) for Phase 6 fulfilment.

### Changed
- Checkout uses `allowed_payment_method_types` (Stripe API 2026-10-28 rejects `payment_method_types`).

## [0.2.0] — 2026-11-13 — Phase 3: Stripe Checkout

### Added
- Offering catalogue (`config/offerings.php`) with validation; first test offering
  "Leadership Coaching" at $1.00 (test only).
- `StripeGateway` using the official `stripe/stripe-php` SDK.
- Checkout start: `[ez37_checkout]` form → `admin-post.php` handler (Origin + nonce + honeypot +
  rate limits + input validation) → pending transaction → Stripe Checkout Session → 303 redirect.
- Stripe Price verification against config before every checkout (cached 10 minutes).
- Configurable return pages (`EZ37_PAYMENTS_SUCCESS_PATH`, `EZ37_PAYMENTS_CANCEL_PATH`).
- Admin notices for checkout switched off, invalid offerings, and offerings without a Price ID.

## [0.1.0] — 2026-10-06 — Phase 2: Foundation

### Added
- Plugin bootstrap with PHP version and dependency checks (admin notice instead of fatal error).
- `Config`: settings from `wp-config.php` constants or environment variables; strict test/live
  key separation; checkout master switch (off by default); secrets hidden from debug output.
- Admin notice listing configuration errors and warnings (setting names only, never values).
- `Logger`: redacts Stripe keys, webhook secrets, client secrets, signature headers and
  sensitive context keys; masks email addresses; prevents log injection.
- Database schema v1.0.0: `ez37_transactions`, `ez37_stripe_events`, `ez37_entitlements`,
  `ez37_email_log`, created/upgraded with `dbDelta()`.
- `PaymentStatus` and `FulfilmentStatus` state machines (forward-only transitions).
- `ez37_view_payments` capability granted to administrators on activation.
- Uninstall keeps payment tables unless `EZ37_PAYMENTS_ALLOW_DATA_DELETION` is `true`.
- Tooling: PHPUnit + Brain Monkey unit tests, PHPCS (WordPress standards), PHPStan level 6.
- Local environment (DDEV) setup script and release build script.
