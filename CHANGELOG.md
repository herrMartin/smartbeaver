## 2.3.12

* Add a targeted media scan with size selection, byte counts and background processing.
* Quarantine selected copies for 7, 30 or 90 days before manual deletion. Support bulk restore and separately confirmed immediate deletion. Recheck access, metadata, files and references before changes.

## 2.3.11

* Fix a fatal error when saving or rendering posts with remapped image URLs in the block editor, REST API and frontend.

## 2.3.10

* Keep sources of existing media accessible, use isolated working directories and recover old backups without overwriting uploads.
* Make site-wide options opt-in on new installations. Keep historical gallery sizes usable and recover partial Turnstile settings.
* Bundle readable PhotoSwipe 5.4.4, use local click-to-play cards and integrate WordPress translations.

* Preserve existing galleries and settings when upgrading to distinct SmartBeaver keys.
* Leave global media, discussion, permalink, site icon and third-party crop settings unchanged on activation.
* Enqueue Studio styles and preview scripts through WordPress. Move the Studio menu down.
* Validate form fields and preview data. Keep originals when creating 2,880-pixel gallery copies.
* Store new backups in a protected, randomized uploads directory.
* Prime related options and gallery metadata together.

# SmartBeaver · Portable

## 2.3.9

- Detect and correct the reverse mismatch when an optimizer converts only the full-size original and leaves the main image and thumbnails in the previous format.
- Resume edits after a type-only change using the original signed snapshot. If the full-size file also changed format, verify its content and the unchanged scaled image before continuing.

## 2.3.8

- Request temporary per-image exclusions in FlyingPress, Imagify, Smush, ShortPixel and EWWW. Keep explicit output formats during conversion.
- Check the current file before editing, wait for a stable version after a format change and resume verified edits with the selection intact. Retain the previous files on automatic retries.
- Correct stale JPEG and PNG labels after external WebP or AVIF conversion. Include the repair in the optional website check and record it for undo.
- Update the original image name and URL in Edit Media immediately and remove obsolete links after cropping.

## 2.3.7

- Add a crop and conversion editor to Edit Media with presets, keyboard movement, numeric controls and undo. Replace the attachment with WebP or AVIF and generate the configured sizes before retiring the previous files.
- Include static PNGs in WebP scans, comparisons, health checks, repair and backup recovery. Check opacity before replacing a PNG.

- Limit the fixed privacy link to SmartBeaver portfolio pages by default. Choose Off or site-wide display in Setup. WordPress policy assignments, contact forms and legal notices remain independent.

- Detect local JPEG, PNG and WebP previews missing from WordPress metadata. Check filenames, registered dimensions, crops, pixel content and ownership before reconnecting them.
- Offer individual and batch recovery or opt into automatic size repair for a single website check. Report reused files and newly generated sizes separately.
- Store the previous attachment metadata, verify saved sizes, protect subsequent edits and keep existing images intact on repair and undo.

## 2.3.6

- Refresh eligible cached gallery and portfolio pages after a version change. Process bounded batches and continue past invalid permalinks or provider failures.
- Check migrated lightboxes on signed-out public pages in supported browsers, including sites without a recognized cache plugin. Verify script versions, opening, photo changes, keyboard controls and focus restoration.
- Show per-page results, a stop button and a manual retry. Keep cached asset paths from earlier versions available.

## 2.3.5

- Check published folder lightboxes for missing delay and combination exclusions. Supply runtime filters for Powered Cache, LiteSpeed Cache, SiteGround Speed Optimizer and WP Rocket.
- Save missing rules for Powered Cache, LiteSpeed Cache, SiteGround Speed Optimizer and WP-Optimize on request or automatically on future checks after opt-in. Preserve custom entries and skip unsafe or unsupported settings.
- Back up the last changed lists and refuse to overwrite later edits on rollback. Request targeted page invalidation for affected Powered Cache URLs. Keep older asset URLs available for cached pages.

## 2.3.4

- Accept arrow keys and Escape during the opening animation of migrated FileBird lightboxes. Opening with Enter makes controls available immediately.
- Keep keyboard focus on visible controls, including after a share link disappears. Return focus to the original photo on close and leave shortcuts in unrelated fields alone.
- Keep the controls above the WordPress toolbar. Existing galleries and post content need no changes.

## 2.3.3

- Migrate FileBird lightboxes linked to media files. The locally bundled PhotoSwipe viewer preserves zoom, swipe, keyboard navigation, sharing and full screen. Plain galleries load no viewer assets.
- Check full-size image dimensions and links before writing. Leave unsupported link modes for review and keep the original post available for recovery.
- Keep previously migrated galleries unchanged and retain cached asset URLs from 2.3.2, 2.3.1 and earlier.

## 2.3.2

- Preview and migrate supported FileBird galleries in existing posts and pages. One confirmation starts the batch. No content is rewritten during installation.
- Keep each gallery in place, preserving image order, links, alt text, captions, columns, crop settings and flex, grid or masonry layout. Store a fixed list in a WordPress HTML block that displays images without FileBird.
- Back up and verify the full original content before each write. Offer a download and a guarded restore. Leave ambiguous posts intact and continue with other posts.
- Recheck content, common widgets and custom fields for remaining FileBird dependencies. Keep FileBird active until these checks and a visual review are complete.
- Retain the 2.3.1 asset paths and legacy filenames in the installation ZIP.

## 2.3.1

- Include the release version in SmartBeaver CSS and JavaScript filenames. The Studio, editor and public site now request new paths after an update, even when a CDN ignores query parameters.
- Keep the previous unversioned paths available in the installation ZIP for cached pages from 2.3.0 and earlier. Refresh open admin tabs after updating.

## 2.3.0

- Detect connected Redis Object Cache, supported page cache plugins and the official Bunny integration. Add a confirmed purge in that order, verify the Bunny zone and stop on reported failures. Require separate confirmation before flushing a dedicated Redis database.
- Default to sanitized static SVG uploads for accounts with upload permission, a 512 KiB limit and media previews. Keep saved preferences.

- Align the storage status and button, show the count of distinct media records once and hide empty recommendations.

- Supply missing accessible names for empty internal links, GenerateBlocks overlays, image links and destination buttons from public WordPress titles at render time. Report controls that need manual labels and allow a site-wide opt-out.

- Add a per-user Simple view with task shortcuts and a switch to all settings. Separate gallery selection, storage and website repair tasks.
- Check media, accessible content, selected custom fields, gallery references and uploads in date folders. Persist website scans and confirmed repairs across visits with bounded work per request, server checkpoints and a WordPress cron worker.
- Detect missing originals, corrupt derivatives, inconsistent metadata, format and path issues, files with matching bytes and possible visual matches. Offer separate recovery copies, conditional relinking, corrections to image tags when displayed and reversible URL sharing for eligible identical files.
- Rebuild missing or broken proportional JPEG and static PNG sizes. Retry eligible encoder failures using a short file name. Check image variants before applying a recommendation. Back up new WebP conversions and keep larger results in JPEG format.
- Quarantine selected legacy sizes after confirmation. Restore individual repairs, or manually remove eligible private quarantine copies after at least 30 days.
- Report hosting conditions, WordPress maintenance hints and possible plugin overlaps. Inspect the homepage at six viewport widths. Compare rendering previews for asset loading, image and layout issues and changes in detected menus, galleries, forms and script errors.

