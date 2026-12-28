# Changelog

Alle nennenswerten Änderungen an **Curricu:lr Terminplan** stehen hier.
Das Format folgt [Keep a Changelog](https://keepachangelog.com/de/1.1.0/), die Versionierung folgt [Semantic Versioning](https://semver.org/lang/de/).
Frühere Änderungen stehen im Plugin unter **Einstellungen → Schul-Terminplan** (Versionsverlauf).

## [Unreleased]

## [5.1.0] – 2026-12-28

### Neu
- Website und Kalender-Abos zeigen den zuletzt als „Öffentlich“ gesendeten Stand. Entwürfe und interne Stände bleiben im Planer und in der Entwurf-Vorschau.
- Ein veröffentlichter Plan lässt sich entfernen: **Einstellungen → Schul-Terminplan → Von der Website nehmen**. Beim Schuljahr steht, welche Version öffentlich ist.

### Geändert
- Die Entwurf-Vorschau zeigt auch neuere, noch nicht veröffentlichte Änderungen am aktiven Schuljahr. Bei mehreren Entwürfen erscheint ein Umschalter.
- Kategorien der Website ändern sich erst mit der Veröffentlichung.
- Schnittstelle zum Planer: Die Antworten beim Laden und Speichern enthalten zusätzlich `publicVersion`.
- Die tägliche Sicherung enthält auch den veröffentlichten Stand, wenn er vom neuesten abweicht.

### Was Sie beim Update tun müssen
1. Erstellen Sie eine Datensicherung und installieren Sie die neue Version. Der bisher sichtbare Stand jedes Schuljahres gilt danach als veröffentlicht.
2. Lesen Sie den Hinweis unter **Einstellungen → Schul-Terminplan**. Er nennt Pläne, die im Planer nicht auf „Öffentlich“ stehen.
3. Wählen Sie für diese Pläne im Planer **Öffentlich schalten**. Sonst erscheinen neue Änderungen nicht mehr auf der Website.
4. Soll ein genannter Plan nicht öffentlich sein, wählen Sie **Von der Website nehmen**.

## [5.0.0] – 2026-12-24

### Neu
- Kalender-Links lassen sich je Schuljahr erneuern: **Einstellungen → Schul-Terminplan → Kalender-Links**.
- Weitere Schuljahre lassen sich für den Umschalter auf der Website freigeben.

### Geändert
- Jede Gruppe hat einen eigenen Kalender-Link. Beim Update werden die Links aller Schuljahre mit Gruppen einmalig erneuert.
- Besucher können über den Umschalter nur das aktive Schuljahr und freigegebene Schuljahre öffnen.
- Neue Kalender beginnen als Entwurf. **Als aktives Schuljahr setzen** macht den Kalender „Alle Termine“ sichtbar.
- Die Entwurf-Vorschau zeigt neue Schuljahre aus dem Planer ohne weiteren Schritt.
- Die täglichen Sicherungen im Upload-Verzeichnis haben neue Dateinamen. Vorhandene Dateien werden umbenannt.
- Schnittstelle zum Planer: Schuljahresdaten werden beim Speichern geprüft. Bei einem Bearbeitungskonflikt nennt die Antwort auch die Stufe, und die Versionsnummer in der Versionsliste ist eine Zahl.

### Behoben
- Ansichten einer Gruppe zeigen auch bei Wochenend-Terminen und Anmerkungen nur, was zu dieser Gruppe gehört.
- Bei mehr als sieben Gruppenkalendern erscheint eine verständliche Meldung.
- Gruppen mit ähnlichen Namen wie „Jg. 1/2“ und „Jg. 12“ haben getrennte Kalender.
- Kalender-Links funktionieren auch bei Gruppennamen mit Schrägstrich oder Anführungszeichen, wenn WordPress einfache Permalinks nutzt.

### Was Sie beim Update tun müssen
1. Erstellen Sie eine Datensicherung und installieren Sie die neue Version.
2. Öffnen Sie **Einstellungen → Schul-Terminplan**. Der Hinweis nennt die betroffenen Schuljahre.
3. Richten Sie das Kalender-Abo in IServ mit dem neuen Link neu ein.
4. Geben Sie die neuen Links an alle weiter, die den Kalender abonniert haben. Gruppen erhalten nur den Link ihrer Gruppe.
5. Senden Sie den Plan im Planer erneut und führen Sie **Kalender einrichten** aus. Erst danach zeigt der Planer die neuen Links.
6. Prüfen Sie Seiten mit eigenen Links auf ältere Schuljahre. Geben Sie diese Schuljahre bei Bedarf für den Umschalter frei.

## [4.47.1] – 2026-12-23

### Neu
- Die Lizenztexte der Schrift Inter und der Lucide-Symbole liegen dem Plugin bei.

### Geändert
- Der Konverter funktioniert ohne Internetverbindung. Schrift und Excel-Bibliothek sind in der Datei enthalten.

### Behoben
- Konverter: Beim Import der Schulwochen-Vorlage gehen die Herbstferien nicht mehr verloren, wenn die erste Zeile im Blatt „Ferien“ leer ist.
- Konverter 2.5: Der Excel-Export funktioniert wieder.
- Darstellung **Raster**: Sprünge zu Suchtreffern und Wochen landen nach einem Quartalswechsel nicht mehr teilweise unter der Kopfzeile.

### Sicherheit
- Konverter: Excel-Bibliothek SheetJS auf 0.20.3 aktualisiert.

## [4.47.0] – 2026-12-22

### Sicherheit
- Die IServ-Anmeldung lässt sich fest mit dem Browser-Tab verbinden, in dem sie begonnen wurde. Dafür müssen auch Planer und Klausurplaner aktualisiert werden.

## [4.46.3] – 2026-11-26

### Sicherheit
- Die IServ-Anmeldung setzt eine ausdrücklich konfigurierte, gültige HTTPS-Adresse des Planers voraus. Ohne diese Einstellung werden Anmeldung und Token-Austausch verweigert; die feste Entwickler-Adresse entfällt als Rückfallwert.
- Anmeldung und Token-Austausch erhalten eine Abrufbegrenzung. Bei Kalender-Abos werden nur Abrufe mit ungültigem Token oder unbekanntem Schuljahr begrenzt. Gültige Kalender-Abos bleiben unbegrenzt.
- Beim Deinstallieren bleiben standardmäßig alle gespeicherten Daten erhalten. Mit ausdrücklich aktiviertem Löschhaken werden auch Jahrespläne, Revisionen, Einstellungen, Protokolle und lokale Sicherungen entfernt.
- Sicherheits-Meldeweg und Datenschutz-Dokumentation ergänzt.
- Browser-Zugriff (CORS) auf die REST-Schnittstelle ist jetzt tatsächlich beschränkt. Bisher überschrieb WordPress die Einstellung und erlaubte jede Herkunft.

### Was Sie beim Update auf 4.46.3 tun müssen
1. Prüfen Sie vor der Installation, dass `CURRICULR_SPA_URL` in `wp-config.php` steht und die gültige HTTPS-Adresse Ihres Planers enthält. Fehlt sie oder ist sie ungültig, funktioniert die Anmeldung nach dem Update nicht mehr. Geben Sie keine Zugangsdaten weiter.
2. Erlaubt sind der Planer aus `CURRICULR_SPA_URL`, registrierte Apps und die unter **System & Logs** gespeicherte zusätzliche Planner-Adresse. Pfad und Standard-Port dieser Adresse werden ignoriert. Rufen andere Websites die Schnittstelle oder die Kalender-Abos per Browser-Skript ab, werden sie jetzt blockiert. Kalender-Programme sind nicht betroffen. Prüfen Sie nach dem Update Anmeldung und Übertragung eines Plans.
3. Unter **Einstellungen → Schul-Terminplan → System & Logs** ist **Beim Deinstallieren alle Daten löschen** standardmäßig ausgeschaltet. Aktivieren Sie den Haken nur, wenn beim späteren Löschen des Plugins auch die Daten endgültig entfernt werden sollen. Exportieren Sie vorher benötigte Pläne und Einstellungen. Updates und Deaktivierung erhalten die Plandaten.

## [4.46.2] – 2026-11-25

### Neu
- Anleitung „Google-Kalender als Quelle für Terminplan und Kiosk“ mit Beispieladressen, Stichwort-Beispielen und bekannten Grenzen.

### Behoben
- Termine aus dem Planer behalten im Terminplan ihre Kategorie. Bisher konnte ein Stichwort im Titel (etwa „EF“ oder „Q2“) eine andere Kategorie wie „Oberstufe“ erzwingen.

## [4.46.1] – 2026-11-13

### Behoben
- Die Terminplan-Ansicht für das Kollegium wird bei mittlerer Bildschirmbreite (Tablet) nicht mehr abgeschnitten.
- Lange Termin-Titel werden in der Listenansicht auf zwei Zeilen umbrochen statt abgeschnitten.

### Geändert
- Die Einstellungsseiten sind auf schmalen Bildschirmen bedienbar. Tabellen lassen sich seitlich schieben.
- Alle Eingabefelder der Einstellungsseiten sind beschriftet und mit der Tastatur erreichbar. Das Changelog-Fenster lässt sich mit der Tastatur bedienen und mit Esc schließen.
- Vor dem Import einer Datensicherung fragt das Plugin nach.
- Schaltflächen auf den Einstellungsseiten sind größer, die Schrift beträgt mindestens 12 px.
- Feiertage sind im Dunkelmodus besser lesbar.

## [4.46.0] – 2026-11-13

### Was Sie beim Update tun müssen
1. **Shortcodes auf den Seiten prüfen.** Entfernen Sie `kategorien="…"` und `auch_kategorien="…"`. Diese Attribute filtern nicht mehr. Sie werden ohne Fehler ignoriert.
   - Vorher: `[gsh_termine gruppe="Eltern" auch_kategorien="Allgemein" max="6"]`
   - Nachher: `[gsh_termine gruppe="Eltern" max="6"]`
   - Vorher: `[gsh_monat gruppe="Eltern" auch_kategorien="Allgemein" abo="ja"]`
   - Nachher: `[gsh_monat gruppe="Eltern" abo="ja"]`
2. **Im Planer die Gruppe „Eltern“ vergeben.** Versehen Sie alle Termine, die Eltern sehen sollen, mit der Gruppe „Eltern“ und veröffentlichen Sie neu. Termine ohne Gruppe erscheinen in Eltern-Ansichten und im Eltern-Kalender-Abo nicht mehr.
3. **Seiten-Cache leeren**, damit die Seiten die neuen Ansichten zeigen.

### Neu
- Neues Attribut `design="hell|auto|dunkel"` für `[gsh_termine]` und `[gsh_monat]`. Standard ist `hell`. Nutzen Sie `auto` oder `dunkel` nur, wenn Ihre Website selbst einen Dunkelmodus hat.

### Behoben
- Der Eltern-Filter `gruppe="…"` zeigt in `[gsh_termine]`, `[gsh_monat]`, im Gruppen-Kalender-Abo und in den Gruppen-Kalendern nur noch Termine, denen diese Gruppe im Planer ausdrücklich zugewiesen ist. Groß-/Kleinschreibung und Leerzeichen spielen keine Rolle. Termine ohne Gruppe erscheinen dort nicht mehr. Kategorien bestimmen nur noch Farbe und Legende. Ein Gruppen-Kalender-Abo ohne Gruppennamen liefert „nicht gefunden“ (404).
- Eingebettete Kalender bleiben hell und lesbar, auch wenn der Browser im Dunkelmodus ist.
- Beim Speichern aus dem Planer werden Termine mit ungültigem Datum, ungültiger Uhrzeit oder falschen Feldtypen abgelehnt. Sie beschädigen Kalender-Abo und Anzeige nicht mehr. Alttermine mit ungültiger Uhrzeit erscheinen ganztägig. Datenbankfehler werden nicht mehr als Bearbeitungskonflikt gemeldet.

### Geändert
- Die Mindestschriftgröße beträgt 12 px in Terminplan und Einbettungen.
- Filterknöpfe sind mindestens 36 px hoch, auf Touch-Geräten 44 px.
- Die Attribute `kategorien` und `auch_kategorien` (eingeführt in 4.41.0) filtern nicht mehr.

## [4.45.2] – 2026-11-03

### Behoben
- In der Jahresansicht wechselte **Heute** bei Fensterbreiten von 768 bis 1023 Pixel nicht zum aktuellen Monat. Jetzt springt der sichtbare Monatskalender zum heutigen Tag.

## [4.45.1] – 2026-11-03

### Behoben
- In der Jahresansicht war der Juli abgeschnitten. Der Wandplaner passt jetzt immer in die Seitenbreite. Unter 1024 px erscheint der Monatskalender.
- Der Jahreskalender lief beim Drucken auf mehrere Seiten. Er wird jetzt zuverlässig auf eine Seite A4 quer eingepasst.

## [4.45.0] – 2026-11-03

### Neu
- **Jahr** zeigt einen Wandplaner: zwölf Monate als Spalten, die Tage 1 bis 31 als Zeilen. Jede Zelle nennt Wochentag, Datum und alle Termine des Tages, farbig nach Kategorie. Die Schulwoche steht am Montag. Ein Klick öffnet die Termine des Tages.
- **Exportieren → Jahreskalender drucken** druckt das Schuljahr mit allen Terminen auf eine Seite A4 quer. Im Druckdialog lässt es sich auf A3 skalieren.
- Die Quartalsübersicht in der Seitenleiste zeigt Montag bis Sonntag. Jeder Tag ist wählbar und springt zum Tag in Liste oder Raster. Samstag und Sonntag springen zur Anmerkung der Woche.

### Behoben
- Im Raster ragten Termintitel aus der Kachel. Sie brechen jetzt um.
- Im Quartal-Reiter lag „aktuell“ auf einem verzerrten blauen Oval. Es erscheint jetzt als Pille.
- PDF-Kopf und Dateiname nannten fest das Schuljahr 2025/26. Das Schuljahr kommt jetzt aus den Daten, die Quelle heißt „Curricu:lr Planer“.

### Geändert
- Die bisherige Matrix „Monate × Tage“ in der Jahresansicht entfällt.

## [4.44.0] – 2026-11-03

### Neu
- Desktop mit drei Darstellungen und Umschalter: **Liste** (Standard), **Raster** (Tabelle) und **Jahr**. Die Wahl bleibt im Browser gespeichert.
- Liste mit Seitenleiste: Quartalsübersicht mit Sprung zur Woche, Kategorien als Liste mit Anzahl, Gruppen.
- Jahresansicht neu: Monate × Tage mit Popover je Tag und „In der Liste öffnen“. Auf dem Handy ein Monatskalender mit Tagesliste (ersetzt die Heatmap).
- Mobile Ansicht als kompakte Liste: Kopf in einer Zeile, Suche als Symbol, Termine als Zeilen mit Kategorie als Punkt und Wort.

### Geändert
- Werkzeugleiste neu gegliedert: Quartal-Reiter mit Zeitspanne, Umschalter für die Darstellung, Menü **Exportieren**, Knopf **Heute**.
- Vergangene Wochen sind eingeklappt statt abgeblendet.
- Gestaltung an den Planner angeglichen: weiße Kopfzeile mit Wortmarke, Termine als getönte Blöcke, heller Tabellenkopf.
- Die Erscheinung folgt der Geräteeinstellung (hell oder dunkel). Der Theme-Schalter entfällt.
- Standardkategorie „Konferenzen“ ist graublau statt violett. Die Kategorien-Seite weist auf violette Kategorien hin.
- Auf dem Handy sind die PDF-Knöpfe ausgeblendet, weil das Drucken in der IServ-App nicht funktioniert.

### Behoben
- Vergangene Wochen waren kaum lesbar (Kontrast unter 2:1).
- Lange Termine wie Ferien fehlten in der Liste.
- Im Titel stand fest „Ihre Schule“, jetzt steht der Schulname.
- Quartalstitel passt zu den Quartalsgrenzen aus dem Planner.
- Dunkelmodus: Wochenleiste und Wochenköpfe sind lesbar, das Logo wechselt je Modus.
- Familienzeile „Teil der Curricu:lr-Familie“ im Fuß ergänzt.
