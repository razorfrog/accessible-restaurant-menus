=== Accessible Restaurant Menus ===
Contributors: razorfrog
Tags: restaurant, menu, food menu, accessibility, elementor
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.9.6
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Restaurant menus your staff can keep up to date, printed as plain, accessible HTML that your theme styles.

== Description ==

Accessible Restaurant Menus does one job: it puts a restaurant's menus, hours and links on its website in a way every guest can read, and keeps them easy for staff to change. No online ordering, no reservations, no upsell.

**One screen per menu.** Each menu (Lunch, Dinner, Drinks...) is a single form of sections and dishes: name, description, price, dietary tags and an optional photo. Drag to reorder, or use the Move up and Move down buttons. Tick "Sold out today" when a dish runs out: the menu says so until midnight, then the mark clears itself. Hide a dish that's off the menu for a while without deleting it. Long menus open folded, with a Jump to list, so staff find the section they need. Every save is kept in Revisions, so a mistake is one click to undo.

**Accessible output.** Sections are real headings and dishes are lists, so screen reader users can move through a menu by section. Prices are announced as prices. Dietary tags show short letters (V, GF) and are read out in full ("Vegetarian", "Gluten free"), and a legend explains them. Links that open a new tab say so. The site's own search finds dishes too, and leads to the page with that menu.

**Photos and featured dishes.** Add a photo to any dish from the Media Library, with a description for screen readers kept right beside it. Tick Featured on the dishes you want to show off and the Featured dishes block lists them as cards, for a home page or a specials section. Menus without photos stay as clean text.

**Wine lists and specials.** A dish can have up to six prices with labels (glass and bottle, small and large). A section can be set to show only between two dates, so staff can set up next week's specials now and they appear and disappear on their own.

**Bring a menu in from a spreadsheet.** Paste rows from Google Sheets or Excel, or choose a CSV file, and the editor adds the sections and dishes for you to check and save. Any menu can also be downloaded as a CSV.

**Ready to print.** Turn on the "Print this menu" link and guests get a plain, one-column version of the menu with your address, phone, hours, the dietary legend and the date it was last updated, laid out so no dish splits across pages. Printing the normal menu page works too: the menu links and photos are left off the paper.

**Your theme decides the look.** The output is clean HTML with clear class names. Basic styles come with it and can be switched off when the theme styles the menus itself.

**Hours, address and links in one place.** Menus › Hours & details holds the opening hours, address, phone and outside links (reservations, ordering, gift cards, social profiles). Blocks and shortcodes print them anywhere, so the header, footer and contact page always agree. A link left empty simply doesn't show.

**More than one location.** Add a location for each restaurant in a group, each with its own address, phone, hours and links, and set which location each menu belongs to. The printable menu and the search engine data then use that location's address and hours, and the hours, links and menu links can be shown for one location.

**A role for restaurant staff.** Give someone the Menu editor role and they can change the menus, hours and links, and nothing else: wp-admin shows them only Menus and their profile.

**Search engines.** Menus on a page are described with schema.org Menu data. With Rank Math's local business schema, the hours, cuisine, price range, phone, menu page, reservations link and social profiles are added to it too.

= Blocks =

* **Restaurant menu**: one menu, with a choice of heading level, whether to show dish photos, and an optional "Print this menu" link.
* **Featured dishes**: the dishes marked Featured, from one menu or all of them.
* **Menu links**: links between the menu pages, with the current one marked.
* **Dietary legend**: what the dietary tags mean.
* **Opening hours**: the hours, with an optional note.

The same five are Elementor widgets (in a "Restaurant menus" group) and WPBakery elements. In Divi or any other builder, use the shortcodes below in a text or code module.

= Shortcodes =

The same output is available as shortcodes (also WPBakery elements under "Restaurant"):

* `[armenus_menu menu="dinner" heading="2" title="no" images="yes" print="no"]`
* `[armenus_featured menu="" limit="6" images="yes"]`
* `[armenus_menu_links]`
* `[armenus_menu_legend]`
* `[armenus_hours note="yes"]`
* `[armenus_link type="reserve" text="Reserve a table"]` (types: reserve, order, giftcard, events, catering, careers, map, instagram, facebook)
* `[armenus_info field="address_lines"]` (fields: name, address, address_lines, phone, email, hours_note and the rest of Hours & details)

