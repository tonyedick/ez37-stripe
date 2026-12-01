# Troubleshooting

Known problems and fixes. Add an entry whenever an issue is diagnosed.

## Admin notice: "EZ37 Payments is missing its dependencies (vendor/autoload.php)"

The plugin folder has no `vendor/` directory.
- **Development:** run `composer install` in `ez37-payments/`.
- **Staging/production:** install the zip from `bin/build-release.sh`, not a copy of the Git folder.

## Admin notice: "EZ37 Payments requires PHP 8.1 or later"

The server runs an older PHP version. Upgrade PHP in the hosting control panel. The plugin stays
inactive (no errors) until then.

## Admin notice: "EZ37 Payments configuration (test mode): … is not set"

A required setting is missing. Add it as a constant in `wp-config.php` (or to `.ddev/.env`
locally, then `ddev restart`). Checkout stays disabled until every **error** is fixed.
Warnings (for example "A live secret key is configured while in test mode") do not block
checkout but should be fixed.

## "… does not look like a test-mode secret or restricted key"

The key in the slot for the active mode has the wrong prefix — e.g. a live key in
`EZ37_STRIPE_TEST_SECRET_KEY`, or a publishable `pk_` key instead of a secret key. Copy the
**secret** or **restricted** key for the right mode from the Stripe Dashboard.

## Settings in `.ddev/.env` are not picked up

Run `ddev restart` after editing. Check from inside the container:
`ddev exec printenv EZ37_STRIPE_MODE`. Note that a constant defined in `wp-config.php`
overrides an environment variable of the same name.

## Tables were not created on activation

Check the PHP error log for `dbDelta` errors and that the database user can `CREATE`/`ALTER`.
Re-run safely with `ddev wp eval 'EZ37\Payments\Install\Schema::install();'` — `dbDelta()` is
idempotent.

## `bin/setup-local.sh`: "ports are not available: exposing port TCP 127.0.0.1:443"

Docker Desktop on macOS cannot bind ports below 1024 without its privileged helper, or another
program already uses ports 80/443. Use unprivileged router ports (once per machine):

```bash
ddev poweroff
ddev config global --router-http-port=8080 --router-https-port=8443
bin/setup-local.sh
```

The site is then `https://ez37.ddev.site:8443`. To see what uses a port:
`sudo lsof -nP -iTCP:443 -sTCP:LISTEN`.

## "PHP Deprecated: Function WP\MCP\Core\McpAdapter is deprecated" in `ddev wp` output

Comes from a library bundled by another plugin (seen with Elementor 4.4 on WordPress 7.1), not from
EZ37 Payments. Harmless; the command's result follows the notice.

## Checkout page: "We could not start the payment"

Read the reason (keys are redacted):

```bash
ddev logs -s web | grep ez37-payments | tail -5
```

or open the failed request in **Stripe Dashboard → Workbench → Logs**.

| Log says | Cause | Fix |
|---|---|---|
| `No such price: 'price_…'` (`resource_missing`) | The Price was created in a different Stripe account/sandbox than the secret key | Create the Price in the key's sandbox, or use that sandbox's key. Each sandbox is a separate account. |
| `payment_method_types parameter is no longer supported` | Old plugin code (before 2026-11-13) on Stripe API 2026-10-28 | Fixed: the plugin sends `allowed_payment_method_types`. |
| `api_key_invalid` | Typo/whitespace in the key, or `ddev restart` not run | Re-copy the key, restart. |

## Production and staging

### Stripe shows webhook deliveries failing with HTTP 400

The signing secret in `wp-config.php` does not belong to the endpoint that is sending the event. Each
endpoint (sandbox staging, live production, and the Stripe CLI locally) has its own `whsec_…` secret.
Copy the secret from **Developers → Webhooks → (the endpoint) → Signing secret** into
`EZ37_STRIPE_TEST_WEBHOOK_SECRET` or `EZ37_STRIPE_LIVE_WEBHOOK_SECRET` (whichever matches the mode) and resend the event.
Symptom for customers: the success page keeps saying "Confirming…". The payment is safe in Stripe; once the
webhook works, a resent event completes it, and the hourly reconciliation job also catches up.

### Webhook deliveries fail with 301, 403, 404 or a challenge page

