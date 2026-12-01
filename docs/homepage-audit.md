# Homepage editability audit

Purpose: decide, block by block, how each part of the homepage becomes easy for a non-technical content officer to maintain, on desktop and mobile. Scope: the homepage page template and the header (Theme Builder). Footer, other pages and the blog were not audited in this pass.

Basis: reading the build scripts (`bin/home-local.php`, `bin/lib/ezh-lib.php`, `bin/header-footer-local.php`) and the three stylesheets. Nothing was previewed in a browser for this audit, so the mobile notes are risks to test, not test results.

## 1. The main finding

Each homepage section is **one Elementor container holding one HTML widget** with the whole section's markup inside (`ezh_section()` in `bin/lib/ezh-lib.php`). The content officer opening the page in Elementor sees about 13 HTML boxes full of code, not editable headings, images and buttons. So today the page is editable only by a developer.

Three structural causes, all fixable:

1. **Content is inside code.** Words, links, image URLs and alt text sit inside HTML strings.
2. **Styling is duplicated per page.** About 2,400 lines of CSS (`ez37-redesign.css`, `ez37-home.css`, `ez37-simple.css`) are copied into each page's "Custom CSS" when a script runs. A design tweak means re-running scripts for every page. On the live site it should be one stylesheet.
3. **Images are hard-coded URLs** inside `<img>` tags (7 in the home script, plus the helper functions), so an editor cannot pick a replacement from the Media Library.

## 2. Target approach (three tiers)

| Tier | Use for | Editor experience |
|---|---|---|
| A. Native Elementor widgets | Headings, text, images, buttons, cards, process steps, tabs, testimonials | Click and edit on the page, pick images from the Media Library |
| B. WordPress content entries | Repeating things reused in several places: testimonials, coaches, client logos, case studies, blog posts | Add or edit an entry; every grid and carousel updates |
| C. Plugin (EZ37 Site Blocks) | Behaviour Elementor cannot do: announcement bar and countdown, cookie banner, any marquee | Admin screen, or none needed |

Design stays in CSS classes (`ez37-btn`, `ezs-eyebrow`, `ez37-hl`, and so on) that native widgets carry via their "CSS Classes" field. That keeps the look identical while the content becomes editable. Elementor Pro features assumed: Slides, Nested Tabs, Testimonial Carousel / Loop Carousel, Loop Grid, Search, Pop-ups. Confirm each exists in the installed Pro version before building.

## 3. Block-by-block audit

Order is the order built by the script; confirm against the live page. Effort: S = under half a day, M = about a day, L = more than a day, per block, including mobile testing.

| # | Block | Today | Target | Effort | Mobile notes to test |
|---|---|---|---|---|---|
| 0 | Announcement bar | HTML widget, plugin version built | Tier C (done, A/B switch) | Done | Reduced-motion static mode; link tap size; countdown fits at 360px |
| 1 | Header and mega menu | Already native: logo, Mega Menu, button. Search overlay is HTML + JS | Keep native parts. Search: try Elementor Search widget, else keep as plugin behaviour | S | Menu toggle at 1024px and below; search overlay full-screen; "Talk to us" button placement |
| 2 | Hero (3 rotating slides, buttons, dots) | HTML + custom JS | Tier A: Elementor Slides widget (image, heading, text, button per slide). Fallback: a Hero admin screen in the plugin | M | Text legibility over photos, crop of wide images, button stacking, autoplay pause |
| 3 | Logo strip ("Trusted by...") | HTML marquee of logos from the media folder | Tier B: one "Clients" entry set (logo, name, sector) feeding this strip and block 12 | M | Scroll speed, reduced-motion, logo height on small screens |
| 4 | About / "difference" band | HTML: text, two buttons, two overlapping images | Tier A: container with Heading, Text, Buttons and two Image widgets; overlap done by class | S | Overlap collapses to a stacked image; button wrap |
| 5 | Quote band | HTML | Tier A: Heading / Text | S | Font scaling of the large quote mark |
| 6 | "How We Support You" card grid | HTML cards (photo, title, text, link) | Tier A: Image Box widgets in a container grid (or a "Solutions" entry type if the same cards appear elsewhere) | S to M | Grid columns 3 / 2 / 1; equal card heights |
| 7 | Meet Your Coaching Team | HTML + JS switcher (panels and avatar thumbnails) | Tier B: "Coaches" entries (name, role, bio, photo, credential) rendered by a small plugin block, since the click-to-switch behaviour is custom | L | Avatar strip wrapping, panel stacking order, touch targets. Note: Barbara Lawrence removed; photos missing for three coaches |
| 8 | Testimonials carousel | HTML + JS (2 per view desktop, 1 mobile) | Tier B: "Testimonials" entries plus Loop Carousel or Testimonial Carousel (slides per view is responsive). Same entries reused on the blog and other pages | M | Swipe, arrows size, text length overflow |
| 9 | Case study teaser | HTML | Tier A for now; later pull the featured case study from a "Case studies" entry type | S | Image above text on mobile |
| 10 | How We Partner With You (process) | HTML steps | Tier A: Icon Box or Image Box widgets in a container row | S to M | Step order and connectors on narrow screens |
| 11 | Coaching Courses and Programmes (tabs, MCS poster with enlarge) | HTML + JS tabs | Tier A: Elementor Nested Tabs (each tab holds Image with lightbox, Heading, Text, Buttons). Nested Tabs can switch to an accordion on mobile | M | Tab to accordion behaviour, poster legibility, "Click to enlarge" on touch |
| 12 | Clients by sector | HTML built from a hard-coded sector and logo array | Tier B: same "Clients" entries as block 3, grouped by a Sector category | M | Box rows reflow; logo sizing |
| 13 | Peer to Peer band | HTML | Tier A | S | Image position after text on mobile |
| 14 | Resources band | HTML | Tier A | S | As above |
| 15 | Footer and cookie banner | Footer is a Theme Builder template; the cookie banner is HTML + JS inside the footer legal widget | Footer: not audited here. Cookie banner stays Tier C (plugin), with consent controlling scripts | S to M | Banner covering content at 360px; modal scroll; focus trapping |

