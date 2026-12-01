# Production go-live checklist (Phase 11)

Use this together with [deployment.md](deployment.md). Tick each box; initial and date the sign-offs.
**Do not switch to live Stripe keys until sections A to D are complete.** The developer (not the assistant)
performs every step on staging and production. Live keys, signing secrets and the production database are
never shared with the assistant or committed to Git.

## Known blockers in the current configuration

These come from `ez37-payments/config/offerings.php` as it stands and must be resolved before launch.

| # | Item | What to do |
|---|---|---|
| 1 | `leadership-coaching` is a **$1.00 test offering** and is active | Set `active` to `false` (or remove it) in the production build, or replace it with the real offering and price. |
| 2 | **Live Price IDs are empty** for pccp, accp, coaching-skills, amcmp, mcs | Create each one-time USD Price in the live Stripe account, then paste the IDs into the `live` slot. An empty value disables the offering in that mode. |
| 3 | **Early-bird prices end on 31 December 2026**: amcmp ($2,300 vs standard $2,499) and mcs ($490 vs standard $525) | Decide what happens on 1 January: create a second Price at the standard amount, update `amount` and the live Price ID in the config, and update the website text. The server rejects a Price whose amount differs from the config, so both must change together. |
| 4 | Tax is "none" (decision D7 not confirmed) | Obtain the client's decision. Prices must not claim "tax included" or "plus tax" until then. |
| 5 | The brochures are **placeholders** (`resources.php`) | Replace the files in the private folder with the real material, or confirm that brochures are what customers should receive at launch. |
| 6 | Plugin version is still 0.7.0 with many changes under "Unreleased" | Choose the release version and update `CHANGELOG.md` (see "Release process" in deployment.md). |
| 7 | Agreement text for PCCP may still be marked `draft` | Confirm approved text and version in `config/agreements.php` (see enrolment-and-agreement.md). |

## A. Information to obtain from the client (no secrets)

- [ ] Stripe account is **activated** (business verified, bank account for payouts added) and the **account country** is confirmed (open item O1).
- [ ] You have been added to the Stripe account with a limited role, or the client agrees to create the live key and webhook themselves.
- [ ] Final **price list in USD** for every offering, with the early-bird end date and the standard price afterwards.
- [ ] **Tax decision** (VAT/sales tax, and whether Stripe Tax is wanted).
- [ ] **Adaptive Pricing** is off (open item O3), or its effect has been tested.
- [ ] Business details for receipts: legal name, support email, support address, privacy policy URL, terms URL, statement descriptor.
- [ ] **Refund and cancellation policy** wording, and who decides refunds.
- [ ] **Record retention** period for transaction and enrolment data (open item O2) and the privacy policy updated to match.
- [ ] Who receives "new sale" and "fulfilment failed" emails (`EZ37_PAYMENTS_ADMIN_EMAIL`).
- [ ] Customer email **From name and address** and who can edit DNS to set SPF, DKIM and DMARC for the sending domain.
- [ ] Written permission for one **real low-value purchase and refund** during the smoke test.
- [ ] Named person who can **switch checkout off** in an emergency, and a go-live approver.

## B. Staging (Stripe sandbox only)

- [ ] Staging has the same WordPress, PHP, theme and Elementor versions as production, and the same security/cache plugins.
- [ ] Release zip installed; plugin active; four tables exist; schema version option set.
- [ ] Sandbox key and **staging** webhook secret set in `wp-config.php`; mode `test`; checkout enabled.
- [ ] Sandbox webhook endpoint registered with only the four events; test delivery returns 2xx.
- [ ] `/checkout/`, `/payment-complete/`, `/payment-cancelled/`, `/wp-json/ez37/v1/stripe/webhook` and any URL with `ez37_access` excluded from page cache, CDN cache, firewall challenges and basic auth.
- [ ] Client-IP filter added if the site is behind Cloudflare or another proxy (deployment.md, Phase 9 settings).
- [ ] Private resources folder created **outside** the web root and `EZ37_PAYMENTS_PRIVATE_DIR` set; files uploaded.
- [ ] SMTP/transactional provider configured; SPF/DKIM/DMARC pass (send a test and check the headers).
- [ ] Server cron calls WP-Cron every 5 to 15 minutes; `wp cron event list | grep ez37` shows the reconcile and fulfilment events.
- [ ] `WP_DEBUG` and `WP_DEBUG_DISPLAY` are false; `WP_DEBUG_LOG` is off or the log is private.
- [ ] Web-server access logs are private, or query strings are stripped (download tokens appear in request lines, see SEC-14d).
- [ ] The full test matrix ([test-matrix.md](test-matrix.md)) re-run on staging and recorded; manual end-to-end tests M1 to M14 repeated.
- [ ] A second experienced WordPress/PHP developer has read [security-audit.md](security-audit.md) and spot-checked the verified controls.

## C. Backups and communication

- [ ] Full backup of production files and database taken and a restore verified by the host or you.
- [ ] Go-live window agreed (avoid a live promotion or the early-bird deadline day). Rollback owner and contact details written down.

## D. Production install (still in test mode)

- [ ] Same release zip (compare its SHA-256 with the release notes) installed on production.
- [ ] Mode is `test`, `EZ37_PAYMENTS_CHECKOUT_ENABLED` is `false`. Pages `checkout`, `payment-complete`, `payment-cancelled` exist with the three shortcodes.
- [ ] Production webhook URL is reachable from outside (a test event from the Stripe sandbox reaches it).
- [ ] Administrators see **Payments** in wp-admin; other roles do not.

## E. Switching to live (you or the client, never the assistant)

1. [ ] In the live Stripe account, create a **restricted** API key with only the permissions the plugin needs. The code makes exactly three calls: create a Checkout Session, retrieve a Checkout Session, and retrieve a Price. So grant **Checkout Sessions: write** and **Prices: read**, and nothing else (re-check `StripeGateway.php` if the code has changed since this was written). Or use the secret key if the client prefers.
2. [ ] Create the **live webhook endpoint** (exact canonical URL, the four events) and copy its signing secret.
3. [ ] Add `EZ37_STRIPE_LIVE_SECRET_KEY` and `EZ37_STRIPE_LIVE_WEBHOOK_SECRET` to the production `wp-config.php`. Paste the live Price IDs into the config and redeploy the plugin.
4. [ ] Set `EZ37_STRIPE_MODE` to `live`. The admin notice must show no configuration errors (key prefix, Price IDs, webhook secret present; site is https).
5. [ ] Set `EZ37_PAYMENTS_CHECKOUT_ENABLED` to `true`.
6. [ ] **Smoke test:** buy one low-value item with a real card, confirm the email, the resource download and the Payments screen row, then **refund it** in the Stripe Dashboard and use **Revoke access** in the Payments screen.
7. [ ] Only now link the Elementor buttons to the checkout pages (or publish the new pages, see [website-cutover.md](website-cutover.md)).

## F. After launch

- [ ] First 48 hours: check Stripe **Developers → Webhooks** (delivery success), the Payments screen and the PHP error log daily.
- [ ] Confirm the first real customers received their emails and could download the resource.
- [ ] Update `docs/project-status.md`, tag the release and archive the signed checklist.
- [ ] Put the handover notes (this checklist, troubleshooting.md, how to switch checkout off) where the webmaster can find them.

## Sign-off

| Role | Name | Date | Signature/initials |
|---|---|---|---|
| Developer | | | |
| Client approver | | | |
| Second reviewer (security) | | | |
