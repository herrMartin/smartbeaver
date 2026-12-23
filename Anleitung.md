# SmartBeaver · Portable

SmartBeaver läuft mit klassischen Themes und Block-Themes wie Ipsum und Twenty Twenty-Five. Du brauchst WordPress, PHP ab 8.0 und die Berechtigung, Plugins zu installieren. GeneratePress und GenerateBlocks sind optional.

[Performance-Messungen und Hinweise zur Optimierung (Englisch)](PERFORMANCE.md)

[Screenshots der Einstellungen, des Crop-Tools und der Teilen-Vorschau (Englisch)](SETTINGS-SCREENSHOTS.md)

Die Anleitung und die Screenshots zeigen [SmartBeaver 2.0.55](https://github.com/herrMartin/smartbeaver/releases/tag/v2.0.55).

## Welche Plugin-Aufgaben SmartBeaver übernimmt

| Typische Aufgabe | In SmartBeaver |
| --- | --- |
| Galerien und Lightbox | Startseiten-Galerien, Fotoserien, responsive Layouts und Vollbildansicht |
| Bildzuschnitt und Vorschauen | Fokuspunkt, sieben Formatvorschauen sowie Ansichten für Desktop, iPad und Handy |
| Bildimport und WebP-Optimierung | Stapel-Uploads, Bildgrößen und Größenvergleich pro Bild und Import-Durchgang. Die Umwandlung nutzt die WebP-Unterstützung des Servers. |
| Social-Media-Icons und Teilen für Admins | Angemeldete Administratoren sehen die Profillinks und können die Teilen-Vorschau mit bearbeitbarem Text öffnen. |
| Einfaches Kontaktformular und Spam-Schutz | Integriertes Formular auf der Kontaktseite. Für optionalen Spam-Schutz wird ein Cloudflare-Turnstile-Widget eingebunden. |
| Einbindung von Statistikdiensten | Umami, Matomo oder Google Analytics 4 mit Statistik-Einstellungen für Besucher. Die Auswertung läuft beim gewählten Anbieter. |
| Seiten und Beiträge umwandeln | Vorschau und Umwandlung zwischen WordPress-Seiten und -Beiträgen |

Für den Seiten-Cache bindet SmartBeaver **WP Super Cache** ein. Formulare aus **GenerateBlocks Pro** lassen sich ebenfalls zuordnen.

### Spam-Schutz

**Turnstile wird nur geladen, wenn SmartBeaver auf der zugeordneten Kontaktseite sein eigenes Formular anzeigt.** Die Cloudflare-Anfragen bleiben auf diese Seite begrenzt. Das Formular prüft zusätzlich ein verstecktes Bot-Feld und begrenzt zu schnelle Folgeanfragen. Vor dem E-Mail-Versand validiert der Server das Token und prüft Formularaktion und Website-Hostname. Bei Cloudflares Managed-Widget erscheint bei Bedarf ein Kontrollkästchen. GenerateBlocks-Pro-Formulare verwenden ihre eigenen Turnstile-Einstellungen. [Screenshot der Spam-Schutz-Einstellungen](SETTINGS-SCREENSHOTS.md#spam-protection) · [Cloudflare-Dokumentation](https://developers.cloudflare.com/turnstile/concepts/widget/)

### Analytics

Umami, Matomo oder Google Analytics 4 lassen sich auf das Portfolio beschränken oder für die gesamte Website aktivieren. SmartBeaver lädt den gewählten Anbieter erst nach Zustimmung. Besucher können die Zustimmung über die Dateneinstellungen im Fußbereich widerrufen. Angemeldete WordPress-Nutzer und Vorschauen sind vom SmartBeaver-Tracking ausgenommen. [Screenshots der Analytics-Einstellungen und der Besucherauswahl](SETTINGS-SCREENSHOTS.md#analytics)

#### Umami einrichten

Wähle unter **Datenschutz & Sicherheit → Tracking** den Anbieter **Umami**. Öffne in Umami die Einstellungen für die Website, deren Besuche du messen möchtest.

| Feld in SmartBeaver | Eintrag |
| --- | --- |
| **Website-ID / Mess-ID** | Die Website-ID aus Umami. Sie steht auch als `data-website-id` im Tracking-Code. |
| **HTTPS-Adresse für Umami oder Matomo** | Die vollständige Skriptadresse aus `src` im Umami-Tracking-Code, zum Beispiel `https://stats.example.com/statistik/script.js`. |
| **Umami-Serveradresse (optional)** | Die HTTPS-Basisadresse für die Datenerfassung, wenn diese von der Basisadresse des Skripts abweicht. Bei `https://stats.example.com/statistik/api/send` lautet der Eintrag `https://stats.example.com/statistik`. |

**Lass die Serveradresse leer**, wenn Umami aus der Skriptadresse den richtigen Empfangs-Endpunkt ableiten kann. Bei `https://stats.example.com/statistik/script.js` verwendet Umami standardmäßig `https://stats.example.com/statistik/api/send`. Das gilt auch, wenn deine WordPress-Seite auf einer anderen Domain liegt. Liefert etwa ein CDN das Skript aus und nimmt deine Umami-Instanz die Daten entgegen, trägst du die Basisadresse der Umami-Instanz in das optionale Feld ein. [Umami-Dokumentation zu `data-host-url`](https://docs.umami.is/docs/tracker-configuration#data-host-url)

## SmartBeaver in der Live-Demo

SmartBeaver ist ein WordPress-Plugin für Fotografie-Portfolios. Gestalte deine Startseite, ordne Bilder zu Serien und prüfe das Ergebnis für Desktop, Tablet und Handy direkt im Studio. [Live-Demo öffnen](https://mpp-service.de/).

### Clean up auf der Startseite

![Startseite mit dicht aneinanderliegenden Fotos unterschiedlicher Höhe. Unten rechts liegt der Schalter zum Leuchttisch.](assets/screenshot-1.jpg)

In der Demo liegen die Fotos im Originalformat lückenlos aneinander. Im Studio kannst du für Clean up auch ein Raster wählen und einstellen, ob die Galerie nach unten oder nach rechts scrollt.

### Versetzter Leuchttisch

![Desktop-Vorschau mit zwei versetzten Fotoreihen und Reglern für Bildgröße, Abstand und Neigung.](assets/screenshot-2.jpg)

Der versetzte Leuchttisch legt die Fotos wie Abzüge in versetzten Reihen aus. Unter **Layout ausprobieren** kannst du Bildgröße, Abstand und Neigung direkt in der Vorschau verändern.

### Serien im Vollbild entdecken

![Schwarz-Weiß-Foto im Vollbild der Serie City Portraits mit Pfeilen und Bildzähler.](assets/screenshot-3.jpg)

Öffne ein Foto im Vollbild und blättere mit den Pfeilen durch die öffentlichen Serien im Portfolio-Menü. Der Rundlauf verbindet die erste und letzte Serie in beide Richtungen. Er ist standardmäßig aktiv und lässt sich unter **Gestaltung → Galerielayouts → Serien** ausschalten.

### Startlayout und zweite Ansicht festlegen

![Fünf Layout-Karten und die Auswahl für primäres und sekundäres Layout. Darunter stehen die Clean-up-Optionen für Scrollrichtung, Anordnung und Bildformat.](assets/screenshot-4.jpg)

Unter **Gestaltung → Galerielayouts** legst du fest, welche Ansicht am Desktop zuerst erscheint und zu welcher Besucher wechseln können. Das Standardformat kann dem Original entsprechen, automatisch gewählt oder auf ein freigegebenes Seitenverhältnis festgelegt werden.

### Fotos auswählen und sortieren

![Zwei Fotoserien im Studio. Unter jedem Vorschaubild gibt es einen Startseiten-Schalter und eine Schaltfläche für den Ausschnitt.](assets/screenshot-5.jpg)

Unter **Portfolio → Galerien & Reihenfolge** fügst du Fotos hinzu und bringst sie per Ziehen in die gewünschte Reihenfolge. Über **Startseite** legst du für jedes Foto fest, ob es dort zusätzlich erscheint.

### Bildausschnitte gezielt setzen

![Ausschnitt-Editor mit verschiebbarem Fokuspunkt auf einem Pflanzenfoto und mehreren Zuschnittvorschauen.](assets/screenshot-6.jpg)

Setze den Fokuspunkt auf dein Hauptmotiv und vergleiche die Zuschnitte für verschiedene Ansichten. Die Originaldatei bleibt erhalten und ist im Vollbild vollständig zu sehen.

### Beiträge für soziale Netzwerke vorbereiten

Melde dich als WordPress-Administrator an. Auf der Startseite und auf Serienseiten öffnet **Mehr → Teilen** am Foto die Vorschau in den Farben der Website. Wähle das Einzelbild oder eine veröffentlichte Galerie als Ziel, bearbeite den Beitragsvorschlag und kopiere Text oder Link. Die Netzwerke stammen aus **Website → Social-Media-Profile**. Du kannst das Foto für den Upload im Netzwerk speichern.

Mit **Mehr → Bildausschnitt** öffnest du dasselbe Foto im Studio und bearbeitest dort Fokuspunkt, Modellname und Serienname. Das Menü ist nur in der angemeldeten Admin-Ansicht verfügbar.

### Handy-Ansicht im Studio prüfen

![Handy-Vorschau mit frei angeordneten Fotos und Reglern für das mobile Layout.](assets/screenshot-7.jpg)

In der Live-Vorschau wechselst du zwischen Desktop, Tablet und Handy. Probier das mobile Layout aus und übernimm die passenden Werte zum Speichern ins Formular.

Die Demo verwendet die [mitgelieferten CC0-Beispielfotos](https://github.com/herrMartin/smartbeaver/blob/main/CREDITS.md).

## Serien, Gestaltung und Website

- Öffne eine vorhandene Serie in Gutenberg und speichere den eingefügten Block **SmartBeaver-Seriengalerie**, um seine Position zu übernehmen. Verschiebe ihn zwischen anderen Blöcken oder lege mit dem Block eine neue Serie an. Bildauswahl und Layout sind auch im Studio verfügbar.
- Die zugeordnete Portfolio-Startseite zeigt beim Öffnen in Gutenberg den Block **SmartBeaver-Startgalerie**. Dort bearbeitest du die Fotoauswahl und die Leuchttisch-Ansicht pro Gerät. Speichere die Seite, um die Blockposition zu übernehmen.
- Unter **Design → Anpassen → SmartBeaver · Gestaltung** stehen die gleichen Design-Reiter wie im Studio bereit. Speichere Änderungen mit den SmartBeaver-Bedienelementen im Customizer.
- Unter **Einrichtung** kannst du einzelne Beispielseiten als Entwurf erstellen. Für einen Shop oder eine Auswahlgalerie füge den Block **Pictrs** ein und trage die HTTPS-Adresse aus deinem Shop ein. Besucher können die eingebettete Ansicht laden oder direkt zu Pictrs wechseln.
- Unter **Website → WordPress-Einstellungen** änderst du Titel, Untertitel, Website-Icon, Permalinks, Diskussion, Lesen und die Datenschutzseite.
- Unter **Optimierung → Bildgrößen** findest du die WordPress-Medienwerte und zwei Größenvorschläge. Für vorhandene Bilder wähle unter **Vorhandene Fotos · Kopien erstellen** die Vorschauen mit 320 und 480 Pixeln und ergänze die fehlenden Dateien.
- Unter **Website → Mobile Optimierung** kannst du den Menüknopf vergrößern und das Linkziel der Startseitenfotos einstellen. Über **Vorschaubilder verwalten** gelangst du zur Erzeugung fehlender responsiver Kopien.
- Unter **Website → Seiten** und **Portfolio → Serien** kannst du das WordPress-Beitragsbild auswählen und speichern. **Fehlende Größen ergänzen** erzeugt die benötigten Kopien für das ausgewählte Bild.
- Unter **Datenschutz & Sicherheit → Tracking** wählst du Umami, Matomo oder Google Analytics 4. Die [Umami-Einrichtung](#umami-einrichten) zeigt, welche URL in welches Feld gehört.
- Unter **Website → Turnstile** hinterlegst du Site Key und Secret Key. Der Schutz greift beim eingebauten SmartBeaver-Kontaktformular und lädt das Skript beim Ausgeben des Formulars.

## Start mit Beispielbildern

Auf einer leeren Website öffnest du **Einrichtung**, setzt den Bestätigungshaken und klickst auf **Beispielportfolio veröffentlichen**. SmartBeaver veröffentlicht sofort fünf Seiten und drei Beiträge und legt „Portfolio“ als WordPress-Startseite fest. Beim Installieren oder Aktualisieren allein passiert das nicht. Die WordPress-Beispielseite, der erste Begrüßungsbeitrag und der Datenschutzentwurf können bestehen bleiben.

- Unter **Portfolio → Galerien & Reihenfolge** tauschst du die [zwölf mitgelieferten CC0-Bilder](CREDITS.md) aus. Die Beiträge **post1**, **post2** und **post3** enthalten je vier davon und stehen untereinander im Serienmenü.
- **News** ist eine Seite mit eigener einspaltiger Serie im Hauptmenü. Ihre Bildauswahl ist unabhängig. Die Texte von **About** und **Contact** bearbeitest du im WordPress-Editor.
- **Contact** sendet E-Mail-Adresse und Nachricht über WordPress an die Administrationsadresse. Prüfe den Mailversand beim Hoster. SmartBeaver führt kein Nachrichtenarchiv. Zur Begrenzung der Anfragen speichert es kurzzeitig einen Hash der Netzwerkadresse.
- Ersetze den Blindtext im verlinkten **Impressum** vor der Nutzung. Prüfe auch die Datenschutzhinweise und das Kontaktformular.

## Fotos im Ausschnitt-Dialog durchgehen

Die Pfeile **←** und **→** speichern den Fokuspunkt sowie Modell- und Serienname und wechseln in der aktuellen Reihenfolge zum vorigen oder nächsten ausgewählten Foto. Bei aktivem Schieberegler verstellen die Pfeiltasten den Wert. **Zur Startseite hinzufügen** speichert nur diese eine Ergänzung sofort. Andere Änderungen an den Galerien speicherst du wie gewohnt separat.

## Installation und erste Schritte

**Direkt zu einem Bereich**  
Fahre mit der Maus über das Biber-Symbol oder tippe es auf einem Touchscreen an. Wähle im Menü den gewünschten Reiter. Mit der Tastatur öffnest du das Menü am Symbol mit der Eingabetaste, wechselst mit Tab zwischen den Links und schließt es mit Escape.

1. Sichere die Website und teste die Einrichtung auf einer Kopie. Lade das Plugin-ZIP unter Plugins → Installieren → Plugin hochladen hoch. Aktiviere SmartBeaver. Verwende nur eine Studio-Variante pro Website. Öffne SmartBeaver über das Biber-Symbol oben in der WordPress-Werkzeugleiste oder über den Eintrag links im Dashboard.
2. Unter **SmartBeaver → Einrichtung** auf **Leere Portfolio-Seite anlegen** klicken. SmartBeaver legt die Seite „Portfolio“ als Entwurf an und ordnet sie direkt zu. Alternativ eine vorhandene leere Seite unter **Portfolio-Startseite** auswählen und **Zuordnung speichern** drücken. Weitere Seiten für Serien, News, Über uns, Kontakt und Datenschutz sind optional. Nur zugeordnete Seiten und Serien erhalten das Portfolio-Layout.
3. Das Website-Logo wird übernommen. Alternativ ein Logo aus der Mediathek wählen. Die Invertierung eignet sich für schwarze Logos mit transparentem Hintergrund.
4. Unter Galerien & Reihenfolge Fotos auswählen, sortieren und speichern. Auf der Portfolio-Startseite ersetzt die Galerie die sichtbare Ausgabe des Inhalts, sobald Bilder vorhanden sind. Auf Serienseiten bestimmt der Galerieblock die Position. Bei veröffentlichten Beiträgen mit Bildern steht die zusätzliche Startseitenauswahl unter „Meta boxes“ bereit.
5. Unter **Website → Navigation** die Standardnavigation anpassen oder über **Menü bearbeiten** den WordPress-Menüeditor öffnen. Dort kannst du ein Haupt- oder Zusatzmenü mit verschachtelten Einträgen zuweisen. Die [Menüpositionen und Übernahme](#wordpress-menüs) sind unten beschrieben.
6. Unter **Einrichtung** die Vorschau öffnen. Über **Seite bearbeiten** kannst du den Entwurf in WordPress veröffentlichen. Wenn er die Startseite der Website werden soll, wähle ihn unter **Einstellungen → Lesen** als statische Startseite aus.

## Updates von GitHub

Ab 1.17.1 sucht die aktive öffentliche Ausgabe bei der regulären WordPress-Aktualisierungssuche nach neuen Versionen. Das funktioniert bei Einzelinstallationen mit PHP-OpenSSL und einer Verbindung zu GitHub. Für den Umstieg von 1.17.0 oder älter einmal das neue ZIP über **Plugins → Installieren → Plugin hochladen** einspielen und die bestehende Version ersetzen. Der Plugin-Ordner muss `smartbeaver` heißen.

1. Öffne **SmartBeaver → System → Updates**. Bei einer Neuinstallation ist GitHub voreingestellt. Bereits gewählte Quellen bleiben erhalten. Dort kannst du GitHub als Quelle aktivieren und die Verbindung prüfen.
2. Wähle unter **Plugins → Installierte Plugins** bei SmartBeaver **Automatische Aktualisierungen aktivieren**. Wenn du die Automatik ausgeschaltet lässt, kannst du jedes verfügbare Update einzeln freigeben.
3. Um auch die Suche zu stoppen, wähle unter **System → Updates → Andere Quelle oder Updatesuche ausschalten** die entsprechende Option.

Für die Prüfung ruft dein Server eine kleine signierte Versionsdatei von GitHub ab. Bei der Installation lädt er das ZIP der geprüften Version. Bei ungültiger Signatur oder abweichender Prüfsumme bricht SmartBeaver ab. Die Prüfung benötigt kein GitHub-Konto. Das Installationspaket ist das ZIP, die Versionsdatei dient dem Updater.

## Impressum und Datenschutz

1. Wähle unter **Einrichtung → Rechtliche Links** eine Impressumsseite oder lege dort einen Impressumsentwurf an. Der Linktext lässt sich dort ändern.
2. Wähle die Datenschutzerklärung unter **Website → WordPress-Einstellungen → Datenschutz** aus.
3. Sobald die Seiten veröffentlicht und ohne Passwort erreichbar sind, erscheinen ihre Links am unteren Rand jeder Seite.

## Serien und Vollbild

Öffne die Serie im WordPress-Editor und aktiviere unter **SmartBeaver · Galerieansicht** die Option **Einspaltige Galerie am Menü ausrichten**. Speichere die Seite oder den Beitrag. Bei einer Spalte beginnen die Fotos links an der Überschrift und enden rechts am Menü oder am mobilen Menüknopf. Mehrspaltige Ansichten behalten ihre Abstände.

Neue Serien unter **Portfolio → Serien** werden als Beitragsentwürfe angelegt. Bestehende Seiten behalten ihren Typ. Mit **System → Umwandeln** kannst du eine einzelne Seite oder einen Beitrag suchen, die angezeigte Änderung prüfen und bestätigen. Die ID, die Galerie und die verknüpften klassischen Menüeinträge bleiben erhalten. Prüfe anschließend die Adresse, manuelle Links und Blockmenüs. Veröffentlichte Beiträge können im Blog und Feed erscheinen.

Im Vollbild führt das Mausrad nach unten oder ein Wischen nach links zum nächsten Bild. Nach oben oder nach rechts geht es zurück. Ist neben dem Zähler ein Link sichtbar, öffnet ein weiterer Klick aufs große Startseitenfoto die erste passende öffentliche Serie in Menüreihenfolge. Ohne passende Serie führt er zum neuesten öffentlichen Beitrag mit demselben Foto.

## Einstellungen

- Sprache oben im Kopfbereich getrennt für SmartBeaver und die Bedienelemente der Website einstellen und speichern. Inhalte, Seitentitel und Formulartexte bleiben unverändert. Im Bereich Galerieschalter lassen sich für jede Aktion deutsche und englische Texte sowie ein Symbol wählen. Änderungen an den Schaltern gemeinsam mit dem Hintergrund speichern.

- Hintergrund & Übergänge steuert alle Studio-Seiten. Weiß ist die Ausgangsfarbe. Ein optionales Cover liegt darüber. Bildunschärfe und Bilddeckkraft sind getrennt von der Hinterlegung der Startseitenbedienung. Desktop-„Series“ reagiert auf die Maus. Auf dem Handy öffnet ein Tipp auf ein Leuchttischfoto die Vollbildansicht. Reduzierte Bewegung wird berücksichtigt.
- **Schriften** verwendet zunächst die Schrift des Themes. Du kannst WordPress-Schriften und lokale WOFF2-Dateien wählen. Die Auswahl gilt für das Portfolio. Wenn die dynamische Typografie von GeneratePress verfügbar ist, kannst du die Schriften zusätzlich für das ganze Theme übernehmen. Bei einer neuen Installation ist diese Synchronisierung ausgeschaltet. Bestehende Einstellungen bleiben erhalten.
- Bildunterschriften steuert Serie und Model im Vollbild. Pro Foto lassen sich Namen in der Mediathek sowie Namen und Sichtbarkeit im Beitragseditor ändern. Änderungen gelten überall, wo dasselbe Foto im Studio erscheint.
- **Kontakt** lässt sich im WordPress-Editor gestalten. Unter „Einrichtung“ kannst du eine öffentliche E-Mail-Adresse als Kontaktlink angeben. Der zusätzliche Reiter „Kontaktformulare“ erscheint bei aktivem Forms-Modul von GenerateBlocks Pro.
- Vorschau und Bearbeitung führt zu den zugeordneten Seiten.

## Grenzen

Das Plugin erstellt keine Formulare oder Rechtstexte. Das Frontend startet auf Englisch, das Backend auf Deutsch. Ein separates Cache-Plugin oder CDN kann nach Änderungen eine manuelle Aktualisierung benötigen.

## Galerieschalter
Unter „Hintergrund & Übergänge“ pro Aktion ein Symbol wählen, die Größe (12–48 px) einstellen und speichern. Für eigene Zeichen ein einzelnes Symbol wie ✦ einfügen. Die Vorschau folgt der Website-Sprache.

## Schriften lokal einbinden
Neben jeder Zeile steht „Google Fonts“ für die Suche im mitgelieferten WordPress-Katalog und „Hochladen“ für eigene statische WOFF2-Dateien. Der Import speichert die Dateien auf dem Server. Danach „Schriften speichern“ wählen. Bei Bedarf die optionale Synchronisierung mit GeneratePress aktivieren. Individuelle Blockstile und externe Einbindungen anderer Plugins bleiben separat. Quelle des Katalogs https://s.w.org/images/fonts/wp-7.2/collections/google-fonts-with-preview.json

Pro Zeile kannst du das Gewicht auswählen und die flexible Schriftgröße aktivieren. Handy und Desktop definieren die Größen bei 360 und 1440 px Breite. Die Vorschau zeigt den zuletzt bewegten Regler. Bei aktivierter Synchronisierung übernimmt GeneratePress die CSS-Größe. Deaktivieren und erneut synchronisieren stellt die vorherigen Größen wieder her, sofern sie zwischenzeitlich unverändert geblieben sind.

Unter Navigation ist „Menü beim Scrollen oben halten“ standardmäßig aktiv. Ändere das Häkchen und klicke auf „Navigation speichern“, um die Position für alle SmartBeaver-Seiten anzupassen.

## Live-Vorschau und Designvorlagen
Die Live-Vorschau öffnet zugewiesene Seiten auf derselben Domain mit den aktuellen Eingaben im Backend. Desktop verwendet 1440 px, Handy 390 px. Die Vorschau speichert nichts. Sie berücksichtigt die Bildauswahl, Menüposition und Reihenfolge, Farben, Übergänge und die Portfolio-Schriftregeln. Der Formularversand ist gesperrt.
Unter Designvorlagen exportierst du ein JSON. Beim Einlesen werden passende Felder im aktuellen Fenster befüllt. Kontrolliere sie vor „Vorlage anwenden“. So übernimmst du die vier Hauptschriftregeln, Farben, Deckkraft, Blur, Übergänge, Galerieschalter und Menüposition. Die Übernahme wechselt die Portfolio-Schriften auf lokale Steuerung, ohne GeneratePress zu ändern. Schriftdateien, Formular- und Zugangsdaten sowie Menüpunkte und Medien werden nicht übertragen. Fehlende Schriften zuerst lokal installieren und die Vorlage erneut laden.

## Bildgrößen
Beim Öffnen des Reiters werden alle gespeicherten Galerien geprüft. „Mediathek prüfen“ prüft zusätzlich weitere Bilder. Die Grenze ist 2.880 Pixel Höhe. Die Kopie gilt für alle SmartBeaver-Galerien und die Lightbox dieses Bildes. Die Originaldatei bleibt gespeichert. Mit „Original verwenden“ wechselst du zurück. WordPress kann beim Upload bereits kleinere Versionen erzeugt haben. Die Funktion ist für statische JPEG-, PNG-, WebP- und AVIF-Dateien mit passender Serverunterstützung gedacht.

WordPress legt bei neuen Uploads Varianten mit 512, 1080, 1440, 1920 und 1964 px Höhe an, soweit die Quelle groß genug ist. Passe die Höhen bei Bedarf an. Entfernen einer Größe löscht keine existierenden Dateien. „Fehlende Galeriegrößen erstellen“ ergänzt Varianten für gespeicherte Galerien. Die Lightbox berücksichtigt die verfügbare Fläche, das Seitenverhältnis und die Pixeldichte. Der 2880-px-Check ist davon unabhängig.

## Bereiche

| Bereich | Werkzeuge |
| --- | --- |
| Portfolio | Serien, Galerien und Reihenfolge, Bildunterschriften, Fotos ohne Galerie |
| Gestaltung | Galerielayouts, Hintergrund und Übergänge, Schriften, Designbibliothek |
| Website | Navigation, Seiten, Social-Media-Profile und optionale Kontaktformulare |
| WordPress | Benutzerprofil, Website-Identität, Permalinks, Diskussion, Lesen und Datenschutzseite |
| Datenschutz & Sicherheit | Tracking und Spam-Schutz |
| Optimierung | Cache und Mediathek, Bildgrößen und mobile Optimierung |
| System | Galerie-Check, Umwandeln, Verlauf, MCP-Anbindung und Updates |

**Einrichtung** steht bei einem neuen Portfolio an erster Stelle. Sobald eine öffentliche Portfolio-Startseite mit Fotos zugeordnet ist, steht **Einrichtung** unter **System**.

Unter **Portfolio → Galerien & Reihenfolge** zeigt jede Serie, wie viele ihrer markierten Fotos auf der Startseite stehen. **Alle auf Startseite zeigen** ergänzt fehlende Fotos am Ende. **Von Startseite nehmen** entfernt sie nur aus der Startseitenauswahl. Ein Foto mit derselben Medien-ID in mehreren Serien steht dort nur einmal. Unter **Bilder ohne Galerie** lassen sich mehrere Fotos auf einmal einer Galerie hinzufügen. Speichern oder ein Reiterwechsel übernimmt die Auswahl.

## Menü und Seiten

Die Startseitengalerie füllt die gesamte Fensterbreite. Unter **Website → Navigation** legst du die maximale Breite für Unterseiten, Kopfzeile und Bedienelemente fest. Der freie Leuchttisch lässt sich wie in 2.0.43 stufenlos verschieben. Individuelle Bildgrößen und Abstände für Mobilgeräte bleiben erhalten.

### WordPress-Menüs

Unter **Website → Navigation → Menü bearbeiten** öffnet sich derselbe Editor wie unter **Design → Menüs**. Mit **Menü erstellen** legst du ein neues Menü an. **Ansicht anpassen** blendet weitere Felder für Linkziel, Titelattribut, CSS-Klassen, Linkbeziehungen und Beschreibung ein. Speichere Menüeinträge im WordPress-Editor mit **Menü speichern**. Über **In WordPress öffnen** erreichst du den Editor auch in einem eigenen Tab.

![Der WordPress-Menüeditor in SmartBeaver Studio mit Beispielen für Menüeinträge und Unterpunkte](assets/settings/navigation-menu.jpg)

Unter **Positionen verwalten** stehen zwei Plätze zur Verfügung.

- **SmartBeaver · Hauptmenü** ersetzt die Standardnavigation. Wenn du die Zuweisung entfernst, erscheint die bisherige Standardnavigation wieder.
- **SmartBeaver · Zusatzmenü** hängt weitere Links an. Ein bereits in SmartBeaver gewähltes Zusatzmenü bleibt beim Update zugewiesen.

Mit **Standardmenü als WordPress-Hauptmenü übernehmen** erstellst du aus den gespeicherten aktiven Einträgen ein neues WordPress-Menü und weist es direkt zu. Speichere offene Änderungen vorher. Danach bearbeitest du die Einträge in beiden Ansichten am selben WordPress-Menü. Die bisherige Standardnavigation bleibt separat erhalten.

**In SmartBeaver anzeigen** gilt auch für untergeordnete Einträge. Bei aktivierter Entwurfsregel kann das Entfernen oder Ausblenden von Einträgen oder der Wechsel einer Menüposition dazu führen, dass Seiten und Beiträge zu Entwürfen werden. Prüfe deshalb zuerst die Zuweisungen. Die erneute Aufnahme ins Menü veröffentlicht einen Entwurf nicht automatisch.

### SmartBeaver-Standardnavigation

Unter **Website → Navigation** direkt in eine Menüzeile schreiben. Prüfe den Pfad und die ID der Seite. „Navigation speichern“ übernimmt den Namen für beide Ebenen, die Seite und direkt mit ihr verknüpfte Einträge in klassischen WordPress-Menüs. Eine einzelne, einfache H1 mit dem bisherigen Titel wird ebenfalls geändert. Eine abweichende Überschrift bleibt stehen. Ein Beitrag aus einem WordPress-Menü lässt sich für diese Änderung ausdrücklich auswählen. Gleiche Namen allein verknüpfen keine Inhalte.

„Zurücksetzen“ entfernt die eigene Menübeschriftung und lässt den aktuellen Seitentitel bestehen. Der Schalter zum Öffnen des Untermenüs hat keine eigene Seite. Individuelle Links, Permalinks und der Veröffentlichungsstatus bleiben erhalten.

Unter **Portfolio → Galerien & Reihenfolge → Fotos hinzufügen** mehrere Bilder nacheinander anklicken oder antippen. Ein zweiter Klick hebt die Auswahl auf. „Auswahl hinzufügen“ übernimmt die Fotos in die jeweilige Galerie. Bereits enthaltene Fotos behalten ihren Platz.

„Automatisch“ erhält die bisherige Darstellung. Für einen hellen, dezenten Hintergrund wähle „Mattglas“. Über „Eigener Stil“ lassen sich Farben, Rand, Abstände und Deckkraft anpassen. Das geöffnete Handymenü und das Untermenü bleiben für die Lesbarkeit mindestens zu 92 % deckend. Die Designbibliothek übernimmt den Stil. Menünamen gehören zur jeweiligen Website.

Unter **Website → Seiten** führt die Fotozahl zur Bildauswahl. „Ausschnitt“ zeigt am Beispiel von Quadrat, Hochformat und Querformat, wie ein Foto beschnitten wird. Ziehe den Kreis auf das Motiv und speichere den Ausschnitt. Das Original bleibt erhalten.

## Optionale Integration mit GenerateBlocks Pro

Wenn das Forms-Modul aktiv ist, unter **Website → Kontaktformulare** ein veröffentlichtes Formular wählen. Prüfe Empfänger, Datenschutzseite und Zustellung. Die Suche und der Filter grenzen die Liste ein. Markierungen bleiben beim Filtern erhalten. **Formular am Ende einfügen** zeigt die gewählten Ziele zur Bestätigung. Veröffentlichte Inhalte ändern sich sofort, Entwürfe bleiben Entwürfe.

Der native GenerateBlocks-Block lässt sich im Seiten- oder Beitragseditor verschieben und entfernen. **Formular bearbeiten** öffnet die gemeinsam verwendeten Felder und Empfänger. Eine bestehende automatische Einbindung desselben Formulars wird bei der Umstellung durch den Block ersetzt. Bestehende Formularblöcke direkt im Editor bearbeiten.

## Serienvorschau

Unter **Gestaltung → Galerielayouts → Serien → Layout ausprobieren** kannst du den Standard mit den Fotos verschiedener Serien prüfen. Wähle die Serie im Vorschaufenster aus. Tablet und Desktop teilen sich die Abstände. Die Spaltenzahl lässt sich je Gerät ändern.

Öffne unter **Serien und Abweichungen** eine Serie und wähle **Diese Serie ausprobieren**, um nur für diese Serie Werte zu ändern. **Ins Formular übernehmen** überträgt die Änderungen. Schließen verwirft den Versuch.

**Standard auf alle Serien anwenden** setzt alle individuellen Layouts, Abstände, Spalten und Bildgrößen auf den Standard zurück. Mit **Rückgängig** lässt sich der vorherige Stand sofort wiederherstellen. Speichern oder ein Reiterwechsel übernimmt die Änderungen auf der Website.

## Exhibition

Öffne **Gestaltung → Galerielayouts → Startseite → Layout ausprobieren**. Wähle im Vorschaufenster **Exhibition**. Wechsel zwischen Desktop, Tablet und Handy. Auf dem Desktop und Tablet kannst du mit dem Mausrad oder den Pfeilen durch die Bilder blättern. Mit der Tabulatortaste kannst du ein Bild fokussieren und dann mit den Pfeiltasten wechseln. Die Eingabetaste öffnet das Foto.

Die Vorgabe verwendet eine warmweiße Wand, Papier mit einem weichen Schatten, 32 px Passepartout und 120 px Abstand. Die Bildhöhe orientiert sich an 66 % der verfügbaren Fensterhöhe. Die Darstellung hält Platz für Menü und Beschriftung frei und berücksichtigt das Bildformat. Auf schmalen Geräten wird das Passepartout kleiner.

„Nr. und Bildunterschrift“ nutzt die vorhandenen Beschriftungen. Für eine ruhigere Darstellung wähle „Nur Nummer“ oder „Keine“. Auf dem Handy stehen die Fotos untereinander.

**Schließen** verwirft den Versuch im Vorschaufenster. **Ins Formular übernehmen** überträgt ihn in den Reiter. **Galerieeinstellungen speichern** oder ein Reiterwechsel speichert die Werte für die Website. Als Startansicht muss unter **Gestaltung → Hintergrund & Übergänge** der Modus Shuffle gewählt sein, damit Exhibition sofort erscheint.

## Shuffle auf der Startseite

Unter **Gestaltung → Galerielayouts → Startseite** öffnet **Layout ausprobieren** eine Vorschau mit den vorhandenen Fotos. Beim Ausprobieren startet die Vorschau immer im Shuffle-Modus. Die öffentliche Startansicht bleibt separat unter „Hintergrund & Übergänge“ einstellbar.

| Anordnung | Bildgröße | Abstand | Neigung | Durchhang |
| --- | ---: | ---: | ---: | ---: |
| Leuchttisch · frei, bisherige Vorgabe | 100 % | 100 % | 3° | — |
| Leuchttisch · versetzt, Vorschlag für mehr Freiraum | 95 % | 125 % | 4° | — |
| Wäscheleine, Vorschlag für große Abzüge | 105 % | 110 % | 4° | 8 % |

Der freie Leuchttisch erlaubt Überlappungen. Bei den versetzten Reihen bleiben die Fotos getrennt. An der Wäscheleine folgen die Klammern dem Durchhang. Die Neigung bestimmt, wie stark sich die Bilder insgesamt drehen. Mit 0° stehen alle gerade. Die Prozentangabe für den Abstand ist relativ zum jeweiligen Ausgangslayout.

Unter **Gestaltung → Galerielayouts → Startseite → Handy** kannst du das mobile Layout unabhängig von Desktop und Tablet wählen. „Einzelbilder untereinander“ zeigt ein Foto pro Zeile. Wäscheleine und Exhibition behalten ihren Stil. „Leuchttisch · frei“ kombiniert verschiedene Bildgrößen und leichte Überlagerungen. „Leuchttisch · versetzt“ lässt Platz zwischen allen Bildern.

In der **Handy-Vorschau** stehen zwei, drei oder vier Fotos nebeneinander. „Kompakt“ beginnt mit drei. Die Handyansicht gilt bis 700 Pixel Breite und auf Touchgeräten im Querformat bis 960 × 500 Pixel.

Unter **iPad im Hochformat** wählst du unabhängig davon einen Leuchttisch mit drei, vier oder fünf Fotos nebeneinander. Probiere in der **iPad-Vorschau** zuerst „Kompakt“ mit vier aus. Die Auswahl gilt im Hochformat von 701 bis 1.100 Pixeln Breite, wenn der Browser einen Touchscreen als primäres Eingabegerät meldet. Bei Maus oder Trackpad bleibt der freie Leuchttisch oberhalb von 700 Pixeln in der Desktopansicht. Die iPad-Vorschau simuliert die Touchansicht. Im Querformat kehrt die Desktopansicht zurück.

Breite, Abstand und Neigung kannst du pro Gerät anpassen. Mit „Ins Formular übernehmen“ kopierst du die Vorschauwerte. Speichere anschließend die Galerieeinstellungen. Auf beiden Leuchttischen scrollst du nach unten. **Clean up** unten rechts zeigt die Fotos einzeln untereinander. **Shuffle** bringt dich zum gewählten Leuchttisch zurück. In beiden Ansichten öffnet ein Tipp das Foto im Vollbild. Das Umschalten ändert die gespeicherte Startansicht nicht.

**Schließen** verwirft den Versuch. **Ins Formular übernehmen** kopiert die Werte in den Reiter. **Galerieeinstellungen speichern** oder ein Reiterwechsel speichert sie für die Website. Die Designbibliothek übernimmt die Shuffle-Einstellungen mit dem übrigen Design. Bildauswahl, Reihenfolge und Originaldateien bleiben erhalten.

## Galerielayouts
Das Originalformat ist der Standard. Im Raster sind die Vorschaubilder quadratisch. Die vier Außenränder und die Abstände zwischen Spalten und Bildern sind unabhängig. Leere Felder in einer Serie erben den zentralen Wert. 0 steht für keinen Abstand. Die Übersicht markiert eigene Werte. Erst Speichern veröffentlicht die Änderung.
## Startseite und Links
Im Galerieschalter wählst du die Startansicht für Desktop und Tablet. Die beiden mobilen Leuchttische haben eine eigene Startansicht. Navigation bietet getrennte Einstellungen für aktuelle Links und Hover im Menü sowie für andere Textlinks.
## Optimierung
Die Größen Vorschaubild, Mittel und Groß unter Bildgrößen teilen ihre Werte mit Einstellungen → Medien. Deaktivierte Größen werden für neue Uploads auf 0 gesetzt. Die bisherigen Maße bleiben im Plugin abrufbar. Die Übersicht unter Optimierung erfasst lokale Dateien aus der Mediathek, einschließlich der in den Metadaten verzeichneten Varianten. Diese Summe ist kein Maß für die gesamte WordPress-Installation. Entferne nicht mehr benötigte Varianten erst nach Prüfung der Liste.
Die Prüfungen für Medien, PDF, Schriften und andere Bildformate sind Hinweise. Externe Links, Theme-Code, eigene Tabellen, Cache-Dateien und dynamische Verwendungen sind nicht vollständig erkennbar. Sichere Dateien und Datenbank. Die Löschaktion für Mediathek-Einträge betrifft das gesamte Medium, die Bereinigung deaktivierter Größen nur die gewählte Variante. Schriften im Theme und Plugin werden nicht gelöscht.
Bei der Bildhöhenprüfung kannst du Kopien mit 2.880 px erzeugen. Die separate Löschaktion ersetzt Dateien über 2.880 px am selben Pfad dauerhaft durch verkleinerte Fassungen. Die Bildadresse und der Eintrag bleiben erhalten. Metadaten der ursprünglichen Datei können beim Neuberechnen entfallen.

## Spalten und Startseite
Unter Galerielayouts gelten zunächst 3/3/1 Spalten für Desktop, Tablet und Mobil. Pro Serie oder im Seiteneditor überschreibt jeder Regler nur sein Gerät. Standard stellt die Vererbung wieder her. Auf der Startseite ändern Shuffle (50–140 %), Clean up (1–8 Reihen) und Mobil (50–100 % Breite) die Anzeige. Dateien bleiben unverändert. Einstellungen werden beim Reiterwechsel gespeichert. Vorlagen und Dateiaktionen separat bestätigen.

## JPEG → WebP
Unter Optimierung JPEGs prüfen, Bild auswählen und Vorschau testen. Der Vergleich zeigt Hauptdatei und Summe der JPEGs. Qualität 82 ist voreingestellt. Ersetzen betrifft alle registrierten JPEG-Varianten des gewählten Fotos oder aller geprüften Fotos. Vorher sichern. Private ZIP-Sicherungen benötigen ein beschreibbares Verzeichnis außerhalb des Webroots (optional SMARTBEAVER_PRIVATE_DIR). Den Reiter während des Laufs geöffnet lassen. Externe Links, CSS und EXIF prüfen.

SmartBeaver verarbeitet bis zu drei Fotos pro Anfrage. „Anhalten“ beendet die Umwandlung nach dem laufenden Paket. Unter **Optimierung → Cache & Mediathek** steht neben jeder JPEG-Sicherung ein eigener Löschknopf. Das ZIP wird erst beim Download erstellt. Lade es zuerst herunter, falls du die JPEGs behalten möchtest. Nach deiner Bestätigung löscht SmartBeaver die privaten JPEG-Kopien dieser Sicherung dauerhaft. Die WebP-Dateien bleiben erhalten.

## Geladene Bildgrößen
Unter **Optimierung → Bildgrößen → Auslieferung** sind die Größen für Serien und Startseite getrennt wählbar. Jede Serie kann abweichen. In den Galerielayouts führt „Ändern“ direkt zur passenden Auswahl. Bei eingeschränkter Auswahl lädt die Galerie nur freigegebene lokale Varianten. Fotos ohne passende Datei entfallen. „Fotos anzeigen“ zeigt die betroffenen Bilder. Die Vollbildansicht ist unabhängig. Nur das Thumbnail darf zugeschnitten werden.
Unter Bildgrößen lassen sich fehlende Varianten ergänzen oder ausgewählte Größen neu erstellen. Die Quelle ist das WordPress-Original, ersatzweise die Hauptdatei. Bei Änderungen der Maße bleiben ältere Dateien unter anderen Namen zur Sicherheit erhalten. Nach dem Lauf neu laden.

## Position der Galerieschalter
Unter Hintergrund → Galerieschalter für Shuffle / Clean up und Galeriepfeile jeweils die Ecke wählen. Horizontaler Abstand in Prozent der Fensterbreite, vertikaler Abstand in Pixeln. Die Standardwerte sind unten rechts bzw. unten links mit 3 % und 22 px. Bei Konflikten haben Menü und Logo Vorrang. Auf den senkrechten Leuchttischen steht der Schalter immer unten rechts. Wenn du direkt „Einzelbilder untereinander“ als Handy-Layout wählst, bleibt die Liste ohne Schalter.