## 2.2.0

- Add a health check for the media library, homepage, series, pages and posts with a reviewable optimization plan and simple and advanced views.
- Check gallery references, file integrity, mobile preview gaps, historical sizes, alternative text and local cache indicators. Measure mobile rendering in the browser and report file sizes and backup storage separately.
- Correct unambiguous pixel dimensions without altering JPEG bytes. Only replace JPEGs with smaller WebP sets by default.
- Resume interrupted health checks and JPEG batches in the same browser. Recheck uncertain writes and protect later edits when restoring new backed-up conversions, preview additions and metadata corrections.
- Localize the health check and rendering controls in German and English.

### JPEG repairs

- Explain skipped JPEGs with per-image instructions, repair and manual review filters, and a read-only recheck of one attachment.
- Offer confirmed single or bulk repair and conversion for incorrect dimensions, missing proportional previews and occupied WebP names. Revalidate each proposal before writing and preserve existing targets.

### Media, mobile and rendering

- Check JPEG ownership by path, handle long and URL-sensitive names, and preserve quoted filenames and image metadata on conversion and rollback.
- Scan JPEGs in pages, link skipped items to the media editor and isolate uncertain server responses to individual images.
- Break down local storage by size, format and attachment. Flag overlapping heights, legacy variants and inconsistent media records.
- Check five mobile preview widths, generate selected missing previews and offer optional smaller gallery downloads and larger viewer controls.
- Suggest local stylesheets and independent scripts in the rendering preview. Leave Forminator off by default and respect existing choices.

## 2.1.12

- Limit the initial Masonry preview candidates to the sizes the display can use. Keep the full WordPress source set for wider layouts and higher pixel densities.

## 2.1.11

- Plan responsive widths for Clean Up before layout and avoid downloading a second, smaller file for the same frame.
- Skip the unused gallery in a pairs-only portfolio and defer photos in the hidden alternative view.
- Reuse pending gallery photos for menu contrast instead of starting another preview request.

## 2.1.10

- Choose one or two full-screen layouts for the homepage and swap their order. Choose **No second layout** to hide the switch.
- Upload custom icons for menu items or import ICO files as PNG through the Media Library.

See [PERFORMANCE.md](PERFORMANCE.md) for benchmarks and optimization settings.

## 2.1.9

- Choose **No second layout** to show a series in a single full-screen layout.

## 2.1.8

- Use an icon or image on its own for a menu item and adjust its size.
- Choose and swap any two of the six full-screen layouts for each series. Picture pairs groups adjacent photos and keeps an unpaired final photo visible.

## 2.1.7

- Select files, a folder or items already in the Media Library. Review the selection and distribute photos across galleries, including new draft series.
- Add built-in icons or Media Library images to menu items. Transparent menus adapt text contrast per item.
- Photos animate in both directions between the Light Table and Clean Up.

## 2.1.6

- Search galleries and photos, browse 48 photos at a time or show all, and reorder, copy or move several photos together. Undo the last action or open a gallery directly from its link.
- The Light Table starts its transition from the photos’ positions in Clean Up.

## 2.1.5

- Preview Picture pairs, adjust its sizing and switch to Clean Up.
- Use dashboard shortcuts and the series overview to reach common tasks. Gallery Check identifies automatic alt text and incomplete pairs.
- Adjust menu colors, readability, icons and transitions. Legal links can match the menu style. The beaver with a screwdriver opens settings.

## 2.1.4

- Picture pairs uses the same header as the other layouts. Joined menus retain their selected opacity when opened.

## 2.1.3

- Keep the frosted background behind the legal and privacy links within the footer links’ bounds.

## 2.1.2

- Place the legal and privacy links below the Picture pairs controls. Keep the menu accessible on narrow screens with the WordPress toolbar enabled.

## 2.1.1

- Add missing full-screen demo links from the homepage item in the menu editor.

## 2.1.0

- Choose, name and reorder picture pairs. Add any of the six layouts to a page or post with the **SmartBeaver · Fullscreen layout** block.
- Round submenu corners or join submenus to the main menu. Let the public interface follow the WordPress site language.
- Open project support from Studio.

## 2.0.59

- Finish the transition into Clean Up masonry when a scrollbar appears.

## 2.0.58

- Animate photos from Clean Up into the Light Table, respecting the browser’s reduced-motion preference.

## 2.0.57

- Edit classic WordPress menus and block navigation as a tree with nested groups, previews and undo. Studio asks you to reload if another editor changes the menu.
- See the ten latest stable GitHub releases in **System → Updates**. Install an earlier version after confirming a current backup. SmartBeaver verifies the signed manifest and ZIP checksum.

## 2.0.56

- Farbige Logos behalten in allen Startseiten-Layouts ihre Originalfarben. Wenn die Logo-Invertierung aktiviert ist, wechseln ausschließlich rein schwarze oder rein weiße Logos auf transparentem Grund passend zum Hintergrund.

## 2.0.55

- Die Startseitengalerie reicht wieder bis zum Fensterrand. Der freie Leuchttisch scrollt stufenlos wie in 2.0.43. Unterseiten, Kopfzeile und Bedienelemente behalten die eingestellte Website-Breite.
- Unter **Website → Navigation** steht der vollständige WordPress-Menüeditor bereit. Beide Ansichten speichern dieselben Einträge, Untermenüs, Linkattribute und Menüpositionen. Offene Tabs mit ungespeicherten Eingaben zeigen bei Änderungen einen Hinweis.
- Ein vorhandenes Zusatzmenü bleibt zugewiesen. Mit **Standardmenü als WordPress-Hauptmenü übernehmen** lässt sich auch die bisherige Standardnavigation im WordPress-Editor weiterbearbeiten. Das ist optional.
- Verschachtelte Seiten, Beiträge und Kategorien erscheinen in den Dropdowns. Die optionale Entwurfsregel berücksichtigt tiefe Untermenüs. Die Galerie verwendet die Reihenfolge der verknüpften Serien.

## 2.0.54

- Preserve the homepage Free Light Table width when saving other navigation options, applying design presets or restoring design history. Older open tabs no longer reset it.
- Choose whether each main menu or submenu link opens in the same tab or a new one. Additional WordPress menu items use WordPress's native link target.

## 2.0.53

- Choose the site width or full window width for the homepage's desktop Free Light Table. The full-width collage scrolls continuously beneath the header. The menu, Clean Up grid and other pages use the site width.

## 2.0.52

- Fit the tilted prints on each desktop Free Light Table page inside the configured website width and available height. The navigation arrows land on complete pages, including the last one.

