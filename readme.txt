=== SmartBeaver ===
Contributors: smartbeaver
Tags: portfolio, photography, gallery, gutenberg, webp
Requires at least: 7.1
Tested up to: 7.2
Requires PHP: 8.0
Stable tag: 2.3.12
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Donate link: https://www.paypal.biz/MPeterdamm

Build a photography portfolio with Gutenberg galleries, a setup assistant and responsive photo layouts.

== Description ==

Use this package for direct installation. The WordPress.org edition omits the independent updater and uses the WordPress plugin directory.

SmartBeaver adds a photography portfolio to a block or classic WordPress theme. Set up a homepage and photo series, then mix their SmartBeaver blocks with text, images and other standard blocks in the editor.

* Basic and advanced setup assistants with save-and-resume.
* Responsive homepage and series galleries, adjustable crop points and a full-screen viewer. Browse between public series in a continuous loop, enabled by default.
* Image size recommendations and a JPEG-to-WebP tool with a comparison preview and optional private backup.
* Drag-and-drop image import and placement of existing Media Library images into galleries, the homepage, or Gutenberg content. Publish a new photo page or post directly as a SmartBeaver series with a link in the portfolio menu.
* Choose the first desktop gallery layout and the alternate. Use Clean up as a masonry gallery or a grid, retain original photo proportions, and scroll down or to the right.
* Automatic sRGB color conversion when previewing or converting JPEGs with embedded RGB or CMYK profiles on servers with color-managed Imagick. With GD, SmartBeaver preserves compatible RGB profiles and skips CMYK files.
* Social links, contact pages and a WordPress dashboard widget.
* Signed-in administrators can open More on a homepage or series photo to preview a social post in the site colors or open the photo's crop settings. The sharing preview shows the selected image, supports an individual photo or a published gallery as the link destination, and lets the administrator edit the text and copy the text or link.
* Edit a photo's model and series names while setting its crop in Studio. The public gallery keeps its existing controls.
* Optional MCP tools to read selected settings and update supported settings and public gallery photo selections.

