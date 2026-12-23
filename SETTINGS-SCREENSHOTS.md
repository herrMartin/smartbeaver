# SmartBeaver 2.0.55 settings screenshots

These screenshots use SmartBeaver’s sample photographs in a local WordPress demo. The analytics address and social profile are examples. The Turnstile keys are empty. [Photo credits](CREDITS.md)

[Setup and Portfolio](#setup-and-portfolio) · [Crop tool](#crop-tool) · [Sharing preview](#sharing-preview) · [Design](#design) · [Website](#website) · [Spam protection](#spam-protection) · [Analytics](#analytics) · [Optimization](#optimization) · [System](#system)

## Setup and Portfolio

### Setup

Assign the portfolio homepage and other site pages.

![SmartBeaver Setup with homepage and page assignments](assets/settings/setup.jpg)

### Galleries and order

Choose the photos on the homepage and in each series, set their order, and open the crop or sharing preview from a photo.

![Gallery and homepage photo selections with controls on each thumbnail](assets/settings/galleries.jpg)

### Image import

Set the WebP height, quality, Imagick encoding effort and upload concurrency.

![Image import settings with WebP sliders, encoding effort, parallel upload selection and color profile information](assets/settings/import-settings.jpg)

The results show the before and after file sizes for each photo and the savings for the finished upload batch.

![Two successful imports with individual size comparisons and the combined savings below](assets/settings/import-results.jpg)

### Series

Create a series or open an existing series to edit its photos and content.

![Series manager with galleries from the sample portfolio](assets/settings/series.jpg)

## Crop tool

Move the focal point on the original. The **Formats** tab compares all seven crops using that point.

![Crop editor displaying seven previews labeled 1:1, 4:5, 5:4, 2:3, 3:2, 9:16 and 16:9](assets/settings/crop-formats.jpg)

<details>
<summary>Desktop, iPad and phone previews</summary>

The device tabs show the photo in the gallery layouts configured for each device.

![Crop editor with the Desktop tab active](assets/settings/crop-desktop.jpg)

![Crop editor with the iPad tab active](assets/settings/crop-tablet.jpg)

![Crop editor with the Phone tab active](assets/settings/crop-phone.jpg)

</details>

## Sharing preview

Administrators can open a photo’s sharing preview, choose the photo or a published gallery as the link destination, and edit the post text. The preview can copy the link or text and open the selected network.

![Administrator sharing preview with a botanical photo, gallery destination, Bluesky selected and editable post text](assets/settings/share-preview.jpg)

## Design

### Gallery layouts

![Gallery layouts with opening layout and device options](assets/settings/gallery-layouts.jpg)

### Background and transitions

![Background and transition settings in SmartBeaver Studio](assets/settings/background-transitions.jpg)

### Fonts

![Typography controls for choosing and tuning fonts](assets/settings/fonts.jpg)

### Design library

![SmartBeaver Design library with design previews](assets/settings/design-library.jpg)

## Website

### Navigation

![Navigation settings for menu style, position and the width of inner pages](assets/settings/navigation.jpg)

Under **Website → Navigation → Edit menu**, SmartBeaver opens the WordPress menu editor. Add and nest entries, choose a menu location and save with **Save Menu**. The **SmartBeaver · Main menu** location replaces the default navigation. The **SmartBeaver · Additional menu** location adds links to it.

![The native WordPress menu editor inside SmartBeaver Studio with sample menu entries](assets/settings/navigation-menu.jpg)

### Pages

![Assigned homepage, series and other pages with edit and preview links](assets/settings/pages.jpg)

### Social media profiles

The profile icons and sharing preview are visible to signed-in administrators.

![Social media profiles with administrator visibility and network settings](assets/settings/social-media.jpg)

The Contact forms tab is available with the GenerateBlocks Pro Forms module. Set up SmartBeaver’s built-in contact form under [Spam protection](#spam-protection).

### WordPress settings

![Reading, discussion and related WordPress settings in SmartBeaver Studio](assets/settings/wordpress.jpg)

## Spam protection

**Turnstile loads only when SmartBeaver renders its built-in form on the assigned contact page.** This limits Cloudflare requests to the page that uses the form. SmartBeaver combines optional Turnstile verification with a hidden anti-spam field and a short submission cooldown. GenerateBlocks Pro forms use their own Turnstile settings. [Form implementation](starter-contact.php) · [Turnstile integration](turnstile.php)

SmartBeaver verifies the token on the server before sending mail and checks that Cloudflare returns the expected form action and site hostname. With Cloudflare’s Managed widget, visitors who need an interactive check get a checkbox. [Cloudflare token validation](https://developers.cloudflare.com/turnstile/get-started/server-side-validation/) · [Cloudflare widget modes](https://developers.cloudflare.com/turnstile/concepts/widget/)

![Cloudflare Turnstile settings with empty key fields, contact page controls and example recipient](assets/settings/spam-protection.jpg)

## Analytics

Choose Umami, Matomo or Google Analytics 4. SmartBeaver can limit the integration to portfolio pages or apply it site-wide. Signed-in WordPress users and previews are excluded from SmartBeaver’s analytics loader. [Analytics integration](tracking.php)

### Set up Umami

In **Privacy & security → Analytics**, choose **Umami**. Open the settings for the website you want to measure in Umami.

| SmartBeaver field | What to enter |
| --- | --- |
| **Website ID / Measurement ID** | Your website’s Umami ID, also shown as `data-website-id` in the tracking code. |
| **HTTPS URL for Umami or Matomo** | The full script URL from `src` in the Umami tracking code, for example `https://stats.example.com/statistik/script.js`. |
| **Umami server URL (optional)** | The HTTPS base URL for data collection when it differs from the script’s base URL. If the endpoint is `https://stats.example.com/statistik/api/send`, enter `https://stats.example.com/statistik`. |

**Leave the server URL blank** when the script URL already points to the right base for data collection. Umami defaults from `https://stats.example.com/statistik/script.js` to `https://stats.example.com/statistik/api/send`. This also works when WordPress runs on a different domain. When a CDN serves the script and your Umami instance receives the data, enter the Umami instance’s base URL in the optional field. [Umami documentation for `data-host-url`](https://docs.umami.is/docs/tracker-configuration#data-host-url)

The provider script starts after a visitor opts in. Visitors can withdraw that choice from the footer. For Matomo, SmartBeaver enables cookie-free tracking. For GA4, it requests denied ad storage and ad personalization and disables Google signals. The selected provider supplies the reports. [Analytics loader](tracking.js) · [Matomo JavaScript tracker](https://developer.matomo.org/guides/tracking-javascript) · [Google consent settings](https://developers.google.com/tag-platform/security/guides/consent)

![Analytics settings with a sample Umami setup and portfolio-only scope](assets/settings/analytics.jpg)

![Visitor analytics dialog with options to allow, decline or withdraw analytics](assets/settings/analytics-visitors.jpg)

## Optimization

### Cache and media library

![Cache and media optimization tools](assets/settings/cache-media.jpg)

### Image sizes

![WordPress image sizes, presets and preview generation](assets/settings/image-sizes.jpg)

### Mobile optimization

![Mobile controls for image behavior and touch targets](assets/settings/mobile.jpg)

## System

### Gallery check

![Gallery check showing the audit controls and results](assets/settings/gallery-check.jpg)

### Convert pages and posts

![Page and post conversion tools in SmartBeaver Studio](assets/settings/convert.jpg)

### History

![SmartBeaver history and restore controls](assets/settings/history.jpg)

### MCP connection

![MCP connection settings with access controls and connection status](assets/settings/mcp.jpg)

### Updates

![SmartBeaver 2.0.55 update settings with GitHub selected](assets/settings/updates.jpg)
