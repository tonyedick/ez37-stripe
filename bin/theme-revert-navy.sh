#!/usr/bin/env bash
# Put the colours back to how they were BEFORE the brochure-navy dark theme (indigo gradient + teal #54bd8f accents).
# Restores the CSS files from build/theme-backups/before-navy-2026-12-12.tgz, then rebuilds the combined stylesheets.
# Run from the project root:  bin/theme-revert-navy.sh
# Note: this also reverts any OTHER edits made to those same CSS files since the backup (12 Dec 2026, afternoon).
# Prefer a smaller undo? In design/ez37-redesign.css set --ez37-dark-1: #1e1b6b; --ez37-dark-2: #4338ca; --ez37-coral: #54bd8f;
# (that restores the main gradients and tiles; a few image overlays keep a navy tint) and run bash bin/build-site-css.sh.
set -e
cd "$(dirname "$0")/.."
tar xzf build/theme-backups/before-navy-2026-12-12.tgz
bash bin/build-site-css.sh
echo "Reverted. Hard-refresh the browser."
