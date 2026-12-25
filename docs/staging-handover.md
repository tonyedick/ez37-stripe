# EZ37 website: staging set-up (for the IT team)

Target: https://staging.ez37solutions.org (private test copy; no real customers, no real payments).

## What you receive
- `ez37-staging-wp-content.zip`: themes, plugins and uploads.
- `ez37-staging-database.sql.gz`: the database (test data removed; every login is locked).
- `ez37-private-resources.zip`: brochure placeholders. These must NOT be inside the web folder.
- `SHA256SUMS.txt`: check the files arrived undamaged (`shasum -a 256 -c SHA256SUMS.txt`).

## What the server needs
PHP 8.2 or newer, MariaDB 10.11 (or MySQL 8), HTTPS, WP-CLI, pretty permalinks. WordPress core 7.1.4.

## Steps
1. Make an empty database and install a fresh WordPress 7.1.4 at the staging address, with your own `wp-config.php` (new database, new salts).
2. Unzip `ez37-staging-wp-content.zip` over the new `wp-content` folder.
3. Import the database: `gunzip -c ez37-staging-database.sql.gz | wp db import -`
4. Change the addresses (run all three, in this order):
   - `wp elementor replace-urls https://ez37.ddev.site:8443 https://staging.ez37solutions.org`
   - `wp elementor replace-urls https://unbutton-tricycle-undone.ngrok-free.dev https://staging.ez37solutions.org`
   - `wp search-replace 'ez37.ddev.site:8443' 'staging.ez37solutions.org' --all-tables`
   - then `wp elementor flush-css` and `wp rewrite flush`
5. Set the admin password (all logins are locked): `wp user list`, then `wp user update <name> --user_pass='<strong password>'`. Send it to the developer on a secure channel.
6. Private folder: unzip `ez37-private-resources.zip` to a folder OUTSIDE the web folder, for example `/home/<user>/ez37-private/`.
7. Add these lines to the staging `wp-config.php` (above "That's all, stop editing"). The developer sends the two Stripe values separately; do not email or chat them:
   ```php
   define( 'EZ37_STRIPE_MODE', 'test' );
   define( 'EZ37_STRIPE_TEST_SECRET_KEY', '<from developer>' );
   define( 'EZ37_STRIPE_TEST_WEBHOOK_SECRET', '<from developer, after step 9>' );
   define( 'EZ37_PAYMENTS_CHECKOUT_ENABLED', true );
   define( 'EZ37_PAYMENTS_PRIVATE_DIR', '/home/<user>/ez37-private' );
   define( 'EZ37_PAYMENTS_ADMIN_EMAIL', '<team address for payment notices>' );
   define( 'EZ37_LEADS_NOTIFY_TO', '<team address for invoice requests>' );
   ```
8. Protect staging: `wp option update blog_public 0` (search engines off) and put a password (basic auth) on the whole site, EXCEPT the address `/wp-json/ez37/v1/stripe/webhook`, which Stripe must be able to reach. Do not cache `/checkout/`, `/enrolment-form/`, `/payment-complete/`, `/payment-cancelled/` or the webhook address.
9. Tell the developer when steps 1 to 8 are done. The developer then registers the webhook in the Stripe test account for `https://staging.ez37solutions.org/wp-json/ez37/v1/stripe/webhook` and sends the signing secret for step 7.
10. Outgoing email: set up SMTP (or a transactional mail service) so the site can send mail. Without it, enrolment and payment emails will not arrive.

## Elementor Pro
The package includes PRO Elements so staging works straight away. When the client's Elementor Pro licence is available: install and activate Elementor Pro, then deactivate PRO Elements. Do not send licence keys by chat.

## Quick checks
Home page loads with header and footer; `/enrolment-form/?offering=pccp` shows the form; Settings > Permalinks is not "Plain"; `wp user list` shows the admin you set.

---

## Changing things after the site is on staging (24 Dec 2026)

Nothing below needs IT or a script run on the server. Log in to the staging dashboard as an administrator.

| To change | Go to | What to do |
|---|---|---|
| Stripe keys, test/live mode, webhook secret, team email, private folder, pause payments | **Payments > Settings** | Paste the value, Save. Keys are stored encrypted and shown only as "…abcd". Use **Check Stripe connection** to confirm. A value set in `wp-config.php` wins and shows as locked (so the IT step above still works; you can use either). Saved keys never travel in the handover database, and a different server with different salts cannot read them. |
| Programme fee, programme on/off | **Payments > Programme fees** | Type the new fee, Save. The Stripe price is created for you, and every page that shows the fee (price token) updates at once. Clear any page cache afterwards. |
| Updated pages and styling made in the project | **Site updates** | Upload the `.json` page file and the `.css` file(s) made by `bash bin/make-site-update-local.sh`. "Undo the last upload" puts the pages back. |

Notes:

- Page text that shows a fee contains tokens such as `[[ez37fee:pccp]]`. They appear literally in the Elementor editor and become the live fee on the public page. Leave them in place.
- Fees on dashboard: the fee in `config/offerings.php` is only the starting value; once changed on the dashboard, the dashboard value is used.
- Site updates replace the pages that are in the upload file (matched by web address). Local web addresses are swapped for the staging address automatically.
- Making Live work: put the live keys in `wp-config.php` (safer than the dashboard), create the live webhook in Stripe, then switch the mode on Payments > Settings (it asks you to confirm and needs https).
