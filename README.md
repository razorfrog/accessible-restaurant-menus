# Accessible Restaurant Menus

A WordPress plugin for restaurant menus that staff can keep up to date, printed as plain, accessible HTML.
No online ordering, no reservations, no built-in styling: your theme decides how the menu looks.

By [Razorfrog Web Design](https://razorfrog.com/). On wordpress.org: [Accessible Restaurant Menus](https://wordpress.org/plugins/accessible-restaurant-menus/) (`readme.txt` is the listing).

## What it adds

- **Menus** (admin menu, post type `armenus_menu`). One post per menu (Lunch, Dinner, Drinks...). The
  edit screen is a form of sections and items: name, description, price (optional), dietary tags and
  **Sold out today** (crossed out and marked "Sold out" until midnight, site time, then clears itself), **Hide** (for something seasonal), an optional photo (Media Library; its screen reader description is stored on the dish, prefilled from the photo's alt) and **Featured**. A section can be a subsection of the one above (e.g.
  Bubbles under Wine List): its heading goes one level down. Drag to reorder, or use Move up and Move down. The menu is stored as JSON
  in the `armenus_data` meta field, which WordPress keeps in revisions (6.4+), so the Revisions box
  can undo a change. **Menu page** (side box) links each menu to the page that shows it.
  On long menus (over 15 items) sections start folded, each showing its item count; a "Jump to" row
  opens one, and the Update button and a View menu link stay at the bottom of the screen. On phones the
  editor comes before the side boxes. Leaving with unsaved changes asks first.
- **Menus › Hours & details**: name, address, phone (as shown and as digits), email, hours rows, a note
  under the hours, cuisine and price range, and outside links (reservations, ordering, gift cards,
  private events, catering, careers, map, Instagram, Facebook).
- **Menu editor role** for restaurant staff: wp-admin shows them only Menus (with Hours & details) and
  their profile, and they land on the menu list when they log in. They can't delete a whole menu or
  edit pages. Administrators and Editors can do everything Menu editors can. Menus use their own
  capabilities (`edit_armenus_menus`...) and the details page `manage_armenus_details`, added to the
  roles on the first admin page load after an update.
- **Search results**: menus printed on a page go out as schema.org `Menu` JSON-LD. With Rank Math's
  local business type set to a Restaurant (or another local business), its schema also takes the hours,
  cuisine, price range, phone, the `/menus/` page, the reservations link and the social links.
- **Site search**: a front-end search also looks through published menus' visible text and lists the page
  showing a matching menu (its Menu page, else the Menus page), with "On the menu: …" in its excerpt
  (`ARMenus_Search::dishes()` / `::line()` for themes with their own excerpt). Filters: `armenus_search_enabled`,
  `armenus_search_page`.

## Blocks

Restaurant menu, Menu links, Dietary legend and Opening hours (category Widgets), rendered on the
server by the same code as the shortcodes.

## Settings (Menus › Settings, administrators)

Dietary tags, basic styles (`assets/menu.css`, on by default), the Menu editor sidebar and login
redirect (on by default), the menus overview page for search engines (default: a page at `/menus/`),
and an opt-in to delete all data on uninstall (otherwise menus, details and the role stay).
Screen reader text uses the always-loaded `.armenus-sr` rule, so it works on themes without
`.screen-reader-text`.

## Shortcodes (each also a WPBakery element under "Restaurant")

| Shortcode | Output |
|---|---|
| `[armenus_menu menu="dinner" heading="2" title="no"]` | The menu: each section a `<section>` with an `h2` (or `heading`), items in a `<ul>`, the price with a hidden "Price:", dietary tags as short letters plus the full name for screen readers. Hidden items and sections are left out. |
| `[armenus_featured menu="" limit="6" images="yes"]` | Dishes marked Featured (one menu or all, in menu order) as a `<ul class="armenus-featured">` of the same item markup, with a larger photo. |
| `[armenus_menu_links style=""]` | `<nav aria-label="Menus">` linking every menu that has a page, `aria-current="page"` on this one. `style="sidebar"` (or the Menu links setting) moves the links into a sidebar beside the `[armenus_menu]` that follows on the page, with that menu's sections, and a sticky dropdown on phones (`assets/nav.css`, `assets/nav.js`; themes style it with the custom properties listed at the top of `nav.css`). |
| `[armenus_menu_legend]` | What the dietary letters mean. |
| `[armenus_hours note="yes"]` | Hours as a `<dl>`, then the note. |
| `[armenus_link type="reserve" text="Reserve" class="theme-button"]` | A link from Hours & details. Outside links open in a new tab and say so to screen readers. Prints nothing when the link is empty. |
| `[armenus_info field="address"]` | `name`, `address`, `address_lines` (opens the Map link), `phone` (tap to call), `email`. `link="no"` for plain text. |

Dietary tags default to V, VG, GF, N (contains nuts), NA (non-alcoholic); change them in Settings
(the `armenus_dietary_tags` filter runs last). Front-end classes start with `armenus-` (BEM: `armenus-menu__item`,
`armenus-menu__price`...) for your theme to style.

## Development

Releases follow the wordpress.org steps: `readme.txt` Stable tag, changelog, the zip without the
`.distignore` files. `./deploy <site> [--go|--check-server]` is Razorfrog's tool for trying a build on one of our dev sites
(it needs our servers). Bump `Version` in the plugin header and `ARMENUS_VERSION` together; admin assets
load with it, so caches pick up changes.

## License

GPL-2.0-or-later.

## wordpress.org listing images

`.wordpress-org/` holds the banner, icon and screenshots (screenshot-N.png matches the numbered list in
`readme.txt`). They go in the plugin's SVN `assets/` folder, not in the zip. The screenshots come from a
made-up restaurant on a stock WordPress test site with the default block theme.

## Printing

`[armenus_menu ... print="yes"]` (or the block's "Print this menu" switch) adds a link to
`/?armenus_print=<menu slug>&print=1`: a standalone page (no theme) with the restaurant name, address,
phone, the menu, the legend of the tags it uses, hours and the last-updated date, which opens the print
dialog. Without `&print=1` it's the same page with no dialog. It sends `noindex` and a canonical link to
the menu's page. Its CSS is `assets/print.css`. Normal menu pages also get a small `@media print` block
(inline, always loaded): menu links, the print link and photos hidden, dishes kept whole.

## Data added in 0.7.0

- Dish: `price_label` (label for the first price) and `more` (up to five `{label, price}` rows). Output is
  `.armenus-menu__prices` holding one `.armenus-menu__price` (with `.armenus-menu__price-label`) per price.
- Section: `from` and `until` (`YYYY-MM-DD`, site time zone, both inclusive). `ARMenus_Menus::visible()` is
  the one place that decides what guests see (hidden dishes, hidden sections, sections outside their dates);
  the menu, schema, Featured dishes and the printable page all use it.
- Spreadsheet import and CSV export run in the browser (`assets/admin.js`), filling the editor; nothing is
  saved until the menu is.
- Elementor widgets are in `includes/elementor.php` (loaded on `elementor/widgets/register` only).

## Locations (0.8.0)

- Main location: option `armenus_details`, as before. Other locations: option `armenus_locations`, `slug => fields`
  (label, name, street, city, region, postcode, phone, phone_tel, email, hours, hours_note, links). Both save from
  Menus › Hours & details, one tab per location (`&loc=<slug>`, `&loc=new` to add one).
- `ARMenus_Details::get( $slug )` returns a location's details. Another location takes the main name (if its own is
  empty), cuisine and price range, and the main links it leaves empty, except the map.
- Each menu stores its location in post meta `armenus_location` ('' is the main one). A deleted location's menus fall
  back to the main location.
- The menu schema adds a Restaurant node, with that location's address, phone and hours, for menus at another location.
  The main location's Restaurant node still comes from Rank Math.
- `location` attribute: `[armenus_hours]`, `[armenus_link]`, `[armenus_info]` (slug, '' for main) and
  `[armenus_menu_links]` ('' lists all, `main` only the main location's menus). The pickers in blocks, WPBakery and
  Elementor appear only once there's a second location.