[Explore the live demo](https://mpp-service.de/).

= Updates and media =

Install over the existing smartbeaver directory. The upgrade copies earlier SmartBeaver settings, gallery assignments and metadata to unique keys and leaves the original entries in place. Clear page caches after upgrading. Keep a database and media backup before changing image formats. Activation leaves existing WordPress sizes, discussion defaults and permalinks in place.

New image backups use a random directory beneath uploads/smartbeaver. On Nginx or other servers ignoring Apache and IIS access rules, block web access to uploads/smartbeaver/private-* and exclude these folders from CDN synchronization. Old private backups remain at their original location.

New installations leave SVG uploads, site-wide additional gallery sizes and lazy-loading changes off. Existing settings take precedence. Review ambiguous legacy data in the admin notice before importing it.

WebP conversions and editor changes create active files in uploads/smartbeaver/media with the same media ID. Prior versions stay publicly reachable at their previous URLs and use additional storage. Deleting a version from the library does not erase previous public copies. A private backup enables automatic WebP reversal. If a legacy installation removed the original, recovery writes a separate version and remaps supported links in WordPress. External URLs to removed files cannot be recreated automatically.

= Source code =

This release includes readable source files. See credits.txt for licenses and build steps for [PhotoSwipe 5.4.4](https://github.com/dimsemenov/PhotoSwipe/tree/v5.4.4). The included plugin source is authoritative for this build.


== Installation ==

1. Install and activate SmartBeaver.
2. Open SmartBeaver in the WordPress sidebar and choose an assistant under Setup.
3. Assign or create a portfolio page, choose photos and preview the result.
4. Publish any new pages you want visitors to see from the WordPress editor.

== External services ==

This direct-install edition includes its own updater. For a new installation, WordPress update checks contact GitHub for a signed manifest. The ZIP is downloaded only when an update is installed. GitHub receives the server IP address and HTTP request headers. In SmartBeaver under Updates, select an HTTPS feed, a local signed package or disable checking. Existing source selections are retained. [GitHub privacy](https://docs.github.com/en/site-policy/privacy-policies/github-general-privacy-statement) and [GitHub terms](https://docs.github.com/en/site-policy/github-terms/github-terms-of-service).

The portfolio and media tools work without an external account. The following integrations use external services only when configured or selected:

* **Google Fonts** — an administrator can import a font. During import the WordPress server fetches CSS or font files from Google. The imported font is then served locally. [Google Fonts privacy FAQ](https://developers.google.com/fonts/faq/privacy).
* **Analytics** — the selected Umami, Matomo or Google Analytics instance receives website usage data after the visitor enables analytics in SmartBeaver. The administrator supplies the trusted analytics endpoint or measurement ID. After consent the external service script executes on this site and can receive the page URL, IP address, browser data and events. For self-hosted services the configured operator sets the terms and retention policy. [Umami](https://umami.is/privacy), [Matomo](https://matomo.org/privacy-policy/), [Google Analytics](https://support.google.com/analytics/answer/6004245).
* **Cloudflare Turnstile** — create a widget for your hostname in the [Cloudflare dashboard](https://dash.cloudflare.com/). The integration is disabled by default. The bundled sb-services.json lists all URLs. The plugin checks this file against its release fingerprint before use. The [Turnstile widget](https://challenges.cloudflare.com/turnstile/v0/api.js) and the [Siteverify API](https://challenges.cloudflare.com/turnstile/v0/siteverify) are hosted by Cloudflare. The script uses Cloudflare’s exact API path without an added WordPress version parameter. When configured and enabled, the widget loads on the assigned page with the SmartBeaver contact form. The widget contacts challenges.cloudflare.com and transmits browser and network information to assess spam. On submission WordPress verifies the token with the secret key. SmartBeaver does not include message text or email in this request. [Cloudflare subscription terms](https://www.cloudflare.com/terms/) and [Cloudflare Turnstile privacy](https://www.cloudflare.com/turnstile-privacy-policy/).
* **Pictrs** — when a page includes a configured Pictrs block, clicking its embed button or link opens the shop or client gallery. [Pictrs privacy](https://www.pictrs.com/datenschutz-und-sicherheit).
* **Model Context Protocol (MCP)** — disabled by default. When enabled with a compatible MCP adapter and authentication provider, the administrator’s connected client can receive selected SmartBeaver settings and public gallery information and request the allowed edits. Each provider has its own terms. [WordPress MCP Adapter](https://wordpress.org/plugins/mcp-adapter/), [OpenAI privacy](https://openai.com/policies/privacy-policy/), [Anthropic privacy](https://www.anthropic.com/legal/privacy).
* **Bunny CDN and caching plugins** — after an administrator connects a supported caching service and requests a purge, the installed integration may send the zone identifier, cache purge request and configured credentials to its service. [Bunny privacy](https://bunny.net/privacy/) and [terms](https://bunny.net/tos/).
* **YouTube and Vimeo** — in optional click-to-play mode SmartBeaver renders a local title card. Starting the video loads the provider's player and sends the IP address and browser headers. Other embedding tools or themes can contact providers independently. [Google privacy](https://policies.google.com/privacy), [YouTube terms](https://www.youtube.com/t/terms), [Vimeo privacy](https://vimeo.com/privacy) and [terms](https://vimeo.com/terms).
* **PayPal** — the optional support link opens PayPal from the admin area. SmartBeaver does not process a payment. [PayPal privacy](https://www.paypal.com/privacy-center/).

== Frequently Asked Questions ==

= Can I add text and other images to a SmartBeaver gallery page? =

Yes. Place the SmartBeaver Homepage Gallery or Series Gallery block among standard Gutenberg image, text and gallery blocks.

= Is another plugin required? =

The core portfolio features are self-contained. Optional MCP connections require the WordPress MCP Adapter and a compatible sign-in method. The optional page cache setup uses WP Super Cache.

== Screenshots ==

1. Clean up displays photos in their original proportions in a gapless masonry layout.
2. Try the staggered light table and adjust photo size, spacing and tilt in the desktop preview.
3. Browse public menu series in full screen. The arrows wrap between the first and last series.
4. Choose the primary and secondary desktop layouts, then set the Clean up arrangement, scroll direction and photo format.
5. Organize series photos and choose which ones also appear on the homepage.
6. Set the focal point and compare crops for different layouts and aspect ratios.
7. Test a separate phone layout in the live preview before saving changes.

== Changelog ==

= 2.3.12 =
* Scan old image sizes, review disk usage and clean up selected copies in batches. Restore backups or permanently delete them after confirmation.

= 2.3.11 =
* Fix a fatal error when saving or rendering posts with remapped image URLs in the block editor, REST API and frontend.

= 2.3.10 =
* Preserve originals during media changes, load video controls only when needed and show local click-to-play cards.
* Update the folder viewer, support older image sizes and use opt-in defaults on new sites.
* Preserve existing galleries and settings when upgrading to distinct SmartBeaver keys.
* Leave global media, discussion, permalink, site icon and third-party crop settings unchanged on activation.
* Enqueue Studio styles and preview scripts through WordPress. Move the Studio menu down.
* Validate form fields and preview data. Keep originals when creating 2,880-pixel gallery copies.
* Store new backups in a protected, randomized uploads directory.
* Prime related options and gallery metadata together.
