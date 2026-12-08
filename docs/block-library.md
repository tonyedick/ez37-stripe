# EZ37 block library and starter pages (for the web master)

The block library is a set of saved Elementor templates. Build pages by inserting blocks instead of copying sections from other pages.

## Where to find them
WordPress admin > Templates > Saved Templates. Every template starts with **EZ37 Block:** (one section) or **EZ37 Page:** (a whole starter page).

## Start a new page
1. Pages > Add New. Title it, and set the page template to **Elementor Full Width** (or the Header/Footer one the other pages use).
2. Edit with Elementor, click the folder icon (Add Template), open **My Templates**, and insert an **EZ37 Page:** template (Case study, Interview or Programme).
3. Replace the placeholder text and images. Do not delete the CSS classes on containers (Advanced > CSS Classes): they carry the design.
4. In the normal page editor, find the **EZ37 page styles** box (right side) and choose the style set: Case study = cases, Interview = testimonials. Update.
5. Add the page to the menu (Appearance > Menus), and to the category tile list if it is a case study (duplicate a tile).

## Add a section to an existing page
Insert any **EZ37 Block:** from My Templates at the position you want. Blocks: page banner, image and story, about the programme, measured impact (chart and score cards), outcome cards, tile grid, quote, interview, previous/next navigation, call to action.

## Editing the chart
- Edit the before/after numbers as text in each row; on the live page the dots and the change figure follow.
- To add a row, duplicate an existing row container. Set its dot positions in the row's Advanced > Custom CSS: `selector{--b:60;--a:88;}` (before and after scores; they must match the visible numbers for the editor view).
- The chart scale is set on the chart container's Custom CSS as `--lo` and `--hi` (lowest and highest axis value).

## Rules that keep things looking right
- Keep the CSS classes on containers and widgets.
- Change colours and fonts in the design system (stylesheet), not per element.
- Images: replace through the widget; keep a similar shape (landscape for banners and stories).
- The templates are rebuilt by `bin/block-library-local.php` on the dev site; on the live site they come across with the Elementor export kit. Do not re-run `bin/` scripts on the live site.
