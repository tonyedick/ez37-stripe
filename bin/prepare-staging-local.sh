#!/usr/bin/env bash
#
# ONE COMMAND to get the site ready for staging and build the IT package. Run on your Mac, from the project folder:
#
#     bash bin/prepare-staging-local.sh
#
# What it does, in order (no questions asked):
#   1. Saves a backup of your local database to build/backup-before-staging-<date>.sql.gz (so nothing is lost).
#   2. Switches the site to the EDITABLE pages (links point to the editable page set).
#   3. Builds the enrolment form page, rebuilds every page including the editable ones, and publishes them.
#      NOTE: rebuilding the editable pages replaces manual Elementor edits made on them; the backup in step 1 keeps those.
#   4. Builds the handover package for IT (bin/build-handover-local.sh) in build/handover/.
# Takes a while (many pages). A script that reports an error is listed at the end; the run continues.

set -uo pipefail
cd "$(dirname "$0")/.."
WP='wp --path=/var/www/html/wordpress eval-file'
STAMP="$(date +%Y%m%d-%H%M)"

echo "==> Starting DDEV"
ddev start >/dev/null || exit 1

echo "==> 1/4 Backup of the local database"
mkdir -p build
ddev export-db --file="build/backup-before-staging-$STAMP.sql.gz" --gzip=true >/dev/null || { echo "Backup failed. Stopping so nothing is lost." >&2; exit 1; }
echo "    saved: build/backup-before-staging-$STAMP.sql.gz"

echo "==> 2/4 Switching to the editable pages"
ddev exec $WP /var/www/html/bin/link-mode-local.php -- editable

echo "==> 3/4 Building and publishing pages"
ddev exec $WP /var/www/html/bin/enrolment-form-local.php || echo "!! enrolment-form-local.php reported an error"
ddev exec $WP /var/www/html/bin/enrol-status-pages-local.php || echo "!! enrol-status-pages-local.php reported an error"
# rebuild-all asks for the word YES before it rebuilds the editable pages: the backup above makes that safe.
printf 'YES\n' | bash bin/rebuild-all-local.sh --with-editable
ddev exec $WP /var/www/html/bin/set-front-page-local.php || echo "!! set-front-page-local.php reported an error"
ddev exec $WP /var/www/html/bin/publish-pages-local.php || echo "!! publish-pages-local.php reported an error"
ddev exec wp --path=/var/www/html/wordpress elementor flush-css 2>/dev/null || true

echo "==> 4/4 Building the handover package for IT"
bash bin/build-handover-local.sh
