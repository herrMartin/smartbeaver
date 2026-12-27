[![SmartBeaver · Photography portfolios for WordPress. Six photos switch between a clean grid and a light table.](assets/smartbeaver-intro.webp)](https://mpp-service.de/smartbeaver/#english)

# SmartBeaver for WordPress

Build a portfolio from a folder of photographs, add a gallery to a story or find out why images are missing from older posts. SmartBeaver works with your WordPress Media Library and your current theme. You can use its health check even if you never build a portfolio.

**[Download the plugin](https://github.com/herrMartin/smartbeaver/releases/latest)** · [Install](#install) · [See the six layouts](#choose-how-to-show-your-work) · [Deutsche Anleitung](Anleitung.md) · [Changelog](CHANGELOG.md)

## New in 2.3.12

Open **Old image sizes** to check the Media Library without running the site health check. Select sizes by name and review the number of copies and their disk usage. **Move to quarantine** keeps backups until you remove them manually. **Delete now** requires a separate confirmation and cannot be undone. Back up your files and database first. External links and dynamic theme use can escape detection.

## New in 2.3.11

Fix a fatal error when saving or rendering posts with remapped image URLs in the block editor, REST API and frontend.

## New in 2.3.10

Gallery assignments and saved choices are copied without removing legacy records. If an earlier installation cannot be identified, confirm the import only for your own SmartBeaver settings. New installations start without SVG upload permission, extra sizes for regular uploads or global lazy-loading changes. Click-to-play uses a local title card.

When converting existing attachments, the editor and WebP tool use a new public version. Older files remain available at their former addresses and consume storage. Download your backups before removing an installation. The direct release includes the signed updater. The WordPress.org build is distributed separately without that updater.

## New in 2.3.9

**Mixed image formats.** If FlyingPress converts the full-size original to AVIF while WordPress still uses a scaled PNG, SmartBeaver now identifies the main file correctly and keeps the separate original accessible. A change to the format label alone no longer interrupts a verified crop.

**Keep editing while an image optimizer is active.** SmartBeaver requests a 15-minute exclusion for the individual image in FlyingPress queues, Imagify uploads and bulk optimization, EWWW file processing, and automatic uploads in Smush and ShortPixel. Site-wide plugin settings stay intact. Other optimizers still benefit from file checks. Exclusions cannot cancel jobs already running.

If a JPEG or PNG becomes WebP or AVIF while you edit, SmartBeaver checks the attachment again. It resumes only when it can verify a retained source, dimensions, edit history and matching image content. A resumed operation keeps the earlier files. If the requested format already exists and no crop is needed, SmartBeaver reuses it. If the match is uncertain, reopen the editor to review the current image.

**Fix an outdated file type.** Opening Crop & convert can correct an old JPEG or PNG label on a verified WebP or AVIF attachment. The website check can also fix these entries across the library when you opt into automatic image repairs. The undo history records the change. The original image name and link in Edit Media now update as soon as you save.

## Crop and convert

**Crop and convert directly in Edit Media.** In the WordPress Media Library open an image, choose **Edit more details → Crop & convert**, then drag a free selection, pick a ratio or enter exact pixels. Move with arrow keys, use Shift for ten-pixel steps and check the preview. Keep the current format to crop with WordPress restore history. Choose WebP or AVIF on supported servers to replace the saved file, with or without a crop.

WordPress keeps the attachment ID, caption and alt text. SmartBeaver generates the applicable WordPress and SmartBeaver sizes and checks them before switching the attachment. **Confirming a format change keeps previous public files** and uses a separate active copy. Keep an offline copy if you need one. Local content links are remapped while SmartBeaver is active. Check static links and CDN caches separately.

The WebP converter and health check also support static PNGs. Animated PNGs are skipped. The editor checks transparency on a sample grid before replacement. The health check keeps its backup and file-size safeguards.

**Keep your theme’s privacy link.** SmartBeaver now adds its fixed Privacy link only to portfolio pages by default. In **Setup → Legal links**, choose **Off** to hide it everywhere or **Across the entire website** to show it on theme pages too. The WordPress privacy page and form links stay in place.

**Reconnect orphaned image sizes.** A post may still show the full photo while its thumbnail files have lost their WordPress links. Open **Improve website → Entire site** to see how many existing files SmartBeaver can reuse and how many previews it can create. Enable automatic repair for this check or review the suggestions first. [How image recovery works](#recover-image-sizes)

## Lightboxes and page caches

**Check what a visitor actually sees.** A lightbox can work while you’re signed in and fail on the cached page your readers get. The health check now opens each detected folder lightbox without your WordPress login. It tests the first click and keyboard navigation and gives you a result for each page.

**Refresh affected pages after updates.** On the next WordPress request, SmartBeaver asks supported cache plugins to clear the public gallery and portfolio pages it finds. It works through larger sites in batches. Redis and CDN zones stay untouched. [How to run the guest test](#test-lightboxes-as-a-guest)

## What would you like to do?

| Who you are | A good first project |
| --- | --- |
| Photographer or studio | [Import a shoot](#import-and-review-a-shoot), arrange the selects on a light table and publish a series. Let visitors switch between two layouts on a phone. |
| Artist, illustrator or designer | Hang a virtual exhibition or pair a sketch with the finished piece. [Set a focal point](#one-focal-point-seven-crops) to keep the subject in view across seven crops. |
| Editor, blogger or publisher | Drop a gallery into a WordPress post. [Migrate existing FileBird galleries](#move-galleries-out-of-filebird) while preserving the order, captions and links in each story. |
| Site owner with years of uploads | [Check your library](#check-an-existing-site) for missing files, duplicate images and oversized previews. Start with one page or scan the entire site. |
| Agency or WordPress maintainer | Review storage use, image delivery and cache conflicts. Test gallery navigation without signing out of the dashboard. |

## Choose your Studio view

Setting up a site for the first time? **Basic setup** walks you through the homepage, photos, contact links and preview. **Advanced setup** covers design, image sizes, services and optional [MCP connections](#mcp-connections).

For day-to-day work, switch views at any time.

- **Simple** gives you shortcuts to common tasks. Start with the [sample portfolio](#start-with-a-sample-portfolio), arrange photos, choose a layout or open **Improve website**.
- **All settings** lets you fine-tune mobile layouts, image sizes, WebP conversion, lazy loading, fonts and cache rules. Each user can choose a view independently.

[Explore the live demo](https://mpp-service.de/smartbeaver/#english) · [Browse Studio screenshots](SETTINGS-SCREENSHOTS.md) · [Compare JPEG and WebP on 120 photos](PERFORMANCE.md#jpeg-vs-webp-on-twenty-twenty-five) · [Report a bug](https://github.com/herrMartin/smartbeaver/issues)

## Check an existing site

Open **Improve website** in Simple view and choose how much to check.

| Scope | When to use it |
| --- | --- |
| **Images or individual pages** | Check a slow post, a series or selected photos. Review suggested mobile previews, image dimensions and WebP savings. Resume in the same browser. |
| **Entire site** | Check media records, upload folders and references across posts. Review missing originals, damaged thumbnails, identical files and possible visual matches separately. WordPress saves progress so a long scan can continue between visits. |

Back up your database and uploads before applying repairs. SmartBeaver can rebuild eligible previews, correct dimensions and retry some failed conversions with shorter filenames. It leaves uncertain matches for review. The scan does not delete originals. Moving eligible older copies into quarantine requires your approval and private storage.

SmartBeaver can also give an empty internal link, linked image or button an accessible name from the public destination title. Existing labels and saved content stay intact. You can switch this off under **Names for links and buttons**.

### Recover image sizes

1. Back up your database and uploads. Choose **Improve website → Entire site**. For automatic repair, select the option to correct file types, reconnect sizes and add missing previews before starting. This choice applies to one run, including any background work.
2. Leave the option off to review **Suggested repairs** first. Apply one repair or choose **Apply selection**. Check the counts for existing and new previews. Errors on one attachment do not stop the rest of the scan.
3. Use **Undo repairs and restore quarantined sizes** to restore the previous metadata. A later edit or changed file can block undo. Newly created files remain on disk and can be reused on the next scan.

SmartBeaver checks local JPEG, static PNG and WebP files against WordPress sizes, expected crops, file ownership and the actual image content. It needs GD support for the format and sufficient memory. A visual match alone is insufficient. Conflicting matches, unsupported edits and ambiguous records stay available for manual review. New previews use separate filenames. The previous size map is saved in the database and checked again before and after the change.

### Test lightboxes as a guest

1. Choose **Improve website → Entire site**. Leave **Test lightboxes as a guest** selected and click **Check website** or **Check again**.
2. Keep the tab open. SmartBeaver loads each public page twice per gallery, including embedded services. It simulates a click on one visit and keyboard activation on the other. It checks script versions, the first two photos when available, arrow keys, Tab, Escape and focus after closing.
3. Review each result. A warning can identify an outdated script, a missing gallery, a photo that failed to load or a keyboard problem. Use **Check as guest** to repeat the test without running the site scan again.

This test covers detected SmartBeaver folder lightboxes, including migrated FileBird galleries. It requires HTTPS, the same origin for the dashboard and public pages, and a browser that supports [credentialless frames](https://developer.mozilla.org/en-US/docs/Web/HTTP/Guides/IFrame_credentialless). If a page blocks embedding, open it in a private window to check it manually.

<details>
<summary>Which cache plugins work with SmartBeaver?</summary>

**Automatic refresh after a version change** targets saved folder galleries, SmartBeaver blocks and assigned portfolio pages on single sites. It uses individual URL controls in Powered Cache, WP Super Cache, WP-Optimize, WP Rocket, LiteSpeed Cache and Cache Enabler when available. Only Powered Cache supports the assigned front page in this workflow. The report lists skipped pages and unconfirmed requests.

**Lightbox script exclusions** prevent optimizers from delaying or combining scripts needed on the first click. SmartBeaver supplies runtime exclusions to Powered Cache, LiteSpeed Cache, SiteGround Speed Optimizer and WP Rocket. On single sites it can also save missing rules in Powered Cache, LiteSpeed Cache, SiteGround Speed Optimizer and WP-Optimize. You can opt into automatic saving for future checks.

</details>

### Move galleries out of FileBird

Keep FileBird active and open **Tools → SmartBeaver · Migration → Check galleries**. Preview the results and confirm one post or all ready posts. SmartBeaver backs up the original content, keeps each supported gallery in place and leaves uncertain cases for review. Galleries linked to media files can use the bundled PhotoSwipe lightbox.

Each migrated gallery becomes a fixed image list in a WordPress HTML block. Later folder edits do not sync. Check remaining dependencies and review the public pages before disabling FileBird. Installing SmartBeaver alone leaves your posts unchanged.

## What SmartBeaver can replace

SmartBeaver handles these tasks in WordPress for a photography portfolio. Select a feature to see its Studio controls.

| Typical plugin | Built into SmartBeaver |
| --- | --- |
| [Portfolio galleries](https://mpp-service.de/settings/#en-shot-galleries) | Arrange photos in series and show them in a grid, in pairs or in four other layouts. |
| [Lightbox](https://mpp-service.de/settings/#en-shot-gallery-layouts) | Open photos full screen and move through the series with a swipe or the arrow keys. |
| [WebP converter](https://mpp-service.de/settings/#en-shot-import-settings) | Convert eligible JPEG and PNG uploads to WebP automatically on supported servers. |
| [Image resizing and thumbnail regeneration](https://mpp-service.de/settings/#en-shot-image-sizes) | Generate image sizes for phones, tablets and desktops on upload. Rebuild missing previews later. |
| [Focal point and cropping](https://mpp-service.de/smartbeaver/#focus) | Set one focal point and compare the crop in seven aspect ratios. |
| [Batch uploads](https://mpp-service.de/settings/#en-shot-import-results) | Distribute a folder of photos across galleries and review the assignments before saving. |
| [Menu icons and submenus](https://mpp-service.de/settings/#en-shot-navigation-menu) | Reorder menu branches and display icons or your own images with or without text. |
| [Local fonts](https://mpp-service.de/settings/#en-shot-fonts) | Upload static WOFF2 fonts and adjust type sizes for small and large screens. |
| [Social profile links](https://mpp-service.de/settings/#en-shot-social-media) | Link your profiles and prepare a post with a photo, text and link as an administrator. |
| [Simple contact form](https://mpp-service.de/settings/#en-shot-spam-protection) | Collect an email address and a message on the contact page. A hidden field helps filter bots. |
| [Post type switching](https://mpp-service.de/settings/#en-shot-convert) | Preview a switch between a page and a post while keeping the gallery attached. |

**What still needs a service or plugin?** SmartBeaver handles analytics scripts and visitor consent for Umami, Matomo and Google Analytics 4. The provider supplies the reports. Optional Cloudflare Turnstile protection requires your own keys. Page caching still needs a plugin such as WP Super Cache or a host-level cache.

**Clearing caches.** Choose **Optimization → Cache & media library** to review the detected services. A confirmed purge calls connected Redis Object Cache first, supported cache plugins next and the official bunny.net plugin last. Only confirm a whole Redis database flush if it contains cache data for this installation alone. Shared Redis requires a unique prefix and selective flushing. A Bunny purge affects the entire verified zone. Check the site as a visitor after the requests finish.

**SVG defaults.** New installations do not grant SVG upload permission. Administrators may enable sanitized static SVGs up to 512 KiB by default. Media previews are enabled by default. Existing preferences and network restrictions are respected.

Before deactivating a plugin, check whether other pages still use its blocks, forms or shortcodes.

## 120 photos on Twenty Twenty-Five

**68.4% less image data with Clean Up on desktop.** The same 120 photos loaded at once took **6.33 MB instead of 20.04 MB** in our comparison with the standard WordPress JPEG gallery. SmartBeaver converted the JPEG uploads to WebP and supplied responsive sizes without an extra optimizer.

[![Desktop — 20.04 MB in the WordPress JPEG gallery, 7.80 MB with SmartBeaver WebP in the same block, 6.33 MB in Clean Up. Phone width — 10.46 MB in the WordPress JPEG gallery, 5.52 MB with SmartBeaver WebP in the same block, 5.52 MB in Clean Up.](assets/benchmarks/2.1.12-all.svg)](PERFORMANCE.md#jpeg-vs-webp-on-twenty-twenty-five)

Keeping the WordPress Gallery block and using SmartBeaver’s WebP files saved **61.1%** on desktop. Both WebP galleries saved **47.3%** at phone width. [See the normal first visit, test setup and raw results](PERFORMANCE.md#what-happens-on-a-normal-visit).

[Masonry after switching layouts · 120 photos, 120 image responses](PERFORMANCE.md#how-masonry-handles-a-layout-change)

## One focal point, seven crops

Move the circle onto the flower you want to keep in view. Watch the portrait and landscape previews change together. The original photograph stays intact.

[![A focal point moves between two flowers as all seven crop previews update together](assets/settings/focus-formats.gif)](https://raw.githubusercontent.com/herrMartin/smartbeaver/main/assets/social/SmartBeaver-Fokus-4x5-EN.mp4)

[Try it on a photo](https://mpp-service.de/smartbeaver/#focus) · [Play the video](#set-a-focal-point-for-cropping) · [Clips for sharing](assets/social/) · [Open the Studio screenshot](assets/settings/crop-formats.jpg)

## See SmartBeaver in action

See how the same photographs look on the homepage, in a series and on a phone. [Open the live portfolio](https://mpp-service.de/).

### Clean Up on the homepage

![The SmartBeaver homepage showing a flush masonry layout with photographs of different heights. The second layout is available from the switch at the bottom.](assets/screenshot-1.jpg)

Clean Up can show photographs in their original proportions in a gapless masonry layout. In Studio, you can also choose a grid and set Clean up to scroll down or to the right.

### Staggered light table

![The desktop layout preview showing photographs in two staggered rows, with controls for size, spacing and tilt.](assets/screenshot-2.jpg)

The staggered light table arranges photos like prints laid out in offset rows. Use **Try layout** to adjust photo size, spacing and tilt in the preview.

### Full-screen series viewer

![A black-and-white photograph in the full-screen series viewer, with navigation arrows and a photo counter.](assets/screenshot-3.jpg)

Open a photograph to browse it full-screen. With series looping enabled by default, the arrows continue into the adjacent public series in the portfolio menu and wrap between the first and last series.

### Choose the opening layout

![Gallery layout settings showing six layout choices, primary and secondary layout selectors, and Clean up settings for scroll direction, arrangement and aspect ratio.](assets/screenshot-4.jpg)

Under **Design → Gallery layouts → Fullscreen**, choose a primary layout for the homepage and an optional secondary layout. Swap the two to change the opening view. Choose **No second layout** to hide the switch. Set the homepage aspect ratio to the original proportions, an automatic match, or a specific enabled format.

### Organize galleries and homepage photos

![The gallery sidebar with search, selected homepage photos and controls for sorting multiple images.](assets/screenshot-5.jpg)

In **Portfolio → Galleries & order**, search galleries and photos, browse 48 photos at a time or show all, and drag photos into order. Select several to reorder, copy or move together. Use **Undo** to reverse the last action. Choose which photos also appear on the homepage with the **Homepage** button on each image.

### Set a focal point for cropping

https://github.com/user-attachments/assets/62024077-7a19-4206-82b7-a8c44bb042ce

[Try the interactive crop demo](https://mpp-service.de/smartbeaver/#focus) · [See the Studio controls](assets/screenshot-6.jpg) · [Download MP4](https://raw.githubusercontent.com/herrMartin/smartbeaver/main/assets/social/SmartBeaver-Fokus-4x5-EN.mp4)

Drag the focus point onto the subject and compare how the photo appears in each layout and aspect ratio. SmartBeaver preserves the original image, including in the full-screen viewer.

### Prepare a social post from a gallery photo

Sign in as a WordPress administrator and choose **More → Share** on a photo on the public-facing homepage or a series page. The preview uses the site's colors and shows the selected photo. Choose the photo or a published gallery as the link destination, edit the suggested text, and copy it or open one of the networks configured under **Website → Social media profiles**. The browser can save the image for manual upload.

**More → Crop** opens the same photo in Studio, where you can edit the focal point, model name and series name. The More menu is available only in the administrator's signed-in view.

### Preview the mobile layout

![The phone view in the Studio preview showing an overlapping light table and separate mobile layout controls.](assets/screenshot-7.jpg)

Switch between desktop, tablet and phone in the live preview. Try mobile settings there before applying them to the form and saving.

The screenshots use the [bundled CC0 starter photographs](https://github.com/herrMartin/smartbeaver/blob/main/CREDITS.md). The screenshots show the English Studio interface.

## Choose how to show your work

[Clean Up](https://mpp-service.de/?sb_layout=clean) · [Light table](https://mpp-service.de/?sb_layout=table) · [Staggered rows](https://mpp-service.de/?sb_layout=offset) · [Clothesline](https://mpp-service.de/?sb_layout=line) · [Exhibition](https://mpp-service.de/?sb_layout=exhibition) · [Picture pairs](https://mpp-service.de/?sb_layout=pairs)

![Picture pairs showing a monochrome swimmer alongside a red flower](assets/layout-pairs.jpg)


| Where | What you can do |
| --- | --- |
| **Homepage** | Choose from six full-screen layouts. Arrange prints on the free or staggered light table, use Clean Up for a grid or masonry, hang them on a clothesline, frame them in Exhibition or show two photographs together in Picture pairs. |
| **Series** | Preserve each image’s proportions with Masonry or use square crops in Grid. Set the column count for each screen size and override it for individual series. Enable full-screen layouts for a series to choose one of the six views or let visitors switch between two. |
| **Phones and portrait tablets** | Set the density of each vertical light table separately. If you enable a second view, visitors can switch between the two layouts. |
| **Full screen** | Use the mouse wheel, swipe left or right, or use the arrow keys to browse. Show optional series and model names. Set a focal point for cropped previews while keeping the full photograph intact. |

Create, name and reorder homepage picture pairs under **Portfolio → Galleries & order**. Preview the pairs and adjust their spacing and size in **Gallery layouts**. In full-screen series, Picture pairs groups adjacent photos and keeps the final photo visible if the series has an odd number.

![Three named homepage pairs with controls for changing sides and moving each pair](assets/settings/picture-pairs.jpg)

Use **SmartBeaver · Fullscreen layout** in the WordPress editor to add any of the six layouts to a page or post. Use the homepage selection or choose photos for that block. The homepage gallery block also offers a primary and optional secondary layout.

On the homepage, open a photo and click it again to visit its series. SmartBeaver looks for a public series in menu order, then for the most recent public post that uses the same media ID. A link beside the counter shows when a destination is available.

**System → Convert** previews the change between a page and a post before you apply it. The ID, content, status, photographs and linked classic menu items stay with the item. Check custom links, block navigation, templates and the final permalink afterwards. Published posts can appear in the blog and feed. Back up your site before changing published content.

## Install

You need **WordPress 7.1 or later**, **PHP 8.0 or later** and permission to install plugins. SmartBeaver works with block and classic themes. No page builder or companion plugin is required. Only pages and posts you assign use the portfolio template. Your theme still supplies global styles and handles the rest of the site.

1. Download the attached **`smartbeaver-<version>.zip`** from [Releases](https://github.com/herrMartin/smartbeaver/releases/latest). GitHub also lists automatic source archives. Use the plugin ZIP so WordPress installs it in the `smartbeaver` folder.
2. In WordPress, go to **Plugins → Add New Plugin → Upload Plugin**. Select the ZIP, install it and activate SmartBeaver.
3. Click the beaver icon in the top WordPress toolbar or open **SmartBeaver** in the dashboard sidebar. Studio follows your WordPress profile language by default. Choose **English** under **Studio** to follow the steps below. Use **Website** to choose German or English for visitors or follow the WordPress site language. Your page content stays in its original language.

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
3. **Try a layout.** Open **Design → Gallery layouts → Fullscreen**. Choose **Light table · Free** and use **Try layout**. Compare the desktop, tablet and phone views before copying the settings back and saving.
4. **Add a series.** In **Portfolio → Series**, create a draft WordPress post. Existing series keep their page or post type. Add photographs to the series and choose which ones also appear on the homepage. Preview the page, publish it when ready and check its placement under **Website → Navigation**.
5. **Go live.** Publish the portfolio page when you are ready. To make it your site’s front page, select it as the static homepage under **Settings → Reading** in WordPress.

> [!TIP]
> Place the SmartBeaver Homepage Gallery or Series Gallery block anywhere among your normal Gutenberg text and image blocks. An older homepage that still displays its gallery automatically can use the Homepage Gallery block to choose its position. Save the page to keep that block position.

## Import and review a shoot

When you upload photos through the SmartBeaver importer, SmartBeaver automatically converts eligible JPEG and PNG files to WebP. WordPress generates the configured image sizes for phones, tablets and desktops. Smaller downloads can help galleries load faster. No extra image optimization plugin is needed.

The sizes created depend on the resolution of the original and your settings under **Optimization → Image sizes**. WebP conversion requires server support. If conversion cannot be completed safely, the file keeps its original format. Selecting existing photos from the Media Library does not convert them again. Keep your own originals. After a successful conversion, the WebP file can replace the uploaded JPEG or PNG on the server.

Under **Portfolio → Import images**, select files, a folder or items already in the Media Library. Review the selection and distribute photos across galleries before saving. Create a draft series from the import when you need a new destination. The importer shows file sizes before and after conversion. For benchmarks and optimization settings, see [PERFORMANCE.md](PERFORMANCE.md).

![Selecting photos and assigning them to a destination gallery](assets/settings/import-results.jpg)

## MCP connections

Open **System → MCP connection** in SmartBeaver or the **Advanced setup** assistant. Choose read-only access or explicitly enable changes to supported portfolio, design, social and image-size settings. Use a separate WordPress account with the **SmartBeaver MCP** role. SmartBeaver MCP requires WordPress 7.1 or later and HTTPS.

Install the official [MCP Adapter](https://wordpress.org/plugins/mcp-adapter/). Clients that support WordPress application passwords can use the dedicated URL shown in SmartBeaver. For ChatGPT and Claude browser connectors, set up OAuth using [Enable Abilities for MCP](https://wordpress.org/plugins/enable-abilities-for-mcp/) and use its connection URL. Use only the dedicated account when authorizing it. SmartBeaver records the account, tool name and time of successful changes. To stop access, set the connection to **Off** and revoke the session in your authorization provider or the account’s application password settings.

To line up a series with your navigation, select its gallery block, enable **Align single-column gallery with menu** in the block settings and save.

## Footer and contact

Under **Setup → Legal links**, select a page for your legal notice (*Impressum*) or create a draft. Assign the privacy policy under **WordPress → Privacy**. Use **Fixed privacy link at the bottom** to choose where SmartBeaver displays its own link. Only published pages without a password are eligible. After an update, check any pages where you relied on the extra link. For a contact page, use the WordPress editor and optionally add a public email link in **Setup**.

## Edit the navigation

1. Open **Website → Navigation**. Choose an existing menu or select **New menu**. Choose **WordPress menu** for a SmartBeaver or theme menu location, or **Block navigation** for a Navigation block in the Site Editor.
2. Select **Add item → Group** and name it *Portfolio*. Select **Add child** beside *Portfolio*, search for a page or post and select the result. Add another child for each series. Use **Link** to enter a web address instead.
3. Drag an entire branch before, after or under another item. To place it precisely, select the item and use **Parent** or the arrow buttons. With its row focused, **Alt + Up/Down** reorders siblings and **Alt + Left/Right** changes the level. **Preview** shows the draft structure. **Undo** reverses an edit before saving.
4. Choose **Save menu** to apply the changes. Open the native WordPress editor for advanced link fields and protected blocks. A new menu label belongs to the menu item. Removing a parent promotes its children one level. A block navigation menu updates wherever WordPress references it.

Under **Menu locations**, the SmartBeaver main menu replaces the default navigation and the additional menu appends links. If the main location is empty, choose **Main menu · Default list** and then **Save as main menu** to make its links into a native WordPress menu. Removing the assignment restores the default navigation.

Add a built-in icon or Media Library image to a menu item. Show it alongside text or on its own and set its size. You can upload a custom icon or import an ICO file as PNG. Transparent menus can adjust text contrast per item. Round submenu corners or join the submenu surface to the main menu.

Keep a descriptive label even for an icon-only item. Use **Upload your own icon** to select an image from the Media Library, or **Import ICO** to convert the largest readable variant up to 256 px into a PNG. Set the display size from 12 to 64 px and choose **Save menu**.

![Menu hierarchy and built-in icons beside the upload and ICO import controls](assets/settings/navigation-menu.jpg)

## Before changing an existing site

- **Saving.** Switching tabs saves many settings. Saved changes appear immediately on published pages. Use **Try layout** to experiment. Creating or publishing a series and saving a focal point are separate actions.
- **Homepage width.** The gallery spans the browser window. The maximum site width still applies to inner pages, the header and the controls. The Free Light Table scrolls continuously.
- **Visibility.** Hiding a parent hides its descendants in SmartBeaver. If you enabled the draft rule, changing assignments or removing links can move content to draft. Adding a link will never publish a draft.
- **Default navigation.** Review the linked page and menu items before saving a rename. SmartBeaver can also update a matching heading. The permalink stays the same.
- **Media.** Removing a photo from a gallery keeps it in the Media Library. The tools under **Optimization → Cache & media library** can replace or delete files. Back up your uploads and database before using them.

- **JPEG and PNG backups.** WebP conversion processes up to three photos per request. Stop takes effect after the current batch. Download the ZIP before deleting a backup if you want to keep the original files. Confirming deletion removes only that set of private copies from the server.
- **Color-managed WebP.** SmartBeaver converts tagged RGB and CMYK JPEGs to sRGB when the server supports ICC conversion through Imagick. With GD, it carries compatible RGB profiles into the WebP. CMYK files without a usable source profile or available color conversion remain JPEGs.
- **Trash.** Pages and posts in the WordPress Trash are hidden from Studio and the gallery check. Restoring a series brings back its photo selection.

## Updates from GitHub

Starting with **1.17.1**, the active plugin checks the latest stable SmartBeaver release during regular WordPress update checks. This works on single-site installations with PHP OpenSSL and access to GitHub. If you have 1.17.0 or earlier, upload the new release ZIP once through **Plugins → Add New Plugin → Upload Plugin** and replace the installed version. Keep the folder name `smartbeaver`.

1. Open **SmartBeaver → System → Updates**. On a new installation, **GitHub** is already selected. Existing custom sources stay in place. Use **Check GitHub now** to check the connection.
2. Open **Plugins → Installed Plugins**. Choose **Enable auto-updates** next to SmartBeaver to allow automatic installation. Leave it off to review updates before installing them.
3. To stop GitHub checks, use **System → Updates → Other sources or disable update checks**. Turning off automatic installation in WordPress alone still lets you see updates.

The checker requests [a signed manifest](https://github.com/herrMartin/smartbeaver/releases/latest/download/smartbeaver-manifest.json) from GitHub. It downloads the versioned ZIP only during installation and checks its SHA-256 digest against the signed value. GitHub and its download hosts receive the server’s network request. No photos, settings, site address or GitHub token are included by the updater.

### Install an earlier version

**System → Updates → Last 10 stable releases** shows the version numbers and links to their release notes. Choose **Refresh list from GitHub** for the current list. An offline list can be older.

1. Back up your website files and database. An older plugin may lack the menu editor or version picker.
2. Choose **Install** beside the required version. Check the installed and target versions in the confirmation dialog.
3. Select **I have a current backup** and then **Install now**. SmartBeaver verifies the selected release’s signed manifest and the ZIP checksum before WordPress replaces the plugin files. The studio reloads after installation.

Manual installation needs a single-site administrator with plugin installation and update permissions, PHP OpenSSL and writable plugin files. Your update source and automatic-update preference still apply. If automatic updates are enabled, WordPress may upgrade the plugin again.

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

Migrated lightboxes use local PhotoSwipe 5.4.4. See credits.txt for source and build steps. Media conversions now retain previous public files and create a separate active version.

SmartBeaver is free software under the [GNU General Public License, version 2 or later](LICENSE) (`GPL-2.0-or-later`). You may redistribute and modify it under those terms. It comes without warranty.

For each release, use the plugin header version in the local CSS and JavaScript filenames, including the minified variants. For example, `health.2.3.10.css` and `studio.2.3.10.min.js` correspond to version 2.3.10. From a clean checkout, run pwsh -File tools/package.ps1 -Destination /path/to/smartbeaver-2.3.10.zip with an absolute output path. Publish this ZIP together with its signed manifest. Use the -WordPressOrg switch to build the separate directory package from the checked-in templates in tools/wordpress-org without the independent updater or legacy asset copies.

The project includes the [SmartBeaver logo](smartbeaver-logo.png), a [landscape preview](preview-landscape.svg) and the [layout illustrations](gallery-layouts.svg).

The [font catalogue](google-fonts.json) is derived from the [WordPress Google Fonts collection](https://s.w.org/images/fonts/wp-7.2/collections/google-fonts-with-preview.json). The plugin ZIP contains no font binaries. Imported fonts retain their own licenses. See the [SIL Open Font License for Lexend Deca](Lexend-Deca-OFL.txt).
