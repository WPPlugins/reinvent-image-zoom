=== Reinvent Image Zoom ===
Contributors: reinventwp
Tags: image zoom, magnifier, zoom, woocommerce zoom, gallery
Requires at least: 6.2
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.5
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Hover zoom for every image, gallery and WooCommerce product photo, with a round lens and touch zoom on phones. Free, no setup.

== Description ==

Let visitors see the details: fabric, labels, brush strokes, the small print on a map. **Reinvent Image Zoom** magnifies an image as the mouse moves over it, using the full-size file from your Media Library so the detail stays sharp.

It works as soon as you activate it. There's no button to press on each image and no CSS class to add.

**Every image, every gallery.** Images in your posts and pages, Gallery blocks and classic galleries, as many as the page has.

**Sharp, not blurry.** The page usually shows a smaller copy of your image. The zoom loads the original full-size file instead, so it shows real detail. Until that file has loaded, it uses the image already on the page.

**Phones and tablets too.** Touch and hold an image for a moment, then drag to look around. Lift your finger to stop. A normal swipe still scrolls the page.

**WooCommerce.** Product images zoom with the same style, using WooCommerce's large product image. WooCommerce's own zoom is switched off while this one is on, so only one zoom runs.

**In the right place.** The zoom is placed when the pointer reaches the image, so admin bars, sticky headers, tabs and sliders don't push it out of line.

= Everything is free =

* Zoom on images in posts and pages, Gallery blocks and classic galleries
* Two styles: zoom inside the image, or a round lens that follows the pointer
* Zoom level from 1.5× to 4×
* Uses the full-size file for sharp detail
* Cropped gallery tiles zoom into the right spot
* Touch and hold to zoom on phones and tablets
* WooCommerce product images
* Zoom every image, or only the ones you mark with the CSS class `reinvent-zoom`
* Skip any image or block with the CSS class `no-zoom`
* Links and lightboxes keep working: a click still opens them
* A preview on the settings page to try it before your visitors do
* No tracking. An optional site report is sent only if you allow it

== External services ==

The zoom works in your visitors' browsers and on your server. Your images are never uploaded anywhere. The plugin connects to one external service, operated by us:

**Reinvent WP Services** (services.reinventwp.com), used for three things:

1. The list of Reinvent WP apps on the **Reinvent WP → Dashboard** page. The plugin shows a built-in list there and contacts no one to show it. Only when an administrator clicks **Refresh** on that page does your site download the current list from Reinvent WP Services (services.reinventwp.com) and keep a copy for 30 days. That request carries your server's IP address, as every web request does, and nothing else about your site or you.
2. The assistant (the **Describe a problem with your site** field) on the **Reinvent WP → Dashboard** page and on this plugin's page. Nothing is sent until you open it. Once it's open (it stays open on later admin pages until you close it), your browser asks Reinvent WP Services whether the assistant is available, which shares your IP address. When you send a question, it is sent with any screenshots or text files you attach to it (of a file, only its newest part, with emails, IP addresses, passwords and keys hidden by your browser first), the last few messages of the conversation and the list of Reinvent WP plugins on your site (whether each is active, inactive or not installed, and its version), so the answer can point to the right plugin and setting. Nothing is stored; the conversation stays in your browser tab. If you send feedback from the assistant's form, your email, site address and message go to the Reinvent WP team, like the feedback form.
3. Site report (only if you allow it). To improve the plugin and help us debug when you report an error. Nothing is sent until an administrator clicks "Allow" on the plugin's admin page or turns on **Site report** in its settings. After that, the plugin's admin page sends your site address, the admin email, the plugin version and the plugin's settings (no passwords or keys) when the page loads and when you save the settings, and one short report when the plugin is deactivated or deleted. Turning **Site report** off sends one last report that says so, then nothing. Visitors' data and your files are never sent, and local or development sites send nothing.

Reinvent WP Services: [Terms of use](https://reinventwp.com/terms-and-conditions), [Privacy policy](https://reinventwp.com/privacy).

== Source Code ==

The Reinvent WP → Dashboard page and the assistant (`public/hub`) are built from https://github.com/reinventwp/reinventwp-apps.

== Installation ==

1. Install the plugin from **Plugins → Add New**, or upload the zip.
2. Activate it. Images in your posts, pages and galleries zoom right away.
3. To change the style, zoom level or where it works, open **Reinvent WP → Image Zoom**.

== Frequently Asked Questions ==

= Do I have to turn the zoom on for each image? =

No. Every image in your posts and pages zooms, galleries included. If you'd rather choose, pick "Only images I mark" in the settings and add the CSS class `reinvent-zoom` to those images or blocks (block settings → Advanced → Additional CSS class).

= How do I stop one image from zooming? =

Add the CSS class `no-zoom` to the image or to its block. Images shown smaller than 120 pixels, like icons and avatars, never zoom.

= The zoom looks blurry. Why? =

The zoom can only be as sharp as the file you uploaded. It uses the full-size original from your Media Library, so upload images that are larger than they're shown on the page (for example 2000 pixels wide for an image shown at 800). A lower zoom level also helps with small files.

= Does it work with galleries? =

Yes, with Gallery blocks and classic `[gallery]` galleries, on every image. Square, cropped gallery tiles zoom into the spot under the pointer.

= Does it work on phones? =

Yes. Touch and hold an image for a moment, then drag. You can turn this off under "Phones and tablets".

= Does it work with WooCommerce? =

Yes. Product gallery images zoom using WooCommerce's large product image. While "WooCommerce product images" is on, WooCommerce's own hover zoom is switched off so the two don't overlap. Turn the setting off to go back to WooCommerce's zoom.

= My image links to a page or opens a lightbox. Does that still work? =

Yes. The zoom shows on hover; a click still follows the link or opens the lightbox.

= Is the zoom in the wrong place with my sticky header? =

It shouldn't be: the zoom is placed from the image's position at the moment the pointer is on it, and again on every move and scroll.

= Does it work with caching and lazy loading? =

Yes. The zoom starts when the pointer reaches an image, whenever that image loaded.

= Does the plugin send any data anywhere? =

The zoom happens in the visitor's browser and on your own server. Nothing about your visitors is sent. The **Reinvent WP → Dashboard** page downloads the latest list of Reinvent WP apps only when you click Refresh, and the assistant sends the questions you ask it. The plugin's page asks whether you'd like to share a short site report; nothing is sent unless you click "Allow", and you can turn it off anytime under **Privacy → Site report**. See External services.

== Screenshots ==

1. Zoom inside the image: the photo magnifies under the pointer.
2. The round lens style.
3. Settings: where to zoom, style, zoom level and phones, with a preview.

== Changelog ==

= 1.0.5 =
* The Reinvent WP → Dashboard page no longer downloads the app list by itself: it shows the built-in list, and downloads the current one only when you click Refresh.

= 1.0.4 =
* New: on this plugin's page, the Reinvent WP assistant can now read and change the zoom settings for you (where to zoom, style, zoom level, phones and tablets), after you approve each change. With AI Agent on WordPress 6.9 or newer it can do the same from any admin page.

= 1.0.3 =
* The site report sends only the site's admin email (Settings → General), as its consent prompt says, never the name or email of the administrator who is logged in.

= 1.0.2 =
* New Reinvent WP Apps page with the Reinvent WP assistant: describe a problem with your site and get help, on the Apps page and on this plugin's page.

= 1.0.1 =
* Added an optional site report, sent only if you allow it.

= 1.0.0 =
* First release.
