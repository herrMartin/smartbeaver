# SmartBeaver · Anleitung

Diese Anleitung gilt für **SmartBeaver 2.3.12**. Das WordPress-Plugin richtet ein Fotografie-Portfolio ein. Du kannst Fotos importieren, zu Serien zusammenstellen und als Galerien oder Bilderpaare präsentieren.

Die Ansicht **Einfach** zeigt die häufigsten Aufgaben. Wähle **Website verbessern**, um Bilder und Verweise zu prüfen. Unter **Alle Einstellungen** findest du die vollständige Navigation mit den in dieser Anleitung genannten Bereichen. Die Auswahl wird für dein Benutzerkonto auf dieser Website gespeichert.

Du brauchst WordPress ab **7.1**, PHP ab **8.0** und die Berechtigung, Plugins zu installieren. SmartBeaver unterstützt klassische Themes und Block-Themes. GeneratePress und GenerateBlocks sind optional.

- [Live-Demo](https://mpp-service.de/)
- [Screenshots zu Einstellungen, Bildausschnitt und Teilen-Vorschau](SETTINGS-SCREENSHOTS.md) (englische Oberfläche)
- [120 Fotos in Twenty Twenty-Five · JPEG und SmartBeaver-WebP im Vergleich](https://mpp-service.de/performance/#de-bildvergleich)
- [Performance-Messungen und Hinweise zur Optimierung](PERFORMANCE.md) (Englisch)

Bei neuen Installationen bleiben SVG-Uploads, zusätzliche Galeriegrößen für allgemeine Uploads und Eingriffe ins Ladeverhalten zunächst ausgeschaltet. Bestehende Einstellungen haben Vorrang. Bestätige eine unklare Datenübernahme nur dann, wenn du SmartBeaver bereits verwendet hast.

Beim Bearbeiten und Konvertieren vorhandener Bilder bleiben die früheren Dateien unter ihren bisherigen Adressen öffentlich erreichbar und benötigen zusätzlichen Speicherplatz. Die Mediathek verwendet die neue Version unter derselben Medien-ID. Diese früheren Dateien bleiben auch bei Löschung der neuen Version bestehen. Beim Neuimport über SmartBeaver kann eine hochgeladene JPEG- oder PNG-Datei direkt in WebP umgewandelt werden.

## Welche Plugins kann SmartBeaver ersetzen?

Für ein Fotoportfolio übernimmt SmartBeaver diese Aufgaben direkt in WordPress. Wähle eine Funktion, um die passende Ansicht im Studio zu sehen.

| Typisches Zusatzplugin | In SmartBeaver enthalten |
| --- | --- |
| [Fotogalerie & Portfolio](https://mpp-service.de/settings/#de-shot-galleries) | Sortiere Fotos in Serien und zeige sie im Raster, als Bilderpaare oder in einer von vier weiteren Ansichten. |
| [Lightbox](https://mpp-service.de/settings/#de-shot-gallery-layouts) | Öffne ein Foto im Vollbild und blättere per Wischgeste oder Pfeiltaste durch die Serie. |
| [WebP-Konverter](https://mpp-service.de/settings/#de-shot-import-settings) | Geeignete JPEGs und PNGs werden beim Import automatisch in WebP umgewandelt, sofern der Server WebP unterstützt. |
| [Bildgrößen & Vorschaubilder](https://mpp-service.de/settings/#de-shot-image-sizes) | Erzeuge beim Upload passende Größen für Handy, Tablet und Desktop. Fehlende Vorschauen kannst du später ergänzen. |
| [Fokuspunkt & Zuschnitt](https://mpp-service.de/smartbeaver/#fokus) | Setze den Fokus einmal und vergleiche den Ausschnitt in sieben Formaten. |
| [Stapelimport](https://mpp-service.de/settings/#de-shot-import-results) | Verteile die Fotos eines ganzen Ordners auf mehrere Galerien und prüfe die Zuordnung vor dem Speichern. |
| [Menü-Icons & Untermenüs](https://mpp-service.de/settings/#de-shot-navigation-menu) | Ordne ganze Menüäste neu und zeige Symbole oder eigene Bilder mit oder ohne Text an. |
| [Lokale Schriften](https://mpp-service.de/settings/#de-shot-fonts) | Lade eigene WOFF2-Schriften hoch und passe die Schriftgröße für kleine und große Bildschirme an. |
| [Social-Media-Profile](https://mpp-service.de/settings/#de-shot-social-media) | Verlinke deine Profile und bereite als Administrator einen Beitrag mit Foto, Text und Link vor. |
| [Einfaches Kontaktformular](https://mpp-service.de/settings/#de-shot-spam-protection) | Empfange über die Kontaktseite eine E-Mail-Adresse und eine Nachricht. Ein verstecktes Feld hilft gegen Bots. |
| [Seiten- und Beitragsumwandlung](https://mpp-service.de/settings/#de-shot-convert) | Wechsle nach einer Vorschau zwischen Seite und Beitrag. Die Galerie bleibt zugeordnet. |

**Wofür brauchst du noch einen Dienst oder ein Plugin?** Für Umami, Matomo und Google Analytics 4 ist die Einbindung inklusive Zustimmung integriert. Die Auswertung liefert der jeweilige Anbieter. Für den zusätzlichen Spamschutz mit Cloudflare Turnstile brauchst du eigene Schlüssel. Seiten-Caching erfordert weiterhin ein Cache-Plugin wie WP Super Cache oder eine Lösung deines Hosters.

Prüfe vor dem Abschalten eines Plugins, ob andere Seiten noch dessen Blöcke, Formulare oder Shortcodes verwenden.

## Installation und erste Schritte

1. Sichere deine Website. Lade das Plugin-ZIP unter **Plugins → Installieren → Plugin hochladen** hoch und aktiviere SmartBeaver. Verwende pro Website eine SmartBeaver-Ausgabe.
2. Öffne in der WordPress-Seitenleiste **SmartBeaver**. Das Biber-Symbol oben in der Werkzeugleiste bietet Direktlinks ins Studio. Fahre mit der Maus darüber, tippe es an oder öffne das Menü per Eingabetaste. Mit Tab wechselst du zwischen den Links. Escape schließt das Menü.
3. Öffne **Einrichtung**. Der **Einrichtungsassistent** führt durch die wichtigsten Aufgaben. Über **Leere Portfolio-Seite anlegen** erstellst du direkt den zugeordneten Entwurf „Portfolio“. Du kannst unter **Portfolio-Startseite** auch eine vorhandene Seite auswählen und **Zuordnung speichern**.
4. Öffne **Portfolio → Galerien & Reihenfolge**, wähle **Startseite** und füge einige Fotos hinzu. Sortiere sie und klicke auf **Änderungen speichern**. Auf der Portfolio-Startseite erscheint die ausgewählte Galerie. Auf Serienseiten bestimmt der Galerieblock ihre Position.
5. Lege unter **Gestaltung → Galerielayouts → Vollbild** ein erstes Layout fest. Öffne **Layout ausprobieren** und prüfe Desktop, Tablet und Handy. Übernimm die Vorschauwerte und speichere die Galerieeinstellungen.
6. Bearbeite und veröffentliche die Portfolio-Seite in WordPress. Wenn sie die Startseite der ganzen Website werden soll, wähle sie unter **Einstellungen → Lesen** als statische Startseite aus. Du findest dieselbe Einstellung im Studio unter **WordPress → WordPress-Einstellungen**.
7. Passe das Menü unter **Website → Navigation** an und prüfe das Portfolio als abgemeldeter Besucher. Mit **System → Galerieauswahl prüfen** findest du unter anderem fehlende Bilddateien und automatisch erzeugte Alternativtexte.

### Mit Beispielbildern starten

Auf einer leeren Website kannst du unter **Einrichtung → Mit einem Beispielportfolio starten** den Bestätigungshaken setzen und auf **Beispielportfolio veröffentlichen** klicken. Damit werden sofort fünf Seiten und drei Beiträge veröffentlicht und die Startseite festgelegt.

- Unter **Portfolio → Galerien & Reihenfolge** tauschst du die [zwölf CC0-Beispielfotos](CREDITS.md) aus. Die Beiträge **post1**, **post2** und **post3** enthalten je vier Bilder.
- **News** hat eine eigene einspaltige Galerie. **About** und **Contact** bearbeitest du im WordPress-Editor.
- **Contact** verwendet das integrierte Kontaktformular. Prüfe den Mailversand an die WordPress-Administrationsadresse und ersetze den Blindtext im Impressum.

## Fotos importieren und Galerien anlegen

### SVG-Dateien in der Mediathek

Bei Neuinstallationen ist die SVG-Freigabe ausgeschaltet. Bei aktivierter Freigabe beträgt die voreingestellte Höchstgröße **512 KiB**. Die Mediathek zeigt Vorschauen. Gespeicherte Einstellungen bleiben beim Update erhalten. Unter **Einstellungen → SmartBeaver · SVG** kannst du Uploads abschalten, auf Administratoren beschränken, die Vorschau ändern oder ein Limit zwischen 32 und 2048 KiB festlegen. Eine Multisite muss SVG auch im Netzwerk erlauben.

Lade statische SVG-Dateien über **Medien → Mediendatei hinzufügen** hoch. Die Dateien werden als Vektorgrafiken gespeichert. Der Fotoimport und die WebP-Konvertierung bleiben getrennt. SmartBeaver verwendet enshrined/svg-sanitize 1.1.1 und akzeptiert zusätzlich nur eine eingeschränkte Auswahl statischer Elemente. Entfernte Inhalte können die Darstellung verändern. Prüfe deshalb nach dem Upload die Vorschau. Exportiere komplexe Logos mit Präsentationsattributen und ohne CSS, externe Referenzen, eingebettete Bilder, Animationen oder DTD. SVGZ wird nicht unterstützt.

Die Vorschau lädt die Grafik als Bild. Bereits vorhandene Dateien werden nicht nachträglich bereinigt. Bei deaktivierter Upload-Funktion verwaltet SmartBeaver die Upload-Berechtigung für SVG nicht. Andere Plugins können eigene Freigaben vornehmen.

### Migrationsassistent für die Mediathek

#### FileBird-Galerien in bestehenden Beiträgen und Seiten übernehmen

1. Sichere Datenbank und Uploads. Lass FileBird aktiv. Öffne **Werkzeuge → SmartBeaver · Migration → Galerien prüfen**. Du brauchst Administratorrechte, Zugriff auf die jeweiligen Inhalte und die WordPress-Berechtigung für ungefiltertes HTML. Die Prüfung verändert keine Beiträge.
2. Kontrolliere die Treffer über **Ansehen**. Wähle **Übernehmen** für einen Beitrag oder **Alle geprüften Galerien übernehmen** für den Stapel. Nach Bestätigung ersetzt SmartBeaver alle unterstützten FileBird-Galerien je Beitrag an ihrer bisherigen Position. Lass den Tab offen. Nach einer Unterbrechung starte erneut **Galerien prüfen**. Bereits übernommene Beiträge werden erkannt.
3. SmartBeaver gleicht die FileBird-Ausgabe mit den Ordnern und lokalen Bilddateien ab. Die Bildreihenfolge, Verlinkung, Alternativtexte, Bildunterschriften und Layoutangaben bleiben im WordPress-Block **Individuelles HTML** erhalten. Die Bilder bleiben in der Mediathek. Die Liste ist fest und übernimmt spätere Ordneränderungen nicht automatisch.
4. Bei Links zur Mediendatei übernimmt SmartBeaver auch die FileBird-Lightbox. Prüfe nach der Übernahme den Bildwechsel, Zoom und die Vollbildansicht. Bei anderen Lightbox-Verlinkungen, fehlenden Dateien, aktiver Bearbeitung, geschützten Inhalten, Sonderinhalten oder unklaren Zuordnungen bleibt der ganze Beitrag unangetastet. Pro Beitrag gelten maximal 1.000 Bilder und 4 MiB Inhalt vor und nach der Umwandlung.
5. Über **Originaltext herunterladen** bekommst du den gesicherten Beitragsinhalt. **Original wiederherstellen** funktioniert bei unverändertem Inhalt und passender FileBird-Ausgabe. Aktiviere dafür FileBird wieder. Spätere Änderungen werden nicht überschrieben.
6. Prüfe das Ergebnis auf der Website. SmartBeaver meldet offene Verweise in aktuellen WordPress-Inhalten, Text-, HTML- und Block-Widgets sowie typischen Zusatzfeldern. Prüfe auch eigene Templates, externe Erweiterungen und die weitere Nutzung der Ordnerverwaltung. Erst dann kannst du FileBird selbst deaktivieren. Lösche die Ordnerdaten nicht, solange du zur ursprünglichen Fassung zurückkehren möchtest.

**Lightbox mit der Tastatur bedienen** · Wähle ein Bild mit Tab und öffne es mit Enter. Mit ← und → wechselst du das Bild, auch wenn sich die Lightbox gerade öffnet. Tab und Umschalt+Tab wechseln zwischen den Bedienelementen. Esc schließt die Lightbox und setzt den Fokus zurück auf das gewählte Bild. Bereits übernommene Galerien musst du dafür nicht erneut importieren.

#### Ordner als neue Serien importieren

Öffne **Portfolio → Bilder importieren → Migrationsassistent** oder **Werkzeuge → SmartBeaver · Migration**. Du benötigst die Rechte zum Verwalten der Website, Hochladen von Medien und Bearbeiten von Beiträgen.

1. Wähle eine Quelle. SmartBeaver liest die lokalen Tabellen von FileBird, die Medientaxonomie von Folders (Premio) und die Medienkategorien von Enhanced Media Library. Auch nach einer Deaktivierung können diese Daten noch vorhanden sein. Für Real Media Library muss das Plugin aktiv sein.
2. Prüfe je Ordner oder Kategorie die Bildanzahl, den Zielnamen und die Ausnahmen. Schriftdateien, SVGs, fehlende Medieneinträge und lokal nicht verfügbare Originale werden übersprungen. Einzelne leere Ordner lassen sich auswählen. Ordner mit ausschließlich ungeeigneten Dateien oder mehr als 300 Fotos bleiben ausgenommen.
3. Markiere einzelne Einträge oder alle mit Fotos. Die Auswahl erzeugt unveröffentlichte Beiträge. Unterordner werden eigenständige Serien. Ein Bild kann in mehreren Serien vorkommen. Die vorhandenen Mediendateien bleiben unverändert. Real Media Library liefert seine Reihenfolge, die übrigen Quellen verwenden aufsteigende Medien-IDs.
4. Über **Ergebnis neu prüfen** siehst du die Beitrags-IDs. Kontrolliere die Entwürfe unter **Serien verwalten**, bevor du sie veröffentlichst. Bei geänderten Ordnern oder Teilentwürfen prüfe die Zuordnung manuell.

Bereits importierte Quellen und gleichnamige Serien mit identischer Bildfolge werden übersprungen. Bei abweichendem Inhalt erhält die neue Serie einen Namenszusatz. Die Quellzuordnungen und die Startseitenauswahl bleiben erhalten. Spätere Änderungen werden nicht synchronisiert.

### Dateien, Ordner und Mediathek

Beim Hochladen wandelt SmartBeaver geeignete JPEG- und PNG-Dateien automatisch in WebP um. WordPress erzeugt die eingestellten Bildgrößen für Smartphone, Tablet und Desktop. So können deine Galerien mit weniger Daten schneller laden. Dafür brauchst du kein zusätzliches Bildoptimierungs-Plugin.

Welche Größen erstellt werden, hängt von der Auflösung des Fotos und deinen Einstellungen unter **Optimierung → Bildgrößen** ab. Die WebP-Umwandlung setzt voraus, dass dein Server sie unterstützt. Ist eine sichere Umwandlung nicht möglich, bleibt das Dateiformat erhalten. Fotos aus der Mediathek werden beim Auswählen nicht erneut konvertiert. Bewahre die Originaldateien bei dir auf. Nach erfolgreicher Umwandlung kann die WebP-Datei das hochgeladene JPEG oder PNG auf dem Server ersetzen.

1. Öffne **Portfolio → Bilder importieren**. Ziehe Dateien auf **Fotos hier ablegen**, klicke auf **Fotos hochladen** oder wähle **Aus der Mediathek**. Wenn dein Browser die Ordnerauswahl unterstützt, erscheint auch **Ordner hochladen**.
2. Unter **Bildgröße, Qualität & Upload** kannst du WebP-Höhe, Qualität, Imagick-Komprimierung und parallele Uploads einstellen. Die Anzeige nennt die WebP-Unterstützung des Servers. Der Import zeigt pro Datei den Fortschritt und die Größenänderung sowie am Ende die addierten Dateigrößen.
3. Neue Dateien landen beim Hochladen in der Mediathek. Markiere die Fotos im Import und wähle ihre Zielgalerien. **Passende Ordner zuordnen** ordnet offene Fotos bestehenden Serien zu, wenn Ordner und Serie gleich heißen. Prüfe die Zuordnung vor dem Speichern.
4. Fehlt eine Serie, gib einen Titel ein und wähle **Als Entwurf vormerken**. Klicke auf **Zuordnungen prüfen**, kontrolliere die geplanten Ziele und wähle **Zuordnungen speichern**. Bei einer veröffentlichten Galerie werden die Fotos dadurch öffentlich sichtbar. Eine neue Serie als Entwurf veröffentlichst du anschließend separat in WordPress.

Unter **Portfolio → Serien** kannst du ebenfalls eine neue Serie als Beitragsentwurf anlegen oder bestehende Seiten und Beiträge zuordnen. Dort sowie unter **Website → Seiten** wählst du bei Bedarf ein Beitragsbild aus. **Fehlende Größen ergänzen** erstellt die benötigten Kopien für das ausgewählte Beitragsbild.

![Mehrere Fotos einem Ziel zuordnen](assets/settings/import-results.jpg)

### Galerien durchsuchen und sortieren

1. Öffne **Portfolio → Galerien & Reihenfolge**. Wähle die Galerie in der Liste oder nutze **Galerie suchen**. Über die Fotozahl unter **Website → Seiten** gelangst du direkt zur jeweiligen Galerie.
2. Klicke auf **Fotos hinzufügen** und wähle in der Mediathek ein oder mehrere Bilder aus. Bestätige mit **Auswahl hinzufügen**. Bereits enthaltene Fotos behalten ihren Platz.
3. Suche Fotos nach Name oder Nummer. In großen Galerien kannst du zwischen Seiten mit bis zu 48 Fotos blättern oder **Alle** anzeigen. Soll die Reihenfolge per Ziehen geändert werden, leere zuerst die Fotosuche.
4. Markiere mehrere Fotos per Klick oder mit Umschalt für einen Bereich. Wähle eine Aktion, etwa **An den Anfang**, **In Galerie kopieren**, **In Galerie verschieben** oder **Aus Galerie nehmen**. Klicke auf **Anwenden**. Mit **Rückgängig** lässt sich der letzte Schritt vor dem Speichern zurücknehmen. **Aus Galerie nehmen** ändert die Zuordnung in der Galerie. Das Foto bleibt in der Mediathek.
5. Klicke auf **Änderungen speichern**. Über **Startseite** am Foto oder **Alle auf Startseite zeigen** kannst du Serienfotos zusätzlich zur Startgalerie nehmen. Dieselbe Medien-ID erscheint in der Startgalerie einmal. **Von Startseite nehmen** ändert nur diese zusätzliche Auswahl. Unter **Bilder ohne Galerie** lassen sich mehrere noch nicht zugeordnete Fotos gemeinsam hinzufügen.

![Galerien durchsuchen und Fotos gemeinsam sortieren](assets/settings/galleries.jpg)

### Bildausschnitte und Beschriftungen

Wähle am Foto **Mehr → Bildausschnitt**. Ziehe den Fokuspunkt auf das Hauptmotiv und vergleiche die Formatvorschauen. Der Zuschnitt gilt für die Darstellung. Das Original bleibt erhalten. Du kannst Modell- und Serienname am selben Foto pflegen und die Sichtbarkeit im Beitragseditor steuern.

![Der Fokuspunkt bewegt sich zwischen zwei Blüten. Sieben Formate zeigen die Veränderung gleichzeitig.](assets/settings/focus-formats.gif)

[Am Foto ausprobieren](https://mpp-service.de/smartbeaver/#fokus) · [Video im Hochformat](assets/social/SmartBeaver-Fokus-9x16-DE.mp4) · [Die Einstellungen im Studio](assets/settings/crop-formats.jpg)

**Fertig** und die Pfeile zum vorigen oder nächsten Foto speichern Fokuspunkt und Beschriftung. Wenn ein Schieberegler den Tastaturfokus hat, verstellen die Pfeiltasten den Regler. **Zur Startseite hinzufügen** speichert diese Ergänzung sofort. Andere Änderungen in der Galerie übernimmst du über **Änderungen speichern**.

## Startseite im Vollbild gestalten

Öffne **Gestaltung → Galerielayouts → Vollbild**. Mit **Primär · beim Öffnen** legst du fest, welche Ansicht Besucher zuerst sehen. Unter **Sekundär · optional** wählst du eine zweite Ansicht oder **Kein zweites Layout**. Bei zwei Ansichten wechselt ein Schalter zwischen ihnen. Mit **Layouts tauschen** änderst du die Reihenfolge.

| Layout | Darstellung |
| --- | --- |
| Clean Up | Ordnet Fotos im Raster oder in der Masonry-Ansicht an. Du kannst Scrollrichtung, Reihen und Bildformat einstellen. |
| Leuchttisch | Legt die Fotos wie leicht gedrehte Abzüge aus. |
| Versetzte Reihen | Ordnet Abzüge versetzt mit Platz zwischen den Bildern an. |
| Wäscheleine | Zeigt Fotos mit Klammern an einer Leine. Neigung und Durchhang sind einstellbar. |
| Ausstellung | Zeigt gerahmte Fotos mit Passepartout und optionaler Nummer oder Bildunterschrift. |
| Bilderpaare | Zeigt jeweils zwei eigens dafür ausgewählte Fotos. |

Über **Layout ausprobieren** testest du die Ansichten für Desktop, Tablet und Handy. **Ins Formular übernehmen** überträgt die Vorschauwerte in den Reiter. **Galerieeinstellungen speichern** übernimmt sie für die Website. Für den Leuchttisch und die versetzten Reihen kannst du die senkrechte Darstellung auf dem Handy und auf dem iPad im Hochformat anpassen. Prüfe dabei die Zahl der Spalten, Bildgröße, Abstände und Neigung.

Wenn du von einer früheren Ausgabe aktualisierst, gelten die bisherigen Startseiten- und Geräteoptionen bis zum Ändern der Layouts. Du kannst die Startseiten-Layouts auch im WordPress-Block **SmartBeaver-Startgalerie** unter **Galerielayout** bearbeiten. Dort speicherst du Änderungen mit der Seite. Die Blockposition wird beim Speichern der Seite übernommen.

Für Clean Up kannst du die Originalformate direkt anzeigen oder das Vollbild-Standardformat übernehmen. Dort stehen das Originalformat, eine automatische Auswahl aus freigegebenen Seitenverhältnissen und ein festes Format zur Verfügung. Beim Layout **Ausstellung** laufen die Fotos auf schmalen Geräten untereinander. Auf größeren Geräten kannst du die Abzüge mit den Pfeilen durchgehen. Fokussiere ein Bild per Tab und öffne es mit der Eingabetaste.

![Alle sechs Vollbildlayouts mit erster und optionaler zweiter Ansicht](assets/settings/gallery-layouts.jpg)

### Bilderpaare für die Startseite

1. Öffne **Portfolio → Galerien & Reihenfolge → Bilderpaare bearbeiten**.
2. Klicke auf **Paar hinzufügen** und wähle das linke und rechte Foto. Über **Mehrere Fotos wählen** oder **Startseitenfotos übernehmen** kannst du mehrere Paare vorbereiten. Ergänze bei einer ungeraden Bildzahl das noch fehlende Foto.
3. Gib den Paaren bei Bedarf Titel, tausche die Seiten eines Paars und sortiere die Paare.
4. Klicke auf **Bilderpaare speichern**. Wähle unter **Gestaltung → Galerielayouts → Vollbild** als primäres oder sekundäres Layout **Bilderpaare**. Speichere die Galerieeinstellungen. Die Ansicht zeigt die vollständigen Paare. Die normale Startgalerie hat eine eigene Fotoauswahl.

![Drei benannte Paare mit jeweils zwei Fotos](assets/settings/picture-pairs.jpg)

### Texte, Symbole und Position des Galerieschalters

Unter **Gestaltung → Hintergrund & Übergänge** wählst du im Bereich für den Galerieschalter die Beschriftung auf Deutsch und Englisch, ein Symbol oder ein eigenes Zeichen wie ✦ und die Größe zwischen 12 und 48 px. Die Vorschau folgt der gewählten Website-Sprache. Speichere die Änderungen gemeinsam mit dem Hintergrund.

Für Galerieschalter und Galeriepfeile kannst du die Ecke sowie den horizontalen und vertikalen Randabstand getrennt einstellen. Bei Bilderpaaren stehen die Bedienelemente direkt unter den Fotos.

## Serien anzeigen

### Galerie im Seiten- oder Beitragseditor

Öffne eine zugeordnete Serie im WordPress-Editor. Mit dem Block **SmartBeaver-Seriengalerie** legst du die Position zwischen anderen Blöcken fest. Speichere die Seite oder den Beitrag. Für eine einspaltige Serie kannst du **Einspaltige Galerie am Menü ausrichten** aktivieren. Dann beginnt die Galerie an der Überschrift und reicht bis zum Menü oder mobilen Menüknopf.

Unter **Gestaltung → Galerielayouts → Serien** stellst du die normale Serienansicht ein. Masonry erhält die Bildproportionen. Das Raster verwendet quadratische Ausschnitte. Spaltenzahlen lassen sich für Desktop, Tablet und Handy getrennt wählen. Tablet und Desktop teilen sich die Abstände. Einzelne Serien können unter **Serien und Abweichungen** eigene Werte erhalten. Leere Felder erben den zentralen Wert. Mit **Standard auf alle Serien anwenden** setzt du die individuellen Werte zurück. Nutze bei Bedarf **Rückgängig**, bevor du speicherst oder den Reiter wechselst.

### Eine Serie mit einem oder zwei Vollbildlayouts öffnen

1. Öffne die Serienkarte unter **Portfolio → Serien** oder **Website → Seiten** und aktiviere **Vollbild**. Beide Übersichten bearbeiten dieselbe Einstellung.
2. Wähle unter **Primär · beim Öffnen** eine der sechs Ansichten. Wähle unter **Sekundär · optional** eine andere Ansicht oder **Kein zweites Layout**. Bei zwei Ansichten kannst du sie mit **Layouts tauschen** umdrehen.
3. Öffne **Vorschau** auf der Serienkarte. Die Serie braucht ausgewählte Fotos und ihre Seriengalerie. Im Serienlayout **Bilderpaare** bilden aufeinanderfolgende Fotos je ein Paar. Ein letztes einzelnes Foto erscheint auch für sich.

Beim Öffnen eines einzelnen Fotos kannst du mit Pfeiltasten, Mausrad oder Wischgeste durch die Bilder blättern. Unter **Galerielayouts → Serien** lässt sich der Rundlauf durch alle öffentlichen Menüserien ein- und ausschalten. Wenn neben dem Bildzähler ein Link angezeigt wird, gelangst du vom Startseitenfoto zur passenden öffentlichen Serie oder zu einem Beitrag mit demselben Foto.

![Serienkarten mit eigener Vollbildauswahl](assets/settings/series.jpg)

### Ein Vollbildlayout als eigener WordPress-Block

Öffne eine Seite oder einen Beitrag im Block-Editor. Suche nach **SmartBeaver · Vollbildlayout**, füge den Block ein und wähle eine der sechs Ansichten. Mit **Eigene Auswahl** wählst du Fotos oder stellst Paare für diesen Block zusammen. Mit **Von der Startseite** folgt der Block der veröffentlichten Auswahl der Startseite und verwendet sein eigenes Layout. Du kannst den Block an eine andere Stelle ziehen und die Seite wie gewohnt aktualisieren.

## Navigation, Menübilder und Sprache

### WordPress-Menüs und Sichtbarkeit

Im Studio unter **Website → Navigation** kannst du Menüeinträge sortieren, verschachteln und bearbeiten. Unter **Menü bearbeiten** kannst du auch den WordPress-Menüeditor öffnen. Die verfügbaren Menüs richten sich nach dem Theme.

- **SmartBeaver · Hauptmenü** ersetzt die SmartBeaver-Standardnavigation, wenn ein entsprechendes WordPress-Menü zugewiesen ist.
- **SmartBeaver · Zusatzmenü** ergänzt weitere Links und Untermenüs. Mit **Standardmenü als WordPress-Hauptmenü übernehmen** lässt sich die bisherige Standardnavigation zur Weiterbearbeitung in ein klassisches WordPress-Menü kopieren.
- Die **Einfache Standardliste und Seitentitel** bearbeitet Namen der zugeordneten Seiten. Prüfe Pfad und ID. Die Änderung kann den Seitentitel, direkt verknüpfte Einträge in klassischen Menüs und eine einfache H1 mit dem bisherigen Titel übernehmen.
- Prüfe **Veröffentlichung von Seiten und Beiträgen**, bevor du Einträge entfernst oder ausblendest. Bei aktiver Entwurfsregel können nicht mehr verlinkte Inhalte auf Entwurf wechseln. Die erneute Aufnahme ins Menü veröffentlicht einen Entwurf nicht automatisch.
- Im klassischen Studio-Menü kannst du am Eintrag der Startseite **Layout-Demos ergänzen** wählen. Speichere das Menü und prüfe die neu hinzugefügten Links als Gast.

### Einem Menüpunkt ein Symbol oder Bild geben

1. Öffne **Website → Navigation** und wähle im Haupt- oder Zusatzmenü den Eintrag aus.
2. Wähle **Symbol + Text** oder **Nur Symbol**, wenn du ein mitgeliefertes Symbol möchtest. Für Fotos und eigene Bildmarken stehen **Bild + Text** und **Nur Bild** zur Verfügung.
3. Über **Eigenes Icon hochladen** öffnest du die Mediathek für ein eigenes Icon. Eine Auswahl dort schaltet den Eintrag auf den passenden Bildmodus um. Ein transparentes PNG eignet sich dafür besonders gut. In den Bildmodi kannst du über **Bild wählen** bzw. **Bild ändern** ein anderes Bild einstellen.
4. Für eine Favicon-Datei klicke auf **ICO importieren**. Der Browser wählt die größte lesbare Auflösung bis 256 px und lädt ein PNG in die Mediathek. Speichere danach das Menü, damit das Icon am Eintrag erscheint.
5. Stelle die Größe zwischen **12 und 64 px** ein oder setze sie auf den Standard zurück. Prüfe den Eintrag in der Vorschau und klicke auf **Menü speichern**.

![Menüstruktur mit Symbolen und eigenen Bildern](assets/settings/navigation-menu.jpg)

### Menüfläche und Sprache

Unter **Website → Navigation → Aussehen und Position** findest du im **Menüstil** Einstellungen zur Menüfläche, etwa **Transparent** oder **Mattglas**, sowie Farbe, Deckkraft und Radius. Ein transparentes Menü kann die Schriftfarbe pro Eintrag an den Hintergrund anpassen. Mit **Haupt- und Untermenü verbinden** teilen sich die geöffneten Flächen auf dem Desktop die Deckkraft. Getrennte Untermenüs und das geöffnete Handymenü behalten mindestens 92 % Deckkraft. Impressums- und Datenschutzlinks greifen die Menügestaltung auf. Unter **Website → Navigation** stellst du unter anderem die maximale Breite und **Menü beim Scrollen oben halten** ein.

Oben im Studio speicherst du die Sprachen getrennt für **Studio** und **Website**. **Automatisch (WordPress-Profil)** folgt dem Benutzerprofil. **Automatisch · WordPress** folgt der Website-Sprache und verwendet deutsche SmartBeaver-Bedienelemente für deutsche WordPress-Varianten und englische für andere Sprachen. Die Texte deiner Seiten und Beiträge bearbeitest du im WordPress-Editor.

## Weitere Werkzeuge im Studio

| Bereich | Werkzeuge |
| --- | --- |
| Portfolio | Galerien, Reihenfolge, Bildausschnitte, Import und Serien |
| Gestaltung | Galerielayouts, Hintergrund, Übergänge, Schriften und Designbibliothek |
| Website | Navigation, Seiten, Social-Media-Profile und optionale Kontaktformulare |
| WordPress | Website-Identität, Permalinks, Diskussion, Lesen und Datenschutzseite |
| Tracking & Anti-Spam | Einstellungen für Statistikdienste und den Spam-Schutz |
| Optimierung | Cache, Mediathek, Bildgrößen und mobile Optimierung |
| System | Galerieauswahl prüfen, Umwandeln, Verlauf, MCP-Anbindung, Updates und Projektunterstützung |

**Einrichtung** steht beim Start eines neuen Portfolios zuerst. Sobald eine öffentliche Portfolio-Startseite mit Fotos zugeordnet ist, findest du **Einrichtung** unter **System**.

### Live-Vorschau, Designbibliothek und Schriften

Die Live-Vorschau öffnet zugewiesene Seiten auf derselben Domain und zeigt den aktuellen Stand des Formulars. Wechsle zwischen Desktop, Tablet und Handy. Für einen Versuch, den du übernehmen möchtest, verwende **Ins Formular übernehmen** und speichere die Einstellungen. Formularversand ist in der Vorschau gesperrt.

In der **Designbibliothek** kannst du ein Design als JSON exportieren. Lade eine Vorlage, prüfe sie in der Vorschau und klicke auf **Vorlage anwenden**. Die Vorlage enthält beispielsweise Schriftregeln, Farben, Deckkraft, Übergänge und Menüposition. Für die verwendeten Schriftdateien und Medien brauchst du auf der Zielwebsite eigene Kopien. Menüpunkte sowie Formular- und Zugangsdaten richtest du dort separat ein.

Unter **Schriften** wählst du aus dem WordPress-Schriftenkatalog oder lädst eigene statische WOFF2-Dateien hoch. Wähle Gewicht und bei Bedarf eine flexible Größe zwischen Handy und Desktop und klicke auf **Schriften speichern**. Wenn GeneratePress mit dynamischer Typografie verfügbar ist, kannst du die Schriften zusätzlich für das Theme synchronisieren. Bei neuen Installationen ist die Synchronisierung ausgeschaltet. In klassischen Themes kannst du die Gestaltung auch über **Design → Anpassen → SmartBeaver · Gestaltung** öffnen, sofern das Theme den Customizer anbietet.

Das Website-Logo wird übernommen. Du kannst auch ein Logo aus der Mediathek wählen. Die automatische Invertierung eignet sich für schwarze oder weiße Logos auf transparentem Grund.

### Kontakt, rechtliche Links und Teilen

- Unter **Einrichtung → Rechtliche Links** kannst du eine Impressumsseite auswählen oder einen Entwurf anlegen. Die Datenschutzerklärung wählst du unter **WordPress → WordPress-Einstellungen → Datenschutz**.
- **Fester Datenschutzlink am unteren Rand** erscheint ab 2.3.7 standardmäßig nur auf SmartBeaver-Portfolioseiten. Verlinkt dein Theme die Seite bereits, wähle **Aus** und speichere die Zuordnung. Wenn du den bisherigen Link auch auf normalen Seiten brauchst, wähle **Auf der ganzen Website**. Das ändert weder die WordPress-Datenschutzseite noch das Kontaktformular oder Impressum. Prüfe nach dem Update, ob die gewünschten Links sichtbar sind.
- Im Beispielportfolio ist ein einfaches SmartBeaver-Kontaktformular enthalten. Es sendet die eingegebene Adresse und Nachricht über WordPress an die Administrationsadresse. Prüfe die Zustellung. Unter **Einrichtung** kann auch eine öffentliche E-Mail-Adresse als Kontaktlink hinterlegt werden.
- Wenn das Forms-Modul von GenerateBlocks Pro aktiv ist, kannst du unter **Website → Kontaktformulare** veröffentlichte Formulare auswählen und in Seiten oder Beiträge einfügen. **Formular am Ende einfügen** zeigt die gewählten Ziele zur Bestätigung. Der native Formularblock lässt sich im WordPress-Editor verschieben. Änderungen an Feldern und Empfängern gelten für alle Einbindungen desselben Formulars.
- Für eine Auswahlgalerie oder einen Shop kannst du den Block **Pictrs** mit der HTTPS-Adresse deines Shops einfügen. Besucher können die eingebettete Ansicht laden oder direkt zu Pictrs wechseln.
- Unter **Website → Social-Media-Profile** pflegst du die Profile. Angemeldete Administratoren können auf Fotos mit **Mehr → Teilen** die Vorschau öffnen, zwischen Bild und öffentlicher Galerie als Ziel wählen und den Beitragsvorschlag bearbeiten. **Mehr → Bildausschnitt** führt aus derselben Ansicht zur Bearbeitung im Studio.

### Spam-Schutz und Statistik

Unter **Tracking & Anti-Spam → Anti-Spam** hinterlegst du bei Bedarf Site Key und Secret Key für Cloudflare Turnstile. SmartBeaver lädt das Widget, wenn das integrierte Formular auf der Kontaktseite erscheint. Das Formular prüft zusätzlich ein verstecktes Bot-Feld und begrenzt zu schnelle Folgeanfragen. GenerateBlocks-Pro-Formulare verwenden ihre eigenen Turnstile-Einstellungen.

Unter **Tracking & Anti-Spam → Tracking** kannst du Umami, Matomo oder Google Analytics 4 für das Portfolio oder die ganze Website wählen, wenn dein WordPress-Konto die dafür nötigen Berechtigungen hat. SmartBeaver lädt den Anbieter nach Zustimmung. Besucher können sie über die Dateneinstellungen im Fußbereich widerrufen. Angemeldete WordPress-Nutzer und Vorschauen sind vom SmartBeaver-Tracking ausgenommen.

#### Umami einrichten

Wähle als Anbieter **Umami** und öffne in Umami die Einstellungen für die gewünschte Website.

| Feld in SmartBeaver | Eintrag |
| --- | --- |
| **Website-ID / Mess-ID** | Die Website-ID aus dem Attribut „data-website-id“. |
| **HTTPS-Adresse für Umami oder Matomo** | Die vollständige Skriptadresse aus „src“, etwa https://stats.example.com/statistik/script.js. |
| **Umami-Serveradresse (optional)** | Die HTTPS-Basisadresse für die Datenerfassung, wenn diese von der Skript-Basisadresse abweicht. |

Wenn die obige Skriptadresse und der Empfangs-Endpunkt https://stats.example.com/statistik/api/send dieselbe Basisadresse nutzen, lass das optionale Feld leer. Liefert ein CDN das Skript für eine separate Umami-Instanz aus, trage dort die Basisadresse der Umami-Instanz ein. [Umami-Dokumentation](https://docs.umami.is/docs/tracker-configuration#data-host-url)

### Gesundheitscheck und empfohlene Optimierungen

#### Ganze Website

1. Öffne **Website verbessern → Ganze Website → Website prüfen**. In der vollständigen Navigation findest du dieselbe Prüfung unter **Optimierung → Gesundheitscheck**. Standardmäßig speichert die Prüfung nur Bericht und Fortschritt. Für die Lightbox kannst du das automatische Speichern von Cache-Ausnahmen einschalten.
2. Lies zuerst die **empfohlenen Schritte**. Die Prozentangabe beschreibt den Anteil geprüfter Medieneinträge ohne Dateibefund. Die Speicherangaben können sich überschneiden. Prüfe unklare Bilder über die verlinkte Medien-ID.
3. Sichere Datenbank und Uploads. Mit **Auswahl durchführen** bestätigst du die angehakten Maßnahmen. Dazu können die Rekonstruktion von Bilddaten, das Neuerstellen proportionaler JPEG- oder PNG-Vorschauen und die Ergänzung mobiler Vorschauen gehören. Unbekannte Zuschnitte werden übersprungen.
4. Wähle WebP nur dann zusätzlich aus, wenn sich die Bildadressen ändern dürfen. SmartBeaver prüft reparierte JPEG- und PNG-Dateien erneut, sichert die Dateien in einem privaten Ordner und aktiviert nur kleinere WebP-Versionen. Nach unklaren Serverantworten wird ein begonnener Schreibvorgang zur Kontrolle vorgemerkt.
5. Du kannst die Prüfung und bestätigte Sammelaufträge pausieren und mit demselben Konto in einem anderen Browser fortsetzen. WordPress-Cron kann bei Seitenaufrufen im Hintergrund weiterarbeiten. Ist Cron deaktiviert oder fehlen Aufrufe, öffne den Gesundheitscheck wieder. Mit **Lauf beenden** stoppst du die weiteren Schritte. Abgeschlossene Änderungen bleiben erhalten.
6. Starte zur Kontrolle eine neue Prüfung. Unter **Reparaturen und Quarantäne rückgängig machen** findest du die zuvor gesicherten Korrekturen. Nimm bei kombinierten Änderungen zuerst die Umwandlung oder mobile Vorschau zurück, anschließend die Reparatur. Spätere Änderungen und Dateikonflikte können die Wiederherstellung blockieren.

#### Alte Bildgrößen bereinigen

1. Öffne **SmartBeaver → Alte Bildgrößen**. Bei **Alle Einstellungen** findest du die Funktion unter **Optimierung**.
2. Klicke auf **Bildgrößen prüfen**. Die Prüfung erfasst lokale Kopien in der Mediathek. Sie lässt Originale, aktive Größen, gemeinsam genutzte Dateien und erkannte Direktverweise aus. Auch die Größen 1536 und 2048 bleiben geschützt, solange sie registriert sind.
3. Wähle eine oder mehrere Größen oder **Alle auswählen**. Die Summe zeigt die Größe der ausgewählten Dateien. Ein externer Link oder eine Verwendung im Theme kann unerkannt bleiben. Sichere deshalb vor dem Löschen die Uploads und die Datenbank.
4. Mit **In Quarantäne verschieben** sicherst du die Kopien privat auf dem Server. Die Schutzfrist beträgt wahlweise 7, 30 oder 90 Tage. Danach kannst du die Sicherungen manuell löschen. Es gibt keine automatische Löschung. Mit **Jetzt löschen** entfernst du die ausgewählten Kopien nach gesonderter Bestätigung dauerhaft.
5. Über **Quarantäne öffnen** kannst du deine Sicherungen gruppenweise wiederherstellen oder freigegebene Sicherungen löschen. Für einzelne Bilder öffne den Verlauf im Gesundheitscheck. Spätere Änderungen können das Wiederherstellen verhindern.

Die Bearbeitung läuft in kurzen Schritten. WP-Cron kann sie nach dem Schließen des Tabs fortsetzen. Bei deaktiviertem WP-Cron öffne den Bereich erneut. Ein Abbruch lässt bereits abgeschlossene Änderungen bestehen.

#### Verlorene Bildgrößen wieder zuordnen

Wenn WordPress nur noch das große Bild kennt, können die kleineren Dateien trotzdem im Upload-Ordner liegen. Sichere zuerst Datenbank und Uploads. Öffne **Website verbessern → Ganze Website**.

- **Erst prüfen** – Starte die Website-Prüfung ohne Häkchen für Bildgrößen. Unter **Vorgeschlagene Reparaturen** siehst du die gefundenen Dateien und welche Größen fehlen. Bestätige eine einzelne Reparatur oder nutze **Auswahl durchführen**.
- **Automatisch reparieren** – Aktiviere die Option für Dateitypen, Bildgrößen und fehlende Vorschauen. Sie gilt für einen Prüflauf und bleibt beim Pausieren erhalten. SmartBeaver erkennt auch den umgekehrten Fall, wenn zum Beispiel nur das große Original in AVIF umgewandelt wurde. Für den WordPress-Dateityp zählt die tatsächlich verwendete Hauptdatei. Im Bericht siehst du die Änderungen. Unter **Reparaturen und Quarantäne** kannst du sie einzeln zurücknehmen.
- **Rückgängig machen** – Öffne **Reparaturen und Quarantäne rückgängig machen** und wähle beim betroffenen Bild **Wiederherstellen**. Spätere Änderungen an Dateien oder Metadaten können die Rücknahme verhindern. Die Bilddateien bleiben erhalten. Bei der nächsten Prüfung kann SmartBeaver sie erneut verwenden.

SmartBeaver vergleicht Dateiname, Maße, Zuschnitt und Bildinhalt und prüft, ob eine andere Medien-ID die Datei beansprucht. Es kann vorhandene WordPress-Größen und eigene Vorschauen wieder zuordnen. Fehlende Standardgrößen und bei geeigneten Fotos eine mobile Vorschau entstehen unter eigenen Dateinamen. Vor dem Ändern der Mediathek sichert SmartBeaver die Zuordnung in der Datenbank. Es prüft das Ergebnis und nimmt eine fehlgeschlagene Änderung zurück, sofern zwischenzeitlich niemand die Daten bearbeitet hat.

Der Vergleich benötigt lokale JPEG-, statische PNG- oder WebP-Dateien, die PHP-Bildbibliothek GD mit passender Formatunterstützung und ausreichend Arbeitsspeicher. Unklare Motive, widersprüchliche Zuordnungen oder eine Bearbeitungshistorie können eine manuelle Prüfung erfordern. Der Lauf arbeitet mit den übrigen Bildern weiter.

#### Lightbox und Cache

Nach einem Versionswechsel sucht SmartBeaver beim nächsten WordPress-Aufruf nach veröffentlichten Ordnergalerien, SmartBeaver-Blöcken und zugewiesenen Portfolioseiten. Bei der ersten Aktualisierung von einer älteren Ausgabe läuft diese Suche einmalig auch ohne gespeicherte Vergleichsversion. Größere Mengen verarbeitet SmartBeaver in Gruppen von bis zu 20 Treffern über WordPress-Cron oder weitere Aufrufe. Unter **Seiten-Cache nach dem Update** siehst du den Fortschritt und unbestätigte Aufträge. Ein leerer Cache kann ebenfalls zu einer fehlenden Bestätigung führen.

Auf Einzelinstallationen unterstützt SmartBeaver die verfügbaren URL-Funktionen von Powered Cache, WP Super Cache, WP-Optimize, WP Rocket, LiteSpeed Cache und Cache Enabler. Die zugewiesene Startseite wird nur über Powered Cache geleert. Bei unklaren Adressen, dynamischen Einbettungen oder anderen Cache-Diensten kann eine manuelle Prüfung nötig sein. SmartBeaver lässt Redis und die CDN-Zone bei diesem Vorgang unangetastet.

**Lightboxen als Gast prüfen** ist in unterstützten Browsern beim Start der gesamten Website-Prüfung vorausgewählt. Lass den Tab geöffnet. SmartBeaver lädt pro gefundener Lightbox zweimal die normale öffentliche Seite mit eingebetteten Diensten. Der Browser trennt diese Aufrufe von deiner WordPress-Anmeldung. Der Test simuliert den ersten Klick und das Öffnen per Tastatur, prüft die Skriptversionen, das erste und zweite Bild, die Pfeiltasten, Tab, Esc und die Rückkehr des Fokus. Bei einem Einzelbild entfällt der Bildwechsel. Du kannst den Gasttest stoppen und über **Als Gast prüfen** wiederholen. Die Ergebnisse sind im laufenden Tab sichtbar. Beim bloßen Öffnen eines gespeicherten Berichts starten keine Aufrufe.

Für den Gasttest brauchst du HTTPS und einen Browser mit Unterstützung für [anmeldefreie Frames](https://developer.mozilla.org/en-US/docs/Web/HTTP/Guides/IFrame_credentialless). Bei einer Einbettungssperre oder einem anderen Ursprung der Website prüfst du den betroffenen Link in einem privaten Browserfenster. Der Gasttest berücksichtigt alle im Bericht gefundenen Lightboxen. Die separate Prüfung der Cache-Regeln wertet die ersten 50 passenden Inhalte aus.

1. Wähle **Ausnahmen automatisch eintragen**, um fehlende Regeln einmalig zu speichern. SmartBeaver kennt die Listen von Powered Cache, LiteSpeed Cache, SiteGround Speed Optimizer und WP-Optimize. Die Regeln gelten auch nach einem Versionswechsel. Andere Einträge bleiben erhalten.
2. Soll SmartBeaver fehlende Regeln künftig selbst speichern, aktiviere den Schalter bei **Erneut prüfen**. Er gilt für die nächsten Website-Prüfungen mit deinem Konto auf dieser Website. Zum dauerhaften Rückgängigmachen schalte die Automatik aus und wähle **Letzte Einträge zurücknehmen**. Später bearbeitete Listen bleiben erhalten.
3. Starte nach Änderungen **Als Gast prüfen**. Wenn der Bericht eine ältere Skriptversion meldet, erneuere gezielt den Cache der genannten Seite und wiederhole den Test.

Solange SmartBeaver aktiv ist, übergibt es passende Ausnahmen auch direkt an Powered Cache, LiteSpeed Cache, SiteGround und WP Rocket. Diese gelten unabhängig von gespeicherten Regeln. Bei WordPress Multisite und unklaren Einstellungen erfolgt keine automatische Änderung an fremden Plugin-Optionen. Die Pfade unter **Welche Skripte betrifft das?** helfen bei der manuellen Prüfung.

**Einzelfälle prüfen**

- **Namen für Links und Buttons** · SmartBeaver ergänzt fehlende Namen bei der Ausgabe automatisch. Ein leerer GenerateBlocks-Link bekommt zum Beispiel den Titel der verlinkten öffentlichen WordPress-Seite als `aria-label`. Ist das einzige Linkbild ohne `alt`, erhält es den Titel als Alternativtext. Eigene Beschriftungen, sichtbarer Text und bewusst leere Bildbeschreibungen bleiben erhalten. Die Mediathek und der gespeicherte Seiteninhalt ändern sich dabei nicht. Unter **Namen für Links und Buttons** kannst du die Funktion für die Website abschalten.
- **Offene Beschriftungen** · Prüfe externe Ziele, Sprungmarken und Buttons ohne eindeutiges Seitenziel. Beschreibe bei einem Aktionsbutton die Funktion, etwa „Menü öffnen“. Die Prüfung erfasst gespeicherte Inhalte. Bei erst im Browser erzeugten Elementen hilft zusätzlich die Vorschau. Leere nach Änderungen einen externen Seiten-Cache und kontrolliere das Ergebnis als Gast.

- **Fehlende Hauptdatei** · Prüfe zuerst Cloud und Sicherungen. Eine verbliebene Variante kann als eigenständige Kopie in die Mediathek aufgenommen werden. Ihre Auflösung bleibt erhalten. Bei einem möglichen Umzug reichen Name und Maße für eine eindeutige Zuordnung des Motivs nicht aus. Prüfe die Datei vor dem Verknüpfen.
- **Alte Domain** · Prüfe die Zieladressen einzeln. Nach Bestätigung ersetzt SmartBeaver passende Adressen in den Bild-Tags des Beitrags bei der Ausgabe. Der gespeicherte Inhalt bleibt intakt. Nach Deaktivierung des Plugins erscheinen wieder die gespeicherten Adressen.
- **Doppelte Bilder** · Identische Inhalte und optische Ähnlichkeiten werden getrennt angezeigt. Bei bytegleichen Originalen im selben Ordner kannst du in der vollständigen Ansicht die WordPress-Bildadresse auf der Website gemeinsam nutzen. Beide Dateien und Medien-IDs bleiben bestehen. Diese Option spart keinen Speicherplatz.
- **Quarantäne im Gesundheitscheck** · Für hier verschobene Kopien gilt die Schutzfrist von 30 Tagen. Die Dateien belegen bis zur manuellen Löschung weiter Speicher. Unter **Alte Bildgrößen → Quarantäne öffnen** findest du auch diese Sicherungen.
- **Server und WordPress** · Die Hinweise auf alte Aufgaben, Optionen und Plugin-Überschneidungen sind Prüfaufträge. SmartBeaver löscht keine fremden Plugin-Tabellen. Ein externes CDN, Theme-Code und individuelle Datenstrukturen können der Prüfung entgehen.
- **Vorschau** · Die Messung öffnet die Startseite bei 320, 390, 430, 768, 1.440 und 1.920 Pixeln mit der Pixeldichte deines Browsers. Dabei können eingebundene Dienste laden. Prüfe Vorschläge unter **Rendering** vor dem Speichern. Teste Menüs, Galerien und Formulare auch von Hand.

Der Ordnervergleich umfasst Bilder direkt im Upload-Verzeichnis und in üblichen Jahres- und Monatsordnern. Benutzerdefinierte Plugin-Verzeichnisse werden nicht rekursiv durchsucht. Verweise aus Beiträgen, ausgewählten Zusatzfeldern, Widgets und Vorlagen können Hinweise liefern. Ein fehlender Treffer ist keine Freigabe zur Löschung.

#### Nur Bilder oder einzelne Seiten

1. Wähle im Gesundheitscheck **Nur Bilder oder einzelne Seiten** und dann die Mediathek, die Startseite, eine Serie, eine Seite oder einen Beitrag aus. Bei einer Seite erfasst SmartBeaver zugeordnete Galeriebilder, das Beitragsbild sowie erkennbare Bilder im gespeicherten Inhalt. Dynamische Einbettungen, Hintergrundbilder und externe Verweise können fehlen. Ein Medium kann an mehreren Stellen verwendet werden. Änderungen wirken überall.
2. Klicke **Auswahl prüfen**. Die Prüfung verändert keine Bilddateien. Für die optionale Messung lädt dein Browser die gewählte öffentliche Seite mit 390 px Breite. Bei der Mediathek ist das die Startseite. Cache, Verbindung und Anmeldung beeinflussen die Einzelmessungen. Die Vorschau kann Ressourcen eingebundener Dienste laden.
3. Lies die Vorschläge und wähle die gewünschten Maßnahmen. In der Ansicht **Alle Einstellungen** kannst du einzelne Bilder ausschließen. SmartBeaver prüft die Bilddaten vor dem Schreiben erneut. Fehlerhafte Einträge werden separat gemeldet. Die Prüfung kennzeichnet auch leere Serien, unvollständige Paare, unklare Zuordnungen, mögliche Lücken bei Alternativtexten und frühere Bildgrößen. Eine fehlende lokale Datei kann bei Cloud-Speichern beabsichtigt sein.
4. Sichere Datenbank und Uploads, bevor du den ersten Lauf bestätigst. **Empfohlene Optimierungen durchführen** ergänzt bei deutlichen Breitenlücken höchstens eine mobile Vorschau je geeignetem Foto mit 480 oder 768 px. Eindeutige Maßfehler kann SmartBeaver unabhängig von WebP korrigieren. Für den automatischen Ersatz von JPEG und PNG sind ein privater Sicherungsordner und WebP-Unterstützung nötig. Der Lauf ersetzt ein Bild nur, wenn seine WebP-Dateien zusammen kleiner sind als die bisherigen Dateien. Die separate mobile Vorschau und die private Sicherung können den Gesamtbedarf erhöhen.
5. Unter **Anhalten** kannst du pausieren. Nach einem Neuladen im selben Browser und mit demselben Konto öffnest du den Gesundheitscheck und wählst **Fortsetzen**. Dafür muss der Browser lokale Daten speichern dürfen. Ein unbestätigter Schreibvorgang wird anhand der letzten Serverantwort geprüft. Bleibt sein Status unklar, prüfe die angezeigte Medien-ID manuell. Nach drei aufeinanderfolgenden unklaren Antworten pausiert der Lauf.
6. Im Ergebnis siehst du die Dateigrößen der verarbeiteten Bilder, den zusätzlichen Sicherungsspeicher und bei erfolgreicher Messung die Ladezeiten. Hinweise zu CSS, ungenutzten Größen und Cache bleiben zur Prüfung stehen. Die Einzelprüfung ändert keine CSS-Regeln und löscht keine alten Größen.

#### Änderungen rückgängig machen

Für neue Läufe ab Version 2.2.0 kannst du im Ergebnis **Änderungen rückgängig machen** auswählen. Unter **Frühere Änderungen zurücknehmen** findest du bis zu 20 kürzlich abgeschlossene Läufe dieses Benutzerkontos. Auch bei neuen privaten Bildsicherungen unter **Cache & Mediathek** gibt es eine Wiederherstellungsaktion.

SmartBeaver prüft die Zuordnung, Dateien und gespeicherten Werte, bevor es Originale, Größen, Medienverweise und Linkzuordnungen zurücksetzt. Spätere Änderungen, fehlende Sicherungen oder Dateikonflikte können einzelne Einträge sperren. Verknüpfte neue Dateien können erhalten bleiben. Prüfe eigene Templates, externe Verlinkungen und CDN-Caches zusätzlich. Ältere ZIPs und Umwandlungen ohne private Originalkopie bieten keine automatische Wiederherstellung. Wenn du eine private Sicherung löschst, entfällt diese Möglichkeit für die betreffenden Bilder.

### Bildgrößen, WebP und Cache

Beim Öffnen von **Cache & Mediathek** startet die Speicherberechnung automatisch. Die Zahl neben **Neu berechnen** zählt geprüfte Mediathek-Einträge. Ein Eintrag kann mehrere Dateien enthalten. Der Button aktualisiert das Ergebnis.

- Unter **Optimierung → Cache & Mediathek** zeigt die Speicherberechnung die größten Medien, Dateiformate und einzelnen Bildgrößen. Dateien mit mehreren Größennamen zählen nur einmal. Beginne bei großen Gruppen mit deaktivierten oder früher registrierten Größen. Prüfe, ob alte Beiträge, das Theme oder Plugins sie noch nutzen. Die angegebenen Werte zeigen den belegten Platz. Eine Prüfung ändert keine Dateien.
- Unter **Optimierung → Bildgrößen** legst du die Größen für neue Uploads fest. Bei sehr ähnlichen Höhen, etwa 1.920 und 1.964 px, lohnt es sich, die Verwendung beider Kopien zu prüfen. Unter **Vorhandene Fotos · Kopien erstellen** kannst du fehlende Größen gezielt ergänzen.
- Unter **Bildgrößen → Auslieferung** wählst du die Auslieferungsgrößen getrennt für Serien und Startseite. Bei beschränkter Größenauswahl entfallen Fotos ohne passende lokale Variante. **Fotos anzeigen** führt zu den betroffenen Bildern. Die Vollbildansicht verwendet ihre eigene Auswahl. Dort werden Fläche, Seitenverhältnis und Pixeldichte berücksichtigt.
- Die Bildhöhenprüfung kann für unterstützte Formate eine Kopie mit 2.880 px erzeugen. Mit **Original verwenden** wechselst du zurück. Die separate Löschaktion ersetzt Dateien über 2.880 px dauerhaft am selben Pfad durch kleinere Fassungen. Metadaten können beim Neuberechnen entfallen.
- Die Mediathekprüfung gibt Hinweise auf verwendete Dateien. Individuelle Links, Theme-Code, eigene Tabellen, Cache-Dateien und dynamische Verwendungen lassen sich dabei nur teilweise erfassen. Prüfe die Verwendung vor dem Löschen. Das Löschen eines Mediathek-Eintrags betrifft das gesamte Medium. Bei der Bereinigung deaktivierter Größen betrifft es die ausgewählte Variante.
- Unter **Optimierung → Mobile Optimierung** findest du Einstellungen für den Menüknopf und das Linkziel der Startseitenfotos.

#### Änderungen sichtbar machen

Lade bereits geöffnete WordPress-Tabs nach einem SmartBeaver-Update einmal neu. Seit 2.3.1 tragen CSS- und JavaScript-Dateien die Versionsnummer im Namen. So laden neue Seiten die passenden Dateien auch dann, wenn ein CDN Versionsparameter ignoriert. Das Installationspaket unterstützt weiterhin die alten Dateinamen für zwischengespeicherte Seiten aus 2.3.0. Wenn öffentliche Seiten noch altes HTML ausliefern, kannst du den Seiten-Cache gezielt aktualisieren.

Öffne **Einfach → Cache leeren** oder **Optimierung → Cache & Mediathek**. Prüfe die nummerierte Liste und bestätige den Auftrag. SmartBeaver ruft zuerst Redis Object Cache auf, danach die verfügbaren Cache-Plugins und zuletzt BunnyCDN. Wenn nur ein Dienst verfügbar ist, steht sein Name oder die Cache-Art auf dem Button. Der Gesundheitscheck zeigt die Reihenfolge, ohne den Cache zu leeren.

- **Redis Object Cache** muss mit WordPress verbunden sein. Bei gemeinsam genutztem Redis zuerst ein eindeutiges Präfix und selektives Leeren einrichten. Ein Präfix allein genügt nicht. Bei einer kompletten Datenbankleerung musst du ausdrücklich bestätigen, dass dort nur Cache-Daten dieser Installation liegen. Frage im Zweifel beim Hoster nach. Ein unbeschränktes Leeren aller Cluster-Knoten ist gesperrt.
- **Cache-Plugins** werden über ihre eigenen Funktionen aufgerufen. Unterstützt werden WP Super Cache, WP Rocket, LiteSpeed Cache, W3 Total Cache, WP Fastest Cache, Breeze, Cache Enabler, Speed Optimizer, WP-Optimize und Super Page Cache. Manche leeren dabei zusätzlich eigene Objekt-, Server- oder CDN-Caches. Weitere Hosting-Caches und der Browser-Cache können separat zu prüfen sein.
- **BunnyCDN** nutzt die Verbindung des offiziellen bunny.net-Plugins. SmartBeaver prüft die dort konfigurierte Zone vor dem Leeren über das Bunny-Konto. Die Aktion betrifft die gesamte Zone einschließlich gemeinsam genutzter Adressen. Wenn ein anderes Plugin die Zone selbst verwaltet, z. B. W3 Total Cache mit eigener Bunny-Anbindung, oder ein Dienst keine unterstützte Schnittstelle hat, beachte die Hinweise zur manuellen Reihenfolge.

Warte auf die Rückmeldung. Bei einem gemeldeten Fehler stoppt SmartBeaver die Kette. Frühere Schritte können bereits ausgeführt sein. Bei Verbindungsabbruch prüfe den Stand vor einem neuen Versuch. Die Plugins bestätigen teilweise nur den Aufruf. Prüfe die geänderte Seite anschließend als Gast. Die ersten Aufrufe können langsamer sein.

#### Einzelnes Bild zuschneiden oder umwandeln

1. Öffne in der Mediathek das Bild und wähle **Weitere Details bearbeiten → Zuschneiden & umwandeln**. SmartBeaver arbeitet mit dem zuletzt gespeicherten Bild. Schließe eine laufende Bearbeitung im WordPress-Editor vorher ab.
2. Für eine reine Umwandlung lässt du den Rahmen unverändert. Für einen Zuschnitt ziehst du ihn an den Ecken auf die gewünschte Größe oder wählst ein Seitenverhältnis. Mit den Pfeiltasten verschiebst du den Ausschnitt um einen Pixel, mit Umschalt um zehn. Du kannst Maße und Position auch eingeben.
3. Behältst du das Format bei, speichert SmartBeaver den Zuschnitt mit dem WordPress-Bearbeitungsverlauf. Im WordPress-Editor kannst du das ursprüngliche Bild wiederherstellen.
4. Wähle **WebP** oder **AVIF**, sofern dein Server das Format unterstützt. Kontrolliere den Ausschnitt und die Qualität. **Beim Bestätigen des Formatwechsels werden die ersetzten Dateien nach erfolgreicher Prüfung dauerhaft entfernt.** Dazu gehören das PNG und die zugehörigen registrierten Kopien. Für eine spätere Rückkehr zum PNG brauchst du eine eigene Sicherung.

Die Medien-ID, der Alternativtext und die Beschriftung bleiben erhalten. SmartBeaver erstellt die passenden kleineren WordPress- und SmartBeaver-Größen und prüft die Transparenz stichprobenartig. Animierte PNGs und von mehreren Medien genutzte Dateien werden übersprungen. SmartBeaver ordnet frühere lokale Bildadressen in Beiträgen und Blöcken beim Anzeigen zu. Externe Links, fest eingetragene Pfade und CDN-Caches separat prüfen.

#### Wenn gleichzeitig ein Bildoptimierer arbeitet

Beim Öffnen des Editors prüft SmartBeaver den tatsächlichen Dateityp und korrigiert eindeutige Abweichungen nach einer WebP- oder AVIF-Umwandlung. Der Link zum Originalbild und der Dateiname aktualisieren sich nach dem Speichern sofort.

Für das bearbeitete Bild fordert SmartBeaver für 15 Minuten eine Ausnahme an. Das gilt für die Warteschlangen von FlyingPress, automatische und gesammelt gestartete Optimierungen in Imagify, die Dateiverarbeitung von EWWW und automatische Uploads in Smush und ShortPixel. Die allgemeinen Einstellungen der Plugins bleiben erhalten. Bereits laufende Aufträge können noch fertig werden.

Bei einem Formatwechsel während der Bearbeitung wartet SmartBeaver auf stabile Bilddaten. Stimmen die aufbewahrte Quelle, das Motiv, die Maße und der Bearbeitungsverlauf überein, setzt SmartBeaver den Vorgang mit deinem Ausschnitt fort. In diesem Sonderfall bleiben die früheren Dateien erhalten. Ist das Zielformat schon vorhanden und kein Zuschnitt nötig, entfällt die erneute Komprimierung. Bei unklarer Zuordnung öffnest du den Editor erneut und prüfst das aktuelle Bild.

#### JPEG und PNG aus älteren Beständen umwandeln

1. Öffne **Optimierung → Cache & Mediathek → JPEG und PNG in WebP umwandeln** und starte **Mediathek nach JPEG und PNG durchsuchen**. Die Suche prüft die gesamte WordPress-Mediathek in kleinen Schritten. Der Abschnitt mit den übersprungenen Bildern führt über die Medien-ID direkt zum Eintrag. Prüfe zuerst fehlende oder leere Dateien, abweichende Pixelmaße und widersprüchliche Pfade. Ausgelagerte Bilder können nur lokal fehlen.
2. Sichere Dateien und Datenbank, vergleiche ein Bild und teste das Ersetzen an diesem Bild. SmartBeaver verarbeitet die Hauptdatei und die zugehörigen registrierten JPEG- oder PNG-Dateien gemeinsam. Bei sehr langen oder für Links ungünstigen Namen erhält die WebP-Datei einen kurzen Namen. Für alte lokale Bildlinks merkt sich SmartBeaver den neuen Pfad. Prüfe externe Links, statische Inhalte, eigene Templates und CDN-Verweise gesondert.
3. Lass die private Bildsicherung eingeschaltet, wenn ein beschreibbares Verzeichnis außerhalb des Webroots verfügbar ist. Sie bewahrt die Originalnamen. Lade das ZIP herunter, bevor du eine Sicherung löschst. Ohne Sicherung werden die ersetzten Originale dauerhaft entfernt.
4. **JPEG und PNG ohne Reparatur umwandeln** gilt für die direkt umwandelbaren Treffer der gesamten Mediathek. Die Option **Nur umwandeln, wenn die WebP-Dateien des Bildes zusammen kleiner sind** ist voreingestellt. **Anhalten** stoppt nach dem aktuellen Bild. Bei einer uneindeutigen Antwort überspringt SmartBeaver dieses Bild und pausiert nach drei solchen Antworten in Folge. Mit **Unterbrochenen Lauf prüfen und fortsetzen** prüfst du offene Bilder im selben Browser vor dem erneuten Start. Neue Sicherungen können dabei in einem weiteren ZIP landen.

#### Was passiert mit übersprungenen Bildern?

- **Reparierbar** zeigt für jede Datei den konkreten Vorschlag. SmartBeaver kann Pixelmaße aus der Datei übernehmen, eine fehlende proportionale Vorschau direkt als WebP erzeugen oder einen freien WebP-Namen wählen. Bereits belegte WebP-Dateien bleiben erhalten.
- Mit **Reparieren und umwandeln** bestätigst du einen Eintrag. **Alle reparieren und umwandeln** gilt für alle Reparaturvorschläge. Die Einstellungen für Qualität und Bildsicherung gelten auch für diesen Lauf. Das Plugin prüft vor dem Schreiben die Zuordnung und den aktuellen Stand. Bei Änderungen verlangt es eine neue Prüfung. Die Reparatur und der Umwandlungsversuch gehören zusammen. Erst bei erfolgreicher Umwandlung werden die neuen Daten übernommen.
- **Manuell prüfen** zeigt auch unklare Zuordnungen, fehlende Originale und unbekannte Bildausschnitte. Über die Medien-ID gelangst du zum Bild. Hast du beispielsweise eine fehlende Datei wiederhergestellt, klicke **Dieses Bild erneut prüfen**. Bei Erfolg ist es für den Vergleich ausgewählt. Eine bereits abgeschlossene Umwandlung wird erkannt. Bei unklarer Serverantwort gibt es keinen automatischen zweiten Schreibversuch.

#### Mobil und Rendering

- Unter **Mobile Optimierung → Welche Vorschauen fehlen?** prüfst du die Startseite, einzelne Suchergebnisse oder die gesamte Mediathek auf 320, 480, 640, 768 und 1.024 px. Wähle gezielt eine Breite und die betroffenen Bilder. Zusätzliche Kopien belegen Speicher.
- Die Breite nachgeladener Galerievorschauen steht zuerst auf **Automatisch**. Für kleine Bildschirme bis 700 px kannst du 640, 768 oder 1.024 px testen. Der Grenzwert greift nur bei geeigneten Varianten. Vergleiche Schärfe und Ladevolumen auf dem Smartphone. Das Vollbild behält seine eigenen Größen. Für die Vollbildnavigation kannst du größere Tippflächen mit 56 px aktivieren.
- Starte unter **Rendering** die Seitenvorschau. Teste vorgeschlagene lokale Stylesheets und eigenständige Skripte einzeln. Prüfe Mobil- und Desktopansicht, Menü, Formulare und weitere Seiten im gewählten Bereich. Erst **Rendering speichern** übernimmt Änderungen. Forminator ist standardmäßig abgewählt. Eine bereits gespeicherte Aktivierung bleibt erhalten.

### Galerieauswahl prüfen, Umwandeln und Updates

Unter **System → Galerieauswahl prüfen** prüfst du gespeicherte Fotoauswahlen, Dateivarianten, Bildpaare und Alternativtexte. Die Vorschau zeigt, ob die Fotos im Browser laden. Ergänze aussagekräftige Alternativtexte in der Mediathek, wenn der Check automatische Texte meldet.

Unter **System → Umwandeln** kannst du eine Seite oder einen Beitrag suchen und den Inhaltstyp nach Vorschau und Bestätigung wechseln. Die ID, die Galerie und verknüpfte klassische Menüeinträge bleiben erhalten. Prüfe anschließend die Adresse und Links. Veröffentlichte Beiträge können im Blog und Feed erscheinen.

Unter **System → Updates** kannst du die GitHub-Quelle prüfen, ändern oder ausschalten. Die öffentliche Ausgabe sucht im Rahmen von WordPress-Updates nach veröffentlichten Versionen. Bei der Installation prüft SmartBeaver Signatur und Prüfsumme. Automatische Aktualisierungen stellst du in der WordPress-Pluginliste ein. Du kannst auch ein bereitgestelltes ZIP über **Plugins → Installieren → Plugin hochladen** manuell einspielen. Der Plugin-Ordner muss dabei „smartbeaver“ heißen.

### Eine ältere Version installieren

1. Sichere die Dateien und die Datenbank deiner Website. Öffne **System → Updates → Die letzten 10 stabilen Versionen** und aktualisiere die Liste über GitHub.
2. Wähle **Installieren** neben der gewünschten Version. Vergleiche die installierte Version mit der Zielversion.
3. Bestätige **Ich habe eine aktuelle Sicherung** und klicke auf **Jetzt installieren**. SmartBeaver prüft die Signatur und Prüfsumme des Pakets. WordPress ersetzt die Plugin-Dateien.

Ein Versionswechsel setzt deine Einstellungen nicht auf einen früheren Stand zurück. Ältere Ausgaben können neuere Funktionen vermissen lassen. Automatische Updates können die Version später wieder aktualisieren.

Über **Unterstützen** im Kopf des Studios oder **System → SmartBeaver unterstützen** gelangst du zu den Möglichkeiten, das Projekt zu unterstützen.
