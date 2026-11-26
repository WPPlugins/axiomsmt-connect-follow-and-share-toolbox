=== AxiomSMT Connect, Follow, and Share Toolbox ===
Contributors: josephmosley
Tags: table sharing, share buttons, social share, follow buttons, chart sharing
Requires at least: 6.2
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.1.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Share any table or chart with its own link and preview card, plus a floating follow bar and share buttons you restyle on a live Design page.

== Description ==

Most share plugins share whole pages. AxiomSMT Connect (Social Media Toolkit) also shares the exact table or chart a visitor is looking at: each one gets its own short link and its own preview card on social sites, and people who click land right on that table. It's built for sites whose content lives in tables and charts (stats, rankings, prices, comparisons, schedules), where "share this page" isn't enough.

Around that, it gives visitors an easy way to follow you and share your pages, without covering your content or slowing your site down.

= Share any table or chart =

Every table on your site gets a small round share icon on its top-right corner, including tables made by other plugins' shortcodes. The icon floats over the corner and takes no space, so your tables keep their exact size. Add charts and custom blocks by CSS class.

Each table gets its own short share link, like `/share/123/a1b2c3d4/top-10-teams/`:

* Social sites (Facebook, X, Bluesky, Threads, LinkedIn, Discord, Slack, iMessage and others) show a preview card with the table's own title.
* People who click land right on the table, which is briefly highlighted.
* Search engines are sent to the article with a permanent redirect, so links people post count toward the real page. Share links are never indexed on their own.
* Links keep working after you edit the article.

There is no download or export option: people share a link back to your site, never your data.

= AxioStyle Design: make it match your site =

Settings > AxiomSMT Design is a full design page with a live preview that updates as you type.

