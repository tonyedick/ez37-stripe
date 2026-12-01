# Moving the redesigned website onto the live WordPress

The redesign has only ever been built locally (DDEV) from scripts in `bin/`. The live site has not been
accessed. This plan describes how to bring the new design to the existing WordPress + Elementor Pro site
and retire the old design safely. The payments plugin can go live **first**, on the existing design; the two
projects are independent.

## 1. What exists locally

- Pages with `-v2` slugs, private, each built from Elementor containers holding HTML sections.
- Theme Builder templates: header, footer, search results. Their display conditions point at **local page IDs**.
- Design CSS in `design/*.css`, embedded in each page when its script runs.
- Dev-only items to remove before launch: the "Nav: Flat (tap to switch)" button (`ezh_nav_switch()`), placeholder blog posts and the sample blog post page, the placeholder "Placeholder: …" resource cards, local-only scripts and the `.bak` file.
- The `bin/*-local.php` scripts refuse to run anywhere except local DDEV, on purpose.

## 2. Recommended route

1. **Staging copy of production** (host staging tool). The developer creates it; the assistant never sees it. Staging must not email customers or run live payments (set `noindex`, test Stripe keys, disable outgoing mail or use a mail catcher).
2. **Install the same plugin and theme versions** as the local build (Elementor, Elementor Pro, the theme).
3. **Export from local** with Elementor's *Tools → Import/Export Kit*: the new pages, the Theme Builder templates and the global styles. Export the media library items used by the pages.
4. **Import into staging.** Then re-point the display conditions: header and footer to the pages that should use them (finally the entire site), the search template to *Search results*.
5. **Re-link internal URLs.** Menus and buttons in the HTML sections use the local address. Run a search-replace of `https://ez37.ddev.site:8443` with the staging address, then later with the live address (WP-CLI `search-replace`, dry-run first).
6. **Content review** with the client on staging. Fix text, replace placeholders (blog posts, brochures, photos still outstanding, event recap link).
7. **Rehearse the cutover** on staging, including redirects.

## 3. Before cutover

- [ ] Crawl the **old** site and keep the list of every URL (Screaming Frog or similar; export sitemap).
- [ ] Map each old URL to its new page; every URL that changes gets a 301 redirect.
- [ ] Copy over SEO titles, meta descriptions, social images, analytics and tag-manager snippets, and the sitemap/robots settings.
- [ ] Confirm that the contact form, Calendly links and chat/WhatsApp widget work on the new pages; remove the old WhatsApp plugin.
- [ ] Decide what happens to old pages with no equivalent (keep, redirect or retire).
- [ ] Full backup; cache and CDN purge plan; low-traffic time agreed; early-bird deadline and campaigns considered.

## 4. Cutover (about one hour)

1. Rename each old page's slug to `<slug>-old` and set it to **private**.
2. Rename each new page to the final slug and **publish** it. Set the new home page in *Settings → Reading*.
3. Switch the Theme Builder header, footer and search conditions to the **entire site**; disable the old header/footer templates.
4. Add the 301 redirects; submit the sitemap; purge the page cache, CDN and Elementor CSS (*Elementor → Tools → Regenerate CSS & Data*).
5. Remove the dev nav switch and the sample/placeholder pages; turn on indexing if staging had it off.
6. Click through every page on desktop and mobile; test forms, checkout links and the announcement bar countdown.

## 5. Rollback and clean-up

- To roll back, reverse step 1 and 2 and restore the old header/footer conditions. Keep the `-old` pages private for **about 30 days**, then delete them.
- Watch Google Search Console for crawl errors and 404s for the first weeks; add missing redirects.

## 6. After launch: who edits what

The pages hold their text in HTML widgets and the menus are HTML in Theme Builder templates, so a non-developer can change words and images but not easily structure or menus. Re-running a `bin/` script would overwrite edits made in WordPress, so after cutover the live site is the source of truth and those scripts are not used on it. A recommended "editor handover" phase would move blog posts, testimonials, case studies and team members to real WordPress content types, load the design CSS from a small plugin, and make the menus editable. This is optional and not yet scheduled.