## 2.0.51

- Weitere Hauptmenüpunkte und Untermenüs verwenden im Studio dieselben sortierbaren Zeilen wie „Serien“. Seiten, individuelle Links und neue Dropdowns lassen sich dort hinzufügen und werden im ausgewählten WordPress-Menü gespeichert.

## 2.0.50

- Die Studiosprache folgt standardmäßig dem WordPress-Benutzerprofil. Deutsch und Englisch lassen sich pro Benutzer fest einstellen.
- Das Dashboard zeigt die installierte Version, die Anzahl der JPEGs in der Mediathek und den direkten Einstieg in die WebP-Optimierung.

## 2.0.49

- Die eingestellte Website-Breite gilt für Kopfzeile, Texte, Galerien und Galeriebedienung. Alle beginnen am gemeinsamen Seitenrahmen.
- Ein eigener Platz für die Social-Media-Icons hält den Abstand der Menüpunkte stabil. Auf dunklen Menüflächen erscheinen die Icons hell.
- SmartBeaver zeigt das zusätzliche Menü mit seinen Unterpunkten an und aktualisiert die Übersicht nach Änderungen im eingebetteten Editor.

## 2.0.48

- Das zusätzliche WordPress-Menü übernimmt Unterpunkte als Dropdowns im Stil des Serienmenüs. Derselbe Menüeditor lässt sich auch direkt in SmartBeaver öffnen.

## 2.0.47

- Ein zusätzliches WordPress-Menü kann im SmartBeaver-Hauptmenü Seiten und individuelle Links anzeigen. Die darüber verknüpften Seiten verwenden das SmartBeaver-Layout.

## 2.0.46

- Für die mobilen Startseitenlayouts Tisch und Versatz fordert der Browser die ersten vier Galeriefotos sofort an. Die übrigen Fotos lädt er bei Bedarf nach dem Seitenlayout.

## 2.0.45

- Die Social-Media-Profillinks in Menü, Fußbereich und Kontaktseite sehen nur noch angemeldete Administratoren.

## 2.0.44

- Am Ende eines Upload-Durchgangs zeigt der Bilderimport die addierte Dateigröße der erfolgreich importierten Bilder vor und nach dem Import sowie die prozentuale Gesamtänderung.

## 2.0.43

- Der Bilderimport zeigt pro Upload die Dateigröße vor und nach dem Import und die prozentuale Größenänderung an.

## 2.0.42

- Der Bildimport bietet WebP-Höhe, Qualität, Imagick-Kodieraufwand und automatische oder feste parallele Uploads.
- Der Import zeigt, welche WebP- und Farbprofil-Unterstützung auf dem Server verfügbar ist.

## 2.0.41

- Die öffentliche Navigation enthält keine Teilen-Links. Die Teilen-Vorschau am Foto ist angemeldeten Administratoren vorbehalten.
- Unter System → Updates lässt sich ein verfügbares signiertes Update direkt mit „Jetzt aktualisieren“ starten.

## 2.0.40

- Unter Website → Navigation → Hauptmenü lässt sich einstellen, dass Seiten und Beiträge außerhalb des aktiven SmartBeaver-Menüs auf Entwurf gesetzt werden. Die Einstellung ist standardmäßig deaktiviert.
- Der Bildimport zeigt den Upload-Fortschritt pro Datei und die verstrichene Wartezeit während der Serververarbeitung.
- Die Bildauslieferung aus 2.0.39.1 nutzt passendere Vorschaugrößen bis 640 px und berücksichtigt die Spaltenbreite auf dem Leuchttisch.

## 2.0.39

- Öffentliche SmartBeaver-Startseiten und Serien in Block-Themes überspringen die Suche nach Block-Templates, wenn SmartBeaver das Portfolio-Template übernimmt.
- Der Header bietet das Logo als WebP in 160 und 320 Pixeln an. Beim ersten Administrationsaufruf nach dem Update erzeugt SmartBeaver die Varianten für das vorhandene Logo. Beim Logowechsel entstehen sie beim Speichern.

## 2.0.38

- Angemeldete Administratoren können auf der Startseite und in Seriengalerien „Mehr“ direkt am Foto öffnen. Das Menü führt zur Teilen-Vorschau und zum Bildausschnitt im Studio. Die öffentlichen Galerien behalten ihre bisherige Ansicht.

## 2.0.37

- Im Studio öffnet „Mehr“ an einer Fotokachel den Bildausschnitt oder die Teilen-Vorschau. Die Vorschau zeigt das ausgewählte Foto, übernimmt die Farben der Website und bietet einen bearbeitbaren Beitragsvorschlag.

## 2.0.36

- Im Bildausschnitt lassen sich Modellname und Serienname pro Foto bearbeiten. „Fertig“ und der Fotowechsel speichern die Änderungen.
- Unter „Social-Media-Profile“ lässt sich das Teilen im Bildausschnitt aktivieren. Dort stehen das Foto und seine veröffentlichten Galerien für die eingerichteten Netzwerke zur Auswahl.

## 2.0.35

- Die Vollbildansicht blättert über Seriengrenzen hinweg und springt von der letzten zur ersten Serie und zurück. Die Option ist standardmäßig aktiv und in den Galerielayouts abschaltbar.

## 2.0.34

- Das vertikale Clean-up-Raster gleicht bis zu zwei Pixel Unterschied zwischen Bildunterkanten aus, wenn die Bilder dabei nur minimal zugeschnitten werden.

## 2.0.33

- Clean up schließt helle Rundungsfugen im Originalformat mit einem Zuschnitt von höchstens zwei Pixeln.

## 2.0.32

- Clean up und die beiden Leuchttische zeigen Fotos standardmäßig vollständig im Originalformat. „Automatisch“ und feste Seitenverhältnisse bleiben zur Auswahl.

## 2.0.31

- Clean up bietet beim horizontalen und vertikalen Scrollen Masonry oder Raster. Die maximale Zahl der Reihen oder Spalten ist je Scrollrichtung einstellbar. Horizontal füllt Masonry die Bildschirmhöhe mit lückenlosen Bildspalten.

## 2.0.30

- Clean up kann auf dem Desktop nach unten oder nach rechts scrollen. Die Scrollrichtung lässt sich auch in der Layout-Vorschau ausprobieren.
- Auf Wunsch wählt die Startseite für jedes Foto das erlaubte Seitenverhältnis, das dem Original am nächsten kommt.
- Die Seiteneinrichtung übernimmt vorhandene Serienzuordnungen beim Speichern, auch wenn sie aus einer älteren Installation stammen.

## 2.0.29

- Die WebP-Umwandlung zeigt ihren Fortschritt mit Bildanzahl und Prozent direkt unter den Schaltflächen an.

## 2.0.28

- Der Blockeditor lässt das Ziehen einzelner SmartBeaver-Fotos zu, wenn er sonst nur den ganzen Block verschieben würde.

## 2.0.27

