=== Printora PDF ===
Contributors: shailu25
Tags: pdf, print, download, export, custom post type
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Download posts, pages, and custom post types as PDF. Global and per-entry controls.

== Description ==

Printora PDF lets visitors download the current post, page, or custom post type entry as a PDF file.

* Global enable / disable
* Choose posts, pages, and public custom post types
* Per-entry enable / disable metabox
* Optional automatic download button
* Button position (before or after content)
* Button alignment (left, center, right)
* Button background and text color pickers
* Open PDF link in a new tab (Yes / No)
* Three PDF layout templates (Classic, Clean, Compact)
* Classic border color and Compact header background color pickers
* Portrait / landscape orientation (A4)
* Include or exclude featured image
* Force download or open PDF in the browser
* Optional page numbers in the PDF footer
* Shortcode for page builders: `[printora_pdf]`
* Images included; iframes/embeds become linked references in the PDF

This plugin uses Dompdf to generate downloadable PDF files. When a PDF is generated, Dompdf may request remote images referenced in the post content so they can be embedded. No analytics or tracking is performed.

== Installation ==

1. Upload the `printora-pdf` folder to `/wp-content/plugins/`, or install the zip via Plugins → Add New → Upload Plugin
2. Activate the plugin through the Plugins menu
3. Go to Settings → Printora PDF to configure downloads

== Frequently Asked Questions ==

= Does it support custom post types? =

Yes. Select any public CPT on the settings page.

= Will YouTube or other iframes appear inside the PDF? =

Live iframes are not rendered inside the PDF. They are replaced with a link to the embedded content.

= Can I change the PDF layout? =

Yes. Choose Classic, Clean, or Compact under Settings → Printora PDF → Layout template.

== Changelog ==

= 1.0.0 =
* Initial release
