# Announcement bar (EZ37 Site Blocks plugin)

Status: first editable block. Built beside the original bar so the two can be compared (A/B).

## How it works
- Content (messages, links, dates, countdown) is stored in a WordPress option and edited at **wp-admin > Site Content > Announcements**. Editors and above can edit; only administrators can choose which bar is live.
- Design is unchanged: the same CSS classes (`ez37-ticker*`, `ez37-cd-*`) in `design/ez37-redesign.css`.
- The header template contains two widgets: the original HTML widget (class `ez37-ann-legacy`) and a shortcode widget `[ez37_announcements]` (class `ez37-ann-editable`). The plugin renders exactly one of them.
- Expired items are removed on the server and, for cached pages, by `assets/announcements.js`.

## Compare without switching
Signed in to wp-admin, add `?ez37_ann=old` or `?ez37_ann=new` to any page URL. Display only; visitors are unaffected.

## Go live with the editable bar
Announcements screen > "Which bar is live?" > Editable > Save. To revert, choose Original.

## Deploying
Copy `ez37-site-blocks/` to `wp-content/plugins/`, activate, then deploy the updated header template. If the plugin is inactive, the shortcode shows as plain text, so deploy the plugin first.

## Known limits
- Message text is plain (no bold or inline HTML) by design.
- Dates use the website time zone (Settings > General).
- Starter messages (MCS cohort and Expo recap) are used until the first Save.
- If Elementor "element caching" is on, clear it after switching.
