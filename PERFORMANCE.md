![SmartBeaver logo](smartbeaver-logo.png)

# SmartBeaver performance

## JPEG vs WebP on Twenty Twenty-Five

**120 photos, 13.71 MB saved on desktop.** The standard WordPress Gallery block transferred **20.04 MB** of JPEGs. SmartBeaver’s Clean Up layout transferred **6.33 MB** after automatic WebP conversion and responsive sizing. That is **68.4% less image data**. No separate image optimizer was installed.

![Desktop — 20.04 MB in the WordPress JPEG gallery, 7.80 MB with SmartBeaver WebP in the same block, 6.33 MB in Clean Up. Phone width — 10.46 MB in the WordPress JPEG gallery, 5.52 MB with SmartBeaver WebP in the same block, 5.52 MB in Clean Up.](assets/benchmarks/2.1.12-all.svg)

**Keeping your WordPress gallery?** Even with the same block, the automatic WebP import and extra image sizes cut the desktop transfer to **7.80 MB** (61.1% less). At phone width, both WebP versions transferred **5.52 MB** instead of **10.46 MB** (47.3% less). Image bytes alone cannot predict page load time.

### What if every photo loads at once?

For this stress test we changed lazy loading to eager loading in all three versions. We counted all gallery image responses Chrome reported, including additional image sizes it requested. Each column uses the same photos in the same order. Percentages use unrounded bytes and the JPEG baseline for that row.

| Viewport | Photos | WordPress JPEG | Same block with SmartBeaver WebP | SmartBeaver Clean Up |
| --- | ---: | ---: | ---: | ---: |
| 1366 × 768 | 12 | 2.00 MB | 0.78 MB (−61.1%) | 0.63 MB (−68.4%) |
| 1366 × 768 | 120 | 20.04 MB | 7.80 MB (−61.1%) | 6.33 MB (−68.4%) |
| 390 × 844 | 12 | 1.05 MB | 0.55 MB (−47.3%) | 0.55 MB (−47.3%) |
| 390 × 844 | 120 | 10.46 MB | 5.52 MB (−47.3%) | 5.52 MB (−47.3%) |

### How Masonry handles a layout change

**120 photos, 120 image responses.** In three paired desktop runs, the previous version loaded a second size of photos 7 and 8. SmartBeaver 2.1.12 used the same 768 px previews without the additional downloads. The full gallery went from **6.41 MB to 6.33 MB** (1.27% less image data). The bars below isolate the two affected photos.

![Masonry, photos 7 and 8 only. 140,182 bytes in 2.1.11 and 58,744 in 2.1.12, saving 81,438 bytes.](assets/benchmarks/2.1.12-masonry.svg)

Each run opened the same 120-photo gallery in Grid, Light Table, Staggered Rows, Clothesline and Exhibition before opening Masonry. Chrome therefore knew larger versions of the same files. We used the same image URLs across layouts with the server set to `no-store`. The server logs confirmed 122 vs 120 image requests in every pair. Chrome entries with zero body bytes are listed separately. In five desktop control runs that loaded Masonry on its own, **2.1.11 already loaded each photo once**. The saving depends on the preceding views.

[Paired Masonry measurements and control runs](assets/benchmarks/2.1.12-masonry.json) · [All layout checks](assets/benchmarks/2.1.12-layouts.json)

### Clean Up since 2.1.10

Both Grid and Masonry transferred **44.1% less** than in the 2.1.10 desktop test. Horizontal scrolling used **36.6% less**. At phone width, all three layouts used 5.52 MB in both versions. These are separate full-gallery measurements at each width.

![Grid and Masonry from 11.32 to 6.33 MB. Horizontal scrolling from 12.21 to 7.74 MB.](assets/benchmarks/2.1.12-changes.svg)

[2.1.10 gallery data](assets/benchmarks/2.1.10-gallery.json) · [2.1.11 layout data](assets/benchmarks/2.1.11-layouts.json)

### What happens on a normal visit?

![Desktop — 1.15 MB in the WordPress JPEG gallery, 0.63 MB with SmartBeaver WebP in the same block, 0.63 MB in Clean Up. Phone width — 0.84 MB in the WordPress JPEG gallery, 0.38 MB with SmartBeaver WebP in the same block, 0.33 MB in Clean Up.](assets/benchmarks/2.1.12-open.svg)

