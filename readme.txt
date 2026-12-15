=== NavCanvas – Visual Mega Menu Builder ===
Contributors: naumananwar
Tags: mega menu, menu, navigation, menu builder, dropdown menu
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Build mega menus by drag and drop, right on the Menus screen. Six ready-made samples, live preview and mobile support included.

== Description ==

NavCanvas turns any top-level menu item into a mega menu. You design it on the Menus screen you already know: add sections and columns, drag widgets into them, check the live preview and save.

**Start with a finished sample**

Pick one of six samples and replace the texts, links and pictures with your own: home store, software product, travel, restaurant, compact services and magazine. Or begin with a simple layout or a blank menu.

**Builder**

* Drag and drop for sections, columns and widgets
* Live preview for desktop, tablet and mobile
* Undo and redo
* Import and export of designs
* Colors, typography, spacing, borders and backgrounds for every element
* Nothing changes on your site until you click Save

**15 widgets**

Heading, text, link list, image, button, icon list, menu list, posts, recent posts, categories, search, social icons, divider, shortcode and custom HTML.

**On your site**

* Opens on hover or click
* Full width, container width or a custom width
* Fade, slide or zoom animation, with respect for the visitor's reduced motion setting
* Mobile layout at a breakpoint you choose
* Keyboard and touch support
* Styles and scripts load only on pages that show a mega menu
* No external requests: icons and sample pictures are part of the plugin

**Works with your theme**

Themes with a menu location show the mega menu automatically. In block themes and page builders, use the shortcode:

`[navcanvas_menu menu="main" align="center" label="Main menu"]`

* `menu`: name, slug or ID of the menu (required)
* `align`: left, center or right
* `label`: name for screen readers and text of the mobile menu button

**For developers**

* Action `navcanvas_register_widgets`: register your own widgets.
* Filter `navcanvas_load_font_awesome`: return false if the theme already loads Font Awesome 6.
* Browser events `navcanvas:open` and `navcanvas:close` fire on the menu item.

== Installation ==

1. Install and activate the plugin.
2. Go to Appearance > Menus and open a top-level menu item.
3. Click Create Mega Menu.
4. Pick a sample or a layout, make it yours and click Save.

== Frequently Asked Questions ==

= Where do I find the builder? =

Go to Appearance > Menus, open a top-level menu item with the small arrow and click Create Mega Menu. Items below the top level cannot have a mega menu.

= Does it work with block themes? =

Yes. Build the menu under Appearance > Menus, then add a Shortcode block with `[navcanvas_menu menu="main"]` where the menu should appear. The Navigation block does not use classic menus, so it cannot show mega menus itself.

= The mega menu does not appear on my site. What can I check? =

Make sure the design is saved and Enabled is switched on, and that the menu is assigned to a location of your theme. A few themes use a menu walker that leaves out the standard WordPress filters. Use the shortcode there.

= Can I copy a design to another site? =

Yes. Open the builder, choose More > Export design, and import the file on the other site. Pictures are linked, not included in the file.

= What happens when I delete the plugin? =

All mega menu designs are deleted. Your menus and their items stay. Export the designs you want to keep first.

== Screenshots ==

1. A mega menu on the site, made from the Home store sample.
2. The Travel sample with picture cards.
3. Six samples and three simple layouts to start from.
4. The builder: drag widgets into columns and style them.
5. Live preview of the mobile layout.

== Third-party resources ==

* Font Awesome Free 6.7.2, https://fontawesome.com, bundled. Icons: CC BY 4.0, fonts: SIL OFL 1.1, code: MIT. Source: https://github.com/FortAwesome/Font-Awesome
* The sample illustrations were made for this plugin and are licensed under GPLv2 or later.

== Changelog ==

= 1.0.0 =
* First public release.