- Fotos lassen sich direkt im Blockeditor per Drag-and-drop in der Seriengalerie und der Startgalerie neu anordnen.
- Das Logo folgt dem linken Seitenrand auch bei begrenzter Menübreite.

## 2.0.25

- Für die Startseitengalerie lässt sich eines der aktivierten Bildformate als Standard festlegen.
- Der freie Leuchttisch hält die Fotorahmen beim Formatwechsel größer und die Verteilung dichter.
- Startseite, Seiten und Beiträge verwenden dieselbe Kopfzeilenausrichtung, auch wenn zwischen Ansichten eine Scrollleiste erscheint.

## 2.0.23

- Das gewählte Seitenverhältnis gilt in allen Galerielayouts der Startseite. In der Studio-Vorschau lassen sich die Formate in jeder Ansicht vergleichen.
- Für die Galerieschalter stehen sechs weitere Symbole zur Auswahl, darunter Fotos an der Leine und versetzte Kacheln.

## 2.0.22

- Für alle fünf Desktop-Layouts lassen sich die Beschriftungen der Galerieschalter auf Deutsch und Englisch anpassen.
- Social-Icons übernehmen den Hintergrund des Hauptmenüs und bleiben bei rechter Ausrichtung auch auf breiten Bildschirmen am Fensterrand.
- In der Einrichtung lassen sich die Logobreite und die Anzeige des Website-Namens wählen. Drei Größen stehen als Vorgabe bereit.

## 2.0.21

- Neue Fotobeiträge und Fotoseiten mit gleichem Titel erhalten bei kurzen WordPress-Permalinks getrennte Adressen.

## 2.0.20

- Neue Fotoseiten und Fotobeiträge werden direkt als SmartBeaver-Serien veröffentlicht und erscheinen im Hauptmenü.
- Der Veröffentlichungslink öffnet die Bilder direkt in SmartBeaver. Bereits veröffentlichte einfache Fotogalerien lassen sich unter „Serien“ übernehmen.

## 2.0.19

- Unter „Bilder ohne Galerie“ lassen sich markierte Bilder als neue Seite veröffentlichen. Der Bilderimport kann einen neuen Beitrag aus der Auswahl veröffentlichen. Beide verwenden einen bearbeitbaren WordPress-Galerieblock.
- Das Statusfeld im Bilderimport erscheint erst, wenn es eine Meldung gibt.

## 2.0.18

- Die Portfolio-Reiter stehen in der Reihenfolge „Galerien & Reihenfolge“, „Bilder importieren“, „Serien“.

## 2.0.17

- Die Social-Media-Icons erscheinen direkt unter der Kontaktüberschrift und sind 24 Pixel groß.

## 2.0.16

- Primäres und sekundäres Layout lassen sich auch bei den Galerieschaltern wählen. Für jede Desktop-Ansicht können eigenes Symbol, Größe und Zeichen festgelegt werden.
- Die Social-Media-Einstellung heißt „Icon neben Hauptmenü“.

## 2.0.15

- Die Auswahl von primärem und sekundärem Layout bleibt beim Wechsel im Auswahlfeld erhalten.

## 2.0.14

- Der Link zur Shop- oder Kundengalerieseite kann im Hauptmenü, unten mittig oder am linken beziehungsweise rechten Rand des Portfolios stehen.
- In den Desktop-Galerielayouts lässt sich festlegen, welche der beiden Ansichten zuerst öffnet. Der Galerieschalter zeigt den Namen der nächsten Ansicht neben dem Symbol.
- Die Studio-Live-Vorschau verarbeitet ungespeicherte Einstellungen wieder auf der Website. Der Formatwechsel für Clean up ist dort verfügbar.

## 2.0.13

- Clean up füllt auf dem Desktop die Fensterhöhe mit mindestens 320 Pixel breiten Fotos. Weitere Reihen setzen sich nach unten fort.
- Besucher sehen das im Studio eingestellte Bildformat. Der Formatwechsel bleibt in der Vorschau.
- Die Live-Vorschau steht neben „Unterstützen“. Clean up lässt sich direkt in „Layout ausprobieren“ auswählen.

## 2.0.12

- Der Unterstützen-Bereich erklärt, wie berufliche WordPress-Erfahrung in Bedienung, Bildoptimierung und Galerien einfließt.

## 2.0.11

- Das pinke Herz steht mittig neben der Schrift im PayPal-Spendenbutton.

## 2.0.10

- Clean up ist direkt in den Galerielayouts als Startansicht wählbar und zeigt alle Fotos in einem vertikal scrollbaren Raster.
- Die verfügbaren Bildformate der Clean-up-Galerie lassen sich einzeln freigeben. Die Auswahl umfasst quadratische Bilder sowie Hoch- und Querformat.
- Der Unterstützen-Bereich erklärt den Nutzen einer Spende und stellt den SmartBeaver-Biber in den Mittelpunkt.

## 2.0.9

- Die MCP-Anbindung zeigt den Status der WordPress-Anmeldung und des Anwendungspassworts mit eigenen grünen Haken.
- Die Browser-Verbindungsadresse lässt sich direkt kopieren. Die Anleitung nennt die Einstellungen in ChatGPT und Claude.

## 2.0.8

- Bilder per Drag-and-drop importieren oder aus der Mediathek auswählen und in Galerien, auf der Startseite oder als Gutenberg-Bildblöcke einsetzen.
- Neue JPEGs lassen sich beim Import vor der WebP-Kodierung auf 2880 px Höhe verkleinern. Farbprofile bleiben erhalten oder werden mit Imagick nach sRGB konvertiert. Das gilt auch für CMYK mit eingebettetem Profil.
- Neue Medien-Standards mit 320 px für Vorschaubilder, Empfehlungen für die Leseeinstellungen und eine mobile Menütaste mit 48 oder 56 px Tippfläche.
- Vereinfachte MCP-Einrichtung, klarere Social-Media-Platzierungen und ein aufgeräumtes Dashboard.

## 2.0.7

- „Optimierung“ ist ein Hauptpunkt mit Cache & Mediathek, Bildgrößen und mobiler Optimierung. MCP und Galerie-Check sind unter „System“ erreichbar.
- „Einrichtung“ steht bei einem neuen Portfolio an erster Stelle. Sobald eine öffentliche Portfolio-Startseite mit Fotos eingerichtet ist, steht der Punkt unter „System“.
- In der Medienbearbeitung stehen Modell- und Serienname vor dem Alternativtext. Fehlende Alternativtexte nutzen diese Namen, und fehlende SmartBeaver-Bildgrößen lassen sich direkt erzeugen.
- Bilder ohne Galerie lassen sich unter „Galerien & Reihenfolge“ gesammelt zuordnen. Der Unterstützen-Button ist golden mit pinkem Herz.

## 2.0.6

- Die SmartBeaver-Kachel im WordPress-Dashboard zeigt den Comic-Biber, Kennzahlen und Schnellaktionen auf grünem Hintergrund.
- Unter „WordPress“ führen direkte Links zum eigenen Profil und zur Benutzerverwaltung.

