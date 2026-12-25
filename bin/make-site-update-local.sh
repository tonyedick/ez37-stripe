#!/usr/bin/env bash
# Makes the two files to upload on the staging site (Site updates in the dashboard). LOCAL ONLY.
#   bash bin/make-site-update-local.sh            all built pages
#   bash bin/make-site-update-local.sh about contact   only those pages
# Result: build/site-update/ez37-pages-<time>.json and build/site-update/css/*.css
set -euo pipefail
cd "$(dirname "$0")/.."
ddev start >/dev/null
bash bin/build-site-css.sh >/dev/null
rm -rf build/site-update/css && mkdir -p build/site-update/css
cp ez37-site-blocks/assets/ez37-site*.css build/site-update/css/
ddev exec wp --path=/var/www/html/wordpress eval-file /var/www/html/bin/export-pages-local.php "$@"
echo
echo "Upload on the staging site: Site updates > the .json file, and the .css files in build/site-update/css."
