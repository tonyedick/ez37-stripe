#!/usr/bin/env bash
# Restores the CSS/PHP as they were before the indigo -> brochure navy swap (12 Dec 2026).
set -e
cd "$(dirname "$0")/.."
tar xzf build/theme-backups/before-indigo-to-navy-2026-12-12.tgz
bash bin/build-site-css.sh
echo "Reverted. Re-run bin/redesign-local.php to resync Elementor global colours."