## 2.0.5

- Serientitel, Website-Identität und mobile Galerie-Einstellungen speichern beim Reiterwechsel. „Fertig“ übernimmt einen geänderten Bildausschnitt.
- Ein Herz neben der Versionsnummer öffnet den Spendenbereich. „WordPress“ steht vor „Datenschutz & Sicherheit“.

## 2.0.4

- Unter „Bildgrößen“ stehen die Einstellungen für Uploads und vorhandene Fotos vor der Auslieferung.

## 2.0.3

- Bilder ohne eigenen Alternativtext verwenden den Titel der Galerie. Der Galerie-Check zeigt diese Bilder mit einem Link zur Mediathek.
- Der Hinweis zum automatischen Speichern ist größer und kontrastreicher.

## 2.0.2

- Der Spendenbutton verweist direkt auf den offiziellen SmartBeaver-Spendenlink.

## 2.0.1

- Das Biber-Logo passt in die WordPress-Seitenleiste, auch wenn sie eingeklappt ist.

## 2.0.0

- Die MCP-Anbindung unter „Datenschutz & Sicherheit“ und im erweiterten Assistenten steuert den freigegebenen Lese- und Schreibzugriff auf Portfolio-Galerien und ausgewählte Einstellungen.
- Das farbige Biber-Maskottchen ist das offizielle SmartBeaver-Logo im Studio, in den WordPress-Menüs und als Ersatz-Website-Icon.
- Unter „System → SmartBeaver unterstützen“ lässt sich ein freiwilliger Spendenlink hinterlegen.
- Die WebP-Umwandlung führt durch Suche, Bildvergleich und Umwandlung mit Sicherungsoption.

## 1.20.0

- Ein einfacher und ein erweiterter Einrichtungsassistent erklären jede Einstellung und speichern den jeweiligen Fortschritt.
- SmartBeaver zeigt im WordPress-Dashboard Portfolio-Status, Serienentwürfe und häufige Aktionen an.
- „Clean up“ ist die Standard-Startansicht, solange keine andere Ansicht gespeichert ist.
- Das SmartBeaver-Symbol steht mit mehr Abstand rechts in der WordPress-Werkzeugleiste.

## 1.19.9

- Social-Media-Icons erscheinen ohne Klammern. Im Hauptmenü hat ihre Gruppe auf Desktop und Mobilgeräten mehr Abstand zu den Textlinks.
- Social-Media-Profile öffnen sich in einem neuen Tab.

## 1.19.8

- Der Bildausschnitt-Dialog lädt Fotos aus zugeordneten Galerien wieder und zeigt die Vorschauen für Startseite und Serien an.
- Bei der ersten Aktivierung auf einer Website mit WordPress-Standardlinks wird „Beitragsname“ verwendet. SmartBeaver deaktiviert neue Kommentare und Pingbacks als Voreinstellung.
- Der Menüpunkt „Kommentare“ und das Kommentarsymbol in der WordPress-Werkzeugleiste folgen dem SmartBeaver-Schalter für Kommentare und Pingbacks.
- Ohne eigenes Website-Icon erscheint das SmartBeaver-Icon im Tab und als PNG auf dem iPhone- und iPad-Home-Bildschirm.
- Die Turnstile-Einstellungen erklären den Schutz vor automatisiertem Spam. Der Galerie-Check ist zusätzlich unter „System“ erreichbar.
- Unter „System → Optimierung“ lässt sich WP Super Cache installieren, einrichten, leeren und im Website-Zustand prüfen. Kontaktformulare bleiben dynamisch.
- Veröffentlichte Portfolio-Startseiten und Serien haben ein abschaltbares Teilen-Menü mit Facebook, WhatsApp und E-Mail.
- Im Bereich „Website → Social-Media-Profile“ lassen sich sieben Profil-Links mit passenden Icons einzeln im Hauptmenü, Fußbereich und auf der Kontaktseite platzieren.

## 1.19.7

- Einrichtung und WordPress sind direkt im Obermenü erreichbar. Tracking und Turnstile stehen unter „Datenschutz & Sicherheit“.
- Die Seitenzuordnung richtet Auswahlfelder und Aktionen gleichmäßig aus. Bei „Shop / Kundengalerie“ erklärt ein Hinweis, wo die Pictrs-Adresse eingetragen wird.

## 1.19.6

- Impressum und Datenschutz übernehmen Schrift, Klammerstil, Hervorhebungen und den gewählten Menüstil in kleinerer Größe. Im automatischen Stil bleibt der Hintergrund transparent, die Schriftfarbe passt sich auf der Startseite an die Fotos an.

## 1.19.5

- Die Kontakt-Zeile unter Einrichtung legt einen zugeordneten Gutenberg-Entwurf mit SmartBeaver-Formular an und öffnet die Turnstile-Einstellungen. Für das Formular lässt sich eine eigene Empfängeradresse hinterlegen.
- Öffentliche SmartBeaver-Skripte werden komprimiert ausgeliefert. Der mobile Leuchttisch meldet das voraussichtliche Hauptbild bereits im HTML mit hoher Ladepriorität.
- Bei aktiver SmartBeaver-Typografie verwenden auch die über WordPress eingebundenen Theme-Schriften auf Portfolio-Seiten `font-display: swap`.

## 1.19.4

- Ein Impressums-Assistent erstellt aus Geschäfts-, Adress- und Kontaktangaben einen editierbaren Gutenberg-Entwurf auf Deutsch oder Englisch. Ohne bestehende Zuordnung wird der Entwurf direkt als Impressum hinterlegt.
- Direkte Rechtstextlinks stehen unten mittig in einer kleineren Variante des Menü-Stils mit 44 Pixel hohen Klickflächen.
- Portfolio-Seiten und Serien richten ihre maximale Inhaltsbreite an der Menüleiste aus.

## 1.19.3

- Veröffentlichte Impressums- und Datenschutzseiten sind über dezente Direktlinks am unteren Rand jeder Seite erreichbar. Impressumsentwürfe lassen sich in der Einrichtung erstellen.

## 1.19.2

- Fotos in der einspaltigen mobilen Galerie lassen sich antippen, um das Vollbild zu öffnen. Die Vollbild-Bedienelemente sind mindestens 44 Pixel breit.

## 1.19.1

- Die Startseite lädt das vollständige Galerie-CSS. Der mobile Menüknopf hat eine Mindestgröße von 44 × 44 Pixeln, und Galerielinks bleiben echte Links.
- Unter Website → Mobile Optimierung sind Menügröße, Linkziel der Startseitenfotos und die Vorschaugrößen erreichbar.
- Die SmartBeaver-Startgalerie übernimmt vorhandene Bilder und Leuchttisch-Einstellungen beim Öffnen in Gutenberg.
- Unter Seiten und Serien lassen sich das WordPress-Beitragsbild festlegen und fehlende responsive Kopien für das ausgewählte Bild ergänzen.

