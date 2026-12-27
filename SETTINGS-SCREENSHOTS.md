# SmartBeaver 2.1.10 in pictures

Follow a shoot from import to publication. These screenshots use the English interface and [sample photographs](CREDITS.md). Open an image to see the controls at their original size.

[Getting started](#getting-started) · [Photos and series](#photos-and-series) · [Design and cropping](#design-and-cropping) · [Website and navigation](#website-and-navigation) · [Tracking](#set-up-umami) · [Optimization](#optimization) · [System](#system)

## Getting started

### Your portfolio at a glance

Jump from the WordPress dashboard to your photos, drafts or gallery check.

![Your portfolio at a glance in SmartBeaver Studio](assets/settings/dashboard.jpg)

### Setup

Check which page opens your portfolio and which pages still need to be assigned.

![Setup in SmartBeaver Studio](assets/settings/setup.jpg)

## Photos and series

### Import images

Drop files here, select a folder or reuse photos from the Media Library.

When you upload photos, SmartBeaver automatically converts eligible JPEG and PNG files to WebP. WordPress generates the configured image sizes for phones, tablets and desktops. Smaller downloads can help galleries load faster. No extra image optimization plugin is needed. WebP conversion requires server support. If conversion cannot be completed safely, the file keeps its original format. Selecting existing photos from the Media Library does not convert them again.

![Import images in SmartBeaver Studio](assets/settings/import-settings.jpg)

### Assign photos

Select a group of photos and choose a destination. Repeat for the next group.

![Assign photos in SmartBeaver Studio](assets/settings/import-results.jpg)

### Review assignments

Check the photo count and publication status for each destination before saving.

![Review assignments in SmartBeaver Studio](assets/settings/import-review.jpg)

### Galleries & order

Find a series in the sidebar. Select several photos to reorder, copy or move them together.

![Galleries & order in SmartBeaver Studio](assets/settings/galleries.jpg)

### Full screen for each series

Enable full screen on the series card. Choose “No second layout” to hide the switch.

![Full screen for each series in SmartBeaver Studio](assets/settings/series.jpg)

### Make picture pairs

Pick the left and right photos, name the pair and move it into position on the homepage.

![Make picture pairs in SmartBeaver Studio](assets/settings/picture-pairs.jpg)

## Design and cropping

### Homepage layouts

Choose from six views. The primary layout opens first. A second view is optional.

![Homepage layouts in SmartBeaver Studio](assets/settings/gallery-layouts.jpg)

### Background and transitions

Compare how easy the controls are to read over a photo. Tune transitions for pages, full-screen photos and Studio separately.

![Background and transitions in SmartBeaver Studio](assets/settings/background-transitions.jpg)

### Compare seven aspect ratios

Move the focal point to your subject. All seven previews show the new crop.

![A focal point moves between two flowers as all seven crop previews update together](assets/settings/focus-formats.gif)

[Try it yourself](https://mpp-service.de/smartbeaver/#focus) · [See the full Studio screenshot](assets/settings/crop-formats.jpg) · [Download the short video](https://raw.githubusercontent.com/herrMartin/smartbeaver/main/assets/social/SmartBeaver-Fokus-4x5-EN.mp4)

### Desktop

Check wide crops while preserving the original photo.

![Desktop in SmartBeaver Studio](assets/settings/crop-desktop.jpg)

### iPad

Switch to the tablet preview to check how the photo is framed.

![iPad in SmartBeaver Studio](assets/settings/crop-tablet.jpg)

### Phone

Check that the subject stays in view on a narrow portrait screen.

![Phone in SmartBeaver Studio](assets/settings/crop-phone.jpg)

### Fonts

Compare the sample text for the menu, headings and captions.

![Fonts in SmartBeaver Studio](assets/settings/fonts.jpg)

### Design library

Save the current design under a name before trying variations.

![Design library in SmartBeaver Studio](assets/settings/design-library.jpg)

## Website and navigation

### Menu structure and custom icons

Rearrange branches of the menu. Choose an icon, upload an image or import an ICO file as a PNG.

![Menu structure and custom icons in SmartBeaver Studio](assets/settings/navigation-menu.jpg)

### Menu and submenu

Adjust the corner radius or join the main menu and submenu into a single surface.

![Menu and submenu in SmartBeaver Studio](assets/settings/navigation.jpg)

### Pages and posts

Open a page in the editor or change a series layout right in the overview.

![Pages and posts in SmartBeaver Studio](assets/settings/pages.jpg)

### Social media profiles

Add profile links and choose where they appear.

![Social media profiles in SmartBeaver Studio](assets/settings/social-media.jpg)

### Share preview

As a signed-in administrator, link to the photo or its gallery and edit the suggested text.

![Share preview in SmartBeaver Studio](assets/settings/share-preview.jpg)

### WordPress settings

Review the site title, tagline and site icon in Studio.

![WordPress settings in SmartBeaver Studio](assets/settings/wordpress.jpg)

## Tracking & Anti-Spam

### Analytics

Choose a provider and the pages to measure. The screenshot uses example values.

![Analytics in SmartBeaver Studio](assets/settings/analytics.jpg)

### Set up Umami

In **Tracking & Anti-Spam → Analytics**, choose **Umami**. Open the settings for the website you want to measure in Umami.

| SmartBeaver field | What to enter |
| --- | --- |
| **Website ID / Measurement ID** | Your website’s Umami ID, also shown as `data-website-id` in the tracking code. |
| **HTTPS URL for Umami or Matomo** | The full script URL from `src` in the Umami tracking code, for example `https://stats.example.com/statistik/script.js`. |
| **Umami server URL (optional)** | The HTTPS base URL for data collection when it differs from the script’s base URL. If the endpoint is `https://stats.example.com/statistik/api/send`, enter `https://stats.example.com/statistik`. |

**Leave the server URL blank** when the script URL already points to the right base for data collection. Umami defaults from `https://stats.example.com/statistik/script.js` to `https://stats.example.com/statistik/api/send`. This also works when WordPress runs on a different domain. When a CDN serves the script and your Umami instance receives the data, enter the Umami instance’s base URL in the optional field. [Umami documentation for `data-host-url`](https://docs.umami.is/docs/tracker-configuration#data-host-url)

The provider script starts after a visitor opts in. Visitors can withdraw that choice from the footer. For Matomo, SmartBeaver enables cookie-free tracking. For GA4, it requests denied ad storage and ad personalization and disables Google signals. The selected provider supplies the reports. [Analytics loader](tracking.2.3.9.js) · [Matomo JavaScript tracker](https://developer.matomo.org/guides/tracking-javascript) · [Google consent settings](https://developers.google.com/tag-platform/security/guides/consent)

### Spam protection

Choose which forms should use Cloudflare Turnstile.

![Spam protection in SmartBeaver Studio](assets/settings/spam-protection.jpg)

## Optimization

### Cache and Media Library

Check storage use and compare the WebP preview before converting images.

![Cache and Media Library in SmartBeaver Studio](assets/settings/cache-media.jpg)

### Image sizes

Find photos with missing previews and generate the sizes you need.

![Image sizes in SmartBeaver Studio](assets/settings/image-sizes.jpg)

### Mobile optimization

Review small-screen controls and available preview images.

![Mobile optimization in SmartBeaver Studio](assets/settings/mobile.jpg)

## System

### Gallery check

Check the selected galleries and inspect the findings before making changes.

![Gallery check in SmartBeaver Studio](assets/settings/gallery-check.jpg)

### Convert pages and posts

Find an item and review it before changing its post type.

![Convert pages and posts in SmartBeaver Studio](assets/settings/convert.jpg)

### Version history

Inspect an earlier gallery or design before restoring it.

![Version history in SmartBeaver Studio](assets/settings/history.jpg)

### MCP connection

Review the permissions granted to a connected assistant.

![MCP connection in SmartBeaver Studio](assets/settings/mcp.jpg)

### Change plugin version

Refresh the last ten stable releases. Back up your site before installing an earlier version.

![Change plugin version in SmartBeaver Studio](assets/settings/updates.jpg)

### Support SmartBeaver

Find the project on GitHub or make a voluntary donation.

![Support SmartBeaver in SmartBeaver Studio](assets/settings/support.jpg)
