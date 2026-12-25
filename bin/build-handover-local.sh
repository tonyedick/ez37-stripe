#!/usr/bin/env bash
#
# Builds the STAGING HANDOVER PACKAGE for the IT team. Run on your Mac, from the project folder:
#
#     bash bin/build-handover-local.sh
#
# Result, in build/handover/ (build/ is git-ignored):
#   ez37-staging-wp-content.zip     themes, plugins, uploads (no passwords, no local-only files)
#   ez37-staging-database.sql.gz    database copy with test orders, leads, comments and all passwords removed
#   ez37-private-resources.zip      the programme brochure placeholders (go OUTSIDE the web folder on the server)
#   README-for-IT.md                the steps for IT (copy of docs/staging-handover.md)
#   SHA256SUMS.txt                  checksums, so IT can check nothing was damaged in transit
#
# Your local site and database are NOT changed: the database is copied to a temporary database ("handover"),
# cleaned there, exported, and the temporary database is dropped again.
# Needs: ddev (project running), zip, rsync. Send the files over a secure channel; never put Stripe keys in them.

set -euo pipefail
cd "$(dirname "$0")/.."

for c in ddev zip rsync gunzip grep; do
	command -v "$c" >/dev/null 2>&1 || { echo "Missing tool: $c" >&2; exit 1; }
done

OUT="build/handover"
WORK="build/handover-work"
WP="/var/www/html/wordpress"
rm -rf "$OUT" "$WORK"
mkdir -p "$OUT" "$WORK/stage"

echo "==> Starting DDEV (if it is not already running)"
ddev start >/dev/null

echo "==> 1/4 Copying the site's own files (wp-content)"
# -L turns the two linked plugins (ez37-payments, ez37-site-blocks) into real folders.
# Left out: the local-only ngrok helper, test and tooling files, logs, caches, Mac junk.
rsync -aL \
	--exclude '.DS_Store' --exclude '*.log' --exclude '*.bak' \
	--exclude '/cache/' --exclude '/upgrade/' \
	--exclude '/mu-plugins/ez37-tunnel.php' \
	--exclude '/plugins/ez37-payments/vendor/' --exclude '/plugins/ez37-payments/tests/' \
	--exclude '/plugins/ez37-payments/.phpunit.cache/' --exclude '/plugins/ez37-payments/.phpstan-cache/' \
	--exclude '/plugins/ez37-payments/phpunit.xml.dist' --exclude '/plugins/ez37-payments/phpcs.xml.dist' --exclude '/plugins/ez37-payments/phpstan.neon.dist' \
	--exclude '.env*' \
	wordpress/wp-content/ "$WORK/stage/wp-content/"

echo "==> Installing the payment plugin's production libraries (no test tools)"
ddev exec composer install --working-dir="/var/www/html/$WORK/stage/wp-content/plugins/ez37-payments" \
	--no-dev --optimize-autoloader --classmap-authoritative --no-interaction
rm -f "$WORK/stage/wp-content/plugins/ez37-payments/composer.json" "$WORK/stage/wp-content/plugins/ez37-payments/composer.lock"

echo "==> Checking the files for secrets"
if grep -rEq '(sk|rk)_(live|test)_[A-Za-z0-9]{8,}|whsec_[A-Za-z0-9]{8,}' "$WORK/stage" --exclude-dir=vendor; then
	echo "ABORT: something that looks like a secret was found in the files. Not building." >&2
	grep -rEl '(sk|rk)_(live|test)_[A-Za-z0-9]{8,}|whsec_[A-Za-z0-9]{8,}' "$WORK/stage" --exclude-dir=vendor >&2
	exit 1
fi
(cd "$WORK/stage" && zip -qr "../../handover/ez37-staging-wp-content.zip" wp-content)

echo "==> 2/4 Private resources (programme brochure placeholders)"
(cd sample-resources && zip -qr "../$OUT/ez37-private-resources.zip" . -x '*.DS_Store')