## 1.19.0

- Seriengalerien sind Gutenberg-Blöcke mit Mediathek, Reihenfolge, Layout und Spalten pro Gerät. Bestehende Serien zeigen ihren Galerieblock beim Öffnen, und der Editor und das Studio verwenden dieselbe Auswahl.
- Der WordPress-Customizer öffnet die SmartBeaver-Gestaltung mit denselben Einstellungen. Die Studio-Reiter erscheinen beim Laden in ihrer vorgesehenen Anordnung.
- Unter Website stehen einzelne Beispielseiten, WordPress-Einstellungen, Tracking und Turnstile bereit. Der Pictrs-Block bindet Shops und Kundengalerien bei Bedarf ein.
- Neue Galerie-Vorschauen mit 320 und 480 Pixeln Breite verbessern die mobile Bildauswahl. Der Leuchttisch priorisiert große sichtbare Fotos. Auf der Portfolio-Startseite wird das Layout-CSS im Dokument ausgegeben.
- Die WordPress-Ausgabe für robots.txt funktioniert auch mit einfachen Permalinks. Das Portfolio ergänzt bei Bedarf eine Meta-Beschreibung.

## 1.18.0 · 21.12.2026

- Im Ausschnitt-Dialog speichern die Pfeile den Fokuspunkt vor dem Bildwechsel. Ein eigener Knopf fügt das Foto direkt zur Startseite hinzu.
- Beim Ändern der Fenstergröße werden Aktualisierungen pro Bildaufbau gebündelt. So löst das Ausrichten der Galerie in WebKit keine wiederholten Größenmeldungen im selben Bildaufbau aus.

- Unter Website → Einrichtung lässt sich auf einer leeren Website ein Beispielportfolio veröffentlichen. Die Einrichtung setzt die WordPress-Startseite erst nach ausdrücklicher Bestätigung.
- Zwölf mitgelieferte CC0-Bilder stehen in der Mediathek zur Verfügung. Drei Beiträge mit je vier Bildern erscheinen im Untermenü. Die Seite News zeigt eine einspaltige Galerie.
- About, Contact mit E-Mail-Formular und ein im Footer verlinktes Musterimpressum ergänzen das Portfolio. Den Blindtext vor dem Einsatz ersetzen.

## 1.17.3 · 21.12.2026

- Das Biber-Symbol öffnet beim Darüberfahren ein Menü mit direkten Links zu allen verfügbaren Reitern. Die vier Bereiche und die Sprache entsprechen dem Studio.
- Auf Touchscreens öffnet ein Tipp das Menü. Per Tastatur öffnest du es mit der Eingabetaste und schließt es mit Escape.
- Im geöffneten Studio ist der aktive Reiter markiert. Ein Wechsel über die Werkzeugleiste nutzt dieselben Prüfungen und Speicherregeln wie ein Klick auf den Reiter.
- Seiten und Beiträge im Papierkorb verschwinden aus den Übersichten und dem Galerie-Check. Ihre Fotoauswahl bleibt für eine Wiederherstellung erhalten.
- Die WebP-Umwandlung prüft Dateikonflikte gebündelt und verarbeitet bis zu drei Fotos pro Anfrage. Unter „System → Optimierung“ lassen sich einzelne JPEG-Sicherungen nach Bestätigung löschen.

## 1.17.2 · 21.12.2026

- Das Biber-Symbol in der oberen WordPress-Werkzeugleiste führt direkt zu SmartBeaver. Wer die Website-Einstellungen verwalten darf, sieht es im Dashboard und beim Besuch der Website mit eingeblendeter Werkzeugleiste. Der Name bleibt als Tooltip und für Screenreader verfügbar.

## 1.17.1 · 21.12.2026

- WordPress sucht bei aktiver öffentlicher Ausgabe standardmäßig auf GitHub nach signierten Releases. Die automatische Installation lässt sich in der WordPress-Pluginliste pro Plugin einschalten.
- Die Versionsprüfung lädt nur eine kleine signierte Datei. Erst bei der Installation lädt SmartBeaver das passende ZIP und vergleicht es mit der signierten Prüfsumme.
- Eigene Updatequellen bleiben erhalten. Unter „System → Updates“ kannst du GitHub prüfen, eine andere Quelle wählen oder die Suche abschalten.

## 1.17.0 · 21.12.2026

- Mit Twenty Twenty-Five auf einer leeren Website starten. Unter „Website → Einrichtung“ eine leere Portfolio-Seite als Entwurf anlegen oder eine vorhandene Seite zuordnen. Die WordPress-Startseite bleibt unverändert.
- Eine eigene Impressumsseite mit frei wählbarem Linktext in der Fußzeile verlinken. Der Link kann auf der Portfolio-Startseite, den Unterseiten oder beiden erscheinen.
- GeneratePress und GenerateBlocks sind optional. Die Schriften bleiben standardmäßig beim Portfolio. Eine bestehende Synchronisierung wird beibehalten. Die Formularverwaltung erscheint nur bei aktivem Forms-Modul von GenerateBlocks Pro.

## 1.16.1 · 21.12.2026

- Einspaltige Galerien lassen sich pro Serie an Überschrift und Menü ausrichten. Auf dem Handy bestimmt der Menüknopf die rechte Bildkante. Die Option ist standardmäßig ausgeschaltet.

## 1.16.0 · 21.12.2026

- Im Vollbild mit dem Mausrad oder einer horizontalen Wischgeste vor- und zurückblättern.
- Auf der Startseite führt ein zweiter Klick auf das große Foto zur ersten passenden sichtbaren Serie oder zum neuesten passenden öffentlichen Beitrag. Die Einstellung für Seitenwechsel gilt auch hier.
- Neue Serien beginnen als WordPress-Beitragsentwurf. Bestehende Serien behalten ihren Typ.
- Unter System → Umwandeln lassen sich Seiten und Beiträge einzeln prüfen und mit gleicher ID umwandeln. Verknüpfte klassische Menüeinträge folgen dem neuen Typ.

## 1.15.0 · 21.12.2026

- Die Galerie ermittelt Vollbildvarianten gemeinsam und berücksichtigt weiterhin individuelle WordPress-Bildfilter.
- Bildgrößen-Check und WebP-Auswahl laden Mediendaten in Gruppen. Zu große Zielmaße werden bei der Neuberechnung früher übersprungen.
- Das Studio nutzt wiederkehrende Vorschaubilder mehrfach. Die Schriftauswahl erstellt ihre Vorschläge erst beim Öffnen.
- Auf dem Leuchttisch werden beim Prüfen des Kontrasts weniger Bildpositionen abgefragt. Die Anordnung bleibt erhalten.

## 1.14.1 · 20.12.2026

- Der freie Leuchttisch behält am Desktop beim Ändern der Fenstergröße seine Anordnung und die horizontale Position bei. Bis 700 px gilt weiterhin die Handyansicht.
- Die Tabletansicht richtet sich nach dem primären Eingabegerät. In der Studio-Vorschau lässt sich das Tablet weiterhin mit der Maus testen.

