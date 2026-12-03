# Home (editable): native-widget homepage (step 1)

Private page `home-editable-v2` ("Home (editable)"), built beside the original `home-v2`. Nothing existing is changed.

## What is converted (native Elementor widgets)
About ("Discover the EZ37 Difference"), Quote band, "How We Support You" cards, Case study, "How We Partner With You", Peer to Peer band, Resources band, Programmes tabs, Hero.

## Still HTML widgets on this page (same as the original; later steps)
Logo strip, Meet Your Coaching Team, Testimonials, Clients by sector.

## Files
- `bin/lib/ezn-lib.php`: native widget builders (containers, Heading, Text Editor, Image, Button) and the converted sections.
- `bin/home-editable-local.php`: copy of `home-local.php` using those builders. Saves to `home-editable-v2`.
- `design/ez37-native.css`: bridge between the design classes and Elementor's wrapper elements.
- `bin/build-site-css.sh`: copies the 3 design files + the bridge into `ez37-site-blocks/assets/ez37-site.css`.
- `ez37-site-blocks/src/SiteStyles.php`: loads that stylesheet only on pages flagged `_ez37_editable_page`.

## Run (local DDEV)
1. `bin/build-site-css.sh` (re-run after any CSS change in `design/`)
2. `ddev exec wp --path=/var/www/html/wordpress eval-file /var/www/html/bin/header-footer-local.php` (creates the page, adds it to the header/footer conditions)
3. `ddev exec wp --path=/var/www/html/wordpress eval-file /var/www/html/bin/home-editable-local.php`
4. Compare `home-v2` and `home-editable-v2` on desktop and mobile.

## Editing notes
- Words coloured coral sit in `<span class="ez37-hl">` (or plain `<span>` in the Solutions heading) inside the heading text. Keep the span when editing.
- Photos are chosen from the Media Library; alt text is set there.
- Buttons use the brand classes; change text and link in the widget.

## Known differences / to check
- Resource card label icon (document icon) is not carried over; the "Blog post" label is text only.
- Button arrows are the text character "→", as in the header button, not the original SVG arrow.
- Not previewed in a browser yet. Check desktop, tablet (1024px) and phone (390px).

## Batch 2 notes
- The hand-drawn circle round "alumni" (Peer to Peer eyebrow) is a still CSS image, not the original animated drawing.
- Case study: the four result tiles are separate containers (number + label). Duplicate a tile to add one.
- Not previewed in a browser yet.

## Batch 3a: Programmes tabs
- Each tab and each panel is an Elementor container; `ez37-site-blocks/assets/tabs.js` switches them (tab N shows panel N).
- To add a programme: duplicate one tab and one panel; keep the same order in both lists.
- Tab titles sit in Heading widgets as `<b>Title</b>` and `<i>Subtitle</i>`; keep those tags.
- In the Elementor editor every panel is shown so each can be edited. On the live page only the selected panel shows.
- The MCS poster opens in Elementor's lightbox when clicked.

## Batch 3b: Hero
- Photos (`ezs-hero__slides`) and text blocks (`ezs-hero__copies`) are plain Elementor containers/widgets; `ez37-site-blocks/assets/hero.js` fades slide N with text N, adds the dots, pauses on hover, and stays still for reduced motion.
- Keep photos and text blocks the same number and order. The first headline is the page H1.
- Focal point of each photo is set by its position (slide 1-4) in `design/ez37-native.css`, not in Elementor.
- The only code left in the hero is a hidden marker that switches on the flat navigation bar.
- In the Elementor editor all photos and text blocks are shown so each can be edited.

## Batch 4: logo strip and Clients by sector

- **Logo strip:** one Image widget per logo inside the set container. Add, remove or swap a logo by editing those widgets. `assets/logos.js` clones the set for the endless scroll, so never add a second copy by hand. In the Elementor editor the logos show wrapped (no scrolling) so each one can be selected.
- **Clients by sector:** each sector is a box container with a heading (the label on the border) and a logo row of Image widgets. Add a logo by duplicating an Image widget in the box. Box widths use the `ezn-fx-*` classes (a new weight needs a matching rule in `design/ez37-native.css`).
- Logos are separate widgets in the two blocks, so a new client logo must be added in both places if wanted in both.
- Unverified without a browser: scroll speed and smoothness, logo sizing, label position on the box border.

## Batch 5: testimonials and coaching team

- **Testimonials:** each card is a container (quote, photo, name and role). Duplicate a card to add one. `assets/tcar.js` adds the arrows and dots and slides the row on the live page. In the editor all cards show in a grid.
- **Coaching team:** each coach exists twice: a large panel (name, photo, credential, profile link) and a small photo in the faculty grid. Panel N pairs with photo N by order, so keep both lists in the same order when adding, removing or moving a coach. `assets/team.js` switches the panel when a photo is clicked. In the editor every panel is visible, one under the other.
- The circle round the surname is Elementor's Animated Headline widget (shape: circle), so it draws itself. Change the colour or timing in the widget's Style tab.
- With these two blocks, every section of the editable homepage is native Elementor.

## About page (editable)

Page **About (editable)** (`about-editable-v2`), built by `bin/about-editable-local.php`. The original `about-v2` and `bin/about-local.php` are untouched.

- Blocks: page banner, Who We Are, Our Corporate Philosophy (flip tiles), Our Impact, Why Clients Choose EZ37 (accordion), the "Ready to start" strip and the FAQ accordion.
- New shared builders in `bin/lib/ezn-lib.php`: `ezn_section_bhero()` (reusable on any inner page), `ezn_section_who/philosophy/impact/why/ready/faq()`, `ezn_acc_item()`, `ezn_icon()`.
- New scripts: `assets/accordion.js` (opens one answer at a time) and `assets/flip.js` (keyboard access for the flip tiles).
- Differences to check: icons are Font Awesome icons (solid) instead of the drawn outline icons; flip tiles flip on hover or focus as before.
- Run order: `header-footer-local.php` (creates the page), then `about-editable-local.php`.
