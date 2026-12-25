![SmartBeaver logo](smartbeaver-logo.png)

# SmartBeaver performance

The SmartBeaver 2.1.10 homepage used **26.6 kB of SmartBeaver CSS and JavaScript** when the assets were compressed individually with gzip. The homepage and series gallery blocks each ran **3 database queries** with either 12 or 120 photos. Rendering more photos took longer and produced more HTML.

[Raw measurements for SmartBeaver 2.1.10](assets/benchmarks/2.1.10.json)

## Live demo response

On December 25, 2026, five separate anonymous requests to [mpp-service.de](https://mpp-service.de/) returned the homepage with 18 photos and HTTP 200. The median time to the first byte was **115 ms**. The complete HTML response took **119 ms** at the median (100–136 ms across the five requests, 22,783 compressed body bytes each). These are elapsed times from the start of each request. The second figure includes the first.

We used curl with compression enabled. It fetched only the HTML document. Images, browser rendering and LCP require a separate browser test. The hosting cache was left in its normal state.

## Homepage and series rendering

### Homepage with Clean Up and no secondary layout

| Local measurement | 12 photos | 120 photos |
| --- | ---: | ---: |
| Gallery block SQL queries | 3 | 3 |
| Full page SQL queries | 38 | 38 |
| Gallery block render time, median | 7 ms | 44 ms |
| Gallery block render time, range | 6–8 ms | 33–52 ms |
| Full page HTML before compression | 79.4 kB | 133.7 kB |
| Full page HTML, gzip | 17.7 kB | 19.7 kB |

### Series gallery

| Local measurement | 12 photos | 120 photos |
| --- | ---: | ---: |
| Gallery block SQL queries | 3 | 3 |
| Full page SQL queries | 37 | 37 |
| Gallery block render time, median | 5 ms | 30 ms |
| Gallery block render time, range | 5–7 ms | 28–39 ms |
| Full page HTML before compression | 39.6 kB | 82.4 kB |
| Full page HTML, gzip | 8.8 kB | 10.2 kB |

The server marked 8 of the 120 homepage photos for eager loading and 112 for lazy loading. One image had a high fetch priority. The browser determines when to request each file.

## CSS, JavaScript and layout switching

| Configuration | SmartBeaver CSS, gzip | SmartBeaver JavaScript, gzip | Total, gzip |
| --- | ---: | ---: | ---: |
| Clean Up only | 10.0 kB | 16.5 kB | **26.6 kB** |
| Clean Up with Light Table as secondary layout | 10.0 kB | 16.5 kB | **26.6 kB** |

With 12 photos, enabling the Light Table switch added 0.4 kB to the gzipped HTML and left the CSS and JavaScript sizes unchanged in this setup.

## How we measured

On December 25, 2026, we tested the packaged SmartBeaver 2.1.10 build before the documentation refresh on local WordPress 7.2, Twenty Twenty-Five 1.6, PHP 8.6.1 and SQLite 3.54.1 on Windows. The 120 attachment records and URLs use copies of the 12 bundled WebP samples. Each scenario had one warm-up followed by five measured runs. Each run rendered the public WordPress template in a fresh PHP CLI process with query logging enabled and no persistent page or object cache.

Render time measures PHP while the gallery block generates markup. The raw data also include time for WordPress bootstrap and full template rendering. PHP CLI runs do not measure HTTP delivery, browser paint, mobile Largest Contentful Paint (LCP), or the effect of hosting caches. The [December 23, 2026 measurements](assets/benchmarks/2.0.55.json) describe SmartBeaver 2.0.55 in a different setup.

Compression was calculated offline with gzip level 9. The code figures include each SmartBeaver file referenced in the page once, plus its inline styles and scripts, compressed individually. WordPress and theme assets, images, fonts, and third-party scripts are outside the code totals. The separate HTML figure includes the inline code already, so the two totals should not be added. One kB equals 1,000 bytes. Totals are rounded after adding the unrounded sizes.

## Image delivery and caching

When you upload photos, SmartBeaver automatically converts eligible JPEG and PNG files to WebP. WordPress generates the configured image sizes for phones, tablets and desktops. Smaller downloads can help galleries load faster. No extra image optimization plugin is needed. WebP conversion requires server support. If conversion cannot be completed safely, the file keeps its original format. Selecting existing photos from the Media Library does not convert them again.

- **Generate the image sizes your layout uses.** In **Optimization → Image sizes**, check the WordPress size presets and add missing preview sizes for existing photos. Responsive image delivery uses the sizes WordPress has available.
- **Check image bytes in the first screen.** Use the browser’s Network panel on a phone-sized viewport to see which image sizes are downloaded. Test the layouts you plan to use with a representative mix of photos.
- **Preview WebP conversion.** Compare image quality and file size in SmartBeaver before converting your library. Keep the optional backup if you want to retain the JPEG originals for recovery.
- **Measure with your hosting cache.** Compare an anonymous first visit with a cached visit, then repeat on a mobile connection. The Studio includes setup for WP Super Cache.

See the [live demo](https://mpp-service.de/) and the [German guide](Anleitung.md) for the corresponding Studio controls.
