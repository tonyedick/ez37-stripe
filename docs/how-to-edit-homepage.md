# How to edit the homepage (for the webmaster)

This guide covers the page **Home (editable)**. Every block on it is built from ordinary Elementor widgets, so you edit it the way you edit any Elementor page. Nothing needs code.

**Status:** written against the local build. Check each step on the live site after cutover and correct anything that differs.

## Before you start

1. Open **Pages**, find **Home (editable)** and click **Edit with Elementor**.
2. Open the **Structure** panel (Cmd/Ctrl + I). It lists every section in order, so you can click a section name to jump to it.
3. Click directly on text, a photo or a button on the page to edit it. The left panel shows its settings.
4. Click **Update** (bottom left) to publish. Nothing changes on the live page until you do.

**Two golden rules**

- Edit text, photos, links and buttons freely. **Do not** delete or rename the containers around them, and do not clear the **CSS Classes** box (Advanced tab) of any widget. Those classes carry the design.
- Colours, fonts and spacing come from the design. Do not set your own in the widget Style tab unless told to. If something looks wrong, undo (Cmd/Ctrl + Z) rather than adjusting it.

## Editing common things

| To change | Do this |
|---|---|
| Wording of a heading or paragraph | Click it and type. Keep the coloured words (the red part of a heading) inside their formatting. |
| A photo | Click the photo, then in the left panel click the image and choose **Choose Image**. Fill in the **Alt Text** in the Media Library. |
| A button label or link | Click the button. Change **Text** and **Link** in the left panel. Tick the new-tab option for outside sites. |
| Hide something for now | Select the widget, open **Advanced > Responsive** and hide it on the devices you choose. |

## Block by block

### Hero (top slides)
There are several slides. Each slide has a photo and its own text block (headline, paragraph and two buttons). Slide 1 pairs with text block 1, and so on, **in the same order**. Edit both when you change a slide. On the live page the slides fade by themselves. In the editor all slides are shown stacked so you can reach each one.

### Logo strip ("Trusted by…")
One Image widget per logo. Add a logo by duplicating one (right-click > Duplicate) and replacing the image. Remove one by deleting its widget. Never add a second copy of the whole set: the page makes the copy it needs for the endless scroll.

### About, Quote, Our Solutions, How We Partner With You, Resources, Case study, Peer to Peer band
Text, photos and links are all plain widgets. Cards (Our Solutions, Resources) and steps (How We Partner With You) can be duplicated to add one. In the Case study, the four outcome tiles are separate widgets.

### Our Coaching Courses & Programs (tabs)
The tab titles and the panels are in two lists. **Tab N opens panel N**, so keep both lists in the same order. To add a programme, duplicate a tab and its panel, then edit both.

### Meet Your Coaching Team
Each coach exists twice: a large panel on the left (name, photo, credential, profile link) and a small photo in the faculty grid on the right. **Photo N shows panel N.** When you add, remove or move a coach, do it in both places and keep the order the same. The circle round the surname is an Animated Headline: put the first name in **Before text** and the surname in **Highlighted text**.

### What Our Clients Are Saying
Each testimonial is one card: quote, photo, name and role. Duplicate a card to add one. The arrows and dots appear on the live page by themselves.

### Our Clients (by sector)
Each sector is a box with a label and its logos. Add a logo by duplicating an Image widget inside the box. A logo wanted in both this block and the logo strip must be added in both.

## Other things you can edit without Elementor

- **Top announcement bar:** **Site Content > Announcements** in the WordPress menu. Add, reorder and set start and end dates. The countdown and expiry are automatic.
- **Cookie banner and footer:** managed by the developer. Ask before changing.

## Things to leave alone

- The first container around each section and the **CSS Classes** fields.
- The **Site Settings** global colours and fonts.
- Plugins and the EZ37 Site Blocks plugin (it supplies the page styles and the small scripts for sliding and switching).

## If something looks wrong

1. Undo (Cmd/Ctrl + Z) or open **History** (bottom left menu) and step back.
2. Preview on tablet and phone using the device icons at the bottom of the editor.
3. If a block stops sliding or switching on the live page, confirm the EZ37 Site Blocks plugin is active, then clear the site cache.
4. If it still looks wrong, send the developer a screenshot and the page address.