## 1.14.0 · 20.12.2026

- „Einzelbilder untereinander“ beschreibt die einspaltige Ansicht auf dem Handy.
- Auf beiden senkrechten Leuchttischen wechseln Besucher unten rechts zwischen Leuchttisch und Einzelbildern. Das funktioniert auch in der Handy- und iPad-Vorschau. Die gespeicherte Anordnung bleibt erhalten.

## 1.13.1 · 20.12.2026

- Beim Übernehmen eines vorhandenen Menünamens zeigt die Vorschau den aktuellen Seitentitel als Ausgangswert.

## 1.13.0 · 20.12.2026

- „Details anzeigen“ in der WordPress-Pluginliste öffnet die Funktionsübersicht, eine Anleitung zur ersten Serie, Antworten auf häufige Fragen und den Versionsverlauf in der gewählten Studio-Sprache.

- „Fotos hinzufügen“ erlaubt mehrere Fotos per Klick oder Tipp. Erneut antippen wählt ein Foto ab. Vorhandene Bilder behalten ihren Platz.
- Beim Umbenennen zeigt SmartBeaver die betroffene Seite und verknüpfte WordPress-Menüeinträge an. Du kannst einen Beitrag aus einem WordPress-Menü ausdrücklich mit auswählen. Die Umbenennung erfolgt erst mit „Menü speichern“.
- Einfache, gleichlautende Hauptüberschriften folgen dem Titel. Eigene Überschriften, Adressen und Veröffentlichungsstatus bleiben erhalten.

## 1.12.0 · 20.12.2026

- Auf der Startseite haben Handy und iPad im Hochformat je eine eigene Auswahl für den vertikalen Leuchttisch. „Frei“ erlaubt Überlagerungen, „Versetzt“ trennt die Fotos. Ohne Auswahl bleibt das bisherige Layout aktiv.
- In der Vorschau stehen auf dem Handy zwei bis vier, auf dem iPad drei bis fünf Fotos nebeneinander. Breite, Abstand und Neigung lassen sich pro Gerät einstellen. Ein Tipp aufs Foto öffnet das Vollbild.
- Die Ausschnittvorschau und die Bildauslieferung berücksichtigen das gewählte Layout und die Ausrichtung.

## 1.11.1 · 20.12.2026

- Fünf Vergleichsformate im Fokusdialog. Die Geräteansichten folgen auch der noch ungespeicherten Auswahl und Reihenfolge.
- Serie und Startseite lassen sich pro Foto getrennt steuern. Die Übersicht zählt gemeinsame Fotos einmal und weist Bilder ohne Serie und fehlende Größen aus.

## 1.11.0 · 20.12.2026

- Die Fokusvorschau zeigt die veröffentlichten Galerien des Fotos auf Desktop, iPad und Handy. Sie berücksichtigt Bildgrößen, Reihenfolge und eigene Serienlayouts.
- Beim Sortieren bleiben Bild, Auswahl und Ausschnitt-Schaltfläche zusammen.

## 1.10.3 · 20.12.2026

- Das Logo folgt der Überschrift der Datenschutzerklärung bei zentrierter Textspalte und nach dem Drehen des Geräts. Die Navigation behält ihre Position.

## 1.10.2 · 20.12.2026

- Das Logo folgt auf Unterseiten der linken Inhaltskante. Die Menüposition bleibt unabhängig von der Anzahl belegter Galeriespalten.

## 1.10.1 · 20.12.2026

- Die Startseitengalerie nutzt die ganze Fensterbreite. Pfeile und Umschalter bleiben mit Logo und Menü innerhalb der eingestellten Maximalbreite. Die Position berücksichtigt auch das offene Serienmenü.

## 1.10.0 · 20.12.2026

- Unter „Gestaltung → Hintergrund & Übergänge“ lassen sich Seitenwechsel, Vollbildfotos und Reiter im Studio getrennt einblenden. Je vier Vorgaben und ein Regler erlauben Zeiten von 0 bis 1.200 ms.
- Die Übergänge berücksichtigen reduzierte Bewegung. Ältere Designvorlagen behalten die aktuell eingestellten Zeiten bei.
- Studio- und Website-Sprache werden direkt bei der Auswahl gespeichert. Der aktuelle Reiter bleibt erhalten.
- Einheitliche Menüposition auf allen SmartBeaver-Seiten. Mittig oder rechts mit drei Breitenvorlagen und individuell einstellbarer Maximalbreite.

## 1.9.2 · 20.12.2026

- Auf Serienseiten steht das Menü ab 701 px mittig. Wenn rechts ganze Bildspalten frei bleiben, rücken Fotos, Überschrift und Kontaktbereich gemeinsam zur Mitte. Startseite und Handyansicht bleiben unverändert.

## 1.9.1 · 20.12.2026

- Beim Wechsel zwischen Raster und Layout behalten Fotos ihre Proportionen. Schnelles Umschalten übernimmt die laufende Bewegung und hält die Scrollposition beim Zurückwechseln.
- Hintergrund und Übergänge zeigen den Geltungsbereich der Regler. „Fotos mischen“ ist für beide Leuchttisch-Varianten gekennzeichnet.

## 1.9.0 · 20.12.2026

- Die Kopfzeile zeigt die Website und eine dezente Versionsangabe neben dem SmartBeaver-Schriftzug.

- Bildunterschriften lassen sich bei den Galerien mit einem Vollbildbeispiel einstellen. Die Updateansicht zeigt nur Produktname und Version.

- Der Galerieschalter zeigt Wäscheleine oder Exhibition passend zur Anordnung. Beide Leuchttische behalten ihre konfigurierten Texte und Symbole.
- Die Wäscheleine bietet eine freie Farbwahl, fünf Farbmuster und vier Clips sowie eine Variante ohne Clip.
- Die Standardabstände der Serien sind anfangs eingeklappt. Drei kurze Beispiele erklären die Schrifteinstellungen.

## 1.8.0 · 20.12.2026

- Menütexte lassen sich in Haupt- und Untermenü unabhängig bearbeiten, zurücksetzen und vor dem Speichern testen. Seitentitel und Adressen bleiben gleich.
- Die Menüstile Automatisch, Mattglas, Papier und Tusche ergänzen Einstellungen für Rand, Deckkraft, Unschärfe, Farben, Abstände und Klammern.
- Die Seitenübersicht gruppiert Inhalte und zeigt Miniaturen, Pfade, Status und Fotozahlen. Eine Grafik erklärt die Formularposition. Die Auswahl lässt sich vor der Bestätigung filtern.
- Beispiele für Handy, Tablet und Desktop erklären die Bildbreiten. Neue Uploads, zusätzliche Kopien und die Prüfung großer Originale sind getrennt.
- „Ausschnitt“ zeigt die Bildwirkung in drei Formaten. Der Motivpunkt lässt sich mit Maus, Touch oder Reglern versetzen.

