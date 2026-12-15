# Meeting review actions (12 Dec 2026)

| # | Request | Status | Notes |
|---|---|---|---|
| 1 | Global, free-to-use imagery | Plan + register done, images NOT yet replaced | docs/image-audit.md, docs/image-licence-register.csv. Needs your decision on who sources images. |
| 2 | FLO brochure more professional | Done (unverified in browser) | Page previews + download buttons replace the embedded PDF viewer. Re-run facilitating scripts. |
| 3 | No price at top of programme pages | Done (unverified) | Facts strip shows "Enrolment open"; price stays in the fee and checkout card lower down. Leadership page still shows $250 in its cost card. |
| 4 | Replace red with brand green | Done (unverified visually) | Teal-green sampled from the birthday post. See notes below. |
| 5 | Basic-looking pages | Open | Need the reviewer's list of pages. |
| 6 | Programme funnel | Draft written | docs/programme-funnel-proposal.md for the BDM discussion. |
| 7 | Patricia's photo | Done | design/coaches/patricia-akinlotan.jpg replaced. Background is grey, other faculty are on red. |

## Colour change details
Sampled from the birthday post: headline teal-green about #10907f, light green #54bd8f, footer teal #138987, blue-teal #156c94.
Company brochure uses a muted teal (#387a79 band, #eef4f4 tint, navy #19233e). Used: #387a79 (buttons and text on white), hover #2a6160, light accent #54bd8f (birthday post green, for dark backgrounds), tint #eef4f4.

## Dark theme: brochure navy (12 Dec 2026, afternoon)
Chosen: option D (brochure navy + teal tiles). Dark gradients now use `--ez37-dark-1: #19233e` and `--ez37-dark-2: #27406b` (defined in design/ez37-redesign.css). Icon tiles and bright accents use `--ez37-coral: #4aa59f`. Indigo stays for links, eyebrows and tabs.
**Revert:** `bin/theme-revert-navy.sh` restores the files from `build/theme-backups/before-navy-2026-12-12.tgz` and rebuilds. Smaller undo: change the three token values in design/ez37-redesign.css back to `#1e1b6b`, `#4338ca` and `#54bd8f`, then `bash bin/build-site-css.sh`. Committing to git before and after this change also gives a clean undo.

## Indigo -> brochure navy (12 Dec 2026, second pass)
All indigo/violet-blue (#4338ca, rgba(67,56,202), #1e1b6b, #14123f ink, pale lavender #eef0ff tint, #f7f7ff mist, #e3e2f3 line, #4a4968 body) replaced by brochure navy #19233e / navy tints (#edf0f6, #f6f8fb, #e1e5ee, #4a5068) in design/*.css, payments css, bin/*.php, bin/lib/*.php.
Revert: `bash bin/theme-revert-indigo.sh` (backup build/theme-backups/before-indigo-to-navy-2026-12-12.tgz; also undoes other edits to those files since). Then re-run bin/redesign-local.php.