Hidden sections kept in the scripts but not shown: "The challenge" (`ezh_section_problem`) and "The Six Levels" (`ezh_section_framework`). Decide whether to delete or convert them; do not convert unused blocks.

## 4. Cross-cutting items

1. **One stylesheet.** Move the three CSS files into one enqueued file (in the EZ37 Site Blocks plugin) and stop embedding them per page. Verify the header and footer templates no longer depend on embedded copies.
2. **Desktop and mobile in Elementor.** The CSS uses these breakpoints: 767px (32 rules), 1024px (23), 1025px+ (12), 600px (12), 900px (8), plus a few one-offs (560, 640, 700, 1279). Elementor's own breakpoints are 767px and 1024px. Rules at 560, 600, 640, 700, 900 and 1279 can behave differently from Elementor's responsive controls. Normalise to the two Elementor breakpoints during conversion, or the editor will see layouts that change at sizes the Elementor mobile preview does not show.
3. **Images.** Native Image widgets store attachment IDs, so the editor can swap images and set alt text in the Media Library. Alt text should be written by the content officer, not hard-coded.
4. **Links.** Local development URLs (`ez37.ddev.site:8443`) appear in saved content. Native widgets make the cutover search-replace safer, but it is still required.
5. **JavaScript.** Currently inline, one script per section (hero, team, testimonials, programmes, search, cookie, countdown). After conversion, only the true custom behaviours remain (team switcher, cookie, countdown) and they move into plugin files, not widgets.
6. **Global styles.** Set the brand colours, Poppins/Inter fonts and button styles in Elementor's Global Colours, Global Fonts and Site Settings, so new content picks up the design without custom code.
7. **Maintenance guide.** After conversion, write a one-page "How to edit the homepage" for the content officer (change a heading, swap a photo, add a testimonial, add an announcement).

## 5. Suggested order of work

1. Move CSS to one stylesheet (enables everything else, no visible change).
2. Easy native wins: blocks 4, 5, 13, 14, 9, 6, 10.
3. Testimonials and Clients as entries (blocks 8, 3, 12), since they are reused elsewhere.
4. Programmes tabs (11) and Hero (2).
5. Team (7), which needs the most custom behaviour.
6. Search and cookie banner (1, 15).
7. Mobile pass at 360px, 390px, 768px and 1024px on a real phone and a tablet.

Each step is kept A/B-able: the original page is not replaced until the converted version has been compared side by side on a private copy.

## 6. Open questions and caveats

- The Elementor Pro version installed locally and on the live site should be confirmed, because Slides, Nested Tabs and Loop Carousel availability varies by version.
- Elementor widgets will not reproduce every detail exactly (for example the overlapping images and tilted timer tag). Expect some small visual differences to approve.
- Footer and non-homepage pages are not covered by this audit.
- Effort figures are estimates, not measurements.
