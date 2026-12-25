#!/usr/bin/env bash
# Rebuilds ONLY the editable pages (now made of native Elementor widgets), the enrolment pages, then prints the editability report. LOCAL ONLY.
# Rebuilding wipes manual Elementor edits on these pages: say YES to continue.
#   bash bin/rebuild-editable-local.sh
set -uo pipefail
cd "$(dirname "$0")/.."
WP="wp --path=/var/www/html/wordpress eval-file"
echo "This rebuilds the editable pages and REPLACES any hand edits made on them in Elementor."
read -r -p "Type YES to continue: " ok
[ "$ok" = "YES" ] || { echo "Stopped."; exit 1; }
ddev start >/dev/null
bash bin/build-site-css.sh >/dev/null
FAILED=()
run() { echo "== $1"; ddev exec $WP "/var/www/html/bin/$1" || FAILED+=("$1"); }
for s in home solutions hr-advisory coach-certification service-pages leadership-coaching mentor testimonial-interviews peer contact cases programmes enrol privacy; do run "$s-editable-local.php"; done
run enrolment-form-local.php
run enrol-status-pages-local.php
run header-footer-local.php
echo; echo "================ EDITABILITY REPORT"
ddev exec $WP /var/www/html/bin/check-editable-local.php | grep -v "(old design" | grep "editable\|Success\|Enrolment\|Payment"
echo; if [ ${#FAILED[@]} -gt 0 ]; then echo "These scripts reported errors:"; printf '  %s\n' "${FAILED[@]}"; else echo "No script reported an error."; fi
echo "Full report: build/editable-report.md"