With more than one location, `[armenus_hours]`, `[armenus_link]` and `[armenus_info]` take `location="oakland"` (the location's short name, shown on its tab in Hours & details), and `[armenus_menu_links location="oakland"]` lists only that location's menus (`location="main"` for the main one).

== Installation ==

1. Install and activate the plugin.
2. Go to **Menus › Hours & details** and fill in the restaurant's hours, address and links.
3. Go to **Menus › Add menu**, name it ("Dinner") and add sections and dishes.
4. Make a page for the menu, add the **Restaurant menu** block (or the shortcode), and pick the page in the menu's **Menu page** box so the menus link to each other.
5. Optional: check **Menus › Settings** for the dietary tags, basic styles and staff access, and give staff the **Menu editor** role in Users.

== Frequently Asked Questions ==

= Can I change the dietary tags? =

Yes, in Menus › Settings: a short label shown beside the dish and the full name read out by screen readers. Developers can also use the `armenus_dietary_tags` filter.

= How do dish photos work for screen reader users? =

Each photo has a description field on the dish, filled from the photo's alt text in the Media Library when you pick it. Write what the photo shows; leave it empty when the dish name beside it says enough, and screen readers skip the photo. The photo comes after the dish's text in the page, so the name and price are read first.

= How do I show a glass and a bottle price? =

In the dish, press "+ Add another price". A Label field appears for the first price ("Glass") and a new row for the next ("Bottle", "$48"). Guests see "Glass $12 / Bottle $48"; screen readers hear each as a price.

= How do specials with dates work? =

Tick "Only between dates (specials)" on a section and pick the first day, the last day or both. The section shows only on those days, in your site's time zone, and the editor says whether it's showing now. If your site uses a page cache, the change shows once that page's cache refreshes.

= What does the spreadsheet need to look like? =

One row per dish, with a first row naming the columns: Section, Dish, Description, Price, Tags. Optional columns: Price label, Price 2, Price 2 label (up to Price 6), Hidden, Featured. Tags are the short letters (V, GF) or their names, separated by commas. A row with no Section goes into the section above it. Choose "Add to this menu" to add dishes, or "Replace everything on this menu". Nothing changes until you save. "Download this menu as a spreadsheet" gives a CSV in the same layout.

= Does it work with Elementor or Divi? =

Elementor: yes, five widgets in the "Restaurant menus" group. Divi and other builders: put a shortcode in a text or code module, for example `[armenus_menu menu="dinner"]`.

= My specials still show after their last day =

At midnight (site time) on a special's first day and the day after its last, the plugin clears the page cache through the common cache plugins. A cache it doesn't know about, such as a CDN caching whole pages, needs clearing too: hook the `armenus_menu_caches_cleared` action, which runs after every menu save and every midnight change. The dates follow the time zone in Settings › General, so set it to the restaurant's city.

= Can visitors search for a dish? =

Yes. The site's own search looks through every published menu (section titles and notes, dish names and descriptions) and lists the page that shows the menu: the menu's own page, or else the Menus page. Its summary starts with the dishes that matched. Hidden dishes and sections outside their dates are left out. Turn it off with `add_filter( 'armenus_search_enabled', '__return_false' );`.

= How does "Sold out today" work? =

Tick it on a dish when the kitchen runs out. The dish stays on the menu, crossed out and marked "Sold out" in words, and it's left out of Featured dishes. The mark holds today's date (the site's time zone), so at midnight it clears itself and the page cache is cleared with it. Use Hide instead for a dish that's gone for longer.

= Does the menu editor come in other languages? =

Yes, everything in it can be translated, on translate.wordpress.org like any plugin. Spreadsheet column names (Section, Dish, Price...) stay in English so a file works on any site.

= Can guests print a menu? =

Yes. Turn on "Print this menu" on the Restaurant menu block (or add `print="yes"` to the shortcode). The link opens a plain printable page for that menu, at `/?armenus_print=dinner`, and brings up the print dialog. Search engines are asked not to index it. Photos are left off to save ink unless you turn them on in Menus › Settings.

= What happens to my menus if I delete the plugin? =

They stay, so reinstalling brings everything back. To remove the menus, restaurant details, the Menu editor role and the settings when the plugin is deleted, tick "Delete all menus, restaurant details and these settings" in Menus › Settings first. Photos stay in the Media Library either way, and users who had the Menu editor role are left without a role.

= Does it work for a restaurant with several locations? =

Yes. In Menus › Hours & details, the first tab is the main location; "+ Add a location" adds another with its own address, phone, hours and links (links left empty use the main location's). Each menu then has a Location setting in its Menu page box. Search engines get a Restaurant entry for each location that has a menu, and the printable menu shows that location's address and hours.

= Does it do online ordering or reservations? =

No. It links to the service the restaurant already uses (set the links in Hours & details).

= How do I style the menus? =

Turn off the basic styles in Menus › Settings and style the classes in your theme: `.armenus-menu`, `.armenus-menu__section`, `.armenus-menu__item`, `.armenus-menu__name`, `.armenus-menu__price`, `.armenus-menu__tag`, `.armenus-hours` and the rest.

== Screenshots ==

1. A menu on the site with the basic styles: photos, dietary tags, prices and a dish marked sold out.
2. The menu editor: long menus open folded, with a Jump to list.
3. Editing dishes: a photo with its description for screen readers, Featured and Sold out today.
4. Glass and bottle prices, and a specials section that shows only between two dates.
5. The Featured dishes block.
6. The printable menu.
7. Importing dishes from a spreadsheet.
8. Hours & details, with a tab for each location.
9. The Restaurant menu block in the block editor.
10. What a Menu editor sees in wp-admin.
11. Settings: dietary tags, styles, staff access and uninstall.

== Changelog ==

Newest first. Dates are YYYY-MM-DD.

= 0.9.6 =
2026-12-25
* Menu editor: Move up and Move down buttons on every dish and section, so reordering no longer needs dragging (keyboard and screen reader users, WCAG 2.5.7). The new position is announced.
* Menu editor: the Remove, Move and photo buttons tell screen readers which dish or section they are for ("Remove dish: Burrata").
* Phone dropdown of the sidebar menu links: Escape closes it and returns to its button, and it closes when you tab out of it.
* Phone dropdown: its text is dark by default to go with its default white background, so it stays readable on themes with light text. New custom property --armenus-nav-text; set it with --armenus-nav-bg and --armenus-nav-field.
* Basic styles: "Sold out" and the slash between prices take their color from the theme's text color, so they keep their contrast on dark themes.
* Fix: an administrator who opened Menus as the very first admin page after the plugin was activated by a script or WP-CLI got "Sorry, you are not allowed to access this page" once. The capabilities are now added on activation.

= 0.9.5 =
2026-12-20
* Menu links can be a sidebar: in Menus › Settings (or style="sidebar" on the shortcode), the links become a sidebar beside the menu that follows them, listing that menu's sections under it and marking the one being read, and a dropdown that stays at the top of the screen on phones. Jumps to a section land below a sticky header (themes set --armenus-nav-top). Its CSS and script load only on pages that use it.
* Settings page: the Razorfrog sidebar (help, reviews, our other free plugins), as in Razorfrog's other plugins.

= 0.9.4 =
2026-12-20
* Site search finds dishes: a search for a dish, ingredient or section brings up the page that shows that menu, with the matching dishes named in its summary ("On the menu: …"). Hidden dishes and sections outside their dates aren't searched.

= 0.9.3 =
2026-12-19
* "Sold out today" on each dish: the menu shows it crossed out and marked "Sold out" until midnight (site time), then it clears itself. Sold-out dishes are left out of Featured dishes.
* Saving a menu now clears the page cache, so changes show straight away on cached sites. Other caches can hook the new armenus_menu_caches_cleared action.
* The menu editor can be translated (it used to be English only).
* Featured dishes: a dish with a short description keeps its price at the right of the card.
* Accessibility: hidden dishes in the editor are striped instead of faded (faded text failed contrast), the import choices have bigger targets, the editor's own text and links meet 7:1 contrast, and the Print this menu link, the restaurant's links and the printable page's buttons are at least 44px tall.

= 0.8.2 =
2026-12-19
* Specials: when a dated section starts or ends, the page cache is cleared at midnight (Nginx Helper, WP Rocket, W3 Total Cache, WP Super Cache, LiteSpeed, SiteGround and Breeze; other caches can use the armenus_menu_dates_changed action).
* The editor's "Showing now" uses the site's time zone, and warns when a section's last day is before its first.
* Spreadsheets: Windows-encoded CSV files from Excel read correctly, and cells that start with = + - @ are exported safely and read back as they were.
* A menu whose slug is changed keeps showing on pages that use its old slug.
* The same menu twice on a page, or two sections with the same title, no longer repeat ids.
* Locations named "New" or "Main", or in a script other than Latin, get a working short name.

= 0.8.0 =
2026-12-19
* Locations: a restaurant group can add a location for each restaurant, with its own address, phone, hours and links, and set each menu's location. The printable menu and search engine data use the menu's location; the hours, link, detail and menu links blocks, widgets and shortcodes can show one location.
* Fixed a repeated question in the readme.

= 0.7.2 =
2026-12-19
* Several prices per dish, with labels (glass and bottle, small and large).
* Sections can show only between two dates, for specials.
* Import sections and dishes from a spreadsheet (paste or CSV file), and download any menu as a CSV.
* Elementor widgets: Restaurant menu, Featured dishes, Menu links, Dietary legend and Opening hours.

= 0.6.0 =
2026-12-19
* Printable menu: a "Print this menu" link (block switch, `print="yes"`, WPBakery option) opens a plain page with the menu, address, phone, hours, dietary legend and last-updated date.
* Print styles for the normal menu page: menu links and photos left off, dishes kept whole.
* Setting to show dish photos on the printable menu.

= 0.5.1 =
2026-12-19
* Dish photos from the Media Library, with a description for screen readers on each dish.
* Featured checkbox on dishes, and a Featured dishes block, shortcode and WPBakery element.
* Restaurant menu block and shortcode: show or hide photos.
* Menu editors can upload photos (the Media screen stays out of their sidebar).
* Dish photos in the menu's schema.org data.

= 0.4.2 =
2026-12-19
* Basic styles: opening hours line up in one column.
* Menu editors who open the Dashboard (a bookmark, the admin bar) go to Menus instead.
* "Tested up to" only in readme.txt (Plugin Check).

= 0.4.1 =
2026-12-19
* Basic styles: space under the dietary legend, and no single words left alone on a line in descriptions and headings.

= 0.4.0 =
2026-12-19
* Blocks: Restaurant menu, Menu links, Dietary legend, Opening hours.
* Menus › Settings: dietary tags, basic styles, what Menu editors see, the menus page for search engines, and an opt-in to delete everything on uninstall.
* Basic styles (optional), and screen reader text that works on any theme.
* Address fields for restaurants outside the US.

= 0.3.0 =
2026-12-19
* First version under this name.
