#!/usr/bin/env bash
# Rebuild every redesigned page on the LOCAL DDEV site, in a safe order.
#   bin/rebuild-all-local.sh                    redesign (v2) pages only
#   bin/rebuild-all-local.sh --with-editable    also the editable pages (WIPES manual Elementor edits on them)
# Run from the project root. Each script's result is shown; failures are listed at the end and do not stop the run.
cd "$(dirname "$0")/.." || exit 1
WP='wp --path=/var/www/html/wordpress eval-file'
FAILED=()
run() { # run <script> [programme key]
  echo; echo "=== $1 $2"
  if [ -n "$2" ]; then ddev exec $WP "/var/www/html/bin/$1" -- "$2" || FAILED+=("$1 $2")
  else ddev exec $WP "/var/www/html/bin/$1" || FAILED+=("$1"); fi
}
WITH_EDIT=0
if [ "$1" = "--with-editable" ]; then
  read -r -p "This rebuilds the EDITABLE pages and wipes manual Elementor edits on them. Type YES to continue: " a
  [ "$a" = "YES" ] || exit 1
  WITH_EDIT=1
fi

# 1. Foundation: colours, payment test pages, page list, header and footer
run redesign-local.php
run pages-local.php
run header-footer-local.php

# 2. Redesign (v2) pages. First keep the old designs of the replaced pages (service-pages), then build.
run preserve-old-pages-local.php
for s in home solutions hr-advisory coach-certification service-pages leadership-coaching mentor partnerships testimonials contact blog blog-single privacy components cases; do run "$s-local.php"; done
for k in pccp accp amcmp mcs; do run programme-local.php "$k"; done
run enrol-local.php
run enrol-status-pages-local.php

# 3. Editable pages (optional)
if [ "$WITH_EDIT" = "1" ]; then
  for s in home solutions hr-advisory coach-certification service-pages leadership-coaching mentor testimonial-interviews peer contact cases programmes enrol; do run "$s-editable-local.php"; done
fi

# 4. Header and footer once more so every new page has them, then the inventory
run header-footer-local.php
run page-inventory-local.php

echo; echo "================ DONE"
if [ ${#FAILED[@]} -gt 0 ]; then echo "These scripts reported errors:"; printf '  %s\n' "${FAILED[@]}"; else echo "No script reported an error."; fi