- **301/302:** the endpoint URL is not the canonical one (for example it lacks `www`). Use the exact address.
- **403 or a bot/captcha page:** a firewall, CDN or security plugin is blocking Stripe. Allow
  `/wp-json/ez37/v1/stripe/webhook`.
- **404:** permalinks are "Plain" or the REST API is disabled by a plugin. Use post-name permalinks and re-save them.
- **Cached response:** exclude the path from page and CDN cache.

### Customer paid, but no email arrived

1. Check the **Payments** screen: is `payment_status` paid and `fulfilment_status` completed, pending or failed?
2. Pending: check that WP-Cron/server cron is running (`wp cron event list | grep ez37`) and run `wp cron event run --due-now`.
3. Failed: open the transaction and use **Retry delivery now**. Check the SMTP provider's log and that SPF/DKIM/DMARC pass (mail to Gmail and Outlook is often rejected otherwise).
4. Ask the customer to check spam. Use **Resend email with a new link** to send a fresh link.

A fulfilment or email failure never changes a paid transaction back to unpaid.

### Customer says the download link has expired or does not work

Links are valid for 7 days. Use **Resend email with a new link** on the transaction (new token, new 7-day window; the old link stops
working). If the link opens a blank page or a 404, check that `/checkout/`-style cache exclusions include any URL
containing `ez37_access`, and that `EZ37_PAYMENTS_PRIVATE_DIR` points to a folder that exists, is readable by PHP and is outside the web root.

### Resource unavailable (fulfilment fails with "resource missing")

The file named in `config/resources.php` is not in the private folder at the same relative path. Upload it (or
fix the path), then **Retry delivery now**.

### Checkout button says "temporarily unavailable"

`EZ37_PAYMENTS_CHECKOUT_ENABLED` is `false`, or the plugin's configuration check has an error (see the admin
notice), or the offering has no Price ID for the current mode. This is the intended emergency switch.

### "Live mode needs https" or the plugin refuses to switch to live

The site address in *Settings → General* must start with `https://`. Fix the certificate/redirect first.

### Price mismatch: "amount … does not match configured …"

The amount in `config/offerings.php` differs from the amount on the Stripe Price (for example after the
early-bird price ends). Change both together: create a new Stripe Price, put its ID in the config and update `amount`. Never edit an
existing Stripe Price's amount (Stripe does not allow it).

### All customers share one rate limit / people are blocked after a few attempts

The site is behind a proxy or CDN and the plugin sees the proxy's IP. Add the `ez37_payments_client_ip` filter
(see deployment.md, Phase 9 settings), trusting only the header your proxy sets.

### Scheduled jobs do not run (reconciliation, fulfilment sweeper)

WP-Cron only runs on traffic. Use a server cron every 5 to 15 minutes (`wp cron event run --due-now`) and set
`DISABLE_WP_CRON` to true. Check `wp cron event list | grep ez37`.

### Review a payment in Stripe that the site does not show

Find the Checkout Session in **Stripe → Payments**, copy its `cs_…` ID and look it up in the Payments screen.
If it is missing or still pending, resend the `checkout.session.completed` event from the Webhooks page, or wait for the
reconciliation job. See the review-resolve procedure below.

### Review-resolve procedure (SA-09)

A transaction shows **Needs review** in the Payments screen when the data Stripe sent did not match what the site
expected (for example a different amount or currency). While it is flagged the customer's download link does not
work. There is deliberately no "resolve" button in wp-admin (accepted finding SA-09), because it needs human judgement.

1. Open the Checkout Session (`cs_…` shown on the transaction) in the Stripe Dashboard and confirm what really happened: amount, currency, paid or not, refunded or not.
2. If the payment is wrong or unexpected, leave the flag, refund in Stripe if appropriate, and use **Revoke access**.
3. If the payment is correct and the mismatch is explained (for example a price changed after the early-bird period), a developer clears the flag
   directly in the database after taking a backup, for that one row only (check the table prefix first):
   `UPDATE wp_ez37_transactions SET review_required = 0 WHERE id = <id>;`
   Then use **Retry delivery now** or **Resend email with a new link**. Try this on staging first. Write down what was done and why.

### Emergency: stop taking payments

Set `EZ37_PAYMENTS_CHECKOUT_ENABLED` to `false` in `wp-config.php`. Webhooks keep working, so payments already made are still processed.
To roll a leaked key: Stripe Dashboard → Developers → API keys → roll key, then update `wp-config.php`.
