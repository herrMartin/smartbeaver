# SmartBeaver

**A WordPress portfolio plugin for photographers.** Start with a blank page in Twenty Twenty-Five or keep your current theme. Arrange photos from your Media Library on a light table, group them into series and choose how visitors explore them on a phone, tablet or desktop.

**[Download the latest release](https://github.com/herrMartin/smartbeaver/releases/latest)** · [Deutsche Anleitung](Anleitung.md) · [Changelog](CHANGELOG.md) · [Report a bug](https://github.com/herrMartin/smartbeaver/issues)

[Settings screenshots](SETTINGS-SCREENSHOTS.md) · [Performance benchmarks and optimization guide](PERFORMANCE.md)

This guide and its screenshots cover [SmartBeaver 2.0.55](https://github.com/herrMartin/smartbeaver/releases/tag/v2.0.55).

## What SmartBeaver can replace

| Typical plugin task | What SmartBeaver provides |
| --- | --- |
| Portfolio galleries and lightboxes | Homepage galleries, photo series, responsive layouts and a full-screen viewer. |
| Thumbnail and crop previews | Focal-point editing with seven format previews and layouts for desktop, iPad and phone. |
| Image imports, WebP conversion and media resizing | Batch import, color-managed conversion, configured image sizes and before-and-after file sizes for uploads and batches. Conversion uses the WebP support available on the server. |
| Social profile icons and sharing assistance | Signed-in administrators can see the profile links and open the photo sharing preview with editable text. |
| Basic contact forms and form spam protection | A built-in form for the assigned contact page. Optional spam protection uses a Cloudflare Turnstile widget. |
| Analytics script integration | Setup for Umami, Matomo or Google Analytics 4 and visitor controls for enabling or withdrawing analytics. Reporting comes from the configured provider. |
| Page and post conversion | A preview and conversion workflow for changing between WordPress pages and posts. |

SmartBeaver’s cache screen configures **WP Super Cache** when that plugin is installed. It can also bind forms from **GenerateBlocks Pro**.

## See SmartBeaver in action

SmartBeaver is a WordPress portfolio plugin for photographers. Create a gallery homepage, organize photographs into series, and preview your portfolio on desktop, tablet and phone. [Explore the live demo](https://mpp-service.de/).

### Clean up on the homepage

![The SmartBeaver homepage showing a flush masonry layout with photographs of different heights. The Light table switch is at the bottom right.](assets/screenshot-1.jpg)

The demo shows photographs in their original proportions in a gapless masonry layout. In Studio, you can also choose a grid and set Clean up to scroll down or to the right.

### Staggered light table

![The desktop layout preview showing photographs in two staggered rows, with controls for size, spacing and tilt.](assets/screenshot-2.jpg)

The staggered light table arranges photos like prints laid out in offset rows. Use **Try layout** to adjust photo size, spacing and tilt in the preview.

### Full-screen series viewer

![A black-and-white photograph in the full-screen City Portraits viewer, with navigation arrows and a photo counter.](assets/screenshot-3.jpg)

Open a photograph to browse it full-screen. With series looping enabled by default, the arrows continue into the adjacent public series in the portfolio menu and wrap between the first and last series.

### Choose the opening layout

![Gallery layout settings showing five layout choices, primary and secondary layout selectors, and Clean up settings for scroll direction, arrangement and aspect ratio.](assets/screenshot-4.jpg)

Under **Design → Gallery layouts**, choose which desktop layout opens first and which one visitors can switch to. Set the homepage aspect ratio to the original proportions, an automatic match, or a specific enabled format.

### Organize galleries and homepage photos

![Two photo series in Studio with selected thumbnails, Homepage buttons and crop controls.](assets/screenshot-5.jpg)

In **Portfolio → Galleries & order**, add photos and drag them into order. Choose which photos also appear on the homepage with the **Homepage** button on each image.

### Set a focal point for cropping

![The crop editor showing a movable focus point on a botanical photograph and previews of the same image in different layouts.](assets/screenshot-6.jpg)

Drag the focus point onto the subject and compare how the photo appears in each layout and aspect ratio. SmartBeaver preserves the original image, including in the full-screen viewer.

### Prepare a social post from a gallery photo

Sign in as a WordPress administrator and choose **More → Share** on a photo on the public-facing homepage or a series page. The preview uses the site's colors and shows the selected photo. Choose the photo or a published gallery as the link destination, edit the suggested text, and copy it or open one of the networks configured under **Website → Social media profiles**. The browser can save the image for manual upload.

**More → Crop** opens the same photo in Studio, where you can edit the focal point, model name and series name. The More menu is available only in the administrator's signed-in view.

### Preview the mobile layout

![The phone view in the Studio preview showing an overlapping light table and separate mobile layout controls.](assets/screenshot-7.jpg)

Switch between desktop, tablet and phone in the live preview. Try mobile settings there before applying them to the form and saving.

The demo uses the [bundled CC0 starter photographs](https://github.com/herrMartin/smartbeaver/blob/main/CREDITS.md). The screenshots show the English Studio interface.

## Choose how to show your work

| Where | What you can do |
| --- | --- |
| **Homepage** | Layer photographs on a free light table, leave space between them with the staggered layout, hang them on a clothesline or display them as framed prints in Exhibition. |
| **Series** | Preserve each image’s proportions with Masonry or use square crops in Grid. Set the column count for each screen size and override it for individual series. |
| **Phones and portrait tablets** | Set the density of each vertical light table separately. Visitors can tap **Clean up** for a single column and **Shuffle** to return to the same arrangement. |
| **Full screen** | Use the mouse wheel, swipe left or right, or use the arrow keys to browse. Show optional series and model names. Set a focal point for cropped previews while keeping the full photograph intact. |

On the homepage, open a photo and click it again to visit its series. SmartBeaver looks for a public series in menu order, then for the most recent public post that uses the same media ID. A link beside the counter shows when a destination is available.

**System → Convert** previews the change between a page and a post before you apply it. The ID, content, status, photographs and linked classic menu items stay with the item. Check custom links, block navigation, templates and the final permalink afterwards. Published posts can appear in the blog and feed. Back up your site before changing published content.

## Install

You need **WordPress**, **PHP 8.0 or later** and permission to install plugins. SmartBeaver works with block and classic themes. No page builder or companion plugin is required. Only pages and posts you assign use the portfolio template. Your theme still supplies global styles and handles the rest of the site.

1. Download the attached **`smartbeaver-<version>.zip`** from [Releases](https://github.com/herrMartin/smartbeaver/releases/latest). GitHub also lists automatic source archives. Use the plugin ZIP so WordPress installs it in the `smartbeaver` folder.
2. In WordPress, go to **Plugins → Add New Plugin → Upload Plugin**. Select the ZIP, install it and activate SmartBeaver.
3. Click the beaver icon in the top WordPress toolbar or open **SmartBeaver** in the dashboard sidebar. The editor starts in German. Select **English** under **Studio** to follow the steps below. Use **Website** to set the language visitors see. Your page content stays in its original language.

To jump to a specific tab, hover over the beaver icon or tap it on a touchscreen. With the icon focused, press **Enter** to open the menu, **Tab** to move through links and **Esc** to close it. The shortcuts follow your Studio language and show only the available tabs.

## Start with a sample portfolio

On an empty site open **Setup**. Check the publication box and select **Publish sample portfolio**. This publishes five pages and three posts immediately and sets Portfolio as the WordPress front page. Installing or updating the plugin alone creates no content. The standard WordPress welcome post, sample page and privacy draft can stay.

- **Portfolio** starts with [12 bundled CC0 images](CREDITS.md). Replace them in **Portfolio → Galleries & order**. The three posts reuse four images each under **Series → post1, post2, post3**.
- **News** is a page assigned as a single-column series with its own main menu link. Change its selection independently. Edit **About** and the introduction on **Contact** in the block editor.
- **Contact** sends plain text to the WordPress administration email using `wp_mail`. The sender address is used for replies. Check mail delivery on your host. SmartBeaver stores no message archive. To reduce spam it briefly stores a keyed hash of the network address for rate limiting.
- **Impressum** is linked in the portfolio footer. Replace its placeholder text with your own information before using the site. Review the privacy page and contact form as well.

## Set up a portfolio manually

1. **Start with a page.** Open **Setup** and click **Create blank portfolio page**. SmartBeaver assigns a new unpublished page called *Portfolio*. To use an existing blank page instead, select it under **Portfolio homepage** and choose **Save assignments**. Neither path changes your WordPress front page.
2. **Choose photos.** In **Portfolio → Galleries & order**, select **Add photos** under **Homepage**. Click several images, confirm the selection, drag them into order and select **Save galleries and captions**.
3. **Try a layout.** Open **Design → Gallery layouts → Homepage**. Choose **Light table · Free** and use **Try layout**. Compare the desktop, tablet and phone views before copying the settings back and saving.
4. **Add a series.** In **Portfolio → Series**, create a draft WordPress post. Existing series keep their page or post type. Add photographs to the series and choose which ones also appear on the homepage. Preview the page, publish it when ready and check its placement under **Website → Navigation**.
5. **Go live.** Publish the portfolio page when you are ready. To make it your site’s front page, select it as the static homepage under **Settings → Reading** in WordPress.

> [!TIP]
> Place the SmartBeaver Homepage Gallery or Series Gallery block anywhere among your normal Gutenberg text and image blocks. An older homepage that still displays its gallery automatically can use the Homepage Gallery block to choose its position. Save the page to keep that block position.

## MCP connections

Open **System → MCP connection** in SmartBeaver or the **Advanced setup** assistant. Choose read-only access or explicitly enable changes to supported portfolio, design, social and image-size settings. Use a separate WordPress account with the **SmartBeaver MCP** role. SmartBeaver MCP requires WordPress 7.1 or later and HTTPS.

Install the official [MCP Adapter](https://wordpress.org/plugins/mcp-adapter/). Clients that support WordPress application passwords can use the dedicated URL shown in SmartBeaver. For ChatGPT and Claude browser connectors, set up OAuth using [Enable Abilities for MCP](https://wordpress.org/plugins/enable-abilities-for-mcp/) and use its connection URL. Use only the dedicated account when authorizing it. SmartBeaver records the account, tool name and time of successful changes. To stop access, set the connection to **Off** and revoke the session in your authorization provider or the account’s application password settings.

To line up a series with your navigation, select its gallery block, enable **Align single-column gallery with menu** in the block settings and save.

## Footer and contact

Under **Setup → Legal links**, select a page for your legal notice (*Impressum*) or create a draft. Assign your privacy policy under **WordPress → Privacy**. Once published and accessible without a password, the two pages are linked directly at the bottom of every page. For a contact page, use the WordPress editor and optionally add a public email link in **Setup**.

## Before changing an existing site

- **Saving.** Switching tabs saves many settings. Saved changes appear immediately on published pages. Use **Try layout** to experiment. Creating or publishing a series and saving a focal point are separate actions.
- **Homepage width.** The gallery spans the browser window. The maximum site width still applies to inner pages, the header and the controls. The Free Light Table scrolls continuously as in 2.0.43.
- **WordPress menus.** Open **Website → Navigation → Edit menu** to use the same editor as **Appearance → Menus**. Use **Screen Options** for advanced fields and **Save Menu** for changes. Both views use the same WordPress records.
- **Manage locations.** The SmartBeaver main menu replaces the default navigation. The additional menu appends links and keeps your previous selection. To move your saved default links into WordPress, choose **Use default navigation as WordPress main menu**. Removing that assignment restores the previous navigation.
- **Visibility.** Hiding a parent hides its descendants in SmartBeaver. If you enabled the draft rule, changing assignments or removing links can move content to draft. Adding a link will never publish a draft.
- **Default navigation.** Review the linked page and menu items before saving a rename. SmartBeaver can also update a matching heading. The permalink stays the same.
- **Media.** Removing a photo from a gallery keeps it in the Media Library. The tools under **Optimization → Cache & media library** can replace or delete files. Back up your uploads and database before using them.

- **JPEG backups.** WebP conversion processes up to three photos per request. Stop takes effect after the current batch. Download the ZIP before deleting a backup if you want to keep the original JPEGs. Confirming deletion removes only that set of private JPEG copies from the server.
- **Color-managed WebP.** SmartBeaver converts tagged RGB and CMYK JPEGs to sRGB when the server supports ICC conversion through Imagick. With GD, it carries compatible RGB profiles into the WebP. CMYK files without a usable source profile or available color conversion remain JPEGs.
- **Trash.** Pages and posts in the WordPress Trash are hidden from Studio and the gallery check. Restoring a series brings back its photo selection.

## Updates from GitHub

Starting with **1.17.1**, the active plugin checks the latest stable SmartBeaver release during regular WordPress update checks. This works on single-site installations with PHP OpenSSL and access to GitHub. If you have 1.17.0 or earlier, upload the new release ZIP once through **Plugins → Add New Plugin → Upload Plugin** and replace the installed version. Keep the folder name `smartbeaver`.

1. Open **SmartBeaver → System → Updates**. On a new installation, **GitHub** is already selected. Existing custom sources stay in place. Use **Check GitHub now** to check the connection.
2. Open **Plugins → Installed Plugins**. Choose **Enable auto-updates** next to SmartBeaver to allow automatic installation. Leave it off to review updates before installing them.
3. To stop GitHub checks, use **System → Updates → Other sources or disable update checks**. Turning off automatic installation in WordPress alone still lets you see updates.

The checker requests [a signed manifest](https://github.com/herrMartin/smartbeaver/releases/latest/download/smartbeaver-manifest.json) from GitHub. It downloads the versioned ZIP only during installation and checks its SHA-256 digest against the signed value. GitHub and its download hosts receive the server’s network request. No photos, settings, site address or GitHub token are included by the updater.

**For maintainers.** Each stable `vX.Y.Z` release must attach the matching `smartbeaver-X.Y.Z.zip` and `smartbeaver-manifest.json` together. The manifest contains the slug, version, SHA-256 digest and signature of the release. Automatic GitHub source archives are not installation packages.

## Move between crops

In **Galleries & order**, choose **More → Crop**. Use **←** and **→** to save changes to the focal point and names and move through the selected photos in gallery order. When a slider has focus, the arrow keys adjust that slider. **Add to homepage** saves that one addition immediately. Gallery reordering and other selections keep their own save controls.

## Optional integrations

**Umami.** See the [Umami setup guide](SETTINGS-SCREENSHOTS.md#set-up-umami) for the script URL, website ID and when to leave the optional server URL blank.

**GeneratePress.** SmartBeaver uses your theme’s fonts by default. You can upload a static WOFF2 file or install a font from the catalogue. When you import a Google font, your server downloads files from `fonts.gstatic.com` and serves them locally. If [GeneratePress](https://generatepress.com/) dynamic typography is available, you can opt into site-wide synchronization under **Design → Fonts**. New installations start with sync off.

**GenerateBlocks.** SmartBeaver can also find photos in GenerateBlocks image and media blocks when linking portfolio photos to posts. The contact forms tab appears when the Forms module in [GenerateBlocks Pro](https://generateblocks.com/) is available. To embed a form there, publish the form and a privacy page. Check recipients and test delivery before sharing the page.

## Contributing

[Open an issue](https://github.com/herrMartin/smartbeaver/issues) with your SmartBeaver, WordPress and PHP versions, the steps to reproduce the problem and what you expected to see. For layout issues, include the browser, viewport size and selected layout. Remove private details from screenshots.

For development, clone the repository into `wp-content/plugins/smartbeaver` on a local WordPress site. The plugin loads its PHP, CSS and JavaScript directly. No build step is required. Test changes with a mix of portrait and landscape photographs, then check the editor preview and the public page.

## License and credits

SmartBeaver is free software under the [GNU General Public License, version 2 or later](LICENSE) (`GPL-2.0-or-later`). You may redistribute and modify it under those terms. It comes without warranty.

The project includes the [SmartBeaver logo](smartbeaver-logo.png), a [landscape preview](preview-landscape.svg) and the [layout illustrations](gallery-layouts.svg).

The [font catalogue](google-fonts.json) is derived from the [WordPress Google Fonts collection](https://s.w.org/images/fonts/wp-7.2/collections/google-fonts-with-preview.json). The plugin ZIP contains no font binaries. Imported fonts retain their own licenses. See the [SIL Open Font License for Lexend Deca](Lexend-Deca-OFL.txt).