## 1.7.1 · 20.12.2026

- Die Formularauswahl und die Bestätigung zeigen die WordPress-ID und bei veröffentlichten Inhalten den Pfad. So lassen sich gleichnamige Seiten und Beiträge unterscheiden.

## 1.7.0 · 20.12.2026

- Unter Website → Kontaktformulare fügt eine Mehrfachauswahl native GenerateBlocks-Formularblöcke am Ende von Seiten und Beiträgen ein. Die Auswahl wird ausschließlich nach Bestätigung angewendet. Das Update selbst ändert keine Inhalte.
- Bereits vorhandene Formulare bleiben erhalten. Die bisherige automatische Einbindung lässt sich in einen Editorblock umwandeln. Der Spam-Schutz hat einen eigenen Bereich.

## 1.6.1 · 20.12.2026

- Website → Bildgrößen → Auslieferung zeigt die Größen für Startseite, Serienstandard und einzelne Serien. Bei den Layouts bleiben Verfügbarkeit, Warnungen und ein direkter Link zur Auswahl.
- Unter Galerien & Reihenfolge lassen sich alle ausgewählten Fotos einer Serie zur Startseite hinzufügen oder von dort entfernen. Die Serien selbst bleiben unverändert.

## 1.6.0 · 20.12.2026

- Kleine Layoutskizzen zeigen die vier Anordnungen der Startseite sowie Masonry und Raster bei den Serien direkt bei der Auswahl.

- Die Serienvorschau zeigt den Standard oder eine einzelne Serie mit Reglern für Spalten, Bildabstände und Ränder. Änderungen lassen sich vor dem Speichern ins Formular übernehmen.
- „Standard auf alle Serien anwenden“ entfernt individuelle Layouts, Bildgrößen und Abstände. Vor dem Speichern kann der Schritt rückgängig gemacht werden.
- Leuchttisch „Frei“ bewahrt auf dem Tablet das Seitenverhältnis der Aufnahmen. Hoch- und Querformat haben eigene Bildanordnungen.

## 1.5.0 · 20.12.2026

- Die Navigation ordnet die Werkzeuge unter Portfolio, Gestaltung, Website und System ein. Bestehende Direktlinks bleiben gültig. Die Live-Vorschau ist in der ersten Zeile erreichbar.
- Unter Gestaltung → Galerielayouts lassen sich Startseite und Serien getrennt bearbeiten. „Layout ausprobieren“ öffnet den gewählten Entwurf. Die Übernahme ins Formular und das Speichern bleiben getrennt.
- Exhibition zeigt die Fotos der Startseite horizontal auf einer Mittelachse, auf dem Handy untereinander. Wandfarbe, Rahmen, Werknummern, Beschriftung, Bildhöhe, Zwischenraum und Passepartout sind wählbar. Der Wechsel zu Clean up und zurück erhält die bisherige Bildauswahl.
- Vorhandene Layouts bleiben beim Update unverändert.

## 1.4.0 · 20.12.2026

- Unter „Masonry & Raster“ im Abschnitt „Startseite · Shuffle“ zwischen freiem Leuchttisch, versetzten Reihen und Wäscheleine wählen. Größe, Abstand und Neigung einstellen. Der Durchhang gilt für die Wäscheleine.
- „Shuffle ausprobieren“ öffnet die Startseite mit Reglern. „Schließen“ verwirft den Versuch. „Ins Formular übernehmen“ kopiert die Werte. Mit „Galerieeinstellungen speichern“ oder beim Reiterwechsel werden die Werte gespeichert.
- Die bisherige Anordnung bleibt voreingestellt. Auf dem Handy hängen die Fotos der Wäscheleine untereinander. Der Wechsel zwischen Handy und Desktop erhält den Bildfokus.

## 1.3.0 · 20.12.2026

- Unter Serien neue WordPress-Entwürfe anlegen, Titel ändern und nach der Bildauswahl veröffentlichen. Die bestehende Navigation und die Galeriezuordnungen bleiben erhalten.
- Der Galerie-Check nennt leere Auswahlen, ungültige Zuordnungen, nicht verfügbare Bildgrößen und fehlende Alternativtexte. „Live-Vorschau“ öffnet die zugehörige Seite.
- Verlauf speichert ab der ersten Änderung bis zu zehn frühere Stände je Galerie und für das globale SmartBeaver-Design. Das Wiederherstellen ändert die öffentliche Ausgabe. Die Galerie wird dabei zur manuellen Auswahl.
- Unter Galerien → Fokus per Klick oder Regler den Bildausschnitt für alle SmartBeaver-Galerien dieses Fotos ausrichten. Bereits beschnittene Bilddateien bleiben beschnitten.
- Bis zu 30 Designs mit Hintergrundbild, Schriften, Farben und globalem Raster lokal speichern, laden und mit „Vorlage anwenden“ übernehmen. Der portable JSON-Export lässt Bild-IDs aus.
- Unter Updates eine signierte .update.json als Einzelpaket oder eine HTTPS-Adresse mit dieser Datei hinterlegen. Die Adresse muss jeweils die aktuelle signierte Version liefern. WordPress prüft neue Releases bei seiner Updatesuche. Automatische Installation in der Pluginliste aktivieren. Ohne konfigurierte Quelle gibt es keinen externen Abruf. Der manuelle ZIP-Upload bleibt verfügbar.

## 1.2.14 · 20.12.2026

- Die WordPress-Pluginliste, das SmartBeaver-Dashboard und die URLs für CSS und JavaScript nutzen dieselbe Version aus dem Plugin-Header. Im Dashboard steht zusätzlich die Variante.
- Galerien behalten ausgelassene Auswahlen. Veraltete Formulare und ungültige Bildlisten werden abgewiesen. Bei einem Konflikt die Seite neu laden und die gewünschte Auswahl erneut prüfen.
- Beim Reiterwechsel bestätigt der Server das Speichern direkt. Der reguläre Speichern-Knopf verwendet weiterhin die WordPress-Weiterleitung.
- Vorlagen akzeptieren geerbte Schriftfamilien, Standardgewichte und längere Listen der Bildgrößen. Aus dem Raster öffnet die Vorschau bei vorhandenen Serien eine Serie.
- Bildinformationen werden gebündelt abgerufen. Auch die automatische Bildwahl berücksichtigt die eingestellten Spalten und die mobile Startseitenbreite.
- Die mobile Fotoliste überspringt inaktive Links bei der Tastaturnavigation. Escape stellt beim Schließen des Menüs den Fokus wieder her.
- Schlägt das Speichern der WebP-Linktabelle fehl, versucht das Plugin, JPEG-Pfade, MIME-Typ und Bildmetadaten wiederherzustellen. Bei unvollständiger Wiederherstellung bleiben beide Dateisätze erhalten.

## 1.2.13 · 19.12.2026

Vorheriger lokaler Stand mit einstellbaren Positionen für Galeriepfeile und Ansichtswechsel.