* **Colors for every part.** The floating bar (background, border, highlight), the follow logos (tile, logo, border), the share logos (background, logo, border, mouse-over), the footer row and the table icon. Type a hex code (#03002e), type RGB (3, 0, 46), or click the square to open a color picker with a saturation box and hue strip.
* **Layout.** Show the floating bar vertical on the left or right edge, at the top, middle or bottom, or horizontal along the top or bottom of the screen, on the left, center or right.
* **Share buttons.** Horizontal or vertical, aligned left, center or right, with the "Share this:" label beside, above or hidden. Footer row left, center or right. Table icon on the top-left or top-right corner.
* **Color themes.** Start from Navy, Brand colors, Light, Dark, Graphite, Match my theme or your own two colors, in three sizes. Anything you leave empty follows the theme.
* **Selectors tab.** Every class name the plugin uses, grouped by part and explained in plain English. Search it and click to copy.
* Reset one section or the whole page in one click.

Pro adds Fine-tune (exact padding, positions, gaps, sizes, corners and borders, typed in pixels) and a CSS editor that splits the plugin's styles into small labeled blocks.

= Floating bar =

A slim bar on the edge of every page with your profiles: vertical on the left or right, or horizontal along the top or bottom. Hover (or tap) a logo to show its Follow button. A share button shares the page the visitor is on. Visitors can tuck the bar into a small edge tab, and on narrow screens it becomes a tab with a slide-out menu, so it never covers content.

= Inline buttons, footer row, block and shortcode =

* Share buttons above and/or below your posts, on the post types you choose.
* A slim footer row of share icons with no heading or extra space (on by default, easy to turn off).
* A Share Buttons block and an `[axcfs_share]` shortcode to place buttons anywhere.

= Platforms =

Share to X, Bluesky, Facebook, Threads, LinkedIn, Reddit, Pinterest, Telegram, WhatsApp, email, copy link, and the device's own share menu.

Link to your profiles on X, Bluesky, Facebook, Threads, Instagram, LinkedIn, Reddit, Pinterest, Discord, Telegram, WhatsApp channels, Twitch, Mastodon, Snapchat, RSS and your newsletter.

= Color themes =

Six themes (Navy, Brand colors, Light, Dark, Graphite, Match my theme) plus your own two colors, in three button sizes. Text and icon colors are picked automatically for readable contrast. Fine-tune any part on the AxioStyle Design page.

= Works with your SEO plugin =

Yoast SEO, Rank Math, All in One SEO, SEOPress and The SEO Framework keep handling your page titles, descriptions and preview images. This plugin only adds share cards for tables, and adds each table to your structured data (titles and links only). With no SEO plugin, it adds basic preview card tags itself.

= Privacy and performance =

* Nothing loads from other servers on your pages: icons are built in, with no external fonts or scripts.
* No cookies. The floating bar remembers in the visitor's own browser (localStorage) whether they tucked it away, and nothing else.
* Visitors' browsers only contact a social site when the visitor clicks that site's share or follow button (see External services below).
* Tracking tags on shared links (utm_source, utm_medium, utm_campaign) are on by default and can be turned off under Settings > AxiomSMT Connect > Sharing. They are only words added to the shared link; nothing is sent anywhere.
* Google Analytics events for share and follow clicks are off by default. If you turn them on, they are added to the Google Analytics or Google Tag Manager your site already runs; the plugin never loads Google Analytics itself.
* The admin Support page sends a message to our support desk only when you click Send (see External services below).

= Pro =

A separate Pro add-on adds a floating phone share bar, a click-to-share quote block, share icons on images, share counts kept on your own site with an analytics dashboard, branded share images, per-post share text, display rules, AxioStyle Fine-tune (exact pixel padding, positions and sizes, plus button shapes, hover effects and dark mode), the AxioStyle CSS editor, and more platforms (including YouTube and TikTok). Everything in this plugin stays free.

== For developers ==

Attributes you can put on any element, including ones your own shortcodes or scripts output:

* `data-axcfs-share` gives the element a share icon. `data-axcfs-share="false"` turns it off.
* `data-axcfs-id="top-10"` sets a fixed key, so the share link never changes even if the table's columns do.
* `data-axcfs-title="Top 10 Teams"` sets the title used in the share and preview card.
* `data-axcfs-url="https://..."` shares this exact URL instead (for example a link that rebuilds a user's custom selection). It is read at click time, so scripts can update it.
* `class="axcfs-no-share"` never adds an icon.

JavaScript: `AxiomSMTConnect.scan()` re-scans the page; `AxiomSMTConnect.share( element, button )` opens the share menu for an element. Tables added later are picked up automatically.

Filters: `axcfs_follow_platforms`, `axcfs_share_targets`, `axcfs_profiles`, `axcfs_theme_presets`, `axcfs_theme_tokens`, `axcfs_show_rail`, `axcfs_show_inline`, `axcfs_show_footer_row`, `axcfs_show_table_share`, `axcfs_table_title`, `axcfs_card_image`, `axcfs_card_description`, `axcfs_dataset_node`, `axcfs_output_og_tags`, `axcfs_js_config`, `axcfs_admin_tabs`, `axcfs_rail_classes`, `axcfs_style_vars`, `axcfs_axiostyle_files`, `axcfs_axiostyle_blocks`. Action: `axcfs_loaded`.

Design variables: every color and size on the Design page is a CSS custom property (`--axcfs-bar`, `--axcfs-fl-bg`, `--axcfs-sh-bg`, `--axcfs-rail-gap` and so on), so your theme's CSS can set them too. The Selectors tab lists every class.

== Installation ==

1. Install from Plugins > Add New, or upload the zip under Plugins > Add New > Upload Plugin.
2. Activate it.
3. Go to Settings > AxiomSMT Connect and add your profile links.
4. Go to Settings > AxiomSMT Design to pick colors and a layout.
5. Using a page cache? Exclude URLs that start with `/share/` from caching.

== Frequently Asked Questions ==

= Can visitors like or follow with one click? =

Social platforms no longer allow that from other websites (Facebook retired its external Like button in February 2026). Follow buttons open your profile so the visitor can follow with one more tap.

= Will it add icons to my WooCommerce tables? =

No. Cart, checkout and account pages are skipped, along with WooCommerce tables, calendars and layout tables (role="presentation").

= I used Social Connection. Do I lose anything? =

No. On activation your Social Connection settings are imported, and links shared earlier keep working. Deactivate Social Connection afterwards.

= How do I change the colors or move the bar? =

Go to Settings > AxiomSMT Design. The Style tab has colors for the floating bar, follow logos, share logos, footer row and table icon, typed as hex or RGB or picked from a color picker, plus the layout and alignment of each part. The preview changes as you go; click Save design when it looks right.

= Can I move the bar to the bottom of the screen? =

Yes. On the Style tab choose Horizontal, then Top or Bottom, and Left, Center or Right. On phones it switches to the slim side tab so it never covers your theme's own bottom bars.

= Where do I find the class names for my own CSS? =

On the Selectors tab of Settings > AxiomSMT Design. Every class the plugin uses is listed with what it styles. Click one to copy it.

= Why does my Discord button say the invite is invalid? =

Discord invites expire after 7 days by default. Create one set to never expire with no use limit and paste that link.

== Screenshots ==

1. The floating bar with a Follow chip open.
2. The share icon on a table's corner, and its share menu.
3. Inline share buttons below a post.
4. The phone drawer.
5. AxioStyle Design, Style tab: colors as hex, RGB or a color picker, and the layout, with a live preview.
6. The same site after a few changes: a horizontal bar at the bottom and recolored buttons.
7. The Selectors tab: every class name and what it styles.

== External services ==

= Social sites (only when a visitor clicks a button) =
Share buttons open the chosen site's own share page (X, Bluesky, Facebook, Threads, LinkedIn, Reddit, Pinterest, Telegram, WhatsApp) in the visitor's browser, with the address and title of the page or table being shared, so the visitor can post it. Follow buttons open the profile links you entered. Nothing is sent to these sites until the visitor clicks, and the plugin itself never contacts them. Each site's own terms of service and privacy policy apply to what the visitor does there.

= Google Analytics (off unless you turn it on) =
If you tick "Send share and follow clicks to my Google Analytics" and your site already runs Google Analytics or Google Tag Manager, each share or follow click adds an event (the platform, whether a page, table or chart was shared, its ID and the post ID) to that existing Analytics. The plugin does not load Google's scripts. Google's terms: https://marketingplatform.google.com/about/analytics/terms/us/ — Privacy: https://policies.google.com/privacy

= Our support desk (only when you click Send) =
The plugin's Support page has a short form. When you click Send, your name, email, subject and message, plus the site details shown on that page (site address, WordPress, PHP and theme versions, this plugin's version, and the list of active plugins only if you tick that box), go to our support desk at https://flyingmittshockey.com so we can reply. Nothing is sent until you click Send. Terms: https://flyingmittshockey.com/terms-and-conditions/ — Privacy: https://flyingmittshockey.com/privacy-policy/

== Upgrade Notice ==

= 1.1.0 =
New AxioStyle Design page: colors (hex, RGB or picker) and layouts for the bar and buttons, with a live preview.

== Changelog ==

= 1.1.1 =
* Google Analytics events for share and follow clicks are now a setting, off by default.
* Fixed: turning off tracking tags or table share icons didn't take effect on the page.
* Readme: clearer privacy section and external services list.

= 1.1.0 =
* New name: AxiomSMT Connect, Follow, and Share Toolbox (AxiomSMT = Social Media Toolkit).
* New: AxioStyle Design page (Settings > AxiomSMT Design) with a live preview.
* New: colors for the floating bar, follow logos, share logos, footer row and table icon, typed as hex or RGB or picked with a color picker.
* New: horizontal floating bar along the top or bottom edge; side bar at the top, middle or bottom.
* New: share buttons horizontal or vertical, left, center or right, with the label beside, above or hidden. Footer row alignment. Table icon on either top corner.
* New: Selectors tab listing every class name and what it styles.
* The color theme and button size moved from the Look tab to the Design page. The bar's side moved there too.
* Changed: structured data is printed with wp_print_inline_script_tag(), and the share-link landing page no longer prints an inline script.

= 1.0.0 =
* First release.

== Credits ==

Brand icons from Simple Icons (CC0 1.0).
