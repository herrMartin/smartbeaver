# SmartBeaver performance

In a local desktop test of SmartBeaver 2.0.35, a homepage with **120 photos** displayed its first gallery photo after **1.00 s**. All **11 photos in the initial viewport** had been painted after **1.19 s**. Both figures are medians of seven Chrome navigations with fresh browser profiles.

![Seven Chrome runs. The first gallery photo appears between 0.97 and 1.03 seconds. All 11 photos in the initial viewport are painted between 1.16 and 1.22 seconds. The first byte arrives between 0.76 and 0.79 seconds.](assets/performance-first-photo.svg)

| Chrome timing for 120 photos | Median | Range |
| --- | ---: | ---: |
| First response byte | 0.77 s | 0.76–0.79 s |
| First gallery photo painted | 1.00 s | 0.97–1.03 s |
| All 11 gallery photos in the initial viewport painted | 1.19 s | 1.16–1.22 s |

The test ran on WordPress 7.2 with SQLite, the Ipsum theme and local WebP sample photos. It used the **Clean up** homepage layout in vertical masonry mode, automatic image delivery and a 1418 × 802 CSS-pixel viewport. Each browser navigation used a fresh Chrome 159 profile and a fresh WordPress PHP process. The local HTTP test harness and PHP startup are included in time to first byte.

Chrome's Element Timing API recorded when gallery photos were painted inside the viewport. The figures describe this local setup and the initial screen. Real visits depend on the host, device, network, cache and actual image files. [Chrome Headless documentation](https://developer.chrome.com/docs/automation-and-testing/headless), [MDN Element Timing reference](https://developer.mozilla.org/en-US/docs/Web/API/PerformanceElementTiming).

## Database queries and HTML size

The gallery blocks fetch attachment records and their metadata in batches. The number of queries during block rendering stayed the same when the test grew from 12 to 120 photos.

![SQL queries during block rendering. The homepage gallery uses four queries at both 12 and 120 photos. The series gallery uses seven queries at both sizes.](assets/performance-gallery-queries.svg)

| Local measurement | 12 photos | 120 photos |
| --- | ---: | ---: |
| Homepage gallery block SQL queries | 4 | 4 |
| Full homepage request SQL queries | 38 | 38 |
| Series gallery block SQL queries | 7 | 7 |
| Homepage block rendering time | 6 ms | 34 ms |
| Full homepage HTML response time | 719 ms | 756 ms |
| Homepage HTML size before compression | 79 kB | 138 kB |

Homepage timings are medians of six local HTTP requests per gallery size with a fresh WordPress object cache. The series comparison measures the series block in its own fixture. The 120 attachment records use copies of the 12 bundled sample files, each with a separate attachment ID and URL.

## Image delivery and caching

- **Generate the image sizes your layout uses.** In **Optimization → Image sizes**, check the WordPress size presets and add missing 320 px and 480 px preview files for existing photos. Responsive `srcset` and `sizes` help the browser pick a suitable file for the displayed width and screen density. Automatic delivery uses WordPress's available sizes.
- **Check image bytes alongside query counts.** SmartBeaver gives the lead image high fetch priority. In the measured layout it marks eight gallery images for immediate loading and 112 for lazy loading. The browser can also fetch nearby photos proactively. On your live page, use the browser's Network panel to check which image sizes it downloads and how much data the initial view transfers.
- **Compare WebP output before converting a library.** The SmartBeaver WebP preview lets you compare the image and file size before applying a conversion. Keep the optional backup of the JPEGs if you want to retain the originals for recovery.
- **Measure with your hosting cache.** Compare an anonymous cold visit and a cached visit, then repeat on a mobile connection. The SmartBeaver Studio includes setup for WP Super Cache. This benchmark used a fresh server request and a local connection, so it leaves the effect of hosting caches and CDN delivery for a live-site measurement.
- **Check the first screen as galleries grow.** Batching keeps database calls flat in this test, while each additional image adds HTML and layout work. Test with your intended layout and a representative mix of portrait and landscape files.

See the [live demo](https://mpp-service.de/) and the [German guide](Anleitung.md) for the corresponding Studio controls.
