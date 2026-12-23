![SmartBeaver logo](smartbeaver-logo.png)

# SmartBeaver performance

The SmartBeaver 2.0.55 portfolio homepage uses **20.8 KB of gzipped SmartBeaver CSS and JavaScript**. Its own code weighs the same with Ipsum and Twenty Twenty-Five. With WordPress and theme assets included, **Twenty Twenty-Five is 1.1 KB smaller** than Ipsum with SmartBeaver enabled.

[Measurement data for SmartBeaver 2.0.55](assets/benchmarks/2.0.55.json) · [Release 2.0.55](https://github.com/herrMartin/smartbeaver/releases/tag/v2.0.55)

## Mobile LCP on the live homepage

The [SmartBeaver live homepage](https://mpp-service.de/) running **2.0.55** had a median mobile Largest Contentful Paint (LCP) of **1.78 s** on December 23, 2026. The first gallery photo was the LCP element in all five runs.

![Five mobile runs on SmartBeaver 2.0.55. LCP ranged from 1.64–1.80 s with a median of 1.78 s.](assets/performance-mobile-lcp.svg)

| Mobile live homepage | SmartBeaver 2.0.55 |
| --- | ---: |
| Median LCP | 1.78 s |
| LCP range | 1.64–1.80 s |
| Median first gallery photo download completion | 1.76 s |

Five anonymous Chrome 159 navigations used fresh browser profiles, a 390 × 844 CSS-pixel viewport at 2.75× pixel density, 4× CPU slowdown, 1.6 Mbit/s download and 150 ms of emulated network latency. The homepage contained 18 photos. The first photo transferred a 25.5 KB WebP. The photo completion time is measured from navigation. The [120-photo local desktop test](#homepage-timing-with-120-photos) uses a separate setup. [LCP measurement guide](https://web.dev/articles/optimize-lcp)

The December 22 benchmark measured medians of 2.18 s on 2.0.43 and 1.68 s on 2.0.46 with 17 homepage photos. Those are historical live-site results. The December 23 runs used the live page with 18 photos.

## Ipsum and Twenty Twenty-Five

Each run uses the same WordPress installation, homepage and six photos. The theme’s default template displays a standard WordPress gallery when SmartBeaver is disabled. With SmartBeaver enabled, its portfolio template displays the same photos with its own gallery, navigation and full-screen viewer.

| Theme | Portfolio setup | CSS | JavaScript | Total, gzip |
| --- | --- | ---: | ---: | ---: |
| Ipsum 1.0 | Theme with the WordPress gallery | 19.2 KB | 20.4 KB | **39.5 KB** |
| Ipsum 1.0 | Theme with SmartBeaver 2.0.55 | 14.4 KB | 14.5 KB | **29.0 KB** |
| Twenty Twenty-Five 1.5 | Theme with the WordPress gallery | 15.2 KB | 19.9 KB | **35.1 KB** |
| Twenty Twenty-Five 1.5 | Theme with SmartBeaver 2.0.55 | 13.3 KB | 14.5 KB | **27.9 KB** |

In this test, both default theme templates preload the WordPress Interactivity module for their navigation. That module weighs **17.4 KB gzip**. With SmartBeaver enabled, its portfolio template supplies the navigation and the pages in this test omit that preload. This is the main reason the complete CSS and JavaScript total is lower in the SmartBeaver runs.

Theme versions tested were [Ipsum 1.0](https://wordpress.org/themes/ipsum/) and [Twenty Twenty-Five 1.5](https://wordpress.org/themes/twentytwentyfive/).

## SmartBeaver’s own code

This breakdown counts SmartBeaver assets on the portfolio homepage. The base includes its gallery, menu and full-screen viewer.

| Homepage configuration | CSS | JavaScript | Total, gzip |
| --- | ---: | ---: | ---: |
| Base portfolio | 7.7 KB | 13.1 KB | **20.8 KB** |
| With legal links in the footer | 8.8 KB | 13.1 KB | **21.9 KB** |
| With the analytics consent dialog | 7.7 KB | 14.1 KB | **21.8 KB** |
| With both options | 8.8 KB | 14.1 KB | **22.9 KB** |

The analytics row includes SmartBeaver’s consent and loading code. The external analytics provider loads after the visitor opts in.

## How we measured

We loaded each homepage as a guest on a local WordPress 7.2 installation. The theme comparison includes the local CSS and JavaScript referenced by the page, including preloaded JavaScript modules. Each file is counted once per page. Inline CSS and JavaScript blocks are compressed separately. The theme comparison uses SmartBeaver’s base portfolio configuration.

We applied gzip at level 9 to each file and inline block, added the exact byte counts and rounded the displayed sizes to 0.1 KB. One KB equals 1,000 bytes. Images, fonts, HTML and third-party scripts are outside this measurement.

**The live demo serves gzip.** Anonymous requests that advertised gzip support received **Content-Encoding: gzip** for both the homepage HTML and SmartBeaver’s main JavaScript file. The benchmark tables use separately calculated gzip sizes so every theme run uses the same compression settings. [SmartBeaver live demo](https://mpp-service.de/)

SmartBeaver’s cache panel links to WP Super Cache settings, where compression can be enabled for cached pages. The live response encoding depends on the hosting and caching setup and the encodings accepted by the browser. Check the **Content-Encoding** header on the individual response to see what the browser received. [WP Super Cache settings](https://wordpress.org/plugins/wp-super-cache/#description) · [MDN guide to HTTP compression](https://developer.mozilla.org/en-US/docs/Web/HTTP/Guides/Compression)

## Homepage timing with 120 photos

In the local desktop test with **120 photos**, SmartBeaver **2.0.55** painted the first gallery photo after a median of **1.00 s** and all **11 photos in the initial viewport** after **1.18 s**. The repeated 2.0.45 baseline measured 1.01 s and 1.20 s in the same fixture.

![Seven desktop runs on SmartBeaver 2.0.55. First gallery photo 0.97–1.03 s. All 11 photos in view 1.16–1.23 s. First response byte 0.75–0.81 s.](assets/performance-first-photo.svg)

| Chrome timing for 120 photos | 2.0.45 median | 2.0.55 median | 2.0.55 range |
| --- | ---: | ---: | ---: |
| First response byte | 0.78 s | 0.76 s | 0.75–0.81 s |
| First gallery photo painted | 1.01 s | 1.00 s | 0.97–1.03 s |
| All 11 gallery photos in the initial viewport painted | 1.20 s | 1.18 s | 1.16–1.23 s |

Both versions used the same WordPress 7.2 and SQLite fixture, the Ipsum theme and local WebP sample photos. The homepage used **Clean up** in vertical masonry mode with automatic image delivery and a 1418 × 802 CSS-pixel viewport. We ran each version in sequence, with one warm-up followed by seven measured navigations. Each navigation used a fresh Chrome 159 profile and a fresh WordPress PHP process. The local HTTP test harness and PHP startup are included in time to first byte.

Chrome's Element Timing API recorded when gallery photos were painted inside the viewport. The figures describe this local setup and the initial screen. Real visits depend on the host, device, network, cache and actual image files. [Chrome Headless documentation](https://developer.chrome.com/docs/automation-and-testing/headless), [MDN Element Timing reference](https://developer.mozilla.org/en-US/docs/Web/API/PerformanceElementTiming).

## Database queries and HTML size

The gallery blocks fetch attachment records and their metadata in batches. With SmartBeaver 2.0.55, each gallery block used the same number of SQL queries with 12 and 120 images.

![SmartBeaver 2.0.55 homepage gallery uses four SQL queries and the series gallery uses seven, with either 12 or 120 photos.](assets/performance-gallery-queries.svg)

| Local measurement | 12 photos | 120 photos |
| --- | ---: | ---: |
| Homepage gallery block SQL queries | 4 | 4 |
| Full homepage request SQL queries | 39 | 39 |
| Series gallery block SQL queries | 7 | 7 |
| Homepage block rendering time | 6 ms | 37 ms |
| Full homepage response time | 630 ms | 697 ms |
| Homepage HTML size before compression | 79 KB | 138 KB |

Homepage timings are medians of six local HTTP renders per gallery size with a fresh WordPress process. The series comparison measures the series block in its own fixture. The 120 attachment records use copies of the 12 bundled sample files, each with a separate attachment ID and URL.

## Image delivery and caching

- **Generate the image sizes your layout uses.** In **Optimization → Image sizes**, check the WordPress size presets and add missing 320 px and 480 px preview files for existing photos. Responsive `srcset` and `sizes` help the browser pick a suitable file for the displayed width and screen density. Automatic delivery uses WordPress's available sizes.
- **Check image bytes alongside query counts.** SmartBeaver gives the lead image high fetch priority. Image scheduling depends on the active layout and device. The browser can also fetch nearby photos proactively. On your live page, use the browser's Network panel to check which image sizes it downloads and how much data the initial view transfers.
- **Compare WebP output before converting a library.** The SmartBeaver WebP preview lets you compare the image and file size before applying a conversion. Keep the optional backup of the JPEGs if you want to retain the originals for recovery.
- **Measure with your hosting cache.** Compare an anonymous cold visit and a cached visit, then repeat on a mobile connection. The SmartBeaver Studio includes setup for WP Super Cache. This benchmark used a fresh server request and a local connection, so it leaves the effect of hosting caches and CDN delivery for a live-site measurement.
- **Check the first screen as galleries grow.** Batching keeps database calls flat in this test, while each additional image adds HTML and layout work. Test with your intended layout and a representative mix of portrait and landscape files.

See the [live demo](https://mpp-service.de/) and the [German guide](Anleitung.md) for the corresponding Studio controls.
