# razorfrog/accessible-restaurant-menus

Razorfrog's restaurant menu plugin, headed for wordpress.org (renamed from the internal rf-restaurant-menus
on 2026-12-19). See `README.md`. The Razorfrog handbook applies, including its public-plugin release rules.

- **This repo will be public.** No client or site names, server addresses, keys or internal links in
  code, comments, README or commit messages. Which sites run it is in the Razorfrog Dashboard
  (find_plugin_installs), not here.
- Change it here, commit, then `./deploy <dev site> --go` to test. Never edit it on a server.
- No site-specific names, colors or styles: those go in each site's child theme.
- Prefix everything global with `armenus` / `ARMenus_` / `ARMENUS_` (functions, classes, options, hooks,
  shortcodes, post type, capabilities, CSS classes).
- Keep the markup accessible: section headings, lists for items, text (not icons alone) for tags,
  new-tab notices on outside links. Escape everything on output; sanitize every field on save.
- Bump the version in both the header and `ARMENUS_VERSION`.