With loading defaults intact, Chrome fetched 12 of 120 photos in each desktop gallery at the median. At phone width it loaded 20 small tiles in the WordPress block and 8 larger photos in Clean Up. The 60.8% reduction for Clean Up at phone width reflects both image size and the number of images requested.

| Viewport | Photos | WordPress JPEG | Same block with SmartBeaver WebP | SmartBeaver Clean Up |
| --- | ---: | ---: | ---: | ---: |
| 1366 × 768 | 12 | 1.15 MB · 12 photos | 0.57 MB · 12 photos (−50.5%) | 0.63 MB · 12 photos (−45.1%) |
| 1366 × 768 | 120 | 1.15 MB · 12 photos | 0.63 MB · 12 photos (−45.4%) | 0.63 MB · 12 photos (−45.1%) |
| 390 × 844 | 12 | 0.53 MB · 12 photos | 0.28 MB · 12 photos (−46.9%) | 0.33 MB · 8 photos (−38.1%) |
| 390 × 844 | 120 | 0.84 MB · 20 photos | 0.38 MB · 20 photos (−54.4%) | 0.33 MB · 8 photos (−60.8%) |

### How to read the comparison

- **One theme, three variants.** WordPress 7.2 with Twenty Twenty-Five 1.6. First, the wide three-column Gallery block with Large JPEGs and SmartBeaver off. Second, the same block with SmartBeaver 2.1.12 WebP files and its image sizes. Third, SmartBeaver Clean Up using that WebP library. Tiles were 404 vs 450–451 CSS pixels wide on desktop and 148 vs 375 at phone width. [WordPress supports WebP uploads](https://make.wordpress.org/core/2021/06/07/wordpress-5-8-adds-webp-support/). The standard JPEG import in this setup kept JPEGs.
- **Same inputs.** We re-encoded the 12 bundled WebP samples as JPEGs with GD quality 90. Both imports used byte-identical JPEGs. We repeated the set ten times with distinct files and URLs for the 120-photo test. These are sample photos, not 120 independent camera originals. SmartBeaver used WebP quality 80 and a 2,880 px height limit. Results depend on the photos and settings. We did not rate visual quality.
- **Storage.** The 120 full-size WordPress attachments had matching pixel dimensions and totaled 20.43 MB as JPEGs or 7.92 MB as WebP (61.2% less). This excludes other sizes and backups. These figures measure storage separately from browser downloads.
- **Browser test.** December 25, 2026. Chrome 156, local rendered pages with caching disabled, desktop and phone-sized frames at 1.5 device pixels per CSS pixel. Each value is the median of three runs. We waited for page load and five stable 150 ms resource counts. With default loading, the browser can fetch a different number of photos on each visit. All photos finished loading in every eager test.
- **Units.** We summed `encodedBodySize` for the gallery photos only. Headers, HTML, scripts, fonts and other assets are excluded. 1 MB = 1,000,000 bytes. These measurements describe this example on a local server. Connection speed, caching and layout affect results on a live site.

[All 72 browser measurements, selected files and JPEG checksums](assets/benchmarks/2.1.12-gallery.json) · [Interactive comparison in German or English](https://mpp-service.de/performance/#en-image-comparison)

## Server and code measurements

The SmartBeaver 2.1.12 homepage used **26.8 kB of SmartBeaver CSS and JavaScript** when the assets were compressed individually with gzip. The homepage and series gallery blocks each ran **3 database queries** with either 12 or 120 photos. Rendering more photos took longer and produced more HTML.

[Raw measurements for SmartBeaver 2.1.12](assets/benchmarks/2.1.12.json)

### Live demo response (2.1.12)

On December 25, 2026, five separate anonymous requests to [mpp-service.de](https://mpp-service.de/) returned the homepage with 18 photos and HTTP 200. The median time to the first byte was **115 ms**. The complete HTML response took **119 ms** at the median (112–245 ms across the five requests, 22,823 compressed body bytes each). These are elapsed times from the start of each request. The second figure includes the first.

We used curl with compression enabled. It fetched only the HTML document. Images, browser rendering and LCP require a separate browser test. We cleared WP Super Cache after the update, then kept the cache enabled. All five responses referenced 2.1.12.

| Request | First byte | Complete HTML |
| ---: | ---: | ---: |
| 1 | 244 ms | 245 ms |
| 2 | 115 ms | 123 ms |
| 3 | 107 ms | 112 ms |
| 4 | 116 ms | 119 ms |
| 5 | 113 ms | 117 ms |

### Homepage and series rendering

#### Homepage with Clean Up and no secondary layout

| Local measurement | 12 photos | 120 photos |
| --- | ---: | ---: |
| Gallery block SQL queries | 3 | 3 |
| Full page SQL queries | 38 | 38 |
| Gallery block render time, median | 6 ms | 34 ms |
| Gallery block render time, range | 6–9 ms | 34–84 ms |
| Full page HTML before compression | 80.0 kB | 140.6 kB |
| Full page HTML, gzip | 17.7 kB | 19.8 kB |

#### Series gallery

| Local measurement | 12 photos | 120 photos |
| --- | ---: | ---: |
| Gallery block SQL queries | 3 | 3 |
| Full page SQL queries | 37 | 37 |
| Gallery block render time, median | 5 ms | 28 ms |
| Gallery block render time, range | 5–9 ms | 28–39 ms |
| Full page HTML before compression | 39.6 kB | 82.4 kB |
| Full page HTML, gzip | 8.8 kB | 10.2 kB |

The server marked 8 of the 120 homepage photos for eager loading and 112 for lazy loading. One image had a high fetch priority. The browser determines when to request each file.

## CSS, JavaScript and layout switching

| Configuration | SmartBeaver CSS, gzip | SmartBeaver JavaScript, gzip | Total, gzip |
| --- | ---: | ---: | ---: |
| Clean Up only | 10.0 kB | 16.8 kB | **26.8 kB** |
| Clean Up with Light Table as secondary layout | 10.0 kB | 16.8 kB | **26.8 kB** |

With 12 photos, enabling the Light Table switch added 0.4 kB to the gzipped HTML and left the CSS and JavaScript sizes unchanged in this setup.

## How we measured server rendering

On December 25, 2026, we tested the SmartBeaver 2.1.12 code on local WordPress 7.2, Twenty Twenty-Five 1.6, PHP 8.6.1 and SQLite 3.54.1 on Windows. The 120 attachment records and URLs use copies of the 12 bundled WebP samples. Each scenario had one warm-up followed by five measured runs. Each run rendered the public WordPress template in a fresh PHP CLI process with query logging enabled and no persistent page or object cache.

Render time measures PHP while the gallery block generates markup. The raw data also include time for WordPress bootstrap and full template rendering. PHP CLI runs do not measure HTTP delivery, browser paint, mobile Largest Contentful Paint (LCP), or the effect of hosting caches. The [December 23, 2026 measurements](assets/benchmarks/2.0.55.json) describe SmartBeaver 2.0.55 in a different setup.

Compression was calculated offline with gzip level 9. The code figures include each SmartBeaver file referenced in the page once, plus its inline styles and scripts, compressed individually. WordPress and theme assets, images, fonts, and third-party scripts are outside the code totals. The separate HTML figure includes the inline code already, so the two totals should not be added. One kB equals 1,000 bytes.

## Image delivery and caching

When you upload photos, SmartBeaver automatically converts eligible JPEG and PNG files to WebP. WordPress generates the configured image sizes for phones, tablets and desktops. Smaller downloads can help galleries load faster. No extra image optimization plugin is needed. WebP conversion requires server support. If conversion cannot be completed safely, the file keeps its original format. Selecting existing photos from the Media Library does not convert them again.

- **Generate the image sizes your layout uses.** In **Optimization → Image sizes**, check the WordPress size presets and add missing preview sizes for existing photos. Responsive image delivery uses the sizes WordPress has available.
- **Check image bytes in the first screen.** Use the browser’s Network panel on a phone-sized viewport to see which image sizes are downloaded. Test the layouts you plan to use with a representative mix of photos.
- **Preview WebP conversion.** Compare image quality and file size in SmartBeaver before converting your library. Keep the optional backup if you want to retain the JPEG originals for recovery.
- **Measure with your hosting cache.** Compare an anonymous first visit with a cached visit, then repeat on a mobile connection. The Studio includes setup for WP Super Cache.

See the [live demo](https://mpp-service.de/) and the [German guide](Anleitung.md) for the corresponding Studio controls.
