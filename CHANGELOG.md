# SmartBeaver · Portable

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