echo "==> 3/4 Database: copy, clean, export"
PREFIX="$(ddev exec wp --path="$WP" db prefix 2>/dev/null | tr -d '\r\n')"
PREFIX="${PREFIX:-wp_}"
echo "    table prefix: $PREFIX"
ddev export-db --file="$WORK/full.sql.gz" --gzip=true >/dev/null
ddev import-db --database=handover --file="$WORK/full.sql.gz" >/dev/null

sed "s/__P__/$PREFIX/g" > "$WORK/clean.sql" <<'SQL'
USE handover;
-- Test orders, Stripe events, access links and email log from local testing
TRUNCATE TABLE `__P__ez37_transactions`;
TRUNCATE TABLE `__P__ez37_stripe_events`;
TRUNCATE TABLE `__P__ez37_entitlements`;
TRUNCATE TABLE `__P__ez37_email_log`;
-- Brochure / invoice-request leads entered while testing
DELETE pm FROM `__P__postmeta` pm JOIN `__P__posts` p ON p.ID = pm.post_id WHERE p.post_type = 'ez37_lead';
DELETE FROM `__P__posts` WHERE post_type = 'ez37_lead';
-- Temporary data (rate-limit counters, caches)
DELETE FROM `__P__options` WHERE option_name IN ('ez37_payments_settings', 'ez37_site_updates_undo');
DELETE FROM `__P__options` WHERE option_name LIKE '\_transient\_%' OR option_name LIKE '\_site\_transient\_%';
-- Comments
TRUNCATE TABLE `__P__comments`;
TRUNCATE TABLE `__P__commentmeta`;
-- Logins: nobody keeps a local password or an open session. IT sets the admin password (see README-for-IT.md).
DELETE FROM `__P__usermeta` WHERE meta_key IN ('session_tokens', '_application_passwords');
UPDATE `__P__users` SET user_pass = CONCAT('!locked!', MD5(RAND()));
SQL
ddev mysql < "$WORK/clean.sql"

echo "    Checks on the cleaned copy (all should be 0):"
ddev mysql <<SQL
USE handover;
SELECT 'orders left' AS what, COUNT(*) AS n FROM \`${PREFIX}ez37_transactions\`
UNION ALL SELECT 'stripe events left', COUNT(*) FROM \`${PREFIX}ez37_stripe_events\`
UNION ALL SELECT 'leads left', COUNT(*) FROM \`${PREFIX}posts\` WHERE post_type = 'ez37_lead'
UNION ALL SELECT 'comments left', COUNT(*) FROM \`${PREFIX}comments\`;
SQL
echo "    Link setting in this database (ez37_link_mode; 'editable' = links go to the editable pages):"
ddev mysql <<SQL
USE handover;
SELECT option_name, option_value FROM \`${PREFIX}options\` WHERE option_name = 'ez37_link_mode';
SQL

ddev export-db --database=handover --file="$OUT/ez37-staging-database.sql.gz" --gzip=true >/dev/null
if gunzip -c "$OUT/ez37-staging-database.sql.gz" | grep -Eq '(sk|rk)_(live|test)_[A-Za-z0-9]{8,}|whsec_[A-Za-z0-9]{8,}'; then
	rm -f "$OUT/ez37-staging-database.sql.gz"
	echo "ABORT: something that looks like a Stripe secret is inside the database copy. Export deleted." >&2
	exit 1
fi

echo "==> Removing the temporary database and working files"
ddev exec -s db mysql -uroot -proot -e "DROP DATABASE IF EXISTS handover;"
rm -rf "$WORK"

echo "==> 4/4 Notes and checksums"
cp docs/staging-handover.md "$OUT/README-for-IT.md"
(cd "$OUT" && shasum -a 256 ez37-staging-wp-content.zip ez37-staging-database.sql.gz ez37-private-resources.zip README-for-IT.md > SHA256SUMS.txt)

echo
echo "Done. Send these files to IT (secure channel):"
ls -lh "$OUT"
echo
echo "Reminder: Stripe keys are NOT in the package. Send them separately, never by chat or ordinary email."
